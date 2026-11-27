<?php

declare(strict_types=1);

/**
 * Extrai e descreve os segmentos de um hash Argon2id ou Bcrypt.
 *
 * @return array<string, string>
 */
function decomporHash(string $hash): array
{
    $blocos = explode('$', ltrim($hash, '$'));
    $algoritmo = $blocos[0] ?? 'desconhecido';

    if ($algoritmo === 'argon2id') {
        return [
            'algoritmo' => $algoritmo,
            'versao'    => $blocos[1] ?? 'n/d',
            'custos'    => $blocos[2] ?? 'n/d',
            'salt_b64'  => $blocos[3] ?? 'n/d',
            'hash_b64'  => $blocos[4] ?? 'n/d',
        ];
    }
    return [
        'algoritmo'   => $algoritmo,
        'custos'      => $blocos[1] ?? 'n/d',
        'salt_e_hash' => $blocos[2] ?? 'n/d',
    ];
}

/**
 * Gera um hash Argon2id para a senha informada e exibe sua estrutura.
 */
function inspecionarSenhaCli(): void
{
    echo "Informe a senha: ";
    $senha = trim((string) fgets(STDIN));
    $hash = (string) password_hash($senha, PASSWORD_ARGON2ID);
    echo "Hash: {$hash}\n";
    foreach (decomporHash($hash) as $campo => $valor) {
        echo "{$campo}: {$valor}\n";
    }
}

inspecionarSenhaCli();