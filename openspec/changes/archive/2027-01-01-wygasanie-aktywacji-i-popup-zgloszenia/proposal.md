## Why

Odnośnik aktywacyjny działa bez końca. Formularz zgłoszenia zajmuje dużo miejsca na stronie gry. Napisy pod przyciskami logowania i rejestracji nachodzą na przyciski.

## What Changes

- Odnośnik aktywacyjny jest ważny 24 godziny.
- Formularz zgłoszenia otwiera się w popupie po kliknięciu czerwonego przycisku.
- W środowisku produkcyjnym błąd 500 pokazuje stronę w stylu Poziom Jeden.
- Suwak w popupach ma styl Poziom Jeden.
- Notka pod przyciskiem logowania i rejestracji ma odstęp od przycisku.

## Capabilities

- `uwierzytelnianie-i-uzytkownicy`
- `oceny-komentarze-i-zgloszenia`
- `strony-bledow`
- `dokumenty-prawne`

## Impact

Nowa kolumna `users.activation_expires_at` i migracja. Zmiany w `GameDetails.js`, `GameReport.js` i `app.css`.
