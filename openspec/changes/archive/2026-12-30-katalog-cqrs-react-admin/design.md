# Projekt techniczny: Katalog CQRS i panel React

## Context

Punktem wyjścia jest prosty kontroler `GameController` korzystający bezpośrednio z `GameRepository`, encja `Game` z polem `genre` oraz szablony Twig z Turbo i Stimulus. Motywację opisuje `proposal.md` (sekcja Why). Środowiskiem docelowym jest Docker Compose z PHP 8.4, Symfony 8.2 i PostgreSQL 16, bez Node.js.

## Goals / Non-Goals

**Goals:**
- Oddzielenie reguł i modelu (`Domain`) od przepływu operacji (`Application`), technologii (`Infrastructure`) i interfejsu (`Presentation`).
- Jedno miejsce realizacji operacji zapisu i odczytu: `command.bus` i `query.bus`, współdzielone przez front, panele i CLI.
- Model wielowartościowych typów gry ze słownikiem i właścicielem gry z prostymi, deterministycznymi regułami dostępu.

**Non-Goals:**
- Brak rejestracji użytkowników z poziomu WWW, przypominania hasła, płatności czy wersji językowych słownika.
- Brak asynchronicznego przetwarzania komend domenowych (wszystkie komendy i zapytania działają synchronicznie na `sync://`).
- Brak generatora API typu API Platform; endpointy JSON są cienkimi kontrolerami pod szyny.

## Decisions

### 1. Podział na warstwy i przestrzenie nazw

- `src/Domain/Entity` (`Game`, `User`, `DictionaryEntry`) — encje z atrybutami `ORM` i ograniczeniami `Assert`; `Domain/Repository` trzyma wyłącznie interfejsy repozytoriów; `Domain/Exception` wyjątki domenowe.
- `src/Application` — `Command/`, `CommandHandler/`, `Query/`, `QueryHandler/`, `Dto/`, `Port/` (`CommandBusInterface`, `QueryBusInterface`, `CoverStorageInterface`), `Validation/` (reguła przynależności typów do słownika), `Catalog/` (mapa etykiet typów).
- `src/Infrastructure` — `Persistence/Doctrine/` (repozytoria ORM implementujące interfejsy z `Domain`), `Messenger/` (`CommandBus`, `QueryBus` opakowujące szyny Messenger z nazwami `command.bus` i `query.bus`), `Storage/` (`LocalCoverStorage`), `Security/Voter/` (`GameVoter`), `DataFixtures/` (`UserFixtures`, `DictionaryFixtures`, `AppFixtures`).
- `src/Presentation` — `Controller/` (`GameController`, `SecurityController`, `PanelGameController`, `AdminController`, kolejne kontrolery w zmianie strony grupy), `Command/` (komendy `#[AsCommand]`), szablony pozostają w `templates/`.
- Alternatywa: układy pionowe per moduł (np. `Domain/Game`, `Application/Game`) odrzucono na rzecz prostszego podziału według rodzaju elementu w obrębie warstwy, bo łatwiej w nim wymusić reguły zależności testem skanującego przestrzenie nazw.

### 2. Szyny Messenger i spójność transakcji

- `config/packages/messenger.yaml` (klucz główny `messenger:` zgodnie z Symfony 8.2) definiuje `buses`: `command.bus` (middleware `validation`, `doctrine_transaction`, `unwrap_exceptions: true`; bez `allow_no_senders: false`, bo synchroniczne komendy nie mają transportu) oraz `query.bus` (bez `doctrine_transaction`, `unwrap_exceptions: true`).
- Handlery komend mają `#[AsMessageHandler(bus: 'command.bus')]`, a handlery zapytań `#[AsMessageHandler(bus: 'query.bus')]`, więc przypisanie handlera do szyny jest jednoznaczne.
- Własne porty `CommandBusInterface` i `QueryBusInterface` opakowują `MessageBusInterface` wstrzyknięty atrybutem `#[Autowire(service: 'command.bus')]` lub `#[Autowire(service: 'query.bus')]`. Dzięki temu `Application` zna tylko własne interfejsy `dispatch(...): mixed` i `ask(...): mixed`.
- Alternatywa: jedna domyślna szyna `messenger.bus.default` odrzucona, bo wymaganie rozdziela ścieżkę zapisu (z transakcją) od ścieżki odczytu.

### 3. Walidacja i mapowanie błędów pól w JSON

