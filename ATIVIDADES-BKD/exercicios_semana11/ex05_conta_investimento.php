<?php

declare(strict_types=1);

require_once __DIR__ . '/base_bancaria.php';

class ContaInvestimento extends ContaBancaria
{
    public function calcularTaxaAdministracao(): float
    {
        if ($this->getSaldo() >= 50000.0) {
            return 0.005;
        }
        if ($this->getSaldo() >= 10000.0) {
            return 0.010;
        }
        return 0.015;
    }

    public function sacar(float $valor): void
    {
        $this->validarSaldoDisponivel($valor);
        $this->ajustarSaldo($this->getSaldo() - $valor);
        $this->registrarTransacao('SAQUE_INVESTIMENTO', $valor, true);
    }

    public function resgatar(float $valor, ContaCorrente $contaDestino): float
    {
        $this->validarSaldoDisponivel($valor);
        $aliquota = $this->calcularAliquotaRetencao($valor);
        $valorLiquido = round($valor * (1.0 - $aliquota), 2);
        $this->sacar($valor);
        $contaDestino->depositar($valorLiquido);
        $this->registrarTransacao('RESGATE_LIQUIDO', $valorLiquido, true);
        return $valorLiquido;
    }

    private function calcularAliquotaRetencao(float $valor): float
    {
        if ($valor < 5000.0) {
            return 0.225;
        }
        if ($valor < 20000.0) {
            return 0.175;
        }
        return 0.15;
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $titular = new Titular('Rafael Costa', new Cpf('55566677788'));
    $invest = new ContaInvestimento($titular, 10000.0);
    $corrente = new ContaCorrente($titular, 200.0);
    $liquido = $invest->resgatar(2000.0, $corrente);
    echo 'Resgate líquido: R$ ' . number_format($liquido, 2, ',', '.') . ' | Saldo CC: R$ ' . number_format($corrente->getSaldo(), 2, ',', '.') . PHP_EOL;
}