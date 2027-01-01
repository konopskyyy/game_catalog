# Środowisko Docker, Makefile i instalator Specification

## Purpose

Zdolność opisuje lokalne środowisko uruchomieniowe oparte wyłącznie na Docker Compose (PHP 8.4-FPM, Nginx, PostgreSQL 16), wygodę obsługi przez `Makefile` oraz równoważne komendy `docker compose`, samodzielny instalator `install.sh` działający z pustego katalogu i dokumentację OpenSpec prowadzoną po polsku.

## Requirements

### Requirement: Porty publikowane i połączenie z bazą danych

Usługa `nginx` SHALL publikować port `${HTTP_PORT:-8080}` (na wszystkich interfejsach port 80 kontenera), a `database` publikuje port wyłącznie na loopbacku `127.0.0.1:${DB_PORT:-5433}:5432`; wewnątrz sieci Compose serwis `php` łączy się z bazą pod hostem `database` na porcie `5432` (baza `game_catalog`, użytkownik `app`, `serverVersion=16`).

#### Scenario: Dostęp do aplikacji i bazy z hosta

- **WHEN** kontenery są uruchomione z domyślnymi lub wybranymi przez instalator portami w `.env`
- **THEN** aplikacja odpowiada pod `http://localhost:${HTTP_PORT}/gry`, a PostgreSQL przyjmuje połączenia z hosta pod `127.0.0.1:${DB_PORT}`

#### Scenario: Izolacja wewnętrzna połączenia PHP z bazą

- **WHEN** wykonywana jest komenda `bin/console` w kontenerze `php`
- **THEN** `DATABASE_URL` wskazuje host `database` i port `5432` (wewnętrzny port PostgreSQL w sieci Dockera, niezależny od `DB_PORT` na hoście)

### Requirement: Uprawnienia plików i działanie kontenera PHP bez roota

Kontener `php` SHALL uruchamiać się z UID i GID użytkownika hosta (`user: "${USER_ID:-1000}:${GROUP_ID:-1000}"`), a obraz PHP ma przekonfigurowane konto `www-data` na te wartości, pulę FPM nasłuchującą na `0.0.0.0:9000` i domyślnie wyłączony plik PID (bez dyrektywy `pid` w plikach puli); usługa `nginx` montuje kod aplikacji w trybie tylko do odczytu (`:ro`) i używa `resolver 127.0.0.11` dla `fastcgi_pass`.

#### Scenario: Brak plików należących do roota w katalogu var

- **WHEN** aplikacja działa i generuje cache (`var/cache`), logi (`var/log`) oraz pliki pobranych paczek w `assets/vendor/`
- **THEN** utworzone pliki i katalogi należą do UID użytkownika hosta, a nie do użytkownika `root`

### Requirement: Wersje Symfony, PHP i pakiety projektu

Projekt SHALL używać `symfony/skeleton` w linii `8.2.*` (`symfony/framework-bundle` 8.2) na PHP 8.4 z opcją `extra.symfony.allow-contrib: true` (oraz `SYMFONY_ALLOW_CONTRIB=1` przy instalacji), pakietu `symfony/webapp-pack` i deweloperskiego `doctrine/doctrine-fixtures-bundle`, a po kopiowaniu projektu z katalogu tymczasowego usuwa pliki `compose.override.yaml`, `docker-compose*.yml` i `Dockerfile` wygenerowane przez receptury Flex.

#### Scenario: Brak konfliktu override Compose z receptur Doctrine i Mailera

- **WHEN** projekt pochodzący z `install.sh` jest uruchamiany przez `docker compose config`
- **THEN** w katalogu nie występuje `compose.override.yaml`, a skonfigurowane porty i zmienne pochodzą wyłącznie z kanonicznego `compose.yaml` i `.env`

#### Scenario: Rejestracja bundle'i zgodna z Symfony 8.2

- **WHEN** uruchomione zostanie `bin/console lint:container` oraz `bin/console debug:container`
- **THEN** kontener DI buduje się bez błędów, a `AssetMapperBundle` i `ValidationBundle` są aktywne dzięki atrybutom `#[RequiredBundle]` w Symfony 8.2

### Requirement: Samodzielny instalator install.sh z pustego katalogu

Plik `install.sh` (wykonywalny) SHALL budować cały projekt od zera w pustym katalogu lub katalogu zawierającym tylko `install.sh` — tworząc pliki Dockera, instalując zależności z `composer.lock` wyłącznie w kontenerze PHP 8.4, odtwarzając kod, style, okładki, migrację, fixtures, `Makefile`, `README.md` i OpenSpec, uruchamiając walidacje i testy oraz sprawdzając odpowiedź HTTP `200` pod `/gry` — i nie może zawierać żadnych mechanizmów ani skryptów deployu na serwery zewnętrzne (Mikrus, Cytrus).

