## ADDED Requirements

### Requirement: Wyszukiwarka tagów i pomoc przy slugu

Formularz gry SHALL podpowiadać tagi z katalogu pasujące do wpisanego tekstu i pozwalać dodać nowy tag. Slug nowej gry SHALL powstawać z tytułu, dopóki użytkownik go nie zmieni. Po wyjściu z pola slug MUST zawierać tylko małe litery, cyfry i myślniki, a adres sklepu bez protokołu SHALL dostać `https://`.

#### Scenario: Adres wpisany w pole slug

- **WHEN** użytkownik wpisze `www.wp.pl` w slug i wyjdzie z pola
- **THEN** pole zawiera `www-wp-pl`.
