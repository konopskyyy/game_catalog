# uwierzytelnianie-i-uzytkownicy Specification

## Purpose

Zdolność definiuje minimalną encję użytkownika, mechanizm logowania i wylogowania z ochroną CSRF, role oraz reguły dostępu do panelu twórcy, panelu administratora i zasobów gier będących własnością konkretnego użytkownika.

## Requirements

### Requirement: Minimalny model użytkownika i relacja z grami

Encja `App\Auth\Domain\Entity\User` SHALL zawierać wyłącznie pola `id` (UUID v7), `email` (unikalny, maks. 180 znaków), `password` (hash hasła) oraz `roles` (json, lista ról), implementować `UserInterface` i `PasswordAuthenticatedUserInterface` oraz zwracać w `getRoles()` co najmniej `ROLE_USER`. `Game` SHALL mieć wymaganą relację `ManyToOne` `owner` do `User` (`owner_id` NOT NULL): jeden użytkownik może posiadać wiele gier, a jedna gra ma dokładnie jednego właściciela.

#### Scenario: Encja User ma tylko cztery pola danych

- **WHEN** odczytane zostaną właściwości klasy `App\Auth\Domain\Entity\User` przez refleksję
- **THEN** zestaw niestatycznych właściwości klasy jest równy zbiorowi `{id, email, password, roles}`.

#### Scenario: Rola domyślna i hashowanie hasła

- **WHEN** utworzony zostanie `User` z hasłem zahashowanym przez `UserPasswordHasherInterface` i rolą `ROLE_ADMIN`
- **THEN** `getRoles()` zawiera `ROLE_ADMIN` oraz `ROLE_USER`, a `UserPasswordHasherInterface::isPasswordValid()` potwierdza poprawne hasło i odrzuca błędne.

#### Scenario: Jeden użytkownik ma wiele gier

- **WHEN** użytkownik `dev@poziomjeden.pl` pobierze listę własnych gier przez zapytanie panelu na `query.bus`
- **THEN** otrzymuje dokładnie 4 gry z fixtures (`Celeste`, `Stardew Valley`, `Dead Cells`, `Cuphead`), których `owner` wskazuje tego użytkownika.

### Requirement: Logowanie i wylogowanie formularzowe z CSRF

System SHALL udostępniać trasę `/login` (GET z komponentem React `Login` i propsami `lastUsername`, `csrfToken` oraz `error`; formularz pól `email`, `password` i ukrytego `_csrf_token` z tokenem `authenticate` oraz POST uwierzytelniający przez firewall `main` z providerem encji po `email`) oraz trasę `/logout` (POST z tokenem CSRF `logout`) wylogowującą użytkownika z przekierowaniem do `/`. Błędne dane logowania SHALL wyświetlać komunikat błędu po powrocie na `/login`.

#### Scenario: Formularz logowania dostępny dla gościa

- **WHEN** anonimowy klient wysyła `GET /login`
- **THEN** otrzymuje kod `200`, komponent `react-component-value="Login"` oraz props z niepustym `csrfToken`.

#### Scenario: Poprawne logowanie przekierowuje do panelu

- **WHEN** klient wyśle `POST /login` z poprawnymi danymi fixtures (`dev@poziomjeden.pl` / `dev12345`) i ważnym tokenem CSRF
- **THEN** otrzymuje przekierowanie do `/panel`, a kolejne żądanie `GET /panel` zwraca kod `200` z komponentem `Panel` i grami tego użytkownika.

#### Scenario: Błędne hasło zwraca komunikat błędu

- **WHEN** klient wyśle `POST /login` z poprawnym e-mailem, błędnym hasłem i ważnym tokenem CSRF
- **THEN** po przekierowaniu na `/login` props `error` zawiera komunikat błędu uwierzytelniania, a żądanie `/panel` nadal przekierowuje do `/login`.

#### Scenario: Wylogowanie przez POST z tokenem CSRF

- **WHEN** zalogowany klient wyśle żądanie `POST /logout` z ważnym tokenem `_csrf_token`
- **THEN** zostaje wylogowany i przekierowany do `/`, a kolejne żądanie `/panel` przekierowuje do `/login`.

