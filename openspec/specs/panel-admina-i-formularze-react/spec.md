# panel-admina-i-formularze-react Specification

## Purpose

Zdolność określa działanie panelu twórcy i panelu administratora z formularzami gier zbudowanymi w React 19 bez JSX oraz endpointów JSON wykonujących operacje przez szyny CQRS z ochroną CSRF, walidacją i kontrolą własności.

## Requirements

### Requirement: Panel twórcy i panel administratora montujące komponenty React

System SHALL udostępniać stronę `/panel` (dla zalogowanego użytkownika z listą jego gier) oraz `/admin` (dla `ROLE_ADMIN` z listą wszystkich gier, słownikiem typów i formularzem ustawień analityki). Strony te oraz formularze `/panel/gry/nowa` i `/panel/gry/{id}/edycja` SHALL osadzać komponenty React `Panel`, `Admin`, `GamesManager`, `GameForm`, `DictionaryManager` i `SettingsForm` przez `react_component()` w `templates/app.html.twig` z propsami danych początkowych i tokenu CSRF.

#### Scenario: Panel twórcy pokazuje wyłącznie jego gry w komponencie

- **WHEN** zalogowany `dev@poziomjeden.pl` otwiera `/panel`
- **THEN** strona zwraca `200` z `react-component-value="Panel"`, a props zawierają 4 gry tego użytkownika i nie zawierają tytułów gier innych właścicieli.

#### Scenario: Administrator widzi wszystkie gry w panelu admina

- **WHEN** zalogowany administrator otwiera `/admin`
- **THEN** strona zwraca `200` z `react-component-value="Admin"`, props `games` zawierają wszystkie 12 gier z fixtures, `isAdmin = true`, `entries` ze słownika typów oraz `settings` i `settingsCsrfToken`.

#### Scenario: Formularz nowej gry i edycji montuje GameForm

- **WHEN** właściciel otwiera `/panel/gry/nowa` lub `/panel/gry/{id}/edycja` dla własnej gry
- **THEN** strona zwraca `200` z `react-component-value="GameForm"` i propsami obejmującymi słownik typów, `csrfToken`, `heading` (nagłówek formularza) oraz `backUrl`.

#### Scenario: Brak dostępu do formularza edycji cudzej gry

- **WHEN** użytkownik z `ROLE_USER` otwiera `/panel/gry/{id}/edycja` dla gry innego właściciela
- **THEN** serwer odpowiada kodem `403`.

### Requirement: Komponenty React w czystym ES bez JSX i bez Node.js

Wszystkie pliki w `assets/react/controllers/` SHALL być czystymi modułami ES eksportującymi domyślnie funkcję komponentu i używającymi wyłącznie wywołań `React.createElement` (bez składni JSX) oraz nie mogą importować `@hotwired/turbo`. Komponenty SHALL być pobierane lokalnie przez importmapę (`react`, `react-dom/client`, `@symfony/ux-react`) bez zapytań do publicznych CDN i bez `package.json` ani `node_modules`.

#### Scenario: Kod źródłowy komponentów nie zawiera JSX ani plików JSX

- **WHEN** przeczytane zostaną pliki w `assets/react/controllers/`
- **THEN** w katalogu istnieją wyłącznie pliki `.js`, komponenty zawierają `React.createElement` i `export default`, nie zawierają składni JSX ani importu Turbo.

#### Scenario: Brak Node.js w projekcie

- **WHEN** sprawdzony zostanie katalog główny projektu
- **THEN** nie istnieją plik `package.json` ani katalog `node_modules/`.

#### Scenario: Montowanie w przeglądarce bez błędów JS

- **WHEN** przeglądarka z włączonym JavaScriptem otworzy `/panel` po zalogowaniu oraz `/admin` po zalogowaniu jako administrator
- **THEN** komponent React renderuje listę gier i kontrolki formularza, a w konsoli przeglądarki nie występują nieobsłużone błędy wykonania.

### Requirement: Usuwanie gry w React z potwierdzeniem

`GamesManager` SHALL wyświetlać przy każdej grze przycisk „Usuń” oraz odnośnik „Edytuj”. Kliknięcie „Usuń” SHALL wymagać potwierdzenia przez `window.confirm`; po potwierdzeniu komponent wysyła `fetch` z `FormData` z `_csrf_token` do `/panel/api/gry/{id}/usun`, po sukcesie odświeża widok przez `window.location.reload()`, a przy błędzie wyświetla komunikat bez usuwania pozycji.

#### Scenario: Anulowanie potwierdzenia nie wysyła żądania

- **WHEN** użytkownik kliknie „Usuń”, a dialog `window.confirm` zwróci `false`
- **THEN** żadne żądanie sieciowe usunięcia nie zostaje wysłane i gra pozostaje na liście.

#### Scenario: Potwierdzenie usuwa grę i odświeża widok

- **WHEN** użytkownik potwierdzi usunięcie własnej gry w dialogu `window.confirm` (`true`)
- **THEN** komponent wysyła żądanie z tokenem CSRF do endpointu usuwania tej gry, po sukcesie przeładowuje stronę, a gra znika z bazy danych.

