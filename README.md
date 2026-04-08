# Importador CSV

Aplicacao web simples para importar, listar, buscar, editar e excluir registros a partir de arquivos CSV com delimitador `;`.

## Stack

- Frontend: Vue.js por CDN
- Backend: PHP 5.4 com Apache
- Banco: MySQL 5.7
- Ambiente: Docker Compose

## Como executar

Rodar os containers:

```bash
docker compose up -d --build
```

Acesse a aplicacao:

- App: [http://localhost:8080](http://localhost:8080)
- MySQL local: `localhost:3307`

Credenciais do banco para testar no DBeaver, TablePlus, MySQL Workbench etc.:

- Database: `csv_app`
- User: `csv_user`
- Password: `csv_pass`
- Root password: `root`

A tabela principal e:

- `registros`

Para parar:

```bash
docker compose down
```

Para parar e remover os dados do banco:

```bash
docker compose down -v
```

## Formato do CSV

O arquivo deve ter extensao `.csv`, usar `;` como delimitador e conter cabecalho. A primeira linha e ignorada.

Colunas esperadas:

```csv
nome;cpf;endereco;data_nascimento;valor
Maria Silva;12345678901;Rua A, 100;15/03/1990;1234,56
Joao Souza;98765432100;Av B, 200;1988-10-22;250.00
```

Regras aplicadas na importacao:

- `nome`, `cpf` e `endereco` sao obrigatorios.
- CPF e armazenado como string somente com digitos.
- `data_nascimento` aceita `dd/mm/aaaa` ou `aaaa-mm-dd`.
- `valor` aceita formato brasileiro ou decimal.
- CPFs duplicados sao ignorados com seguranca por indice unico no banco.

## Estrutura principal

- `docker-compose.yml`: stack do case.
- `docker/php54/Dockerfile`: imagem PHP 5.4 com Apache e PDO MySQL.
- `docker/php54/000-default.conf`: virtual host apontando para `backend/public`.
- `docker/mysql/init/01-schema.sql`: schema inicial da tabela `registros`.
- `backend/public/index.php`: tela unica da aplicacao.
- `backend/public/api/import.php`: importacao do CSV.
- `backend/public/api/list.php`: listagem e busca.
- `backend/public/api/update.php`: edicao.
- `backend/public/api/delete.php`: exclusao.
- `backend/public/assets/app.js`: frontend Vue.
- `backend/public/assets/app.css`: estilos.

## API

As respostas seguem o padrao:

```json
{
  "success": true,
  "message": "Mensagem da operacao.",
  "data": {}
}
```

Endpoints:

- `POST /api/import.php` com field `csv`
- `GET /api/list.php?q=parametro`
- `POST /api/update.php` com JSON do registro
- `POST /api/delete.php` com JSON `{ "id": 1 }`
