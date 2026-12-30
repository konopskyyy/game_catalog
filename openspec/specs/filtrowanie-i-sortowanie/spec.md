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
- **THEN** jako pierwsze na liście pojawiają się gry z `featured = true` posortowane od najnowszej daty premiery, a potem alfabetycznie

#### Scenario: Sortowanie alfabetyczne tytułów

- **WHEN** klient pobiera `/gry?sort=title`
- **THEN** pierwszą kartą na stronie jest „Celeste”, a kolejne karty układają się alfabetycznie po tytule

#### Scenario: Sortowanie od najnowszych i od najstarszych premier

- **WHEN** klient pobiera `/gry?sort=oldest`
- **THEN** pierwszą grą jest „Terraria” (premiera 2011-05-16)

#### Scenario: Odrzucenie nieznanej wartości sortowania

- **WHEN** klient pobiera `/gry?sort=g.title;DELETE`
- **THEN** system stosuje sortowanie `featured`, opcja „Polecane” w `<select>` ma atrybut `selected` i strona odpowiada kodem `200`

### Requirement: Stronicowanie po 9 gier na stronę

System SHALL wyświetlać maksymalnie 9 gier na stronę (`PER_PAGE = 9`); nawigacja `.pagination` jest renderowana tylko wtedy, gdy liczba stron `pages` jest większa niż 1, a linki stron zachowują parametry `sort` zawsze oraz `q` i `type`, gdy są niepuste.

#### Scenario: Pierwsza strona katalogu

- **WHEN** klient pobiera `/gry` przy 12 grach
- **THEN** strona zawiera 9 kart `.game-card`, nawigację z 2 numerami stron i nieaktywny przycisk „← Poprzednia”.

#### Scenario: Druga strona sortowania alfabetycznego

- **WHEN** klient pobiera `/gry?sort=title&page=2` przy 12 grach w bazie
- **THEN** strona zawiera dokładnie 3 karty `.game-card` (Stardew Valley, Terraria, Undertale) i `.page-current` z wartością `2`.

#### Scenario: Link stronicowania przenosi aktywne filtry

- **WHEN** klient pobiera stronę katalogu z parametrami `q`, `type`, `sort` i liczbą stron `pages` większą niż 1
- **THEN** każdy link numeru strony w `.pagination` zawiera w `href` parametry `sort` oraz niepuste `q` i `type` oraz właściwy numer `page`.

#### Scenario: Stan przycisków na ostatniej stronie

- **WHEN** klient pobiera `/gry?page=2` przy 12 grach
- **THEN** przycisk „Następna →” jest wyłączonym elementem `<span>` bez odnośnika, a „← Poprzednia” jest linkiem z `rel="prev"` do strony 1.

### Requirement: Normalizacja numeru strony do dozwolonego zakresu

System SHALL korygować numery stron spoza zakresu: wartości mniejsze od 1 oraz niepoprawne liczbowo są traktowane jako strona `1`, a numery większe od `pages` są obcinane do ostatniej dostępnej strony (`pages >= 1` nawet przy zerze wyników).

#### Scenario: Strona ujemna lub zerowa

- **WHEN** klient pobiera `/gry?page=0` lub `/gry?page=-5`
- **THEN** serwer odpowiada kodem `200` i zwraca pierwszą stronę z 9 kartami oraz `.page-current` równym `1`.

#### Scenario: Strona poza zakresem

- **WHEN** klient pobiera `/gry?page=999`
- **THEN** serwer odpowiada kodem `200` i zwraca ostatnią stronę (strona 2 z 3 kartami przy 12 grach).

#### Scenario: Brak stronicowania gdy wyniki mieszczą się na jednej stronie

- **WHEN** klient pobiera `/gry?type=platformer` (1 gra z typem Platformówka w bazie)
- **THEN** strona pokazuje 1 kartę i nie zawiera elementu `nav.pagination`.

### Requirement: Czyszczenie filtrów i spójność chipów z sortowaniem

Formularz filtrów SHALL mieć przycisk wysyłający „Filtruj” oraz warunkowy odnośnik „Wyczyść” widoczny tylko przy aktywnych filtrach (niepuste `q` lub `type`, albo `sort` inne niż `featured`); chipy typów zachowują bieżące `q` i `sort` oraz resetują numer strony do 1.

#### Scenario: Przycisk Wyczyść przy domyślnym widoku

- **WHEN** klient pobiera `/gry` bez parametrów
- **THEN** w panelu filtrów nie ma odnośnika „Wyczyść”.

#### Scenario: Przycisk Wyczyść przy zmienionym sortowaniu

- **WHEN** klient pobiera `/gry?sort=newest`
- **THEN** w panelu filtrów pojawia się odnośnik „Wyczyść” prowadzący do `/gry`.

#### Scenario: Chip typu zachowuje frazę i sortowanie, ale wraca na pierwszą stronę

- **WHEN** użytkownik na adresie `/gry?q=the&sort=title&page=2` klika chip typu np. „RPG”
- **THEN** adres chipa prowadzi do `/gry` z parametrami `q=the`, `sort=title` i `type=rpg` bez parametru `page`.

#### Scenario: Chip Wszystkie usuwa typ z zachowaniem frazy i sortowania

- **WHEN** użytkownik na adresie `/gry?q=the&type=rpg&sort=newest&page=2` kliknie chip „Wszystkie”
- **THEN** odnośnik chipa „Wszystkie” prowadzi do `/gry` z parametrami `q=the` i `sort=newest` oraz bez parametrów `type` i `page`.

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

System SHALL budować listę wszystkich wartości słownika o `key = 'type'` posortowaną alfabetycznie według polskiej etykiety (bez rozróżniania wielkości liter) wraz z liczbą gier zawierających daną wartość w `types` i pokazywać ją w `<select name="type">` (opcja „Wszystkie typy” oraz format `Etykieta (liczba)`) i w pasku chipów `.type-chips` (chip „Wszystkie” oraz chipy typów).

#### Scenario: Liczniki na chipach odpowiadają danym z bazy

- **WHEN** klient pobiera `/gry` przy domyślnych 12 grach z fixtures i 7 wartościach słownika `type`
- **THEN** chip „Akcja” zawiera licznik `5`, chip „Roguelike” licznik `3`, a chip „Platformówka” licznik `1`, przy czym kolejność pozycji typów jest alfabetyczna według etykiet (pierwsza „Akcja”, druga „Metroidvania”, trzecia „Platformówka”).

#### Scenario: Aktywny stan chipa i komunikat filtru

- **WHEN** klient pobiera `/gry?type=roguelike`
- **THEN** chip „Roguelike” ma klasę `chip-active`, a chip „Wszystkie” nie ma tej klasy
- **AND** w `.results-bar` widoczna jest etykieta aktywnego filtru „Typ: Roguelike”.

#### Scenario: Select typów zawiera wszystkie wartości słownika

- **WHEN** klient odczyta `<select name="type">` na stronie `/gry` po fixtures
- **THEN** pierwsza opcja ma pustą wartość `value` i tekst „Wszystkie typy”, a pozostałe 7 opcji mają wartości ze słownika (`action`, `metroidvania` itd.) i teksty w formacie `Etykieta (liczba)`, np. `Akcja (5)`.

#### Scenario: Chip typu aktywny dla jednego wybranego typu

- **WHEN** klient pobiera `/gry?type=platformer`
- **THEN** dokładnie jeden chip typu (chip „Platformówka”) ma klasę `chip-active` i ma atrybut `aria-current="true"` lub `aria-pressed="true"`, a `<select name="type">` ma zaznaczoną opcję `value="platformer"`.
