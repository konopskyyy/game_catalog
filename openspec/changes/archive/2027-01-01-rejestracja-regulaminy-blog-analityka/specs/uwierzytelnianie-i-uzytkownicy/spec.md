## MODIFIED Requirements

### Requirement: Minimalny model użytkownika i relacja z grami

Encja `App\Auth\Domain\Entity\User` SHALL zawierać pola `id` (UUID v7), `email` (unikalny, maks. 180 znaków), `password` (hash hasła), `roles` (json, lista ról), `activationToken` (unikalny, nullable, 64 znaki hex) i `activatedAt` (nullable, czas aktywacji), implementować `UserInterface` i `PasswordAuthenticatedUserInterface` oraz zwracać w `getRoles()` co najmniej `ROLE_USER`. `Game` SHALL mieć wymaganą relację `ManyToOne` `owner` do `User` (`owner_id` NOT NULL).

#### Scenario: Encja User ma pola danych i aktywacji

- **WHEN** odczytane zostaną właściwości klasy `App\Auth\Domain\Entity\User` przez refleksję
- **THEN** zestaw niestatycznych właściwości klasy jest równy zbiorowi `{id, email, password, roles, activationToken, activatedAt}`.

#### Scenario: Stan aktywacji nowego użytkownika

- **WHEN** utworzony zostanie nowy `User` i wywołane zostanie `beginActivation()`
- **THEN** użytkownik nie jest aktywny, token ma 64 znaki hex, a `activate()` ustawia `activatedAt` i usuwa token.

#### Scenario: Rola domyślna i hashowanie hasła

- **WHEN** utworzony zostanie `User` z hasłem zahashowanym przez `UserPasswordHasherInterface` i rolą `ROLE_ADMIN`
- **THEN** `getRoles()` zawiera `ROLE_ADMIN` oraz `ROLE_USER`, a `UserPasswordHasherInterface::isPasswordValid()` potwierdza poprawne hasło i odrzuca błędne.

#### Scenario: Jeden użytkownik ma wiele gier

- **WHEN** użytkownik `dev@poziomjeden.pl` pobierze listę własnych gier przez zapytanie panelu na `query.bus`
- **THEN** otrzymuje dokładnie 4 gry z fixtures (`Celeste`, `Stardew Valley`, `Dead Cells`, `Cuphead`), których `owner` wskazuje tego użytkownika.

## ADDED Requirements

### Requirement: Rejestracja konta e-mailem i hasłem

System SHALL udostępniać `GET /rejestracja` z komponentem `Register`, polami `email` i `password`, tokenem CSRF `register` oraz odnośnikiem do regulaminu. `POST /rejestracja` SHALL tworzyć nieaktywne konto, wysyłać odnośnik aktywacyjny i odpowiadać identycznie dla nowego oraz istniejącego aktywnego adresu. Endpoint MUST wymagać CSRF i ograniczać żądania do 5 na 15 minut.

#### Scenario: Gość otwiera formularz rejestracji

- **WHEN** klient wysyła `GET /rejestracja`
- **THEN** otrzymuje kod `200`, komponent `Register`, pola e-mail i hasło oraz odnośnik `/dokumenty/regulamin`.

#### Scenario: Nowe konto i wysłana wiadomość

- **WHEN** klient wyśle `POST /rejestracja` z nowym adresem, hasłem co najmniej 8 znaków i ważnym tokenem CSRF
- **THEN** powstaje nieaktywne konto, a wiadomość zawiera odnośnik `/rejestracja/aktywacja/{token}` zbudowany z `DEFAULT_URI`.

#### Scenario: Istniejące aktywne konto

- **WHEN** klient zarejestruje ponownie adres aktywnego konta
- **THEN** odpowiedź jest taka sama, konto i hasło się nie zmieniają, a nowa wiadomość nie jest wysyłana.

#### Scenario: Błędne dane i limit prób

- **WHEN** klient wyśle niepoprawny e-mail, za krótkie hasło, błędny token CSRF lub szóste żądanie w 15 minut
- **THEN** serwer odpowiada odpowiednio kodem `422`, `403` lub `429` i nie tworzy konta.

### Requirement: Aktywacja konta i blokada logowania

Otwarcie `GET /rejestracja/aktywacja/{token}` SHALL pokazywać przycisk potwierdzenia i niczego nie zmieniać. `POST /rejestracja/aktywacja/{token}` z CSRF `activate` SHALL ustawiać `activatedAt` i usuwać token. Logowanie konta bez `activatedAt` MUST być zablokowane przez `UserChecker`, a nieznany token zwraca `404`.

#### Scenario: Potwierdzenie aktywacji przyciskiem

- **WHEN** odbiorca otworzy odnośnik aktywacyjny i wyśle `POST` z ważnym tokenem CSRF
- **THEN** konto jest aktywne, token zostaje usunięty, a ponowne użycie odnośnika zwraca `404`.

#### Scenario: Logowanie przed aktywacją

- **WHEN** użytkownik bez aktywacji wyśle poprawne dane logowania
- **THEN** nie zostaje zalogowany, a `/login` pokazuje komunikat o nieaktywnym koncie.

#### Scenario: Logowanie po aktywacji

- **WHEN** użytkownik aktywuje konto i zaloguje się poprawnymi danymi
- **THEN** zostaje przekierowany do `/panel` i widzi panel twórcy.
