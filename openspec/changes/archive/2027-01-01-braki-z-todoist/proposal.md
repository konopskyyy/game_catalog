## Why

Na liście Todoist zostały tłumaczenia typów gier, middleware walidacji i magazyn S3 na screeny i wideo. Ustawienia cookies można otworzyć tylko ze stopki.

## What Changes

- Polska nazwa typu gry jest polem `label` w słowniku.
- Reguły wymagające bazy są w walidatorach obok handlerów.
- Gra ma screeny i wideo w magazynie zgodnym z S3.
- Ikonka z boku strony otwiera ustawienia cookies.

## Capabilities

- `slownik-i-typy-gier`
- `architektura-cqrs`
- `model-i-dane-gier`
- `ustawienia-analityki-i-integracje`
- `srodowisko-docker-i-instalator`

## Impact

Usługa `s3` w `compose.yaml`, pakiet `async-aws/s3`, tabela `game_media`, kolumna `dictionary_entries.label`.
