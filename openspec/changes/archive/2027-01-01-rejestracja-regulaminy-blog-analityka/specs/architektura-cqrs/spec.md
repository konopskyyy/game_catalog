## MODIFIED Requirements

### Requirement: Podział kodu na warstwy i kierunek zależności

Kod SHALL dzielić się na moduły `src/Auth`, `src/Blog`, `src/Catalog/{Game,Dictionary}`, `src/Legal`, `src/Newsletter`, `src/Settings` i `src/Shared` oraz warstwy `Domain`, `Application`, `Infrastructure` i `Presentation`. Domain MUST NOT zależeć od innych warstw ani HTTP, Application od Infrastructure, Presentation ani HTTP. `Game` może zależeć od `Auth` i `Dictionary`; pozostałe moduły biznesowe nie zależą od siebie, a `Shared` nie zależy od modułów biznesowych.

#### Scenario: Test statyczny zależności warstw i modułów

- **WHEN** uruchomiony zostanie test `tests/Architecture/LayerDependenciesTest.php` skanujący klauzule `use`
- **THEN** warstwy `Domain` i `Application` każdego modułu nie odwołują się do warstw zewnętrznych ani do `HttpFoundation` i `HttpKernel`, a moduły biznesowe nie odwołują się do zabronionych modułów.

#### Scenario: Kod źródłowy leży w modułach

- **WHEN** sprawdzona zostanie zawartość katalogu `src/`
- **THEN** jedynymi katalogami są `Auth`, `Blog`, `Catalog`, `Legal`, `Newsletter`, `Settings` i `Shared`, moduł `Catalog` zawiera tylko `Game` i `Dictionary`, a encje mają przestrzenie nazw odpowiednie dla swoich modułów.
