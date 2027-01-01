# Propozycja: Popupy dokumentów prawnych i cookie bot

## Why

Dokumenty prawne otwierają się obecnie jako osobne podstrony, co przerywa pracę użytkownika. Skrypty analityczne ładują się też od razu po zapisaniu identyfikatorów, bez pytania użytkownika o zgodę na śledzenie.

## What Changes

- Dokumenty prawne z bazy otwierają się w popupie z poziomu stopki, formularza rejestracji oraz banera cookies. Trasa `/dokumenty/{slug}` zostaje jako bezpośredni odnośnik.
- Wspólne propsy stron zawierają akapity dokumentów, żeby popup działał bez dodatkowego zapytania HTTP.
- Pojawia się baner zgód cookies z przełącznikami: niezbędne, analityczne i marketingowe.
- Wybór zgód jest zapisywany w `localStorage`, można go później zmienić z stopki.
- Skrypty GA4, GTM, Hotjar, Clarity i Meta Pixel ładują się dopiero po zgodzie na odpowiednią kategorię. Znacznik weryfikacji Google pozostaje w `<head>`.

## Capabilities

- `openspec/specs/dokumenty-prawne/spec.md`
- `openspec/specs/ustawienia-analityki-i-integracje/spec.md`
- `openspec/specs/turbo-stimulus-i-assety/spec.md`

## Impact

- `LayoutProps` przekazuje akapity dokumentów i bezpieczne identyfikatory analityki do React.
- `SettingsExtension` przestaje wstrzykiwać skrypty śledzące w Twig; odpowiada tylko za znacznik weryfikacji Google.
- Nowe komponenty React: modal dokumentu i baner zgód cookies. Style dochodzą do `assets/styles/app.css`.
- Testy kontrolerów sprawdzają nowe propsy i brak skryptów śledzących w HTML przed zgodą.
