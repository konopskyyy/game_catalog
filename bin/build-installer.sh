#!/usr/bin/env bash
#
# Regenerates install.sh from the files of the repository.
# Run it from anywhere after changing the project: bin/build-installer.sh

set -euo pipefail

cd "$(dirname "$(readlink -f "$0")")/.."

# Written in two parts, so that this file can be embedded as text.
DELIMITER='__KONIEC''_PLIKU__'

# True when a heredoc restores the file byte for byte.
fits_heredoc() {
    [[ -s $1 && $(tail -c1 "$1" | wc -l) -eq 1 ]] &&
        [[ $(tr -d '\0' < "$1" | wc -c) -eq $(wc -c < "$1") ]] &&
        iconv -f UTF-8 -t UTF-8 "$1" > /dev/null 2>&1 &&
        ! grep -qF "$DELIMITER" "$1"
}

block() {
    local name=$1 quote="'\''" target
    target="'${name//\'/$quote}'"

    printf 'mkdir -p "$(dirname %s)"\n' "$target"
    if fits_heredoc "$name"; then
        printf "cat > %s <<'%s'\n" "$target" "$DELIMITER"
        cat -- "$name"
    else
        printf "base64 -d > %s <<'%s'\n" "$target" "$DELIMITER"
        base64 -- "$name"
    fi
    printf '%s\n' "$DELIMITER"
    if [[ -x $name ]]; then
        printf 'chmod +x %s\n' "$target"
    fi
}

header() {
    cat <<'END_OF_HEADER'
#!/usr/bin/env bash
#
# install.sh — instalator katalogu gier Poziom Jeden (Symfony 8.2 + Symfony UX + PostgreSQL 16).
#
# Uruchom w PUSTYM katalogu (albo w katalogu zawierającym tylko ten skrypt):
#   ./install.sh
#
# Wymagania na maszynie lokalnej: Docker + Docker Compose v2, bash, python3 i curl.
# PHP, Composer i baza działają w kontenerach. Node.js nie jest potrzebny.
#
# Plik jest generowany przez bin/build-installer.sh. Nie edytuj go ręcznie.

set -euo pipefail

info()  { printf '==> %s\n' "$*"; }
ok()    { printf ' OK %s\n' "$*"; }
fail()  { printf ' BŁĄD %s\n' "$*" >&2; exit 1; }

cd "$(dirname "$(readlink -f "$0")")"

[[ -f composer.json ]] && fail "W katalogu istnieje już composer.json. Uruchom install.sh w pustym katalogu."
command -v docker >/dev/null 2>&1 || fail "Brak polecenia 'docker'. Zainstaluj Docker Engine / Docker Desktop."
docker compose version >/dev/null 2>&1 || fail "Brak wtyczki 'docker compose' (Compose v2)."
docker info >/dev/null 2>&1 || fail "Docker nie odpowiada albo bieżący użytkownik nie ma do niego uprawnień (grupa 'docker')."
command -v python3 >/dev/null 2>&1 || fail "Do znalezienia wolnych portów wymagany jest python3."
command -v curl >/dev/null 2>&1 || fail "Do sprawdzenia aplikacji wymagany jest curl."

find_free_port() {
    python3 - "$1" <<'PY'
import socket, sys
port = int(sys.argv[1])
while port < 65535:
    with socket.socket(socket.AF_INET, socket.SOCK_STREAM) as s:
        s.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1)
        try:
            s.bind(("127.0.0.1", port))
            print(port)
            break
        except OSError:
            port += 1
PY
}

USER_ID="$(id -u)"
GROUP_ID="$(id -g)"
export USER_ID GROUP_ID
export HTTP_PORT="${HTTP_PORT:-$(find_free_port 8080)}"
export DB_PORT="${DB_PORT:-$(find_free_port 5433)}"
export MAILPIT_PORT="${MAILPIT_PORT:-$(find_free_port 8026)}"

info "Tworzenie plików projektu..."
END_OF_HEADER
}

footer() {
    cat <<'END_OF_FOOTER'

set_env() { # plik, nazwa, wartość
    if grep -q "^$2=" "$1"; then
        sed -i "s|^$2=.*|$2=$3|" "$1"
    else
        printf '%s=%s\n' "$2" "$3" >> "$1"
    fi
}
new_secret() { python3 -c 'import secrets; print(secrets.token_hex(16))'; }

set_env .env HTTP_PORT "$HTTP_PORT"
set_env .env DB_PORT "$DB_PORT"
set_env .env MAILPIT_PORT "$MAILPIT_PORT"
set_env .env USER_ID "$USER_ID"
set_env .env GROUP_ID "$GROUP_ID"
sed -i "s|@127.0.0.1:[0-9]*/|@127.0.0.1:${DB_PORT}/|" .env
for file in .env .env.dev; do
    if grep -q '^APP_SECRET=' "$file"; then set_env "$file" APP_SECRET "$(new_secret)"; fi
done

info "Budowanie obrazu PHP 8.4..."
docker compose build php

info "Instalowanie zależności z composer.lock..."
docker compose run --rm --no-deps php composer install --no-interaction --no-progress

info "Uruchamianie kontenerów..."
docker compose up -d --wait

CONSOLE=(docker compose exec -T php php bin/console)
"${CONSOLE[@]}" importmap:install --no-interaction

info "Migracje i fixtures w bazach dev i test..."
for env in dev test; do
    "${CONSOLE[@]}" doctrine:database:create --env="$env" --if-not-exists --no-interaction
    "${CONSOLE[@]}" doctrine:migrations:migrate --env="$env" --no-interaction
    "${CONSOLE[@]}" doctrine:fixtures:load --env="$env" --no-interaction --purge-with-truncate
done

info "Walidacja schematu, kontenera, szablonów i YAML..."
"${CONSOLE[@]}" doctrine:schema:validate
"${CONSOLE[@]}" lint:container
"${CONSOLE[@]}" lint:twig templates
"${CONSOLE[@]}" lint:yaml config

info "Testy PHPUnit..."
docker compose exec -T php env APP_ENV=test php bin/phpunit

info "Sprawdzanie odpowiedzi HTTP..."
status="$(curl -s -o /dev/null -w '%{http_code}' --retry 10 --retry-delay 1 --retry-all-errors "http://localhost:${HTTP_PORT}/gry")"
[[ "$status" == 200 ]] || fail "Strona /gry zwróciła kod $status."

ok "Gotowe: http://localhost:${HTTP_PORT}/gry"
ok "Konta testowe opisuje README.md."
END_OF_FOOTER
}

project_files() {
    git ls-files -z --cached --others --exclude-standard | LC_ALL=C sort -zu
}

{
    header
    while IFS= read -r -d '' name; do
        # install.sh cannot hold itself. The two files under config/ are rebuilt
        # with the container, and the history of changes is not needed to run
        # the project.
        case $name in
            install.sh | config/reference.php | config/schema.json | openspec/changes/archive/2*) continue ;;
        esac
        if [[ -f $name ]]; then
            block "$name"
        fi
    done < <(project_files)
    footer
} > install.sh
chmod +x install.sh
