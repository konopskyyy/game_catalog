## ADDED Requirements

### Requirement: Lokalny magazyn S3

`compose.yaml` SHALL uruchamiać usługę `s3` zgodną z S3. nginx SHALL udostępniać pliki pod `/media/` tylko do odczytu.

#### Scenario: Anonimowy zapis

- **WHEN** klient wyśle `PUT` pod `/media/`
- **THEN** serwer odpowiada kodem `403`.