#### Scenario: Błąd usuwania wyświetla komunikat

- **WHEN** serwer odpowie kodem `403` lub `422` na żądanie usunięcia
- **THEN** komponent wyświetla komunikat błędu, a gra pozostaje w bazie i na liście.

### Requirement: Endpointy JSON CRUD gier oparte na szynach CQRS

System SHALL udostępniać dla zalogowanego użytkownika endpointy `GET /panel/api/gry` (gry użytkownika, dla admina wszystkie), `GET /panel/api/gry/{id}` (dla właściciela lub admina), `POST /panel/api/gry` (`201`, JSON `{id, redirect}`), `POST /panel/api/gry/{id}` (`200`, JSON `{id, redirect}`) oraz `POST` i `DELETE /panel/api/gry/{id}/usun` (`200`, JSON `{redirect}`). Mutacje SHALL trafiać na `command.bus`, a odczyty na `query.bus`.

#### Scenario: Utworzenie gry przez API zwraca 201 i zapisuje w bazie

- **WHEN** zalogowany właściciel wyśle `POST /panel/api/gry` z poprawnymi polami i ważnym `_csrf_token`
- **THEN** serwer odpowie `201` z JSON zawierającym `id` i `redirect` (`/gry/{slug}`), a w bazie istnieje gra z właścicielem równym zalogowanemu użytkownikowi i przekazanymi `types`.

#### Scenario: Edycja gry przez API zwraca 200 i aktualizuje pola

- **WHEN** właściciel wyśle `POST /panel/api/gry/{id}` z nowym tytułem, slugiem i innym zestawem `types` oraz ważnym tokenem
- **THEN** serwer odpowie `200` z JSON `{id, redirect}`, a gra w bazie ma zaktualizowane pola i liczba rekordów się nie zmienia.

#### Scenario: Usunięcie gry przez API usuwa rekord

- **WHEN** właściciel wyśle `POST` lub `DELETE` do `/panel/api/gry/{id}/usun` z ważnym tokenem CSRF
- **THEN** serwer odpowie `200` z JSON zawierającym `redirect`, a rekord znika z tabeli `games`.

#### Scenario: Nieistniejące id w API zwraca 404 JSON

- **WHEN** zalogowany klient wyśle `GET` lub `POST` na `/panel/api/gry/{id}` z `id` nieistniejącym w bazie
- **THEN** serwer odpowie kodem `404` z odpowiedzią w formacie JSON.

### Requirement: Walidacja JSON 422 i ochrona CSRF 403 na endpointach gier

Endpointy JSON mutujące gry SHALL sprawdzać `_csrf_token` (identyfikator tokenu `game_form`) przed wykonaniem komendy: brak lub błędny token daje kod `403` z JSON i brak zmian w bazie. Wyjątek `ValidationFailedException` z szyny SHALL być mapowany na kod `422` z nagłówkiem `application/json` i obiektem `errors` przypisującym listę komunikatów do nazw pól (`title`, `slug`, `types`, `coverImage` itd.).

#### Scenario: Błędny lub brakujący token CSRF daje 403 JSON

- **WHEN** zalogowany klient wyśle `POST /panel/api/gry` bez `_csrf_token` lub z błędną wartością tokenu
- **THEN** otrzymuje kod `403` i odpowiedź JSON z kluczem `message` lub `error`, a liczba gier w bazie się nie zmienia.

#### Scenario: Naruszenie walidacji daje 422 z mapą błędów pól

- **WHEN** klient wyśle poprawny token CSRF, ale niepoprawne dane gry (pusty `title`, slug ze spacją, `types` z nieznanej wartości słownika lub duplikat istniejącego sluga)
- **THEN** otrzymuje kod `422` z JSON, którego `errors` zawiera odpowiednie klucze (`title`, `slug` lub `types`) z niepustymi listami komunikatów po polsku, a w bazie nie powstaje nowy rekord.

#### Scenario: Duplikat sluga przy edycji wskazuje pole slug

- **WHEN** użytkownik edytuje własną grę nadając jej slug innej istniejącej gry
- **THEN** otrzymuje `422` z błędem pod kluczem `slug` („Gra o tym adresie URL (slug) już istnieje.”), natomiast edycja z zachowaniem własnego dotychczasowego sluga zwraca kod `200`.

### Requirement: Upload okładek i lokalny magazyn plików

Przesłany plik okładki SHALL być sprawdzany pod kątem obrazu (rozszerzenia `png`, `jpg`, `jpeg`, `webp`, `svg` i typ MIME obrazu) oraz maksymalnego rozmiaru `2 MB` (błąd daje `422` dla pola `coverImage`). Poprawny plik SHALL trafić do `public/uploads/covers/` pod unikalną nazwą z przyrostkiem losowym, a w `coverImage` zapisany zostanie adres `uploads/covers/...`. Podmiana okładki lub usunięcie gry SHALL usuwać stary plik z `public/uploads/covers/`.

