<?php

declare(strict_types=1);

/**
 * Inicializa contadores de rate limit na sessão.
 */
function prepararEstadoRateLimit(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION['tentativas_login'] ??= 0;
    $_SESSION['bloqueado_ate'] ??= 0;
}

/**
 * Calcula quantos segundos restam no bloqueio temporário de 60s.
 */
function tempoRestanteBloqueio(): int
{
    prepararEstadoRateLimit();
    $restante = (int) $_SESSION['bloqueado_ate'] - time();
    return max(0, $restante);
}

/**
 * Incrementa falhas consecutivas e bloqueia por 60s na 3ª falha.
 */
function registrarFalhaAutenticacao(): void
{
    prepararEstadoRateLimit();
    $_SESSION['tentativas_login'] = (int) $_SESSION['tentativas_login'] + 1;
    if ((int) $_SESSION['tentativas_login'] >= 3) {
        $_SESSION['bloqueado_ate'] = time() + 60;
    }
}

/**
 * Zera tentativas e bloqueio após autenticação válida.
 */
function resetarFalhasAutenticacao(): void
{
    prepararEstadoRateLimit();
    $_SESSION['tentativas_login'] = 0;
    $_SESSION['bloqueado_ate'] = 0;
}

/**
 * Avalia tentativa de login aplicando rate limit e contador regressivo.
 */
function tentarLoginComRateLimit(string $senha, string $hashValido): bool
{
    $segundos = tempoRestanteBloqueio();
    if ($segundos > 0) {
        echo "Acesso bloqueado. Contador regressivo: {$segundos}s restantes.\n";
        return false;
    }
    if (password_verify($senha, $hashValido)) {
        resetarFalhasAutenticacao();
        return true;
    }
    registrarFalhaAutenticacao();
    return false;
}