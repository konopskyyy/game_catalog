## MODIFIED Requirements

### Requirement: Podział kodu na warstwy i kierunek zależności

Kod SHALL być podzielony na moduły `src/Catalog/Game`, `src/Catalog/Dictionary`, `src/Auth`, `src/Newsletter` i `src/Shared` (szyny CQRS), a każdy moduł na potrzebne mu warstwy `Domain`, `Application`, `Infrastructure` i `Presentation`. Domain MUST NOT zależeć od innych warstw ani HTTP, Application od Infrastructure, Presentation ani HTTP, Auth od Catalog, Dictionary od Game, Newsletter od Auth i Catalog, a Shared od Auth, Catalog i Newsletter.

#### Scenario: Test statyczny zależności warstw i modułów

- **WHEN** uruchomiony zostanie test `tests/Architecture/LayerDependenciesTest.php` skanujący klauzule `use`
- **THEN** warstwy `Domain` i `Application` każdego modułu nie odwołują się do warstw zewnętrznych ani do `HttpFoundation` i `HttpKernel`, `Auth` nie odwołuje się do `App\Catalog`, `Newsletter` do `App\Auth` i `App\Catalog`, a `Shared` do `App\Auth`, `App\Catalog` i `App\Newsletter`.

#### Scenario: Kod źródłowy leży w modułach

- **WHEN** sprawdzona zostanie zawartość katalogu `src/`
- **THEN** jedynymi katalogami są `Auth`, `Catalog`, `Newsletter` i `Shared`, moduł `Catalog` zawiera tylko `Game` i `Dictionary`, a encje mają przestrzenie nazw `App\Catalog\Game\Domain\Entity`, `App\Catalog\Dictionary\Domain\Entity` i `App\Auth\Domain\Entity`.
