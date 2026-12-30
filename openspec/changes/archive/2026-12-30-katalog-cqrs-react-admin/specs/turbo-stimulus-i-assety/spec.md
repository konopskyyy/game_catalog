## MODIFIED Requirements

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

### Requirement: JavaScript przez Importmap i lokalne pliki bez Node.js

Strona SHALL zawierać blok `<script type="importmap">` wygenerowany przez `{{ importmap('app') }}`, wpis `app` w `importmap.php` oraz lokalne mapowania dla `@hotwired/turbo`, `@hotwired/stimulus`, `@symfony/stimulus-bundle`, `react`, `react-dom`, `react-dom/client` i `@symfony/ux-react`; paczki JS mają być pobierane lokalnie do `assets/vendor/` (lub z `vendor/symfony/` dla bundle'i Symfony) zamiast z publicznych CDN.

#### Scenario: Sprawdzenie mapy importów w odpowiedzi HTML

- **WHEN** klient pobiera `/gry` lub stronę panelu
- **THEN** w dokumencie istnieje `script[type="importmap"]` zawierający klucze `app`, `@hotwired/turbo`, `@hotwired/stimulus`, `@symfony/stimulus-bundle`, `react`, `react-dom/client` oraz `@symfony/ux-react` wskazujące lokalne adresy aplikacji (ścieżki zaczynające się od `/`, bez hostów CDN).

#### Scenario: Uruchomienie aplikacji Stimulus bez bundlera

- **WHEN** przeglądarka pobiera moduł `app` z importmapy
- **THEN** moduł wywołuje `registerReactControllerComponents()` z `@symfony/ux-react` przed importem `stimulus_bootstrap.js`, który uruchamia `startStimulusApp()` z `@symfony/stimulus-bundle` i rejestruje kontroler `filter-form` (bez lazy-load).