#### Scenario: Formularze logowania i wylogowania z podwójnym wysłaniem tokenu

- **WHEN** przeglądarka wysyła formularz logowania lub wylogowania
- **THEN** ukryte pole `_csrf_token` z atrybutem `data-controller="csrf-protection"` zawiera wygenerowany token, który przeglądarka wysyła także w cookie.

### Requirement: Kontrola dostępu do paneli według ról

System SHALL chronić ścieżki zaczynające się od `/panel` regułą `ROLE_USER`, a ścieżki zaczynające się od `/admin` regułą `ROLE_ADMIN` w `security.access_control`. Niezalogowanego klienta strony HTML z panelu system SHALL przekierowywać do `/login`, zalogowanego bez wymaganej roli odrzucać kodem `403`, a niezalogowane żądanie API pod `/panel/api` lub z nagłówkiem `Accept: application/json` obsługiwać kodem `401` z odpowiedzią JSON.

#### Scenario: Anonim przekierowany do logowania z HTML

- **WHEN** niezalogowany klient wysyła `GET /panel` lub `GET /admin`
- **THEN** otrzymuje kod `302` z nagłówkiem `Location` wskazującym `/login`.

#### Scenario: Anonim w API otrzymuje 401 JSON

- **WHEN** niezalogowany klient wysyła `GET /panel/api/gry` z nagłówkiem `Accept: application/json`
- **THEN** otrzymuje kod `401` i odpowiedź JSON z kluczem `message` bez przekierowania do `/login`.

#### Scenario: Zwykły użytkownik nie wchodzi do admina

- **WHEN** zalogowany użytkownik z samą rolą `ROLE_USER` (`dev@poziomjeden.pl`) wysyła `GET /admin` lub `POST /admin/slownik`
- **THEN** otrzymuje kod `403`.

#### Scenario: Administrator wchodzi do admina i panelu

- **WHEN** zalogowany użytkownik `admin@poziomjeden.pl` z rolą `ROLE_ADMIN` wysyła `GET /admin` oraz `GET /panel`
- **THEN** oba żądania zwracają kod `200`.

### Requirement: Uprawnienia do obcej gry i rola admina

System SHALL zezwalać użytkownikowi z `ROLE_USER` na edycję i usuwanie wyłącznie gier, których `owner` wskazuje jego konto, natomiast użytkownikowi z `ROLE_ADMIN` na edycję i usuwanie każdej gry. Reguła SHALL być egzekwowana przez votera bezpieczeństwa w kontrolerze oraz przez dane `actorId` i `isAdmin` przekazane w komendach edycji i usunięcia do handlerów.

#### Scenario: Właściciel edytuje i usuwa własną grę

- **WHEN** zalogowany `dev@poziomjeden.pl` wyśle poprawną komendę edycji lub usunięcia dla własnej gry `Celeste` z własnym `actorId` i `isAdmin = false`
- **THEN** operacja zakończy się powodzeniem i zmieni lub usunie wskazaną grę w bazie.

#### Scenario: Cudza gra odrzucana przez votera i handler

- **WHEN** zalogowany `dev@poziomjeden.pl` wyśle żądanie edycji lub usunięcia gry `Hollow Knight` (właścicielem jest admin)
- **THEN** kontroler odpowiada kodem `403` JSON, a bezpośrednie wysłanie komendy edycji lub usunięcia na `command.bus` z `actorId` tego użytkownika i `isAdmin = false` kończy się wyjątkiem odmowy dostępu bez zmiany bazy.

#### Scenario: Administrator edytuje cudzą grę

- **WHEN** zalogowany `admin@poziomjeden.pl` (`ROLE_ADMIN`) wyśle przez API edycję gry należącej do `dev@poziomjeden.pl`
- **THEN** serwer odpowie kodem `200` i zapisze zmianę danych gry w bazie.

#### Scenario: Nowa gra przypisana do zalogowanego twórcy

- **WHEN** użytkownik z `ROLE_USER` utworzy grę przez endpoint API
- **THEN** zapisana gra ma `owner` ustawionego na konto zalogowanego użytkownika, niezależnie od ewentualnego pola `ownerId` wysłanego w żądaniu.
