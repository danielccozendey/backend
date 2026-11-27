<?php

declare(strict_types=1);

class AuditoriaAcessoDAO
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /**
     * Grava tentativa de login com IP e User-Agent na tabela auditoria_logins.
     */
    public function registrarLog(string $email, bool $sucesso): void
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'CLI');

        $sql = 'INSERT INTO auditoria_logins (email, ip, user_agent, sucesso) VALUES (:email, :ip, :ua, :sucesso)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->bindValue(':ip', $ip, PDO::PARAM_STR);
        $stmt->bindValue(':ua', $ua, PDO::PARAM_STR);
        $stmt->bindValue(':sucesso', $sucesso, PDO::PARAM_BOOL);
        $stmt->execute();
    }

    /**
     * Lista últimas tentativas malsucedidas para análise do administrador.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buscarTentativasFalhas(int $limite = 15): array
    {
        $sql = 'SELECT email, ip, user_agent, data_hora FROM auditoria_logins WHERE sucesso = FALSE ORDER BY data_hora DESC LIMIT :lim';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':lim', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

/**
 * Renderiza visão administrativa das últimas tentativas falhas.
 */
function exibirPainelAuditoriaAdmin(AuditoriaAcessoDAO $dao): void
{
    echo "<h3>Últimas Tentativas de Acesso Negadas</h3><ul>";
    foreach ($dao->buscarTentativasFalhas() as $reg) {
        $linha = sprintf(
            '%s | %s | IP: %s | %s',
            $reg['data_hora'],
            $reg['email'],
            $reg['ip'],
            $reg['user_agent']
        );
        echo '<li>' . htmlspecialchars($linha, ENT_QUOTES, 'UTF-8') . '</li>';
    }
    echo '</ul>';
}