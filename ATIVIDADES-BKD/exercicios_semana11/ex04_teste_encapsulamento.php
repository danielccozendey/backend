<?php

declare(strict_types=1);

require_once __DIR__ . '/base_bancaria.php';

function testarAcessoPrivado(ContaCorrente $conta): bool
{
    $prop = new ReflectionProperty(ContaBancaria::class, 'saldo');
    if (!$prop->isPrivate()) {
        return false;
    }

    $saldoAntes = $conta->getSaldo();
    try {
        // Tentativa de alterar propriedade privada via reflexão sem permissão
        $prop->setValue($conta, 999999.0);
        return false;
    } catch (Throwable $e) {
        $integro = $conta->getSaldo() === $saldoAntes;
        echo '[OK] Atributo privado blindado: ' . $e->getMessage() . PHP_EOL;
        return $integro;
    }
}

function testarInstanciaAbstrata(Titular $titular): bool
{
    try {
        $ref = new ReflectionClass(ContaBancaria::class);
        $ref->newInstance($titular, 100.0);
        return false;
    } catch (Error $e) {
        echo '[OK] Classe abstrata não instanciável: ' . $e->getMessage() . PHP_EOL;
        return true;
    }
}

function testarDepositoNegativo(ContaCorrente $conta): bool
{
    try {
        $conta->depositar(-50.0);
        return false;
    } catch (ValorInvalidoException $e) {
        echo '[OK] ValorInvalidoException capturada: ' . $e->getMessage() . PHP_EOL;
        return true;
    }
}

$titular = new Titular('Marina Rocha', new Cpf('11122233344'));
$conta = new ContaCorrente($titular, 300.0);

$barrados = (int) testarAcessoPrivado($conta)
    + (int) testarInstanciaAbstrata($titular)
    + (int) testarDepositoNegativo($conta);

$percentual = (int) round(($barrados / 3) * 100);
echo "Relatório de segurança: {$barrados}/3 violações barradas ({$percentual}%)." . PHP_EOL;