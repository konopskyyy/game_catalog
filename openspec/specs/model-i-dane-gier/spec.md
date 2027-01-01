# Model danych i dane początkowe Specification

## Purpose

Zdolność definiuje model encji gry i tabeli `games` w PostgreSQL, reguły walidacji i unikalności, migracje Doctrine, izolację bazy testowej, deterministyczny zestaw 12 gier z okładkami SVG z właścicielami i typami oraz testy weryfikujące działanie aplikacji.

## Requirements

### Requirement: Model encji Game i mapowanie na tabelę games

Encja `App\Catalog\Game\Domain\Entity\Game` SHALL mapować tabelę `games` z `id` (UUID v7) oraz kolumnami `title` (180), `slug` (200, unikalny), `tagline` (255), `description` (text), `developer` (150), `types` (json), `tags` (json), `releaseDate` (`date_immutable`), `coverImage` (255), `storeUrl` (255, nullable), `featured` (bool), `community` (bool, domyślnie false), `createdAt` (`datetime_immutable`) i wymaganym `owner_id` (FK do `users`, relacja `ManyToOne` `owner`).

#### Scenario: Kolumny i indeksy odpowiadają metadanym ORM

- **WHEN** wykonany zostanie `doctrine:schema:validate` po migracjach
- **THEN** walidacja mapowania i synchronizacji schematu bazy z metadanymi zwraca wynik pozytywny
- **AND** tabela `games` zawiera kolumny `types`, `community` i `owner_id`, a nie zawiera kolumny `genre`.

#### Scenario: Wartości domyślne nowego obiektu

- **WHEN** utworzony zostanie nowy obiekt `Game` przez konstruktor bez wywoływania setterów
- **THEN** `isFeatured()` zwraca `false`, `isCommunity()` zwraca `false`, `getTags()` zwraca pustą tablicę, `getTypes()` zwraca pustą tablicę, `storeUrl` wynosi `null`, `owner` wynosi `null`, a `createdAt` oraz `releaseDate` są zainicjowane obiektami daty.

#### Scenario: Relacja właściciela jest wymagana

- **WHEN** gra zostanie zapisana z ustawionym `owner` wskazującym istniejący rekord `User`
- **THEN** w tabeli `games` kolumna `owner_id` ma identyfikator tego użytkownika, a `getOwner()` po odczycie zwraca tego samego użytkownika; walidacja encji bez `owner` zgłasza błąd pola `owner`.

### Requirement: Walidacja pól i unikalność sluga

System SHALL wymuszać `NotBlank` na tytule, slugu, zajawce, opisie i twórcy, limity długości zgodne z kolumnami, format sluga wyłącznie z małych liter, cyfr i pojedynczych myślników, listę tagów jako stringi (maks. 60 znaków), niepustą listę `types` (`Count` min 1, elementy string), wymagalność daty premiery i właściciela (`NotNull`) oraz unikalność `slug` na poziomie bazy i walidatora `UniqueEntity`.

#### Scenario: Odrzucenie sluga z wielkimi literami lub spacjami

- **WHEN** walidowana jest gra ze slugiem `Hollow Knight` lub `Hollow_Knight`
- **THEN** naruszona zostaje reguła wyrażenia regularnego sluga i walidacja zwraca błąd.

#### Scenario: Odrzucenie zduplikowanego sluga

- **WHEN** dodawana jest druga gra o slugu już istniejącym w tabeli `games`
- **THEN** walidator `UniqueEntity` zgłasza naruszenie z komunikatem „Gra o tym adresie URL (slug) już istnieje.”.

#### Scenario: Deduplikacja i reindexacja tagów w setterze

- **WHEN** dla gry wywołane zostanie `setTags(['RPG', 'Pixel art', 'RPG'])`
- **THEN** `getTags()` zwraca listę z indeksami od zera `['RPG', 'Pixel art']` bez powtórzeń.

#### Scenario: Odrzucenie pustych lub nie-stringowych typów

- **WHEN** walidowana jest encja `Game` z `types = []` lub `types = [123]`
- **THEN** walidator zgłasza naruszenie ograniczeń na polu `types` (`Count` lub `Type`).

### Requirement: Migracje Doctrine w katalogu migrations

Projekt SHALL przechowywać migracje w katalogu `migrations/` z przestrzenią nazw `App\Migrations` (skonfigurowaną w `config/packages/doctrine_migrations.yaml`) i korzystać z bazy PostgreSQL 16 z jawnym `server_version: '16'` oraz strategią nazewniczą `underscore`. Migracje uruchomione od zera SHALL tworzyć tabele `users`, `dictionary_entries` i `games` (z `types`, `community`, `owner_id`, kluczem obcym do `users` i bez `genre`).

#### Scenario: Wykonanie migracji od zera na czystej bazie

- **WHEN** na pustej bazie uruchomione zostanie `doctrine:migrations:migrate --no-interaction`
- **THEN** migracje tworzą tabele `games` (z indeksami, kluczem głównym UUID, kolumnami `types`, `community`, `owner_id` i kluczem obcym do `users`, bez kolumny `genre`), `users`, `dictionary_entries` oraz tabelę rejestru wersji Doctrine.

### Requirement: Oddzielna baza danych dla środowiska testowego

W konfiguracji `when@test` Doctrine SHALL dodawać sufiks `_test` do nazwy bazy danych, tak aby testy funkcjonalne operowały na bazie `game_catalog_test`, a nigdy na deweloperskiej bazie `game_catalog`.

