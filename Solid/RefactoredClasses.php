<?php

interface ContaInterface {
    public function depositar(float $valor): void;
    public function sacar(float $valor): bool;
    public function getSaldo(): float;
    public function getNumero(): string;
    public function getCliente(): Cliente;
    public function getTipo(): string;
}

interface WithdrawalPolicyInterface {
    public function podeSacar(float $saldoAtual, float $valor): bool;
}

interface TransactionLoggerInterface {
    public function log(float $valor, string $tipo, ?string $origem = null, ?string $destino = null): void;
}

class Cliente {
    public function __construct(
        private string $nome,
        private string $cpf,
        private string $endereco,
        private string $telefone
    ) {}

    public function getInfo(): string {
        return "{$this->nome} ({$this->cpf}) - {$this->endereco} - {$this->telefone}";
    }
}

class SemLimitePolicy implements WithdrawalPolicyInterface {
    public function podeSacar(float $saldoAtual, float $valor): bool {
        return $valor > 0 && $valor <= $saldoAtual;
    }
}

class LimiteCreditoPolicy implements WithdrawalPolicyInterface {
    public function __construct(private float $limite) {}
    public function podeSacar(float $saldoAtual, float $valor): bool {
        return $valor > 0 && $valor <= ($saldoAtual + $this->limite);
    }
}

abstract class Conta implements ContaInterface {
    protected float $saldo = 0.0;

    public function __construct(
        protected string $numero,
        protected Cliente $cliente,
        protected string $tipo,
        protected WithdrawalPolicyInterface $withdrawPolicy
    ) {}

    public function depositar(float $valor): void {
        if ($valor <= 0) {
            throw new InvalidArgumentException("Valor de depósito inválido.");
        }
        $this->saldo += $valor;
    }

    public function sacar(float $valor): bool {
        if ($valor <= 0) return false;
        if (!$this->withdrawPolicy->podeSacar($this->saldo, $valor)) return false;
        $this->saldo -= $valor;
        return true;
    }

    public function getSaldo(): float { return $this->saldo; }
    public function getNumero(): string { return $this->numero; }
    public function getCliente(): Cliente { return $this->cliente; }
    public function getTipo(): string { return $this->tipo; }
}

class ContaCorrente extends Conta {
    public function __construct(string $numero, Cliente $cliente, float $limiteCredito = 500.0) {
        parent::__construct($numero, $cliente, "Corrente", new LimiteCreditoPolicy($limiteCredito));
    }
}

class ContaPoupanca extends Conta {
    public function __construct(string $numero, Cliente $cliente) {
        parent::__construct($numero, $cliente, "Poupança", new SemLimitePolicy());
    }
}

class EchoTransactionLogger implements TransactionLoggerInterface {
    public function log(float $valor, string $tipo, ?string $origem = null, ?string $destino = null): void {
        $from = $origem ? " [Origem: $origem]" : "";
        $to = $destino ? " [Destino: $destino]" : "";
        echo "Transação: {$tipo} de R$ " . number_format($valor, 2, ',', '.') . "{$from}{$to}\n";
    }
}

class TransferService {
    public function __construct(private TransactionLoggerInterface $logger) {}

    public function transferir(ContaInterface $origem, ContaInterface $destino, float $valor): bool {
        if ($valor <= 0) return false;
        if (!$origem->sacar($valor)) return false;
        $destino->depositar($valor);
        $this->logger->log($valor, "Transferência", $origem->getNumero(), $destino->getNumero());
        return true;
    }
}

class Banco {
    /** @var array<string, ContaInterface> */
    private array $contas = [];

    public function __construct(
        private string $nome,
        private TransactionLoggerInterface $logger,
        private TransferService $transferService
    ) {}

    public function criarConta(ContaInterface $conta): void {
        $this->contas[$conta->getNumero()] = $conta;
        $this->logger->log(0, "Conta criada: {$conta->getTipo()}", null, $conta->getNumero());
    }

    public function buscarConta(string $numero): ?ContaInterface {
        return $this->contas[$numero] ?? null;
    }

    public function listarContas(): void {
        echo "=== Contas do Banco {$this->nome} ===\n";
        foreach ($this->contas as $conta) {
            echo "[{$conta->getTipo()}] Nº {$conta->getNumero()} - Cliente: {$conta->getCliente()->getInfo()} - Saldo: R$ " . number_format($conta->getSaldo(), 2, ',', '.') . "\n";
        }
    }

    public function getTransferService(): TransferService {
        return $this->transferService;
    }
}


$logger = new EchoTransactionLogger();
$transferService = new TransferService($logger);
$banco = new Banco("Banco SOLID", $logger, $transferService);

$cliente1 = new Cliente("João", "111.222.333-44", "Rua A", "(11) 99999-0000");
$cliente2 = new Cliente("Maria", "555.666.777-88", "Rua B", "(21) 98888-0000");

$conta1 = new ContaCorrente("0001", $cliente1, 1000.0);
$conta2 = new ContaPoupanca("0002", $cliente2);

$conta1->depositar(1000);
$conta2->depositar(500);

$banco->criarConta($conta1);
$banco->criarConta($conta2);

$banco->listarContas();

$banco->getTransferService()->transferir($conta1, $conta2, 300);

$banco->listarContas();
