# architektura-cqrs (delta)

## Purpose

Zdolność określa podział kodu na warstwy Domain, Application, Infrastructure i Presentation oraz sposób realizacji operacji zapisu i odczytu przez szyny CQRS Symfony Messenger, współdzielone przez kontrolery HTTP, panele i komendy CLI.

## ADDED Requirements

### Requirement: Podział kodu na warstwy i kierunek zależności

Kod SHALL być podzielony na warstwy `src/Domain` (encje, interfejsy repozytoriów, wyjątki), `src/Application` (komendy, zapytania, handlery, DTO, porty, walidatory), `src/Infrastructure` (Doctrine, Messenger, storage, voterzy, fixtures) i `src/Presentation` (kontrolery HTTP, komendy CLI, rozszerzenia Twig). Domain MUST NOT zależeć od innych warstw ani HTTP, a Application MUST NOT zależeć od Infrastructure, Presentation ani `HttpFoundation`.

#### Scenario: Test statyczny zależności warstw

- **WHEN** uruchomiony zostanie test `tests/Architecture/LayerDependenciesTest.php` skanujący klauzule `use` w `src/Domain` i `src/Application`
- **THEN** `Domain` nie zawiera odwołań do `App\Application`, `App\Infrastructure`, `App\Presentation`, `Symfony\Component\HttpFoundation` i `Symfony\Component\HttpKernel`, a `Application` nie zawiera odwołań do `App\Infrastructure`, `App\Presentation`, `Symfony\Component\HttpFoundation` i `Symfony\Component\HttpKernel`.

#### Scenario: Stare katalogi techniczne nie istnieją

- **WHEN** sprawdzona zostanie zawartość katalogu `src/`
- **THEN** nie istnieją katalogi `src/Entity`, `src/Repository`, `src/Controller` ani `src/DataFixtures`, a klasy encji mają przestrzeń nazw `App\Domain\Entity`.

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

System SHALL udostępniać w `src/Presentation/Command` komendy konsoli Symfony `app:games:list`, `app:games:create`, `app:games:update`, `app:games:delete` oraz `app:dictionary:list`, które realizują operacje wyłącznie przez wysyłanie komend na `command.bus` i zapytań na `query.bus`, wypisują wynik po polsku i zwracają kod wyjścia `0` przy sukcesie oraz `1` przy błędzie walidacji lub braku zasobu.

#### Scenario: Utworzenie i aktualizacja gry z wiersza poleceń

- **WHEN** w kontenerze wykonana zostanie komenda `app:games:create` z poprawnymi opcjami (tytuł, slug, typy, właściciel, data premiery i pozostałe pola)
- **THEN** zwraca kod `0`, gra trafia do bazy z właścicielem i typami, a kolejne `app:games:update` dla jej identyfikatora zmienia przekazane pola.

#### Scenario: Błędne dane w komendzie CLI

- **WHEN** komenda `app:games:create` otrzyma duplikat sluga lub nieistniejący typ ze słownika
- **THEN** wypisuje komunikat błędu walidacji po polsku i kończy się kodem `1` bez dodania nowego rekordu do bazy.

#### Scenario: Lista gier i słownika z CLI

- **WHEN** wykonane zostaną `app:games:list` oraz `app:dictionary:list` z opcją klucza `type`
- **THEN** obie komendy kończą się kodem `0` i wypisują tabele zawierające m.in. tytuły gier lub wartości `action` i `roguelike`.