#### Scenario: Wymagania wstępne i ochrona przed nadpisaniem projektu

- **WHEN** `install.sh` uruchomiono w katalogu, w którym istnieje już `composer.json`, albo bez działającego Dockera / `python3`
- **THEN** skrypt kończy się natychmiast błędem i czytelnym komunikatem po polsku (na stderr), nie modyfikując istniejącego projektu.

#### Scenario: Dobór wolnych portów i zapis do .env

- **WHEN** port 8080 lub 5433 na loopbacku hosta jest zajęty (lub `HTTP_PORT`/`DB_PORT` podano w środowisku wywołania)
- **THEN** skrypt wybiera pierwszy wolny port począwszy od 8080 dla HTTP i od 5433 dla bazy (lub używa wartości podanych w środowisku) i zapisuje `HTTP_PORT`, `DB_PORT`, `USER_ID` oraz `GROUP_ID` w `.env`.

#### Scenario: Wszystkie komendy PHP i Composer wykonują się w PHP 8.4

- **WHEN** instalator wywołuje `composer install`, `importmap:install`, komendy Doctrine, migracje, fixtures i `bin/phpunit`
- **THEN** komendy te działają w kontenerze z obrazem `php:8.4-fpm` (`docker run` lub `docker compose run`/`exec`), a skrypt nie wymaga PHP ani Composera ani Node.js zainstalowanych na hoście.

#### Scenario: Kompletne przygotowanie danych i weryfikacja końcowa

- **WHEN** `install.sh` zakończy się sukcesem
- **THEN** istnieją pliki migracji w `migrations/`, bazy `game_catalog` i `game_catalog_test` zawierają 12 gier z typami i właścicielami, konta użytkowników oraz słownik typów, walidacje `doctrine:schema:validate`, `lint:container`, `lint:twig` i `lint:yaml` przeszły pomyślnie, pełny zestaw testów PHPUnit przeszedł bez sztywnego wymogu liczby 5 testów, a `/gry` zwraca kod `200` przez Nginx.

#### Scenario: Zakaz artefaktów deployowych i Node.js

- **WHEN** po instalacji sprawdzona zostanie zawartość katalogu projektu oraz `package.json`
- **THEN** w projekcie nie występują `deploy-cytrus.sh`, `.deploy.env*`, katalog `deploy/` ani `package.json` / `node_modules/`.

### Requirement: Makefile i równoważne komendy docker compose

Projekt SHALL zawierać `Makefile` z rzeczywistymi tabulatorami w przepisach i domyślnym targetem `help` (wyświetlającym polskie opisy celów) oraz targetami `help`, `init`, `up`, `down`, `restart`, `build`, `ps`, `logs`, `shell`, `composer`, `console`, `cache`/`cc`, `migrate`, `diff`, `fixtures`, `test`, `assets` i `lint`, `test-db`, `cs`, `cs-fix`, `sniff`, `psalm`, `mutation` i `qa`, z których każdy deleguje pracę do `docker compose` (zmienna `COMPOSE ?= docker compose`).

#### Scenario: Wyświetlenie pomocy i uruchomienie stacku przez make

- **WHEN** użytkownik wykona w katalogu projektu `make help`, a następnie `make up`
- **THEN** `make help` wypisze listę dostępnych targetów z polskimi opisami, a `make up` wykona `docker compose up -d --wait`

#### Scenario: Target test przygotowuje bazę testową i uruchamia PHPUnit

- **WHEN** użytkownik wykona `make test`
- **THEN** Makefile utworzy bazę testową (jeśli nie istnieje), wykona na niej migracje, załaduje fixtures testowe i uruchomi `php bin/phpunit` w kontenerze `php`

#### Scenario: Parametryzowane targety console i composer

- **WHEN** użytkownik wykona `make console c="debug:router"` lub `make composer c="show"`
- **THEN** Makefile przekaże wartość `c` jako argument do `php bin/console` lub `composer` uruchomionych przez `docker compose exec -T php`

#### Scenario: Target lint i target assets

- **WHEN** użytkownik wykona `make lint` oraz `make assets`
- **THEN** `make lint` wykona walidację kontenera DI, szablonów Twig, plików YAML i schematu Doctrine, a `make assets` uruchomi `asset-map:compile` bez użycia Node.js

### Requirement: Kontrola jakości kodu i GitHub Actions

