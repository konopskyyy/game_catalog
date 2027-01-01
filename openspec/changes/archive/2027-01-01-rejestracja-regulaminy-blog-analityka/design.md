# Projekt techniczny: Rejestracja, regulaminy, blog i analityka

## Context

Projekt ma szyny `command.bus` i `query.bus`, rozszerzalny układ modułów oraz taki sam wzorzec potwierdzenia mailowego w module `Newsletter`.

## Decisions

- **Rejestracja tylko e-mailem i hasłem.** Formularz nie zbiera danych osobowych. Odpowiedź dla istniejącego aktywnego konta jest taka sama jak dla nowego, żeby nie ujawniać kont.
- **Aktywacja przez POST.** Odnośnik z maila otwiera stronę z przyciskiem, a dopiero POST zmienia stan konta. Skanery poczty otwierają odnośniki GET.
- **Blokada logowania przez `UserChecker`.** Konto bez `activatedAt` nie może się zalogować, a ekran logowania pokazuje komunikat o aktywacji.
- **Dokumenty prawne w bazie.** Encja `LegalDocument` i migracja pozwalają zmieniać treść bez wdrożenia. Stopka pobiera opublikowane dokumenty przez port `FooterDocumentsProviderInterface`.
- **Blog w plikach Markdown.** Każdy wpis to plik `content/blog/<slug>.md` z nagłówkiem YAML front matter, w którym `title` jest wymagany, a `date` i `excerpt` są opcjonalne. Brak bazy upraszcza dodawanie tekstów; uszkodzone pliki są pomijane.
- **Ustawienia integracji w tabeli `settings`.** Klucze są tekstowe, pusta wartość usuwa wpis. Walidacja w komendzie ogranicza identyfikatory do bezpiecznych wzorców, a Twig dodatkowo sprawdza wzorce przed wstawieniem skryptów.
- **Skrypty analityczne bez banera zgody.** Zakres tej zmiany obejmuje konfigurację integracji i wstrzykiwanie skryptów dla poprawnych identyfikatorów. Baner zgody na cookies pozostaje osobną zmianą.
- **Porty w `Shared`.** `Game` nie może zależeć od `Settings`, więc kontroler admina otrzymuje dane ustawień przez `AdminSettingsProviderInterface`.

## Risks / Trade-offs

- Treści dokumentów prawnych są lorem ipsum i wymagają uzupełnienia przed produkcją.
- Rejestracja wysyła maile synchronicznie, tak jak newsletter.
- Skrypty analityczne ładują się od razu po ustawieniu identyfikatora, bez sprawdzania zgody użytkownika.
