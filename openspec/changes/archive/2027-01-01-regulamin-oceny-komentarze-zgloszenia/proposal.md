# Propozycja: Regulamin, oceny, komentarze i zgłoszenia gier

## Why

Regulamin ma zbyt krótką treść, aby jego popup wymagał przewijania. Brakuje też przykładowych subskrybentów newslettera i danych dla społeczności. Użytkownicy nie mogą oceniać gier, komentować ich ani zgłaszać problemów do supportu.

## What Changes

- Fixtures regulaminu mają długi tekst z co najmniej 12 akapitami, a pozostałe dokumenty prawne zachowują krótką treść.
- Pojawiają się fixtures subskrybentów newslettera, ocen, komentarzy i zgłoszeń.
- Zalogowani użytkownicy mogą oceniać gry w skali 1-5 gwiazdek i zmieniać ocenę. Strona szczegółów pokazuje średnią oraz liczbę głosów.
- Zalogowani użytkownicy mogą dodawać komentarze i usuwać własne komentarze; administrator usuwa każdy komentarz.
- Gość i zalogowany użytkownik mogą wysłać zgłoszenie gry z powodem, opisem i e-mailem kontaktowym. Zgłoszenie trafia do bazy i wiadomości do supportu, a administrator widzi listę zgłoszeń i może oznaczyć je jako obsłużone.
- Nowe endpointy JSON mają CSRF i limity żądań. Komendy i zapytania przechodzą przez szyny CQRS.

## Capabilities

- `openspec/specs/dokumenty-prawne/spec.md`
- `openspec/specs/oceny-komentarze-i-zgloszenia/spec.md`

## Impact

- Nowe encje `GameRating`, `GameComment` i `GameReport` z migracją oraz repozytoriami Doctrine.
- Nowe komendy i zapytania w `src/Catalog/Game/Application`, kontrolery w `Presentation/Controller` oraz port `GameReportMailerInterface`.
- React: `GameRating`, `GameComments`, `GameReport` i `ReportsManager` wkomponowane w `GameDetails` i `Admin`.
- Nowe limity `game_rating`, `game_comment` i `game_report`, tokeny CSRF oraz adres `SUPPORT_EMAIL`.
- Testy kontrolerów, domeny i szyn CQRS, aktualizacja README, AGENTS.md, OpenSpec i `install.sh`.
