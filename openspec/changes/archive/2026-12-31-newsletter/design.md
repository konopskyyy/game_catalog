# Projekt techniczny: Newsletter

## Context

Projekt ma już Symfony Mailer i szyny `command.bus` oraz `query.bus`. Nie ma workera Messengera.

## Decisions

- **Double opt-in.** Bez potwierdzenia każdy mógłby zapisać cudzy adres.
- **Wypis usuwa rekord.** Nie przechowujemy adresów osób wypisanych.
- **Odnośniki GET nie zmieniają danych.** Skanery poczty otwierają odnośniki, więc potwierdzenie i wypis wymagają przycisku (POST).
- **Jedna odpowiedź dla każdego adresu.** Formularz nie ujawnia, czy adres jest na liście.
- **Adresy w mailach z `DEFAULT_URI`**, nie z nagłówka `Host`, który nadawca żądania może podrobić.
- **Mailer bez Messengera** (`mailer.message_bus: false`). Kolejka `async` wymaga workera, którego projekt nie ma. Po dodaniu workera można usunąć tę opcję.
- **Bezstanowy CSRF** (`newsletter`), aby formularz na każdej stronie nie zakładał sesji gościom.

## Risks / Trade-offs

- Niepotwierdzone zapisy zostają w bazie. Czyszczenie starych rekordów to osobna zmiana.
- Czas odpowiedzi zależy od serwera pocztowego, bo wysyłka jest synchroniczna.
