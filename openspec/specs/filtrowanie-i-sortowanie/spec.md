# Filtrowanie, sortowanie i paginacja Specification

## Purpose

Zdolność określa reguły zawężania, porządkowania i dzielenia listy gier na strony w katalogu (`q`, `type`, `sort`, `page`), bezpieczeństwo sortowania opartego na białej liście oraz spójność kontrolek formularza, chipów typów i odnośników stronicowania.

## Requirements

### Requirement: Wyszukiwanie tekstowe po frazie q

System SHALL filtrować gry parametrem `q` bez rozróżniania wielkości liter, wyszukując podciąg w tytule, zajawce (`tagline`), pełnym opisie lub nazwie twórcy (`developer`); fraza po `trim()` jest otaczana `%` i porównywana niezależnie na tych polach.

#### Scenario: Fraza pasująca do tytułu bez względu na wielkość liter

- **WHEN** klient pobiera `/gry?q=celeste`
- **THEN** otrzymuje dokładnie jedną kartę `.game-card` z tytułem „Celeste”

#### Scenario: Fraza pasująca do nazwy twórcy

- **WHEN** klient pobiera `/gry?q=Team+Cherry`
- **THEN** w wynikach znajduje się karta gry „Hollow Knight”

#### Scenario: Fraza zawierająca tylko białe znaki

- **WHEN** klient pobiera `/gry?q=+++`
- **THEN** parametr po usunięciu białych znaków jest pusty, więc filtr tekstowy nie zawęża listy

#### Scenario: Frazy wyszukiwania nie używają surowego SQL z parametru użytkownika

- **WHEN** klient podaje w `q` znaki specjalne SQL, np. `%'; DROP TABLE games;--`
- **THEN** zapytanie jest wykonywane z parametrem związanym, tabela `games` pozostaje nietknięta i strona odpowiada kodem `200`

### Requirement: Sortowanie wyłącznie z białej listy czterech porządków

System SHALL akceptować wyłącznie klucze `featured` (Polecane), `newest` (Najnowsze premiery), `oldest` (Najstarsze premiery) i `title` (Tytuł A–Z); każda inna wartość parametru `sort` SHALL być zamieniana na `featured`, a klucze z listy mapowane na stałe wyrażenia `ORDER BY` w repozytorium.

#### Scenario: Domyślne sortowanie polecanych

- **WHEN** klient pobiera `/gry` bez parametru `sort`
- **THEN** jako pierwsze w propsach `games` pojawiają się gry z `featured = true` posortowane od najnowszej daty premiery, a potem alfabetycznie.

#### Scenario: Sortowanie alfabetyczne tytułów

- **WHEN** klient pobiera `/gry?sort=title`
- **THEN** pierwszą kartą w propsach jest „Celeste”, a kolejne układają się alfabetycznie po tytule.

#### Scenario: Sortowanie od najnowszych i od najstarszych premier

- **WHEN** klient pobiera `/gry?sort=oldest`
- **THEN** pierwszą grą w propsach jest „Terraria” (premiera 2011-05-16).

#### Scenario: Odrzucenie nieznanej wartości sortowania

- **WHEN** klient pobiera `/gry?sort=g.title;DELETE`
- **THEN** system stosuje sortowanie `featured`, props `filters.sort` ma wartość `featured`, komponent `Catalog` zaznacza opcję „Polecane” w `<select name="sort">` i strona odpowiada kodem `200`.

### Requirement: Stronicowanie po 9 gier na stronę

System SHALL wyświetlać maksymalnie 9 gier na stronę (`PER_PAGE = 9`); komponent `Catalog.js` renderuje nawigację `.pagination` tylko wtedy, gdy `pageCount` jest większe niż 1, a przygotowane przez `UiProps` adresy `pages[].url` zachowują parametr `sort` zawsze oraz `q` i `type`, gdy są niepuste.

#### Scenario: Pierwsza strona katalogu

- **WHEN** klient pobiera `/gry` przy 12 grach
- **THEN** propsy zawierają 9 kart, `pageCount = 2` i nieaktywny przycisk „← Poprzednia”.

#### Scenario: Druga strona sortowania alfabetycznego

- **WHEN** klient pobiera `/gry?sort=title&page=2` przy 12 grach w bazie
- **THEN** propsy zawierają dokładnie 3 karty (Stardew Valley, Terraria, Undertale), `page = 2` i `pages[1].current = true`.

#### Scenario: Link stronicowania przenosi aktywne filtry

- **WHEN** klient pobiera stronę katalogu z parametrami `q`, `type`, `sort` i liczbą stron `pages` większą niż 1
- **THEN** każdy adres w `pages[].url` zawiera parametry `sort`, niepuste `q` i `type` oraz właściwy numer `page`.

#### Scenario: Stan przycisków na ostatniej stronie

- **WHEN** klient pobiera `/gry?page=2` przy 12 grach
- **THEN** `nextUrl` jest `null` (przycisk „Następna →” nieaktywny), a `prevUrl` prowadzi do strony 1 (z parametrem `page=1`), a odnośnik ma atrybut `rel="prev"`.

### Requirement: Normalizacja numeru strony do dozwolonego zakresu

System SHALL korygować numery stron spoza zakresu: wartości mniejsze od 1 oraz niepoprawne liczbowo są traktowane jako strona `1`, a numery większe od `pages` są obcinane do ostatniej dostępnej strony (`pages >= 1` nawet przy zerze wyników).

#### Scenario: Strona ujemna lub zerowa

- **WHEN** klient pobiera `/gry?page=0` lub `/gry?page=-5`
- **THEN** serwer odpowiada kodem `200`, propsy zawierają `page = 1` i 9 kart, a `pages[0].current = true`.

