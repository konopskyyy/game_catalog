## ADDED Requirements

### Requirement: Nagłówek, nawigacja i stopka w komponencie Layout

Komponent `Layout.js` SHALL renderować chmurki, skip-link do `#primary`, nagłówek z logo „Poziom Jeden” linkującym do `/` (zawierającym mieczyk SVG), nawigację „Katalog gier” (`/gry`) i „Premiery” (`/gry?sort=newest`), odnośniki uwierzytelniania zależne od roli oraz stopkę z marką i informacją o stosie technologicznym; propsy nagłówka SHALL być przekazywane przez `UiProps`.

#### Scenario: Nawigacja do najnowszych premier z nagłówka

- **WHEN** użytkownik na dowolnej stronie serwisu przechodzi pod odnośnik „Premiery”
- **THEN** otwiera adres `/gry?sort=newest` z wybranym sortowaniem „Najnowsze premiery”.

#### Scenario: Powrót do pełnego katalogu przez logo

- **WHEN** użytkownik kliknie logo „Poziom Jeden” w nagłówku
- **THEN** trafia pod adres `/` (adres strony głównej marki), a odnośnik „Katalog gier” w nagłówku prowadzi bezpośrednio do `/gry`.

#### Scenario: Odnośniki uwierzytelniania i paneli zależne od roli

- **WHEN** stronę otworzy kolejno gość, zalogowany użytkownik z `ROLE_USER` oraz użytkownik z `ROLE_ADMIN`
- **THEN** propsy `Layout` dla gościa zawierają `loginUrl` `/login`, dla użytkownika `panelUrl` `/panel` i `logoutUrl` `/logout`, a dla administratora dodatkowo `adminUrl` `/admin` oraz `isAdmin = true`.

#### Scenario: Logo zawiera mieczyk SVG

- **WHEN** odczytane zostanie źródło `assets/react/controllers/Layout.js`
- **THEN** w ramce logo znajduje się element `svg` z ikoną mieczyka oraz tekst „Poziom Jeden”.

### Requirement: Linki z karty prowadzą do pełnej strony szczegółów

Wszystkie odnośniki na karcie prowadzące do `/gry/{slug}` (okładka, tytuł oraz przycisk „Zobacz szczegóły”) SHALL korzystać z `game.detailUrl` z propsów i być zwykłymi odnośnikami `<a href>` bez atrybutów Turbo.

#### Scenario: Kliknięcie tytułu gry w karcie

- **WHEN** użytkownik kliknie tytuł gry na karcie
- **THEN** przeglądarka ładuje pełny dokument `/gry/{slug}` z komponentem `GameDetails`.

## MODIFIED Requirements

### Requirement: Dostępność strony katalogu pod adresem /gry

System SHALL udostępniać stronę katalogu pod ścieżką `/gry` dla żądań HTTP GET i odpowiadać kodem `200 OK` dokumentem HTML z atrybutem `lang="pl"`, osadzającym komponent React `Catalog` z propsami zawierającymi karty pasujących gier.

#### Scenario: Wejście bezpośrednio na katalog

- **WHEN** klient wysyła żądanie `GET /gry`
- **THEN** serwer odpowiada kodem `200`, stroną HTML z `div#app` i atrybutem `data-symfony--ux-react--react-component-value="Catalog"`
- **AND** propsy komponentu zawierają 9 kart gier (pierwsza strona po 9) oraz `total` równe `12`.

#### Scenario: Wejście z filtrem w parametrach zapytania

- **WHEN** klient wysyła żądanie `GET /gry?q=Celeste`
- **THEN** propsy komponentu `Catalog` zawierają wyłącznie kartę gry „Celeste” i `total` równe `1`.

### Requirement: Przekierowanie strony głównej do katalogu

System SHALL przekierowywać żądanie `GET /` do ścieżki `/gry` za pomocą odpowiedzi przekierowania HTTP (kod `302` z nagłówkiem `Location` wskazującym `/gry`).

#### Scenario: Otwarcie adresu głównego serwisu

- **WHEN** klient wysyła żądanie `GET /`
- **THEN** serwer odpowiada kodem przekierowania `302`
- **AND** nagłówek `Location` ma wartość `/gry`.

