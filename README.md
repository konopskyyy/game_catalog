# Poziom Jeden: katalog gier twórców

Szkielet aplikacji webowej w **Symfony 8.2**, **PHP 8.4** i **Symfony UX** (React), oparty o **AssetMapper + Importmap**. Nie wymaga Node.js ani bundlera.

## Stack

- **Symfony 8.2** z Twigiem (tylko szablony osadzające React), Doctrine ORM, migracjami i walidatorem
- **AssetMapper + Importmap**: CSS, JavaScript i okładki SVG serwowane lokalnie bez CDN
- **React 19** (`symfony/ux-react`): cały interfejs jako moduły ES z `React.createElement`, bez JSX; `symfony/stimulus-bundle` montuje komponenty
- **Stylówka Poziom Jeden**: czysty CSS i lokalne fonty w `assets/`
- **Symfony Messenger**: szyny CQRS `command.bus` i `query.bus`
- **Newsletter**: zapis z potwierdzeniem mailowym i wypis (Symfony Mailer, lokalnie Mailpit pod http://localhost:8026)
- **Konta i dokumenty**: rejestracja z aktywacją mailową, dokumenty prawne w bazie otwierane w popupie, baner zgód cookies z ikonką ustawień, screeny i wideo gier (SeaweedFS, API S3), oceny, komentarze i zgłoszenia gier, blog z plików Markdown, ustawienia analityki i link Patronite
- **PostgreSQL 16** w kontenerze Docker (lokalnie dostępny na `127.0.0.1:5433`)
- **PHPUnit** i **Docker Compose + Makefile**

## Instalacja od zera (z pustego katalogu)

Wymagania na komputerze hosta: Docker z wtyczką Compose v2, `make`, `python3` oraz `curl`.

```bash
./install.sh
```

Instalator buduje obraz PHP 8.4-FPM, instaluje Symfony 8.2 przez Composera, instaluje zależności z `composer.lock`, wykonuje migracje, ładuje fixtures (3 konta, 7 typów, 12 gier, 3 dokumenty prawne), uruchamia testy i sprawdza odpowiedź HTTP przez Nginx.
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
make composer c="recreate-db"   # kasuje bazę dev i stawia ją od nowa z fixtures (UWAGA: usuwa wszystkie dane)
make composer c="require symfony/ux-autocomplete"
```

Jeśli projekt trafi do repozytorium git i zostanie sklonowany bez `vendor/`, przygotowanie środowiska robi `make init`.

## Kontrola jakości i CI

Workflow `.github/workflows/ci.yml` uruchamia się dla pull requestów i pushy do `main`. Ma cztery joby: styl i analizę statyczną, migracje z fixtures na pustej bazie, testy PHPUnit oraz testy mutacyjne.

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
| `/login`, `/rejestracja` | Logowanie i rejestracja konta (wylogowanie: formularz w nagłówku) |
| `/rejestracja/aktywacja/{token}` | Potwierdzenie aktywacji konta z odnośnika w mailu |
| `/dokumenty/{slug}` | Bezpośrednia strona dokumentu prawnego; z interfejsu dokumenty otwierają się też w popupie |
| `/blog`, `/blog/{slug}` | Lista wpisów i pojedynczy artykuł z `content/blog/*.md` |
| `/panel` | Gry zalogowanego twórcy: dodawanie, edycja, usuwanie |
| `/admin` | Wszystkie gry, słownik typów i ustawienia analityki (`ROLE_ADMIN`) |
| `/admin/ustawienia` | Zapis ustawień analityki, integracji i linku Patronite (`ROLE_ADMIN`) |
| `/panel/api/gry` | JSON dla komponentów React |
| `/newsletter`, `/newsletter/wypisz` | JSON: zapis i prośba o wypis (limit 5 prób na 15 minut) |
| `/newsletter/potwierdz/{token}`, `/newsletter/wypisz/{token}` | Strony z odnośników w mailach |

Komendy konsoli (`make console c="..."`): `app:games:list`, `app:games:create`, `app:games:update`, `app:games:delete`, `app:dictionary:list`.

## Architektura

| Moduł | Zawartość |
| --- | --- |
| `src/Catalog/Game` | Gry: encja, komendy, zapytania, repozytorium, okładki, kontrolery, komendy CLI |
| `src/Catalog/Dictionary` | Słownik typów: encja, komendy, walidator, etykiety, kontroler, komenda CLI |
| `src/Auth` | Użytkownicy, rejestracja, aktywacja i logowanie: encja `User`, repozytorium, `/login`, `/rejestracja` |
| `src/Legal` | Dokumenty prawne w bazie, strony `/dokumenty/{slug}` i dane do popupów |
| `src/Blog` | Artykuły z plików `content/blog/*.md` i strony `/blog` |
| `src/Settings` | Ustawienia analityki i integracji, bezpieczne skrypty po zgodzie cookies i link Patronite |
| `src/Newsletter` | Zapisy na newsletter: encja `Subscriber`, komendy, maile |
| `src/Shared` | Szyny `command.bus` i `query.bus` oraz wspólne porty |

W każdym module kod dzieli się na potrzebne mu warstwy `Domain`, `Application`, `Infrastructure` i `Presentation`. W `Application` każda komenda i każde zapytanie ma własny katalog z handlerem. `Game` może zależeć od `Dictionary` i `Auth`, a pozostałe moduły biznesowe korzystają z portów w `Shared` zamiast zależeć od siebie nawzajem.

Zależności są skierowane do wewnątrz. Pilnuje tego `tests/Architecture/LayerDependenciesTest.php`.

Gra ma listę typów (`Game.types`) z wartościami ze słownika i jednego właściciela. Przesłane okładki trafiają do `public/uploads/covers/`.

## Instalator

`install.sh` zawiera kopię plików projektu. Po zmianie w repozytorium wygeneruj go ponownie: `bin/build-installer.sh`.

## Jak działa interfejs

1. Każda strona to szablon `templates/app.html.twig`, który montuje jeden komponent React z `assets/react/controllers/` i przekazuje mu dane oraz gotowe adresy.
2. Filtry katalogu to formularz GET, a chipy i paginacja to zwykłe odnośniki, więc adres w przeglądarce opisuje widok.
3. Nie ma renderowania po stronie serwera: bez JavaScriptu strona pokazuje tylko komunikat z `<noscript>`.
4. Dokumenty prawne otwierają się w popupie z poziomu stopki, rejestracji i banera cookies. Baner zgód zapisuje wybór w `localStorage`, a skrypty GA4, GTM, Hotjar, Clarity i Meta Pixel ładują się dopiero po zgodzie na odpowiednią kategorię. Ustawienia cookies można ponownie otworzyć z stopki.

## OpenSpec — specyfikacja całości systemu (po polsku)

W katalogu `openspec/` znajduje się pełna specyfikacja zachowania tego szkieletu, prowadzona w formacie [OpenSpec](https://github.com/Fission-AI/OpenSpec) (schemat `spec-driven`) i pisana **po polsku**:

| Plik specyfikacji | Zakres |
| --- | --- |
| `openspec/specs/newsletter/spec.md` | Zapis, potwierdzenie, wypis, ochrona przed nadużyciami |
| `openspec/specs/dokumenty-prawne/spec.md` | Dokumenty prawne z bazy, popup, stopka i odnośnik przy rejestracji |
| `openspec/specs/blog/spec.md` | Artykuły z plików Markdown i dyskretny odnośnik w stopce |
| `openspec/specs/ustawienia-analityki-i-integracje/spec.md` | Ustawienia analityki, GTM, Meta Pixel, zgody cookies, integracje i Patronite |
| `openspec/specs/katalog-gier/spec.md` | Widok `/gry`, przekierowanie `/`, karty gier, nawigacja, odmiana liczby wyników, stan pusty |
| `openspec/specs/filtrowanie-i-sortowanie/spec.md` | Wyszukiwanie `q`, filtr `type`, whitelist `sort` (4 opcje), paginacja po 9, chipy, czyszczenie |
| `openspec/specs/szczegoly-gry/spec.md` | Widok `/gry/{slug}`, metadane, tagi, link do sklepu, podobne gry, błąd 404 |
| `openspec/specs/turbo-stimulus-i-assety/spec.md` | Komponenty React, debounce i fokus wyszukiwarki, Importmap, stylówka Poziom Jeden |
| `openspec/specs/model-i-dane-gier/spec.md` | Encja `Game`, walidacje, migracje, baza `_test`, 12 gier z fixtures, okładki SVG, testy |
| `openspec/specs/architektura-cqrs/spec.md` | Moduły, warstwy, szyny CQRS, komendy CLI |
| `openspec/specs/uwierzytelnianie-i-uzytkownicy/spec.md` | Konta, rejestracja, aktywacja, logowanie, role i uprawnienia |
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
