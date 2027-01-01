# Interfejs React i assety Specification

## Purpose

Zdolność określa zachowanie warstwy interfejsu: renderowanie wszystkich stron w React, filtrowanie katalogu z debounce i przywracaniem fokusu, ładowanie JavaScriptu przez Importmap bez Node.js oraz stylówkę Poziom Jeden w czystym CSS.

## Requirements

### Requirement: Pełna obsługa katalogu bez JavaScriptu

Filtrowanie i stronicowanie SHALL działać także z całkowicie wyłączonym JavaScriptem: formularz `GET` z przyciskiem „Filtruj” oraz klasyczne odnośniki `<a href="...">` dla chipów, stron i kart zwracają pełne strony HTML z kodem `200`.

#### Scenario: Wysłanie formularza bez JavaScriptu

- **WHEN** klient HTTP nie wykonujący JavaScriptu przesyła formularz GET z `q=Celeste`
- **THEN** serwer zwraca pełny dokument HTML katalogu z przefiltrowanymi wynikami (1 karta Celeste)

#### Scenario: Przejście po klasycznym linku paginacji bez JavaScriptu

- **WHEN** klient HTTP otwiera bezpośrednio adres `/gry?page=2&sort=title`
- **THEN** otrzymuje pełny dokument HTML z drugą stroną wyników i działającymi linkami dalszej nawigacji

### Requirement: JavaScript przez Importmap i lokalne pliki bez Node.js