- Obiekty komend (`CreateGameCommand`, `UpdateGameCommand`) mają atrybuty `Assert` na właściwościach publicznych. Middleware `validation` rzuca `ValidationFailedException` przed wejściem do handlera.
- Przynależność wartości `types` do słownika realizuje własny `Constraint` z walidatorem serwisowym korzystającym z interfejsu `DictionaryEntryRepositoryInterface` (używany też na encji `Game`).
- Unikalność sluga przy edycji jest sprawdzana przez interfejs repozytorium z wykluczeniem bieżącego `id`; naruszenie trafia do `ValidationFailedException` z `ConstraintViolation` na właściwości `slug` i komunikatem „Gra o tym adresie URL (slug) już istnieje.”. Na samej encji `Game` pozostaje `UniqueEntity` dla walidacji obiektu encji.
- Kontroler JSON łapie `ValidationFailedException` i buduje płaską mapę `{"errors": {"pole": ["komunikat"]}, "message": "..."}` z kodem `422`. `HandlerFailedException` nie wymaga rozpakowywania dzięki `unwrap_exceptions: true`.
- Alternatywa: zwracanie pełnej struktury Symfony `FormInterface` do JSON odrzucone, bo wymaga tworzenia typów formularzy Symfony tylko po to, by serializować błędy.

### 4. Słownik i typy gry

- `DictionaryEntry` ma `id`, `key` (50 znaków, np. `type`) i `value` (60 znaków, dla `type` format małych liter/cyfr/myślników, np. `roguelike`, `action`); unikalność pary `(key, value)` w bazie i walidatorze.
- `Game.types` to kolumna `json` (`list<string>`), przechowująca `value` wpisów słownika o `key = 'type'`. Setter deduplikuje i reindexuje tablicę (`array_values(array_unique(...))`).
- Filtrowanie `type` w DQL: `CAST_TEXT(g.types) LIKE :typeParam` (własna funkcja DQL, bo PostgreSQL nie obsługuje `LIKE` na `json`) z parametrem `'%"'.typ.'"%'` (wartości ze słownika nie zawierają cudzysłowów ani ukośników, więc dopasowanie z cudzysłowami jest dokładnym dopasowaniem elementu JSON). Filtr działa też na SQLite.
- Liczniki typów liczone są w PHP z list `types` wszystkich gier (jedna gra wnosi po 1 do licznika każdego swojego typu); etykiety polskie pochodzą z mapy w `Application` (np. `action` → „Akcja”, `platformer` → „Platformówka”), a dla wartości dodanych później przez admina stosowany jest czytelny fallback (pierwsza litera wielka).
- Usunięcie wartości słownika jest blokowane, gdy co najmniej jedna gra używa tej wartości (kontrolowane zapytaniem, komunikat flash zamiast błędu 500). Alternatywa: kaskadowe usuwanie typów z gier odrzucone jako niejawna utrata danych.

### 5. Użytkownicy, role i uprawnienia

- `User` implementuje `UserInterface` i `PasswordAuthenticatedUserInterface`: pola `id`, `email` (unikalne, 180 znaków), `password` (hash z `password_hashers: auto`), `roles` (`json`). `getRoles()` zawsze dołącza `ROLE_USER`.
- Provider `entity` na `User::email`; `form_login` pod `/login` (parametry `email`, `password`, `_csrf_token`, domyślny cel `/panel`); `logout` pod `/logout` (POST, cel `/`).
- `access_control`: `^/admin` wymaga `ROLE_ADMIN`; `^/panel` wymaga `ROLE_USER`.
- `GameVoter` dla atrybutów `view`, `edit`, `delete`: zezwala dla `ROLE_ADMIN` oraz dla właściciela (`game.owner.id === user.id`). Kontroler sprawdza `denyAccessUnlessGranted`, a handlery `Update`/`Delete` dodatkowo weryfikują `actorId` lub flagę `isAdmin` (ustawianą dla administratora i CLI).
- CSRF: dla endpointów gier używany jest token sesyjny o identyfikatorze `game_form` (poza `stateless_token_ids`), przekazywany w polu FormData `_csrf_token` i z meta tagu/propsów React; brak lub błędny token daje `403` z JSON. Dla formularza logowania i wylogowania stosowane są tokeny `authenticate` i `logout` zarządzane przez `SameOriginCsrfTokenManager` (nagłówek `Origin`/`Sec-Fetch-Site` w przeglądarce).

### 6. React bez Node.js i upload okładek

