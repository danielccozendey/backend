<?php

declare(strict_types=1);

class MovimentacaoEstoqueDAO
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /**
     * Registra movimentação de ENTRADA ou SAIDA com transação ACID.
     */
    public function registrarMovimentacao(int $pecaId, int $quantidade, string $tipo): bool
    {
        $tipoNormalizado = strtoupper(trim($tipo));
        if ($quantidade <= 0 || !in_array($tipoNormalizado, ['ENTRADA', 'SAIDA'], true)) {
            return false;
        }

        try {
            $this->pdo->beginTransaction();
            $saldoAtual = $this->consultarSaldoBloqueado($pecaId);
            $novoSaldo = $this->calcularNovoSaldo($saldoAtual, $quantidade, $tipoNormalizado);
            $this->persistirMovimentacao($pecaId, $quantidade, $tipoNormalizado, $novoSaldo);
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return false;
        }
    }

    /**
     * Consulta o saldo atual bloqueando a linha contra concorrência.
     */
    private function consultarSaldoBloqueado(int $pecaId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT quantidade_estoque FROM pecas_industriais WHERE id = :id FOR UPDATE'
        );
        $stmt->execute([':id' => $pecaId]);
        $linha = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$linha) {
            throw new RuntimeException('Peça não encontrada.');
        }

        return (int) $linha['quantidade_estoque'];
    }

    /**
     * Calcula o novo saldo e bloqueia saídas que deixariam o estoque negativo.
     */
    private function calcularNovoSaldo(int $saldoAtual, int $quantidade, string $tipo): int
    {
        if ($tipo === 'SAIDA') {
            // Impede saldo negativo antes de atualizar
            if ($quantidade > $saldoAtual) {
                throw new RuntimeException('Saldo insuficiente para saída.');
            }
            return $saldoAtual - $quantidade;
        }

        return $saldoAtual + $quantidade;
    }

    /**
     * Atualiza o saldo da peça e grava o registro na tabela de movimentações.
     */
    private function persistirMovimentacao(int $pecaId, int $quantidade, string $tipo, int $novoSaldo): void
    {
        $stmtUpdate = $this->pdo->prepare(
            'UPDATE pecas_industriais SET quantidade_estoque = :saldo WHERE id = :id'
        );
        $stmtUpdate->execute([':saldo' => $novoSaldo, ':id' => $pecaId]);

        $stmtInsert = $this->pdo->prepare(
            'INSERT INTO movimentacoes_estoque (peca_id, quantidade, tipo, criado_em) VALUES (:peca_id, :qtd, :tipo, NOW())'
        );
        $stmtInsert->execute([
            ':peca_id' => $pecaId,
            ':qtd'     => $quantidade,
            ':tipo'    => $tipo,
        ]);
    }
}