#### Scenario: Poprawny upload PNG zapisuje plik i ścieżkę

- **WHEN** użytkownik tworzy grę z poprawnym plikiem PNG mniejszym niż 2 MB
- **THEN** odpowiedź ma kod `201`, plik istnieje w `public/uploads/covers/` z rozszerzeniem `.png`, `coverImage` w bazie zaczyna się od `uploads/covers/`, a w środowisku Docker pobranie tego adresu przez Nginx zwraca kod `200`.

#### Scenario: Niepoprawny plik okładki odrzucany z 422

- **WHEN** użytkownik wyśle jako okładkę plik tekstowy `.txt` lub plik graficzny większy niż `2 MB`
- **THEN** otrzymuje kod `422` z błędem pod kluczem `coverImage`, a w `public/uploads/covers/` nie powstaje nowy plik tej gry.

#### Scenario: Gra bez nowej okładki dostaje domyślną lub zachowuje obecną

- **WHEN** gra jest tworzona bez pliku okładki albo edytowana bez wysyłania nowego pliku
- **THEN** nowa gra otrzymuje `coverImage` równe `images/covers/default.svg`, a edycja bez pliku zachowuje dotychczasową ścieżkę okładki.

#### Scenario: Usunięcie gry usuwa jej przesłaną okładkę z dysku

- **WHEN** gra z okładką zapisaną w `uploads/covers/` zostanie usunięta lub otrzyma nową okładkę
- **THEN** poprzedni plik z `public/uploads/covers/` zostaje usunięty z dysku.

### Requirement: Formularz gry w React z wysyłką fetch FormData

`GameForm` SHALL zawierać pola tytułu, sluga, zajawki, opisu, twórcy, wielu typów, tagów, daty premiery, opcjonalnego adresu sklepu, flagi polecanej oraz pliku okładki. Wysyłka SHALL odbywać się przez `fetch` z `FormData` zawierającym `_csrf_token` do endpointu tworzenia lub edycji, z zablokowaniem ponownej wysyłki na czas trwania żądania; po sukcesie komponent przenosi przeglądarkę przez `window.location.assign(result.redirect)`.

#### Scenario: Pomyślne dodanie gry przekierowuje na stronę gry

- **WHEN** użytkownik wyśle poprawny formularz, a serwer odpowie `201` z JSON zawierającym `redirect`
- **THEN** komponent wywołuje `window.location.assign(result.redirect)`.

#### Scenario: Błędy walidacji wyświetlane przy polach

- **WHEN** serwer odpowie kodem `422` z JSON zawierającym `errors` dla pól `title` i `types`
- **THEN** formularz nie wykonuje nawigacji, wyświetla komunikaty błędów przy polach `title` i `types`, ustawia `aria-invalid="true"` i zachowuje wpisane wartości.

#### Scenario: Wysyłka pliku okładki w FormData

- **WHEN** użytkownik wybierze plik graficzny w polu `coverImage` i wyśle formularz
- **THEN** żądanie `fetch` wysyła plik pod kluczem `coverImage` w obiekcie `FormData` bez ręcznego ustawiania nagłówka `Content-Type`.

### Requirement: Słownik typów w komponencie React

Komponent `DictionaryManager.js` SHALL renderować listę wpisów słownika `.dictionary-list` (etykieta i wartość w formacie `Etykieta (wartość)`) z formularzami usuwania `POST /admin/slownik/{id}/usun` oraz formularz dodawania `POST /admin/slownik` z polem `value` i ukrytym tokenem `dictionary`; komunikaty flash z propsów SHALL być wyświetlane w `.flash`.

#### Scenario: Dodanie i usunięcie wartości słownika

- **WHEN** administrator wyśle formularz „Dodaj typ” lub formularz usunięcia wpisu z poprawnym tokenem CSRF
- **THEN** serwer wykonuje komendę na `command.bus`, przekierowuje do `/admin`, a propsy `Admin` zawierają zaktualizowaną listę `entries` i komunikat flash.

#### Scenario: Błędny token CSRF w słowniku

- **WHEN** żądanie dodania lub usunięcia wpisu słownika ma nieprawidłowy `_csrf_token`
- **THEN** serwer odpowiada kodem `403` i nie zmienia zawartości tabeli `dictionary_entries`.

### Requirement: Wyszukiwarka tagów i pomoc przy slugu

Formularz gry SHALL podpowiadać tagi z katalogu pasujące do wpisanego tekstu i pozwalać dodać nowy tag. Slug nowej gry SHALL powstawać z tytułu, dopóki użytkownik go nie zmieni. Po wyjściu z pola slug MUST zawierać tylko małe litery, cyfry i myślniki, a adres sklepu bez protokołu SHALL dostać `https://`.

#### Scenario: Adres wpisany w pole slug

- **WHEN** użytkownik wpisze `www.wp.pl` w slug i wyjdzie z pola
- **THEN** pole zawiera `www-wp-pl`.
