# Projekt techniczny: Popupy dokumentów i cookie bot

## Context

Interfejs jest w całości renderowany w React, a strony dostają wspólne propsy z `LayoutProps`. Dokumenty prawne są w bazie i mają już trasę `/dokumenty/{slug}`. Skrypty analityczne są konfigurowane w panelu admina.

## Decisions

- **Dane dokumentów w propsach.** `FooterDocumentsProvider` zwraca dla każdego dokumentu slug, tytuł, adres i akapity. Popup nie wykonuje dodatkowego zapytania, a trasa `/dokumenty/{slug}` nadal działa bez JavaScriptu jako odnośnik.
- **Kontekst interfejsu dla popupów i zgód.** `SiteUiContext` udostępnia dokumenty, funkcję otwierania popupu oraz otwieranie ustawień cookies z każdego komponentu. Dzięki temu link regulaminu w rejestracji i linki w stopce otwierają ten sam modal.
- **Stan zgód w `localStorage`.** Klucz `poziomjeden.cookieConsent` przechowuje dwie wartości logiczne: `analytics` i `marketing`. Brak wpisu oznacza brak zgody i pokazanie banera. Kategoria niezbędna jest zawsze włączona.
- **Kategorie skryptów.** GA4, GTM, Hotjar i Clarity należą do kategorii analitycznej, a Meta Pixel do marketingowej. Identyfikatory są walidowane regexami w `SiteSettingsProvider` przed przekazaniem do React, więc klient nie wstawia dowolnego tekstu do skryptu.
- **Ładowanie po zgodzie.** React dodaje skrypty do `<head>` dopiero po zapisaniu zgody. Przy odebraniu wcześniej udzielonej zgody strona przeładowuje się, żeby wcześniej załadowane skrypty nie działały dalej. Warianty `<noscript>` dla GTM i Meta Pixel są usunięte, bo ładowałyby się przed decyzją użytkownika.
- **Zmiana kontraktu Twig.** `analytics_head()` i `analytics_body_start()` są zastąpione funkcją `google_site_verification_meta()`, która wstawia tylko bezpieczny znacznik weryfikacji Google.

## Risks / Trade-offs

- Skrypty analityczne zależą od JavaScriptu; bez JavaScriptu nie ładują się wcale.
- Baner nie ma wersjonowania zgód. Zmiana kategorii w kodzie wymaga ręcznej aktualizacji klucza w `localStorage`.
