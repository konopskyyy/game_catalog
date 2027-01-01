## ADDED Requirements

### Requirement: Stack Docker Compose z usługami php, nginx, database i mailpit

Plik `compose.yaml` (projekt `game_catalog`) SHALL definiować cztery usługi: `php` (obraz budowany z `php:8.4-fpm` z rozszerzeniami `pdo_pgsql`, `mbstring`, `intl`, `zip`, `gd`, `exif`, `pcntl`, `opcache` oraz Composerem 2 i montowanym katalogiem `.:/app`), `nginx` (`nginx:1.27-alpine` z FastCGI do `php:9000` i `root /app/public`) `mailpit` (lokalna skrzynka, podgląd na `127.0.0.1:${MAILPIT_PORT:-8026}`) oraz `database` (`postgres:16-alpine` z healthcheckiem `pg_isready` i trwałym wolumenem nazwanym `database_data`).

#### Scenario: Uruchomienie i stan zdrowia kontenerów

- **WHEN** wykonane zostanie `docker compose up -d --wait`
- **THEN** kontenery `php`, `nginx`, `mailpit` i `database` uruchamiają się, a usługa `database` osiąga stan `healthy`

#### Scenario: Routing żądań i serwowanie dynamicznych assetów przez Nginx

- **WHEN** Nginx otrzyma żądanie strony HTML lub logicznego URL assetu AssetMappera, którego plik nie istnieje fizycznie w `public/`
- **THEN** reguły `try_files` przekazują żądanie do `/index.php`, dzięki czemu zarówno strony, jak i CSS/JS w trybie `dev` zwracają kod `200`

## REMOVED Requirements

### Requirement: Stack Docker Compose z usługami php, nginx i database

**Reason**: Doszła usługa `mailpit`.

**Migration**: Zastąpione przez wymaganie `Stack Docker Compose z usługami php, nginx, database i mailpit`.