Strona SHALL zawierać blok `<script type="importmap">` wygenerowany przez `{{ importmap('app') }}`, wpis `app` w `importmap.php` oraz lokalne mapowania dla `@hotwired/stimulus`, `@symfony/stimulus-bundle`, `react`, `react-dom`, `react-dom/client` i `@symfony/ux-react`; paczki JS mają być pobierane lokalnie do `assets/vendor/` (lub z `vendor/symfony/` dla bundle'ów Symfony) zamiast z publicznych CDN.

#### Scenario: Sprawdzenie mapy importów w odpowiedzi HTML

- **WHEN** klient pobiera `/gry` lub stronę panelu
- **THEN** w dokumencie istnieje `script[type="importmap"]` zawierający klucze `app`, `@hotwired/stimulus`, `@symfony/stimulus-bundle`, `react`, `react-dom/client` oraz `@symfony/ux-react` wskazujące lokalne adresy aplikacji (ścieżki zaczynające się od `/`, bez hostów CDN)
- **AND** klucz `@hotwired/turbo` nie występuje w mapie.

#### Scenario: Uruchomienie aplikacji Stimulus bez bundlera

- **WHEN** przeglądarka pobiera moduł `app` z importmapy
- **THEN** moduł wywołuje `registerReactControllerComponents()` z `@symfony/ux-react` przed importem `stimulus_bootstrap.js`, który uruchamia `startStimulusApp()` z `@symfony/stimulus-bundle` i montuje komponenty React przez most Stimulus.

### Requirement: Pełna obsługa katalogu bez podmiany ramki

Formularz filtrów SHALL wysyłać żądanie GET do `/gry`, a chipy typów, karty i paginacja SHALL być zwykłymi odnośnikami `<a href>`; przejścia aktualizują pasek adresu i historię przeglądarki bez Turbo Frame.

#### Scenario: Chip typu i stronicowanie zmieniają adres URL

- **WHEN** użytkownik klika chip typu „Roguelike” lub numer strony w katalogu
- **THEN** przeglądarka przechodzi pod adres `/gry` z odpowiednimi parametrami `q`, `type`, `sort` i `page`, a React montuje katalog z propsami dla nowego adresu.

#### Scenario: Formularz filtrów bez Turbo

- **WHEN** użytkownik wysyła formularz `form.filter-form`
- **THEN** przeglądarka wykonuje standardowe żądanie GET do `/gry` z polami `q`, `type` i `sort`, bez atrybutu `data-turbo-frame`.

### Requirement: Automatyczne wysyłanie formularza przez React z debounce

Komponent `Catalog.js` SHALL wysyłać formularz po 350 ms bezczynności podczas wpisywania w pole `q` oraz natychmiast po zmianie pól `type` i `sort`; oczekujący timer jest czyszczony przy odmontowaniu.

#### Scenario: Kilka szybkich naciśnięć klawiszy daje jedno wysłanie

- **WHEN** użytkownik wpisuje kolejne litery w odstępach krótszych niż 350 ms
- **THEN** poprzedni licznik czasowy jest kasowany i formularz wysyła się tylko raz, 350 ms po ostatnim naciśnięciu.

#### Scenario: Zmiana sortowania z listy rozwijanej

- **WHEN** użytkownik wybierze opcję „Tytuł A–Z” w `<select name="sort">`
- **THEN** formularz wysyła się natychmiast, bez oczekiwania na debounce.

### Requirement: Jasny motyw Poziom Jeden i responsywność w czystym CSS

Wygląd serwisu SHALL być zapewniony wyłącznie przez własny arkusz `assets/styles/app.css` dołączony przez `asset('styles/app.css')` (bez frameworków CSS), wzorowany na motywie `poziom_jeden_theme`: niebo `#5C94FC`, białe chmury, grube czarne obramowania, twarde cienie, kolory `#FF0000`, `#FFCC00`, `#0070FF`, `#00A000` oraz lokalne fonty `Outfit` i `Press Start 2P` z `assets/fonts/`.

#### Scenario: Arkusz CSS i fonty dostępne lokalnie

- **WHEN** klient odczyta adres `href` z `<link rel="stylesheet">` na stronie `/gry` i pobierze ten URL
- **THEN** serwer odpowiada kodem `200` i typem treści `text/css` zawierającym zmienne motywu (`--m-sky: #5C94FC`) oraz reguły `@font-face` bez zewnętrznych adresów fontów.

#### Scenario: Układ na różnych szerokościach ekranu

- **WHEN** strona jest wyświetlana na ekranie szerokim, średnim (<= 980 px) lub telefonie (<= 680 px)
- **THEN** siatka `.games-grid` układa karty odpowiednio w 3, 2 lub 1 kolumnie, a `.filter-form` przełącza się z 4 kolumn na 2, a następnie 1, a menu w nagłówku korzysta z przełącznika `.nav-toggle`.

#### Scenario: Widoczność fokusu i ograniczenie animacji

- **WHEN** użytkownik nawiguje klawiszem Tab lub ma w systemie włączone `prefers-reduced-motion: reduce`
- **THEN** arkusz definiuje kontrastowy obrys `:focus-visible` i skraca czasy animacji oraz przejść w regule `@media (prefers-reduced-motion: reduce)`.

### Requirement: Cały interfejs renderowany w React

Każda strona SHALL osadzać dokładnie jeden komponent React przez `react_component()` w `templates/app.html.twig` lub szablonie błędu 404 i przekazywać mu propsy z danymi oraz adresami; nagłówek, nawigacja, stopka i treść strony SHALL być renderowane w komponentach z `assets/react/controllers/` jako czyste moduły ES bez JSX i bez Node.js.

#### Scenario: Strona zawiera kontener React z propsami

- **WHEN** klient pobiera dowolną stronę serwisu
- **THEN** dokument HTML zawiera `div#app` z atrybutem `data-symfony--ux-react--react-component-value` oraz `data-symfony--ux-react--react-props-value`
- **AND** zawiera `<noscript>` z komunikatem o wymaganiu JavaScriptu.

#### Scenario: Brak szablonów z treścią stron

- **WHEN** sprawdzona zostanie zawartość katalogu `templates/`
- **THEN** istnieje wyłącznie szablon `app.html.twig` oraz `bundles/TwigBundle/Exception/error404.html.twig`, a w `assets/` nie ma pliku `controllers/filter_form_controller.js`.

### Requirement: Przywracanie fokusu po automatycznym wyszukiwaniu

Automatyczne wysłanie formularza przeładowuje dokument. Jeśli pole `q` miało fokus, `Catalog.js` SHALL zapisać znacznik `poziomjeden.filterFocus` w `sessionStorage`, a po zamontowaniu usunąć go, ustawić fokus w polu `q` i kursor na końcu tekstu.

#### Scenario: Fokus wraca do pola wyszukiwania

- **WHEN** użytkownik wpisuje frazę i automatyczne wysłanie przeładowuje stronę z wynikami
- **THEN** pole `q` ma fokus, a kursor stoi na końcu wpisanej frazy.

### Requirement: Popupy i baner zgód w stylu Poziom Jeden

Modal dokumentu prawnego i baner zgód cookies SHALL być komponentami React z `React.createElement` w `assets/react/controllers/`, ostylowanymi w `assets/styles/app.css` grubymi czarnymi ramkami, twardym cieniem i kolorami motywu. Modal MUST wyświetlać się nad treścią z przyciemnionym tłem, a baner MUST zajmować dolny obszar ekranu i dostosowywać się do telefonu.

#### Scenario: Modal nad treścią

- **WHEN** użytkownik otworzy dokument prawny w popupie
- **THEN** modal ma `position: fixed`, tło przykrywa stronę, a treść przewija się w obrębie okna.

#### Scenario: Responsywny baner cookies

- **WHEN** strona jest wyświetlana na ekranie o szerokości do 680 px
- **THEN** przyciski i przełączniki banera układają się pionowo i pozostają w całości widoczne.
