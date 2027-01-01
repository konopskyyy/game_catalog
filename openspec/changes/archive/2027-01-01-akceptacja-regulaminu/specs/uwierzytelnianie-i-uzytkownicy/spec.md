## ADDED Requirements

### Requirement: Akceptacja regulaminu przy rejestracji

Formularz rejestracji SHALL mieć niezaznaczony, wymagany checkbox akceptacji regulaminu. Bez akceptacji `POST /rejestracja` MUST zwracać `422` i nie tworzyć konta. Po akceptacji system SHALL zapisać użytkownika, slug, tytuł i treść regulaminu oraz czas akceptacji.

#### Scenario: Rejestracja bez akceptacji

- **WHEN** gość wyśle formularz bez zaznaczonego checkboxa
- **THEN** serwer odpowiada kodem `422` i nie wysyła wiadomości.

#### Scenario: Rejestracja z akceptacją

- **WHEN** gość wyśle poprawny formularz z zaznaczonym checkboxem
- **THEN** w bazie powstaje wpis z treścią regulaminu i czasem akceptacji.
