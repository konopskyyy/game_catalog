# panel-admina-i-formularze-react Specification

## Purpose

Zdolność określa działanie panelu twórcy i panelu administratora z formularzami gier zbudowanymi w React 19 bez JSX oraz endpointów JSON wykonujących operacje przez szyny CQRS z ochroną CSRF, walidacją i kontrolą własności.

## Requirements

### Requirement: Panel twórcy i panel administratora montujące komponenty React

System SHALL udostępniać stronę `/panel` (dla zalogowanego użytkownika z listą jego gier) oraz `/admin` (dla `ROLE_ADMIN` z listą wszystkich gier i zarządzaniem słownikiem). Strony te oraz formularze `/panel/gry/nowa` i `/panel/gry/{id}/edycja` SHALL montować komponenty React `GamesManager` i `GameForm` z `assets/react/controllers/` przez funkcję Twig `react_component()` z przekazaniem propsów danych początkowych, typów ze słownika i tokenu CSRF.

#### Scenario: Panel twórcy pokazuje wyłącznie jego gry w komponencie

- **WHEN** zalogowany `dev@poziomjeden.pl` otwiera `/panel`
- **THEN** strona zwraca `200` i zawiera kontener `.react-games-manager` z atrybutami `react_component` dla `GamesManager`, którego propsy zawierają 4 gry tego użytkownika i nie zawierają tytułów gier innych właścicieli.

#### Scenario: Administrator widzi wszystkie gry w panelu admina

- **WHEN** zalogowany administrator otwiera `/admin`
- **THEN** strona zwraca `200`, propsy kontenera `.react-games-manager` zawierają wszystkie 12 gier z fixtures i informację o uprawnieniach administratora, a obok renderowany jest słownik typów.

#### Scenario: Formularz nowej gry i edycji montuje GameForm

- **WHEN** właściciel otwiera `/panel/gry/nowa` lub `/panel/gry/{id}/edycja` dla własnej gry
- **THEN** strona zwraca `200` i zawiera kontener `.react-game-form` z propsami komponentu `GameForm` obejmującymi słownik typów oraz `csrfToken`.

#### Scenario: Brak dostępu do formularza edycji cudzej gry

- **WHEN** użytkownik z `ROLE_USER` otwiera `/panel/gry/{id}/edycja` dla gry innego właściciela
- **THEN** serwer odpowiada kodem `403`.

### Requirement: Komponenty React w czystym ES bez JSX i bez Node.js

Pliki `assets/react/controllers/GameForm.js` i `assets/react/controllers/GamesManager.js` SHALL być czystymi modułami ES eksportującymi domyślnie funkcję komponentu i używającymi wyłącznie wywołań `React.createElement` (bez składni JSX). Komponenty SHALL być pobierane lokalnie przez importmapę (`react`, `react-dom/client`, `@symfony/ux-react`) bez zapytań do publicznych CDN i bez wymogu `package.json` ani `node_modules`.

#### Scenario: Kod źródłowy komponentów nie zawiera JSX ani plików JSX

- **WHEN** przeczytane zostaną pliki w `assets/react/controllers/`
- **THEN** w katalogu istnieją wyłącznie pliki `.js`, komponenty zawierają `React.createElement` i `export default`, nie zawierają składni JSX (np. zwracanych literałów `<div>` w kodzie JS) i plik `Hello.jsx` nie istnieje.

#### Scenario: Brak Node.js w projekcie

- **WHEN** sprawdzony zostanie katalog główny projektu
- **THEN** nie istnieją plik `package.json` ani katalog `node_modules/`.

#### Scenario: Montowanie w przeglądarce bez błędów JS

- **WHEN** przeglądarka z włączonym JavaScriptem otworzy `/panel` po zalogowaniu oraz `/admin` po zalogowaniu jako administrator
- **THEN** komponent React renderuje listę gier i kontrolki formularza, a w konsoli przeglądarki nie występują nieobsłużone błędy wykonania.

### Requirement: Formularz dodawania i edycji gry w React z wysyłką fetch FormData

`GameForm` SHALL zawierać pola tytułu, sluga, zajawki, opisu, twórcy, wielu typów (wybór wartości ze słownika `type`), tagów, daty premiery, opcjonalnego adresu sklepu, flagi polecanej oraz pliku okładki (`input[type="file"]` z `name="coverImage"`). Wysyłka SHALL odbywać się przez `fetch` z `FormData` zawierającym `_csrf_token` do endpointu tworzenia lub edycji, z zablokowaniem ponownej wysyłki na czas trwania żądania.

#### Scenario: Pomyślne dodanie gry przekierowuje przez Turbo

- **WHEN** użytkownik wypełni wymagane pola i wyśle formularz, a serwer odpowie `201` z JSON zawierającym `redirect`
- **THEN** komponent wywołuje `Turbo.visit` z adresem z pola `redirect`.

#### Scenario: Błędy walidacji wyświetlane przy polach

- **WHEN** serwer odpowie kodem `422` z JSON zawierającym `errors` dla pól `title` i `types`
- **THEN** formularz nie wywołuje nawigacji, wyświetla komunikaty błędów przy polach `title` i `types` i ustawia im `aria-invalid="true"`, a dotychczas wpisane wartości pól pozostają zachowane.

#### Scenario: Wysyłka pliku okładki w FormData

- **WHEN** użytkownik wybierze plik graficzny w polu `coverImage` i wyśle formularz
- **THEN** żądanie `fetch` wysyła plik pod kluczem `coverImage` w obiekcie `FormData` bez ręcznego ustawiania nagłówka `Content-Type`, a zapisana gra otrzymuje ścieżkę zapisanego pliku.

### Requirement: Usuwanie gry w React z potwierdzeniem

`GamesManager` SHALL wyświetlać przy każdej grze przycisk „Usuń” (oraz odnośnik lub przycisk „Edytuj”) dla gier, które użytkownik może usuwać. Kliknięcie „Usuń” SHALL wymagać potwierdzenia przez `window.confirm`; po potwierdzeniu komponent wysyła `fetch` z `FormData` z `_csrf_token` do `/panel/api/gry/{id}/usun`, po sukcesie odświeża widok przez `Turbo.visit` z adresem `redirect` lub ponownym pobraniem listy, a przy błędzie wyświetla komunikat bez usuwania pozycji.

#### Scenario: Anulowanie potwierdzenia nie wysyła żądania

- **WHEN** użytkownik kliknie „Usuń”, a dialog `window.confirm` zwróci `false`
- **THEN** żadne żądanie sieciowe usunięcia nie zostaje wysłane i gra pozostaje na liście.

#### Scenario: Potwierdzenie usuwa grę i odświeża widok

- **WHEN** użytkownik potwierdzi usunięcie własnej gry w dialogu `window.confirm` (`true`)
- **THEN** komponent wysyła żądanie z tokenem CSRF do endpointu usuwania tej gry, po sukcesie wykonuje przejście `Turbo.visit` lub ponowne pobranie listy, a gra znika z bazy danych.

#### Scenario: Błąd usuwania wyświetla komunikat

- **WHEN** serwer odpowie kodem `403` lub `422` na żądanie usunięcia
- **THEN** komponent wyświetla komunikat błędu, a gra pozostaje w bazie i na liście w komponencie.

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
