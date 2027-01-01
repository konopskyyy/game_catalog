## ADDED Requirements

### Requirement: Formularze społeczności po zalogowaniu

Zalogowany użytkownik SHALL móc ocenić grę, dodać komentarz i wysłać zgłoszenie po zalogowaniu formularzem. Żądania MUST przechodzić ochronę CSRF. Każda z pięciu gwiazdek SHALL pokazywać swoją cyfrę.

#### Scenario: Ocena po zalogowaniu

- **WHEN** zalogowany użytkownik kliknie gwiazdkę z cyfrą 4
- **THEN** serwer zapisuje ocenę 4.
