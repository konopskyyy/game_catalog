# slownik-i-typy-gier Specification

## Purpose

Zdolność opisuje słownik klucz–wartość `DictionaryEntry`, przechowywanie wielu typów gry z ograniczeniem do wartości słownika dla klucza type, zarządzanie wartościami słownika przez administratora oraz polskie etykiety typów.

## Requirements

### Requirement: Encja DictionaryEntry i unikalność pary klucz–wartość

System SHALL przechowywać słownik w tabeli `dictionary_entries` jako encje `App\Catalog\Dictionary\Domain\Entity\DictionaryEntry` z polami `id` (UUID v7), `key` (string, maks. 50 znaków, dla typów gier wartość `DictionaryEntry::KEY_TYPE` równa `type`) oraz `value` (string, maks. 60 znaków, format `^[a-z0-9]+(?:-[a-z0-9]+)*$`). Para `(key, value)` SHALL być unikalna w bazie danych i w walidatorze (`UniqueEntity`).

#### Scenario: Unikalność pary key i value

- **WHEN** w bazie istnieje wpis `('type', 'roguelike')` i walidowana jest druga encja o tych samych wartościach
- **THEN** walidacja zgłasza naruszenie `UniqueEntity` dla pola `value`, natomiast ten sam `value` przypisany do innego `key` przechodzi walidację unikalności.

#### Scenario: Walidacja formatu klucza i wartości

- **WHEN** wpis słownika ma pusty `key`, pusty `value` lub `value` z wielkimi literami (np. `Roguelike`)
- **THEN** walidator encji zwraca naruszenia dla odpowiednich pól (`key` lub `value`), odrzucając taki wpis.

### Requirement: Typy gry jako kolekcja wartości ze słownika

`Game.types` SHALL być przechowywane jako kolumna `json` z niepustą listą wartości `value` wpisów `DictionaryEntry` o `key = 'type'`. `setTypes()` SHALL usuwać duplikaty i reindexować listę od zera. Komendy tworzenia i edycji gry SHALL walidować każdy element `types` względem istniejących wartości słownika `type` oraz odrzucać pustą listę typów.

#### Scenario: Deduplikacja i reindexacja types w setterze

- **WHEN** dla gry wywołane zostanie `setTypes(['roguelike', 'action', 'roguelike'])`
- **THEN** `getTypes()` zwraca listę z indeksami od zera `["roguelike", "action"]` bez powtórzeń.

#### Scenario: Typ spoza słownika odrzucany walidacją komendy

- **WHEN** wysłana zostanie komenda gry z `types` zawierającym wartość `nieznany-typ`, która nie istnieje w `dictionary_entries` dla klucza `type`
- **THEN** walidacja na `command.bus` zgłasza błąd dla pola `types`, a gra nie zostaje zapisana w bazie.

#### Scenario: Pusta lista typów odrzucana

- **WHEN** komenda gry ma `types = []`
- **THEN** walidacja zgłasza naruszenie `Count` dla pola `types` z komunikatem wymagającym co najmniej jednego typu.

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

### Requirement: Polskie etykiety typów i mapowanie wartości na nazwy

Interfejs użytkownika (karty, filtry, szczegóły, okruszki, panel) SHALL prezentować dla wartości `types` nazwę `label` wpisu słownika. Wartość bez nazwy SHALL wyświetlać się z wielką pierwszą literą. Fixtures i migracja SHALL nadawać siedmiu typom startowym polskie nazwy.

#### Scenario: Etykiety znanych typów po polsku

- **WHEN** klient otworzy `/gry?type=platformer`
- **THEN** funkcja zwraca kolejno „Platformówka” i „Strategia”, a karta Celeste na stronie filtra pokazuje `.type-pill` z tekstem „Platformówka”.

#### Scenario: Etykieta dla wartości dodanej przez administratora

- **WHEN** słownik zawiera wartość `survival` bez nazwy
- **THEN** etykieta wyświetlana w interfejsie dla tej wartości ma treść „Survival”.

### Requirement: Nazwa typu w słowniku

Wpis słownika SHALL mieć opcjonalną nazwę `label`, którą administrator wpisuje w `/admin`. Karty, filtry, szczegóły gry, panel i lista słownika MUST pokazywać tę nazwę. Typ bez nazwy SHALL wyświetlać się jako wartość z wielką pierwszą literą.

#### Scenario: Typ z nazwą

- **WHEN** administrator doda typ `survival` z nazwą „Przetrwanie”
- **THEN** katalog pokazuje „Przetrwanie”.
