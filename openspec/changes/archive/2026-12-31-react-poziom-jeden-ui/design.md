# Projekt techniczny: Interfejs React ze stylówką Poziom Jeden

## Context

Wzorcem jest motyw `poziom_jeden_theme` z repozytorium `https://github.com/konopskyyy/Landingi` (`style.css`, `header.php`, `footer.php`, `template-parts/content-card.php`, `404.php`, `front-page.php`). Aplikacja działa w Docker Compose z PHP 8.4 i Symfony 8.2, bez Node.js, z AssetMapperem i Importmapą. `symfony/ux-react` wymaga `symfony/stimulus-bundle` jako mostu montowania (`render_controller`), więc Stimulus pozostaje jako techniczny mechanizm `react_component`, natomiast kontroler `filter-form` i pakiet Turbo zostają usunięte.

## Goals / Non-Goals

**Goals:**
- Jeden spójny interfejs renderowany przez React na wszystkich stronach, z nagłówkiem, stopką, chmurami i błędem 404.
- Zgodność wizualna z `poziom_jeden_theme` przy użyciu lokalnych fontów i czystego CSS.
- Zachowanie adresów URL, parametrów `q`, `type`, `sort`, `page`, szyn CQRS, CSRF i uprawnień.

**Non-Goals:**
- Renderowanie po stronie serwera (SSR) ani dodawanie Node.js, JSX, Vite czy Webpacka.
- Zmiana modelu danych, reguł walidacji, endpointów JSON ani uprawnień.

## Decisions

### 1. Szablon osadzający i propsy

`templates/app.html.twig` zawiera dokument HTML (`lang="pl"`), metadane, `<link rel="stylesheet" href="{{ asset('styles/app.css') }}">`, `{{ importmap('app') }}`, `<div id="app" {{ react_component(component, props) }}></div>` oraz `<noscript>` z komunikatem o wymaganiu JavaScriptu. Kontrolery przekazują nazwę komponentu i tablicę propsów przez `$this->render('app.html.twig', ...)`. Szablon 404 w `templates/bundles/TwigBundle/Exception/error404.html.twig` dziedziczy po nim i korzysta z funkcji Twig `error404_props()`, aby bez kontrolera zbudować propsy nagłówka, stopki i błędu.

### 2. Komponenty React

W `assets/react/controllers/` (wyłącznie `.js` z `React.createElement` i `export default`) znajdują się:
- `Layout.js` — chmurki, skip-link, nagłówek z ramką logo i mieczykiem SVG, menu z przełącznikiem na telefonie, `<main id="primary">`, stopka;
- `Catalog.js` — baner, formularz filtrów GET z debounce 350 ms (bez podmiany DOM, więc fokus pozostaje), chipy typów, pasek wyników, siatka kart, pusty stan, paginacja;
- `GameDetails.js` — okruszki, okładka, metadane, tagi, akapity opisu, link do sklepu, gry podobne;
- `Login.js`, `Panel.js`, `Admin.js`, `Error404.js` — pozostałe strony;
- `GamesManager.js`, `GameForm.js`, `DictionaryManager.js` — zarządzanie grami i słownikiem.

`Layout` jest wywoływany przez każdy komponent strony z propsami nagłówka, więc nie potrzebujemy przekazywania elementów React w propsach JSON.

### 3. Adresy URL i filtrowanie

Kontroler `GameController` buduje przez `UiProps` gotowe adresy: `catalogUrl`, `clearUrl`, `chipAllUrl`, `chips[].url`, `pages[].url`, `prevUrl`, `nextUrl`. Formularz `Catalog.js` ma `method="get"` i `action="/gry"`; zmiana `<select>` wysyła formularz natychmiast, a wpisywanie w `q` po 350 ms bezczynności wywołuje `requestSubmit()`. Formularz przeładowuje dokument, więc fokus wraca do pola przez znacznik w `sessionStorage`, jak w dawnym kontrolerze `filter-form`. Alternatywą jest pobieranie wyników przez `fetch`, ale wymaga ono osobnego endpointu i obsługi historii. Chipy i paginacja to zwykłe odnośniki `<a href>`, więc pasek adresu i historia przeglądarki działają bez Turbo. `UiProps` korzysta z tych samych reguł co dotychczasowy szablon: `sort` zawsze, `q` i `type` tylko gdy niepuste, chipy resetują `page`, liczba stron z `SearchCatalogHandler`.

### 4. Nawigacja po mutacjach i CSRF

`GameForm.js` i `GamesManager.js` zamiast `Turbo.visit` wywołują `window.location.assign(result.redirect)` (lub `window.location.reload()` dla `/admin`), co przeładowuje dokument i montuje komponent z aktualnymi propsami. Ustawienie `check_header` znika razem z `ux_turbo.yaml`, bo token w nagłówku wysyłał tylko Turbo. Ukryte pola `_csrf_token` formularzy logowania i wylogowania mają `data-controller="csrf-protection"`, więc `assets/controllers/csrf_protection_controller.js` nadal wysyła token także w cookie.

### 5. Stylówka

`assets/styles/app.css` przejmuje zmienne i reguły z `poziom_jeden_theme` (`--m-sky: #5C94FC`, `--m-red: #FF0000`, `--m-yellow: #FFCC00`, `--m-blue: #0070FF`, `--m-green: #00A000`, `--ink: #000000`), animowane chmury i lewitujące logo, białe karty z czarnymi ramkami 4 px i twardymi cieniami, przyciski `.btn-arcade` z efektem wciśnięcia oraz `@font-face` wskazujące na `../fonts/outfit-latin*.woff2` i `../fonts/press-start-2p-latin*.woff2` (AssetMapper przepisuje ścieżki na lokalne URL-e). Dołączone są style wszystkich klas używanych przez komponenty React Miniatury kart mają proporcje okładek (5:7). Arkusz ma też media queries dla ekranów 980 px, 768 px i 680 px, `:focus-visible` i `prefers-reduced-motion`.

### 6. Testy i konsekwencja braku SSR

Ponieważ React montuje się w przeglądarce, odpowiedź HTTP zawiera kontener z atrybutem `data-symfony--ux-react--react-component-value` i `data-symfony--ux-react--react-props-value` zamiast gotowego HTML-u kart. Testy `WebTestCase` sprawdzają kod odpowiedzi, nazwę komponentu, kompletność propsów (w tym wygenerowane adresy chipów i paginacji) oraz treść plików komponentów React pod kątem wymaganych klas i braku Turbo/JSX. Testy formularzy logowania i słownika wysyłają żądania POST bezpośrednio z tokenem CSRF z propsów. Kompromis: treść nie jest widoczna dla klientów bez JS i wyszukiwarek nie wykonujących skryptów, co jest jawnie zapisane w specyfikacji.
