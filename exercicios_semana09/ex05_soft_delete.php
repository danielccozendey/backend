<?php

declare(strict_types=1);

class PecaIndustrialSoftDeleteDAO
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /**
     * Adiciona a coluna ativo com valor padrão TRUE para soft delete.
     */
    public function prepararColunaAtivo(): void
    {
        $sql = 'ALTER TABLE pecas_industriais ADD COLUMN IF NOT EXISTS ativo BOOLEAN DEFAULT TRUE';
        $this->pdo->exec($sql);
    }

    /**
     * Executa exclusão lógica marcando o registro como inativo (ativo = FALSE).
     */
    public function excluir(int $id): bool
    {
        // Não usa DELETE físico para preservar histórico de auditoria contábil
        $sql = 'UPDATE pecas_industriais SET ativo = FALSE WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /**
     * Lista apenas as peças ativas no catálogo principal.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarTodos(): array
    {
        $sql = 'SELECT id, codigo, nome, quantidade_estoque FROM pecas_industriais WHERE ativo = TRUE ORDER BY id ASC';
        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Consulta todos os registros (ativos e inativos) para auditoria contábil.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarParaAuditoria(): array
    {
        $sql = 'SELECT id, codigo, nome, quantidade_estoque, ativo FROM pecas_industriais ORDER BY id ASC';
        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Demonstração rápida via CLI se executado diretamente
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=oficina_db;charset=utf8mb4',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $dao = new PecaIndustrialSoftDeleteDAO($pdo);
    $dao->excluir(1);
    echo "Ativas: " . count($dao->listarTodos()) . " | Total na auditoria: " . count($dao->listarParaAuditoria()) . "\n";
}