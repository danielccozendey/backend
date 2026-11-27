<?php

declare(strict_types=1);

/**
 * Cria conexão PDO com o banco PostgreSQL.
 */
function criarConexaoPgS10(): PDO
{
    return new PDO(
        'pgsql:host=localhost;port=5432;dbname=oficina_db',
        'postgres',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
}

/**
 * Verifica requisitos mínimos de complexidade da senha.
 */
function validarSenhaForte(string $senha): bool
{
    // Exige 8+ caracteres, maiúscula, minúscula, número e símbolo
    $regex = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/';
    return preg_match($regex, $senha) === 1;
}

class UsuarioDAO
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Insere novo colaborador usando hash Argon2id.
     */
    public function inserir(string $nome, string $email, string $senha, string $perfil = 'OPERADOR'): bool
    {
        $hash = password_hash($senha, PASSWORD_ARGON2ID);
        if ($hash === false) {
            return false;
        }
        $sql = 'INSERT INTO usuarios (nome, email, senha_hash, perfil) VALUES (:nome, :email, :hash, :perfil)';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':nome' => $nome, ':email' => $email, ':hash' => $hash, ':perfil' => $perfil]);
    }
}

/**
 * Executa o cadastro interativo de colaborador via CLI.
 */
function rodarCadastroCli(): void
{
    echo "Nome: ";
    $nome = trim((string) fgets(STDIN));
    echo "E-mail: ";
    $email = trim((string) fgets(STDIN));
    echo "Senha: ";
    $senha = trim((string) fgets(STDIN));

    if (!validarSenhaForte($senha)) {
        echo "Senha fraca: use 8+ caracteres, maiúscula, minúscula, número e especial.\n";
        return;
    }
    $dao = new UsuarioDAO(criarConexaoPgS10());
    echo $dao->inserir($nome, $email, $senha) ? "Cadastro concluído.\n" : "Erro no cadastro.\n";
}

rodarCadastroCli();