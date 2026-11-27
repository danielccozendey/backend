<?php

declare(strict_types=1);

class DominioBancarioException extends RuntimeException
{
}

class ValorInvalidoException extends DominioBancarioException
{
}

class SaldoInsuficienteException extends DominioBancarioException
{
}

class OperacaoNaoPermitidaException extends DominioBancarioException
{
}

readonly class Cpf
{
    public string $numero;

    public function __construct(string $numero)
    {
        $limpo = preg_replace('/\D/', '', $numero) ?? '';
        if (strlen($limpo) !== 11) {
            throw new ValorInvalidoException('CPF deve conter 11 dígitos.');
        }
        $this->numero = $limpo;
    }
}

readonly class Titular
{
    public function __construct(
        public string $nome,
        public Cpf $cpf,
    ) {
        if (trim($nome) === '') {
            throw new ValorInvalidoException('Nome do titular não pode ser vazio.');
        }
    }
}

readonly class Transacao
{
    public function __construct(
        public string $tipo,
        public float $valor,
        public string $dataHora,
        public bool $sucesso,
    ) {
    }
}

interface NotificadorInterface
{
    public function notificar(Titular $titular, string $mensagem): bool;
}

abstract class ContaBancaria
{
    private float $saldo;

    /** @var array<int, Transacao> */
    protected array $historico = [];

    /** @var array<int, NotificadorInterface> */
    private array $notificadores = [];

    public function __construct(
        private readonly Titular $titular,
        float $saldoInicial = 0.0,
    ) {
        if ($saldoInicial < 0) {
            throw new ValorInvalidoException('Saldo inicial não pode ser negativo.');
        }
        $this->saldo = $saldoInicial;
    }

    public function getTitular(): Titular
    {
        return $this->titular;
    }

    public function getSaldo(): float
    {
        return $this->saldo;
    }

    protected function ajustarSaldo(float $novoSaldo): void
    {
        if ($novoSaldo < 0) {
            throw new SaldoInsuficienteException('Saldo não pode ficar negativo.');
        }
        $this->saldo = $novoSaldo;
    }

    public function adicionarNotificador(NotificadorInterface $notificador): void
    {
        $this->notificadores[] = $notificador;
    }

    public function depositar(float $valor): void
    {
        if ($valor <= 0) {
            $this->registrarTransacao('DEPOSITO', $valor, false);
            throw new ValorInvalidoException('Valor de depósito deve ser maior que zero.');
        }
        $this->saldo += $valor;
        $this->registrarTransacao('DEPOSITO', $valor, true);
        $this->notificarCanais('Depósito de R$ ' . number_format($valor, 2, ',', '.') . ' realizado.');
    }

    abstract public function sacar(float $valor): void;

    public function transferir(float $valor, ContaBancaria $destino): void
    {
        $this->sacar($valor);
        $destino->depositar($valor);
        $this->registrarTransacao('TRANSFERENCIA_ENVIADA', $valor, true);
    }

    /** @return array<int, Transacao> */
    public function getExtrato(): array
    {
        return $this->historico;
    }

    protected function registrarTransacao(string $tipo, float $valor, bool $sucesso): void
    {
        $this->historico[] = new Transacao($tipo, $valor, date('Y-m-d H:i:s'), $sucesso);
    }

    protected function validarSaldoDisponivel(float $valor): void
    {
        if ($valor <= 0) {
            throw new ValorInvalidoException('Valor da operação deve ser maior que zero.');
        }
        if ($valor > $this->saldo) {
            $this->registrarTransacao('SAQUE', $valor, false);
            throw new SaldoInsuficienteException('Saldo insuficiente para concluir a operação.');
        }
    }

    protected function notificarCanais(string $mensagem): void
    {
        foreach ($this->notificadores as $notificador) {
            $notificador->notificar($this->titular, $mensagem);
        }
    }
}

class ContaCorrente extends ContaBancaria
{
    public function sacar(float $valor): void
    {
        $this->validarSaldoDisponivel($valor);
        $this->ajustarSaldo($this->getSaldo() - $valor);
        $this->registrarTransacao('SAQUE', $valor, true);
        $this->notificarCanais('Saque de R$ ' . number_format($valor, 2, ',', '.') . ' na Conta Corrente.');
    }
}