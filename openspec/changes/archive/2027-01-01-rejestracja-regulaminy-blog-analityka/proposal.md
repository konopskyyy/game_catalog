# Propozycja: Rejestracja, dokumenty prawne, blog i ustawienia analityki

## Why

Serwis potrzebuje samodzielnej rejestracji konta z aktywacją przez e-mail, dokumentów prawnych pobieranych z bazy oraz miejsca na artykuły blogowe. Administrator potrzebuje też panelu do ustawiania integracji analitycznych i linku do Patronite bez zmian w kodzie.

## What Changes

- Rejestracja konta przez e-mail i hasło z aktywacją odnośnikiem z wiadomości, blokadą logowania nieaktywnego konta, CSRF i limitem prób.
- Moduł `Legal` z dokumentami prawnymi w tabeli `legal_documents`, stronami `/dokumenty/{slug}` i odnośnikami w stopce oraz przy rejestracji.
- Moduł `Blog` z artykułami w plikach `content/blog/*.md`, stronami `/blog` i `/blog/{slug}` oraz dyskretnym odnośnikiem w stopce.
- Moduł `Settings` z tabelą `settings`, formularzem w `/admin`, walidacją identyfikatorów, wstrzykiwaniem skryptów analitycznych i linkiem do Patronite w stopce.
- Nowe moduły w testach architektury, migracje, fixtures i aktualizacja specyfikacji.

## Capabilities

- `openspec/specs/uwierzytelnianie-i-uzytkownicy/spec.md`
- `openspec/specs/dokumenty-prawne/spec.md`
- `openspec/specs/blog/spec.md`
- `openspec/specs/ustawienia-analityki-i-integracje/spec.md`
- `openspec/specs/panel-admina-i-formularze-react/spec.md`
- `openspec/specs/architektura-cqrs/spec.md`

## Impact

- Nowe tabele `legal_documents` i `settings` oraz kolumny `activation_token` i `activated_at` w `users`.
- Nowe moduły `src/Legal`, `src/Blog` i `src/Settings`; zależność `Catalog/Game` od abstrakcji `AdminSettingsProviderInterface` w `Shared`.
- Katalog `content/blog` wchodzi do projektu i instalatora.
- Treści regulaminu, polityki prywatności i polityki cookies są na razie tekstem lorem ipsum do uzupełnienia.
