# Poziom Jeden: katalog gier twórców

Szkielet aplikacji webowej w **Symfony 8.2**, **PHP 8.4** i **Symfony UX** (Turbo Frames, Stimulus, React), oparty o **AssetMapper + Importmap**. Nie wymaga Node.js ani bundlera.

## Stack

- **Symfony 8.2** z Twigiem, Doctrine ORM, migracjami i walidatorem
- **Symfony UX Turbo** (`symfony/ux-turbo`): nawigacja Turbo Drive oraz katalog w `<turbo-frame id="games">`
- **Stimulus** (`symfony/stimulus-bundle`): kontroler `filter_form_controller.js` (debounce wyszukiwania, automatyczne wysyłanie formularza przy zmianie filtrów, przywracanie fokusu)
- **AssetMapper + Importmap**: CSS, JavaScript i okładki SVG serwowane lokalnie bez CDN
- **React 19** (`symfony/ux-react`): formularze paneli jako moduły ES z `React.createElement`, bez JSX
- **Symfony Messenger**: szyny CQRS `command.bus` i `query.bus`
- **PostgreSQL 16** w kontenerze Docker (lokalnie dostępny na `127.0.0.1:5433`)
- **PHPUnit** i **Docker Compose + Makefile**

## Instalacja od zera (z pustego katalogu)

Wymagania na komputerze hosta: Docker z wtyczką Compose v2, `make`, `python3` oraz `curl`.

```bash
./install.sh
```

Instalator buduje obraz PHP 8.4-FPM, instaluje Symfony 8.2 przez Composera, instaluje zależności z `composer.lock`, wykonuje migracje, ładuje fixtures (3 konta, 7 typów, 12 gier), uruchamia testy i sprawdza odpowiedź HTTP przez Nginx.
Automatycznie dobiera wolne porty: HTTP zaczynając od `8080` oraz PostgreSQL zaczynając od `5433`. Wybrane porty zapisuje w pliku `.env` (`HTTP_PORT`, `DB_PORT`).

Po instalacji katalog jest dostępny pod adresem: **http://localhost:8080/gry**

## Obsługa przez `make` i `docker compose`

Wszystkie polecenia z poziomu `Makefile` mają odpowiednik w czystym `docker compose`. Możesz używać obu sposobów zamiennie.

```bash
make help          # lista wszystkich targetów Makefile
make up            # = docker compose up -d --wait
make down          # = docker compose down
make ps            # = docker compose ps
make build         # = docker compose build php && docker compose up -d --wait
make logs          # = docker compose logs -f --tail=100
make shell         # = docker compose exec php bash
make test          # przygotowuje bazę testową i uruchamia PHPUnit
make migrate       # = docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction
make fixtures      # ponowne załadowanie fixtures na bazie dev (UWAGA: czyści wszystkie tabele!)
make assets        # = docker compose exec -T php php bin/console asset-map:compile
make lint          # walidacja kontenera DI, Twig, YAML i schematu Doctrine
make cs            # styl kodu (PHP CS Fixer); make cs-fix poprawia pliki
make sniff         # PHP_CodeSniffer
make psalm         # analiza statyczna (Psalm)
make mutation      # testy mutacyjne (Infection), kilka minut
make qa            # wszystkie kontrole, które uruchamia GitHub Actions
make cache         # = docker compose exec -T php php bin/console cache:clear
```

Dodatkowe targety pomocnicze z argumentem `c="..."`:

```bash
make console c="debug:router"
make composer c="require symfony/ux-autocomplete"
```

Jeśli projekt trafi do repozytorium git i zostanie sklonowany bez `vendor/`, przygotowanie środowiska robi `make init`.

## Kontrola jakości i CI

Workflow `.github/workflows/ci.yml` uruchamia się dla pull requestów i pushy do `main`. Ma trzy joby: styl i analizę statyczną, testy PHPUnit oraz testy mutacyjne.

- `psalm-baseline.xml` zawiera błędy Psalma, które istniały przy jego dodaniu. CI blokuje tylko nowe błędy.
- `infection.json5` ustawia minimalny MSI na 70%. Podnieś próg, gdy testy się poprawią.
- Po zmianie `docker/php/Dockerfile` przebuduj obraz (`make build`).

## Konta z fixtures

| E-mail | Hasło | Rola |
| --- | --- | --- |
| `admin@poziomjeden.pl` | `admin12345` | `ROLE_ADMIN` |
| `dev@poziomjeden.pl` | `dev12345` | `ROLE_USER` |
| `dev2@poziomjeden.pl` | `dev12345` | `ROLE_USER` |

Konta służą tylko do pracy lokalnej i testów.

## Trasy

| Trasa | Opis |
| --- | --- |
| `/gry`, `/gry/{slug}` | Katalog i szczegóły gry |
| `/login` | Logowanie (wylogowanie: formularz w nagłówku) |
| `/panel` | Gry zalogowanego twórcy: dodawanie, edycja, usuwanie |
| `/admin` | Wszystkie gry i słownik typów (`ROLE_ADMIN`) |
| `/panel/api/gry` | JSON dla komponentów React |

Komendy konsoli (`make console c="..."`): `app:games:list`, `app:games:create`, `app:games:update`, `app:games:delete`, `app:dictionary:list`.

## Architektura

| Moduł | Zawartość |
| --- | --- |
| `src/Catalog/Game` | Gry: encja, komendy, zapytania, repozytorium, okładki, kontrolery, komendy CLI |
| `src/Catalog/Dictionary` | Słownik typów: encja, komendy, walidator, etykiety, kontroler, komenda CLI |
| `src/Auth` | Użytkownicy i logowanie: encja `User`, repozytorium, `/login`, konta z fixtures |
| `src/Shared` | Szyny `command.bus` i `query.bus` |

