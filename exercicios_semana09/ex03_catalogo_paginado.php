<?php

declare(strict_types=1);

/**
 * Conecta ao banco de dados do catálogo industrial.
 */
function conectarCatalogo(): PDO
{
    return new PDO(
        'mysql:host=localhost;dbname=oficina_db;charset=utf8mb4',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
}

/**
 * Busca uma página do catálogo de peças industriais (5 itens por página).
 *
 * @return array<int, array<string, mixed>>
 */
function buscarPaginaPecas(PDO $pdo, int $pagina): array
{
    $itensPorPagina = 5;
    $paginaSegura = max(1, $pagina);
    $offset = ($paginaSegura - 1) * $itensPorPagina;

    $sql = 'SELECT id, codigo, nome, quantidade_estoque FROM pecas_industriais ORDER BY id ASC LIMIT :limite OFFSET :offset';
    $stmt = $pdo->prepare($sql);
    // Vincula LIMIT e OFFSET explicitamente como inteiros
    $stmt->bindValue(':limite', $itensPorPagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Captura o número da página via GET e garante mínimo 1
$pagina = (int) ($_GET['p'] ?? 1);
$offset = ($pagina - 1) * 5;

$pdo = conectarCatalogo();
$pecas = buscarPaginaPecas($pdo, $pagina);

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'pagina' => $pagina,
    'offset' => $offset,
    'itens'  => $pecas,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);