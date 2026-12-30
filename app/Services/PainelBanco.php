<?php

namespace App\Services;

use App\Exceptions\RegraDoBanco;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use SensitiveParameter;

/** Únicas gravações do painel nas oficinas: funções do esquema `painel` (migração 030). */
class PainelBanco
{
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

    private function chamar(string $funcao, #[SensitiveParameter] mixed ...$valores): void
    {
        $marcas = implode(', ', array_fill(0, count($valores) + 1, '?'));

        try {
            DB::transaction(fn () => DB::select("select painel.{$funcao}({$marcas})", [auth()->id(), ...$valores]));
        } catch (QueryException $e) {
            $texto = $e->errorInfo[2] ?? '';
            if ($e->getCode() === 'P0001' && preg_match('/ERROR:\s+(.+)/', $texto, $m)) {
                throw new RegraDoBanco(trim($m[1]));
            }

            // Sem a exceção original: ela traz os valores enviados (como a senha) para o log.
            throw new RuntimeException("Falha em painel.{$funcao} [{$e->getCode()}]");
        }
    }
}
