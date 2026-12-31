# Propozycja: Cały interfejs w React ze stylówką Poziom Jeden

## Why

Obecnie tylko panele (`GameForm`, `GamesManager`) są renderowane w React, a katalog, szczegóły gry i logowanie pozostają w szablonach Twig z Turbo Frame i kontrolerem Stimulus `filter-form`. Arkusz `assets/styles/app.css` przedstawia ciemny motyw, podczas gdy wzorzec wizualny projektu to jasna, arcade'owa skórka `poziom_jeden_theme` z repozytorium `konopskyyy/Landingi`. Zadanie z Todoist („Interfejs w React ze stylówką Poziom Jeden”) wymaga ujednolicenia wszystkich stron pod jednym komponentem React i jedną stylówką.

## What Changes

- Wszystkie widoki (`/gry`, `/gry/{slug}`, `/login`, `/panel`, `/panel/gry/nowa`, `/panel/gry/{id}/edycja`, `/admin`, strona 404), nagłówek i stopka są renderowane w React jako czyste moduły ES z `React.createElement`, bez JSX i bez Node.js.
- Szablony Twig ograniczają się do jednego szablonu osadzającego komponent React z propsami oraz szablonu błędu 404; niepotrzebne szablony, kontroler `filter-form` i `<turbo-frame id="games">` zostają usunięte.
- Pakiet `symfony/ux-turbo` i mapowanie `@hotwired/turbo` zostają usunięte; po mutacjach React nawiguje przez `window.location`, a filtry katalogu działają przez natywny formularz GET i odnośniki z zachowaniem dotychczasowych adresów URL.
- `assets/styles/app.css` zostaje zastąpiony arkuszem wzorowanym na `poziom_jeden_theme`: niebo `#5C94FC`, białe chmury, czerwony, żółty, niebieski i zielony, grube czarne obramowania, twarde cienie oraz lokalne fonty `Outfit` i `Press Start 2P` z `assets/fonts/`.
- Kontrolery przekazują komponentom gotowe propsy i adresy URL (w tym chipy, stronicowanie i słownik), z zachowaniem szyn CQRS, walidacji, CSRF i uprawnień.
- Testy HTTP i specyfikacje zdolności frontu zostają zaktualizowane do modelu renderowania po stronie klienta; `install.sh` zostaje wygenerowany ponownie.

## Capabilities

- `openspec/specs/turbo-stimulus-i-assety/spec.md`
- `openspec/specs/katalog-gier/spec.md`
- `openspec/specs/filtrowanie-i-sortowanie/spec.md`
- `openspec/specs/szczegoly-gry/spec.md`
- `openspec/specs/panel-admina-i-formularze-react/spec.md`
- `openspec/specs/uwierzytelnianie-i-uzytkownicy/spec.md`
- `openspec/specs/slownik-i-typy-gier/spec.md`

## Impact

- Użytkownik z włączonym JavaScriptem otrzymuje spójny, jasny interfejs w całym serwisie; adresy, filtry, sortowanie i paginacja pozostają bez zmian.
- Bez JavaScriptu strony nie wyświetlają treści katalogu (brak renderowania po stronie serwera); wyświetlany jest komunikat w `<noscript>`. Nie dodajemy Node.js ani buildu, zgodnie z ograniczeniami projektu.
- Ustawienie `framework.csrf_protection.check_header` znika razem z `config/packages/ux_turbo.yaml`, bo token w nagłówku HTTP wysyłał tylko Turbo.
