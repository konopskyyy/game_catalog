# Strona szczegółów gry Specification

## Purpose

Zdolność opisuje pełną stronę pojedynczej gry dostępną pod `/gry/{slug}`: prezentację metadanych, okładki, opisu, tagów, linku do sklepu, powiązanych gier o wspólnym typie oraz reakcję na nieistniejący adres.

## Requirements

### Requirement: Dostęp do strony szczegółów pod adresem /gry/{slug}

System SHALL udostępniać stronę szczegółów dla tras `/gry/{slug}` (metoda GET, gdzie `slug` pasuje do wzorca `[a-z0-9-]+`) i renderować pełny dokument HTML bez elementu `<turbo-frame id="games">` z kodem `200 OK` dla istniejącej gry.

#### Scenario: Otwarcie strony istniejącej gry

- **WHEN** klient wysyła żądanie `GET /gry/hollow-knight`
- **THEN** serwer odpowiada kodem `200` i pełną stroną HTML
- **AND** w dokumencie nie występuje selektor `turbo-frame#games`

#### Scenario: Slug z niedozwolonymi znakami nie pasuje do trasy

- **WHEN** klient wysyła żądanie `GET /gry/HollowKnight` lub `/gry/hollow_knight`
- **THEN** żadna trasa nie pasuje do ścieżki i serwer odpowiada kodem `404`

### Requirement: Komplet informacji o grze na stronie szczegółów

Strona szczegółów SHALL prezentować okładkę, tytuł w `h1`, zajawkę, twórcę, datę premiery w formacie `d.m.Y`, listę typów gry jako odnośniki do `/gry?type={wartość}` z polskimi etykietami słownika, tagi oraz opis podzielony na akapity; dla gier polecanych wyświetla odznakę „★ Polecane przez redakcję”.

#### Scenario: Wyświetlenie danych Hollow Knight

- **WHEN** klient otwiera `/gry/hollow-knight`
- **THEN** nagłówek `h1` ma treść „Hollow Knight”, a sekcja metadanych zawiera „Team Cherry” i „24.02.2017”
- **AND** linki typów w `.detail-meta` prowadzą do `/gry?type=metroidvania` i `/gry?type=action`.

#### Scenario: Tagi i akapity opisu

- **WHEN** klient otwiera stronę gry z przypisanymi tagami i wieloakapitowym opisem
- **THEN** każdy tag z listy `tags` jest wyświetlony jako `.tag`, a akapity opisu rozdzielone `\n\n` są renderowane w osobnych akapitach `<p>`.

### Requirement: Ścieżka nawigacji i powrót do katalogu

Strona szczegółów SHALL zawierać okruszki (`.breadcrumbs`) z odnośnikiem „Katalog gier” (`/gry`), odnośnikami wszystkich typów gry (`/gry?type={wartość}` z polskimi etykietami) oraz tytułem gry, a także przycisk „← Wróć do katalogu” prowadzący do `/gry`.

#### Scenario: Nawigacja z typu w okruszkach

- **WHEN** klient otwiera `/gry/celeste`
- **THEN** w `.breadcrumbs` widnieje kolejno „Katalog gier”, „Platformówka” (link do `/gry?type=platformer`) oraz „Celeste”.

### Requirement: Warunkowy zewnętrzny link do sklepu

Jeżeli gra ma wypełniony `storeUrl`, strona SHALL wyświetlać przycisk „Otwórz stronę gry ↗” otwierający ten adres w nowej karcie z atrybutami bezpieczeństwa; gdy `storeUrl` jest `null` lub pusty, przycisk ten nie może być renderowany.

#### Scenario: Gra z adresem sklepu

- **WHEN** klient otwiera `/gry/celeste` (gra ma adres Steam w `storeUrl`)
- **THEN** strona zawiera odnośnik do zewnętrznego sklepu z `target="_blank"` oraz `rel="noopener noreferrer nofollow"`

#### Scenario: Gra bez adresu sklepu

- **WHEN** w bazie istnieje gra z `storeUrl = null`
- **THEN** jej strona szczegółów nie zawiera przycisku „Otwórz stronę gry ↗” i nadal zwraca kod `200`

### Requirement: Sekcja gier podobnych z tego samego typu

System SHALL pokazywać sekcję `.related-section` z nagłówkiem „Więcej z typu {etykieta pierwszego typu gry}” z maksymalnie 3 innymi grami mającymi co najmniej jeden wspólny typ z bieżącą grą (wykluczając bieżącą grę, bez duplikatów, sortowane `featured DESC, releaseDate DESC`); gdy brak jest jakiejkolwiek podobnej gry, cała sekcja jest pomijana.

#### Scenario: Gry podobne dla Hollow Knight

- **WHEN** klient otwiera `/gry/hollow-knight` przy domyślnych danych fixtures
- **THEN** sekcja `.related-section` pokazuje „Więcej z typu Metroidvania” i zawiera dokładnie 3 podpowiedzi w kolejności: „Hades”, „Dead Cells” oraz „Cuphead” (bez duplikatów).

#### Scenario: Brak podobnych gier dla typu z jedną pozycją

- **WHEN** klient otwiera `/gry/celeste` (typ `platformer` ma tylko jedną grę w bazie)
- **THEN** strona odpowiada kodem `200` i nie zawiera elementu `.related-section`.

### Requirement: Odpowiedź 404 dla nieistniejącego sluga

Gdy ścieżka pasuje do trasy `/gry/{slug}`, ale w bazie nie istnieje gra o podanym slugu, system SHALL odrzucić żądanie wyjątkiem `NotFoundHttpException` i zwrócić stronę błędu HTTP z kodem `404` (bez wycieku śladu stosu w środowisku produkcyjnym).

#### Scenario: Żądanie nieistniejącej gry

- **WHEN** klient wysyła żądanie `GET /gry/nie-ma-takiej-gry-xyz`
- **THEN** serwer odpowiada kodem `404` i strona nie zawiera danych innej gry
