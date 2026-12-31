<?php

namespace Tests\Feature;

use App\Filament\Auth\Entrar;
use App\Filament\Resources\Administradores\Pages\ListarAdministradores;
use App\Filament\Resources\Cobrancas\Pages\ListarCobrancas;
use App\Filament\Resources\Oficinas\Pages\ListarOficinas;
use App\Filament\Resources\Oficinas\Pages\VerOficina;
use App\Filament\Resources\Oficinas\RelationManagers\CobrancasRelationManager;
use App\Filament\Resources\Oficinas\RelationManagers\PagamentosRelationManager;
use App\Filament\Resources\Oficinas\RelationManagers\UsuariosRelationManager;
use App\Filament\Resources\Usuarios\Pages\ListarUsuarios;
use App\Filament\Widgets\AcessosDoSite;
use App\Filament\Widgets\FalhasAsaas;
use App\Filament\Widgets\Indicadores;
use App\Filament\Widgets\TotaisCobrancas;
use App\Models\AcessoSite;
use App\Models\Administrador;
use App\Models\Cobranca;
use App\Models\FalhaAsaas;
use App\Models\Oficina;
use App\Models\Registro;
use App\Models\Usuario;
use App\Services\PainelBanco;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

/** Usa o banco descartável de tests/banco/preparar.sh. */
class PainelTest extends TestCase
{
    use DatabaseTransactions;

    private Administrador $admin;

