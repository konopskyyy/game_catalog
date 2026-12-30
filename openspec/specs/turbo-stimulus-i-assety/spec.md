# Turbo Frames, Stimulus i assety Specification

## Purpose

Zdolność określa zachowanie warstwy interfejsu: działanie katalogu wewnątrz Turbo Frame z aktualizacją URL, automatyczne wysyłanie formularza przez kontroler Stimulus `filter-form` z debounce i zachowaniem fokusu, ładowanie JavaScriptu przez Importmap bez Node.js oraz ciemny motyw w czystym CSS.

## Requirements

### Requirement: Cały obszar interakcji katalogu w jednym Turbo Frame

Formularz filtrów, chipy typów, pasek wyników, siatka kart (lub stan pusty) oraz paginacja SHALL znajdować się wewnątrz `<turbo-frame id="games" data-turbo-action="advance">`, a formularz ma mieć `method="get"`, akcję do `/gry` oraz `data-turbo-frame="games"`.

#### Scenario: Chip i paginacja aktualizują również kontrolki formularza

- **WHEN** użytkownik z włączonym JavaScriptem klika chip typu lub numer strony wewnątrz katalogu
- **THEN** Turbo wymienia zawartość ramki `games`, dzięki czemu `selected` w `<select>` oraz klasa `chip-active` odzwierciedlają nowy URL.

#### Scenario: Formularz wysyłany do własnej ramki

- **WHEN** klient odczytuje HTML `/gry`
- **THEN** element `form.filter-form` ma atrybuty `method="get"`, `data-turbo-frame="games"` oraz `action` wskazujący `/gry`.

### Requirement: Aktualizacja paska adresu i historii przeglądarki

Atrybut `data-turbo-action="advance"` na ramie `games` SHALL powodować, że po przejściu Turbo Frame przeglądarka zapisuje nowy wpis historii i wyświetla filtrowany adres URL (`?q=...&type=...&sort=...&page=...`), dzięki czemu przyciski Wstecz i Dalej przywracają wcześniejsze widoki katalogu.

#### Scenario: Powrót przyciskiem Wstecz po filtracji

- **WHEN** użytkownik wybierze typ „Roguelike”, a następnie użyje przycisku Wstecz przeglądarki
- **THEN** pasek adresu wraca do poprzedniego URL katalogu, a zawartość ramki `games` odpowiada temu poprzedniemu widokowi.

### Requirement: Automatyczne wysyłanie formularza przez Stimulus z debounce

Kontroler Stimulus `filter-form` podpięty pod `form.filter-form` (`data-controller="filter-form"`) SHALL wysyłać formularz po 350 ms bezczynności podczas wpisywania w polu tekstowym (target `query`, akcja `input->filter-form#onQueryInput`) oraz natychmiast po zmianie pól `type` i `sort` (akcja `change->filter-form#submitForm`) poprzez `this.element.requestSubmit()`.

#### Scenario: Kilka szybkich naciśnięć klawiszy daje jedno wysłanie

- **WHEN** użytkownik wpisuje kolejne litery słowa w odstępach krótszych niż 350 ms
- **THEN** każda litera kasuje poprzedni licznik czasowy (`clearTimeout`) i wysyłka następuje tylko raz, 350 ms po ostatnim naciśnięciu.

#### Scenario: Zmiana sortowania z listy rozwijanej

- **WHEN** użytkownik wybierze opcję „Tytuł A–Z” w `<select name="sort">`
- **THEN** kontroler wywołuje `requestSubmit()` bez oczekiwania na opóźnienie debounce.

#### Scenario: Odmontowanie kontrolera przed upływem opóźnienia

- **WHEN** element formularza zostanie usunięty z DOM przed upływem 350 ms po wpisaniu znaku
- **THEN** metoda `disconnect()` czyści oczekujący timer i nie wysyła zbędnego żądania.

### Requirement: Przywracanie fokusu i pozycji kursora po podmianie ramki

Przed wysłaniem formularza kontroler Stimulus SHALL zapisać znacznik `1` pod kluczem `sessionStorage` równym `indieshelf.filterFocus`, jeśli aktywnym elementem jest pole `input[type="search"]`, a po podpięciu kontrolera (`connect()`) przy ustawionym znaczniku usunąć go i przywrócić fokus z kursorem na końcu tekstu.

#### Scenario: Dopisywanie kolejnej frazy po przeładowaniu ramki

- **WHEN** użytkownik wpisuje „Hades” w pole wyszukiwania i ramka `games` zostaje wymieniona przez Turbo
- **THEN** po ponownym podpięciu kontrolera fokus wraca do pola `queryTarget`, a kursor ustawia się na końcu wpisanego tekstu

