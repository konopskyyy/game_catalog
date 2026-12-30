## MODIFIED Requirements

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

### Requirement: Komunikat i akcja dla pustego wyniku wyszukiwania

Gdy liczba pasujących gier wynosi `0`, system SHALL wyświetlić blok `.empty-state` z nagłówkiem „Nie znaleźliśmy takiej gry”, podpowiedzią i przyciskiem „Pokaż wszystkie gry” prowadzącym do `/gry` bez parametrów, zamiast pustej siatki kart.

#### Scenario: Wyświetlenie pustego stanu i powrót do pełnej listy

- **WHEN** klient pobiera `/gry?type=nieistniejacy-typ`
- **THEN** strona zawiera `.empty-state` i nie zawiera żadnej karty `.game-card`
- **AND** link „Pokaż wszystkie gry” prowadzi do `/gry`, które zwraca pełną pierwszą stronę katalogu.

#### Scenario: Brak stronicowania przy pustym wyniku

- **WHEN** wyszukiwanie nie zwraca żadnej gry
- **THEN** sekcja `<nav class="pagination">` nie jest renderowana na stronie.
