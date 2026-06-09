# Carteirinhas API

API em Laravel para gerenciar o ciclo de vida de carteirinhas digitais e impressas. O projeto cobre desde a solicitação externa e análise dos dados até aprovação, geração, impressão individual ou em lote e acompanhamento por status.

> Este repositório é uma versão adaptada para portfólio. Dados, tokens, URLs internas, nomes institucionais, arquivos de usuários e assets oficiais foram removidos ou substituídos por valores genéricos.

## Problema resolvido

O processo de emissão de carteirinhas envolve dados vindos de fontes diferentes, envio de foto e documentos, validação por uma equipe responsável, integração com um cadastro de pessoas e controle do que já foi aprovado ou impresso.

A API centraliza esse fluxo e mantém um histórico local de status, anexos e dados necessários para operação. A integração externa continua isolada, permitindo trocar o provedor sem espalhar chamadas HTTP pelos controllers.

## Minha participação

Neste projeto trabalhei principalmente na estruturação da API, modelagem do fluxo de carteirinhas, integração com a base externa de pessoas, upload de arquivos, regras de aprovação e recusa, impressão em lote e consultas quantitativas.

Também organizei o código em camadas com Form Requests, DTOs, Services, Repositories e API Resources. Para esta versão pública, removi dependências do ambiente original, dados locais e referências institucionais, preservando a lógica central do sistema.

## Funcionalidades

- Cadastro e atualização de carteirinhas.
- Integração genérica com API externa de pessoas e contatos.
- Upload e substituição de foto, termo e anexos.
- Consulta de carteirinha por CPF ou UUID.
- Geração do fluxo de impressão individual.
- Seleção e impressão em lote.
- Histórico e gestão de status.
- Cadastro externo para novas solicitações.
- Aprovação, recusa e retorno para correção.
- Notificações transacionais por e-mail.
- Indicadores por cargo, status, período e quantidade de solicitações.
- Exclusão lógica de registros.

## Stack

- PHP 8.1 ou superior.
- Laravel 10.
- Laravel Sanctum.
- Eloquent ORM.
- Form Requests.
- API Resources.
- DTOs.
- Service Layer.
- Repository Pattern.
- MySQL.
- PHPUnit 10.
- Laravel Pint.

O Sanctum está instalado e sua migration de tokens faz parte do projeto. No fluxo atual, as rotas administrativas validam o Bearer token em um serviço externo por meio do middleware `AuthenticateExternalUser`. Essa decisão representa a integração usada pelo sistema; em uma implantação isolada, o middleware pode ser substituído por `auth:sanctum`.

## Arquitetura

```text
app/
├── DTOs/             # Dados validados transportados entre as camadas
├── Enums/            # Valores fixos, como os status da carteirinha
├── Http/
│   ├── Controllers/  # Entrada HTTP e composição da resposta
│   ├── Middleware/   # Autenticação externa e headers de segurança
│   ├── Requests/     # Validação e normalização da entrada
│   └── Resources/    # Padronização da saída JSON
├── Models/           # Entidades Eloquent
├── Repositories/     # Persistência e comunicação com serviços externos
├── Services/         # Casos de uso e regras de negócio
└── Support/          # Objetos auxiliares reutilizáveis
```

### Responsabilidades

- **Controllers finos:** recebem o request, criam DTOs, chamam o service e retornam Resources.
- **Form Requests:** validam campos, arquivos, parâmetros de rota e mensagens em português.
- **DTOs:** evitam transportar arrays sem contrato entre HTTP e regra de negócio.
- **Services:** coordenam status, uploads, transações, aprovação, impressão e integrações.
- **Repositories:** concentram consultas Eloquent, acesso ao storage e chamadas à API externa.
- **API Resources:** mantêm o formato das respostas consistente.
- **Middlewares:** validam acesso administrativo, aplicam rate limit e configuram CSP/CORS.

## Fluxo principal