Projekt SHALL sprawdzać kod narzędziami PHP CS Fixer (`@Symfony`), PHP_CodeSniffer (PSR-12), Psalm (poziom 3 z baseline) i Infection (MSI co najmniej 70%). Workflow `.github/workflows/ci.yml` uruchamia te kontrole, linty, testy PHPUnit oraz migracje z fixtures na pustej bazie dla pull requestów i pushy do `main`.

#### Scenario: Komplet kontroli lokalnie

- **WHEN** użytkownik wykona `make qa`
- **THEN** linty, styl, PHP_CodeSniffer, Psalm i testy mutacyjne kończą się powodzeniem

#### Scenario: Nowy błąd blokuje CI

- **WHEN** pull request wprowadza błąd stylu, nowy błąd Psalma, nieprzechodzący test albo obniża MSI poniżej progu
- **THEN** odpowiedni job workflow kończy się niepowodzeniem

### Requirement: Specyfikacja OpenSpec utrzymywana po polsku

Projekt SHALL zawierać katalog `openspec/` z plikiem `config.yaml` (`schema: spec-driven`, `context` nakazujący pisanie artefaktów po polsku przy angielskich nagłówkach strukturalnych i słowach `SHALL`/`MUST`, `skillsScope: project`), pełną specyfikacją aktualnego systemu w `openspec/specs/<zdolnosc>/spec.md`, katalogiem `openspec/changes/` z `archive/` oraz projektowymi skillami w `.agents/skills/` dla OpenCode.

#### Scenario: Walidacja całej specyfikacji OpenSpec w trybie strict

- **WHEN** w katalogu projektu uruchomione zostanie oficjalne CLI OpenSpec z poleceniem `validate --all --strict`
- **THEN** wszystkie pliki `openspec/specs/*/spec.md` przechodzą walidację bez błędów i ostrzeżeń (m.in. niepuste `Purpose` >= 50 znaków, opisy wymagań <= 500 znaków, obecność `SHALL`/`MUST` oraz scenariuszy `WHEN`/`THEN`)

#### Scenario: Język polski w treści specyfikacji

- **WHEN** odczytane zostaną pliki `openspec/specs/*/spec.md`
- **THEN** opisy `Purpose`, nazwy i opisy wymagań oraz treść kroków scenariuszy są napisane po polsku, a w języku angielskim pozostają wyłącznie wymagane elementy składni OpenSpec i identyfikatory techniczne

#### Scenario: Dostępność skilli OpenSpec dla asystenta AI

- **WHEN** asystent OpenCode otwiera katalog projektu
- **THEN** w `.agents/skills/` dostępne są skille przepływów OpenSpec (`openspec-propose`, `openspec-apply-change`, `openspec-update-change`, `openspec-sync-specs`, `openspec-archive-change`, `openspec-explore` oraz `openspec`), a sekcja OpenSpec opisuje pracę z nimi po polsku w `AGENTS.md` i `README.md`

### Requirement: Stack Docker Compose z usługami php, nginx, database, mailpit i s3

Plik `compose.yaml` (projekt `game_catalog`) SHALL definiować pięć usług: `s3` (`chrislusf/seaweedfs` z healthcheckiem, magazyn screenów i wideo na `127.0.0.1:${S3_PORT:-8333}`), `php` (obraz z `php:8.4-fpm` i Composerem 2, katalog `.:/app`), `nginx` (`nginx:1.27-alpine`, FastCGI do `php:9000`, `root /app/public`), `mailpit` (lokalna skrzynka, podgląd na `127.0.0.1:${MAILPIT_PORT:-8026}`) i `database` (`postgres:16-alpine` z healthcheckiem `pg_isready` i wolumenem `database_data`).

#### Scenario: Uruchomienie i stan zdrowia kontenerów

- **WHEN** wykonane zostanie `docker compose up -d --wait`
- **THEN** kontenery `php`, `nginx`, `mailpit`, `database` i `s3` uruchamiają się, a usługa `database` osiąga stan `healthy`

#### Scenario: Routing żądań i serwowanie dynamicznych assetów przez Nginx

- **WHEN** Nginx otrzyma żądanie strony HTML lub logicznego URL assetu AssetMappera, którego plik nie istnieje fizycznie w `public/`
- **THEN** reguły `try_files` przekazują żądanie do `/index.php`, dzięki czemu zarówno strony, jak i CSS/JS w trybie `dev` zwracają kod `200`

### Requirement: Lokalny magazyn S3

`compose.yaml` SHALL uruchamiać usługę `s3` zgodną z S3. nginx SHALL udostępniać pliki pod `/media/` tylko do odczytu.

#### Scenario: Anonimowy zapis

- **WHEN** klient wyśle `PUT` pod `/media/`
- **THEN** serwer odpowiada kodem `403`.
