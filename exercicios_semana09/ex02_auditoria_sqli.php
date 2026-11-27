<?php

declare(strict_types=1);

/**
 * Cria uma conexão PDO com o PostgreSQL para o laboratório forense.
 */
function obterConexaoAuditoria(): PDO
{
    return new PDO(
        'pgsql:host=localhost;port=5432;dbname=oficina_db',
        'postgres',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
}

/**
 * Função VULNERÁVEL: concatena diretamente o termo de busca na SQL.
 */
function buscarVulneravel(string $termo): void
{
    $pdo = obterConexaoAuditoria();

    // Concatenação direta permite injeção de SQL no PostgreSQL
    $sql = "SELECT id, codigo, nome FROM pecas_industriais WHERE codigo = '" . $termo . "'";
    echo "[VULNERÁVEL] SQL: {$sql}\n";

    $stmt = $pdo->query($sql);
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "[VULNERÁVEL] Registros retornados: " . count($resultados) . "\n";
}

/**
 * Função PROTEGIDA: utiliza prepare() e parâmetro vinculado.
 */
function buscarProtegido(string $termo): void
{
    $pdo = obterConexaoAuditoria();

    // Parâmetro nomeado trata o payload como dado literal
    $sql = 'SELECT id, codigo, nome FROM pecas_industriais WHERE codigo = :termo';
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':termo', $termo, PDO::PARAM_STR);
    $stmt->execute();

    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "[PROTEGIDO] Registros retornados: " . count($resultados) . "\n";
}

$payloadAtaque = "' OR '1'='1";
buscarVulneravel($payloadAtaque);
buscarProtegido($payloadAtaque);