1. Uma pessoa envia uma solicitação externa com seus dados, foto e documento.
2. A API valida a entrada, consulta UF/município no serviço externo e salva a solicitação.
3. A equipe responsável consulta a fila de solicitações.
4. Uma solicitação pode ser recusada para correção ou aprovada.
5. Na aprovação, a pessoa é criada ou atualizada na API externa.
6. A carteirinha local é vinculada aos anexos e recebe o status correspondente.
7. A impressão pode ocorrer individualmente ou em lote.
8. Consultas quantitativas apoiam o acompanhamento da operação.

## Endpoints

Os exemplos usam apenas caminhos locais e valores fictícios.

| Método | Endpoint | Descrição |
| --- | --- | --- |
| `GET` | `/api/health` | Verifica se a API está disponível |
| `GET` | `/api/carteirinha` | Lista e filtra carteirinhas |
| `POST` | `/api/carteirinha/salvar` | Cria ou sincroniza uma carteirinha |
| `PUT` | `/api/carteirinha/atualizar` | Atualiza dados e arquivos |
| `POST` | `/api/carteirinha/imprimir` | Marca uma carteirinha como impressa |
| `GET` | `/api/carteirinha/impressao_massa` | Retorna itens para impressão em lote |
| `POST` | `/api/cadastro_externo/salvar` | Cria uma solicitação externa |
| `POST` | `/api/cadastro_externo/aceitar` | Aprova uma solicitação |
| `POST` | `/api/cadastro_externo_recusa/salvar` | Registra uma recusa |
| `GET` | `/api/quantidade/status` | Agrupa quantidades por status |
| `GET` | `/api/quantidade/cargos` | Agrupa quantidades por cargo |

Exemplo de chamada autenticada:

```bash
curl --request GET \
  --url "http://localhost:8000/api/carteirinha?page=1&per_page=20" \
  --header "Accept: application/json" \
  --header "Authorization: Bearer <TOKEN_LOCAL_OU_DE_SANDBOX>"
```

Exemplo de resposta:

```json
{
  "items": [],
  "success": true,
  "message": "Usuários retornados com sucesso",
  "meta": {
    "page": 1,
    "perPage": 20,
    "total": 0,
    "lastPage": 1
  }
}
```

## Execução local

### Pré-requisitos

- PHP 8.1+ com PDO, cURL, Fileinfo, OpenSSL e Mbstring.
- Composer 2.
- MySQL 8 ou compatível.

### Instalação

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

No PowerShell, a cópia do ambiente pode ser feita com:

```powershell
Copy-Item .env.example .env
```

A API ficará disponível em `http://localhost:8000/api`.

### Qualidade

```bash
vendor/bin/pint --test
vendor/bin/phpunit
composer validate --strict
composer audit
```

Os testes incluídos não dependem de credenciais externas. Testes de integração completos exigem MySQL e um serviço de pessoas em ambiente local ou sandbox.

## Variáveis de ambiente

| Variável | Uso |
| --- | --- |
| `APP_URL` | URL local da API |
| `FRONTEND_URL` | URL do frontend local |
| `DB_*` | Conexão com o banco |
| `PEOPLE_API_URL` | URL base da API externa de pessoas |
| `PEOPLE_API_TOKEN` | Token usado apenas por comandos de sincronização |
| `EXTERNAL_AUTH_SYSTEM_ID` | Identificador genérico do sistema no serviço de autenticação |
| `EXTERNAL_AUTH_ALLOWED_PROFILES` | Perfis autorizados, separados por vírgula |
| `CORS_ALLOWED_ORIGINS` | Origens autorizadas para chamadas HTTP |
| `CSP_FRAME_ANCESTORS` | Origens autorizadas a incorporar páginas/respostas |
| `BREVO_API_KEY` | Chave de sandbox ou produção para e-mail |
| `BREVO_SENDER_EMAIL` | Remetente das notificações |
| `NOTIFICATION_PORTAL_URL` | Link exibido nos e-mails |

Use apenas valores locais ou de sandbox no `.env`. O `.env.example` contém placeholders e pode ser versionado.


## Aviso

Este projeto foi adaptado exclusivamente para apresentação técnica. Ele não contém banco de produção, dados pessoais reais, tokens, chaves, URLs internas, documentos, fotos ou identidade visual da organização de origem.
