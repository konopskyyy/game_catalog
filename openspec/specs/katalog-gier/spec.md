# Katalog gier Specification

## Purpose

Zdolność definiuje publiczny, dostępny pod `/gry` katalog gier twórców serwisu Poziom Jeden: sposób prezentacji listy kart, paska nawigacji, podsumowania wyników, komunikatów o pustym stanie oraz zachowanie linków prowadzących do stron szczegółów.

## Requirements

### Requirement: Dostępność strony katalogu pod adresem /gry

System SHALL udostępniać stronę katalogu pod ścieżką `/gry` dla żądań HTTP GET i odpowiadać kodem `200 OK` dokumentem HTML z atrybutem `lang="pl"` oraz ramką `<turbo-frame id="games">` zawierającą listę kart gier.

#### Scenario: Wejście bezpośrednio na katalog

- **WHEN** klient wysyła żądanie `GET /gry`
- **THEN** serwer odpowiada kodem `200` i stroną HTML z elementem `turbo-frame#games`
- **AND** wewnątrz ramki znajdują się karty `.game-card` pasujące do bieżących filtrów

#### Scenario: Wejście z filtrem w parametrach zapytania

- **WHEN** klient wysyła żądanie `GET /gry?q=Celeste`
- **THEN** serwer odpowiada kodem `200` z wynikami ograniczonymi do pasującej gry wewnątrz `turbo-frame#games`

### Requirement: Przekierowanie strony głównej do katalogu

System SHALL przekierowywać żądanie `GET /` do ścieżki `/gry` za pomocą odpowiedzi przekierowania HTTP (kod `302` z nagłówkiem `Location` wskazującym `/gry`).

#### Scenario: Otwarcie adresu głównego serwisu

- **WHEN** klient wysyła żądanie `GET /`
- **THEN** serwer odpowiada kodem przekierowania `302`
- **AND** nagłówek `Location` ma wartość `/gry`

### Requirement: Stały nagłówek, nawigacja i stopka serwisu

Każda pełna strona SHALL zawierać nagłówek z logo „Poziom Jeden” linkującym do `/` (zawierającym mieczyk SVG), nawigację z odnośnikami „Katalog gier” (`/gry`) oraz „Premiery” (`/gry?sort=newest`), odnośniki uwierzytelniania i paneli zależne od roli („Zaloguj się” `/login` dla gościa, „Moje gry” `/panel` dla zalogowanych, „Panel admina” `/admin` dla `ROLE_ADMIN`, formularz POST wylogowania) oraz stopkę z marką Poziom Jeden i informacją o stosie technologicznym.

#### Scenario: Nawigacja do najnowszych premier z nagłówka

- **WHEN** użytkownik na dowolnej stronie serwisu przechodzi pod odnośnik „Premiery”
- **THEN** otwiera adres `/gry?sort=newest` z wybranym sortowaniem „Najnowsze premiery”.

#### Scenario: Powrót do pełnego katalogu przez logo

- **WHEN** użytkownik kliknie logo „Poziom Jeden” w nagłówku
- **THEN** trafia pod adres `/` (adres strony głównej marki), a odnośnik „Katalog gier” w nagłówku prowadzi bezpośrednio do `/gry`.

#### Scenario: Odnośniki uwierzytelniania i paneli zależne od roli

- **WHEN** stronę otworzy kolejno gość, zalogowany użytkownik z `ROLE_USER` oraz użytkownik z `ROLE_ADMIN`
- **THEN** gość widzi w nagłówku odnośnik „Zaloguj się” do `/login`, zalogowany `ROLE_USER` widzi „Moje gry” (`/panel`) i formularz wylogowania, a `ROLE_ADMIN` dodatkowo odnośnik „Panel admina” do `/admin`.

#### Scenario: Logo zawiera mieczyk SVG

- **WHEN** klient odczyta nagłówek dowolnej strony
- **THEN** wewnątrz odnośnika logo znajduje się element `svg` oraz tekst „Poziom Jeden”.

### Requirement: Prezentacja karty pojedynczej gry

