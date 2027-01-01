# architektura-cqrs Specification

## Purpose

Zdolność określa podział kodu na moduły Catalog, Auth i Shared, ich warstwy Domain, Application, Infrastructure i Presentation oraz sposób realizacji operacji zapisu i odczytu przez szyny CQRS Symfony Messenger, współdzielone przez kontrolery HTTP, panele i komendy CLI.

## Requirements

### Requirement: Podział kodu na warstwy i kierunek zależności

Kod SHALL dzielić się na moduły `src/Auth`, `src/Blog`, `src/Catalog/{Game,Dictionary}`, `src/Legal`, `src/Newsletter`, `src/Settings` i `src/Shared` oraz warstwy `Domain`, `Application`, `Infrastructure` i `Presentation`. Domain MUST NOT zależeć od innych warstw ani HTTP, Application od Infrastructure, Presentation ani HTTP. `Game` może zależeć od `Auth` i `Dictionary`; pozostałe moduły biznesowe nie zależą od siebie, a `Shared` nie zależy od modułów biznesowych.

#### Scenario: Test statyczny zależności warstw i modułów

- **WHEN** uruchomiony zostanie test `tests/Architecture/LayerDependenciesTest.php` skanujący klauzule `use`
- **THEN** warstwy `Domain` i `Application` każdego modułu nie odwołują się do warstw zewnętrznych ani do `HttpFoundation` i `HttpKernel`, a moduły biznesowe nie odwołują się do zabronionych modułów.

#### Scenario: Kod źródłowy leży w modułach

- **WHEN** sprawdzona zostanie zawartość katalogu `src/`
- **THEN** jedynymi katalogami są `Auth`, `Blog`, `Catalog`, `Legal`, `Newsletter`, `Settings` i `Shared`, moduł `Catalog` zawiera tylko `Game` i `Dictionary`, a encje mają przestrzenie nazw odpowiednie dla swoich modułów.

### Requirement: Szyna command.bus z walidacją i transakcją

System SHALL udostępniać w Symfony Messenger szynę `command.bus` z middleware `validation` i `doctrine_transaction` oraz `unwrap_exceptions: true`, do której przypisane są handlery komend przez `#[AsMessageHandler(bus: 'command.bus')]`. Operacje zmieniające stan (tworzenie, edycja, usuwanie gier i wpisów słownika) SHALL być realizowane wyłącznie przez wysłanie obiektu komendy na `command.bus`.

#### Scenario: Szyny zarejestrowane w kontenerze

- **WHEN** wykonane zostanie `bin/console debug:messenger`
- **THEN** na liście widnieją szyny `command.bus` i `query.bus`, a handlery komend (`CreateGameCommand`, `UpdateGameCommand`, `DeleteGameCommand`) są przypisane do `command.bus`.

#### Scenario: Niepoprawna komenda odrzucana przed zapisem do bazy

- **WHEN** na `command.bus` wysłana zostanie `CreateGameCommand` z pustym tytułem lub typem spoza słownika
- **THEN** middleware walidacji rzuca `ValidationFailedException`, a w tabeli `games` liczba rekordów się nie zmienia.

#### Scenario: Błąd handlera propagowany bez opakowania

- **WHEN** handler komendy rzuci `DomainException` lub `ValidationFailedException`
- **THEN** wywołujący szynę otrzymuje ten wyjątek bezpośrednio (bez `HandlerFailedException`) dzięki `unwrap_exceptions: true`.

### Requirement: Szyna query.bus dla odczytów

System SHALL udostępniać szynę `query.bus` z `unwrap_exceptions: true` dla zapytań odczytujących dane (katalog z filtrami i paginacją, szczegóły gry z podobnymi grami, lista gier właściciela lub administratora, lista wpisów słownika). Kontrolery HTTP frontu i paneli oraz komendy CLI SHALL pobierać dane wyłącznie przez `QueryBusInterface` (szyna `query.bus`), bez bezpośredniego wywoływania repozytoriów w kontrolerach.

#### Scenario: Kontroler katalogu korzysta z szyny zapytań

- **WHEN** klient pobiera `/gry` lub `/gry/{slug}`
- **THEN** kontroler wysyła obiekt zapytania (`SearchCatalogQuery` lub `GetGameDetailsQuery`) przez `QueryBusInterface` do handlera na `query.bus` i renderuje zwrócony wynik.

#### Scenario: Handlery zapytań przypisane do query.bus

- **WHEN** wykonane zostanie `bin/console debug:messenger`
- **THEN** `SearchCatalogQuery`, `GetGameDetailsQuery` i `ListPanelGamesQuery` mają handlery zarejestrowane na szynie `query.bus`.

### Requirement: Komendy CLI współdzielące handlery CQRS

System SHALL udostępniać w `src/Catalog/Game/Presentation/Command` i `src/Catalog/Dictionary/Presentation/Command` komendy konsoli Symfony `app:games:list`, `app:games:create`, `app:games:update`, `app:games:delete` oraz `app:dictionary:list`, które realizują operacje wyłącznie przez wysyłanie komend na `command.bus` i zapytań na `query.bus`, wypisują wynik po polsku i zwracają kod wyjścia `0` przy sukcesie oraz `1` przy błędzie walidacji lub braku zasobu.

#### Scenario: Utworzenie i aktualizacja gry z wiersza poleceń

- **WHEN** w kontenerze wykonana zostanie komenda `app:games:create` z poprawnymi opcjami (tytuł, slug, typy, właściciel, data premiery i pozostałe pola)
- **THEN** zwraca kod `0`, gra trafia do bazy z właścicielem i typami, a kolejne `app:games:update` dla jej identyfikatora zmienia przekazane pola.

#### Scenario: Błędne dane w komendzie CLI

- **WHEN** komenda `app:games:create` otrzyma duplikat sluga lub nieistniejący typ ze słownika
- **THEN** wypisuje komunikat błędu walidacji po polsku i kończy się kodem `1` bez dodania nowego rekordu do bazy.

#### Scenario: Lista gier i słownika z CLI

- **WHEN** wykonane zostaną `app:games:list` oraz `app:dictionary:list` z opcją klucza `type`
- **THEN** obie komendy kończą się kodem `0` i wypisują tabele zawierające m.in. tytuły gier lub wartości `action` i `roguelike`.

### Requirement: Walidatory obok handlerów

Szyna `command.bus` SHALL uruchamiać walidatory komunikatu po middleware `validation`, a przed handlerem. Odrzucony komunikat MUST kończyć się `ValidationFailedException`, a handler nie jest wywoływany.

#### Scenario: Powtórzona wartość słownika

- **WHEN** komenda doda istniejącą wartość słownika
- **THEN** walidator odrzuca komendę i nic nie jest zapisywane.
