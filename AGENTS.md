# AGENTS.md

This is a Symfony application. `composer.json` gives the versions of Symfony and
PHP. `symfony.lock` lists the recipes that ran. Check both before you assume
that a package is installed.

## Installing packages

Before writing infrastructure code or adding a third-party library, check
whether a Symfony component does the job: Lock, Cache, HttpClient, Mailer,
Messenger, Scheduler, RateLimiter, Workflow... Usually there is one, and
`composer require` installs it.

## Configuration

- Since Symfony 8.2, each component is configured at its own root key:
  `messenger:`, `cache:`, `mailer:`, `validation:`... not under `framework:` as
  in older versions.
- `config/reference.php` describes every option of the installed bundles, and
  `config/schema.json` is their JSON schema, which editors use and `lint:yaml`
  checks when `opis/json-schema` is installed. Both are regenerated when the
  container is rebuilt in debug mode. Read them instead of guessing an option.
- Prefer attributes to configuration files: `#[Route]`, `#[IsGranted]`,
  `#[AsCommand]`, `#[AsEventListener]`, `#[AsMessageHandler]`, `#[Autowire]`,
  `#[Target]`... Services are autowired and autoconfigured, so a service
  definition in YAML is the last resort.
- Map request data with `#[MapRequestPayload]` and `#[MapQueryString]` on the
  arguments of an action. These attributes deserialize and validate the data,
  unlike `json_decode()`.
- `.env` is committed and contains default values only. Secrets go in
  `.env.local`, which is ignored by git, or in the vault
  (`bin/console secrets:set`).

## Running the app

- If `compose.yaml` runs services (database, mailer...), run commands through
  the Symfony CLI: `symfony console ...`, `symfony php bin/phpunit`. The CLI
  exposes the env vars of the running containers, and `bin/console` alone
  doesn't see them. `symfony serve -d` starts a web server.
- There's no need to clear the cache in dev: the kernel rebuilds what changed.
- When something fails, read `var/log/dev.log` and the profiler (`/_profiler`
  lists the last requests) before changing code.
- Makers (`bin/console make:*`) ask for missing arguments, and a
  non-interactive shell then waits forever. Pass all the arguments, with
  `--no-interaction`.

## Tests

`symfony/test-pack` provides PHPUnit: run `php bin/phpunit`. Extend
`WebTestCase` to test HTTP requests and `KernelTestCase` to test services. These
helpers replace a lot of setup code:

- `$client->loginUser($user)` instead of submitting a login form;
- `MessengerAssertionsTrait`: a message sent to an async transport isn't handled
  during a test. Call `consumeQueuedMessages()` and check what the handler did,
  such as the email it sent, or the handler stays untested;
- `#[UseRecord]` to record HTTP exchanges once and replay them, instead of
  calling real APIs;
- `ClockSensitiveTrait::mockTime()` to control the time.

## Writing

These rules apply to comments, commit messages, docs and anything written for
the team:

- Write plain, factual English, because many readers aren't native speakers.
  Write one idea per sentence and use verbs in their everyday sense. Repeat the
  noun instead of using a pronoun that makes the reader look back.
- State facts, not how good they are. Avoid words like "robust", "seamless",
  "powerful" or "simply", exclamation marks and emoji.
- Start with what changes for the reader, then explain why. Don't repeat what
  the code or the diff already shows.
- Use commas, colons and parentheses, not em-dashes.
- A commit message says what changed in one line, plus a sentence or two when
  the reason isn't obvious.

## Code

- Write a comment only for what the code can't say, such as a reason, a
  reference to a spec or a non-obvious constraint. Don't narrate the code.
- Don't set an option to its default value. `config/reference.php` shows the
  defaults.
- Fix a bug by writing a test that reproduces it first.
- Keep the diff to what the task needs: no unrelated renames, reformatting or
  refactoring.

## When a package gets in the way

These rules apply to bugs, missing features, slow code paths and APIs that make
the app write boilerplate, in Symfony or in any other package:

- Before you write a workaround, check that the problem is real. Reproduce it in
  a few lines, compare the installed version with the latest release, and
  search the issues and pull requests of the project.
- For a performance issue, measure it first, with the profiler or a benchmark,
  and keep the numbers.
- Keep the workaround small. Link the workaround to the upstream issue or pull
  request in a comment, so that it can be removed after the fix is released.
