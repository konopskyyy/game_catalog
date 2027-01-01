## ADDED Requirements

### Requirement: Nazwa typu w słowniku

Wpis słownika SHALL mieć opcjonalną nazwę `label`, którą administrator wpisuje w `/admin`. Karty, filtry, szczegóły gry, panel i lista słownika MUST pokazywać tę nazwę. Typ bez nazwy SHALL wyświetlać się jako wartość z wielką pierwszą literą.

#### Scenario: Typ z nazwą

- **WHEN** administrator doda typ `survival` z nazwą „Przetrwanie”
- **THEN** katalog pokazuje „Przetrwanie”.
