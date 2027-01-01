## Why

Po zalogowaniu ocena i komentarz kończyły się kodem `403`. Gwiazdki nie pokazywały, jaką ocenę dają.

## What Changes

- Żądania z Reacta wysyłają token CSRF także w ciasteczku.
- Każda gwiazdka ma cyfrę.

## Capabilities

- `oceny-komentarze-i-zgloszenia`

## Impact

Komponenty ocen, komentarzy i zgłoszeń.
