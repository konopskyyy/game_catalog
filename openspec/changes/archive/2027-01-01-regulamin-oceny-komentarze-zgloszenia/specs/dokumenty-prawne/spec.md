## MODIFIED Requirements

### Requirement: Dokumenty prawne w bazie i ich strony

Encja `LegalDocument` SHALL mapować tabelę `legal_documents` z polami `id` (UUID v7), `slug`, `title`, `content`, `sortOrder` i `published`. Fixtures SHALL zawierać regulamin z co najmniej 12 akapitami oraz krótkie politykę prywatności i politykę cookies. Trasa `GET /dokumenty/{slug}` SHALL renderować komponent `LegalDocument`, a nieznany lub nieopublikowany dokument MUST zwracać `404`.

#### Scenario: Długi regulamin na stronie

- **WHEN** klient otwiera `/dokumenty/regulamin`
- **THEN** otrzymuje kod `200`, komponent `LegalDocument` i co najmniej 12 akapitów treści regulaminu.

#### Scenario: Dokument z bazy na stronie

- **WHEN** klient otwiera `/dokumenty/polityka-cookies`
- **THEN** otrzymuje kod `200`, komponent `LegalDocument` i akapity z bazy.

#### Scenario: Nieznany dokument

- **WHEN** klient otwiera `/dokumenty/nie-istnieje`
- **THEN** serwer odpowiada kodem `404`.
