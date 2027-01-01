# Propozycja: Newsletter z zapisem i wypisem

## Why

Serwis Poziom Jeden nie ma sposobu na zebranie adresów osób, które chcą dostawać wiadomości o grach. Potrzebny jest zapis i wypis dostępny na każdej stronie.

## What Changes

- Nowy moduł `src/Newsletter` (warstwy Domain, Application, Infrastructure, Presentation) na szynach CQRS.
- Formularz zapisu i prośby o wypis nad stopką każdej strony (komponent `NewsletterBox.js`).
- Zapis z potwierdzeniem mailowym (double opt-in), wypis przez odnośnik z wiadomości.
- Wysyłka przez Symfony Mailer, synchronicznie; lokalnie wiadomości łapie Mailpit w Docker Compose.
- Limit prób na adres IP (`symfony/rate-limiter`).

## Capabilities

- `openspec/specs/newsletter/spec.md`
- `openspec/specs/architektura-cqrs/spec.md`
- `openspec/specs/srodowisko-docker-i-instalator/spec.md`

## Impact

- Nowa tabela `newsletter_subscribers` (migracja).
- Nowa usługa `mailpit` w `compose.yaml` i nowa zależność `symfony/rate-limiter`.
- Wysyłanie samych numerów newslettera nie jest częścią tej zmiany.
