<?php

namespace App\Services;

use App\Exceptions\RegraDoBanco;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use SensitiveParameter;

/** Únicas gravações do painel nas oficinas: funções do esquema `painel` (migrações 030, 031 e 036). */
class PainelBanco
{
    /** Regra de negócio, assinatura suspensa e limite de usuários: a mensagem já vem pronta para a tela. */
    private const RECUSAS = ['P0001', 'P0402', 'P0403'];

    public function salvarOficina(string $oficina, array $dados): void
    {
        $this->chamar('salvar_oficina', $oficina, $dados['nome'], $dados['documento'] ?? null,
            $dados['telefone'] ?? null, $dados['endereco'] ?? null);
    }

    public function bloquearOficina(string $oficina, string $motivo): void
    {
        $this->chamar('bloquear_oficina', $oficina, $motivo);
    }

    public function desbloquearOficina(string $oficina): void
    {
        $this->chamar('desbloquear_oficina', $oficina);
    }

    public function definirUsuarioAtivo(string $usuario, bool $ativo): void
    {
        $this->chamar('definir_usuario_ativo', $usuario, $ativo);
    }

    public function definirSenha(string $usuario, #[SensitiveParameter] string $senha): void
    {
        $this->chamar('definir_senha_usuario', $usuario, $senha);
    }

    /** O valor vem em reais. */
    public function registrarPagamento(string $oficina, array $dados): void
    {
        $this->chamar('registrar_pagamento_assinatura', $oficina, $dados['plano'], $dados['ciclo'], $dados['pago_em'],
            (int) round($dados['valor'] * 100), $dados['observacao'] ?? null);
    }

    public function ajustarAssinatura(string $oficina, string $plano, string $validaAte, string $motivo): void
    {
        $this->chamar('ajustar_assinatura', $oficina, $plano, $validaAte, $motivo);
    }

    public function resolverFalha(string $falha): void
    {
        $this->chamar('resolver_falha_asaas', $falha);
    }

    private function chamar(string $funcao, #[SensitiveParameter] mixed ...$valores): void
    {
        $marcas = implode(', ', array_fill(0, count($valores) + 1, '?'));

        try {
            DB::transaction(fn () => DB::select("select painel.{$funcao}({$marcas})", [auth()->id(), ...$valores]));
        } catch (QueryException $e) {
            $texto = $e->errorInfo[2] ?? '';
            if (in_array($e->getCode(), self::RECUSAS, true) && preg_match('/ERROR:\s+(.+)/', $texto, $m)) {
                throw new RegraDoBanco(trim($m[1]));
            }

            // Sem a exceção original: ela traz os valores enviados (como a senha) para o log.
            throw new RuntimeException("Falha em painel.{$funcao} [{$e->getCode()}]");
        }
    }
}