#### Scenario: Testy nie naruszają bazy deweloperskiej

- **WHEN** uruchomione zostaną testy PHPUnit z migracjami i fixtures środowiska `test`
- **THEN** po ich zakończeniu baza `game_catalog` nadal zawiera komplet 12 gier z fixtures

### Requirement: Zestaw 12 przykładowych gier w fixtures

Klasa `AppFixtures` modułu `Catalog/Game` (aktywna w środowiskach `dev` i `test`, zależna od `UserFixtures` i `DictionaryFixtures`) SHALL dodawać dokładnie 12 gier z polskimi opisami i tagami: Hollow Knight, Celeste, Hades, Stardew Valley, Dead Cells, Undertale, Cuphead, Slay the Spire, Terraria, Ori and the Blind Forest, Disco Elysium — The Final Cut (slug `disco-elysium`) oraz Dave the Diver, każdą z `owner`, niepustą listą `types` i `coverImage` w postaci `images/covers/{slug}.svg`.

#### Scenario: Rozkład typów i flag po załadowaniu fixtures

- **WHEN** fixtures zostaną załadowane na czystą bazę `game_catalog`
- **THEN** baza zawiera 12 gier, w tym 5 oznaczonych jako `featured` (Hollow Knight, Celeste, Hades, Stardew Valley, Slay the Spire)
- **AND** liczność wartości typów w `types` wynosi: Akcja (`action`) 5, Metroidvania (`metroidvania`) 2, Platformówka (`platformer`) 1, Roguelike (`roguelike`) 3, RPG (`rpg`) 2, Strategia (`strategy`) 1 oraz Symulacja (`simulation`) 3, a każda gra ma przypisanego właściciela z tabeli `users`.

#### Scenario: Adresy URL i powiązanie okładek

- **WHEN** odczytane zostaną rekordy po załadowaniu fixtures
- **THEN** każda gra ma unikalny slug zgodny ze wzorcem, niepusty `tagline`, `description`, `developer`, listę `tags`, niepustą listę `types` o wartościach ze słownika, właściciela `owner`, datę premiery, adres `storeUrl` i ścieżkę `coverImage` zaczynającą się od `images/covers/`.

#### Scenario: Fixtures użytkowników i słownika typów

- **WHEN** załadowane zostaną kompletne fixtures w środowisku `dev` lub `test`
- **THEN** tabela `users` zawiera konta `admin@poziomjeden.pl` (z `ROLE_ADMIN`), `dev@poziomjeden.pl` oraz `dev2@poziomjeden.pl` (oba z `ROLE_USER`), a `dictionary_entries` zawiera 7 wpisów z `key` równym `type` dla wartości `action`, `metroidvania`, `platformer`, `roguelike`, `rpg`, `simulation` i `strategy`.

### Requirement: Lokalne ilustracje SVG okładek dostępne offline

Dla każdego sluga z fixtures SHALL istnieć lokalny plik wektorowy `assets/images/covers/{slug}.svg` (proporcje `viewBox="0 0 400 560"`, własny gradient i motyw graficzny, bez zewnętrznych odnośników sieciowych), serwowany przez AssetMapper pod logiczną ścieżką `images/covers/{slug}.svg` bez połączenia z internetem.

#### Scenario: Pobranie okładki przez Nginx w trybie dev

- **WHEN** klient pobiera URL okładki `src` z karty gry na stronie `/gry`
- **THEN** serwer odpowiada kodem `200` z treścią zaczynającą się od znacznika `<svg` lub `<?xml` i zawierającą `viewBox="0 0 400 560"`

#### Scenario: Kompletność plików graficznych

- **WHEN** porównane zostaną wartości `coverImage` wszystkich 12 gier z fixtures z plikami w `assets/images/covers/`
- **THEN** każda z 12 ścieżek wskazuje istniejący, unikalny plik SVG w tym katalogu

### Requirement: Testy funkcjonalne kontrolera w WebTestCase

Projekt SHALL zawierać testy w `tests/` (w tym `tests/Controller/GameControllerTest.php` oraz testy logowania, ról, słownika, paneli React API, komend CLI i warstw) uruchamiane przez `php bin/phpunit` w kontenerze `php`, sprawdzające dostępność `/gry`, strukturę katalogu w Turbo Frame z importmapą i 9 kartami, filtry `q` i `type`, stronicowanie, stronę szczegółów i `404`, uwierzytelnianie i CRUD gier.

#### Scenario: Zestaw testów przechodzi w całości

- **WHEN** w kontenerze PHP uruchomione zostanie `php bin/phpunit` przy przygotowanej bazie testowej
- **THEN** wszystkie testy kończą się wynikiem OK bez błędów i bez testów pominiętych (linia podsumowania `OK (N tests, M assertions)` z `N > 5`).

### Requirement: Screeny i wideo gry

Twórca SHALL móc dodać do gry i usunąć z niej screeny (PNG, JPEG, WebP) oraz wideo (MP4, WebM), do 15 MB na plik i 8 plików na grę. Pliki MUST trafiać do magazynu S3, a strona gry SHALL je pokazywać. Usunięcie gry MUST usuwać jej pliki.

#### Scenario: Niedozwolony plik

- **WHEN** twórca wyśle plik SVG jako screen
- **THEN** serwer odpowiada kodem `422` i nie zapisuje pliku.
