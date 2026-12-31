# Tasks

## 1. Usunięcie Turbo i przygotowanie szablonu oraz propsów

- [x] 1.1 Przenieść `check_header: true` do `config/packages/csrf_protection.yaml`, usunąć `symfony/ux-turbo` przez `composer remove`, usunąć `assets/controllers/filter_form_controller.js` i wpis `@hotwired/turbo` z `importmap.php`; weryfikacja: `make lint` oraz `grep -r '@hotwired/turbo\|turbo-frame' assets config importmap.php` nie zwraca wyników.
- [x] 1.2 Utworzyć `templates/app.html.twig` wyłącznie z dokumentem HTML, `asset('styles/app.css')`, `importmap('app')`, kontenerem `react_component` i `<noscript>` oraz `templates/bundles/TwigBundle/Exception/error404.html.twig`; usunąć nieużywane szablony; weryfikacja: `bin/console lint:twig templates/`.
- [x] 1.3 Dodać `src/Catalog/Game/Presentation/Controller/UiProps.php` i `Twig/UiExtension.php` budujące propsy nagłówka, katalogu, szczegółów, panelu, admina i 404 (z gotowymi adresami chipów, paginacji i słownika) oraz uzupełnić `PanelProps`; weryfikacja: `bin/console lint:container`.

## 2. Komponenty React

- [x] 2.1 Utworzyć `assets/react/controllers/Layout.js` z chmurami, skip-linkiem, nagłówkiem (logo z mieczykiem SVG, menu z przełącznikiem mobilnym, odnośniki zależne od roli, formularz wylogowania) i stopką; weryfikacja: plik zawiera `React.createElement` i eksport domyślny, brak JSX.
- [x] 2.2 Utworzyć `Catalog.js` z formularzem GET (`q`, `type`, `sort`, debounce 350 ms, „Filtruj”, „Wyczyść”), chipami, paskiem wyników, kartami `.game-card`, pustym stanem i paginacją; weryfikacja:Propsy zawierają wymagane dane, `$client->request('GET', '/gry')` zwraca `200` z `react-component-value="Catalog"`.
- [x] 2.3 Utworzyć `GameDetails.js` z okruszkami, okładką, metadanymi, tagami, opisem, linkiem do sklepu i podobnymi grami; weryfikacja: `$client->request('GET', '/gry/hollow-knight')` zwraca `200` z `react-component-value="GameDetails"` i pełnymi propsami.
- [x] 2.4 Utworzyć `Login.js`, `Error404.js`, `DictionaryManager.js`, `Panel.js`, `Admin.js` oraz zaktualizować `GameForm.js` i `GamesManager.js` (nawigacja przez `window.location`, stylówka arcade); weryfikacja: wszystkie komponenty używają `React.createElement` i nie importują Turbo.
- [x] 2.5 Zaktualizować kontrolery `GameController`, `SecurityController`, `PanelGameController`, `AdminController` i `DictionaryController`, aby renderowały `app.html.twig` z odpowiednimi komponentami i propsami; weryfikacja: `make lint` i ręczne sprawdzenie tras w przeglądarce lub przez klienta HTTP.

## 3. Stylówka Poziom Jeden

- [x] 3.1 Zastąpić `assets/styles/app.css` arkuszem opartym na `poziom_jeden_theme` (zmienne kolorów, chmury, czarne ramki, twarde cienie, przyciski, karty, formularze, wszystkie klasy komponentów React, responsywność, fokus i `prefers-reduced-motion`) oraz `@font-face` z lokalnych plików w `assets/fonts/`; weryfikacja: `make assets` i pobranie `asset('styles/app.css')` zwraca `200 text/css` bez zewnętrznych adresów fontów.

## 4. Specyfikacja, testy i instalator

- [x] 4.1 Zaktualizować `openspec/config.yaml` oraz delty i główne specyfikacje: `turbo-stimulus-i-assety`, `katalog-gier`, `filtrowanie-i-sortowanie`, `szczegoly-gry`, `panel-admina-i-formularze-react`, `uwierzytelnianie-i-uzytkownicy`, `slownik-i-typy-gier`; weryfikacja: opisy wymagań <= 500 znaków, scenariusze `WHEN`/`THEN`, `SHALL`/`MUST`, spójność z kodem.
- [x] 4.2 Zaktualizować testy w `tests/Controller/` do sprawdzania komponentów i propsów React, w tym adresów filtrów, paginacji, logowania i słownika; weryfikacja: `make test` przechodzi bez błędów.
- [x] 4.3 Zaktualizować `README.md`, wygenerować `install.sh` przez `bin/build-installer.sh` i uruchomić `make qa`; weryfikacja: `make qa` kończy się powodzeniem, a `install.sh` zawiera nowe pliki komponentów i nie zawiera Turbo.
