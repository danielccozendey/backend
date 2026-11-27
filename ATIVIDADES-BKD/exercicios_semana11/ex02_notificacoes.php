<?php

declare(strict_types=1);

require_once __DIR__ . '/base_bancaria.php';

class NotificadorEmail implements NotificadorInterface
{
    public function notificar(Titular $titular, string $mensagem): bool
    {
        echo "[E-MAIL -> {$titular->nome}]: {$mensagem}" . PHP_EOL;
        return true;
    }
}

class NotificadorSMS implements NotificadorInterface
{
    public function notificar(Titular $titular, string $mensagem): bool
    {
        echo "[SMS -> {$titular->cpf->numero}]: {$mensagem}" . PHP_EOL;
        return true;
    }
}

class NotificadorWhatsApp implements NotificadorInterface
{
    public function notificar(Titular $titular, string $mensagem): bool
    {
        echo "[WHATSAPP -> {$titular->nome}]: {$mensagem}" . PHP_EOL;
        return true;
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $conta = new ContaCorrente(new Titular('Ana Souza', new Cpf('12345678901')), 300.0);
    $conta->adicionarNotificador(new NotificadorEmail());
    $conta->adicionarNotificador(new NotificadorSMS());
    $conta->adicionarNotificador(new NotificadorWhatsApp());
    $conta->depositar(100.0);
    $conta->sacar(50.0);
}