#### Scenario: Brak wymuszania fokusu przy zmianie selecta

- **WHEN** użytkownik zmienia wartość `<select>` i fokus nie był w polu wyszukiwania
- **THEN** kontroler nie zapisuje znacznika fokusu i po podmianie ramki nie przenosi kursora do wyszukiwarki

### Requirement: Pełna obsługa katalogu bez JavaScriptu

Filtrowanie i stronicowanie SHALL działać także z całkowicie wyłączonym JavaScriptem: formularz `GET` z przyciskiem „Filtruj” oraz klasyczne odnośniki `<a href="...">` dla chipów, stron i kart zwracają pełne strony HTML z kodem `200`.

#### Scenario: Wysłanie formularza bez JavaScriptu

- **WHEN** klient HTTP nie wykonujący JavaScriptu przesyła formularz GET z `q=Celeste`
- **THEN** serwer zwraca pełny dokument HTML katalogu z przefiltrowanymi wynikami (1 karta Celeste)

#### Scenario: Przejście po klasycznym linku paginacji bez JavaScriptu

- **WHEN** klient HTTP otwiera bezpośrednio adres `/gry?page=2&sort=title`
- **THEN** otrzymuje pełny dokument HTML z drugą stroną wyników i działającymi linkami dalszej nawigacji

### Requirement: JavaScript przez Importmap i lokalne pliki bez Node.js

Strona SHALL zawierać blok `<script type="importmap">` wygenerowany przez `{{ importmap('app') }}`, wpis `app` w `importmap.php` oraz lokalne mapowania dla `@hotwired/turbo`, `@hotwired/stimulus`, `@symfony/stimulus-bundle`, `react`, `react-dom`, `react-dom/client` i `@symfony/ux-react`; paczki JS mają być pobierane lokalnie do `assets/vendor/` (lub z `vendor/symfony/` dla bundle'i Symfony) zamiast z publicznych CDN.

#### Scenario: Sprawdzenie mapy importów w odpowiedzi HTML

- **WHEN** klient pobiera `/gry` lub stronę panelu
- **THEN** w dokumencie istnieje `script[type="importmap"]` zawierający klucze `app`, `@hotwired/turbo`, `@hotwired/stimulus`, `@symfony/stimulus-bundle`, `react`, `react-dom/client` oraz `@symfony/ux-react` wskazujące lokalne adresy aplikacji (ścieżki zaczynające się od `/`, bez hostów CDN).

#### Scenario: Uruchomienie aplikacji Stimulus bez bundlera

- **WHEN** przeglądarka pobiera moduł `app` z importmapy
- **THEN** moduł wywołuje `registerReactControllerComponents()` z `@symfony/ux-react` przed importem `stimulus_bootstrap.js`, który uruchamia `startStimulusApp()` z `@symfony/stimulus-bundle` i rejestruje kontroler `filter-form` (bez lazy-load).

### Requirement: Ciemny motyw graficzny i responsywność w czystym CSS

Wygląd serwisu SHALL być zapewniony wyłącznie przez własny arkusz `assets/styles/app.css` dołączony przez `asset('styles/app.css')` (bez frameworków CSS), oparty na ciemnych zmiennych kolorów, widocznym stylu fokusu klawiatury, responsywnych siatkach oraz obsłudze `prefers-reduced-motion`.

#### Scenario: Arkusz CSS dostępny przez serwer WWW

- **WHEN** klient odczyta adres `href` z `<link rel="stylesheet">` na stronie `/gry` i pobierze ten URL
- **THEN** serwer odpowiada kodem `200` i typem treści `text/css` zawierającym zmienne motywu (m.in. `--bg: #0d0c14` i `--accent: #ff6b4a`)

#### Scenario: Układ na różnych szerokościach ekranu

- **WHEN** strona jest wyświetlana na ekranie szerokim, średnim (<= 980 px) lub telefonie (<= 680 px)
- **THEN** siatka `.games-grid` układa karty odpowiednio w 3, 2 lub 1 kolumnie, a `.filter-form` przełącza się z 4 kolumn na 2, a następnie 1

#### Scenario: Widoczność fokusu i ograniczenie animacji

- **WHEN** użytkownik nawiguje klawiszem Tab lub ma w systemie włączone `prefers-reduced-motion: reduce`
- **THEN** arkusz definiuje kontrastowy obrys `:focus-visible` i skraca czasy animacji oraz przejść w regule `@media (prefers-reduced-motion: reduce)`
