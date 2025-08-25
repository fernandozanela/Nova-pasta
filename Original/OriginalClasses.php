<?php


class Cliente {
    private string $nome;
    private string $cpf;
    private string $endereco;
    private string $telefone;

    public function __construct(string $nome, string $cpf, string $endereco, string $telefone) {
        $this->nome = $nome;
        $this->cpf = $cpf;
        $this->endereco = $endereco;
        $this->telefone = $telefone;
    }

    public function getInfo(): string {
        return "{$this->nome} (CPF: {$this->cpf}) - Endereço: {$this->endereco} - Tel: {$this->telefone}";
    }
}

class Conta {
    protected string $numero;
    protected float $saldo;
    protected Cliente $cliente;
    protected string $tipo;

    public function __construct(string $numero, Cliente $cliente, string $tipo) {
        $this->numero = $numero;
        $this->cliente = $cliente;
        $this->tipo = $tipo;
        $this->saldo = 0.0;
    }

    public function depositar(float $valor): bool {
        if ($valor > 0) {
            $this->saldo += $valor;
            return true;
        }
        return false;
    }

    public function sacar(float $valor): bool {
        if ($valor > 0 && $valor <= $this->saldo) {
            $this->saldo -= $valor;
            return true;
        }
        return false;
    }

    public function transferir(float $valor, Conta $destino): bool {
        if ($this->sacar($valor)) {
            $destino->depositar($valor);
            return true;
        }
        return false;
    }

    public function getSaldo(): float {
        return $this->saldo;
    }

    public function getNumero(): string {
        return $this->numero;
    }

    public function getCliente(): Cliente {
        return $this->cliente;
    }

    public function getTipo(): string {
        return $this->tipo;
    }
}

class ContaCorrente extends Conta {
    private float $limite;

    public function __construct(string $numero, Cliente $cliente, float $limite) {
        parent::__construct($numero, $cliente, "Corrente");
        $this->limite = $limite;
    }
}

class ContaPoupanca extends Conta {
    private float $rendimento;

    public function __construct(string $numero, Cliente $cliente, float $rendimento) {
        parent::__construct($numero, $cliente, "Poupança");
        $this->rendimento = $rendimento;
    }
}

class Transacao {
    private static int $contador = 1;
    private int $id;
    private DateTime $data;
    private float $valor;
    private string $tipo;

    public function __construct(float $valor, string $tipo) {
        $this->id = self::$contador++;
        $this->data = new DateTime();
        $this->valor = $valor;
        $this->tipo = $tipo;
    }

    public function registrar() {
        echo "Transação #{$this->id}: {$this->tipo} de R$ {$this->valor} em {$this->data->format('d/m/Y H:i:s')}\n";
    }
}

class Banco {
    private string $nome;
    /** @var Conta[] */
    private array $contas = [];

    public function __construct(string $nome) {
        $this->nome = $nome;
    }

    public function criarConta(Conta $conta) {
        $this->contas[] = $conta;
    }

    public function listarContas() {
        echo "=== Contas do Banco {$this->nome} ===\n";
        foreach ($this->contas as $conta) {
            echo "Conta: {$conta->getNumero()} | Tipo: {$conta->getTipo()} | Cliente: {$conta->getCliente()->getInfo()} | Saldo: {$conta->getSaldo()}\n";
        }
        echo "\n";
    }

    public function buscarConta(string $numero): ?Conta {
        foreach ($this->contas as $conta) {
            if ($conta->getNumero() === $numero) {
                return $conta;
            }
        }
        return null;
    }
}


function criar_dados_mock(): Banco {
    $banco = new Banco("Banco PHP");

    $cliente1 = new Cliente("João Silva", "123.456.789-00", "Rua A", "99999-1111");
    $cliente2 = new Cliente("Maria Souza", "987.654.321-00", "Rua B", "99999-2222");
    $cliente3 = new Cliente("Pedro Lima", "555.666.777-88", "Rua C", "99999-3333");

    $conta1 = new ContaCorrente("0001", $cliente1, 500);
    $conta2 = new ContaPoupanca("0002", $cliente2, 0.05);
    $conta3 = new ContaCorrente("0003", $cliente3, 300);

    $conta1->depositar(1000);
    $conta2->depositar(1500);
    $conta3->depositar(500);

    $banco->criarConta($conta1);
    $banco->criarConta($conta2);
    $banco->criarConta($conta3);

    return $banco;
}


$banco = criar_dados_mock();
$banco->listarContas();

$conta = $banco->buscarConta("0001");
if ($conta) {
    $conta->depositar(200);
    (new Transacao(200, "Depósito"))->registrar();
}

if ($conta) {
    $conta->sacar(150);
    (new Transacao(150, "Saque"))->registrar();
}

$origem = $banco->buscarConta("0002");
$destino = $banco->buscarConta("0003");
if ($origem && $destino) {
    $origem->transferir(300, $destino);
    (new Transacao(300, "Transferência"))->registrar();
}

$banco->listarContas();

