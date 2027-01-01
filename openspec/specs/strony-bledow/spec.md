# strony-bledow Specification

## Purpose

Zdolność opisuje stronę błędu 500, którą odwiedzający widzi w środowisku produkcyjnym zamiast szczegółów wyjątku.

## Requirements

### Requirement: Strona błędu 500 w produkcji

Przy wyłączonym debug błąd `500` SHALL pokazywać stronę w stylu Poziom Jeden z odnośnikiem do `/gry`. Strona MUST NOT ujawniać szczegółów wyjątku ani zależeć od bazy danych lub Reacta. Przy włączonym debug SHALL zostać strona wyjątku Symfony.

#### Scenario: Błąd w produkcji

- **WHEN** aplikacja z wyłączonym debug obsłuży nieprzechwycony wyjątek
- **THEN** odpowiedź zawiera stronę „Coś się zawiesiło” bez treści wyjątku.

#### Scenario: Błąd w dev

- **WHEN** aplikacja z włączonym debug obsłuży nieprzechwycony wyjątek
- **THEN** odpowiedź pokazuje stronę wyjątku Symfony.
