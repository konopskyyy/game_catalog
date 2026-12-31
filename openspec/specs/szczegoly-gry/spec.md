# Strona szczegółów gry Specification

## Purpose

Zdolność opisuje pełną stronę pojedynczej gry dostępną pod `/gry/{slug}`: prezentację metadanych, okładki, opisu, tagów, linku do sklepu, powiązanych gier o wspólnym typie oraz reakcję na nieistniejący adres.

## Requirements

### Requirement: Dostęp do strony szczegółów pod adresem /gry/{slug}

System SHALL udostępniać stronę szczegółów dla tras `/gry/{slug}` (metoda GET, gdzie `slug` pasuje do wzorca `[a-z0-9-]+`) i renderować pełny dokument HTML z komponentem React `GameDetails` oraz propsami gry i powiązanych gier, z kodem `200 OK` dla istniejącej gry.

#### Scenario: Otwarcie strony istniejącej gry

- **WHEN** klient wysyła żądanie `GET /gry/hollow-knight`
- **THEN** serwer odpowiada kodem `200` i dokumentem z `data-symfony--ux-react--react-component-value="GameDetails"`
- **AND** w dokumencie nie występuje selektor `turbo-frame#games`.

#### Scenario: Slug z niedozwolonymi znakami nie pasuje do trasy

- **WHEN** klient wysyła żądanie `GET /gry/HollowKnight` lub `/gry/hollow_knight`
- **THEN** żadna trasa nie pasuje do ścieżki i serwer odpowiada kodem `404` z komponentem `Error404`.

### Requirement: Komplet informacji o grze na stronie szczegółów

Propsy komponentu `GameDetails` SHALL zawierać okładkę, tytuł, zajawkę, twórcę, datę premiery sformatowaną `d.m.Y`, typy z polskimi etykietami i adresami `/gry?type={wartość}`, tagi, opis podzielony na akapity oraz flagę `featured`; komponent SHALL renderować te dane i odznakę „★ Polecane przez redakcję” dla gier polecanych.

#### Scenario: Wyświetlenie danych Hollow Knight

- **WHEN** klient otwiera `/gry/hollow-knight`
- **THEN** props `game` zawiera tytuł „Hollow Knight”, twórcę „Team Cherry”, `releaseDateDisplay` „24.02.2017” oraz `typeLinks` do `/gry?type=metroidvania` i `/gry?type=action`.

#### Scenario: Tagi i akapity opisu

- **WHEN** klient otwiera stronę gry z przypisanymi tagami i wieloakapitowym opisem
- **THEN** props `game.tags` i `game.descriptionParagraphs` zawierają odpowiednio wszystkie tagi i akapity, a komponent renderuje je jako `.tag` i osobne `<p>`.

### Requirement: Ścieżka nawigacji i powrót do katalogu

Props `breadcrumbs` SHALL zawierać odnośnik „Katalog gier” (`/gry`) oraz odnośniki wszystkich typów gry (`/gry?type={wartość}` z polskimi etykietami), a komponent SHALL renderować okruszki `.breadcrumbs` z tytułem gry na końcu oraz przycisk „← Wróć do katalogu” prowadzący do `/gry`.

#### Scenario: Nawigacja z typu w okruszkach

- **WHEN** klient otwiera `/gry/celeste`
- **THEN** props `breadcrumbs` zawierają kolejno „Katalog gier”, „Platformówka” (link do `/gry?type=platformer`) oraz „Celeste”.

### Requirement: Warunkowy zewnętrzny link do sklepu

Jeżeli gra ma wypełniony `storeUrl`, komponent `GameDetails.js` SHALL renderować przycisk „Otwórz stronę gry ↗” otwierający ten adres w nowej karcie z atrybutami `target="_blank"` i `rel="noopener noreferrer nofollow"`; gdy `storeUrl` jest `null` lub pusty, przycisk ten nie może być renderowany.

#### Scenario: Gra z adresem sklepu

- **WHEN** klient otwiera `/gry/celeste` (gra ma adres Steam w `storeUrl`)
- **THEN** props `game.storeUrl` zawiera ten adres, a komponent renderuje odnośnik do zewnętrznego sklepu z wymaganymi atrybutami bezpieczeństwa.

#### Scenario: Gra bez adresu sklepu

- **WHEN** w bazie istnieje gra z `storeUrl = null`
- **THEN** props `game.storeUrl` jest `null`, komponent nie renderuje przycisku „Otwórz stronę gry ↗” i strona zwraca kod `200`.

### Requirement: Sekcja gier podobnych z tego samego typu

System SHALL przekazać do propsów `related` maksymalnie 3 inne gry mające co najmniej jeden wspólny typ z bieżącą grą (wykluczając bieżącą grę, bez duplikatów, sortowane `featured DESC, releaseDate DESC`) oraz `relatedHeading` „Więcej z typu {etykieta pierwszego typu gry}”; komponent SHALL renderować `.related-section` tylko gdy `related` nie jest puste.

#### Scenario: Gry podobne dla Hollow Knight

- **WHEN** klient otwiera `/gry/hollow-knight` przy domyślnych danych fixtures
- **THEN** props `relatedHeading` ma treść „Więcej z typu Metroidvania”, a `related` zawiera dokładnie 3 pozycje w kolejności: „Hades”, „Dead Cells”, „Cuphead”.

#### Scenario: Brak podobnych gier dla typu z jedną pozycją

- **WHEN** klient otwiera `/gry/celeste` (typ `platformer` ma tylko jedną grę w bazie)
- **THEN** props `related` jest puste, strona odpowiada kodem `200` i komponent nie renderuje `.related-section`.

### Requirement: Odpowiedź 404 dla nieistniejącego sluga

Gdy ścieżka pasuje do trasy `/gry/{slug}`, ale w bazie nie istnieje gra o podanym slugu, system SHALL odrzucić żądanie wyjątkiem `NotFoundHttpException` i zwrócić stronę błędu HTTP z kodem `404` renderującą komponent React `Error404` (bez wycieku śladu stosu w środowisku produkcyjnym).

#### Scenario: Żądanie nieistniejącej gry

- **WHEN** klient wysyła żądanie `GET /gry/nie-ma-takiej-gry-xyz`
- **THEN** serwer odpowiada kodem `404`, dokument osadza komponent `Error404` i nie zawiera danych innej gry.
