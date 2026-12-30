# Filtrowanie, sortowanie i paginacja Specification

## Purpose

Zdolność określa reguły zawężania, porządkowania i dzielenia listy gier na strony w katalogu (`q`, `genre`, `sort`, `page`), bezpieczeństwo sortowania opartego na białej liście oraz spójność kontrolek formularza, chipów gatunków i odnośników stronicowania.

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

### Requirement: Filtrowanie po gatunku

System SHALL filtrować listę parametrem `genre` przez dokładne dopasowanie wartości gatunku po usunięciu białych znaków z brzegów; pusty parametr `genre` oznacza brak zawężenia gatunkowego, a filtr `q` i filtr `genre` mają się łączyć warunkiem koniunkcji (AND).

#### Scenario: Filtrowanie gatunku Roguelike

- **WHEN** klient pobiera `/gry?genre=Roguelike`
- **THEN** otrzymuje dokładnie 2 karty `.game-card`, a każda ma `.genre-pill` o wartości „Roguelike”

#### Scenario: Jednoczesne wyszukiwanie i filtr gatunku

- **WHEN** klient pobiera `/gry?genre=Roguelike&q=Hades`
- **THEN** otrzymuje tylko gry z gatunku Roguelike pasujące do frazy „Hades” (dokładnie 1 grę — Hades)

### Requirement: Lista gatunków z licznikami gier

System SHALL budować listę wszystkich gatunków obecnych w bazie w kolejności alfabetycznej wraz z liczbą gier każdego gatunku i pokazywać ją zarówno w polu `<select name="genre">` (z opcją „Wszystkie gatunki” oraz formatowaniem `Nazwa (liczba)`), jak i w pasku chipów `.genre-chips`.

#### Scenario: Liczniki na chipach odpowiadają danym z bazy

- **WHEN** klient pobiera `/gry` przy domyślnych 12 grach z fixtures
- **THEN** chip „Roguelike” zawiera licznik `2`, chip „Platformówka” licznik `1`, a gatunki są posortowane alfabetycznie

#### Scenario: Aktywny stan chipa i komunikat filtru

- **WHEN** klient pobiera `/gry?genre=Roguelike`
- **THEN** chip „Roguelike” ma klasę `chip-active`, a chip „Wszystkie” nie ma tej klasy
- **AND** w `.results-bar` widoczna jest etykieta aktywnego filtru „Gatunek: Roguelike”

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

System SHALL wyświetlać maksymalnie 9 gier na stronie (`PER_PAGE = 9`); nawigacja `.pagination` jest renderowana tylko wtedy, gdy liczba stron `pages` jest większa niż 1, a linki stron zachowują parametry `sort` zawsze oraz `q` i `genre`, gdy są niepuste.

#### Scenario: Pierwsza strona katalogu

- **WHEN** klient pobiera `/gry` przy 12 grach
- **THEN** strona zawiera 9 kart `.game-card`, nawigację z 2 numerami stron i nieaktywny przycisk „← Poprzednia”

#### Scenario: Druga strona sortowania alfabetycznego

- **WHEN** klient pobiera `/gry?sort=title&page=2` przy 12 grach w bazie
- **THEN** strona zawiera dokładnie 3 karty `.game-card` (Stardew Valley, Terraria, Undertale) i `.page-current` z wartością `2`

#### Scenario: Link stronicowania przenosi aktywne filtry

- **WHEN** klient pobiera stronę katalogu z parametrami `q`, `genre`, `sort` i liczbą stron `pages` większą niż 1
- **THEN** każdy link numeru strony w `.pagination` zawiera w `href` parametry `sort` oraz niepuste `q` i `genre` oraz właściwy numer `page`

#### Scenario: Stan przycisków na ostatniej stronie

- **WHEN** klient pobiera `/gry?page=2` przy 12 grach
- **THEN** przycisk „Następna →” jest wyłączonym elementem `<span>` bez odnośnika, a „← Poprzednia” jest linkiem z `rel="prev"` do strony 1

### Requirement: Normalizacja numeru strony do dozwolonego zakresu

System SHALL korygować numery stron spoza zakresu: wartości mniejsze od 1 oraz niepoprawne liczbowo są traktowane jako strona `1`, a numery większe od `pages` są obcinane do ostatniej dostępnej strony (`pages >= 1` nawet przy zerze wyników).

#### Scenario: Strona ujemna lub zerowa

- **WHEN** klient pobiera `/gry?page=0` lub `/gry?page=-5`
- **THEN** serwer odpowiada kodem `200` i zwraca pierwszą stronę z 9 kartami oraz `.page-current` równym `1`

#### Scenario: Strona poza zakresem

- **WHEN** klient pobiera `/gry?page=999`
- **THEN** serwer odpowiada kodem `200` i zwraca ostatnią stronę (strona 2 z 3 kartami przy 12 grach)

#### Scenario: Brak stronicowania gdy wyniki mieszczą się na jednej stronie

- **WHEN** klient pobiera `/gry?genre=Platformówka` (1 gra w bazie)
- **THEN** strona pokazuje 1 kartę i nie zawiera elementu `nav.pagination`

### Requirement: Czyszczenie filtrów i spójność chipów z sortowaniem

Formularz filtrów SHALL mieć przycisk wysyłający „Filtruj” oraz warunkowy odnośnik „Wyczyść” widoczny tylko przy aktywnych filtrach (niepuste `q` lub `genre`, albo `sort` inne niż `featured`); chipy gatunków zachowują bieżące `q` i `sort` oraz resetują numer strony.

#### Scenario: Przycisk Wyczyść przy domyślnym widoku

- **WHEN** klient pobiera `/gry` bez parametrów
- **THEN** w panelu filtrów nie ma odnośnika „Wyczyść”

#### Scenario: Przycisk Wyczyść przy zmienionym sortowaniu

- **WHEN** klient pobiera `/gry?sort=newest`
- **THEN** w panelu filtrów pojawia się odnośnik „Wyczyść” prowadzący do `/gry`

#### Scenario: Chip gatunku zachowuje frazę i sortowanie, ale wraca na pierwszą stronę

- **WHEN** użytkownik na adresie `/gry?q=the&sort=title&page=2` klika chip gatunku np. „RPG”
- **THEN** adres chipa prowadzi do `/gry` z parametrami `q=the`, `sort=title` i `genre=RPG` bez parametru `page`
