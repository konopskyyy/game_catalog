## Purpose

Zdolność opisuje ustawienia analityki, tagów i integracji zarządzane z panelu administratora oraz bezpieczne wstrzykiwanie skryptów i linku do Patronite na stronach serwisu.

## ADDED Requirements

### Requirement: Ustawienia integracji w panelu administratora

Encja `App\Settings\Domain\Entity\Setting` SHALL mapować tabelę `settings` z unikalnym kluczem i wartością. System SHALL udostępniać w `/admin` formularz `SettingsForm` z polami GA4, GTM, Meta Pixel, Hotjar, Clarity, Google Search Console i Patronite oraz `POST /admin/ustawienia` z CSRF `settings`, dostępny tylko dla `ROLE_ADMIN`. Komenda SHALL walidować format identyfikatorów i usuwać wpisy dla pustych wartości.

#### Scenario: Administrator zapisuje ustawienia

- **WHEN** administrator wyśle poprawne identyfikatory i adres Patronite z ważnym tokenem CSRF
- **THEN** wartości trafiają do tabeli `settings`, a po przekierowaniu `/admin` pokazuje komunikat sukcesu.

#### Scenario: Błędne identyfikatory są odrzucane

- **WHEN** administrator wyśle niepoprawny identyfikator GA4, Meta Pixel lub adres Patronite
- **THEN** serwer nie zapisuje błędnych wartości i pokazuje komunikaty walidacji po polsku.

#### Scenario: Puste pole usuwa ustawienie

- **WHEN** administrator zapisze pustą wartość dla istniejącego klucza
- **THEN** wpis znika z tabeli, a skrypt lub odnośnik nie pojawia się na stronach.

#### Scenario: Ochrona CSRF i ról

- **WHEN** żądanie `POST /admin/ustawienia` pochodzi od gościa, użytkownika bez `ROLE_ADMIN` lub ma błędny token CSRF
- **THEN** serwer odmawia dostępu odpowiednio przekierowaniem do logowania lub kodem `403` i nie zmienia ustawień.

### Requirement: Skrypty analityczne i link Patronite na stronach

Funkcje Twig `analytics_head()` i `analytics_body_start()` SHALL wstrzykiwać skrypty GA4, GTM, Meta Pixel, Hotjar i Clarity oraz znacznik weryfikacji Google tylko dla wartości zgodnych ze wzorcem i po escapowaniu. Stopka SHALL pokazywać link do Patronite z ustawienia `support.patronite_url`, jeśli wartość jest poprawnym adresem HTTP lub HTTPS.

#### Scenario: Poprawne skrypty w nagłówku i ciele

- **WHEN** w bazie zapisane są poprawne identyfikatory integracji
- **THEN** strona `/gry` zawiera odpowiednie skrypty w `<head>`, a dla GTM i Meta Pixel także wariant `<noscript>` w `<body>`.

#### Scenario: Link Patronite w stopce

- **WHEN** ustawienie `support.patronite_url` ma poprawny adres
- **THEN** props `footer.patroniteUrl` zawierają ten adres, a stopka renderuje odnośnik „Patronite”.

#### Scenario: Niepoprawne dane nie trafiają do HTML

- **WHEN** w bazie znajduje się wartość niezgodna ze wzorcem identyfikatora
- **THEN** funkcje Twig pomijają skrypt, a stopka pomija link do Patronite.
