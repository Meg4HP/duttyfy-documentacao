# Duttyfy - Pagamentos via Pix

A API gera cobranças Pix e permite consultar a confirmação do pagamento.

Na Duttyfy, abra a aba [Integrações](https://app.duttyfy.net/dashboard/integrations) e clique em **Gerar URL** ao lado da chave exibida. O botão copia a URL base completa. Use essa URL diretamente no POST. Para consultar uma cobrança via GET, acrescente `?transactionId={transactionId}` à URL copiada.

A chave da API é única por usuário e deve ser mantida em sigilo.

## Gerar uma cobrança

**POST** `https://www.links-pagamentos.online/api-pix/SUA_CHAVE_ENCRIPTADA`

Envie o cabeçalho `Content-Type: application/json`.

### Corpo da requisição

| Campo | Tipo | Formato ou restrição |
| --- | --- | --- |
| `amount` | inteiro | Valor total em centavos. Mínimo de 100. |
| `description` | string | Descrição exibida na cobrança. |
| `customer` | objeto | Dados do comprador. |
| `customer.name` | string | Nome completo. |
| `customer.document` | string | CPF válido com exatamente 11 dígitos. |
| `customer.email` | string | Endereço de e-mail. |
| `customer.phone` | string | Telefone com DDD, somente dígitos. |
| `item` | objeto | Produto ou serviço cobrado. |
| `item.title` | string | Nome do produto ou serviço. |
| `item.price` | inteiro | Preço unitário em centavos. |
| `item.quantity` | inteiro | Quantidade de unidades. |
| `paymentMethod` | string | Valor fixo `PIX`. |
| `utm` | string | Opcional. Query string com pares `chave=valor` separados por `&`. |

```json
{
  "amount": 200,
  "description": "Pagamento via Pix",
  "customer": {
    "name": "Cliente Exemplo",
    "document": "12345678909",
    "email": "cliente@example.com",
    "phone": "11987654321"
  },
  "item": {
    "title": "Produto de exemplo",
    "price": 200,
    "quantity": 1
  },
  "paymentMethod": "PIX",
  "utm": "utm_source=facebook&utm_medium=cpc"
}
```

### Resposta

| Campo | Tipo | Descrição |
| --- | --- | --- |
| `pixCode` | string | Código Pix Copia e Cola retornado na geração. |
| `transactionId` | string | Identificador da transação. Preserve o valor para consultas. |
| `status` | string | Valor inicial documentado `PENDING`. |

```json
{
  "pixCode": "00020126870014br.gov.bcb.pix...",
  "transactionId": "e674f6ae-d2ff-41e3-94b7-5b2bdc1d6276",
  "status": "PENDING"
}
```

Apresente `pixCode` como código Pix Copia e Cola e guarde o `transactionId` para consultar a cobrança.

### Observações

**Muito importante** - Apesar de opcional, o campo `utm` deve receber a query string completa sempre que ela estiver disponível. Para rastrear a origem da venda, repasse todos os parâmetros da URL entre páginas, links e redirecionamentos, sem filtrar por `utm_*` nem por qualquer outro critério. Consulte o [script de repasse de parâmetros](https://github.com/Meg4HP/snippets-de-codigo/blob/main/repasse%20de%20parametros/README.md).

## Consultar uma cobrança

**GET** `https://www.links-pagamentos.online/api-pix/SUA_CHAVE_ENCRIPTADA?transactionId={transactionId}`

O parâmetro de consulta `transactionId` é obrigatório. Use o identificador retornado na criação.

### Resposta

| Campo | Tipo | Descrição |
| --- | --- | --- |
| `status` | string | `PENDING` enquanto aguarda pagamento ou `COMPLETED` quando pago. |
| `paidAt` | string | Somente quando `COMPLETED`. Data e hora em ISO 8601, com UTC (`Z`) no exemplo. |

```json
{
  "status": "COMPLETED",
  "paidAt": "2024-02-20T15:30:00Z"
}
```

## Receber um webhook

Ao gerar o Pix, registre no banco de dados o `transactionId` e os demais dados da cobrança que sua integração precisar armazenar. Ao receber o webhook, localize a transação por `_id.$oid` e atualize o status com o valor de `status` (`PENDING` ou `COMPLETED`).

Com exceção de `result` e `status`, os dados são os mesmos do momento de geração do pagamento.

### Corpo do webhook

| Campo | Tipo | Formato ou restrição |
| --- | --- | --- |
| `_id` | objeto | Contém o identificador da transação. |
| `_id.$oid` | string | Identificador da transação gerada. |
| `status` | string | `PENDING` ou `COMPLETED`. |
| `amount` | inteiro | Valor bruto em centavos. |
| `result` | inteiro | Valor líquido em centavos após as taxas. |
| `customer` | objeto | Inclui `name`, `document`, `email` e `phone` com os mesmos tipos do POST. |
| `utm` | string | Opcional. Parâmetros de rastreamento da cobrança. |
| `items` | objeto | Inclui `title`, `price` e `quantity` com os mesmos tipos de `item` no POST. |
| `paymentMethod` | string | Valor fixo `PIX`. |

```json
{
  "_id": {
    "$oid": "e674f6ae-d2ff-41e3-94b7-5b2bdc1d6276"
  },
  "status": "COMPLETED",
  "amount": 200,
  "result": 184,
  "customer": {
    "name": "Cliente Exemplo",
    "document": "12345678909",
    "email": "cliente@example.com",
    "phone": "11987654321"
  },
  "utm": "utm_source=facebook&utm_medium=cpc",
  "items": {
    "title": "Produto de exemplo",
    "price": 200,
    "quantity": 1
  },
  "paymentMethod": "PIX"
}
```

O [exemplo de recebimento em PHP](demo%20de%20recebimento%20de%20webhook.php) lê o corpo da requisição, registra o conteúdo em um arquivo de log e retorna HTTP 200.


## Erros

Nos erros listados na tabela, o campo `error` (string) contém a mensagem.

| Operação | Mensagens |
| --- | --- |
| Criação | `CPF inválido`, `Valor mínimo de R$ 1,00`, `Chave API inválida ou expirada` |
| Consulta | `Transação não encontrada`, `Chave API inválida ou expirada` |

### Provedor de pagamento indisponível (HTTP 400)

```json
{
  "message": "Provedor de pagamento indisponível no momento",
  "error": "Bad Request",
  "statusCode": 400
}
```

Troque de adquirente na aba [Adquirentes](https://app.duttyfy.net/dashboard/acquirers) ou entre em contato com um gerente de contas para solicitar a troca do grupo de adquirentes.
