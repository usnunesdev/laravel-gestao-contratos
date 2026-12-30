# Arquitetura e regras de domínio

## Modelo

Uma área possui contratos, usuários e eventos de auditoria. Um contrato referencia um fornecedor e possui medições e documentos. A medição guarda o valor como inteiro em centavos. O saldo é calculado como valor contratado menos a soma das medições aprovadas; não existe saldo mutável que possa divergir do histórico.

O banco reforça valores positivos, ordem das datas, estados válidos e a presença de responsável e data em decisões concluídas. Chaves estrangeiras usam exclusão restrita nos registros financeiros.

Os formulários recebem valores no formato brasileiro (`1.234,56`) e convertem o texto em centavos inteiros na fronteira de gravação. A formatação e o cálculo não passam por ponto flutuante.

## Fluxo de medição

```mermaid
stateDiagram-v2
    [*] --> Rascunho
    Rascunho --> Pendente: fiscal envia
    Pendente --> Aprovada: gestor aprova dentro do saldo
    Pendente --> Recusada: gestor informa motivo
    Aprovada --> [*]
    Recusada --> [*]
```

Uma medição concluída não é reaberta. Uma correção precisa de um novo registro para preservar o histórico.

## Concorrência e auditoria

`SubmitMeasurement`, `ApproveMeasurement` e `RejectMeasurement` executam em transação. A decisão bloqueia primeiro a linha do contrato e depois a medição. O contrato serializa decisões que concorrem pelo mesmo saldo, mesmo quando tratam de medições diferentes. A atualização da medição e a inserção do evento de auditoria fazem commit ou rollback juntas.

`ConcurrentApprovalTest` inicia dois processos PHP, cada um com uma conexão PostgreSQL independente, para disputar a mesma sobra. O cenário mantém uma medição aprovada, duas candidatas maiores que o saldo restante e verifica que apenas uma transição é confirmada.

O histórico cobre criação e alteração de contratos, anexos, cadastro e alteração de perfil de usuário, envio, aprovação e recusa de medições. Eventos de decisão são persistidos junto com a transição financeira. Dados de arquivo e credenciais não são copiados para o histórico.

## Acesso

| Perfil | Contratos | Medições | Documentos | Decisões |
| --- | --- | --- | --- | --- |
| Consulta | Leitura na própria área | Leitura | Leitura e download na própria área | Nenhuma |
| Fiscal | Cria e edita contratos sem medições | Cria, edita rascunho próprio e envia | Envia documentos | Nenhuma |
| Gestor | Leitura na própria área | Leitura | Envia e baixa documentos na própria área | Aprova ou recusa pedido de outra pessoa |
| Administrador | Mantém órgãos, fornecedores, usuários e contratos de todas as áreas | Consulta | Envia e baixa em todas as áreas | Não recebe aprovação implícita |

Policies protegem os registros individuais. As consultas do Filament limitam os perfis operacionais à própria área. O perfil administrador é global na demonstração e possui acesso aos cadastros e consultas de todas as áreas. A ação de decisão repete as verificações de área e perfil dentro da transação e não aceita administradores.

## Arquivos

O formulário aceita PDF, JPEG e PNG com até 5 MiB. A aplicação confere MIME, extensão e assinatura do conteúdo, gera um caminho aleatório, mantém os arquivos no disco privado e guarda metadados no banco. O download passa por rota autenticada, autoriza a Policy do documento e envia `nosniff` e `private, no-store`.

## Limites conhecidos

- O perfil administrador tem acesso global à demonstração e pode manter órgãos, fornecedores e usuários. Os outros perfis ficam no escopo da própria área.
- Não há aditivos, prorrogação, reajuste, retenção, cadeia de aprovação ou integração de pagamento.
- A decisão depende de um gestor. Não existe assinatura eletrônica nem delegação.
- O histórico cobre os fluxos descritos acima; alterações em fornecedores e órgãos não geram eventos.
- Esta demonstração não foi implantada como serviço público e não usa dados reais.
