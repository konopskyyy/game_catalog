# IndieShelf: szkielet katalogu gier indie

Szkielet aplikacji webowej w **Symfony 8.2**, **PHP 8.4** i **Symfony UX** (Turbo Frames + Stimulus), oparty o **AssetMapper + Importmap**. Nie wymaga Node.js ani bundlera.

## Stack

- **Symfony 8.2** z Twigiem, Doctrine ORM, migracjami i walidatorem
- **Symfony UX Turbo** (`symfony/ux-turbo`): nawigacja Turbo Drive oraz katalog w `<turbo-frame id="games">`
- **Stimulus** (`symfony/stimulus-bundle`): kontroler `filter_form_controller.js` (debounce wyszukiwania, automatyczne wysyłanie formularza przy zmianie filtrów, przywracanie fokusu)
- **AssetMapper + Importmap**: CSS, JavaScript i okładki SVG serwowane lokalnie bez CDN
- **PostgreSQL 16** w kontenerze Docker (lokalnie dostępny na `127.0.0.1:5433`)
- **PHPUnit** i **Docker Compose + Makefile**

## Instalacja od zera (z pustego katalogu)

Wymagania na komputerze hosta: Docker z wtyczką Compose v2, `make`, `python3` oraz `curl`.

```bash
./install.sh
```

Instalator buduje obraz PHP 8.4-FPM, instaluje Symfony 8.2 przez Composera, tworzy migrację, ładuje fixtures (12 gier indie), uruchamia testy i sprawdza odpowiedź HTTP przez Nginx.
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
make fixtures      # ponowne załadowanie 12 gier na bazie dev (UWAGA: czyści tabelę games!)
make assets        # = docker compose exec -T php php bin/console asset-map:compile
make lint          # walidacja kontenera DI, Twig, YAML i schematu Doctrine
make cache         # = docker compose exec -T php php bin/console cache:clear
```

Dodatkowe targety pomocnicze z argumentem `c="..."`:

```bash
make console c="debug:router"
make composer c="require symfony/ux-autocomplete"
```

Jeśli projekt trafi do repozytorium git i zostanie sklonowany bez `vendor/`, przygotowanie środowiska robi `make init`.

## Struktura aplikacji

| Ścieżka | Opis |
| --- | --- |
| `src/Entity/Game.php` | Encja gry: tytuł, slug, opis, tagline, twórca, gatunek, tagi (JSON), data premiery, okładka, link do sklepu, flaga polecana |
| `src/Repository/GameRepository.php` | Wyszukiwanie tekstowe, filtr gatunku, whitelistowa lista sortowań, stronicowanie, podobne gry |
| `src/Controller/GameController.php` | Trasy `/` (przekierowanie), `/gry` (katalog) oraz `/gry/{slug}` (szczegóły) |
| `templates/game/index.html.twig` | Widok katalogu w `<turbo-frame id="games" data-turbo-action="advance">` |
| `templates/game/show.html.twig` | Widok szczegółów gry (pełna strona; linki z karty mają `data-turbo-frame="_top"`) |
| `assets/controllers/filter_form_controller.js` | Kontroler Stimulus obsługujący filtrowanie formularza |
| `assets/styles/app.css` | Ciemny motyw w czystym CSS (zmienne CSS, CSS Grid, responsywność) |
| `assets/images/covers/` | Lokalne ilustracje SVG okładek (12 plików) |
| `migrations/` | Migracje Doctrine wygenerowane z metadanych ORM |
| `tests/Controller/GameControllerTest.php` | Testy funkcjonalne listy, filtrów, paginacji i szczegółów |

## Jak działa filtrowanie z Turbo Frames

1. Formularz filtrów, chipy gatunków, lista wyników i stronicowanie znajdują się wewnątrz jednego `<turbo-frame id="games">`, więc każda zmiana aktualizuje także stan kontrolek formularza.
2. Atrybut `data-turbo-action="advance"` aktualizuje adres w pasku przeglądarki (`?q=...&genre=...`), dzięki czemu przyciski Wstecz/Dalej działają zgodnie z oczekiwaniami.
3. Linki do szczegółów gry mają `data-turbo-frame="_top"`, więc otwierają pełną stronę szczegółów poza ramką `games`.
4. Bez JavaScriptu aplikacja nadal działa: formularz GET i klasyczne linki zwracają filtrowane strony HTML.

## OpenSpec — specyfikacja całości systemu (po polsku)

W katalogu `openspec/` znajduje się pełna specyfikacja zachowania tego szkieletu, prowadzona w formacie [OpenSpec](https://github.com/Fission-AI/OpenSpec) (schemat `spec-driven`) i pisana **po polsku**:

| Plik specyfikacji | Zakres |
| --- | --- |
| `openspec/specs/katalog-gier/spec.md` | Widok `/gry`, przekierowanie `/`, karty gier, nawigacja, odmiana liczby wyników, stan pusty |
| `openspec/specs/filtrowanie-i-sortowanie/spec.md` | Wyszukiwanie `q`, filtr `genre`, whitelist `sort` (4 opcje), paginacja po 9, chipy, czyszczenie |
| `openspec/specs/szczegoly-gry/spec.md` | Widok `/gry/{slug}`, metadane, tagi, link do sklepu, podobne gry, błąd 404 |
| `openspec/specs/turbo-stimulus-i-assety/spec.md` | Turbo Frame `games`, Stimulus `filter-form` (debounce 350 ms, fokus), Importmap, ciemny CSS |
| `openspec/specs/model-i-dane-gier/spec.md` | Encja `Game`, walidacje, migracje, baza `_test`, 12 gier z fixtures, okładki SVG, testy |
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
