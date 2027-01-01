## MODIFIED Requirements

### Requirement: Panel twórcy i panel administratora montujące komponenty React

System SHALL udostępniać stronę `/panel` (dla zalogowanego użytkownika z listą jego gier) oraz `/admin` (dla `ROLE_ADMIN` z listą wszystkich gier, słownikiem typów i formularzem ustawień analityki). Strony te oraz formularze `/panel/gry/nowa` i `/panel/gry/{id}/edycja` SHALL osadzać komponenty React `Panel`, `Admin`, `GamesManager`, `GameForm`, `DictionaryManager` i `SettingsForm` przez `react_component()` w `templates/app.html.twig` z propsami danych początkowych i tokenu CSRF.

#### Scenario: Panel twórcy pokazuje wyłącznie jego gry w komponencie

- **WHEN** zalogowany `dev@poziomjeden.pl` otwiera `/panel`
- **THEN** strona zwraca `200` z `react-component-value="Panel"`, a props zawierają 4 gry tego użytkownika i nie zawierają tytułów gier innych właścicieli.

#### Scenario: Administrator widzi wszystkie gry w panelu admina

- **WHEN** zalogowany administrator otwiera `/admin`
- **THEN** strona zwraca `200` z `react-component-value="Admin"`, props `games` zawierają wszystkie 12 gier z fixtures, `isAdmin = true`, `entries` ze słownika typów oraz `settings` i `settingsCsrfToken`.

#### Scenario: Formularz nowej gry i edycji montuje GameForm

- **WHEN** właściciel otwiera `/panel/gry/nowa` lub `/panel/gry/{id}/edycja` dla własnej gry
- **THEN** strona zwraca `200` z `react-component-value="GameForm"` i propsami obejmującymi słownik typów, `csrfToken`, `heading` (nagłówek formularza) oraz `backUrl`.

#### Scenario: Brak dostępu do formularza edycji cudzej gry

- **WHEN** użytkownik z `ROLE_USER` otwiera `/panel/gry/{id}/edycja` dla gry innego właściciela
- **THEN** serwer odpowiada kodem `403`.
