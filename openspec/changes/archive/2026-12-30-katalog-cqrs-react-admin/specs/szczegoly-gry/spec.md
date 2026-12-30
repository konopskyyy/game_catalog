## MODIFIED Requirements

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

#### Scenario: Nawigacja z gatunku w okruszkach

- **WHEN** klient otwiera `/gry/celeste`
- **THEN** w `.breadcrumbs` widnieje kolejno „Katalog gier”, „Platformówka” (link do `/gry?type=platformer`) oraz „Celeste”.

### Requirement: Sekcja gier podobnych z tego samego gatunku

System SHALL pokazywać sekcję `.related-section` z nagłówkiem „Więcej z typu {etykieta pierwszego typu gry}” z maksymalnie 3 innymi grami mającymi co najmniej jeden wspólny typ z bieżącą grą (wykluczając bieżącą grę, bez duplikatów, sortowane `featured DESC, releaseDate DESC`); gdy brak jest jakiejkolwiek podobnej gry, cała sekcja jest pomijana.

#### Scenario: Gry podobne dla Hollow Knight

- **WHEN** klient otwiera `/gry/hollow-knight` przy domyślnych danych fixtures
- **THEN** sekcja `.related-section` pokazuje „Więcej z typu Metroidvania” i zawiera dokładnie 3 podpowiedzi w kolejności: „Hades”, „Dead Cells” oraz „Cuphead” (bez duplikatów).

#### Scenario: Brak podobnych gier dla gatunku z jedną pozycją

- **WHEN** klient otwiera `/gry/celeste` (typ `platformer` ma tylko jedną grę w bazie)
- **THEN** strona odpowiada kodem `200` i nie zawiera elementu `.related-section`.
