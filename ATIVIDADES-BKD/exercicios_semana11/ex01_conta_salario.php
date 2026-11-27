<?php

declare(strict_types=1);

require_once __DIR__ . '/base_bancaria.php';

class ContaSalario extends ContaBancaria
{
    private const TAXA_SAQUE_EXCEDENTE = 4.00;
    private int $saquesNoMes = 0;

    public function __construct(
        Titular $titular,
        public readonly string $cnpjEmpregador,
        float $saldoInicial = 0.0,
    ) {
        parent::__construct($titular, $saldoInicial);
    }

    public function depositarSalario(float $valor, string $cnpjOrigem): void
    {
        if ($cnpjOrigem !== $this->cnpjEmpregador) {
            $this->registrarTransacao('DEPOSITO_SALARIO', $valor, false);
            throw new OperacaoNaoPermitidaException('Depósito permitido apenas pelo empregador.');
        }
        parent::depositar($valor);
    }

    public function depositar(float $valor): void
    {
        throw new OperacaoNaoPermitidaException('Use depositarSalario() com o CNPJ do empregador.');
    }

    public function sacar(float $valor): void
    {
        $taxa = $this->saquesNoMes >= 2 ? self::TAXA_SAQUE_EXCEDENTE : 0.0;
        $totalDebito = $valor + $taxa;
        $this->validarSaldoDisponivel($totalDebito);
        $this->ajustarSaldo($this->getSaldo() - $totalDebito);
        $this->saquesNoMes++;
        $this->registrarTransacao('SAQUE', $valor, true);
        $this->notificarCanais('Saque de R$ ' . number_format($valor, 2, ',', '.') . ' realizado.');
    }

    public function transferir(float $valor, ContaBancaria $destino): void
    {
        $mesmoTitular = $destino->getTitular()->cpf->numero === $this->getTitular()->cpf->numero;
        if (!$mesmoTitular) {
            $this->registrarTransacao('TRANSFERENCIA', $valor, false);
            throw new OperacaoNaoPermitidaException('Proibida transferência para terceiros.');
        }
        parent::transferir($valor, $destino);
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $titular = new Titular('Lucas Silva', new Cpf('12345678901'));
    $salario = new ContaSalario($titular, '12345678000199');
    $salario->depositarSalario(2000.0, '12345678000199');
    $salario->sacar(100.0);
    $salario->sacar(100.0);
    $salario->sacar(100.0);
    echo 'Saldo final Conta Salário: R$ ' . number_format($salario->getSaldo(), 2, ',', '.') . PHP_EOL;
}