### Requirement: Prezentacja karty pojedynczej gry

Komponent `Catalog.js` SHALL renderować każdą kartę `.game-card` z okładką (`coverUrl`, opis alternatywny, `width="400"` `height="560"`), typami jako odznakami `.type-pill` z polskimi etykietami (`typeLabels`), rokiem premiery, tytułem w `h2`, nazwą twórcy i zajawką, a dla gier polecanych odznaką `.badge-featured` „★ Polecane”.

#### Scenario: Karta gry polecanej

- **WHEN** propsy katalogu zawierają grę z `featured = true` (np. Hollow Knight)
- **THEN** komponent renderuje element `.badge-featured` z tekstem „★ Polecane” oraz okładkę, odznaki typów, rok premiery, tytuł, twórcę i zajawkę.

#### Scenario: Karta gry niepolecanej

- **WHEN** propsy katalogu zawierają grę z `featured = false` (np. Undertale)
- **THEN** komponent nie renderuje elementu `.badge-featured`, a pozostałe pola karty są wyświetlane.

#### Scenario: Karta gry z wieloma typami pokazuje wszystkie typy

- **WHEN** propsy katalogu zawierają Hollow Knight z `typeLabels` równym `["Metroidvania", "Akcja"]`
- **THEN** karta renderuje obie odznaki `.type-pill` z tekstami „Metroidvania” i „Akcja”.

### Requirement: Pasek podsumowania liczby wyników po polsku

Komponent `Catalog.js` SHALL wyświetlać w `.results-count` liczbę wszystkich pasujących gier z poprawną odmianą słowa „gra” (`grę` dla 1, `gry` dla 2–4 poza 12–14, `gier` w pozostałych przypadkach) oraz komunikat „Brak gier spełniających kryteria”, gdy `total` wynosi zero.

#### Scenario: Pełny katalog bez filtrów

- **WHEN** klient pobiera `/gry` przy 12 grach w bazie
- **THEN** propsy zawierają `total = 12`, a komponent wyświetla formę „gier”.

#### Scenario: Dokładnie jedna pasująca gra

- **WHEN** klient pobiera `/gry?q=Celeste`
- **THEN** propsy zawierają `total = 1`, a komponent wyświetla formę „grę”.

#### Scenario: Brak pasujących wyników

- **WHEN** klient pobiera `/gry?q=nieistniejacytytulxyz`
- **THEN** propsy zawierają `total = 0`, a komponent wyświetla tekst „Brak gier spełniających kryteria”.

### Requirement: Komunikat i akcja dla pustego wyniku wyszukiwania

Gdy `total` wynosi `0`, komponent `Catalog.js` SHALL wyświetlić blok `.empty-state` z nagłówkiem „Nie znaleźliśmy takiej gry”, podpowiedzią i przyciskiem „Pokaż wszystkie gry” prowadzącym do `/gry` bez parametrów, zamiast pustej siatki kart.

#### Scenario: Wyświetlenie pustego stanu i powrót do pełnej listy

- **WHEN** klient pobiera `/gry?type=nieistniejacy-typ`
- **THEN** propsy zawierają pustą listę `games`, a komponent renderuje `.empty-state` bez kart `.game-card`
- **AND** odnośnik „Pokaż wszystkie gry” prowadzi do `/gry`.

#### Scenario: Brak stronicowania przy pustym wyniku

- **WHEN** wyszukiwanie nie zwraca żadnej gry
- **THEN** komponent nie renderuje elementu `nav.pagination`.

## REMOVED Requirements

### Requirement: Stały nagłówek, nawigacja i stopka serwisu

**Reason**: Nagłówek i stopkę renderuje komponent React, a nie szablon Twig.

**Migration**: Zastąpione przez wymaganie `Nagłówek, nawigacja i stopka w komponencie Layout`.

### Requirement: Linki z karty prowadzą do pełnej strony szczegółów poza ramką

**Reason**: Ramka Turbo została usunięta.

**Migration**: Zastąpione przez wymaganie `Linki z karty prowadzą do pełnej strony szczegółów`.
