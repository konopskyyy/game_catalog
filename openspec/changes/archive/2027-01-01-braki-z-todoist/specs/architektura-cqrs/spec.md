## ADDED Requirements

### Requirement: Walidatory obok handlerów

Szyna `command.bus` SHALL uruchamiać walidatory komunikatu po middleware `validation`, a przed handlerem. Odrzucony komunikat MUST kończyć się `ValidationFailedException`, a handler nie jest wywoływany.

#### Scenario: Powtórzona wartość słownika

- **WHEN** komenda doda istniejącą wartość słownika
- **THEN** walidator odrzuca komendę i nic nie jest zapisywane.
