<?php

declare(strict_types=1);

require_once __DIR__ . '/base_bancaria.php';

function renderizarExtratoCli(ContaBancaria $conta): string
{
    $linhas = ["=== EXTRATO: {$conta->getTitular()->nome} ==="];
    foreach ($conta->getExtrato() as $tx) {
        $status = $tx->sucesso ? 'OK' : 'FALHA';
        $linhas[] = sprintf('%s | %-20s | R$ %8.2f | %s', $tx->dataHora, $tx->tipo, $tx->valor, $status);
    }
    $linhas[] = sprintf('SALDO CONSOLIDADO: R$ %.2f', $conta->getSaldo());
    return implode(PHP_EOL, $linhas) . PHP_EOL;
}

function renderizarExtratoHtml(ContaBancaria $conta): string
{
    $out = "<table border='1'><tr><th>Data/Hora</th><th>Tipo</th><th>Valor</th><th>Status</th></tr>";
    foreach ($conta->getExtrato() as $tx) {
        $out .= sprintf(
            '<tr><td>%s</td><td>%s</td><td>R$ %.2f</td><td>%s</td></tr>',
            htmlspecialchars($tx->dataHora, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($tx->tipo, ENT_QUOTES, 'UTF-8'),
            $tx->valor,
            $tx->sucesso ? 'OK' : 'FALHA'
        );
    }
    $out .= sprintf('</table><p>Saldo consolidado: R$ %.2f</p>', $conta->getSaldo());
    return $out;
}

function gerarRelatorioExtrato(ContaBancaria $conta, bool $html = false): string
{
    return $html ? renderizarExtratoHtml($conta) : renderizarExtratoCli($conta);
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $conta = new ContaCorrente(new Titular('Carlos Lima', new Cpf('98765432100')), 500.0);
    $conta->depositar(150.0);
    $conta->sacar(120.0);
    echo gerarRelatorioExtrato($conta);
}