<?php

namespace App\Console\Commands;

use App\Models\Administrador;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CriarAdministrador extends Command
{
    protected $signature = 'painel:administrador {--redefinir : Troca a senha e desliga o autenticador de quem já existe}';

    protected $description = 'Cria um administrador do painel ou recupera o acesso dele';

    public function handle(): int
    {
        $email = mb_strtolower(trim(text('E-mail', required: true)));
        $admin = Administrador::firstWhere('email', $email);

        if ((bool) $admin !== (bool) $this->option('redefinir')) {
            $this->error($admin ? 'Este e-mail já existe. Use --redefinir.' : 'Administrador não encontrado.');

            return self::FAILURE;
        }

        $dados = [
            'email' => $email,
            'nome' => $admin?->nome ?? text('Nome', required: true),
            'password' => password('Senha (pelo menos 12 caracteres)', required: true),
        ];
        $erros = Validator::make($dados, ['email' => 'email', 'password' => 'min:12'])->errors();
        if ($erros->isNotEmpty()) {
            $this->error($erros->first());

            return self::FAILURE;
        }

        $admin ??= new Administrador;
        $admin->fill([...$dados, 'ativo' => true]);
        $admin->segredo_2fa = null;
        $admin->codigos_2fa = null;
        $admin->save();
        $this->info('Pronto. Entre em '.config('app.url')." com {$email}.");

        return self::SUCCESS;
    }
}
