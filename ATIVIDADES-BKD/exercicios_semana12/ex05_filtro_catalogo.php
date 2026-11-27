<?php

declare(strict_types=1);

namespace ExerciciosSemana12;

use PDO;

/**
 * Model responsável por buscar produtos filtrados por categoria.
 */
final class ProdutoCatalogoModel
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<int, array<string, mixed>> */
    public function buscarPorCategoria(string $categoria): array
    {
        if ($categoria === '') {
            $stmt = $this->pdo->query('SELECT id, nome, categoria FROM produtos ORDER BY id ASC');
            return $stmt === false ? [] : $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $stmt = $this->pdo->prepare('SELECT id, nome, categoria FROM produtos WHERE categoria = :categoria ORDER BY id ASC');
        $stmt->bindValue(':categoria', $categoria, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

final class ProdutoCatalogoController
{
    /** @var array<int, string> */
    private const CATEGORIAS = ['Usinagem', 'Automação', 'Hidráulica'];

    public function __construct(private readonly ProdutoCatalogoModel $model)
    {
    }

    /** @param array<string, mixed> $query */
    public function index(array $query): void
    {
        $categoriaSelecionada = trim((string) ($query['categoria'] ?? ''));
        $produtos = $this->model->buscarPorCategoria($categoriaSelecionada);
        echo $this->renderizarHtml($categoriaSelecionada, $produtos);
    }

    /** @param array<int, array<string, mixed>> $produtos */
    private function renderizarHtml(string $categoriaSelecionada, array $produtos): string
    {
        $opcoes = '<option value="">Todas as categorias</option>';
        foreach (self::CATEGORIAS as $cat) {
            $catEscapada = htmlspecialchars($cat, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $selected = $categoriaSelecionada === $cat ? ' selected' : '';
            $opcoes .= "<option value=\"{$catEscapada}\"{$selected}>{$catEscapada}</option>";
        }

        $linhas = '';
        foreach ($produtos as $produto) {
            $id = htmlspecialchars((string) $produto['id'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $nome = htmlspecialchars((string) $produto['nome'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $cat = htmlspecialchars((string) $produto['categoria'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $linhas .= "<tr><td>{$id}</td><td>{$nome}</td><td>{$cat}</td></tr>";
        }

        return "<form method=\"GET\" action=\"/produtos\">
            <label for=\"categoria\">Categoria:</label>
            <select id=\"categoria\" name=\"categoria\">{$opcoes}</select>
            <button type=\"submit\">Filtrar</button>
        </form>
        <table><thead><tr><th>ID</th><th>Produto</th><th>Categoria</th></tr></thead><tbody>{$linhas}</tbody></table>";
    }
}

$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE TABLE produtos (id INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT NOT NULL, categoria TEXT NOT NULL)');
$pdo->exec("INSERT INTO produtos (nome, categoria) VALUES
    ('Fresa de Topo', 'Usinagem'),
    ('CLP Compacto', 'Automação'),
    ('Torno CNC Insumo', 'Usinagem')");

$controller = new ProdutoCatalogoController(new ProdutoCatalogoModel($pdo));
$controller->index($_GET);