Każda karta `.game-card` SHALL wyświetlać okładkę (`asset(game.coverImage)` z opisem alternatywnym i wymiarami `width="400"` `height="560"`), typy gry jako odznaki `.type-pill` z polskimi etykietami, rok premiery, tytuł w nagłówku `h2`, nazwę twórcy oraz zajawkę (`tagline`), a dla gier polecanych także odznakę `.badge-featured` „★ Polecane”.

#### Scenario: Karta gry polecanej

- **WHEN** katalog wyświetla kartę gry z flagą `featured = true` (np. Hollow Knight)
- **THEN** karta zawiera element `.badge-featured` z tekstem „★ Polecane”
- **AND** pokazuje okładkę, odznaki typów `.type-pill`, rok premiery, tytuł, twórcę i zajawkę.

#### Scenario: Karta gry niepolecanej

- **WHEN** katalog wyświetla kartę gry z flagą `featured = false` (np. Undertale)
- **THEN** karta nie zawiera elementu `.badge-featured`
- **AND** nadal zawiera okładkę, odznaki typów `.type-pill`, rok premiery, tytuł, twórcę i zajawkę.

#### Scenario: Karta gry z wieloma typami pokazuje wszystkie typy

- **WHEN** katalog wyświetla kartę Hollow Knight z `types` równym `["metroidvania", "action"]`
- **THEN** karta zawiera co najmniej dwie odznaki `.type-pill` z tekstami „Metroidvania” i „Akcja”.

### Requirement: Linki z karty prowadzą do pełnej strony szczegółów poza ramką

Wszystkie odnośniki na karcie prowadzące do `/gry/{slug}` (okładka, tytuł oraz przycisk „Zobacz szczegóły”) SHALL mieć atrybut `data-turbo-frame="_top"`, aby przejście odbywało się na pełną stronę szczegółów.

#### Scenario: Kliknięcie tytułu gry w karcie

- **WHEN** użytkownik z aktywnym Turbo kliknie tytuł gry na karcie
- **THEN** link ma `data-turbo-frame="_top"`, więc przeglądarka ładuje pełny dokument `/gry/{slug}` poza ramką `games`

### Requirement: Pasek podsumowania liczby wyników po polsku

System SHALL wyświetlać w `.results-count` liczbę wszystkich pasujących gier (nie tylko bieżącej strony) z poprawną odmianą słowa „gra” (`grę` dla 1, `gry` dla 2–4 poza 12–14, `gier` w pozostałych przypadkach) oraz komunikat „Brak gier spełniających kryteria”, gdy liczba wynosi zero.

#### Scenario: Pełny katalog bez filtrów

- **WHEN** klient pobiera `/gry` przy 12 grach w bazie
- **THEN** wskaźnik liczby wyników pokazuje `12` z formą „gier”

#### Scenario: Dokładnie jedna pasująca gra

- **WHEN** klient pobiera `/gry?q=Celeste`
- **THEN** wskaźnik liczby wyników pokazuje `1` z formą „grę”

#### Scenario: Brak pasujących wyników

- **WHEN** klient pobiera `/gry?q=nieistniejacytytulxyz`
- **THEN** pasek wyników zawiera tekst „Brak gier spełniających kryteria”

### Requirement: Komunikat i akcja dla pustego wyniku wyszukiwania

Gdy liczba pasujących gier wynosi `0`, system SHALL wyświetlić blok `.empty-state` z nagłówkiem „Nie znaleźliśmy takiej gry”, podpowiedzią i przyciskiem „Pokaż wszystkie gry” prowadzącym do `/gry` bez parametrów, zamiast pustej siatki kart.

#### Scenario: Wyświetlenie pustego stanu i powrót do pełnej listy

- **WHEN** klient pobiera `/gry?type=nieistniejacy-typ`
- **THEN** strona zawiera `.empty-state` i nie zawiera żadnej karty `.game-card`
- **AND** link „Pokaż wszystkie gry” prowadzi do `/gry`, które zwraca pełną pierwszą stronę katalogu.

#### Scenario: Brak stronicowania przy pustym wyniku

- **WHEN** wyszukiwanie nie zwraca żadnej gry
- **THEN** sekcja `<nav class="pagination">` nie jest renderowana na stronie.
