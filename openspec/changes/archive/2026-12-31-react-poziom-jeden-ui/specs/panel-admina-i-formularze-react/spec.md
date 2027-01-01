## ADDED Requirements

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

## MODIFIED Requirements

### Requirement: Panel twórcy i panel administratora montujące komponenty React

System SHALL udostępniać stronę `/panel` (dla zalogowanego użytkownika z listą jego gier) oraz `/admin` (dla `ROLE_ADMIN` z listą wszystkich gier i słownikiem typów). Strony te oraz formularze `/panel/gry/nowa` i `/panel/gry/{id}/edycja` SHALL osadzać komponenty React `Panel`, `Admin`, `GamesManager`, `GameForm` i `DictionaryManager` przez `react_component()` w `templates/app.html.twig` z propsami danych początkowych, typów ze słownika i tokenu CSRF.

#### Scenario: Panel twórcy pokazuje wyłącznie jego gry w komponencie

- **WHEN** zalogowany `dev@poziomjeden.pl` otwiera `/panel`
- **THEN** strona zwraca `200` z `react-component-value="Panel"`, a props zawierają 4 gry tego użytkownika i nie zawierają tytułów gier innych właścicieli.

#### Scenario: Administrator widzi wszystkie gry w panelu admina

- **WHEN** zalogowany administrator otwiera `/admin`
- **THEN** strona zwraca `200` z `react-component-value="Admin"`, props `games` zawierają wszystkie 12 gier z fixtures, `isAdmin = true` oraz `entries` ze słownika typów.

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

## REMOVED Requirements

### Requirement: Formularz dodawania i edycji gry w React z wysyłką fetch FormData

**Reason**: Po sukcesie komponent nie używa już `Turbo.visit`.

**Migration**: Zastąpione przez wymaganie `Formularz gry w React z wysyłką fetch FormData`.