W `Game`, `Dictionary` i `Auth` kod dzieli się na warstwy `Domain`, `Application`, `Infrastructure` i `Presentation`. W `Application` każda komenda i każde zapytanie ma własny katalog z handlerem. `Game` może zależeć od `Dictionary` i `Auth`, ale nie odwrotnie.

Zależności są skierowane do wewnątrz. Pilnuje tego `tests/Architecture/LayerDependenciesTest.php`.

Gra ma listę typów (`Game.types`) z wartościami ze słownika i jednego właściciela. Przesłane okładki trafiają do `public/uploads/covers/`.

## Instalator

`install.sh` zawiera kopię plików projektu. Po zmianie w repozytorium wygeneruj go ponownie: `bin/build-installer.sh`.

## Jak działa filtrowanie z Turbo Frames

1. Formularz filtrów, chipy typów, lista wyników i stronicowanie znajdują się wewnątrz jednego `<turbo-frame id="games">`, więc każda zmiana aktualizuje także stan kontrolek formularza.
2. Atrybut `data-turbo-action="advance"` aktualizuje adres w pasku przeglądarki (`?q=...&type=...`), dzięki czemu przyciski Wstecz/Dalej działają zgodnie z oczekiwaniami.
3. Linki do szczegółów gry mają `data-turbo-frame="_top"`, więc otwierają pełną stronę szczegółów poza ramką `games`.
4. Bez JavaScriptu aplikacja nadal działa: formularz GET i klasyczne linki zwracają filtrowane strony HTML.

## OpenSpec — specyfikacja całości systemu (po polsku)

W katalogu `openspec/` znajduje się pełna specyfikacja zachowania tego szkieletu, prowadzona w formacie [OpenSpec](https://github.com/Fission-AI/OpenSpec) (schemat `spec-driven`) i pisana **po polsku**:

| Plik specyfikacji | Zakres |
| --- | --- |
| `openspec/specs/katalog-gier/spec.md` | Widok `/gry`, przekierowanie `/`, karty gier, nawigacja, odmiana liczby wyników, stan pusty |
| `openspec/specs/filtrowanie-i-sortowanie/spec.md` | Wyszukiwanie `q`, filtr `type`, whitelist `sort` (4 opcje), paginacja po 9, chipy, czyszczenie |
| `openspec/specs/szczegoly-gry/spec.md` | Widok `/gry/{slug}`, metadane, tagi, link do sklepu, podobne gry, błąd 404 |
| `openspec/specs/turbo-stimulus-i-assety/spec.md` | Turbo Frame `games`, Stimulus `filter-form` (debounce 350 ms, fokus), Importmap, ciemny CSS |
| `openspec/specs/model-i-dane-gier/spec.md` | Encja `Game`, walidacje, migracje, baza `_test`, 12 gier z fixtures, okładki SVG, testy |
| `openspec/specs/architektura-cqrs/spec.md` | Warstwy, szyny CQRS, komendy CLI |
| `openspec/specs/uwierzytelnianie-i-uzytkownicy/spec.md` | Konta, logowanie, role i uprawnienia |
| `openspec/specs/slownik-i-typy-gier/spec.md` | Słownik i typy gier |
| `openspec/specs/panel-admina-i-formularze-react/spec.md` | Panele, React, API JSON, upload |
| `openspec/specs/srodowisko-docker-i-instalator/spec.md` | Docker Compose, Makefile, `install.sh`, uprawnienia UID/GID, zakaz deployu i Node.js |

Ważne szczegóły:

- **Język**: cała treść jest po polsku; po angielsku pozostają jedynie wymagane przez walidator nagłówki strukturalne (`## Purpose`, `### Requirement:`, `#### Scenario:`), kroki `WHEN`/`THEN` i słowa `SHALL`/`MUST`. Regułę tę wymusza też `openspec/config.yaml`.
- **Skille dla OpenCode**: w `.agents/skills/` znajdują się gotowe skille OpenSpec (`openspec-propose`, `openspec-apply-change` i inne), a szczegółowy opis workflow jest w `AGENTS.md`.
- **Walidacja specyfikacji (opcjonalnie, tylko przy edycji speców)**: aplikacja nie potrzebuje Node.js. Jeśli chcesz sprawdzić spójność plików specyfikacji z komputera z Node.js, uruchom:
  ```bash
  OPENSPEC_TELEMETRY=0 npx -y @fission-ai/openspec@latest validate --all --strict --no-interactive
  ```

## Konfiguracja i rozwiązywanie problemów

- **Zmiana portów**: edytuj `HTTP_PORT` lub `DB_PORT` w pliku `.env`, a następnie uruchom `make up` (lub `docker compose up -d`).
- **Błąd połączenia z bazą z zewnątrz Dockera**: PostgreSQL w kontenerze nasłuchuje na `127.0.0.1:5433` (użytkownik `app`, baza `game_catalog`). Wewnątrz sieci Compose hostem bazy jest `database`, port `5432`.
- **Uprawnienia do `var/`**: kontener PHP uruchamia się z Twoim UID/GID (`USER_ID`, `GROUP_ID` w `.env`), więc pliki cache nie należą do roota.
- **Assety w trybie dev i prod**: w `dev` assety serwuje AssetMapper przez Symfony (fallback Nginx do `index.php`). Przed uruchomieniem w `APP_ENV=prod` wykonaj `make assets` (czyli `asset-map:compile`).
