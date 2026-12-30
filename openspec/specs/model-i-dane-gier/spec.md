# Model danych i dane początkowe Specification

## Purpose

Zdolność definiuje model encji gry i tabeli `games` w PostgreSQL, reguły walidacji i unikalności, migracje Doctrine, izolację bazy testowej, deterministyczny zestaw 12 gier z okładkami SVG oraz testy funkcjonalne weryfikujące działanie katalogu.

## Requirements

### Requirement: Model encji Game i mapowanie na tabelę games

Encja `App\Entity\Game` SHALL mapować tabelę `games` z kluczem głównym `id` (int, autoinkrementacja) i kolumnami: `title` (180), `slug` (200, unikalny), `tagline` (255), `description` (text), `developer` (150), `genre` (60, indeks `idx_game_genre`), `tags` (json), `releaseDate` (`date_immutable`), `coverImage` (255), `storeUrl` (255, nullable), `featured` (bool) oraz `createdAt` (`datetime_immutable`).

#### Scenario: Kolumny i indeksy odpowiadają metadanym ORM

- **WHEN** wykonany zostanie `doctrine:schema:validate` po migracjach
- **THEN** walidacja mapowania i synchronizacji schematu bazy z metadanymi zwraca wynik pozytywny

#### Scenario: Wartości domyślne nowego obiektu

- **WHEN** utworzony zostanie nowy obiekt `Game` przez konstruktor bez wywoływania setterów
- **THEN** `isFeatured()` zwraca `false`, `getTags()` zwraca pustą tablicę, `storeUrl` wynosi `null`, a `createdAt` oraz `releaseDate` są zainicjowane obiektami daty

### Requirement: Walidacja pól i unikalność sluga

System SHALL wymuszać `NotBlank` na tytule, slugu, zajawce, opisie, twórcy i gatunku, limity długości zgodne z kolumnami, format sluga wyłącznie z małych liter, cyfr i pojedynczych myślników, listę tagów jako stringi (max 60 znaków), wymagalność daty premiery oraz unikalność `slug` na poziomie bazy i walidatora `UniqueEntity`.

#### Scenario: Odrzucenie sluga z wielkimi literami lub spacjami

- **WHEN** walidowana jest gra ze slugiem `Hollow Knight` lub `Hollow_Knight`
- **THEN** naruszona zostaje reguła wyrażenia regularnego sluga i walidacja zwraca błąd

#### Scenario: Odrzucenie zduplikowanego sluga

- **WHEN** dodawana jest druga gra o slugu już istniejącym w tabeli `games`
- **THEN** walidator `UniqueEntity` zgłasza naruszenie z komunikatem „Gra o tym adresie URL (slug) już istnieje.”

#### Scenario: Deduplikacja i reindexacja tagów w setterze

- **WHEN** dla gry wywołane zostanie `setTags(['RPG', 'Pixel art', 'RPG'])`
- **THEN** `getTags()` zwraca listę z indeksami od zera `['RPG', 'Pixel art']` bez powtórzeń

### Requirement: Migracje Doctrine w katalogu migrations

Projekt SHALL przechowywać migracje w katalogu `migrations/` z przestrzenią nazw `App\Migrations` (skonfigurowaną w `config/packages/doctrine_migrations.yaml`) i korzystać z bazy PostgreSQL 16 z jawnym `server_version: '16'` oraz strategią nazewniczą `underscore`.

#### Scenario: Wykonanie migracji od zera na czystej bazie

- **WHEN** na pustej bazie uruchomione zostanie `doctrine:migrations:migrate --no-interaction`
- **THEN** migracje tworzą tabelę `games` (z indeksami i sekwencją klucza głównego) oraz tabelę rejestru wersji Doctrine

### Requirement: Oddzielna baza danych dla środowiska testowego

W konfiguracji `when@test` Doctrine SHALL dodawać sufiks `_test` do nazwy bazy danych, tak aby testy funkcjonalne operowały na bazie `game_catalog_test`, a nigdy na deweloperskiej bazie `game_catalog`.

#### Scenario: Testy nie naruszają bazy deweloperskiej

- **WHEN** uruchomione zostaną testy PHPUnit z migracjami i fixtures środowiska `test`
- **THEN** po ich zakończeniu baza `game_catalog` nadal zawiera komplet 12 gier z fixtures

### Requirement: Zestaw 12 przykładowych gier w fixtures

Klasa `App\DataFixtures\AppFixtures` (aktywna w środowiskach `dev` i `test`) SHALL dodawać dokładnie 12 gier z polskimi opisami i tagami: Hollow Knight, Celeste, Hades, Stardew Valley, Dead Cells, Undertale, Cuphead, Slay the Spire, Terraria, Ori and the Blind Forest, Disco Elysium — The Final Cut (slug `disco-elysium`) oraz Dave the Diver, z `coverImage` w postaci `images/covers/{slug}.svg`.

#### Scenario: Rozkład gatunków i flag po załadowaniu fixtures

- **WHEN** fixtures zostaną załadowane na czystą bazę `game_catalog`
- **THEN** baza zawiera 12 gier, w tym 5 oznaczonych jako `featured` (Hollow Knight, Celeste, Hades, Stardew Valley, Slay the Spire)
- **AND** gatunki mają liczebność: Metroidvania 2, Roguelike 2, Symulacja 2, RPG 2, Akcja 2, Platformówka 1 i Strategia 1

#### Scenario: Adresy URL i powiązanie okładek

- **WHEN** odczytane zostaną rekordy po załadowaniu fixtures
- **THEN** każda gra ma unikalny slug zgodny ze wzorcem, niepusty `tagline`, `description`, `developer`, listę `tags`, datę premiery, adres `storeUrl` i ścieżkę `coverImage` zaczynającą się od `images/covers/`

### Requirement: Lokalne ilustracje SVG okładek dostępne offline

Dla każdego sluga z fixtures SHALL istnieć lokalny plik wektorowy `assets/images/covers/{slug}.svg` (proporcje `viewBox="0 0 400 560"`, własny gradient i motyw graficzny, bez zewnętrznych odnośników sieciowych), serwowany przez AssetMapper pod logiczną ścieżką `images/covers/{slug}.svg` bez połączenia z internetem.

#### Scenario: Pobranie okładki przez Nginx w trybie dev

- **WHEN** klient pobiera URL okładki `src` z karty gry na stronie `/gry`
- **THEN** serwer odpowiada kodem `200` z treścią zaczynającą się od znacznika `<svg` lub `<?xml` i zawierającą `viewBox="0 0 400 560"`

#### Scenario: Kompletność plików graficznych

- **WHEN** porównane zostaną wartości `coverImage` wszystkich 12 gier z fixtures z plikami w `assets/images/covers/`
- **THEN** każda z 12 ścieżek wskazuje istniejący, unikalny plik SVG w tym katalogu

### Requirement: Testy funkcjonalne kontrolera w WebTestCase

Projekt SHALL zawierać testy `tests/Controller/GameControllerTest.php` uruchamiane przez `php bin/phpunit`, sprawdzające przekierowanie `/` do `/gry`, strukturę katalogu w Turbo Frame z importmapą i 9 kartami, filtry `q` i `genre`, stronicowanie oraz stronę szczegółów i kod `404`.

#### Scenario: Zestaw testów przechodzi w całości

- **WHEN** w kontenerze PHP uruchomione zostanie `php bin/phpunit` przy przygotowanej bazie testowej
- **THEN** wszystkie 5 testów kończy się wynikiem OK bez błędów i bez testów pominiętych (`OK (5 tests, ...)`)
