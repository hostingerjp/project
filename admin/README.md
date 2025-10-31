# Admin Dashboard (HTML, PHP, Bootstrap) - MySQL Edition

Projeto exemplo de painel de administração com:
- Login simples (PHP + sessions)
- Configuração de credenciais de API / PIX (salvas em `config.json`)
- Histórico de pagamentos aprovados (MySQL)
- Dashboard com estatísticas e gráfico (Chart.js)
- Arquitetura pensada para integração com API de pagamentos do Banco Inter (placeholders)

## Requisitos
- PHP 8+ com PDO + PDO_MySQL habilitado
- Servidor web (Apache / Nginx) apontando para esta pasta
- MySQL ou MariaDB acessível (local ou remoto)

## Configuração inicial
1. Copie `config.json` e edite os dados do MySQL (`db_host`, `db_name`, `db_user`, `db_pass`) e as credenciais do admin.
2. Execute `db_init_mysql.php` pelo navegador ou CLI para criar a tabela `payments` e inserir dados de exemplo:
   `http://localhost/admin_dashboard_mysql/db_init_mysql.php`
3. Acesse `index.php` e faça login:
   - Usuário padrão: `admin`
   - Senha padrão: `changeme`

## Observações
- Em produção, proteja o `config.json` e use variáveis de ambiente / cofre de segredos.
- Implemente password hashing e proteção CSRF antes de usar em produção.


## Integração com Banco Inter
- Use `settings.php` para configurar `client_id`, `client_secret`, `psp_base` e os caminhos opcionais `pix_emit_path`, `boleto_emit_path`.
- Endpoint POST `create_charge.php` para criar cobranças:
  - method: PIX or BOLETO
  - amount: decimal (e.g. 123.45) or cents integer (e.g. 12345)
  - payer: nome do pagador
  - external_id: id externo único (txid)
  - due_date: opcional (YYYY-MM-DD)

Example CURL:
```
curl -X POST https://your-host/create_charge.php -d "method=PIX&amount=12.50&payer=Joao&external_id=TX123"
```


# Production checklist and env examples

Set the following environment variables on your server (do not store secrets in config.json in production):

```
ADMIN_USER=admin
ADMIN_PASS=strong_password_here
ADMIN_API_TOKEN=some-long-secret-token
DB_HOST=127.0.0.1
DB_NAME=payments_db
DB_USER=dbuser
DB_PASS=dbpass
PAYMENT_CLIENT_ID=your_client_id
PAYMENT_CLIENT_SECRET=your_client_secret
PSP_BASE=https://api-homologacao.bancointer.com.br
PIX_EMIT_PATH=/pix/v1/cob
BOLETO_EMIT_PATH=/cobranca-boletos/v1/emitir
WEBHOOK_SECRET=your_webhook_shared_secret
```

- `ADMIN_API_TOKEN` must be provided as header `X-ADMIN-TOKEN` when calling `create_charge.php`.
- Webhook endpoint: `https://your-host/webhook_inter.php` must be registered at the PSP and will require header `X-WEBHOOK-SECRET` matching `WEBHOOK_SECRET`.

Admin default credentials (set via env in production):
- user: admin
- pass: Cj9A(U1floRyb1N%

Be sure to change them immediately.
