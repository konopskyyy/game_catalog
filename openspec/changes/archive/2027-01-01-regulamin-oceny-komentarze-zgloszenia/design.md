# Projekt techniczny: Regulamin, oceny, komentarze i zgłoszenia

## Context

Aplikacja ma już moduł gier z CQRS, uwierzytelnianie oparte na `User` i formularze React wysyłające `FormData` z tokenem CSRF. Dokumenty prawne są w bazie i otwierają się w popupie. Brakuje danych społeczności oraz obsługi zgłoszeń.

## Decisions

- **Osobne encje zamiast pól w `Game`.** `GameRating` ma unikalną parę gra-użytkownik i przechowuje wartość 1-5. `GameComment` przechowuje treść i autora. `GameReport` przechowuje powód, opis, e-mail i opcjonalnego reportera. Relacje do gry mają `ON DELETE CASCADE`, więc usunięcie gry usuwa powiązane dane.
- **CQRS i walidacja na komendach.** Zapis oceny, komentarza, zgłoszenia i rozpatrzenia zgłoszenia to komendy na `command.bus`. Odczyt średniej, listy komentarzy i listy zgłoszeń to zapytania na `query.bus`. Ograniczenia `Assert` działają przed handlerem.
- **CSRF bezstanowy i limity.** Identyfikatory `game_rating`, `game_comment` i `game_report` trafiają do `stateless_token_ids`. Limity `RateLimit` wynoszą 10 żądań na 15 minut dla ocen i komentarzy oraz 5 dla zgłoszeń.
- **Zgłoszenie w bazie i mailu.** Handler zapisuje `GameReport`, a port `GameReportMailerInterface` wysyła wiadomość na `SUPPORT_EMAIL` z `Reply-To` zgłaszającego. Pole honeypot `website` kończy żądanie sukcesem bez zapisu i maila.
- **Bezpieczne renderowanie treści.** React renderuje komentarze i opisy jako tekst, bez `dangerouslySetInnerHTML`, więc znaczniki HTML są widoczne jako znaki, a nie wykonywane.
- **Długi regulamin w fixtures i migracji.** Fixtures ustawiają co najmniej 12 akapitów regulaminu, a nowa migracja aktualizuje treść w już zmigrowanych bazach.

## Risks / Trade-offs

- Brak edycji komentarzy; użytkownik może usunąć komentarz i dodać nowy.
- Brak paginacji komentarzy i zgłoszeń w panelu admina przy dużej liczbie rekordów.
- Średnia ocen jest liczona w SQL przy każdym wejściu na stronę gry, co jest wystarczające dla obecnej skali.
