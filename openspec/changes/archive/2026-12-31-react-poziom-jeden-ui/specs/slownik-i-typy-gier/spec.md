## MODIFIED Requirements

### Requirement: Zarządzanie wartościami typu w panelu administratora

Administrator (`ROLE_ADMIN`) SHALL widzieć w `/admin` komponent React `DictionaryManager` z listą wpisów słownika oraz formularzami dodawania i usuwania wartości dla klucza `type` (`POST /admin/slownik`, `POST /admin/slownik/{id}/usun`) chronionymi tokenem CSRF i wywołującymi komendy na `command.bus`. System nie może dopuścić do duplikatu pary `(key, value)` ani usunąć wartości `type` używanej przez co najmniej jedną grę.

#### Scenario: Dodanie nowej wartości typu

- **WHEN** administrator wyśle `POST /admin/slownik` z `value = survival` i ważnym `_csrf_token`
- **THEN** wpis zostanie zapisany w `dictionary_entries`, nowy typ będzie akceptowany przy tworzeniu gry i pojawi się w propsach `entries` komponentu `DictionaryManager`.

#### Scenario: Odrzucenie duplikatu wpisu słownika

- **WHEN** administrator wyśle wartość `action`, która już istnieje dla klucza `type`, przez `POST /admin/slownik`
- **THEN** w tabeli nadal występuje tylko jeden taki wpis, a administrator otrzymuje komunikat o duplikacie wartości w propsach `flashes`.

#### Scenario: Blokada usunięcia typu używanego przez gry

- **WHEN** administrator wyśle żądanie `POST /admin/slownik/{id}/usun` z ważnym tokenem dla wartości `roguelike` używanej przez gry
- **THEN** wpis pozostaje w słowniku, a po przekierowaniu propsy `flashes` zawierają komunikat informujący, że wartość jest używana w grach.

#### Scenario: Usunięcie wolnej wartości słownika

- **WHEN** administrator wyśle `POST /admin/slownik/{id}/usun` z ważnym tokenem dla wpisu `survival`, którego nie używa żadna gra
- **THEN** wpis zostaje usunięty z tabeli `dictionary_entries` i nie pojawia się w propsach `entries`.

#### Scenario: Brak tokenu CSRF w zmianie słownika

- **WHEN** żądanie dodania lub usunięcia wpisu słownika ma nieprawidłowy `_csrf_token`
- **THEN** serwer odpowiada kodem `403` i nie zmienia zawartości tabeli `dictionary_entries`.