- Offer to report it upstream. Draft the issue with the reproduction or the
  numbers, or a pull request with a test when the fix is clear. Ask before
  posting anything, since it is published under the name of the person you
  work for.
- Report security issues privately, as the security policy of the project says,
  never in a public issue. For Symfony, see
  https://symfony.com/doc/current/contributing/code/security.html.

## Look it up

Symfony's APIs change between versions, and what you remember may be outdated.
The application can tell what exists:

- `bin/console debug:autowiring <keyword>`: the services you can type-hint;
- `bin/console debug:autoconfiguration <keyword>`: the attributes and interfaces
  that make a class a command, a listener, a voter, a message handler...;
- `bin/console debug:config <root key>`: the configuration as resolved;
- `bin/console debug:router`, `debug:container --env-vars`, `debug:messenger`,
  `debug:event-dispatcher`...;
- `bin/console lint:container`, `lint:yaml config/`, `lint:twig templates/`: to
  catch errors before running;
- `vendor/symfony/<package>/CHANGELOG.md`: what each version added, deprecated
  or removed. Read the sections of the recent versions before you use a
  component;
- the source and the docblocks in `vendor/`;
- https://symfony.com/doc/current/, switched to the version of `composer.json`
  when it differs.


## OpenSpec — specyfikacja systemu (język polski)

Projekt prowadzi specyfikację zachowania w **OpenSpec** (schemat `spec-driven`). Źródłem prawdy o tym, jak system działa dziś, jest katalog `openspec/specs/`:

- `openspec/specs/katalog-gier/spec.md` — strona `/gry`, karty gier, nagłówek, podsumowanie liczby wyników, pusty stan.
- `openspec/specs/filtrowanie-i-sortowanie/spec.md` — `q`, `type`, whitelist sortowań, paginacja (9/stronę), chipy i czyszczenie filtrów.
- `openspec/specs/szczegoly-gry/spec.md` — `/gry/{slug}`, metadane, opis, link sklepu, podobne gry, błąd 404.
- `openspec/specs/turbo-stimulus-i-assety/spec.md` — cały interfejs w React, debounce i fokus wyszukiwarki, Importmap/AssetMapper bez Node.js, stylówka Poziom Jeden.
- `openspec/specs/model-i-dane-gier/spec.md` — encja `Game` (`types`, `owner`) i tabela `games`, walidacje, migracje, baza testowa `_test`, 12 gier z fixtures, okładki SVG, testy WebTestCase.
- `openspec/specs/architektura-cqrs/spec.md` — moduły `src/Catalog/Game`, `src/Catalog/Dictionary`, `src/Auth`, `src/Legal`, `src/Blog`, `src/Settings`, `src/Newsletter` i `src/Shared` oraz ich warstwy, szyny `command.bus` i `query.bus`, komendy CLI.
- `openspec/specs/uwierzytelnianie-i-uzytkownicy/spec.md` — encja `User`, rejestracja z aktywacją mailową, `/login`, `/logout`, role i uprawnienia do gier.
- `openspec/specs/dokumenty-prawne/spec.md` — dokumenty prawne z bazy, popup, stopka i odnośnik przy rejestracji.
- `openspec/specs/blog/spec.md` — artykuły w plikach `content/blog/*.md`, `/blog` i dyskretny odnośnik w stopce.
- `openspec/specs/ustawienia-analityki-i-integracje/spec.md` — ustawienia analityki, GTM, Meta Pixel, zgody cookies, integracji i link Patronite w panelu admina.
- `openspec/specs/slownik-i-typy-gier/spec.md` — `DictionaryEntry`, `Game.types`, polskie etykiety typów.
- `openspec/specs/oceny-komentarze-i-zgloszenia/spec.md` — oceny, komentarze i zgłoszenia gier.
- `openspec/specs/strony-bledow/spec.md` — strona błędu 500.
- `openspec/specs/newsletter/spec.md` — zapis z potwierdzeniem mailowym, wypis, Symfony Mailer i Mailpit.
- `openspec/specs/panel-admina-i-formularze-react/spec.md` — `/panel`, `/admin`, komponenty React bez JSX, API JSON, upload okładek.
- `openspec/specs/srodowisko-docker-i-instalator/spec.md` — Docker Compose, Makefile, `install.sh`, brak deployu i Node.js, sama specyfikacja OpenSpec po polsku.

