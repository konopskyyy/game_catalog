## ADDED Requirements

### Requirement: Termin ważności odnośnika aktywacyjnego

Odnośnik aktywacyjny SHALL być ważny 24 godziny od ostatniej rejestracji adresu. Po tym czasie `GET` i `POST` odnośnika MUST zwracać `404`, a konto pozostaje nieaktywne. Ponowna rejestracja po terminie SHALL wysłać nowy token.

#### Scenario: Wygasły odnośnik

- **WHEN** odbiorca otworzy odnośnik po 24 godzinach
- **THEN** otrzymuje kod `404`, a konto nie jest aktywne.

#### Scenario: Ponowna rejestracja po terminie

- **WHEN** gość zarejestruje ten sam adres po wygaśnięciu odnośnika
- **THEN** dostaje wiadomość z nowym odnośnikiem, który aktywuje konto.
