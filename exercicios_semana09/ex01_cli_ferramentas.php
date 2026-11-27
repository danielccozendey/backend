<?php

declare(strict_types=1);

/**
 * Cria a conexão PDO com o PostgreSQL.
 */
function criarConexao(): PDO
{
    return new PDO(
        'pgsql:host=localhost;port=5432;dbname=oficina_db',
        'postgres',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
}

/**
 * Exibe o menu interativo no terminal e lê a opção escolhida.
 */
function exibirMenu(): string
{
    echo "\n=== Gerenciador de Ferramentas CLI ===\n";
    echo "1 - Cadastrar nova ferramenta\n";
    echo "2 - Listar ferramentas ativas\n";
    echo "3 - Sair\n";
    echo "Escolha uma opção: ";

    return trim((string) fgets(STDIN));
}

/**
 * Cadastra uma ferramenta usando Prepared Statement com parâmetros nomeados.
 */
function cadastrarFerramenta(PDO $pdo): void
{
    echo "Nome da ferramenta: ";
    $nome = trim((string) fgets(STDIN));
    echo "Categoria: ";
    $categoria = trim((string) fgets(STDIN));

    // Insere ferramenta ativa no PostgreSQL usando parâmetros nomeados
    $sql = 'INSERT INTO ferramentas (nome, categoria, ativo) VALUES (:nome, :categoria, :ativo)';
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':nome', $nome, PDO::PARAM_STR);
    $stmt->bindValue(':categoria', $categoria, PDO::PARAM_STR);
    $stmt->bindValue(':ativo', true, PDO::PARAM_BOOL);
    $stmt->execute();

    echo "Ferramenta cadastrada com sucesso.\n";
}

/**
 * Lista as ferramentas ativas utilizando Prepared Statement.
 */
function listarFerramentasAtivas(PDO $pdo): void
{
    $sql = 'SELECT id, nome, categoria FROM ferramentas WHERE ativo = :ativo ORDER BY id ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':ativo', true, PDO::PARAM_BOOL);
    $stmt->execute();

    $ferramentas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($ferramentas as $item) {
        echo sprintf("#%d | %s (%s)\n", $item['id'], $item['nome'], $item['categoria']);
    }
}

/**
 * Executa o loop principal do menu CLI.
 */
function executarCli(): void
{
    $pdo = criarConexao();
    while (true) {
        $opcao = exibirMenu();
        if ($opcao === '1') {
            cadastrarFerramenta($pdo);
        } elseif ($opcao === '2') {
            listarFerramentasAtivas($pdo);
        } elseif ($opcao === '3') {
            break;
        }
    }
}

executarCli();