### Architektura

- Kod dzieli się na moduły `src/Catalog/Game`, `src/Catalog/Dictionary`, `src/Auth` (użytkownicy, rejestracja, logowanie), `src/Legal` (dokumenty prawne), `src/Blog` (artykuły z plików), `src/Settings` (analityka i integracje), `src/Newsletter` i `src/Shared` (szyny CQRS oraz wspólne porty). `Game` może zależeć od `Dictionary` i `Auth`; pozostałe moduły biznesowe nie zależą od siebie, a `Shared` nie zależy od modułów biznesowych.
- W `Application` każda komenda i każde zapytanie ma własny katalog z handlerem i DTO. Klasy wspólne dla kilku leżą w `Application/Common`.
- W każdym module zależności są skierowane do wewnątrz: `Domain` ← `Application` ← `Infrastructure` i `Presentation`.
- Identyfikatory encji to zawsze UUID (v7, nadawany w konstruktorze), nigdy `int`. Porównuj je przez `equals()`.
- Kontrolery i komendy CLI używają tylko `CommandBusInterface` i `QueryBusInterface`, nie repozytoriów.
- Przed oddaniem zmiany uruchom `make qa` (lint, PHP CS Fixer, PHP_CodeSniffer, Psalm, Infection). Te same kontrole uruchamia `.github/workflows/ci.yml`.
- `install.sh` jest generowany: po zmianie plików uruchom `bin/build-installer.sh`.

### Zasady językowe i formatu

- **Wszystko piszemy po polsku**: cele, opisy wymagań, nazwy wymagań i scenariuszy, kroki oraz dokumenty zmian (`proposal.md`, `design.md`, `tasks.md`).
- **Po angielsku zostawiamy wyłącznie składnię wymaganą przez parser OpenSpec**: nagłówki `## Purpose`, `## Requirements`, `## ADDED Requirements` / `MODIFIED` / `REMOVED` / `RENAMED`, prefiksy `### Requirement:` i `#### Scenario:`, kroki `- **WHEN**`, `- **GIVEN**`, `- **THEN**`, `- **AND**` oraz słowa normatywne `SHALL` / `MUST`.
- Każde wymaganie ma co najmniej jeden `#### Scenario:` z `- **WHEN**` i `- **THEN**`; opis wymagania ma <= 500 znaków, a `Purpose` w głównym specu >= 50 znaków.
- Zasady te są też zapisane w `openspec/config.yaml` (`context` i `rules`), więc generowane artefakty mają automatycznie powstawać po polsku.

### Praca ze zmianami (OpenCode)

W katalogu `.agents/skills/` są zainstalowane oficjalne skille OpenSpec dla OpenCode (`openspec`, `openspec-propose`, `openspec-apply-change`, `openspec-update-change`, `openspec-sync-specs`, `openspec-archive-change`, `openspec-explore`). Stosuj workflow:

1. **Propozycja** — zanim zmienisz zachowanie aplikacji, utwórz zmianę w `openspec/changes/<nazwa-zmiany>/` (delta `specs/...`, `proposal.md`, `design.md`, `tasks.md`) albo skorzystaj ze skilla `openspec-propose`.
2. **Implementacja** — realizuj zadania ze `tasks.md` (skill `openspec-apply-change`), trzymając się specyfikacji i zasad projektu (Docker Compose, brak Node.js, brak skryptów deployowych).
3. **Synchronizacja / archiwizacja** — po wdrożeniu przenieś delty do `openspec/specs/` (skill `openspec-sync-specs`) i zarchiwizuj zmianę do `openspec/changes/archive/` (`openspec-archive-change`).

### Walidacja specyfikacji

Sama aplikacja nie potrzebuje Node.js ani CLI OpenSpec. Opcjonalnie, przy edycji specyfikacji na komputerze z Node.js (lub z globalnie zainstalowanym CLI `openspec`), możesz sprawdzić poprawność plików:

```bash
npx -y @fission-ai/openspec@latest validate --all --strict --no-interactive
npx -y @fission-ai/openspec@latest list --specs
```

Możesz też ustawić `OPENSPEC_TELEMETRY=0`, aby wyłączyć anonimowe statystyki CLI.