    private Oficina $alfa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Administrador::create(['nome' => 'Admin', 'email' => 'Admin@Painel.test', 'password' => 'senha-bem-grande']);
        $this->alfa = Oficina::firstWhere('nome', 'Oficina Alfa');
        $this->actingAs($this->admin);
    }

    public function test_visitante_vai_para_o_login(): void
    {
        auth()->logout();
        foreach (['/', '/oficinas', '/cobrancas', '/usuarios', '/historico', '/administradores'] as $rota) {
            $this->get($rota)->assertRedirect('/login');
        }
        $this->get('/login')->assertOk()->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_login_ignora_maiusculas_e_barra_desativado(): void
    {
        auth()->logout();
        $dados = ['email' => 'ADMIN@painel.test', 'password' => 'senha-bem-grande'];
        Livewire::test(Entrar::class)->fillForm($dados)->call('authenticate')->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($this->admin);

        auth()->logout();
        $this->admin->update(['ativo' => false]);
        Livewire::test(Entrar::class)->fillForm($dados)->call('authenticate')->assertHasFormErrors(['email']);
        $this->assertGuest();
    }

    public function test_desativado_com_sessao_aberta_perde_o_acesso(): void
    {
        $this->admin->update(['ativo' => false]);
        $this->get('/oficinas')->assertForbidden();
    }

    public function test_autenticador_e_obrigatorio_quando_ligado(): void
    {
        // As rotas nascem com ou sem a exigência: o app precisa subir de novo.
        $antes = $_SERVER['PAINEL_EXIGIR_2FA'] ?? null;
        $_SERVER['PAINEL_EXIGIR_2FA'] = 'true';
        try {
            $this->refreshApplication();
            $this->actingAs($this->admin)->get('/oficinas')->assertRedirect('/multi-factor-authentication/set-up');
        } finally {
            if ($antes === null) {
                unset($_SERVER['PAINEL_EXIGIR_2FA']);
            } else {
                $_SERVER['PAINEL_EXIGIR_2FA'] = $antes;
            }
        }
    }

    public function test_comando_cria_e_redefine_administrador(): void
    {
        $this->artisan('painel:administrador')->expectsQuestion('E-mail', 'Novo@Painel.test')
            ->expectsQuestion('Nome', 'Novo')->expectsQuestion('Senha (pelo menos 12 caracteres)', 'senha-do-comando')
            ->assertSuccessful();
        $novo = Administrador::firstWhere('email', 'novo@painel.test');
        $novo->saveAppAuthenticationSecret('SEGREDO');

        $this->artisan('painel:administrador')->expectsQuestion('E-mail', 'novo@painel.test')->assertFailed();
        $this->artisan('painel:administrador --redefinir')->expectsQuestion('E-mail', 'novo@painel.test')
            ->expectsQuestion('Senha (pelo menos 12 caracteres)', 'outra-do-comando')->assertSuccessful();
        $this->assertNull($novo->refresh()->segredo_2fa);
        $this->assertTrue(password_verify('outra-do-comando', $novo->password));
    }

    public function test_telas_abrem(): void
    {
        foreach (['/', '/oficinas', "/oficinas/{$this->alfa->id}", '/cobrancas', '/usuarios', '/historico', '/administradores', '/profile'] as $rota) {
            $this->get($rota)->assertOk();
        }
    }

    public function test_busca_e_filtros(): void
    {
        $beta = Oficina::firstWhere('nome', 'Oficina Beta');
        Livewire::test(ListarOficinas::class)
            ->searchTable('alfa')->assertCanSeeTableRecords([$this->alfa])->assertCanNotSeeTableRecords([$beta])
            ->searchTable('')->filterTable('bloqueada', true)->assertCountTableRecords(0)
            ->resetTableFilters()->filterTable('paradas')->assertCountTableRecords(0);
        Livewire::test(ListarUsuarios::class)->searchTable('beto@')->assertCountTableRecords(1);
    }

    public function test_editar_bloquear_e_desbloquear(): void
    {
        $tela = Livewire::test(VerOficina::class, ['record' => $this->alfa->id])
            ->callAction('editar', ['nome' => 'Alfa Nova', 'telefone' => '11 99999-0000'])
            ->assertHasNoFormErrors()->assertSee('Alfa Nova');

        $tela->callAction('bloquear', ['motivo' => ''])->assertHasFormErrors(['motivo']);
        $tela->unmountAction()->callAction('bloquear', ['motivo' => 'Atraso'])->assertHasNoFormErrors()->assertSee('Atraso');
        $this->assertTrue($this->alfa->refresh()->bloqueada);

        $tela->assertActionHidden('bloquear')->callAction('desbloquear');
        $this->assertFalse($this->alfa->refresh()->bloqueada);
        $this->assertSame(
            ['editar_oficina', 'bloquear_oficina', 'desbloquear_oficina'],
            Registro::where('administrador_id', $this->admin->id)->orderBy('id')->pluck('acao')->all());
    }

    public function test_usuario_senha_e_ultimo_admin(): void
    {
        $beto = Usuario::firstWhere('email', 'beto@teste.test');
        $ana = Usuario::firstWhere('email', 'ana@teste.test');
        $tela = Livewire::test(UsuariosRelationManager::class, ['ownerRecord' => $this->alfa, 'pageClass' => VerOficina::class]);

        $tela->callAction(TestAction::make('senha')->table($beto), ['senha' => 'curta'])->assertHasFormErrors(['senha']);
        $tela->unmountAction()->callAction(TestAction::make('senha')->table($beto), ['senha' => 'senha-nova-1'])->assertHasNoFormErrors()
            ->assertNotified('Senha trocada');
        $tela->callAction(TestAction::make('ativo')->table($beto));
        $this->assertFalse($beto->refresh()->ativo);

        $tela->callAction(TestAction::make('ativo')->table($ana))->assertNotified('Não foi possível concluir');
        $this->assertTrue($ana->refresh()->ativo);
    }

    private function ver(): Testable
    {
        return Livewire::test(VerOficina::class, ['record' => $this->alfa->id]);
    }

    private function vencer(string $dia): void
    {
        app(PainelBanco::class)->ajustarAssinatura($this->alfa->id, 'profissional', $dia, 'teste');
        $this->alfa->refresh();
    }

    public function test_registrar_pagamento(): void
    {
        $this->assertSame('teste', $this->alfa->assinatura->situacao);
        $inicio = $this->alfa->assinatura->valida_ate->addDay();

        $tela = $this->ver()->mountAction('registrarPagamento')
            ->assertSchemaStateSet(['plano' => 'profissional', 'ciclo' => 'mensal', 'valor' => 119.9])
            ->fillForm(['plano' => 'essencial'])->assertSchemaStateSet(['valor' => 69.9])
            ->fillForm(['ciclo' => 'anual'])->assertSchemaStateSet(['valor' => 699])
            ->fillForm(['pago_em' => today()->addDay()->toDateString()])
            ->callMountedAction()->assertHasFormErrors(['pago_em'])
            ->fillForm(['pago_em' => today()->toDateString(), 'valor' => 650.55])
            ->callMountedAction()->assertHasNoFormErrors()->assertNotified('Pagamento registrado')
            ->assertSee('Essencial')->assertSee('2 de 2');

        $pago = $this->alfa->pagamentos()->sole();
        $this->assertSame([65055, 'anual', 'essencial'], [$pago->valor_centavos, $pago->ciclo, $pago->plano_id]);
        $this->assertTrue($pago->inicio->equalTo($inicio));
        $this->assertTrue($this->alfa->refresh()->assinatura->valida_ate->equalTo($pago->fim));
        $this->assertSame('em_dia', $this->alfa->assinatura->situacao);
        Livewire::test(PagamentosRelationManager::class, ['ownerRecord' => $this->alfa, 'pageClass' => VerOficina::class])
            ->assertCanSeeTableRecords([$pago])->assertSee('650,55')->assertSee('Anual');
        $this->assertDatabaseHas('registros', ['acao' => 'registrar_pagamento', 'oficina_id' => $this->alfa->id]);
    }

    public function test_cobrancas_do_asaas(): void
    {
        $beta = Oficina::firstWhere('nome', 'Oficina Beta');
        $aberta = Cobranca::sole();
        Livewire::test(ListarCobrancas::class)->assertCanSeeTableRecords([$aberta])
            ->assertSee('Oficina Beta')->assertSee('119,90')->assertSee('https://asaas.test/i/beta')
            ->filterTable('situacao', ['paga'])->assertCountTableRecords(0);
        Livewire::test(CobrancasRelationManager::class, ['ownerRecord' => $beta, 'pageClass' => VerOficina::class])
            ->assertCanSeeTableRecords([$aberta])->assertSee('Aguardando');
        Livewire::test(CobrancasRelationManager::class, ['ownerRecord' => $this->alfa, 'pageClass' => VerOficina::class])
            ->assertCountTableRecords(0);
        Livewire::test(TotaisCobrancas::class)->assertSee('119,90')->assertSee('1 cobrança');
    }

    public function test_pagamento_manual_cancela_a_cobranca_do_asaas(): void
    {
        $beta = Oficina::firstWhere('nome', 'Oficina Beta');
        $dados = ['plano' => 'profissional', 'ciclo' => 'mensal', 'pago_em' => today()->toDateString(), 'valor' => 119.9];
        app(PainelBanco::class)->registrarPagamento($beta->id, $dados);
        $this->assertSame('cancelada', Cobranca::sole()->situacao);
        $this->assertDatabaseMissing('registros', ['acao' => 'encerrar_renovacao']);

        // Sem cobrança aberta para substituir, a renovação para: senão o cliente pagaria duas vezes.
        app(PainelBanco::class)->registrarPagamento($beta->id, $dados);
        $this->assertDatabaseHas('registros', ['acao' => 'encerrar_renovacao', 'oficina_id' => $beta->id]);
    }

    public function test_falhas_do_asaas(): void
    {
        $falha = FalhaAsaas::sole();
        Livewire::test(FalhasAsaas::class)->assertCanSeeTableRecords([$falha])->assertSee('Falha de exemplo')
            ->callAction(TestAction::make('resolver')->table($falha))->assertNotified('Falha resolvida');
        $this->assertFalse(FalhasAsaas::canView());
        $this->assertDatabaseHas('registros', ['acao' => 'resolver_falha', 'administrador_id' => $this->admin->id]);
    }

    public function test_ajustar_e_filtrar_assinatura(): void
    {
        $this->ver()->callAction('ajustarAssinatura', ['motivo' => ''])->assertHasFormErrors(['motivo'])
            ->unmountAction()
            ->callAction('ajustarAssinatura', ['valida_ate' => today()->subDay()->toDateString(), 'motivo' => 'Correção'])
            ->assertHasNoFormErrors()->assertSee('Suspensa');
        Livewire::test(ListarOficinas::class)
            ->filterTable('assinatura', ['suspensa'])->assertCanSeeTableRecords([$this->alfa])->assertCountTableRecords(1)
            ->filterTable('assinatura', ['em_dia', 'atrasada'])->assertCountTableRecords(0);
        Livewire::test(Indicadores::class)->assertSee('0 na tolerância, 1 só consultando');
    }

    public function test_recusas_da_assinatura_aparecem_na_tela(): void
    {
        $beto = Usuario::firstWhere('email', 'beto@teste.test');
        app(PainelBanco::class)->definirUsuarioAtivo($beto->id, false);
        $this->vencer(today()->subDay()->toDateString());

        Livewire::test(UsuariosRelationManager::class, ['ownerRecord' => $this->alfa, 'pageClass' => VerOficina::class])
            ->callAction(TestAction::make('ativo')->table($beto->refresh()))->assertNotified('Não foi possível concluir');
        $this->assertFalse($beto->refresh()->ativo);
    }

    public function test_falha_inesperada_nao_expoe_os_valores(): void
    {
        try {
            app(PainelBanco::class)->definirSenha('nao-e-uuid', 'segredo-123');
            $this->fail('Deveria falhar');
        } catch (RuntimeException $e) {
            $this->assertNull($e->getPrevious());
            $this->assertStringNotContainsString('segredo-123', $e->getMessage());
        }
    }

    public function test_acessos_do_site(): void
    {
        auth()->logout();
        $navegador = ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/140'];
        foreach (['visitante', 'visitante', 'abertura', 'android'] as $evento) {
            $this->post("/acesso/{$evento}", [], $navegador)->assertNoContent()->assertCookieMissing(config('session.cookie'));
        }
        $this->post('/acesso/visitante', [], ['User-Agent' => 'Googlebot/2.1'])->assertNoContent();
        $this->post('/acesso/outro', [], $navegador)->assertNotFound();
        $this->assertSame(['abertura' => 1, 'android' => 1, 'visitante' => 2],
            AcessoSite::query()->orderBy('evento')->pluck('total', 'evento')->all());

        $this->actingAs($this->admin);
        $this->get('/')->assertOk();
        Livewire::test(AcessosDoSite::class)->assertSee('Hoje: 2. 3 aberturas da página')->assertSee('Hoje: 1');

        for ($i = 0; $i <= 30; $i++) {
            $ultima = $this->post('/acesso/abertura', [], $navegador);
        }
        $ultima->assertTooManyRequests();
    }

    public function test_administradores(): void
    {
        Livewire::test(ListarAdministradores::class)
            ->callAction('create', ['nome' => 'Outro', 'email' => 'ADMIN@painel.test', 'password' => 'outra-senha-grande'])
            ->assertHasFormErrors(['email'])
            ->unmountAction()
            ->callAction('create', ['nome' => 'Outro', 'email' => 'Outro@painel.test', 'password' => 'outra-senha-grande'])
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas('administradores', ['email' => 'outro@painel.test']);
    }
}
