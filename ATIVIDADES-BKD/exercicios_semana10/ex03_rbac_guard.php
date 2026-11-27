<?php

declare(strict_types=1);

/**
 * Define os níveis numéricos de acesso por perfil.
 *
 * @return array<string, int>
 */
function niveisRbac(): array
{
    return [
        'OPERADOR' => 1,
        'GESTOR'   => 2,
        'ADMIN'    => 3,
    ];
}

/**
 * Exibe resposta HTTP 403 amigável quando o perfil não é autorizado.
 */
function bloquearAcesso403(string $atual, string $minimo): void
{
    http_response_code(403);
    $atualEsc = htmlspecialchars($atual, ENT_QUOTES, 'UTF-8');
    $minimoEsc = htmlspecialchars($minimo, ENT_QUOTES, 'UTF-8');
    echo "<h1>403 Forbidden - Permissão Negada</h1>";
    echo "<p>Perfil atual ({$atualEsc}) sem acesso; mínimo exigido: {$minimoEsc}.</p>";
    exit;
}

/**
 * Valida se o usuário na sessão possui ao menos o perfil mínimo exigido.
 */
function verificarPermissao(string $perfilMinimo): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $niveis = niveisRbac();
    $atual = strtoupper((string) ($_SESSION['perfil'] ?? 'OPERADOR'));
    $exigido = strtoupper($perfilMinimo);

    if (($niveis[$atual] ?? 0) < ($niveis[$exigido] ?? PHP_INT_MAX)) {
        bloquearAcesso403($atual, $exigido);
    }
}