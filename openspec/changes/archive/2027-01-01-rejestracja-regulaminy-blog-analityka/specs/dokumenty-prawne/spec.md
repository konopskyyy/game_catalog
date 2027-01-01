## Purpose

Zdolność opisuje dokumenty prawne przechowywane w bazie danych, ich publiczne strony pod `/dokumenty/{slug}` oraz odnośniki do nich w stopce i przy rejestracji konta.

## ADDED Requirements

### Requirement: Dokumenty prawne w bazie i ich strony

Encja `App\Legal\Domain\Entity\LegalDocument` SHALL mapować tabelę `legal_documents` z polami `id` (UUID v7), `slug` (unikalny), `title`, `content`, `sortOrder` i `published`. Fixtures SHALL zawierać regulamin, politykę prywatności i politykę cookies z tekstem lorem ipsum. Trasa `GET /dokumenty/{slug}` SHALL renderować komponent `LegalDocument` z akapitami treści, a nieznany lub nieopublikowany dokument zwraca `404`.

#### Scenario: Dokument z bazy na stronie

- **WHEN** klient otwiera `/dokumenty/regulamin`
- **THEN** otrzymuje kod `200`, komponent `LegalDocument`, tytuł „Regulamin” i trzy akapity treści z fixtures.

#### Scenario: Nieznany dokument

- **WHEN** klient otwiera `/dokumenty/nie-istnieje`
- **THEN** serwer odpowiada kodem `404`.

### Requirement: Odnośniki do dokumentów w stopce i przy rejestracji

Props wspólne stron SHALL zawierać `footer.documents` z opublikowanymi dokumentami w kolejności `sortOrder`, a stopka React MUST renderować z nich odnośniki do `/dokumenty/{slug}`. Formularz rejestracji SHALL zawierać odnośnik do `/dokumenty/regulamin`.

#### Scenario: Stopka pokazuje dokumenty z bazy

- **WHEN** klient pobiera `/rejestracja` lub `/gry`
- **THEN** props `footer.documents` zawierają pozycje Regulamin, Polityka prywatności i Polityka cookies z adresami `/dokumenty/...`, a stopka renderuje ich listę.

#### Scenario: Rejestracja linkuje regulamin

- **WHEN** klient otwiera `/rejestracja`
- **THEN** props `regulationsUrl` wskazują `/dokumenty/regulamin`, a komponent `Register` zawiera odnośnik z tym adresem.
