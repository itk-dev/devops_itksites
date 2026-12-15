# DevOps - ITKsites

[![Woodpecker](https://img.shields.io/badge/woodpecker-prod|stg-blue.svg?style=flat-square&logo=data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIyMiIgaGVpZ2h0PSIyMiI+PHBhdGggZmlsbD0iI2ZmZiIgZD0iTTEuMjYzIDIuNzQ0QzIuNDEgMy44MzIgMi44NDUgNC45MzIgNC4xMTggNS4wOGwuMDM2LjAwN2MtLjU4OC42MDYtMS4wOSAxLjQwMi0xLjQ0MyAyLjQyMy0uMzggMS4wOTYtLjQ4OCAyLjI4NS0uNjE0IDMuNjU5LS4xOSAyLjA0Ni0uNDAxIDQuMzY0LTEuNTU2IDcuMjY5LTIuNDg2IDYuMjU4LTEuMTIgMTEuNjMuMzMyIDE3LjMxNy42NjQgMi42MDQgMS4zNDggNS4yOTcgMS42NDIgOC4xMDdhLjg1Ny44NTcgMCAwMC42MzMuNzQ0Ljg2Ljg2IDAgMDAuOTIyLS4zMjNjLjIyNy0uMzEzLjUyNC0uNzk3Ljg2LTEuNDI0Ljg0IDMuMzIzIDEuMzU1IDYuMTMgMS43ODMgOC42OTdhLjg2Ni44NjYgMCAwMDEuNTE3LjQxYzIuODgtMy40NjMgMy43NjMtOC42MzYgMi4xODQtMTIuNjc0LjQ1OS0yLjQzMyAxLjQwMi00LjQ1IDIuMzk4LTYuNTgzLjUzNi0xLjE1IDEuMDgtMi4zMTggMS41NS0zLjU2Ni4yMjgtLjA4NC41NjktLjMxNC43OS0uNDQxbDEuNzA3LS45ODEtLjI1NiAxLjA1MmEuODY0Ljg2NCAwIDAwMS42NzguNDA4bC42OC0yLjg1OCAxLjI4NS0yLjk1YS44NjMuODYzIDAgMTAtMS41ODEtLjY4N2wtMS4xNTIgMi42NjktMi4zODMgMS4zNzJhMTguOTcgMTguOTcgMCAwMC41MDgtMi45ODFjLjQzMi00Ljg2LS43MTgtOS4wNzQtMy4wNjYtMTEuMjY2LS4xNjMtLjE1Ny0uMjA4LS4yODEtLjI0Ny0uMjYuMDk1LS4xMi4yNDktLjI2LjM1OC0uMzc0IDIuMjgzLTEuNjkzIDYuMDQ3LS4xNDcgOC4zMTkuNzUuNTg5LjIzMi44NzYtLjMzNy4zMTYtLjY3LTEuOTUtMS4xNTMtNS45NDgtNC4xOTYtOC4xODgtNi4xOTMtLjMxMy0uMjc1LS41MjctLjYwNy0uODktLjkxM0M5LjgyNS41NTUgNC4wNzIgMy4wNTcgMS4zNTUgMi41NjljLS4xMDItLjAxOC0uMTY2LjEwMy0uMDkyLjE3NW0xMC45OCA1Ljg5OWMtLjA2IDEuMjQyLS42MDMgMS44LTEgMi4yMDgtLjIxNy4yMjQtLjQyNi40MzYtLjUyNC43MzgtLjIzNi43MTQuMDA4IDEuNTEuNjYgMi4xNDMgMS45NzQgMS44NCAyLjkyNSA1LjUyNyAyLjUzOCA5Ljg2LS4yOTEgMy4yODgtMS40NDggNS43NjMtMi42NzEgOC4zODUtMS4wMzEgMi4yMDctMi4wOTYgNC40ODktMi41NzcgNy4yNTlhLjg1My44NTMgMCAwMC4wNTYuNDhjMS4wMiAyLjQzNCAxLjEzNSA2LjE5Ny0uNjcyIDkuNDZhOTYuNTg2IDk2LjU4NiAwIDAwLTEuOTctOC43MTFjMS45NjQtNC40ODggNC4yMDMtMTEuNzUgMi45MTktMTcuNjY4LS4zMjUtMS40OTctMS4zMDQtMy4yNzYtMi4zODctNC4yMDctLjIwOC0uMTgtLjQwMi0uMjM3LS40OTUtLjE2Ny0uMDg0LjA2LS4xNTEuMjM4LS4wNjIuNDQ0LjU1IDEuMjY2Ljg3OSAyLjU5OSAxLjIyNiA0LjI3NiAxLjEyNSA1LjQ0My0uOTU2IDEyLjQ5LTIuODM1IDE2Ljc4MmwtLjExNi4yNTktLjQ1Ny45ODJjLS4zNTYtMi4wMTQtLjg1LTMuOTUtMS4zMy01Ljg0LTEuMzgtNS40MDYtMi42OC0xMC41MTUtLjQwMS0xNi4yNTQgMS4yNDctMy4xMzcgMS40ODMtNS42OTIgMS42NzItNy43NDYuMTE2LTEuMjYzLjIxNi0yLjM1NS41MjYtMy4yNTIuOTA1LTIuNjA1IDMuMDYyLTMuMTc4IDQuNzQ0LTIuODUyIDEuNjMyLjMxNiAzLjI0IDEuNTkzIDMuMTU2IDMuNDJ6bS0yLjg2OC42MmExLjE3NyAxLjE3NyAwIDEwLjczNi0yLjIzNiAxLjE3OCAxLjE3OCAwIDEwLS43MzYgMi4yMzd6Ii8+PC9zdmc+Cg==)](https://woodpecker.itkdev.dk/repos/2)
[![GitHub Release](https://img.shields.io/github/v/release/itk-dev/devops_itksites?style=flat-square&logo=data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCA0NDggNTEyIj48IS0tIUZvbnQgQXdlc29tZSBGcmVlIDYuNy4yIGJ5IEBmb250YXdlc29tZSAtIGh0dHBzOi8vZm9udGF3ZXNvbWUuY29tIExpY2Vuc2UgLSBodHRwczovL2ZvbnRhd2Vzb21lLmNvbS9saWNlbnNlL2ZyZWUgQ29weXJpZ2h0IDIwMjUgRm9udGljb25zLCBJbmMuLS0+PHBhdGggZmlsbD0iI2ZmZiIgZD0iTTAgODBMMCAyMjkuNWMwIDE3IDYuNyAzMy4zIDE4LjcgNDUuM2wxNzYgMTc2YzI1IDI1IDY1LjUgMjUgOTAuNSAwTDQxOC43IDMxNy4zYzI1LTI1IDI1LTY1LjUgMC05MC41bC0xNzYtMTc2Yy0xMi0xMi0yOC4zLTE4LjctNDUuMy0xOC43TDQ4IDMyQzIxLjUgMzIgMCA1My41IDAgODB6bTExMiAzMmEzMiAzMiAwIDEgMSAwIDY0IDMyIDMyIDAgMSAxIDAtNjR6Ii8+PC9zdmc+)](https://github.com/itk-dev/devops_itksites/releases)
[![GitHub Actions Workflow Status](https://img.shields.io/github/actions/workflow/status/itk-dev/devops_itksites/pr.yaml?style=flat-square&logo=github)](https://github.com/itk-dev/devops_itksites/actions/workflows/pr.yaml)
[![Codecov](https://img.shields.io/codecov/c/github/itk-dev/devops_itksites?style=flat-square&logo=codecov)](https://codecov.io/gh/itk-dev/devops_itksites)
[![GitHub last commit](https://img.shields.io/github/last-commit/itk-dev/devops_itksites?style=flat-square)](https://github.com/itk-dev/devops_itksites/commits/develop/)
[![GitHub License](https://img.shields.io/github/license/itk-dev/devops_itksites?style=flat-square)](https://github.com/itk-dev/devops_itksites/blob/develop/LICENSE)
[![AGENTS.md](https://img.shields.io/badge/%F0%9F%A4%96_AGENTS.md-AI%20ready-8A2BE2?style=flat-square)](https://github.com/itk-dev/devops_itksites/blob/develop/AGENTS.md)

This is our internal server and site registration tool. It works in tandem with our
[ITK sites server harvester](https://github.com/itk-dev/devops_itkServerHarvest).
The harvester is installed by default on all servers, and runs at intervals and collects
information about sites and installations running on the server. These are sent as
`DetectionResults` to ITKsites where they are analysed and processed.

This allows us to monitor

- What is installed and running
- Which sites/domains we are hosting
- What docker images we are running
- What packages and modules we are running
- If there are known CVE's for the packages/modules
- What git repositories we are hosting

Additionally we can register and document

- All OpenID Connect setups
- All Services Certificates

Servers, OpenID Connect setups, Services Certificates must be created and maintained manually.
All other information is kept up to date by analysing the DetectionResults.

## Architecture

This is a Symfony 6 project build with api-platform 3.x and EasyAdmin.

Api-platform provides a simple REST api for POST'ing the DetectionResults.
These are then processed asynchronously by a series of message handlers.

EasyAdmin is used to provide an interface to view and search the analyzed data,
as well as editing the data that must updated manually.

The system is build so that all analyzed data can be truncated safely and rebuild
by "replaying" the DetectionResults. This means that care must be taken when
manually maintained data and auto updated data must have cross references.

## API

Authenticated users can access a simple read-only API – see the API documentation on `/api/docs` for details.

### API keys

Run the `app:user:set-api-key` console command to set the API for a user:

``` shell
docker compose exec phpfpm php bin/console app:user:set-api-key <user-id>
```

Use the API key to make an authenticated request, e.g.

``` shell
curl --header 'accept: application/json' --header 'authorization: Apikey <the API key>' https://itksites.local.itkdev.dk/api/sites
```

## Health checks

Three endpoints report on the application, in increasing order of detail:

| Endpoint | Access | Checks |
| --- | --- | --- |
| `/health/live` | Public | Nothing – only that the app responds |
| `/health/ready` | Public | All checks, aggregated status only |
| `/health/detail` | `ITKBasicAuth` in Traefik | Per-check results and timings |

`/health/ready` answers `200` when everything is well and `503` when it is not.
It deliberately does not say *what* is wrong – point monitoring at this one and
read `/health/detail` when it goes red:

``` shell
curl --silent https://itksites.local.itkdev.dk/health/detail | jq
```

The checks cover the database, the RabbitMQ messenger transport, the freshness
of the most recent detection result and the expiry of the OIDC client secret.
The freshness check catches an ingest pipeline that has stopped while the
application itself is still serving requests. The client secret check catches
the expiry that breaks every login at once.

`HEALTH_INGEST_MAX_AGE` sets how old the most recent detection result may be
before ingest is reported as degraded.

`AZURE_AZ_OIDC_CLIENT_SECRET_EXPIRES_AT` is where the client secret check reads
the date. It reports degraded only once that date has passed, so watch
`days_remaining` in the detail payload rather than waiting for it to go red. With
no date configured the check reports skipped, which means nothing is watching the
secret.

Results are cached for `HEALTH_CACHE_TTL` seconds so that polling does not turn
into load on the dependencies. The cache is the dedicated, filesystem-backed
`cache.health` pool in `config/packages/cache.yaml` – it has to keep working
while the database and the broker are down, and the adapter can be swapped
there without touching code.

`^/health` is excluded from the Symfony firewalls: both user providers are
Doctrine entity providers, so an authenticated endpoint would fail to
authenticate during a database outage and answer `500` rather than reporting
that the database is down.

## Development

```sh
docker compose pull
docker compose up --detach
docker compose exec phpfpm composer install
docker compose exec phpfpm bin/console doctrine:migrations:migrate --no-interaction
```

Then create a `.env.local` file to set secrets for your local setup.

### OpenID Connect

All user access is controlled by OpenID Connect. Locally the login runs against a
mock identity provider, defined as the `idp` service in `docker-compose.override.yml`
— the real provider has no redirect URI registered for a developer machine.

Start it with the rest of the stack:

```shell
docker compose up --detach
```

Then open <https://itksites.local.itkdev.dk/admin> and pick "Authorize as admin" or
"Authorize as user" on the mock's page, which hands back the claims for that subject.
Both identities are defined in the compose file, and their claims must include `name`
and `upn`, which `AzureOIDCAuthenticator` reads.

The identities are the fixture users: `admin` is `admin@example.com` (`ROLE_ADMIN`) and
`user` is `user@example.com` (`ROLE_USER`, denied access to the admin). Without
fixtures, the first login creates the user with `ROLE_ADMIN`.

The mock creates new signing keys when its container restarts, while the application
caches the old ones. If a login then fails with `"kid" invalid`, clear the cache:

```shell
docker compose exec phpfpm bin/console cache:pool:clear cache.app
```

`.env.dev` carries the settings, so there is nothing to add to `.env.local` for an
ordinary setup. To develop against a real provider instead, override them there:

```dotenv
###> itk-dev/openid-connect-bundle ###
AZURE_AZ_OIDC_METADATA_URL=<value>
AZURE_AZ_OIDC_CLIENT_ID=<value>
AZURE_AZ_OIDC_CLIENT_SECRET=<value>
AZURE_AZ_OIDC_REDIRECT_URI=https://itksites.local.itkdev.dk/openid-connect/generic
AZURE_AZ_OIDC_ALLOW_HTTP=false
###< itk-dev/openid-connect-bundle ###
```

> [!NOTE]
> `AZURE_AZ_OIDC_ALLOW_HTTP=true` in `.env.dev` is what lets the application talk to
> the mock over http inside the docker network. It must never be true anywhere else:
> since `itk-dev/openid-connect` 5.1 it governs every endpoint the discovery document
> announces, not only the metadata URL.

The mock accepts the PKCE challenge the bundle sends but does not verify it, so a
successful login here does not prove PKCE works against Azure.

### Fixtures

There are not implemented on

- sites
- installations
- domains

This is due to automated processes and scripts that listen from sites and data
is therefore not relevant to have. The architecture makes it possible to delete
all the above data.

#### Load fixtures

```sh
docker compose exec phpfpm composer fixtures
```

After loading fixtures, log in as `admin` through the mock identity provider, see
[OpenID Connect](#openid-connect).

### Job queues and handlers

All processing of Detctionresults is done in a series of message handlers. To
run these do either:

```shell
docker compose exec phpfpm composer queues
```

or

```shell
docker compose exec phpfpm bin/console messenger:consume async -vvv
```

### Assets

We use [Symfony Reprise](https://symfony.com/bundles/reprise/current/index.html)
with [Vite](https://vite.dev) to build assets:

```sh
docker compose run --rm node yarn install
docker compose run --rm node yarn build
```

Use

```sh
docker compose run --rm node yarn watch
```

during development to automatically rebuild assets when source files change.

### Coding standards

```sh
docker compose run --rm node yarn coding-standards-check
```

### 🤖 AI coding agents

This project includes an [`AGENTS.md`](AGENTS.md) file that provides project
context for AI coding agents. The file describes the project architecture,
technology stack, development commands, CI/CD setup, and coding conventions.

`CLAUDE.md` contains only `@AGENTS.md`, because Claude Code reads `CLAUDE.md`
and not `AGENTS.md`. Write project context in `AGENTS.md`.

Tool-specific configuration (permissions, hooks, plugins) lives in `.claude/`
and is not portable across tools.

#### Claude Code plugins

The following plugins are enabled in `.claude/settings.json`:

| Plugin              | Purpose                                                                     | Source                                                                       |
| ------------------- | --------------------------------------------------------------------------- | ---------------------------------------------------------------------------- |
| `php-lsp`           | PHP language server for type-aware code intelligence                        | [claude-plugins-official](https://github.com/anthropics/claude-code-plugins) |
| `context7`          | Up-to-date documentation lookup for Symfony, Doctrine, API Platform, etc.   | [claude-plugins-official](https://github.com/anthropics/claude-code-plugins) |
| `code-review`       | Pull request code review                                                    | [claude-plugins-official](https://github.com/anthropics/claude-code-plugins) |
| `code-simplifier`   | Suggests clarity and maintainability improvements                           | [claude-plugins-official](https://github.com/anthropics/claude-code-plugins) |
| `security-guidance` | Flags potential security issues (OWASP, injection, etc.)                    | [claude-plugins-official](https://github.com/anthropics/claude-code-plugins) |
| `playwright`        | Browser automation for debugging and testing the EasyAdmin UI               | [claude-plugins-official](https://github.com/anthropics/claude-code-plugins) |
| `feature-dev`       | Guided feature development with codebase exploration and architecture focus | [claude-plugins-official](https://github.com/anthropics/claude-code-plugins) |
| `itkdev-tools`      | ITK Dev workflows, standards and code review                                | [itkdev-marketplace](https://github.com/itk-dev/itkdev-claude-plugins)       |

> **Note:** The `php-lsp` plugin requires [Intelephense](https://intelephense.com/)
> installed globally: `npm install -g intelephense`. All other plugins work
> without additional dependencies.

#### Claude Code agents

Custom agents in `.claude/agents/` automate multi-step workflows:

| Agent              | Purpose                                                           |
| ------------------ | ----------------------------------------------------------------- |
| `pr-readiness`     | Runs all CI-equivalent checks locally before creating a PR        |
| `create-migration` | Generates and validates a Doctrine migration after entity changes |

#### Claude Code skills

Custom skills in `.claude/skills/` provide repeatable task shortcuts:

| Skill             | Invocation         | Purpose                                               |
| ----------------- | ------------------ | ----------------------------------------------------- |
| `update-api-spec` | `/update-api-spec` | Regenerate and stage OpenAPI spec files after changes |
| `easyadmin`       | Automatic          | EasyAdmin 5 API and patterns (generated)              |
| `mate-*`          | Automatic          | Symfony AI Mate diagnostics (generated)               |

`easyadmin:ai:update` generates the `easyadmin` skill, and `mate discover`
generates the `mate-*` skills. Do not edit these skills.

#### Claude Code hooks

Hooks in `.claude/settings.json` run automatically on tool events:

| Hook           | Trigger        | Purpose                                                |
| -------------- | -------------- | ------------------------------------------------------ |
| Docker start   | `SessionStart` | Starts Docker services on session start                |
| Prerequisites  | `SessionStart` | Warns when `jq` or `intelephense` is missing           |
| PHP-CS-Fixer   | `PostToolUse`  | Auto-formats PHP files on edit                         |
| PHPStan        | `PostToolUse`  | Runs static analysis on edited PHP files               |
| Twig-CS-Fixer  | `PostToolUse`  | Auto-formats Twig templates on edit                    |
| Composer norm  | `PostToolUse`  | Normalizes `composer.json` on edit                     |
| Prettier       | `PostToolUse`  | Auto-formats JS, CSS and YAML files on edit            |
| Markdownlint   | `PostToolUse`  | Fixes Markdown files on edit                           |
| Lock guard     | `PreToolUse`   | Blocks edits to lock, generated and local-only files   |
| Container lint | `Stop`         | Validates Symfony DI container before stopping         |
