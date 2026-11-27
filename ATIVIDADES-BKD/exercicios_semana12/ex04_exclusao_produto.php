<?php

declare(strict_types=1);

namespace ExerciciosSemana12;

use PDO;

/**
 * Model responsável pela exclusão segura de insumos com prepared statement.
 */
final class ProdutoExclusaoModel
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function excluir(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM produtos WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}

final class ProdutoExclusaoController
{
    public function __construct(private readonly ProdutoExclusaoModel $model)
    {
    }

    /** @param array<string, mixed> $post */
    public function excluir(array $post): void
    {
        $id = filter_var($post['id'] ?? null, FILTER_VALIDATE_INT);

        if ($id === false || $id <= 0) {
            http_response_code(400);
            echo 'ID de produto inválido para exclusão.';
            return;
        }

        $removido = $this->model->excluir($id);
        http_response_code($removido ? 200 : 404);
        echo $removido ? 'Produto excluído com sucesso.' : 'Produto não encontrado.';
    }

    /** @param array<int, array{id: int, nome: string}> $produtos */
    public function renderizarTabela(array $produtos): string
    {
        $linhas = '';
        foreach ($produtos as $produto) {
            $idSeguro = htmlspecialchars((string) $produto['id'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $nomeSeguro = htmlspecialchars($produto['nome'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $linhas .= "<tr>
                <td>{$idSeguro}</td>
                <td>{$nomeSeguro}</td>
                <td>
                    <form method=\"POST\" action=\"/produtos/excluir\" onsubmit=\"return confirm('Deseja realmente excluir este insumo?');\">
                        <input type=\"hidden\" name=\"id\" value=\"{$idSeguro}\">
                        <button type=\"submit\">Excluir</button>
                    </form>
                </td>
            </tr>";
        }

        return "<table><thead><tr><th>ID</th><th>Insumo</th><th>Ação</th></tr></thead><tbody>{$linhas}</tbody></table>";
    }
}

if ($_SERVER['REQUEST_METHOD'] ?? '' === 'POST') {
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->exec('CREATE TABLE produtos (id INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT NOT NULL)');
    $pdo->exec("INSERT INTO produtos (nome) VALUES ('Broca Escalonada')");

    $controller = new ProdutoExclusaoController(new ProdutoExclusaoModel($pdo));
    $controller->excluir($_POST);
}