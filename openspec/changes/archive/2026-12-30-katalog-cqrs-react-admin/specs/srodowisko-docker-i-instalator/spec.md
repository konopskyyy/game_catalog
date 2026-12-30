## MODIFIED Requirements

### Requirement: Samodzielny instalator install.sh z pustego katalogu

Plik `install.sh` (wykonywalny) SHALL budować cały projekt od zera w pustym katalogu lub katalogu zawierającym tylko `install.sh` — tworząc pliki Dockera, pobierając Symfony 8.2 przez Composera wyłącznie w kontenerze PHP 8.4, generując kod, style, okładki, migrację, fixtures, `Makefile`, `README.md` i OpenSpec, uruchamiając walidacje i testy oraz sprawdzając odpowiedź HTTP `200` pod `/gry` — i nie może zawierać żadnych mechanizmów ani skryptów deployu na serwery zewnętrzne (Mikrus, Cytrus).

#### Scenario: Wymagania wstępne i ochrona przed nadpisaniem projektu

- **WHEN** `install.sh` uruchomiono w katalogu, w którym istnieje już `composer.json`, albo bez działającego Dockera / `python3`
- **THEN** skrypt kończy się natychmiast błędem i czytelnym komunikatem po polsku (na stderr), nie modyfikując istniejącego projektu.

#### Scenario: Dobór wolnych portów i zapis do .env

- **WHEN** port 8080 lub 5433 na loopbacku hosta jest zajęty (lub `HTTP_PORT`/`DB_PORT` podano w środowisku wywołania)
- **THEN** skrypt wybiera pierwszy wolny port począwszy od 8080 dla HTTP i od 5433 dla bazy (lub używa wartości podanych w środowisku) i zapisuje `HTTP_PORT`, `DB_PORT`, `USER_ID` oraz `GROUP_ID` w `.env`.

#### Scenario: Wszystkie komendy PHP i Composer wykonują się w PHP 8.4

- **WHEN** instalator wywołuje `composer create-project`, `composer require`, `importmap:install`, komendy Doctrine, migracje, fixtures i `bin/phpunit`
- **THEN** komendy te działają w kontenerze z obrazem `php:8.4-fpm` (`docker run` lub `docker compose run`/`exec`), a skrypt nie wymaga PHP ani Composera ani Node.js zainstalowanych na hoście.

#### Scenario: Kompletne przygotowanie danych i weryfikacja końcowa

- **WHEN** `install.sh` zakończy się sukcesem
- **THEN** istnieją pliki migracji w `migrations/`, bazy `game_catalog` i `game_catalog_test` zawierają 12 gier z typami i właścicielami, konta użytkowników oraz słownik typów, walidacje `doctrine:schema:validate`, `lint:container`, `lint:twig` i `lint:yaml` przeszły pomyślnie, pełny zestaw testów PHPUnit przeszedł bez sztywnego wymogu liczby 5 testów, a `/gry` zwraca kod `200` przez Nginx.

#### Scenario: Zakaz artefaktów deployowych i Node.js

- **WHEN** po instalacji sprawdzona zostanie zawartość katalogu projektu oraz `package.json`
- **THEN** w projekcie nie występują `deploy-cytrus.sh`, `.deploy.env*`, katalog `deploy/` ani `package.json` / `node_modules/`.
