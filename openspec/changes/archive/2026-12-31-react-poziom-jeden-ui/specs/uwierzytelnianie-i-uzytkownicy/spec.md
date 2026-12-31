## MODIFIED Requirements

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