- `config/packages/react.yaml` ustawia `react.name_glob: ['*.js']`; usuwamy `assets/react/controllers/Hello.jsx`. Komponenty `GamesManager.js` i `GameForm.js` eksportują `export default` i używają `React.createElement` (bez JSX).
- `assets/app.js` wywołuje `registerReactControllerComponents()` z `@symfony/ux-react` przed dynamicznym `import('./stimulus_bootstrap.js')`, aby `window.resolveReactComponent` istniało przed startem Stimulus. Szablony montują komponenty przez `react_component('GamesManager', props)`.
- `GamesManager` pokazuje listę gier z propsów początkowych i odświeża ją przez `fetch` po zmianach lub przed wyświetleniem; osadza formularz nowej/edytowanej gry. `GameForm` wysyła `FormData` (z polami tekstowymi, `types[]`, `_csrf_token` i plikiem `coverImage`) metodą `POST` do endpointu tworzenia lub edycji.
- Po odpowiedzi `2xx` z polem `redirect` komponent woła `Turbo.visit(data.redirect)` (`import * as Turbo from '@hotwired/turbo'`). Przy `422` komponent wyświetla błędy przy odpowiednich polach (`aria-invalid`, blok komunikatów) bez przeładowania strony.
- Usuwanie odbywa się w `GamesManager` po potwierdzeniu `window.confirm` przez wysłanie `FormData` z `_csrf_token` do endpointu usuwania, po którym następuje `Turbo.visit` lub ponowne pobranie listy (szczegół: potwierdzenie modalne/czysty dialog przeglądarki — wybieramy `window.confirm`).
- Upload okładek: dozwolone MIME `image/png`, `image/jpeg`, `image/webp`, `image/svg+xml` i rozmiar do 2 MB; plik zapisywany jako `public/uploads/covers/{slug}-{losowy_sufiks}.{ext}`, a w bazie trafia ścieżka `uploads/covers/...`. Twig używa `asset(game.coverImage)` — AssetMapper rozwiązuje pliki `images/covers/*.svg`, a dla `uploads/...` zwraca bezpośredni URL serwowany przez Nginx. Przy usunięciu gry lub podmianie okładki stary plik z `uploads/covers/` jest usuwany przez storage.

### 7. Magazyn okładek i ścieżka coverImage

`Game.coverImage` przechowuje ścieżkę logiczną (`images/covers/{slug}.svg` dla AssetMappera lub `uploads/covers/{plik}` dla plików z uploadu). W Twig wywołanie `asset(game.coverImage)` zwraca właściwy adres w obu przypadkach, bez dodatkowego warunku w szablonie. Domyślna okładka dla nowych gier bez uploadu to `images/covers/default.svg`. Stos synchronizacji (upload w `public/uploads/covers/`) omija AssetMapper, ponieważ katalog `public/` jest serwowany przez Nginx bezpośrednio z dysku.

### 8. Instalator `install.sh` i dokumentacja

Ponieważ `install.sh` generuje projekt z heredoków, synchronizujemy go po zakończeniu implementacji skryptem pomocniczym: istniejące heredoki dostają aktualną treść plików z repozytorium, a nowe pliki tekstowe są dopisywane jako nowe heredoki. Sekcja końcowa instalatora wykonuje migracje i fixtures (użytkownicy, słownik, gry) w bazach `dev` i `test`, walidacje oraz pełny `bin/phpunit` bez sztywnego oczekiwania na liczbę testów. Instalator nie uruchamia się zewnętrznie do serwerów i nie tworzy `package.json`.

### 9. Położenie walidatora typów

Ograniczenie `DictionaryTypes` i jego walidator leżą w `Domain/Validation`, bo używa ich encja `Game`, a `Domain` nie może zależeć od `Application`.

## Risks / Trade-offs

- [Zapis pliku okładki przed zatwierdzeniem transakcji może zostawić osierocony plik przy błędzie bazy] → Zapis pliku po złożeniu encji, a w handlerze sprzątanie pliku przy wyjątku zapisu; okresowe pliki należą do `public/uploads/covers/`, który jest ignorowany przez git.
- [Zapytanie `LIKE` po kolumnie JSON nie korzysta z indeksu B-tree] → Przy 12–tysiącach gier koszt sekwencyjnego skanu jest pomijalny; prosty zapis DQL działa przenośnie bez rozszerzeń JSONB w Doctrine.
- [Niezgodność bazy deweloperskiej po usunięciu `genre`] → Migracja przebudowuje schemat na czystych bazach; README i Makefile opisują odtworzenie bazy z migracji i fixtures.
- [Zależność `User` od `Symfony\Component\Security\Core\User\UserInterface`] → Świadomie dopuszczona w `Domain` (interfejs kontraktu uwierzytelniania, nie szczegół HTTP ani infrastruktury); test warstw ją wyłącza z zakazów.
