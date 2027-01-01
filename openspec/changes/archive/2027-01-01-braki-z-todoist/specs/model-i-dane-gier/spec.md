## ADDED Requirements

### Requirement: Screeny i wideo gry

Twórca SHALL móc dodać do gry i usunąć z niej screeny (PNG, JPEG, WebP) oraz wideo (MP4, WebM), do 15 MB na plik i 8 plików na grę. Pliki MUST trafiać do magazynu S3, a strona gry SHALL je pokazywać. Usunięcie gry MUST usuwać jej pliki.

#### Scenario: Niedozwolony plik

- **WHEN** twórca wyśle plik SVG jako screen
- **THEN** serwer odpowiada kodem `422` i nie zapisuje pliku.