#### Scenario: Strona poza zakresem

- **WHEN** klient pobiera `/gry?page=999`
- **THEN** serwer odpowiada kodem `200`, propsy zawierają ostatnią stronę (`page = 2`, 3 karty przy 12 grach).

#### Scenario: Brak stronicowania gdy wyniki mieszczą się na jednej stronie

- **WHEN** klient pobiera `/gry?type=platformer` (1 gra z typem Platformówka w bazie)
- **THEN** propsy zawierają 1 kartę i `pageCount = 1`, więc komponent nie renderuje `nav.pagination`.

### Requirement: Czyszczenie filtrów i spójność chipów z sortowaniem

`UiProps` SHALL przygotować `clearUrl` dla aktywnych filtrów (niepuste `q` lub `type`, albo `sort` inne niż `featured`) oraz adresy chipów zachowujące bieżące `q` i `sort` i resetujące numer strony do 1; `Catalog.js` SHALL renderować przycisk „Filtruj” i warunkowy odnośnik „Wyczyść” tylko przy aktywnych filtrach.

#### Scenario: Przycisk Wyczyść przy domyślnym widoku

- **WHEN** klient pobiera `/gry` bez parametrów
- **THEN** props `clearUrl` jest `null` i komponent nie renderuje odnośnika „Wyczyść”.

#### Scenario: Przycisk Wyczyść przy zmienionym sortowaniu

- **WHEN** klient pobiera `/gry?sort=newest`
- **THEN** props `clearUrl` ma wartość `/gry` i komponent renderuje odnośnik „Wyczyść” prowadzący do `/gry`.

#### Scenario: Chip typu zachowuje frazę i sortowanie, ale wraca na pierwszą stronę

- **WHEN** użytkownik na adresie `/gry?q=the&sort=title&page=2` klika chip typu „RPG”
- **THEN** adres `types[].url` tego chipa w propsach prowadzi do `/gry` z parametrami `q=the`, `sort=title` i `type=rpg` bez parametru `page`.

#### Scenario: Chip Wszystkie usuwa typ z zachowaniem frazy i sortowania

- **WHEN** użytkownik na adresie `/gry?q=the&type=rpg&sort=newest&page=2` kliknie chip „Wszystkie”
- **THEN** `chipAllUrl` w propsach prowadzi do `/gry` z parametrami `q=the` i `sort=newest` oraz bez parametrów `type` i `page`.

### Requirement: Filtrowanie po typie

System SHALL filtrować listę parametrem `type` po usunięciu białych znaków z brzegów i sprowadzeniu do małych liter, dopasowując gry, których lista `types` zawiera tę wartość; pusty parametr `type` oznacza brak zawężenia po typie, a filtr `q` i filtr `type` łączą się warunkiem koniunkcji (AND).

#### Scenario: Filtrowanie typu Roguelike

- **WHEN** klient pobiera `/gry?type=roguelike`
- **THEN** otrzymuje dokładnie 3 karty `.game-card` (Hades, Dead Cells, Slay the Spire) i każda z nich zawiera odznakę `.type-pill` o tekście „Roguelike”.

#### Scenario: Filtrowanie wartości typu po normalizacji wielkości liter

- **WHEN** klient pobiera `/gry?type=Roguelike`
- **THEN** otrzymuje te same 3 karty gier co dla `/gry?type=roguelike`.

#### Scenario: Jednoczesne wyszukiwanie i filtr typu

- **WHEN** klient pobiera `/gry?type=roguelike&q=Hades`
- **THEN** otrzymuje tylko gry z typem `roguelike` pasujące do frazy „Hades” (dokładnie 1 grę: Hades).

### Requirement: Lista typów ze słownika z licznikami gier

System SHALL budować listę wszystkich wartości słownika o `key = 'type'` posortowaną alfabetycznie według polskiej etykiety (bez rozróżniania wielkości liter) wraz z liczbą gier zawierających daną wartość w `types`; `Catalog.js` SHALL wyświetlać ją w `<select name="type">` (opcja „Wszystkie typy” oraz format `Etykieta (liczba)`) i w pasku chipów `.type-chips` (chip „Wszystkie” oraz chipy typów).

#### Scenario: Liczniki na chipach odpowiadają danym z bazy

- **WHEN** klient pobiera `/gry` przy domyślnych 12 grach z fixtures i 7 wartościach słownika `type`
- **THEN** props `types` zawierają „Akcja” z licznikiem `5`, „Roguelike” z licznikiem `3` i „Platformówka” z licznikiem `1`, w kolejności alfabetycznej według etykiet.

#### Scenario: Aktywny stan chipa i komunikat filtru

- **WHEN** klient pobiera `/gry?type=roguelike`
- **THEN** komponent nadaje chipowi „Roguelike” klasę `chip-active`, a chipowi „Wszystkie” nie
- **AND** w `.results-bar` widoczna jest etykieta aktywnego filtru „Typ: Roguelike”.

#### Scenario: Select typów zawiera wszystkie wartości słownika

- **WHEN** klient odczyta props `types` na stronie `/gry` po fixtures
- **THEN** zawierają 7 wpisów ze słownika (`action`, `metroidvania` itd.) z etykietami i licznikami, a komponent dodaje pierwszą opcję „Wszystkie typy” z pustą wartością.

#### Scenario: Chip typu aktywny dla jednego wybranego typu

- **WHEN** klient pobiera `/gry?type=platformer`
- **THEN** props `filters.type` ma wartość `platformer`, dokładnie jeden chip typu („Platformówka”) ma klasę `chip-active` i atrybut `aria-current="true"`, a `<select name="type">` ma zaznaczoną tę opcję.
