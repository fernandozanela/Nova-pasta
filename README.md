SRP: Transferência saiu de Conta e foi para TransferService.

OCP: Regras de saque viraram estratégias (WithdrawalPolicyInterface), permitindo novos tipos de conta sem mexer no código existente.

LSP: ContaCorrente e ContaPoupanca continuam compatíveis com ContaInterface.

ISP (enxuto): Definido contrato essencial ContaInterface; em projetos maiores, dá para separar leitura/escrita.

DIP: TransferService e Banco dependem de interfaces (ContaInterface, TransactionLoggerInterface) — logger concreto é injetado.