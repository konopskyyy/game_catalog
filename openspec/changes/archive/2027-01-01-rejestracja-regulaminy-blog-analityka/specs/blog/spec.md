## Purpose

Zdolność opisuje bloga z artykułami przechowywanymi jako osobne pliki Markdown w katalogu `content/blog`, strony listy i pojedynczego wpisu oraz dyskretny odnośnik do bloga w stopce.

## ADDED Requirements

### Requirement: Artykuły bloga jako pliki Markdown

System SHALL czytać artykuły z plików `content/blog/*.md`, gdzie slug pochodzi z nazwy pliku i pasuje do wzorca `^[a-z0-9]+(?:-[a-z0-9]+)*$`. Każdy plik SHALL mieć nagłówek YAML front matter z wymaganym `title` oraz opcjonalnymi `date` i `excerpt`; treść SHALL dzielić się na akapity po pustych liniach. Pliki bez tytułu, z niepoprawnym nagłówkiem lub złym slugiem MUST być pomijane. Lista SHALL być sortowana od najnowszego wpisu, a przy równej dacie po tytule.

#### Scenario: Lista artykułów z katalogu

- **WHEN** klient otwiera `/blog`
- **THEN** otrzymuje kod `200`, komponent `Blog` oraz artykuły z `content/blog` z tytułem, zajawką, datą i adresem `/blog/{slug}`.

#### Scenario: Pojedynczy wpis

- **WHEN** klient otwiera `/blog/pierwszy-wpis`
- **THEN** otrzymuje kod `200`, komponent `BlogPost`, tytuł wpisu i akapity treści.

#### Scenario: Nieznany wpis

- **WHEN** klient otwiera `/blog/nie-ma-takiego-wpisu`
- **THEN** serwer odpowiada kodem `404`.

#### Scenario: Uszkodzone pliki są pomijane

- **WHEN** w katalogu znajduje się plik bez tytułu, z niepoprawną datą lub błędnym YAML
- **THEN** repozytorium bloga pomija ten plik i zwraca tylko poprawne artykuły.

### Requirement: Dyskretny odnośnik do bloga w stopce

Props wspólne stron SHALL zawierać `blogUrl` wskazujący `/blog`, a stopka React MUST renderować dyskretny odnośnik do bloga z klasą `footer-secret-link`.

#### Scenario: Link do bloga w stopce

- **WHEN** klient pobiera dowolną stronę serwisu
- **THEN** props zawierają `blogUrl` równy `/blog`, a komponent `Layout` renderuje odnośnik „Blog” w stopce.
