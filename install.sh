#!/usr/bin/env bash
#
# install.sh — instalator szkieletu katalogu gier indie (Symfony 8.2 + Symfony UX + PostgreSQL 16).
#
# Uruchom w PUSTYM katalogu (albo w katalogu zawierającym tylko ten skrypt):
#   ./install.sh
#
# Wymagania na maszynie lokalnej: Docker + Docker Compose v2, bash.
# Cała reszta (PHP 8.4, Composer, rozszerzenia, baza) działa w kontenerach.
#

set -Eeuo pipefail

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$PROJECT_DIR"

c_green='\033[0;32m'
c_yellow='\033[1;33m'
c_red='\033[0;31m'
c_cyan='\033[0;36m'
c_reset='\033[0m'

info()  { printf "${c_cyan}==>${c_reset} %s\n" "$*"; }
ok()    { printf "${c_green} OK ${c_reset}%s\n" "$*"; }
warn()  { printf "${c_yellow} !! ${c_reset}%s\n" "$*"; }
fail()  { printf "${c_red} BŁĄD ${c_reset}%s\n" "$*" >&2; exit 1; }

TMP_DIR=""
CACHE_TMP=""
cleanup() {
    if [[ -n "${TMP_DIR}" && -d "${TMP_DIR}" ]]; then
        rm -rf "${TMP_DIR}"
    fi
    if [[ -n "${CACHE_TMP}" && -d "${CACHE_TMP}" ]]; then
        rm -rf "${CACHE_TMP}"
    fi
}
trap cleanup EXIT

if [[ -f composer.json ]]; then
    fail "W katalogu istnieje już composer.json. Uruchom install.sh w pustym katalogu."
fi

command -v docker >/dev/null 2>&1 || fail "Brak polecenia 'docker'. Zainstaluj Docker Engine / Docker Desktop."
docker compose version >/dev/null 2>&1 || fail "Brak wtyczki 'docker compose' (Compose v2)."
docker info >/dev/null 2>&1 || fail "Docker nie odpowiada albo bieżący użytkownik nie ma do niego uprawnień (grupa 'docker')."

command -v python3 >/dev/null 2>&1 || fail "Do znalezienia wolnych portów wymagany jest python3."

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

export USER_ID="$(id -u)"
export GROUP_ID="$(id -g)"
export HTTP_PORT="${HTTP_PORT:-$(find_free_port 8080)}"
export DB_PORT="${DB_PORT:-$(find_free_port 5433)}"
export COMPOSE_PROJECT_NAME="${COMPOSE_PROJECT_NAME:-game_catalog}"

POSTGRES_DB="game_catalog"
POSTGRES_USER="app"
POSTGRES_PASSWORD="local_dev_password"

# -----------------------------------------------------------------------------
# 1. Pliki Docker / Compose / Nginx
# -----------------------------------------------------------------------------
write_docker_files() {
    mkdir -p docker/php docker/nginx

    cat > docker/php/Dockerfile <<'EOF'
FROM php:8.4-fpm

ARG USER_ID=1000
ARG GROUP_ID=1000

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_MEMORY_LIMIT=-1

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        unzip \
        curl \
        libpq-dev \
        libicu-dev \
        libonig-dev \
        libzip-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && JOBS="$(nproc)" && if [ "$JOBS" -gt 4 ]; then JOBS=4; fi \
    && docker-php-ext-install -j"$JOBS" pdo_pgsql mbstring intl zip gd exif pcntl opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Workers PHP-FPM działają jako www-data z UID/GID użytkownika hosta —
# pliki w ./var (cache, logi, sesje) nie należą do roota.
RUN groupmod -o -g "${GROUP_ID}" www-data \
    && usermod -o -u "${USER_ID}" -g "${GROUP_ID}" www-data \
    && mkdir -p /app/var \
    && chown -R www-data:www-data /app

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/zz-pool.conf /usr/local/etc/php-fpm.d/zz-app-pool.conf

WORKDIR /app

EXPOSE 9000

CMD ["php-fpm"]
EOF

    cat > docker/php/php.ini <<'EOF'
memory_limit = 512M
max_execution_time = 60
upload_max_filesize = 20M
post_max_size = 20M
date.timezone = Europe/Warsaw
expose_php = 0

opcache.enable = 1
opcache.validate_timestamps = 1
opcache.revalidate_freq = 0
opcache.memory_consumption = 128
EOF

    cat > docker/php/zz-pool.conf <<'EOF'
[www]
listen = 0.0.0.0:9000
pm = dynamic
pm.max_children = 10
pm.start_servers = 2
pm.min_spare_servers = 2
pm.max_spare_servers = 4
catch_workers_output = yes
EOF

    cat > docker/nginx/default.conf <<'EOF'
server {
    listen 80 default_server;
    server_name _;

    root /app/public;
    index index.php;

    client_max_body_size 20M;

    gzip on;
    gzip_types text/plain text/css application/javascript application/json image/svg+xml;

    location / {
        try_files $uri $uri/ /index.php$is_args$args;
    }

    location ~ ^/index\.php(/|$) {
        include fastcgi.conf;
        resolver 127.0.0.11 valid=10s ipv6=off;
        set $php_fpm_upstream php:9000;
        fastcgi_pass $php_fpm_upstream;
        fastcgi_split_path_info ^((?U).+\.php)(/.*)$;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $document_root;
        fastcgi_read_timeout 120;
        internal;
    }

    location ~ \.php$ {
        return 404;
    }

    location ~ /\. {
        deny all;
        access_log off;
        log_not_found off;
    }

    location ~* \.(?:css|js|svg|png|jpg|jpeg|gif|ico|woff2?)$ {
        expires 1h;
        access_log off;
        try_files $uri /index.php$is_args$args;
    }
}
EOF

    cat > compose.yaml <<EOF
name: ${COMPOSE_PROJECT_NAME}

services:
  php:
    build:
      context: .
      dockerfile: docker/php/Dockerfile
      args:
        USER_ID: \${USER_ID:-1000}
        GROUP_ID: \${GROUP_ID:-1000}
    user: "\${USER_ID:-${USER_ID}}:\${GROUP_ID:-${GROUP_ID}}"
    working_dir: /app
    volumes:
      - .:/app
    environment:
      # APP_ENV celowo nie jest tu ustawiane na sztywno: pochodzi z .env (dev) lub .env.test (test),
      # ponieważ Dotenv nie nadpisuje zmiennych środowiskowych już obecnych w kontenerze.
      HOME: /tmp
      COMPOSER_HOME: /tmp/.composer
      COMPOSER_CACHE_DIR: /tmp/.composer/cache
      COMPOSER_ALLOW_SUPERUSER: "1"
      DATABASE_URL: "postgresql://${POSTGRES_USER}:${POSTGRES_PASSWORD}@database:5432/${POSTGRES_DB}?serverVersion=16&charset=utf8"
    depends_on:
      database:
        condition: service_healthy

  nginx:
    image: nginx:1.27-alpine
    ports:
      - "\${HTTP_PORT:-${HTTP_PORT}}:80"
    volumes:
      - .:/app:ro
      - ./docker/nginx/default.conf:/etc/nginx/conf.d/default.conf:ro
    depends_on:
      - php

  database:
    image: postgres:16-alpine
    environment:
      POSTGRES_DB: ${POSTGRES_DB}
      POSTGRES_USER: ${POSTGRES_USER}
      POSTGRES_PASSWORD: ${POSTGRES_PASSWORD}
      POSTGRES_INITDB_ARGS: "--auth-host=scram-sha-256"
    ports:
      - "127.0.0.1:\${DB_PORT:-${DB_PORT}}:5432"
    volumes:
      - database_data:/var/lib/postgresql/data
    healthcheck:
      test: ["CMD", "pg_isready", "-U", "${POSTGRES_USER}", "-d", "${POSTGRES_DB}"]
      interval: 5s
      timeout: 5s
      retries: 12

volumes:
  database_data:
EOF
}

info "Tworzenie konfiguracji Docker (PHP 8.4-FPM, Nginx, PostgreSQL 16)..."
write_docker_files

# Zapamiętaj wybrane porty w .env (Compose czyta .env, Symfony ignoruje dodatkowe klucze).
cat > .env <<EOF
# Nadpisania lokalne dla Docker Compose (plik .env jest nadpisywany przez composer create-project,
# dlatego po utworzeniu projektu zaktualizujemy też DATABASE_URL).
HTTP_PORT=${HTTP_PORT}
DB_PORT=${DB_PORT}
EOF

# -----------------------------------------------------------------------------
# 2. Obraz PHP 8.4 + projekt Symfony 8.2 w tymczasowym katalogu
# -----------------------------------------------------------------------------
PHP_IMAGE="${COMPOSE_PROJECT_NAME}-php"

info "Budowanie obrazu PHP 8.4 (instalacja rozszerzeń może chwilę potrwać przy pierwszym razie)..."
BUILD_LOG="$(mktemp)"
if ! docker compose build php >"${BUILD_LOG}" 2>&1; then
    tail -n 60 "${BUILD_LOG}"
    rm -f "${BUILD_LOG}"
    fail "Budowanie obrazu PHP nie powiodło się."
fi
rm -f "${BUILD_LOG}"
ok "Obraz PHP 8.4 zbudowany."

PHP_RUN=(
    docker run --rm
    --user "${USER_ID}:${GROUP_ID}"
    -e HOME=/tmp
    -e COMPOSER_HOME=/tmp/composer-home
    -e COMPOSER_ALLOW_SUPERUSER=1
    -e COMPOSER_MEMORY_LIMIT=-1
    -e COMPOSER_NO_INTERACTION=1
    -e SYMFONY_ALLOW_CONTRIB=1
)

info "Tworzenie projektu symfony/skeleton (8.2.*) w kontenerze PHP 8.4..."
TMP_DIR="$(mktemp -d /tmp/symfony-game-catalog.XXXXXX)"
CACHE_TMP="$(mktemp -d /tmp/composer-cache.XXXXXX)"
PHP_RUN+=(-v "${CACHE_TMP}:/composer-cache" -e COMPOSER_CACHE_DIR=/composer-cache)

"${PHP_RUN[@]}" -v "${TMP_DIR}:/build" -w /build "${PHP_IMAGE}" \
    composer create-project symfony/skeleton . "8.2.*" --no-interaction --no-progress

if [[ ! -f "${TMP_DIR}/composer.json" ]]; then
    fail "composer create-project nie utworzył composer.json."
fi

"${PHP_RUN[@]}" -v "${TMP_DIR}:/build" -w /build "${PHP_IMAGE}" \
    composer config extra.symfony.allow-contrib true --no-interaction

# Upewnij się, że pakiety z flex-require szkieletu są zainstalowane.
"${PHP_RUN[@]}" -v "${TMP_DIR}:/build" -w /build "${PHP_IMAGE}" \
    composer update --no-interaction --no-progress --no-scripts

info "Instalowanie webapp-pack (Twig, Form, Security, ORM, Messenger, Validator, UX Turbo, Stimulus, AssetMapper)..."
"${PHP_RUN[@]}" -v "${TMP_DIR}:/build" -w /build "${PHP_IMAGE}" \
    composer require symfony/webapp-pack --no-interaction --no-progress

info "Instalowanie doctrine/doctrine-fixtures-bundle (dev)..."
"${PHP_RUN[@]}" -v "${TMP_DIR}:/build" -w /build "${PHP_IMAGE}" \
    composer require --dev doctrine/doctrine-fixtures-bundle --no-interaction --no-progress

# Przenosimy wygenerowany projekt do katalogu docelowego (poza katalogiem tymczasowym!).
info "Przenoszenie projektu do ${PROJECT_DIR}..."
ORIG_DIR_MODE="$(stat -c '%a' "${PROJECT_DIR}" 2>/dev/null || echo 755)"
cp -a "${TMP_DIR}/." "${PROJECT_DIR}/"
chmod "${ORIG_DIR_MODE}" "${PROJECT_DIR}"
rm -rf "${TMP_DIR}"
TMP_DIR=""

# Usuwamy pliki Compose i override wygenerowane przez receptury Flex: mamy własne, spójne.
rm -f compose.override.yaml compose.override.yml \
    docker-compose.yml docker-compose.yaml \
    docker-compose.override.yml docker-compose.override.yaml \
    Dockerfile

# Odtwarzamy naszą kanoniczną konfigurację Docker i .env.
write_docker_files

# Uzupełnij .gitignore o nasze wpisy (nie kasując wpisów dodanych przez receptury Flex).
touch .gitignore
for entry in "/vendor/" "/var/" "/public/bundles/" "/public/assets/" "/assets/vendor/" "/.env.local" "/.env.local.php" "/.env.*.local" "/.phpunit.cache/"; do
    grep -qxF "$entry" .gitignore || printf '%s\n' "$entry" >> .gitignore
done

# Ustaw sensowny domyślny DATABASE_URL w .env (używany poza Compose, np. z linii poleceń na hoście).
if grep -q '^DATABASE_URL=' .env; then
    sed -i "s|^DATABASE_URL=.*|DATABASE_URL=\"postgresql://${POSTGRES_USER}:${POSTGRES_PASSWORD}@127.0.0.1:${DB_PORT}/${POSTGRES_DB}?serverVersion=16\&charset=utf8\"|" .env
else
    printf '\nDATABASE_URL="postgresql://%s:%s@127.0.0.1:%s/%s?serverVersion=16&charset=utf8"\n' \
        "$POSTGRES_USER" "$POSTGRES_PASSWORD" "$DB_PORT" "$POSTGRES_DB" >> .env
fi
APP_SECRET_VALUE="$(python3 -c 'import secrets; print(secrets.token_hex(16))')"
if grep -q '^APP_SECRET=' .env; then
    sed -i "s|^APP_SECRET=.*|APP_SECRET=${APP_SECRET_VALUE}|" .env
else
    printf '\nAPP_SECRET=%s\n' "${APP_SECRET_VALUE}" >> .env
fi
printf '\n# Porty i UID lokalnego Docker Compose (czytane przez docker compose)\nHTTP_PORT=%s\nDB_PORT=%s\nUSER_ID=%s\nGROUP_ID=%s\n' "$HTTP_PORT" "$DB_PORT" "$USER_ID" "$GROUP_ID" >> .env

# Migracje w klasycznym katalogu migrations/ z przestrzenią nazw App\Migrations.
mkdir -p migrations
cat > config/packages/doctrine_migrations.yaml <<'EOF'
doctrine_migrations:
    migrations_paths:
        'App\Migrations': '%kernel.project_dir%/migrations'
    enable_profiler: false
    enable_service_migrations: true
EOF
rm -rf src/Migrations

# Doctrine ORM — jawny server_version 16 (spójny lokalnie i docelowo dla Postgresa 16).
cat > config/packages/doctrine.yaml <<'EOF'
doctrine:
    dbal:
        url: '%env(resolve:DATABASE_URL)%'
        server_version: '16'
        profiling_collect_backtrace: '%kernel.debug%'
    orm:
        validate_xml_mapping: true
        naming_strategy: doctrine.orm.naming_strategy.underscore
        auto_mapping: true
        mappings:
            App:
                is_bundle: false
                type: attribute
                dir: '%kernel.project_dir%/src/Entity'
                prefix: 'App\Entity'
                alias: App

when@test:
    doctrine:
        dbal:
            dbname_suffix: '_test'
EOF

# config/bundles.php oraz config/packages/framework.yaml pozostają takie, jak ustawiły receptury Flex
# (Symfony 8.2 dołącza m.in. AssetMapperBundle i ValidationBundle automatycznie przez #[RequiredBundle]).

# Upewnij się, że importmap.php ma Turbo, Stimulus i loader StimulusBundle.
ensure_importmap() {
    "${PHP_RUN[@]}" -v "${PROJECT_DIR}:/app" -w /app "${PHP_IMAGE}" php -r '
$map = include "importmap.php";
exit(isset($map["@hotwired/turbo"], $map["@hotwired/stimulus"], $map["@symfony/stimulus-bundle"]) ? 0 : 1);
'
}

# Uruchom tymczasowy kontener startowy do komend Symfony (bin/console) — przed podniesieniem pełnego stacku.
info "Instalowanie pakietów JS (importmap:install — lokalne pliki w assets/vendor/)..."
docker compose run --rm php php bin/console importmap:install --no-interaction || true

if ! ensure_importmap; then
    warn "Uzupełniam brakujące wpisy w importmap.php ręcznie..."
    docker compose run --rm php php bin/console importmap:require "@hotwired/turbo" "@hotwired/stimulus" --no-interaction || true
    docker compose run --rm php php bin/console importmap:require "@symfony/stimulus-bundle" --path=vendor/symfony/stimulus-bundle/assets/dist/loader.js --no-interaction || true
fi

docker compose run --rm php php bin/console importmap:install --no-interaction

# -----------------------------------------------------------------------------
# 3. Kod aplikacji: katalog gier indie
# -----------------------------------------------------------------------------
info "Generowanie encji, repozytorium, kontrolera, fixtures, szablonów i styli..."

mkdir -p src/Entity src/Repository src/DataFixtures src/Controller \
    templates/game assets/styles assets/controllers assets/images/covers tests/Controller

cat > src/Entity/Game.php <<'EOF'
<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\GameRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: GameRepository::class)]
#[ORM\Table(name: 'games')]
#[ORM\Index(name: 'idx_game_genre', columns: ['genre'])]
#[UniqueEntity(fields: ['slug'], message: 'Gra o tym adresie URL (slug) już istnieje.')]
class Game
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 180)]
    private string $title = '';

    #[ORM\Column(length: 200, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 200)]
    #[Assert\Regex(pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'Slug może zawierać tylko małe litery, cyfry i myślniki.')]
    private string $slug = '';

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private string $tagline = '';

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    private string $description = '';

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    private string $developer = '';

    #[ORM\Column(length: 60)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 60)]
    private string $genre = '';

    /**
     * @var list<string>
     */
    #[ORM\Column(type: 'json')]
    #[Assert\All([new Assert\Type('string'), new Assert\Length(max: 60)])]
    private array $tags = [];

    #[ORM\Column(type: 'date_immutable')]
    #[Assert\NotNull]
    private \DateTimeImmutable $releaseDate;

    #[ORM\Column(length: 255)]
    private string $coverImage = '';

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $storeUrl = null;

    #[ORM\Column]
    private bool $featured = false;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->releaseDate = new \DateTimeImmutable('today');
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getTagline(): string
    {
        return $this->tagline;
    }

    public function setTagline(string $tagline): static
    {
        $this->tagline = $tagline;

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getDeveloper(): string
    {
        return $this->developer;
    }

    public function setDeveloper(string $developer): static
    {
        $this->developer = $developer;

        return $this;
    }

    public function getGenre(): string
    {
        return $this->genre;
    }

    public function setGenre(string $genre): static
    {
        $this->genre = $genre;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getTags(): array
    {
        return $this->tags;
    }

    /**
     * @param list<string> $tags
     */
    public function setTags(array $tags): static
    {
        $this->tags = array_values(array_unique($tags));

        return $this;
    }

    public function getReleaseDate(): \DateTimeImmutable
    {
        return $this->releaseDate;
    }

    public function setReleaseDate(\DateTimeImmutable $releaseDate): static
    {
        $this->releaseDate = $releaseDate;

        return $this;
    }

    public function getCoverImage(): string
    {
        return $this->coverImage;
    }

    public function setCoverImage(string $coverImage): static
    {
        $this->coverImage = $coverImage;

        return $this;
    }

    public function getStoreUrl(): ?string
    {
        return $this->storeUrl;
    }

    public function setStoreUrl(?string $storeUrl): static
    {
        $this->storeUrl = $storeUrl;

        return $this;
    }

    public function isFeatured(): bool
    {
        return $this->featured;
    }

    public function setFeatured(bool $featured): static
    {
        $this->featured = $featured;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
EOF

cat > src/Repository/GameRepository.php <<'EOF'
<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Game>
 */
class GameRepository extends ServiceEntityRepository
{
    public const PER_PAGE = 9;

    /** Whitelista sortowań — nigdy nie wstawiaj surowego parametru użytkownika do orderBy(). */
    public const SORTS = [
        'featured' => 'Polecane',
        'newest' => 'Najnowsze premiery',
        'oldest' => 'Najstarsze premiery',
        'title' => 'Tytuł A–Z',
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Game::class);
    }

    /**
     * Zwraca spaginowaną listę gier pasujących do filtrów.
     * Zwraca tablicę [items: list<Game>, total: int, page: int, pages: int].
     *
     * @return array{items: list<Game>, total: int, page: int, pages: int}
     */
    public function searchCatalog(string $q = '', string $genre = '', string $sort = 'featured', int $page = 1): array
    {
        $q = trim($q);
        $genre = trim($genre);
        $page = max(1, $page);
        $perPage = self::PER_PAGE;

        $qb = $this->createQueryBuilder('g');

        if ('' !== $q) {
            $qb->andWhere('LOWER(g.title) LIKE :q OR LOWER(g.tagline) LIKE :q OR LOWER(g.description) LIKE :q OR LOWER(g.developer) LIKE :q')
                ->setParameter('q', '%'.mb_strtolower($q).'%');
        }

        if ('' !== $genre) {
            $qb->andWhere('g.genre = :genre')
                ->setParameter('genre', $genre);
        }

        $countQb = clone $qb;
        $total = (int) $countQb
            ->select('COUNT(g.id)')
            ->resetDQLPart('orderBy')
            ->getQuery()
            ->getSingleScalarResult();

        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);

        match ($sort) {
            'newest' => $qb->orderBy('g.releaseDate', 'DESC')->addOrderBy('g.title', 'ASC'),
            'oldest' => $qb->orderBy('g.releaseDate', 'ASC')->addOrderBy('g.title', 'ASC'),
            'title' => $qb->orderBy('g.title', 'ASC'),
            default => $qb->orderBy('g.featured', 'DESC')->addOrderBy('g.releaseDate', 'DESC')->addOrderBy('g.title', 'ASC'),
        };

        $qb->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);

        /** @var list<Game> $items */
        $items = $qb->getQuery()->getResult();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    /**
     * Lista gatunków wraz z liczbą gier (do paska filtrów).
     *
     * @return list<array{genre: string, count: int}>
     */
    public function findGenresWithCounts(): array
    {
        $rows = $this->createQueryBuilder('g')
            ->select('g.genre AS genre, COUNT(g.id) AS total')
            ->groupBy('g.genre')
            ->orderBy('g.genre', 'ASC')
            ->getQuery()
            ->getResult();

        return array_map(
            static fn (array $row): array => ['genre' => (string) $row['genre'], 'count' => (int) $row['total']],
            $rows,
        );
    }

    /**
     * Podobne gry (ten sam gatunek) na stronę szczegółów.
     *
     * @return list<Game>
     */
    public function findRelated(Game $game, int $limit = 3): array
    {
        return $this->createQueryBuilder('g')
            ->andWhere('g.genre = :genre')
            ->andWhere('g.id != :id')
            ->setParameter('genre', $game->getGenre())
            ->setParameter('id', $game->getId())
            ->orderBy('g.featured', 'DESC')
            ->addOrderBy('g.releaseDate', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
EOF

cat > src/Controller/GameController.php <<'EOF'
<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Game;
use App\Repository\GameRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GameController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function home(): Response
    {
        return $this->redirectToRoute('game_index');
    }

    #[Route('/gry', name: 'game_index', methods: ['GET'])]
    public function index(Request $request, GameRepository $games): Response
    {
        $q = (string) $request->query->get('q', '');
        $genre = trim((string) $request->query->get('genre', ''));
        $sort = (string) $request->query->get('sort', 'featured');
        $page = max(1, $request->query->getInt('page', 1));

        if (!array_key_exists($sort, GameRepository::SORTS)) {
            $sort = 'featured';
        }

        $result = $games->searchCatalog($q, $genre, $sort, $page);
        $genres = $games->findGenresWithCounts();

        return $this->render('game/index.html.twig', [
            'games' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'genres' => $genres,
            'sorts' => GameRepository::SORTS,
            'filters' => [
                'q' => trim($q),
                'genre' => $genre,
                'sort' => $sort,
            ],
        ]);
    }

    #[Route('/gry/{slug}', name: 'game_show', requirements: ['slug' => '[a-z0-9-]+'], methods: ['GET'])]
    public function show(string $slug, GameRepository $games): Response
    {
        $game = $games->findOneBy(['slug' => $slug]);
        if (!$game instanceof Game) {
            throw $this->createNotFoundException(sprintf('Nie znaleziono gry o adresie "%s".', $slug));
        }

        return $this->render('game/show.html.twig', [
            'game' => $game,
            'related' => $games->findRelated($game),
        ]);
    }
}
EOF

cat > src/DataFixtures/AppFixtures.php <<'EOF'
<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Game;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $games = [
            [
                'title' => 'Hollow Knight',
                'slug' => 'hollow-knight',
                'tagline' => 'Mroczna, rysowana wersja klasyki metroidvanii w zapadłym królestwie owadów.',
                'description' => "Hollow Knight przenosi gracza do podziemnego Hallownest — królestwa pełnego zapomnianych tuneli, starożytnych tajemnic i nietypowych mieszkańców.\n\nEksploracja jest tu nierozerwalnie związana z precyzyjną walką i zdobywaniem nowych zdolności, które otwierają wcześniej niedostępne zakątki mapy. Gra słynie z ręcznie rysowanej oprawy, muzyki Christophera Larkina i klimatu samotnej wyprawy.",
                'developer' => 'Team Cherry',
                'genre' => 'Metroidvania',
                'tags' => ['Metroidvania', 'Soulslike', 'Atmosferyczna', 'Eksploracja'],
                'releaseDate' => '2017-02-24',
                'storeUrl' => 'https://store.steampowered.com/app/367520/Hollow_Knight/',
                'featured' => true,
            ],
            [
                'title' => 'Celeste',
                'slug' => 'celeste',
                'tagline' => 'Precyzyjna platformówka o zdobywaniu góry i pracy nad sobą.',
                'description' => "Pomóż Madeline wdrapać się na szczyt góry Celeste w jednej z najlepiej zaprojektowanych platformówek ostatnich lat.\n\nKontrolki reagują z chirurgiczną dokładnością, ekrany są zbudowane jak małe, intelektualne układy, a historia o niepokoju i samoakceptacji potrafi poruszyć nie mniej niż wyzwania zręcznościowe. Dzięki opcjonalnym trybom pomocniczym grę może przeżyć każdy.",
                'developer' => 'Extremely OK Games',
                'genre' => 'Platformówka',
                'tags' => ['Platformówka', 'Trudna', 'Pixel art', 'Wciągająca'],
                'releaseDate' => '2018-01-25',
                'storeUrl' => 'https://store.steampowered.com/app/504230/Celeste/',
                'featured' => true,
            ],
            [
                'title' => 'Hades',
                'slug' => 'hades',
                'tagline' => 'Roguelike akcji z piekła rodem — w dosłownym tego słowa znaczeniu.',
                'description' => "Zagreus, syn Hadesa, usiłuje wyrwać się z podziemnego królestwa greckich zaświatów. Każda próba ucieczki to dynamiczna mieszanka ulepszeń broni, błogosławieństw olimpijskich bogów i losowych zestawień przeciwników.\n\nHades zdobył m.in. pierwszą w historii nagrodę Hugo dla gry wideo, a fabuła toczy się także między kolejnymi podejściami — śmierć naprawdę prowadzi do czegoś ciekawego.",
                'developer' => 'Supergiant Games',
                'genre' => 'Roguelike',
                'tags' => ['Roguelike', 'Hack and slash', 'Mitologia', 'Szybka akcja'],
                'releaseDate' => '2020-09-17',
                'storeUrl' => 'https://store.steampowered.com/app/1145360/Hades/',
                'featured' => true,
            ],
            [
                'title' => 'Stardew Valley',
                'slug' => 'stardew-valley',
                'tagline' => 'Spokojna farma, mieszkańcy doliny Pelikan i ulubiona gra dla relaksu.',
                'description' => "Dziedziczysz zaniedbane pole po dziadku i zaczynasz życie na wsi. Sadzisz uprawy, hodujesz zwierzęta, spędzasz czas w kopalniach, łowisz ryby i poznajesz ponad trzydzieści postaci z dolinnych miasteczek.\n\nStardew Valley przez lata rozrastało się o darmowe aktualizacje autora (Eric Barone, ConcernedApe) o nowe regiony, umiejętności i systemy produkcyjne.",
                'developer' => 'ConcernedApe',
                'genre' => 'Symulacja',
                'tags' => ['Farma', 'Relaks', 'Pixel art', 'Kooperacja'],
                'releaseDate' => '2016-02-26',
                'storeUrl' => 'https://store.steampowered.com/app/413150/Stardew_Valley/',
                'featured' => true,
            ],
            [
                'title' => 'Dead Cells',
                'slug' => 'dead-cells',
                'tagline' => 'Nieustanna pętla śmierci i powrotów na wyspie pełnych zmutowanych potworów.',
                'description' => "Rogue-lite z płynną, widowiskową walką, w której każdą broń można zestawiać w szalone kombinacje, a każdy bieg przez proceduralnie łączone komnaty wygląda inaczej.\n\nSzybkie tempo, ogromny arsenał i seria świetnych dodatków sprawiają, że Dead Cells potrafi wciągnąć na dziesiątki godzin.",
                'developer' => 'Motion Twin / Evil Empire',
                'genre' => 'Roguelike',
                'tags' => ['Roguelike', 'Metroidvania', 'Akcja', 'Pixel art'],
                'releaseDate' => '2018-08-07',
                'storeUrl' => 'https://store.steampowered.com/app/588650/Dead_Cells/',
                'featured' => false,
            ],
            [
                'title' => 'Undertale',
                'slug' => 'undertale',
                'tagline' => 'Gra RPG, w której wcale nie musisz zabijać nikogo — nawet gdy jest to strasznie trudne.',
                'description' => "Małe dziecko wpada do podziemnego świata pełnych potworów. Klasyczna turowa walka miesza się tu z minigrami zręcznościowymi w duchu bullet hell i systemem Sparing/Mercy, który pozwala rozmawiać z przeciwnikami zamiast walczyć.\n\nPamiętaj tylko, że gra naprawdę pamięta, co zrobiłeś.",
                'developer' => 'Toby Fox',
                'genre' => 'RPG',
                'tags' => ['RPG', 'Retro', 'Historia', 'Zaskakująca'],
                'releaseDate' => '2015-09-15',
                'storeUrl' => 'https://store.steampowered.com/app/391540/Undertale/',
                'featured' => false,
            ],
            [
                'title' => 'Cuphead',
                'slug' => 'cuphead',
                'tagline' => 'Rysowana ręcznie opowieść o chciwości, diabolicznych paktach i niezwykłych bossach.',
                'description' => "Każda klatka animacji w Cuphead powstawała tradycyjną kreską na papierze i celuloidzie — efekt przypomina krótkie filmy z lat 30. XX wieku.\n\nPod spodem kryje się twarda walka z bossami wymagająca refleksu, nauki wzorców ruchu i perfekcyjnego parowania. Grać można w pojedynkę albo we dwóch na jednej kanapie.",
                'developer' => 'Studio MDHR',
                'genre' => 'Akcja',
                'tags' => ['Shoot em up', 'Trudna', 'Kreskówka', 'Współpraca'],
                'releaseDate' => '2017-09-29',
                'storeUrl' => 'https://store.steampowered.com/app/268910/Cuphead/',
                'featured' => false,
            ],
            [
                'title' => 'Slay the Spire',
                'slug' => 'slay-the-spire',
                'tagline' => 'Kultowa fuzja karcianki i roguelike’a — wspinaczka po wieży pełnej kombinacji.',
                'description' => "Budujesz własną talię karta po karcie podczas wspinaczki po kolejnych piętrach Wieży. Odkryjesz wrogów, relikwie zmieniające zasady gry i synergie, dzięki którym pozornie złe połączenie kart potrafi zniszczyć ostatniego bossa w jednej turze.\n\nGra, od której zaczął się boom na deckbuildery roguelike.",
                'developer' => 'Mega Crit',
                'genre' => 'Strategia',
                'tags' => ['Karciana', 'Roguelike', 'Taktyka', 'Deckbuilding'],
                'releaseDate' => '2019-01-23',
                'storeUrl' => 'https://store.steampowered.com/app/646570/Slay_the_Spire/',
                'featured' => true,
            ],
            [
                'title' => 'Terraria',
                'slug' => 'terraria',
                'tagline' => 'Dwuwymiarowy piaskownicowy świat: kuj, kopi, buduj i walcz z gigantycznymi oczami.',
                'description' => "Terraria wydaje się na pierwszy rzut oka „2D Minecraftem”, ale szybko pokazuje własny charakter: setki przedmiotów, warsztaty, paskudne i komiczne bossy, eventy oraz niekończąca się eksploracja bioma ziemskiego i podziemnego.\n\nPełna gra dla jednej osoby, wspólnej paczki przyjaciół lub budowania miast NPC.",
                'developer' => 'Re-Logic',
                'genre' => 'Akcja',
                'tags' => ['Sandbox', 'Survival', 'Pixel art', 'Crafting'],
                'releaseDate' => '2011-05-16',
                'storeUrl' => 'https://store.steampowered.com/app/105600/Terraria/',
                'featured' => false,
            ],
            [
                'title' => 'Ori and the Blind Forest',
                'slug' => 'ori-and-the-blind-forest',
                'tagline' => 'Malownicza metroidvania o lesie, magii i odwadze małego strażnika duchów.',
                'description' => "Ori and the Blind Forest łączy piękną, neonowo-malowaną oprawę graficzną z emocjonalną muzyką i płynnym platformowaniem, które wymaga jednocześnie refleksu i kreatywności.\n\nTo historia o nadziei i poświęceniu, opowiedziana niemal bez słów — z wyjątkowo wzruszającym prologiem.",
                'developer' => 'Moon Studios',
                'genre' => 'Metroidvania',
                'tags' => ['Metroidvania', 'Platformówka', 'Oprawa graficzna', 'Historia'],
                'releaseDate' => '2015-03-11',
                'storeUrl' => 'https://store.steampowered.com/app/261570/Ori_and_the_Blind_Forest/',
                'featured' => false,
            ],
            [
                'title' => 'Disco Elysium — The Final Cut',
                'slug' => 'disco-elysium',
                'tagline' => 'Detektywistyczne RPG bez walki, w którym największe potwory mieszkają w Twojej głowie.',
                'description' => "Jesteś zdemoralizowanym, dotkniętym amnezją detektywem w dzielnicy Martinaase, gdzie ciało powieszonego człowieka staje się pretekstem do odkrycia politycznych i prywatnych tajemnic całego miasta.\n\nZamiast paska życia rzucasz kośćmi przeciwko 24 osobowościom wewnątrz własnego umysłu — od Logiki i Empatii po Fizyczny Instrument i Odmienność.",
                'developer' => 'ZA/UM',
                'genre' => 'RPG',
                'tags' => ['Detektywistyczna', 'Czytana', 'Historia', 'Tekstowa'],
                'releaseDate' => '2019-10-15',
                'storeUrl' => 'https://store.steampowered.com/app/632470/Disco_Elysium/',
                'featured' => false,
            ],
            [
                'title' => 'Dave the Diver',
                'slug' => 'dave-the-diver',
                'tagline' => 'W dzień nurkujesz w Niebieskiej Dziurze, w nocy prowadzisz bar z sushi.',
                'description' => "Dave the Diver to zaskakująco udane połączenie przygodowego nurkowania i symulacji restauracji. Każdego ranka ocean zmienia układ, flotę i zasoby — musisz przynieść świeże składniki, nie przeładowując skafandra.\n\nWieczorem obsługujesz gości w Bancho Sushi, wynajmujesz ekipę, udoskonalasz przepisy i bierzesz udział w coraz bardziej surrealistycznych wydarzeniach.",
                'developer' => 'MINTROCKET',
                'genre' => 'Symulacja',
                'tags' => ['Przygodowa', 'Symulacja', 'Pixel art', 'Relaks'],
                'releaseDate' => '2023-06-28',
                'storeUrl' => 'https://store.steampowered.com/app/1868140/Dave_the_Diver/',
                'featured' => false,
            ],
        ];

        foreach ($games as $data) {
            $game = (new Game())
                ->setTitle($data['title'])
                ->setSlug($data['slug'])
                ->setTagline($data['tagline'])
                ->setDescription($data['description'])
                ->setDeveloper($data['developer'])
                ->setGenre($data['genre'])
                ->setTags($data['tags'])
                ->setReleaseDate(new \DateTimeImmutable($data['releaseDate']))
                ->setCoverImage('images/covers/'.$data['slug'].'.svg')
                ->setStoreUrl($data['storeUrl'])
                ->setFeatured($data['featured']);

            $manager->persist($game);
        }

        $manager->flush();
    }
}
EOF

# ---------------------------------------------------------------------------
# Szablony Twig
# ---------------------------------------------------------------------------
cat > templates/base.html.twig <<'EOF'
<!DOCTYPE html>
<html lang="pl">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="IndieShelf — niezależny katalog najlepszych gier indie.">
        <title>{% block title %}IndieShelf{% endblock %}</title>
        <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 128 128%22><rect width=%22128%22 height=%22128%22 rx=%2228%22 fill=%22%2312101b%22/><text x=%2220%22 y=%2288%22 font-size=%2272%22 fill=%22%23ff6b4a%22 font-family=%22sans-serif%22 font-weight=%22bold%22>IS</text></svg>">
        {% block stylesheets %}
            <link rel="stylesheet" href="{{ asset('styles/app.css') }}">
        {% endblock %}
        {% block importmap %}{{ importmap('app') }}{% endblock %}
        {% block javascripts %}{% endblock %}
    </head>
    <body>
        <header class="site-header">
            <div class="container header-inner">
                <a href="{{ path('game_index') }}" class="brand" data-turbo="true">
                    <span class="brand-mark" aria-hidden="true">✦</span>
                    <span>Indie<span class="brand-accent">Shelf</span></span>
                </a>
                <nav class="main-nav" aria-label="Nawigacja główna">
                    <a href="{{ path('game_index') }}">Katalog gier</a>
                    <a href="{{ path('game_index', {sort: 'newest'}) }}">Premiery</a>
                </nav>
                <span class="tech-badge">Symfony UX · Turbo</span>
            </div>
        </header>

        <main class="site-main">
            {% block body %}{% endblock %}
        </main>

        <footer class="site-footer">
            <div class="container footer-inner">
                <p>IndieShelf — szkielet katalogu gier niezależnych. Symfony 8 · PHP 8.4 · Turbo Frames · AssetMapper.</p>
                <p class="footer-muted">Brak Node.js. Czysty PHP i CSS.</p>
            </div>
        </footer>
    </body>
</html>
EOF

cat > templates/game/index.html.twig <<'EOF'
{% extends 'base.html.twig' %}

{% block title %}Katalog gier indie — IndieShelf{% endblock %}

{% block body %}
    <section class="hero">
        <div class="container">
            <p class="eyebrow">Niezależne gry · Kuratorski katalog</p>
            <h1>Małe studia.<br><span class="text-accent">Wielkie światy.</span></h1>
            <p class="hero-lead">
                Przeglądaj wyselekcjonowane gry tworzone przez niezależnych twórców.
                Filtry działają wewnątrz Turbo Frame — bez pełnego przeładowania strony.
            </p>
        </div>
    </section>

    <section class="container catalog-section">
        <turbo-frame id="games" data-turbo-action="advance">
            <div class="filter-panel">
                <form method="get"
                      action="{{ path('game_index') }}"
                      class="filter-form"
                      data-turbo-frame="games"
                      data-controller="filter-form">
                    <div class="field field-search">
                        <label for="filter-q">Szukaj</label>
                        <input type="search"
                               id="filter-q"
                               name="q"
                               value="{{ filters.q }}"
                               placeholder="Tytuł, opis lub twórca…"
                               autocomplete="off"
                               data-filter-form-target="query"
                               data-action="input->filter-form#onQueryInput">
                    </div>

                    <div class="field">
                        <label for="filter-genre">Gatunek</label>
                        <select id="filter-genre"
                                name="genre"
                                data-action="change->filter-form#submitForm">
                            <option value="">Wszystkie gatunki</option>
                            {% for item in genres %}
                                <option value="{{ item.genre }}" {% if filters.genre == item.genre %}selected{% endif %}>
                                    {{ item.genre }} ({{ item.count }})
                                </option>
                            {% endfor %}
                        </select>
                    </div>

                    <div class="field">
                        <label for="filter-sort">Sortuj</label>
                        <select id="filter-sort"
                                name="sort"
                                data-action="change->filter-form#submitForm">
                            {% for key, label in sorts %}
                                <option value="{{ key }}" {% if filters.sort == key %}selected{% endif %}>{{ label }}</option>
                            {% endfor %}
                        </select>
                    </div>

                    <div class="field field-actions">
                        <button type="submit" class="btn btn-primary">Filtruj</button>
                        {% if filters.q or filters.genre or filters.sort != 'featured' %}
                            <a href="{{ path('game_index') }}" class="btn btn-ghost">Wyczyść</a>
                        {% endif %}
                    </div>
                </form>

                <div class="genre-chips" aria-label="Szybki filtr gatunku">
                    {% set baseParams = {sort: filters.sort} %}
                    {% if filters.q %}{% set baseParams = baseParams|merge({q: filters.q}) %}{% endif %}
                    <a href="{{ path('game_index', baseParams) }}"
                       class="chip {% if not filters.genre %}chip-active{% endif %}">Wszystkie</a>
                    {% for item in genres %}
                        <a href="{{ path('game_index', baseParams|merge({genre: item.genre})) }}"
                           class="chip {% if filters.genre == item.genre %}chip-active{% endif %}">
                            {{ item.genre }} <span class="chip-count">{{ item.count }}</span>
                        </a>
                    {% endfor %}
                </div>
            </div>

            <div class="results-bar">
                <p class="results-count">
                    {% if total > 0 %}
                        Znaleziono <strong>{{ total }}</strong> {{ total == 1 ? 'grę' : (total % 10 in [2, 3, 4] and total % 100 not in [12, 13, 14] ? 'gry' : 'gier') }}
                    {% else %}
                        Brak gier spełniających kryteria
                    {% endif %}
                </p>
                {% if filters.genre %}
                    <span class="active-filter">Gatunek: <strong>{{ filters.genre }}</strong></span>
                {% endif %}
            </div>

            {% if games is not empty %}
                <div class="games-grid">
                    {% for game in games %}
                        <article class="game-card">
                            <a href="{{ path('game_show', {slug: game.slug}) }}" class="card-cover-link" data-turbo-frame="_top">
                                <div class="card-cover">
                                    <img src="{{ asset(game.coverImage) }}"
                                         alt="Okładka gry {{ game.title }}"
                                         loading="lazy"
                                         width="400"
                                         height="560">
                                    {% if game.featured %}
                                        <span class="badge-featured">★ Polecane</span>
                                    {% endif %}
                                </div>
                            </a>
                            <div class="card-body">
                                <div class="card-meta">
                                    <span class="genre-pill">{{ game.genre }}</span>
                                    <span class="release-year">{{ game.releaseDate|date('Y') }}</span>
                                </div>
                                <h2 class="card-title">
                                    <a href="{{ path('game_show', {slug: game.slug}) }}" data-turbo-frame="_top">{{ game.title }}</a>
                                </h2>
                                <p class="card-developer">{{ game.developer }}</p>
                                <p class="card-tagline">{{ game.tagline }}</p>
                                <div class="card-footer">
                                    <a href="{{ path('game_show', {slug: game.slug}) }}" class="card-link" data-turbo-frame="_top">
                                        Zobacz szczegóły <span aria-hidden="true">→</span>
                                    </a>
                                </div>
                            </div>
                        </article>
                    {% endfor %}
                </div>
            {% else %}
                <div class="empty-state">
                    <h2>Nie znaleźliśmy takiej gry</h2>
                    <p>Spróbuj innej frazy lub wyczyść aktywne filtry.</p>
                    <a href="{{ path('game_index') }}" class="btn btn-primary">Pokaż wszystkie gry</a>
                </div>
            {% endif %}

            {% if pages > 1 %}
                <nav class="pagination" aria-label="Stronicowanie katalogu">
                    {% set pageParams = {sort: filters.sort} %}
                    {% if filters.q %}{% set pageParams = pageParams|merge({q: filters.q}) %}{% endif %}
                    {% if filters.genre %}{% set pageParams = pageParams|merge({genre: filters.genre}) %}{% endif %}

                    {% if page > 1 %}
                        <a class="page-link" href="{{ path('game_index', pageParams|merge({page: page - 1})) }}" rel="prev">← Poprzednia</a>
                    {% else %}
                        <span class="page-link page-disabled">← Poprzednia</span>
                    {% endif %}

                    {% for p in 1..pages %}
                        {% if p == page %}
                            <span class="page-link page-current" aria-current="page">{{ p }}</span>
                        {% else %}
                            <a class="page-link" href="{{ path('game_index', pageParams|merge({page: p})) }}">{{ p }}</a>
                        {% endif %}
                    {% endfor %}

                    {% if page < pages %}
                        <a class="page-link" href="{{ path('game_index', pageParams|merge({page: page + 1})) }}" rel="next">Następna →</a>
                    {% else %}
                        <span class="page-link page-disabled">Następna →</span>
                    {% endif %}
                </nav>
            {% endif %}
        </turbo-frame>
    </section>
{% endblock %}
EOF

cat > templates/game/show.html.twig <<'EOF'
{% extends 'base.html.twig' %}

{% block title %}{{ game.title }} — IndieShelf{% endblock %}

{% block body %}
    <article class="container detail-page">
        <nav class="breadcrumbs" aria-label="Ścieżka nawigacji">
            <a href="{{ path('game_index') }}">Katalog gier</a>
            <span aria-hidden="true">/</span>
            <a href="{{ path('game_index', {genre: game.genre}) }}">{{ game.genre }}</a>
            <span aria-hidden="true">/</span>
            <span>{{ game.title }}</span>
        </nav>

        <div class="detail-grid">
            <div class="detail-cover">
                <img src="{{ asset(game.coverImage) }}" alt="Okładka gry {{ game.title }}" width="400" height="560">
            </div>

            <div class="detail-info">
                {% if game.featured %}
                    <span class="badge-featured badge-static">★ Polecane przez redakcję</span>
                {% endif %}
                <h1>{{ game.title }}</h1>
                <p class="detail-tagline">{{ game.tagline }}</p>

                <dl class="detail-meta">
                    <div>
                        <dt>Twórca</dt>
                        <dd>{{ game.developer }}</dd>
                    </div>
                    <div>
                        <dt>Premiera</dt>
                        <dd>{{ game.releaseDate|date('d.m.Y') }}</dd>
                    </div>
                    <div>
                        <dt>Gatunek</dt>
                        <dd><a href="{{ path('game_index', {genre: game.genre}) }}" class="inline-link">{{ game.genre }}</a></dd>
                    </div>
                </dl>

                {% if game.tags is not empty %}
                    <div class="tag-list" aria-label="Tagi">
                        {% for tag in game.tags %}
                            <span class="tag">{{ tag }}</span>
                        {% endfor %}
                    </div>
                {% endif %}

                <div class="detail-description">
                    {% for paragraph in game.description|split("\n\n") %}
                        {% if paragraph|trim is not empty %}
                            <p>{{ paragraph|trim|nl2br }}</p>
                        {% endif %}
                    {% endfor %}
                </div>

                <div class="detail-actions">
                    {% if game.storeUrl %}
                        <a href="{{ game.storeUrl }}" class="btn btn-primary" target="_blank" rel="noopener noreferrer nofollow">
                            Otwórz stronę gry ↗
                        </a>
                    {% endif %}
                    <a href="{{ path('game_index') }}" class="btn btn-ghost">← Wróć do katalogu</a>
                </div>
            </div>
        </div>

        {% if related is not empty %}
            <section class="related-section">
                <h2>Więcej z gatunku {{ game.genre }}</h2>
                <div class="related-grid">
                    {% for item in related %}
                        <a href="{{ path('game_show', {slug: item.slug}) }}" class="related-card">
                            <img src="{{ asset(item.coverImage) }}" alt="" width="64" height="90" loading="lazy">
                            <div>
                                <strong>{{ item.title }}</strong>
                                <span>{{ item.developer }} · {{ item.releaseDate|date('Y') }}</span>
                            </div>
                        </a>
                    {% endfor %}
                </div>
            </section>
        {% endif %}
    </article>
{% endblock %}
EOF

# ---------------------------------------------------------------------------
# JavaScript (AssetMapper + Stimulus + Turbo — bez Node.js)
# ---------------------------------------------------------------------------
cat > assets/app.js <<'EOF'
import './stimulus_bootstrap.js';
EOF

cat > assets/stimulus_bootstrap.js <<'EOF'
import { startStimulusApp } from '@symfony/stimulus-bundle';

const app = startStimulusApp();
export default app;
EOF

rm -f assets/controllers/hello_controller.js
cat > assets/controllers/filter_form_controller.js <<'EOF'
import { Controller } from '@hotwired/stimulus';

const DEBOUNCE_MS = 350;
const FOCUS_KEY = 'indieshelf.filterFocus';

/**
 * Automatycznie wysyła formularz filtrów do Turbo Frame:
 * - przy wpisywaniu w wyszukiwarkę (debounce, z zachowaniem fokusu kursora),
 * - przy zmianie listy gatunku lub sortowania.
 */
export default class extends Controller {
    static targets = ['query'];

    connect() {
        if (sessionStorage.getItem(FOCUS_KEY) === '1' && this.hasQueryTarget) {
            sessionStorage.removeItem(FOCUS_KEY);
            const input = this.queryTarget;
            input.focus();
            const len = input.value.length;
            try {
                input.setSelectionRange(len, len);
            } catch {
                // input[type=search] w niektórych przeglądarkach może ignorować selectionRange
            }
        }
    }

    disconnect() {
        clearTimeout(this.timeout);
    }

    onQueryInput() {
        clearTimeout(this.timeout);
        this.timeout = setTimeout(() => this.submitForm(), DEBOUNCE_MS);
    }

    submitForm() {
        if (document.activeElement === this.element.querySelector('input[type="search"]')) {
            sessionStorage.setItem(FOCUS_KEY, '1');
        }

        this.element.requestSubmit();
    }
}
EOF

# ---------------------------------------------------------------------------
# Arkusz stylów (ciemny motyw, czysty CSS)
# ---------------------------------------------------------------------------
cat > assets/styles/app.css <<'EOF'
:root {
    --bg: #0d0c14;
    --bg-soft: #14121e;
    --surface: #191726;
    --surface-2: #211e31;
    --border: #2c2842;
    --border-strong: #3f395e;
    --text: #f3f0ff;
    --text-muted: #a49ebc;
    --accent: #ff6b4a;
    --accent-strong: #ff866b;
    --accent-2: #a78bfa;
    --success: #34d399;
    --radius: 16px;
    --radius-sm: 10px;
    --shadow: 0 18px 40px rgba(0, 0, 0, 0.35);
    --font: 'Inter', 'Segoe UI', system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
}

*, *::before, *::after {
    box-sizing: border-box;
}

html {
    color-scheme: dark;
    scroll-behavior: smooth;
}

body {
    margin: 0;
    font-family: var(--font);
    background:
        radial-gradient(900px 500px at 85% -10%, rgba(167, 139, 250, 0.14), transparent 60%),
        radial-gradient(700px 420px at 0% 0%, rgba(255, 107, 74, 0.12), transparent 55%),
        var(--bg);
    color: var(--text);
    line-height: 1.6;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

a {
    color: inherit;
    text-decoration: none;
}

a:hover {
    color: var(--accent-strong);
}

img {
    max-width: 100%;
    display: block;
}

button, input, select {
    font: inherit;
}

:focus-visible {
    outline: 3px solid var(--accent);
    outline-offset: 3px;
}

.container {
    width: min(1200px, calc(100% - 2.5rem));
    margin-inline: auto;
}

/* Header */
.site-header {
    position: sticky;
    top: 0;
    z-index: 20;
    background: rgba(13, 12, 20, 0.85);
    backdrop-filter: blur(14px);
    border-bottom: 1px solid var(--border);
}

.header-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.25rem;
    min-height: 68px;
    flex-wrap: wrap;
}

.brand {
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    font-size: 1.35rem;
    font-weight: 800;
    letter-spacing: -0.03em;
}

.brand:hover {
    color: var(--text);
}

.brand-mark {
    display: inline-grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 10px;
    background: linear-gradient(135deg, var(--accent), var(--accent-2));
    color: #12101b;
    font-size: 1.1rem;
}

.brand-accent {
    color: var(--accent);
}

.main-nav {
    display: flex;
    gap: 1.5rem;
    color: var(--text-muted);
    font-weight: 500;
    font-size: 0.95rem;
}

.tech-badge {
    font-size: 0.78rem;
    padding: 0.3rem 0.7rem;
    border-radius: 999px;
    border: 1px solid var(--border-strong);
    color: var(--accent-2);
    background: rgba(167, 139, 250, 0.08);
}

.site-main {
    flex: 1;
}

/* Hero */
.hero {
    padding: 4rem 0 2rem;
}

.eyebrow {
    color: var(--accent);
    text-transform: uppercase;
    font-size: 0.8rem;
    letter-spacing: 0.16em;
    font-weight: 700;
    margin: 0 0 0.75rem;
}

.hero h1 {
    font-size: clamp(2.4rem, 6vw, 4.2rem);
    line-height: 1.05;
    letter-spacing: -0.04em;
    margin: 0 0 1.1rem;
}

.text-accent {
    background: linear-gradient(90deg, var(--accent), var(--accent-2));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.hero-lead {
    color: var(--text-muted);
    max-width: 640px;
    font-size: 1.08rem;
    margin: 0;
}

/* Filter panel */
.catalog-section {
    padding-bottom: 4rem;
}

.filter-panel {
    background: rgba(25, 23, 38, 0.85);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 1.25rem;
    margin-bottom: 1.5rem;
}

.filter-form {
    display: grid;
    grid-template-columns: minmax(220px, 2fr) minmax(170px, 1fr) minmax(170px, 1fr) auto;
    gap: 1rem;
    align-items: end;
}

.field {
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
}

.field label {
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.08em;
}

.field input,
.field select {
    background: var(--bg-soft);
    border: 1px solid var(--border-strong);
    color: var(--text);
    border-radius: var(--radius-sm);
    padding: 0.65rem 0.85rem;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.field input:focus,
.field select:focus {
    border-color: var(--accent);
}

.field-actions {
    flex-direction: row;
    align-items: center;
    gap: 0.5rem;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    border-radius: var(--radius-sm);
    padding: 0.68rem 1.2rem;
    font-weight: 600;
    font-size: 0.92rem;
    border: 1px solid transparent;
    cursor: pointer;
    transition: transform 0.12s ease, background 0.15s ease, border-color 0.15s ease;
}

.btn:hover {
    transform: translateY(-1px);
}

.btn-primary {
    background: linear-gradient(135deg, var(--accent), #ff5230);
    color: #140c0a;
}

.btn-primary:hover {
    color: #140c0a;
    filter: brightness(1.08);
}

.btn-ghost {
    background: transparent;
    border-color: var(--border-strong);
    color: var(--text-muted);
}

.btn-ghost:hover {
    color: var(--text);
    border-color: var(--accent);
}

.genre-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-top: 1.1rem;
    padding-top: 1.1rem;
    border-top: 1px solid var(--border);
}

.chip {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.32rem 0.8rem;
    border-radius: 999px;
    background: var(--bg-soft);
    border: 1px solid var(--border);
    font-size: 0.84rem;
    color: var(--text-muted);
    transition: all 0.15s ease;
}

.chip:hover {
    border-color: var(--accent);
    color: var(--text);
}

.chip-active {
    background: rgba(255, 107, 74, 0.15);
    border-color: var(--accent);
    color: var(--accent-strong);
}

.chip-count {
    font-size: 0.75rem;
    opacity: 0.75;
}

.results-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-bottom: 1.25rem;
    color: var(--text-muted);
    font-size: 0.92rem;
}

.results-count {
    margin: 0;
}

.results-count strong {
    color: var(--text);
}

.active-filter {
    padding: 0.25rem 0.7rem;
    border-radius: 999px;
    background: var(--surface-2);
    font-size: 0.82rem;
}

/* Cards */
.games-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1.5rem;
}

.game-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
}

.game-card:hover {
    transform: translateY(-4px);
    border-color: var(--border-strong);
    box-shadow: var(--shadow);
}

.card-cover {
    position: relative;
    aspect-ratio: 400 / 560;
    background: var(--bg-soft);
    overflow: hidden;
}

.card-cover img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.35s ease;
}

.game-card:hover .card-cover img {
    transform: scale(1.03);
}

.badge-featured {
    position: absolute;
    top: 12px;
    left: 12px;
    background: rgba(13, 12, 20, 0.88);
    backdrop-filter: blur(6px);
    color: #fbbf24;
    border: 1px solid rgba(251, 191, 36, 0.4);
    font-size: 0.75rem;
    font-weight: 700;
    padding: 0.25rem 0.65rem;
    border-radius: 999px;
}

.badge-static {
    position: static;
    display: inline-block;
    margin-bottom: 0.9rem;
}

.card-body {
    padding: 1.2rem 1.25rem 1.25rem;
    display: flex;
    flex-direction: column;
    flex: 1;
}

.card-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.65rem;
}

.genre-pill {
    font-size: 0.74rem;
    font-weight: 600;
    color: var(--accent-2);
    background: rgba(167, 139, 250, 0.12);
    padding: 0.2rem 0.6rem;
    border-radius: 999px;
}

.release-year {
    color: var(--text-muted);
    font-size: 0.8rem;
}

.card-title {
    margin: 0 0 0.2rem;
    font-size: 1.3rem;
    line-height: 1.25;
    letter-spacing: -0.02em;
}

.card-title a:hover {
    color: var(--accent-strong);
}

.card-developer {
    margin: 0 0 0.7rem;
    font-size: 0.85rem;
    color: var(--text-muted);
}

.card-tagline {
    margin: 0 0 1.1rem;
    font-size: 0.92rem;
    color: #c8c2dc;
    flex: 1;
}

.card-footer {
    padding-top: 0.9rem;
    border-top: 1px solid var(--border);
}

.card-link {
    font-weight: 600;
    font-size: 0.9rem;
    color: var(--accent-strong);
}

.empty-state {
    text-align: center;
    padding: 4rem 1.5rem;
    border: 1px dashed var(--border-strong);
    border-radius: var(--radius);
    background: var(--surface);
}

.empty-state h2 {
    margin-top: 0;
}

.empty-state p {
    color: var(--text-muted);
    margin-bottom: 1.5rem;
}

/* Pagination */
.pagination {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-top: 2.5rem;
}

.page-link {
    min-width: 40px;
    padding: 0.45rem 0.85rem;
    border-radius: var(--radius-sm);
    border: 1px solid var(--border);
    background: var(--surface);
    text-align: center;
    font-size: 0.9rem;
}

a.page-link:hover {
    border-color: var(--accent);
}

.page-current {
    background: var(--accent);
    color: #140c0a;
    border-color: var(--accent);
    font-weight: 700;
}

.page-disabled {
    color: var(--border-strong);
    cursor: not-allowed;
}

/* Detail page */
.detail-page {
    padding-top: 2rem;
    padding-bottom: 4rem;
}

.breadcrumbs {
    display: flex;
    flex-wrap: wrap;
    gap: 0.6rem;
    align-items: center;
    color: var(--text-muted);
    font-size: 0.9rem;
    margin-bottom: 1.75rem;
}

.breadcrumbs a:hover {
    color: var(--accent-strong);
}

.detail-grid {
    display: grid;
    grid-template-columns: minmax(260px, 380px) 1fr;
    gap: 2.5rem;
    align-items: start;
}

.detail-cover img {
    width: 100%;
    border-radius: var(--radius);
    border: 1px solid var(--border-strong);
    box-shadow: var(--shadow);
}

.detail-info h1 {
    font-size: clamp(2rem, 4vw, 3.2rem);
    line-height: 1.1;
    letter-spacing: -0.035em;
    margin: 0 0 0.75rem;
}

.detail-tagline {
    font-size: 1.15rem;
    color: #c8c2dc;
    margin: 0 0 1.5rem;
}

.detail-meta {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 1rem;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 1rem 1.25rem;
    margin: 0 0 1.25rem;
}

.detail-meta dt {
    font-size: 0.76rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--text-muted);
    margin-bottom: 0.2rem;
}

.detail-meta dd {
    margin: 0;
    font-weight: 600;
}

.inline-link {
    color: var(--accent-strong);
}

.tag-list {
    display: flex;
    flex-wrap: wrap;
    gap: 0.45rem;
    margin-bottom: 1.5rem;
}

.tag {
    font-size: 0.8rem;
    background: var(--surface-2);
    border: 1px solid var(--border-strong);
    color: var(--text-muted);
    border-radius: 6px;
    padding: 0.2rem 0.6rem;
}

.detail-description p {
    margin: 0 0 1rem;
    color: #ded8f2;
}

.detail-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-top: 1.75rem;
}

.related-section {
    margin-top: 4rem;
    padding-top: 2rem;
    border-top: 1px solid var(--border);
}

.related-section h2 {
    margin-top: 0;
    font-size: 1.4rem;
}

.related-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1rem;
}

.related-card {
    display: flex;
    align-items: center;
    gap: 0.9rem;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 0.75rem;
    transition: border-color 0.15s ease;
}

.related-card:hover {
    border-color: var(--accent);
}

.related-card img {
    width: 52px;
    height: 72px;
    object-fit: cover;
    border-radius: 6px;
    flex-shrink: 0;
}

.related-card strong {
    display: block;
    line-height: 1.25;
    margin-bottom: 0.2rem;
}

.related-card span {
    font-size: 0.8rem;
    color: var(--text-muted);
}

/* Footer */
.site-footer {
    border-top: 1px solid var(--border);
    padding: 1.5rem 0;
    color: var(--text-muted);
    font-size: 0.85rem;
}

.footer-inner {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.75rem;
}

.footer-inner p {
    margin: 0;
}

.footer-muted {
    opacity: 0.7;
}

@media (max-width: 980px) {
    .filter-form {
        grid-template-columns: 1fr 1fr;
    }
    .field-search {
        grid-column: 1 / -1;
    }
    .games-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .related-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 680px) {
    .tech-badge {
        display: none;
    }
    .filter-form {
        grid-template-columns: 1fr;
    }
    .games-grid {
        grid-template-columns: 1fr;
    }
    .detail-grid {
        grid-template-columns: 1fr;
    }
    .detail-cover {
        max-width: 300px;
    }
    .hero {
        padding: 2.5rem 0 1.25rem;
    }
}

@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
        animation-duration: 0.01ms !important;
        transition-duration: 0.01ms !important;
        scroll-behavior: auto !important;
    }
}
EOF

# ---------------------------------------------------------------------------
# Okładki SVG (12 własnych, wektorowych grafik — działają offline, zero CDN)
# ---------------------------------------------------------------------------
write_cover() {
    local slug="$1" c1="$2" c3="$3" accent="$4" motif="$5" line1="$6" line2="$7"
    cat > "assets/images/covers/${slug}.svg" <<EOF
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 560" role="img" aria-label="${line1} ${line2}">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="${c1}"/>
      <stop offset="100%" stop-color="${c3}"/>
    </linearGradient>
    <radialGradient id="glow" cx="50%" cy="40%" r="55%">
      <stop offset="0%" stop-color="${accent}" stop-opacity="0.45"/>
      <stop offset="100%" stop-color="${accent}" stop-opacity="0"/>
    </radialGradient>
  </defs>
  <rect width="400" height="560" fill="url(#bg)"/>
  <rect width="400" height="560" fill="url(#glow)"/>
  <circle cx="200" cy="205" r="135" fill="none" stroke="${accent}" stroke-opacity="0.35" stroke-width="2"/>
  <circle cx="200" cy="205" r="105" fill="none" stroke="${accent}" stroke-opacity="0.2" stroke-width="1.5"/>
  <g fill="${accent}" stroke="${accent}" stroke-linejoin="round" stroke-linecap="round">
    ${motif}
  </g>
  <text x="32" y="452" font-family="Segoe UI, Arial, sans-serif" font-size="36" font-weight="800" fill="#ffffff" stroke="none" letter-spacing="-0.5">${line1}</text>
  <text x="32" y="495" font-family="Segoe UI, Arial, sans-serif" font-size="36" font-weight="800" fill="${accent}" stroke="none" letter-spacing="-0.5">${line2}</text>
  <rect x="32" y="515" width="54" height="4" rx="2" fill="${accent}" stroke="none"/>
</svg>
EOF
}

write_cover "hollow-knight" "#101622" "#26344a" "#dfe9f3" '
  <path d="M165 118 L142 78 L176 108 Z" stroke="none"/>
  <path d="M235 118 L258 78 L224 108 Z" stroke="none"/>
  <ellipse cx="200" cy="178" rx="48" ry="58" stroke="none" fill="#eef4ff"/>
  <ellipse cx="182" cy="182" rx="9" ry="14" fill="#101622" stroke="none"/>
  <ellipse cx="218" cy="182" rx="9" ry="14" fill="#101622" stroke="none"/>
  <path d="M190 236 L210 236 L200 320 Z" stroke="none" fill="#eef4ff"/>
  <line x1="200" y1="236" x2="200" y2="340" stroke="#eef4ff" stroke-width="4"/>
' "Hollow" "Knight"

write_cover "celeste" "#2d123d" "#7a2d67" "#ff8da1" '
  <polygon points="60,360 170,110 280,360" fill="#1f0b2e" stroke="#ff8da1" stroke-width="3"/>
  <polygon points="170,110 138,185 168,175 192,192 215,185" fill="#fff0f5" stroke="none"/>
  <circle cx="110" cy="95" r="10" stroke="none" fill="#ffd166"/>
  <circle cx="295" cy="135" r="7" stroke="none" fill="#ffd166"/>
  <circle cx="265" cy="70" r="5" stroke="none" fill="#ffd166"/>
' "Celeste" "STRAWBERRY"

write_cover "hades" "#2b0a0a" "#6d1717" "#ffb347" '
  <path d="M200 95 C245 145 275 175 265 235 C255 285 220 310 200 315 C180 310 145 285 135 235 C125 175 155 145 200 95 Z" stroke="none" fill="#ff6b35"/>
  <path d="M200 150 C225 185 238 205 232 242 C226 272 210 285 200 288 C190 285 174 272 168 242 C162 205 175 185 200 150 Z" stroke="none" fill="#ffd166"/>
  <path d="M160 115 L175 85 L195 105 L215 80 L230 110 Z" stroke="none" fill="#ffb347"/>
' "Hades" "ESCAPE"

write_cover "stardew-valley" "#123a2c" "#3d7a44" "#ffd166" '
  <rect x="135" y="190" width="130" height="110" rx="10" stroke="none" fill="#f4e4c1"/>
  <polygon points="115,195 200,120 285,195" stroke="none" fill="#e0563c"/>
  <rect x="185" y="250" width="30" height="50" rx="4" stroke="none" fill="#7a4a2b"/>
  <circle cx="200" cy="90" r="26" stroke="none" fill="#ffd166"/>
  <circle cx="120" cy="265" r="22" stroke="none" fill="#2e9e5b"/>
  <circle cx="280" cy="265" r="22" stroke="none" fill="#2e9e5b"/>
' "Stardew" "Valley"

write_cover "dead-cells" "#111d2c" "#183f5e" "#52e5c7" '
  <circle cx="200" cy="205" r="68" stroke="none" fill="#52e5c7"/>
  <circle cx="174" cy="195" r="16" fill="#111d2c" stroke="none"/>
  <circle cx="226" cy="195" r="16" fill="#111d2c" stroke="none"/>
  <rect x="182" y="245" width="12" height="26" stroke="none" fill="#52e5c7"/>
  <rect x="206" y="245" width="12" height="26" stroke="none" fill="#52e5c7"/>
  <path d="M115 290 Q200 250 285 290" fill="none" stroke="#52e5c7" stroke-width="8"/>
' "Dead" "Cells"

write_cover "undertale" "#0c0c0e" "#1e1b2b" "#ff4d6d" '
  <path d="M200 285 C120 230 110 160 150 140 C178 126 196 145 200 158 C204 145 222 126 250 140 C290 160 280 230 200 285 Z" stroke="none" fill="#ff4d6d"/>
  <path d="M160 185 L185 210 L175 220 L205 250" fill="none" stroke="#0c0c0e" stroke-width="5"/>
' "Undertale" "DETERMINATION"

write_cover "cuphead" "#4a0f0f" "#8f2424" "#ffd166" '
  <path d="M150 135 L250 135 L240 255 C238 275 220 285 200 285 C180 285 162 275 160 255 Z" stroke="none" fill="#fff5e1"/>
  <path d="M248 155 C288 155 288 225 242 225" fill="none" stroke="#fff5e1" stroke-width="14"/>
  <ellipse cx="200" cy="135" rx="56" ry="12" stroke="none" fill="#e8d4b0"/>
  <circle cx="182" cy="198" r="7" fill="#1a0b0b" stroke="none"/>
  <circle cx="218" cy="198" r="7" fill="#1a0b0b" stroke="none"/>
  <path d="M160 118 C165 95 190 92 195 112 Z" stroke="none"/>
' "Cuphead" "SHOWTIME"

write_cover "slay-the-spire" "#2a1547" "#56328a" "#c4b5fd" '
  <polygon points="110,315 145,165 200,105 255,165 290,315" fill="#2a1547" stroke="#c4b5fd" stroke-width="4"/>
  <rect x="180" y="240" width="40" height="75" fill="#c4b5fd" stroke="none"/>
  <polygon points="200,60 208,78 228,80 212,93 218,113 200,101 182,113 188,93 172,80 192,78" stroke="none" fill="#ffd166"/>
' "Slay the" "Spire"

write_cover "terraria" "#16332a" "#2f6046" "#7ef29d" '
  <polygon points="110,300 165,160 235,160 290,300" fill="#5d4331" stroke="#7ef29d" stroke-width="3"/>
  <polygon points="150,170 200,120 250,170" fill="#9fb6c9" stroke="none"/>
  <line x1="85" y1="310" x2="315" y2="310" stroke="#7ef29d" stroke-width="6"/>
  <circle cx="285" cy="95" r="20" stroke="none" fill="#e8fff0"/>
' "Terraria" "DIG DEEP"

write_cover "ori-and-the-blind-forest" "#0b1e33" "#1b4668" "#7dd3fc" '
  <circle cx="200" cy="175" r="64" stroke="none" fill="#bae6fd"/>
  <polygon points="158,125 140,95 172,112" stroke="none" fill="#bae6fd"/>
  <polygon points="242,125 260,95 228,112" stroke="none" fill="#bae6fd"/>
  <ellipse cx="176" cy="178" rx="9" ry="12" fill="#0b1e33" stroke="none"/>
  <ellipse cx="224" cy="178" rx="9" ry="12" fill="#0b1e33" stroke="none"/>
  <path d="M155 240 Q200 290 245 240" fill="none" stroke="#7dd3fc" stroke-width="5"/>
' "Ori" "Light"

write_cover "disco-elysium" "#33120d" "#7a3214" "#f59e0b" '
  <polygon points="120,120 280,120 260,265 200,320 140,265" fill="#1c0b08" stroke="#f59e0b" stroke-width="4"/>
  <line x1="165" y1="145" x2="190" y2="250" stroke="#f59e0b" stroke-width="6"/>
  <line x1="235" y1="145" x2="210" y2="250" stroke="#f59e0b" stroke-width="6"/>
  <circle cx="120" cy="90" r="8" stroke="none" fill="#fde68a"/>
  <circle cx="285" cy="85" r="12" stroke="none" fill="#fde68a"/>
' "Disco" "Elysium"

write_cover "dave-the-diver" "#06283d" "#0b5c78" "#38bdf8" '
  <path d="M130 195 C165 150 235 150 270 195 C235 240 165 240 130 195 Z" stroke="none" fill="#38bdf8"/>
  <polygon points="270,195 305,168 305,222" stroke="none" fill="#38bdf8"/>
  <circle cx="168" cy="190" r="7" fill="#06283d" stroke="none"/>
  <path d="M95 95 Q115 80 135 95 T175 95 T215 95 T255 95 T295 95" fill="none" stroke="#7dd3fc" stroke-width="4"/>
  <path d="M95 285 Q115 270 135 285 T175 285 T215 285 T255 285 T295 285" fill="none" stroke="#7dd3fc" stroke-width="4"/>
' "Dave the" "Diver"

# ---------------------------------------------------------------------------
# Testy funkcjonalne
# ---------------------------------------------------------------------------
cat > tests/Controller/GameControllerTest.php <<'EOF'
<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class GameControllerTest extends WebTestCase
{
    public function testHomeRedirectsToCatalog(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        self::assertResponseRedirects('/gry');
    }

    public function testCatalogRendersGamesInsideTurboFrame(): void
    {
        $client = static::createClient();
        $client->request('GET', '/gry');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('turbo-frame#games');
        self::assertSelectorExists('script[type="importmap"]');
        self::assertSelectorTextContains('.results-count strong', '12');
        // Na pierwszej stronie (9 na stronę) jest więcej niż jedna gra, ale mniej niż wszystkie 12.
        self::assertCount(9, $client->getCrawler()->filter('.game-card'));
    }

    public function testFilterByQueryAndGenre(): void
    {
        $client = static::createClient();
        $client->request('GET', '/gry', ['q' => 'Celeste']);

        self::assertResponseIsSuccessful();
        self::assertCount(1, $client->getCrawler()->filter('.game-card'));
        self::assertSelectorTextContains('.card-title', 'Celeste');

        $client->request('GET', '/gry', ['genre' => 'Roguelike']);
        self::assertResponseIsSuccessful();
        $cards = $client->getCrawler()->filter('.game-card .genre-pill');
        self::assertCount(2, $cards);
        foreach ($cards as $card) {
            self::assertSame('Roguelike', trim($card->textContent));
        }
    }

    public function testPaginationKeepsFilters(): void
    {
        $client = static::createClient();
        $client->request('GET', '/gry', ['sort' => 'title', 'page' => 2]);

        self::assertResponseIsSuccessful();
        self::assertCount(3, $client->getCrawler()->filter('.game-card'));
        self::assertSelectorExists('.page-current');
        self::assertSame('2', trim($client->getCrawler()->filter('.page-current')->text()));
    }

    public function testGameDetailAndNotFound(): void
    {
        $client = static::createClient();
        $client->request('GET', '/gry/hollow-knight');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Hollow Knight');
        self::assertSelectorTextContains('.detail-meta', 'Team Cherry');
        self::assertSelectorNotExists('turbo-frame#games');

        $client->request('GET', '/gry/nie-ma-takiej-gry-xyz');
        self::assertResponseStatusCodeSame(404);
    }
}
EOF

# -----------------------------------------------------------------------------
# 4. Start kontenerów, migracje, fixtures i testy
# -----------------------------------------------------------------------------
cat > .env.test.local <<'EOF'
# Plik lokalny nadpisujący .env.test (nie jest commitowany).
EOF
rm -f .env.test.local

if [[ -f .env.test ]]; then
    # Upewnij się, że w teście APP_SECRET jest ustawiony (Flex zwykle generuje go w .env.test).
    grep -q '^APP_SECRET=' .env.test || printf 'APP_SECRET=test_secret_for_functional_tests_123456\n' >> .env.test
fi

info "Uruchamianie kontenerów docker compose up -d --wait..."
docker compose up -d --wait

CONSOLE=(docker compose exec -T php php bin/console)

info "Kopiowanie zasobów publicznych i czyszczenie cache..."
${CONSOLE[@]} assets:install public
mkdir -p var/sessions var/log

info "Tworzenie migracji Doctrine z metadanych ORM..."
${CONSOLE[@]} cache:clear --no-warmup
${CONSOLE[@]} doctrine:migrations:diff --no-interaction --formatted

info "Uruchamianie migracji na bazie dev i testowej..."
${CONSOLE[@]} doctrine:database:create --if-not-exists --no-interaction
${CONSOLE[@]} doctrine:migrations:migrate --no-interaction

${CONSOLE[@]} doctrine:database:create --env=test --if-not-exists --no-interaction
${CONSOLE[@]} doctrine:migrations:migrate --env=test --no-interaction

info "Ładowanie fixtures z przykładowymi grami indie..."
${CONSOLE[@]} doctrine:fixtures:load --no-interaction --purge-with-truncate
${CONSOLE[@]} doctrine:fixtures:load --env=test --no-interaction --purge-with-truncate

info "Walidacja schematu, kontenera i szablonów..."
${CONSOLE[@]} doctrine:schema:validate
${CONSOLE[@]} lint:container
${CONSOLE[@]} lint:twig templates
${CONSOLE[@]} lint:yaml config

info "Uruchamianie testów PHPUnit (środowisko test, baza game_catalog_test)..."
docker compose exec -T php env APP_ENV=test php bin/phpunit

# -----------------------------------------------------------------------------
# 5. Pliki pomocnicze: Makefile i README
# -----------------------------------------------------------------------------
cat > Makefile <<'EOF'
COMPOSE ?= docker compose
EXEC    := $(COMPOSE) exec -T php
CONSOLE := $(EXEC) php bin/console

.DEFAULT_GOAL := help
.PHONY: help init up down restart build ps logs shell composer console cache cc migrate diff fixtures test assets lint

help: ## Pokaż listę dostępnych komend
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  make %-12s %s\n", $$1, $$2}'

init: ## Przygotuj projekt po sklonowaniu repo (vendor, baza, migracje, fixtures)
	$(COMPOSE) up -d --build --wait
	$(EXEC) composer install --no-interaction
	$(EXEC) php bin/console importmap:install --no-interaction
	$(CONSOLE) doctrine:database:create --if-not-exists --no-interaction
	$(CONSOLE) doctrine:migrations:migrate --no-interaction
	$(CONSOLE) doctrine:fixtures:load --no-interaction --purge-with-truncate

up: ## Uruchom kontenery w tle (docker compose up -d --wait)
	$(COMPOSE) up -d --wait

down: ## Zatrzymaj i usuń kontenery (wolumen z bazą zostaje)
	$(COMPOSE) down

restart: ## Zrestartuj kontenery
	$(COMPOSE) restart

build: ## Przebuduj obraz PHP i uruchom stack
	$(COMPOSE) build php
	$(COMPOSE) up -d --wait

ps: ## Pokaż status kontenerów
	$(COMPOSE) ps

logs: ## Podglądaj logi kontenerów na żywo
	$(COMPOSE) logs -f --tail=100

shell: ## Wejdź do powłoki kontenera PHP
	$(COMPOSE) exec php bash

composer: ## Uruchom Composera w kontenerze PHP (np. make composer c="require ...")
	$(EXEC) composer $(c)

console: ## Uruchom bin/console z parametrem c (np. make console c="debug:router")
	$(CONSOLE) $(c)

cache cc: ## Wyczyść cache aplikacji
	$(CONSOLE) cache:clear

migrate: ## Wykonaj oczekujące migracje Doctrine
	$(CONSOLE) doctrine:migrations:migrate --no-interaction

diff: ## Wygeneruj nową migrację z różnic schematu ORM
	$(CONSOLE) doctrine:migrations:diff --no-interaction --formatted

fixtures: ## Załaduj ponownie fixtures na bazie dev (czyści tabele gier!)
	$(CONSOLE) doctrine:fixtures:load --no-interaction --purge-with-truncate

test: ## Przygotuj bazę testową i uruchom PHPUnit
	$(CONSOLE) doctrine:database:create --env=test --if-not-exists --no-interaction
	$(CONSOLE) doctrine:migrations:migrate --env=test --no-interaction
	$(CONSOLE) doctrine:fixtures:load --env=test --no-interaction --purge-with-truncate
	$(EXEC) env APP_ENV=test php bin/phpunit

assets: ## Skompiluj assety produkcyjne (AssetMapper, bez Node.js)
	$(CONSOLE) asset-map:compile

lint: ## Sprawdź kontener DI, szablony Twig, YAML i spójność schematu bazy
	$(CONSOLE) lint:container
	$(CONSOLE) lint:twig templates
	$(CONSOLE) lint:yaml config
	$(CONSOLE) doctrine:schema:validate
EOF

cat > README.md <<EOF
# IndieShelf: szkielet katalogu gier indie

Szkielet aplikacji webowej w **Symfony 8.2**, **PHP 8.4** i **Symfony UX** (Turbo Frames + Stimulus), oparty o **AssetMapper + Importmap**. Nie wymaga Node.js ani bundlera.

## Stack

- **Symfony 8.2** z Twigiem, Doctrine ORM, migracjami i walidatorem
- **Symfony UX Turbo** (\`symfony/ux-turbo\`): nawigacja Turbo Drive oraz katalog w \`<turbo-frame id="games">\`
- **Stimulus** (\`symfony/stimulus-bundle\`): kontroler \`filter_form_controller.js\` (debounce wyszukiwania, automatyczne wysyłanie formularza przy zmianie filtrów, przywracanie fokusu)
- **AssetMapper + Importmap**: CSS, JavaScript i okładki SVG serwowane lokalnie bez CDN
- **PostgreSQL 16** w kontenerze Docker (lokalnie dostępny na \`127.0.0.1:${DB_PORT}\`)
- **PHPUnit** i **Docker Compose + Makefile**

## Instalacja od zera (z pustego katalogu)

Wymagania na komputerze hosta: Docker z wtyczką Compose v2, \`make\`, \`python3\` oraz \`curl\`.

\`\`\`bash
./install.sh
\`\`\`

Instalator buduje obraz PHP 8.4-FPM, instaluje Symfony 8.2 przez Composera, tworzy migrację, ładuje fixtures (12 gier indie), uruchamia testy i sprawdza odpowiedź HTTP przez Nginx.
Automatycznie dobiera wolne porty: HTTP zaczynając od \`8080\` oraz PostgreSQL zaczynając od \`5433\`. Wybrane porty zapisuje w pliku \`.env\` (\`HTTP_PORT\`, \`DB_PORT\`).

Po instalacji katalog jest dostępny pod adresem: **http://localhost:${HTTP_PORT}/gry**

## Obsługa przez \`make\` i \`docker compose\`

Wszystkie polecenia z poziomu \`Makefile\` mają odpowiednik w czystym \`docker compose\`. Możesz używać obu sposobów zamiennie.

\`\`\`bash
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
\`\`\`

Dodatkowe targety pomocnicze z argumentem \`c="..."\`:

\`\`\`bash
make console c="debug:router"
make composer c="require symfony/ux-autocomplete"
\`\`\`

Jeśli projekt trafi do repozytorium git i zostanie sklonowany bez \`vendor/\`, przygotowanie środowiska robi \`make init\`.

## Struktura aplikacji

| Ścieżka | Opis |
| --- | --- |
| \`src/Entity/Game.php\` | Encja gry: tytuł, slug, opis, tagline, twórca, gatunek, tagi (JSON), data premiery, okładka, link do sklepu, flaga polecana |
| \`src/Repository/GameRepository.php\` | Wyszukiwanie tekstowe, filtr gatunku, whitelistowa lista sortowań, stronicowanie, podobne gry |
| \`src/Controller/GameController.php\` | Trasy \`/\` (przekierowanie), \`/gry\` (katalog) oraz \`/gry/{slug}\` (szczegóły) |
| \`templates/game/index.html.twig\` | Widok katalogu w \`<turbo-frame id="games" data-turbo-action="advance">\` |
| \`templates/game/show.html.twig\` | Widok szczegółów gry (pełna strona; linki z karty mają \`data-turbo-frame="_top"\`) |
| \`assets/controllers/filter_form_controller.js\` | Kontroler Stimulus obsługujący filtrowanie formularza |
| \`assets/styles/app.css\` | Ciemny motyw w czystym CSS (zmienne CSS, CSS Grid, responsywność) |
| \`assets/images/covers/\` | Lokalne ilustracje SVG okładek (12 plików) |
| \`migrations/\` | Migracje Doctrine wygenerowane z metadanych ORM |
| \`tests/Controller/GameControllerTest.php\` | Testy funkcjonalne listy, filtrów, paginacji i szczegółów |

## Jak działa filtrowanie z Turbo Frames

1. Formularz filtrów, chipy gatunków, lista wyników i stronicowanie znajdują się wewnątrz jednego \`<turbo-frame id="games">\`, więc każda zmiana aktualizuje także stan kontrolek formularza.
2. Atrybut \`data-turbo-action="advance"\` aktualizuje adres w pasku przeglądarki (\`?q=...&genre=...\`), dzięki czemu przyciski Wstecz/Dalej działają zgodnie z oczekiwaniami.
3. Linki do szczegółów gry mają \`data-turbo-frame="_top"\`, więc otwierają pełną stronę szczegółów poza ramką \`games\`.
4. Bez JavaScriptu aplikacja nadal działa: formularz GET i klasyczne linki zwracają filtrowane strony HTML.

## OpenSpec — specyfikacja całości systemu (po polsku)

W katalogu \`openspec/\` znajduje się pełna specyfikacja zachowania tego szkieletu, prowadzona w formacie [OpenSpec](https://github.com/Fission-AI/OpenSpec) (schemat \`spec-driven\`) i pisana **po polsku**:

| Plik specyfikacji | Zakres |
| --- | --- |
| \`openspec/specs/katalog-gier/spec.md\` | Widok \`/gry\`, przekierowanie \`/\`, karty gier, nawigacja, odmiana liczby wyników, stan pusty |
| \`openspec/specs/filtrowanie-i-sortowanie/spec.md\` | Wyszukiwanie \`q\`, filtr \`genre\`, whitelist \`sort\` (4 opcje), paginacja po 9, chipy, czyszczenie |
| \`openspec/specs/szczegoly-gry/spec.md\` | Widok \`/gry/{slug}\`, metadane, tagi, link do sklepu, podobne gry, błąd 404 |
| \`openspec/specs/turbo-stimulus-i-assety/spec.md\` | Turbo Frame \`games\`, Stimulus \`filter-form\` (debounce 350 ms, fokus), Importmap, ciemny CSS |
| \`openspec/specs/model-i-dane-gier/spec.md\` | Encja \`Game\`, walidacje, migracje, baza \`_test\`, 12 gier z fixtures, okładki SVG, testy |
| \`openspec/specs/srodowisko-docker-i-instalator/spec.md\` | Docker Compose, Makefile, \`install.sh\`, uprawnienia UID/GID, zakaz deployu i Node.js |

Ważne szczegóły:

- **Język**: cała treść jest po polsku; po angielsku pozostają jedynie wymagane przez walidator nagłówki strukturalne (\`## Purpose\`, \`### Requirement:\`, \`#### Scenario:\`), kroki \`WHEN\`/\`THEN\` i słowa \`SHALL\`/\`MUST\`. Regułę tę wymusza też \`openspec/config.yaml\`.
- **Skille dla OpenCode**: w \`.agents/skills/\` znajdują się gotowe skille OpenSpec (\`openspec-propose\`, \`openspec-apply-change\` i inne), a szczegółowy opis workflow jest w \`AGENTS.md\`.
- **Walidacja specyfikacji (opcjonalnie, tylko przy edycji speców)**: aplikacja nie potrzebuje Node.js. Jeśli chcesz sprawdzić spójność plików specyfikacji z komputera z Node.js, uruchom:
  \`\`\`bash
  OPENSPEC_TELEMETRY=0 npx -y @fission-ai/openspec@latest validate --all --strict --no-interactive
  \`\`\`

## Konfiguracja i rozwiązywanie problemów

- **Zmiana portów**: edytuj \`HTTP_PORT\` lub \`DB_PORT\` w pliku \`.env\`, a następnie uruchom \`make up\` (lub \`docker compose up -d\`).
- **Błąd połączenia z bazą z zewnątrz Dockera**: PostgreSQL w kontenerze nasłuchuje na \`127.0.0.1:${DB_PORT}\` (użytkownik \`app\`, baza \`game_catalog\`). Wewnątrz sieci Compose hostem bazy jest \`database\`, port \`5432\`.
- **Uprawnienia do \`var/\`**: kontener PHP uruchamia się z Twoim UID/GID (\`USER_ID\`, \`GROUP_ID\` w \`.env\`), więc pliki cache nie należą do roota.
- **Assety w trybie dev i prod**: w \`dev\` assety serwuje AssetMapper przez Symfony (fallback Nginx do \`index.php\`). Przed uruchomieniem w \`APP_ENV=prod\` wykonaj \`make assets\` (czyli \`asset-map:compile\`).
EOF

# -----------------------------------------------------------------------------
# 6. OpenSpec — specyfikacja całości systemu po polsku + skille dla OpenCode
# -----------------------------------------------------------------------------

info "Tworzenie specyfikacji OpenSpec po polsku (openspec/) i skilli asystenta (.agents/skills/)..."

mkdir -p openspec/changes/archive .agents

touch openspec/changes/archive/.gitkeep

mkdir -p "$(dirname 'openspec/config.yaml')"
cat > openspec/config.yaml <<'EOF'
schema: spec-driven

context: |
  Language: Polish (pl-PL)
  All artifacts must be written in Polish (pl-PL).
  Keep OpenSpec structural headings and SHALL/MUST keywords in English.
  Nagłówki strukturalne OpenSpec (Purpose, Requirements, ADDED/MODIFIED/REMOVED/RENAMED Requirements,
  Requirement:, Scenario:) oraz kroki WHEN, GIVEN, THEN, AND i słowa normatywne SHALL/MUST pozostawiaj
  po angielsku, ponieważ wymaga tego parser i walidator OpenSpec. Całą resztę treści (Purpose, nazwy
  wymagań i scenariuszy, opisy, propozycje, decyzje projektowe, zadania) pisz w całości po polsku.

  Kontekst projektu (IndieShelf — katalog gier indie):
  - Backend: PHP 8.4, Symfony 8.2 (na sztywno wersja 8.2.*), Doctrine ORM, migracje Doctrine, Doctrine Fixtures.
  - Frontend: Symfony UX Turbo (Turbo Frames i Turbo Drive) oraz Stimulus, AssetMapper i Importmap.
    Bez Node.js, bez npm/webpack/Vite i bez frameworków CSS — autorski ciemny arkusz CSS w assets/styles/app.css.
  - Baza danych: PostgreSQL 16 (baza dev `game_catalog`, baza testowa `game_catalog_test` przez dbname_suffix `_test`).
  - Uruchamianie lokalne: wyłącznie Docker Compose (`compose.yaml` z usługami `php`, `nginx`, `database`),
    dodatkowo wygodne komendy w `Makefile` (`make up`, `make test`, `make fixtures` itd.).
    Wszystkie komendy PHP, Composer i bin/console uruchamiaj w kontenerze `php` (na hoście może być inna wersja PHP).
  - Instalacja od zera: samodzielny skrypt `install.sh` tworzy cały projekt z pustego katalogu.
  - Zakazy: żadnego dostosowywania aplikacji pod hosting deployowy, żadnych skryptów deployowych na Mikrusa
    czy Cytrusa, żadnych katalogów `deploy/`, plików `.deploy.env` i `deploy-cytrus.sh`.

rules:
  proposal:
    - Pisz propozycję w całości po polsku, zwięźle i konkretnie (sekcje Why, What Changes, Capabilities, Impact).
    - W Capabilities podawaj trwałe ścieżki zdolności w kebab-case zgodne z istniejącymi katalogami w openspec/specs/.
  specs:
    - Pisz treść wymagań i scenariuszy po polsku; używaj normatywnych słów SHALL lub MUST w każdym wymaganiu.
    - Każdy opis wymagania ma maksymalnie 500 znaków i opisuje jedno zachowanie obserwowalne z zewnątrz.
    - Każdy wymóg ma co najmniej jeden scenariusz `#### Scenario:` z krokami `- **WHEN**` oraz `- **THEN**` (opcjonalnie GIVEN/AND).
    - W sekcji Purpose nowej zdolności napisz 1–2 zdania po polsku o długości co najmniej 50 znaków.
  design:
    - Pisz decyzje techniczne, kontekst i kompromisy po polsku, z uzasadnieniem wyboru względem prostych alternatyw.
  tasks:
    - Pisz listę zadań po polsku w formacie `- [ ] X.Y Opis zadania` wraz ze sposobem weryfikacji (komenda, test lub obserwowalny efekt).

skillsScope: project
EOF

mkdir -p "$(dirname 'openspec/specs/filtrowanie-i-sortowanie/spec.md')"
cat > openspec/specs/filtrowanie-i-sortowanie/spec.md <<'EOF'
# Filtrowanie, sortowanie i paginacja Specification

## Purpose

Zdolność określa reguły zawężania, porządkowania i dzielenia listy gier na strony w katalogu (`q`, `genre`, `sort`, `page`), bezpieczeństwo sortowania opartego na białej liście oraz spójność kontrolek formularza, chipów gatunków i odnośników stronicowania.

## Requirements

### Requirement: Wyszukiwanie tekstowe po frazie q

System SHALL filtrować gry parametrem `q` bez rozróżniania wielkości liter, wyszukując podciąg w tytule, zajawce (`tagline`), pełnym opisie lub nazwie twórcy (`developer`); fraza po `trim()` jest otaczana `%` i porównywana niezależnie na tych polach.

#### Scenario: Fraza pasująca do tytułu bez względu na wielkość liter

- **WHEN** klient pobiera `/gry?q=celeste`
- **THEN** otrzymuje dokładnie jedną kartę `.game-card` z tytułem „Celeste”

#### Scenario: Fraza pasująca do nazwy twórcy

- **WHEN** klient pobiera `/gry?q=Team+Cherry`
- **THEN** w wynikach znajduje się karta gry „Hollow Knight”

#### Scenario: Fraza zawierająca tylko białe znaki

- **WHEN** klient pobiera `/gry?q=+++`
- **THEN** parametr po usunięciu białych znaków jest pusty, więc filtr tekstowy nie zawęża listy

#### Scenario: Frazy wyszukiwania nie używają surowego SQL z parametru użytkownika

- **WHEN** klient podaje w `q` znaki specjalne SQL, np. `%'; DROP TABLE games;--`
- **THEN** zapytanie jest wykonywane z parametrem związanym, tabela `games` pozostaje nietknięta i strona odpowiada kodem `200`

### Requirement: Filtrowanie po gatunku

System SHALL filtrować listę parametrem `genre` przez dokładne dopasowanie wartości gatunku po usunięciu białych znaków z brzegów; pusty parametr `genre` oznacza brak zawężenia gatunkowego, a filtr `q` i filtr `genre` mają się łączyć warunkiem koniunkcji (AND).

#### Scenario: Filtrowanie gatunku Roguelike

- **WHEN** klient pobiera `/gry?genre=Roguelike`
- **THEN** otrzymuje dokładnie 2 karty `.game-card`, a każda ma `.genre-pill` o wartości „Roguelike”

#### Scenario: Jednoczesne wyszukiwanie i filtr gatunku

- **WHEN** klient pobiera `/gry?genre=Roguelike&q=Hades`
- **THEN** otrzymuje tylko gry z gatunku Roguelike pasujące do frazy „Hades” (dokładnie 1 grę — Hades)

### Requirement: Lista gatunków z licznikami gier

System SHALL budować listę wszystkich gatunków obecnych w bazie w kolejności alfabetycznej wraz z liczbą gier każdego gatunku i pokazywać ją zarówno w polu `<select name="genre">` (z opcją „Wszystkie gatunki” oraz formatowaniem `Nazwa (liczba)`), jak i w pasku chipów `.genre-chips`.

#### Scenario: Liczniki na chipach odpowiadają danym z bazy

- **WHEN** klient pobiera `/gry` przy domyślnych 12 grach z fixtures
- **THEN** chip „Roguelike” zawiera licznik `2`, chip „Platformówka” licznik `1`, a gatunki są posortowane alfabetycznie

#### Scenario: Aktywny stan chipa i komunikat filtru

- **WHEN** klient pobiera `/gry?genre=Roguelike`
- **THEN** chip „Roguelike” ma klasę `chip-active`, a chip „Wszystkie” nie ma tej klasy
- **AND** w `.results-bar` widoczna jest etykieta aktywnego filtru „Gatunek: Roguelike”

### Requirement: Sortowanie wyłącznie z białej listy czterech porządków

System SHALL akceptować wyłącznie klucze `featured` (Polecane), `newest` (Najnowsze premiery), `oldest` (Najstarsze premiery) i `title` (Tytuł A–Z); każda inna wartość parametru `sort` SHALL być zamieniana na `featured`, a klucze z listy mapowane na stałe wyrażenia `ORDER BY` w repozytorium.

#### Scenario: Domyślne sortowanie polecanych

- **WHEN** klient pobiera `/gry` bez parametru `sort`
- **THEN** jako pierwsze na liście pojawiają się gry z `featured = true` posortowane od najnowszej daty premiery, a potem alfabetycznie

#### Scenario: Sortowanie alfabetyczne tytułów

- **WHEN** klient pobiera `/gry?sort=title`
- **THEN** pierwszą kartą na stronie jest „Celeste”, a kolejne karty układają się alfabetycznie po tytule

#### Scenario: Sortowanie od najnowszych i od najstarszych premier

- **WHEN** klient pobiera `/gry?sort=oldest`
- **THEN** pierwszą grą jest „Terraria” (premiera 2011-05-16)

#### Scenario: Odrzucenie nieznanej wartości sortowania

- **WHEN** klient pobiera `/gry?sort=g.title;DELETE`
- **THEN** system stosuje sortowanie `featured`, opcja „Polecane” w `<select>` ma atrybut `selected` i strona odpowiada kodem `200`

### Requirement: Stronicowanie po 9 gier na stronę

System SHALL wyświetlać maksymalnie 9 gier na stronie (`PER_PAGE = 9`); nawigacja `.pagination` jest renderowana tylko wtedy, gdy liczba stron `pages` jest większa niż 1, a linki stron zachowują parametry `sort` zawsze oraz `q` i `genre`, gdy są niepuste.

#### Scenario: Pierwsza strona katalogu

- **WHEN** klient pobiera `/gry` przy 12 grach
- **THEN** strona zawiera 9 kart `.game-card`, nawigację z 2 numerami stron i nieaktywny przycisk „← Poprzednia”

#### Scenario: Druga strona sortowania alfabetycznego

- **WHEN** klient pobiera `/gry?sort=title&page=2` przy 12 grach w bazie
- **THEN** strona zawiera dokładnie 3 karty `.game-card` (Stardew Valley, Terraria, Undertale) i `.page-current` z wartością `2`

#### Scenario: Link stronicowania przenosi aktywne filtry

- **WHEN** klient pobiera stronę katalogu z parametrami `q`, `genre`, `sort` i liczbą stron `pages` większą niż 1
- **THEN** każdy link numeru strony w `.pagination` zawiera w `href` parametry `sort` oraz niepuste `q` i `genre` oraz właściwy numer `page`

#### Scenario: Stan przycisków na ostatniej stronie

- **WHEN** klient pobiera `/gry?page=2` przy 12 grach
- **THEN** przycisk „Następna →” jest wyłączonym elementem `<span>` bez odnośnika, a „← Poprzednia” jest linkiem z `rel="prev"` do strony 1

### Requirement: Normalizacja numeru strony do dozwolonego zakresu

System SHALL korygować numery stron spoza zakresu: wartości mniejsze od 1 oraz niepoprawne liczbowo są traktowane jako strona `1`, a numery większe od `pages` są obcinane do ostatniej dostępnej strony (`pages >= 1` nawet przy zerze wyników).

#### Scenario: Strona ujemna lub zerowa

- **WHEN** klient pobiera `/gry?page=0` lub `/gry?page=-5`
- **THEN** serwer odpowiada kodem `200` i zwraca pierwszą stronę z 9 kartami oraz `.page-current` równym `1`

#### Scenario: Strona poza zakresem

- **WHEN** klient pobiera `/gry?page=999`
- **THEN** serwer odpowiada kodem `200` i zwraca ostatnią stronę (strona 2 z 3 kartami przy 12 grach)

#### Scenario: Brak stronicowania gdy wyniki mieszczą się na jednej stronie

- **WHEN** klient pobiera `/gry?genre=Platformówka` (1 gra w bazie)
- **THEN** strona pokazuje 1 kartę i nie zawiera elementu `nav.pagination`

### Requirement: Czyszczenie filtrów i spójność chipów z sortowaniem

Formularz filtrów SHALL mieć przycisk wysyłający „Filtruj” oraz warunkowy odnośnik „Wyczyść” widoczny tylko przy aktywnych filtrach (niepuste `q` lub `genre`, albo `sort` inne niż `featured`); chipy gatunków zachowują bieżące `q` i `sort` oraz resetują numer strony.

#### Scenario: Przycisk Wyczyść przy domyślnym widoku

- **WHEN** klient pobiera `/gry` bez parametrów
- **THEN** w panelu filtrów nie ma odnośnika „Wyczyść”

#### Scenario: Przycisk Wyczyść przy zmienionym sortowaniu

- **WHEN** klient pobiera `/gry?sort=newest`
- **THEN** w panelu filtrów pojawia się odnośnik „Wyczyść” prowadzący do `/gry`

#### Scenario: Chip gatunku zachowuje frazę i sortowanie, ale wraca na pierwszą stronę

- **WHEN** użytkownik na adresie `/gry?q=the&sort=title&page=2` klika chip gatunku np. „RPG”
- **THEN** adres chipa prowadzi do `/gry` z parametrami `q=the`, `sort=title` i `genre=RPG` bez parametru `page`
EOF

mkdir -p "$(dirname 'openspec/specs/katalog-gier/spec.md')"
cat > openspec/specs/katalog-gier/spec.md <<'EOF'
# Katalog gier Specification

## Purpose

Zdolność definiuje publiczny, dostępny pod `/gry` katalog gier indie (IndieShelf): sposób prezentacji listy kart, paska nawigacji, podsumowania wyników, komunikatów o pustym stanie oraz zachowanie linków prowadzących do stron szczegółów.

## Requirements

### Requirement: Dostępność strony katalogu pod adresem /gry

System SHALL udostępniać stronę katalogu pod ścieżką `/gry` dla żądań HTTP GET i odpowiadać kodem `200 OK` dokumentem HTML z atrybutem `lang="pl"` oraz ramką `<turbo-frame id="games">` zawierającą listę kart gier.

#### Scenario: Wejście bezpośrednio na katalog

- **WHEN** klient wysyła żądanie `GET /gry`
- **THEN** serwer odpowiada kodem `200` i stroną HTML z elementem `turbo-frame#games`
- **AND** wewnątrz ramki znajdują się karty `.game-card` pasujące do bieżących filtrów

#### Scenario: Wejście z filtrem w parametrach zapytania

- **WHEN** klient wysyła żądanie `GET /gry?q=Celeste`
- **THEN** serwer odpowiada kodem `200` z wynikami ograniczonymi do pasującej gry wewnątrz `turbo-frame#games`

### Requirement: Przekierowanie strony głównej do katalogu

System SHALL przekierowywać żądanie `GET /` do ścieżki `/gry` za pomocą odpowiedzi przekierowania HTTP (kod `302` z nagłówkiem `Location` wskazującym `/gry`).

#### Scenario: Otwarcie adresu głównego serwisu

- **WHEN** klient wysyła żądanie `GET /`
- **THEN** serwer odpowiada kodem przekierowania `302`
- **AND** nagłówek `Location` ma wartość `/gry`

### Requirement: Stały nagłówek, nawigacja i stopka serwisu

Każda pełna strona SHALL zawierać nagłówek z logo „IndieShelf” linkującym do `/gry`, nawigację z odnośnikiem „Katalog gier” (`/gry`) oraz „Premiery” (`/gry?sort=newest`), znacznik technologii oraz stopkę z informacją o stosie technologicznym.

#### Scenario: Nawigacja do najnowszych premier z nagłówka

- **WHEN** użytkownik na dowolnej stronie serwisu przechodzi pod odnośnik „Premiery”
- **THEN** otwiera adres `/gry?sort=newest` z wybranym sortowaniem „Najnowsze premiery”

#### Scenario: Powrót do pełnego katalogu przez logo

- **WHEN** użytkownik kliknie logo „IndieShelf” w nagłówku
- **THEN** przechodzi do ścieżki `/gry`

### Requirement: Prezentacja karty pojedynczej gry

Każda karta `.game-card` SHALL wyświetlać okładkę SVG (`asset(game.coverImage)` z opisem alternatywnym i wymiarami), gatunek, rok premiery, tytuł w nagłówku `h2`, nazwę twórcy oraz zajawkę (`tagline`), a dla gier polecanych także odznakę „★ Polecane”.

#### Scenario: Karta gry polecanej

- **WHEN** katalog wyświetla kartę gry z flagą `featured = true` (np. Hollow Knight)
- **THEN** karta zawiera element `.badge-featured` z tekstem „★ Polecane”
- **AND** pokazuje okładkę, gatunek, rok premiery, tytuł, twórcę i zajawkę

#### Scenario: Karta gry niepolecanej

- **WHEN** katalog wyświetla kartę gry z flagą `featured = false` (np. Undertale)
- **THEN** karta nie zawiera elementu `.badge-featured`
- **AND** nadal zawiera okładkę, gatunek, rok premiery, tytuł, twórcę i zajawkę

### Requirement: Linki z karty prowadzą do pełnej strony szczegółów poza ramką

Wszystkie odnośniki na karcie prowadzące do `/gry/{slug}` (okładka, tytuł oraz przycisk „Zobacz szczegóły”) SHALL mieć atrybut `data-turbo-frame="_top"`, aby przejście odbywało się na pełną stronę szczegółów.

#### Scenario: Kliknięcie tytułu gry w karcie

- **WHEN** użytkownik z aktywnym Turbo kliknie tytuł gry na karcie
- **THEN** link ma `data-turbo-frame="_top"`, więc przeglądarka ładuje pełny dokument `/gry/{slug}` poza ramką `games`

### Requirement: Pasek podsumowania liczby wyników po polsku

System SHALL wyświetlać w `.results-count` liczbę wszystkich pasujących gier (nie tylko bieżącej strony) z poprawną odmianą słowa „gra” (`grę` dla 1, `gry` dla 2–4 poza 12–14, `gier` w pozostałych przypadkach) oraz komunikat „Brak gier spełniających kryteria”, gdy liczba wynosi zero.

#### Scenario: Pełny katalog bez filtrów

- **WHEN** klient pobiera `/gry` przy 12 grach w bazie
- **THEN** wskaźnik liczby wyników pokazuje `12` z formą „gier”

#### Scenario: Dokładnie jedna pasująca gra

- **WHEN** klient pobiera `/gry?q=Celeste`
- **THEN** wskaźnik liczby wyników pokazuje `1` z formą „grę”

#### Scenario: Brak pasujących wyników

- **WHEN** klient pobiera `/gry?q=nieistniejacytytulxyz`
- **THEN** pasek wyników zawiera tekst „Brak gier spełniających kryteria”

### Requirement: Komunikat i akcja dla pustego wyniku wyszukiwania

Gdy liczba pasujących gier wynosi `0`, system SHALL wyświetlić blok `.empty-state` z nagłówkiem „Nie znaleźliśmy takiej gry”, podpowiedzią i przyciskiem „Pokaż wszystkie gry” prowadzącym do `/gry` bez parametrów, zamiast pustej siatki kart.

#### Scenario: Wyświetlenie pustego stanu i powrót do pełnej listy

- **WHEN** klient pobiera `/gry?genre=NieistniejacyGatunek`
- **THEN** strona zawiera `.empty-state` i nie zawiera żadnej karty `.game-card`
- **AND** link „Pokaż wszystkie gry” prowadzi do `/gry`, które zwraca pełną pierwszą stronę katalogu

#### Scenario: Brak stronicowania przy pustym wyniku

- **WHEN** wyszukiwanie nie zwraca żadnej gry
- **THEN** sekcja `<nav class="pagination">` nie jest renderowana na stronie
EOF

mkdir -p "$(dirname 'openspec/specs/model-i-dane-gier/spec.md')"
cat > openspec/specs/model-i-dane-gier/spec.md <<'EOF'
# Model danych i dane początkowe Specification

## Purpose

Zdolność definiuje model encji gry i tabeli `games` w PostgreSQL, reguły walidacji i unikalności, migracje Doctrine, izolację bazy testowej, deterministyczny zestaw 12 gier z okładkami SVG oraz testy funkcjonalne weryfikujące działanie katalogu.

## Requirements

### Requirement: Model encji Game i mapowanie na tabelę games

Encja `App\Entity\Game` SHALL mapować tabelę `games` z kluczem głównym `id` (int, autoinkrementacja) i kolumnami: `title` (180), `slug` (200, unikalny), `tagline` (255), `description` (text), `developer` (150), `genre` (60, indeks `idx_game_genre`), `tags` (json), `releaseDate` (`date_immutable`), `coverImage` (255), `storeUrl` (255, nullable), `featured` (bool) oraz `createdAt` (`datetime_immutable`).

#### Scenario: Kolumny i indeksy odpowiadają metadanym ORM

- **WHEN** wykonany zostanie `doctrine:schema:validate` po migracjach
- **THEN** walidacja mapowania i synchronizacji schematu bazy z metadanymi zwraca wynik pozytywny

#### Scenario: Wartości domyślne nowego obiektu

- **WHEN** utworzony zostanie nowy obiekt `Game` przez konstruktor bez wywoływania setterów
- **THEN** `isFeatured()` zwraca `false`, `getTags()` zwraca pustą tablicę, `storeUrl` wynosi `null`, a `createdAt` oraz `releaseDate` są zainicjowane obiektami daty

### Requirement: Walidacja pól i unikalność sluga

System SHALL wymuszać `NotBlank` na tytule, slugu, zajawce, opisie, twórcy i gatunku, limity długości zgodne z kolumnami, format sluga wyłącznie z małych liter, cyfr i pojedynczych myślników, listę tagów jako stringi (max 60 znaków), wymagalność daty premiery oraz unikalność `slug` na poziomie bazy i walidatora `UniqueEntity`.

#### Scenario: Odrzucenie sluga z wielkimi literami lub spacjami

- **WHEN** walidowana jest gra ze slugiem `Hollow Knight` lub `Hollow_Knight`
- **THEN** naruszona zostaje reguła wyrażenia regularnego sluga i walidacja zwraca błąd

#### Scenario: Odrzucenie zduplikowanego sluga

- **WHEN** dodawana jest druga gra o slugu już istniejącym w tabeli `games`
- **THEN** walidator `UniqueEntity` zgłasza naruszenie z komunikatem „Gra o tym adresie URL (slug) już istnieje.”

#### Scenario: Deduplikacja i reindexacja tagów w setterze

- **WHEN** dla gry wywołane zostanie `setTags(['RPG', 'Pixel art', 'RPG'])`
- **THEN** `getTags()` zwraca listę z indeksami od zera `['RPG', 'Pixel art']` bez powtórzeń

### Requirement: Migracje Doctrine w katalogu migrations

Projekt SHALL przechowywać migracje w katalogu `migrations/` z przestrzenią nazw `App\Migrations` (skonfigurowaną w `config/packages/doctrine_migrations.yaml`) i korzystać z bazy PostgreSQL 16 z jawnym `server_version: '16'` oraz strategią nazewniczą `underscore`.

#### Scenario: Wykonanie migracji od zera na czystej bazie

- **WHEN** na pustej bazie uruchomione zostanie `doctrine:migrations:migrate --no-interaction`
- **THEN** migracje tworzą tabelę `games` (z indeksami i sekwencją klucza głównego) oraz tabelę rejestru wersji Doctrine

### Requirement: Oddzielna baza danych dla środowiska testowego

W konfiguracji `when@test` Doctrine SHALL dodawać sufiks `_test` do nazwy bazy danych, tak aby testy funkcjonalne operowały na bazie `game_catalog_test`, a nigdy na deweloperskiej bazie `game_catalog`.

#### Scenario: Testy nie naruszają bazy deweloperskiej

- **WHEN** uruchomione zostaną testy PHPUnit z migracjami i fixtures środowiska `test`
- **THEN** po ich zakończeniu baza `game_catalog` nadal zawiera komplet 12 gier z fixtures

### Requirement: Zestaw 12 przykładowych gier w fixtures

Klasa `App\DataFixtures\AppFixtures` (aktywna w środowiskach `dev` i `test`) SHALL dodawać dokładnie 12 gier z polskimi opisami i tagami: Hollow Knight, Celeste, Hades, Stardew Valley, Dead Cells, Undertale, Cuphead, Slay the Spire, Terraria, Ori and the Blind Forest, Disco Elysium — The Final Cut (slug `disco-elysium`) oraz Dave the Diver, z `coverImage` w postaci `images/covers/{slug}.svg`.

#### Scenario: Rozkład gatunków i flag po załadowaniu fixtures

- **WHEN** fixtures zostaną załadowane na czystą bazę `game_catalog`
- **THEN** baza zawiera 12 gier, w tym 5 oznaczonych jako `featured` (Hollow Knight, Celeste, Hades, Stardew Valley, Slay the Spire)
- **AND** gatunki mają liczebność: Metroidvania 2, Roguelike 2, Symulacja 2, RPG 2, Akcja 2, Platformówka 1 i Strategia 1

#### Scenario: Adresy URL i powiązanie okładek

- **WHEN** odczytane zostaną rekordy po załadowaniu fixtures
- **THEN** każda gra ma unikalny slug zgodny ze wzorcem, niepusty `tagline`, `description`, `developer`, listę `tags`, datę premiery, adres `storeUrl` i ścieżkę `coverImage` zaczynającą się od `images/covers/`

### Requirement: Lokalne ilustracje SVG okładek dostępne offline

Dla każdego sluga z fixtures SHALL istnieć lokalny plik wektorowy `assets/images/covers/{slug}.svg` (proporcje `viewBox="0 0 400 560"`, własny gradient i motyw graficzny, bez zewnętrznych odnośników sieciowych), serwowany przez AssetMapper pod logiczną ścieżką `images/covers/{slug}.svg` bez połączenia z internetem.

#### Scenario: Pobranie okładki przez Nginx w trybie dev

- **WHEN** klient pobiera URL okładki `src` z karty gry na stronie `/gry`
- **THEN** serwer odpowiada kodem `200` z treścią zaczynającą się od znacznika `<svg` lub `<?xml` i zawierającą `viewBox="0 0 400 560"`

#### Scenario: Kompletność plików graficznych

- **WHEN** porównane zostaną wartości `coverImage` wszystkich 12 gier z fixtures z plikami w `assets/images/covers/`
- **THEN** każda z 12 ścieżek wskazuje istniejący, unikalny plik SVG w tym katalogu

### Requirement: Testy funkcjonalne kontrolera w WebTestCase

Projekt SHALL zawierać testy `tests/Controller/GameControllerTest.php` uruchamiane przez `php bin/phpunit`, sprawdzające przekierowanie `/` do `/gry`, strukturę katalogu w Turbo Frame z importmapą i 9 kartami, filtry `q` i `genre`, stronicowanie oraz stronę szczegółów i kod `404`.

#### Scenario: Zestaw testów przechodzi w całości

- **WHEN** w kontenerze PHP uruchomione zostanie `php bin/phpunit` przy przygotowanej bazie testowej
- **THEN** wszystkie 5 testów kończy się wynikiem OK bez błędów i bez testów pominiętych (`OK (5 tests, ...)`)
EOF

mkdir -p "$(dirname 'openspec/specs/srodowisko-docker-i-instalator/spec.md')"
cat > openspec/specs/srodowisko-docker-i-instalator/spec.md <<'EOF'
# Środowisko Docker, Makefile i instalator Specification

## Purpose

Zdolność opisuje lokalne środowisko uruchomieniowe oparte wyłącznie na Docker Compose (PHP 8.4-FPM, Nginx, PostgreSQL 16), wygodę obsługi przez `Makefile` oraz równoważne komendy `docker compose`, samodzielny instalator `install.sh` działający z pustego katalogu i dokumentację OpenSpec prowadzoną po polsku.

## Requirements

### Requirement: Stack Docker Compose z usługami php, nginx i database

Plik `compose.yaml` (projekt `game_catalog`) SHALL definiować trzy usługi: `php` (obraz budowany z `php:8.4-fpm` z rozszerzeniami `pdo_pgsql`, `mbstring`, `intl`, `zip`, `gd`, `exif`, `pcntl`, `opcache` oraz Composerem 2 i montowanym katalogiem `.:/app`), `nginx` (`nginx:1.27-alpine` z FastCGI do `php:9000` i `root /app/public`) oraz `database` (`postgres:16-alpine` z healthcheckiem `pg_isready` i trwałym wolumenem nazwanym `database_data`).

#### Scenario: Uruchomienie i stan zdrowia kontenerów

- **WHEN** wykonane zostanie `docker compose up -d --wait`
- **THEN** kontenery `php`, `nginx` i `database` uruchamiają się, a usługa `database` osiąga stan `healthy`

#### Scenario: Routing żądań i serwowanie dynamicznych assetów przez Nginx

- **WHEN** Nginx otrzyma żądanie strony HTML lub logicznego URL assetu AssetMappera, którego plik nie istnieje fizycznie w `public/`
- **THEN** reguły `try_files` przekazują żądanie do `/index.php`, dzięki czemu zarówno strony, jak i CSS/JS w trybie `dev` zwracają kod `200`

### Requirement: Porty publikowane i połączenie z bazą danych

Usługa `nginx` SHALL publikować port `${HTTP_PORT:-8080}` (na wszystkich interfejsach port 80 kontenera), a `database` publikuje port wyłącznie na loopbacku `127.0.0.1:${DB_PORT:-5433}:5432`; wewnątrz sieci Compose serwis `php` łączy się z bazą pod hostem `database` na porcie `5432` (baza `game_catalog`, użytkownik `app`, `serverVersion=16`).

#### Scenario: Dostęp do aplikacji i bazy z hosta

- **WHEN** kontenery są uruchomione z domyślnymi lub wybranymi przez instalator portami w `.env`
- **THEN** aplikacja odpowiada pod `http://localhost:${HTTP_PORT}/gry`, a PostgreSQL przyjmuje połączenia z hosta pod `127.0.0.1:${DB_PORT}`

#### Scenario: Izolacja wewnętrzna połączenia PHP z bazą

- **WHEN** wykonywana jest komenda `bin/console` w kontenerze `php`
- **THEN** `DATABASE_URL` wskazuje host `database` i port `5432` (wewnętrzny port PostgreSQL w sieci Dockera, niezależny od `DB_PORT` na hoście)

### Requirement: Uprawnienia plików i działanie kontenera PHP bez roota

Kontener `php` SHALL uruchamiać się z UID i GID użytkownika hosta (`user: "${USER_ID:-1000}:${GROUP_ID:-1000}"`), a obraz PHP ma przekonfigurowane konto `www-data` na te wartości, pulę FPM nasłuchującą na `0.0.0.0:9000` i domyślnie wyłączony plik PID (bez dyrektywy `pid` w plikach puli); usługa `nginx` montuje kod aplikacji w trybie tylko do odczytu (`:ro`) i używa `resolver 127.0.0.11` dla `fastcgi_pass`.

#### Scenario: Brak plików należących do roota w katalogu var

- **WHEN** aplikacja działa i generuje cache (`var/cache`), logi (`var/log`) oraz pliki pobranych paczek w `assets/vendor/`
- **THEN** utworzone pliki i katalogi należą do UID użytkownika hosta, a nie do użytkownika `root`

### Requirement: Wersje Symfony, PHP i pakiety projektu

Projekt SHALL używać `symfony/skeleton` w linii `8.2.*` (`symfony/framework-bundle` 8.2) na PHP 8.4 z opcją `extra.symfony.allow-contrib: true` (oraz `SYMFONY_ALLOW_CONTRIB=1` przy instalacji), pakietu `symfony/webapp-pack` i deweloperskiego `doctrine/doctrine-fixtures-bundle`, a po kopiowaniu projektu z katalogu tymczasowego usuwa pliki `compose.override.yaml`, `docker-compose*.yml` i `Dockerfile` wygenerowane przez receptury Flex.

#### Scenario: Brak konfliktu override Compose z receptur Doctrine i Mailera

- **WHEN** projekt pochodzący z `install.sh` jest uruchamiany przez `docker compose config`
- **THEN** w katalogu nie występuje `compose.override.yaml`, a skonfigurowane porty i zmienne pochodzą wyłącznie z kanonicznego `compose.yaml` i `.env`

#### Scenario: Rejestracja bundle'i zgodna z Symfony 8.2

- **WHEN** uruchomione zostanie `bin/console lint:container` oraz `bin/console debug:container`
- **THEN** kontener DI buduje się bez błędów, a `AssetMapperBundle` i `ValidationBundle` są aktywne dzięki atrybutom `#[RequiredBundle]` w Symfony 8.2

### Requirement: Samodzielny instalator install.sh z pustego katalogu

Plik `install.sh` (wykonywalny) SHALL budować cały projekt od zera w pustym katalogu lub katalogu zawierającym tylko `install.sh` — tworząc pliki Dockera, pobierając Symfony 8.2 przez Composera wyłącznie w kontenerze PHP 8.4, generując kod, style, okładki, migrację, fixtures, `Makefile`, `README.md` i OpenSpec, uruchamiając walidacje i testy oraz sprawdzając odpowiedź HTTP `200` pod `/gry` — i nie może zawierać żadnych mechanizmów ani skryptów deployu na serwery zewnętrzne (Mikrus, Cytrus).

#### Scenario: Wymagania wstępne i ochrona przed nadpisaniem projektu

- **WHEN** `install.sh` uruchomiono w katalogu, w którym istnieje już `composer.json`, albo bez działającego Dockera / `python3`
- **THEN** skrypt kończy się natychmiast błędem i czytelnym komunikatem po polsku (na stderr), nie modyfikując istniejącego projektu

#### Scenario: Dobór wolnych portów i zapis do .env

- **WHEN** port 8080 lub 5433 na loopbacku hosta jest zajęty (lub `HTTP_PORT`/`DB_PORT` podano w środowisku wywołania)
- **THEN** skrypt wybiera pierwszy wolny port począwszy od 8080 dla HTTP i od 5433 dla bazy (lub używa wartości podanych w środowisku) i zapisuje `HTTP_PORT`, `DB_PORT`, `USER_ID` oraz `GROUP_ID` w `.env`

#### Scenario: Wszystkie komendy PHP i Composer wykonują się w PHP 8.4

- **WHEN** instalator wywołuje `composer create-project`, `composer require`, `importmap:install`, komendy Doctrine, migracje, fixtures i `bin/phpunit`
- **THEN** komendy te działają w kontenerze z obrazem `php:8.4-fpm` (`docker run` lub `docker compose run`/`exec`), a skrypt nie wymaga PHP ani Composera ani Node.js zainstalowanych na hoście

#### Scenario: Kompletne przygotowanie danych i weryfikacja końcowa

- **WHEN** `install.sh` zakończy się sukcesem
- **THEN** istnieją wygenerowana migracja w `migrations/`, 12 gier w bazie `game_catalog` oraz w `game_catalog_test`, walidacje `doctrine:schema:validate`, `lint:container`, `lint:twig` i `lint:yaml` przeszły pomyślnie, testy PHPUnit przeszły, a `/gry` zwraca kod `200` przez Nginx

#### Scenario: Zakaz artefaktów deployowych i Node.js

- **WHEN** po instalacji sprawdzona zostanie zawartość katalogu projektu oraz `package.json`
- **THEN** w projekcie nie występują `deploy-cytrus.sh`, `.deploy.env*`, katalog `deploy/` ani `package.json` / `node_modules/`

### Requirement: Makefile i równoważne komendy docker compose

Projekt SHALL zawierać `Makefile` z rzeczywistymi tabulatorami w przepisach i domyślnym targetem `help` (wyświetlającym polskie opisy celów) oraz targetami `help`, `init`, `up`, `down`, `restart`, `build`, `ps`, `logs`, `shell`, `composer`, `console`, `cache`/`cc`, `migrate`, `diff`, `fixtures`, `test`, `assets` i `lint`, z których każdy deleguje pracę do `docker compose` (zmienna `COMPOSE ?= docker compose`).

#### Scenario: Wyświetlenie pomocy i uruchomienie stacku przez make

- **WHEN** użytkownik wykona w katalogu projektu `make help`, a następnie `make up`
- **THEN** `make help` wypisze listę dostępnych targetów z polskimi opisami, a `make up` wykona `docker compose up -d --wait`

#### Scenario: Target test przygotowuje bazę testową i uruchamia PHPUnit

- **WHEN** użytkownik wykona `make test`
- **THEN** Makefile utworzy bazę testową (jeśli nie istnieje), wykona na niej migracje, załaduje fixtures testowe i uruchomi `php bin/phpunit` w kontenerze `php`

#### Scenario: Parametryzowane targety console i composer

- **WHEN** użytkownik wykona `make console c="debug:router"` lub `make composer c="show"`
- **THEN** Makefile przekaże wartość `c` jako argument do `php bin/console` lub `composer` uruchomionych przez `docker compose exec -T php`

#### Scenario: Target lint i target assets

- **WHEN** użytkownik wykona `make lint` oraz `make assets`
- **THEN** `make lint` wykona walidację kontenera DI, szablonów Twig, plików YAML i schematu Doctrine, a `make assets` uruchomi `asset-map:compile` bez użycia Node.js

### Requirement: Specyfikacja OpenSpec utrzymywana po polsku

Projekt SHALL zawierać katalog `openspec/` z plikiem `config.yaml` (`schema: spec-driven`, `context` nakazujący pisanie artefaktów po polsku przy angielskich nagłówkach strukturalnych i słowach `SHALL`/`MUST`, `skillsScope: project`), pełną specyfikacją aktualnego systemu w `openspec/specs/<zdolnosc>/spec.md`, katalogiem `openspec/changes/` z `archive/` oraz projektowymi skillami w `.agents/skills/` dla OpenCode.

#### Scenario: Walidacja całej specyfikacji OpenSpec w trybie strict

- **WHEN** w katalogu projektu uruchomione zostanie oficjalne CLI OpenSpec z poleceniem `validate --all --strict`
- **THEN** wszystkie pliki `openspec/specs/*/spec.md` przechodzą walidację bez błędów i ostrzeżeń (m.in. niepuste `Purpose` >= 50 znaków, opisy wymagań <= 500 znaków, obecność `SHALL`/`MUST` oraz scenariuszy `WHEN`/`THEN`)

#### Scenario: Język polski w treści specyfikacji

- **WHEN** odczytane zostaną pliki `openspec/specs/*/spec.md`
- **THEN** opisy `Purpose`, nazwy i opisy wymagań oraz treść kroków scenariuszy są napisane po polsku, a w języku angielskim pozostają wyłącznie wymagane elementy składni OpenSpec i identyfikatory techniczne

#### Scenario: Dostępność skilli OpenSpec dla asystenta AI

- **WHEN** asystent OpenCode otwiera katalog projektu
- **THEN** w `.agents/skills/` dostępne są skille przepływów OpenSpec (`openspec-propose`, `openspec-apply-change`, `openspec-update-change`, `openspec-sync-specs`, `openspec-archive-change`, `openspec-explore` oraz `openspec`), a sekcja OpenSpec opisuje pracę z nimi po polsku w `AGENTS.md` i `README.md`
EOF

mkdir -p "$(dirname 'openspec/specs/szczegoly-gry/spec.md')"
cat > openspec/specs/szczegoly-gry/spec.md <<'EOF'
# Strona szczegółów gry Specification

## Purpose

Zdolność opisuje pełną stronę pojedynczej gry dostępną pod `/gry/{slug}`: prezentację metadanych, okładki, opisu, tagów, linku do sklepu, powiązanych gier z tego samego gatunku oraz reakcję na nieistniejący adres.

## Requirements

### Requirement: Dostęp do strony szczegółów pod adresem /gry/{slug}

System SHALL udostępniać stronę szczegółów dla tras `/gry/{slug}` (metoda GET, gdzie `slug` pasuje do wzorca `[a-z0-9-]+`) i renderować pełny dokument HTML bez elementu `<turbo-frame id="games">` z kodem `200 OK` dla istniejącej gry.

#### Scenario: Otwarcie strony istniejącej gry

- **WHEN** klient wysyła żądanie `GET /gry/hollow-knight`
- **THEN** serwer odpowiada kodem `200` i pełną stroną HTML
- **AND** w dokumencie nie występuje selektor `turbo-frame#games`

#### Scenario: Slug z niedozwolonymi znakami nie pasuje do trasy

- **WHEN** klient wysyła żądanie `GET /gry/HollowKnight` lub `/gry/hollow_knight`
- **THEN** żadna trasa nie pasuje do ścieżki i serwer odpowiada kodem `404`

### Requirement: Komplet informacji o grze na stronie szczegółów

Strona szczegółów SHALL prezentować okładkę, tytuł w `h1`, zajawkę, twórcę, datę premiery w formacie `d.m.Y`, gatunek z linkiem do katalogu filtrowanego po tym gatunku, tagi oraz opis podzielony na akapity; dla gier polecanych wyświetla odznakę „★ Polecane przez redakcję”.

#### Scenario: Wyświetlenie danych Hollow Knight

- **WHEN** klient otwiera `/gry/hollow-knight`
- **THEN** nagłówek `h1` ma treść „Hollow Knight”, a sekcja metadanych zawiera „Team Cherry” i „24.02.2017”
- **AND** link gatunku prowadzi do `/gry?genre=Metroidvania`

#### Scenario: Tagi i akapity opisu

- **WHEN** klient otwiera stronę gry z przypisanymi tagami i wieloakapitowym opisem
- **THEN** każdy tag z listy `tags` jest wyświetlony jako `.tag`, a akapity opisu rozdzielone `\n\n` są renderowane w osobnych akapitach `<p>`

### Requirement: Ścieżka nawigacji i powrót do katalogu

Strona szczegółów SHALL zawierać okruszki (breadcrumbs) z odnośnikami „Katalog gier” (`/gry`) i gatunku gry (`/gry?genre=...`) oraz przycisk „← Wróć do katalogu” prowadzący do `/gry`.

#### Scenario: Nawigacja z gatunku w okruszkach

- **WHEN** klient otwiera `/gry/celeste`
- **THEN** w `.breadcrumbs` widnieje kolejno „Katalog gier”, „Platformówka” (link do `/gry?genre=Platformówka`) oraz „Celeste”

### Requirement: Warunkowy zewnętrzny link do sklepu

Jeżeli gra ma wypełniony `storeUrl`, strona SHALL wyświetlać przycisk „Otwórz stronę gry ↗” otwierający ten adres w nowej karcie z atrybutami bezpieczeństwa; gdy `storeUrl` jest `null` lub pusty, przycisk ten nie może być renderowany.

#### Scenario: Gra z adresem sklepu

- **WHEN** klient otwiera `/gry/celeste` (gra ma adres Steam w `storeUrl`)
- **THEN** strona zawiera odnośnik do zewnętrznego sklepu z `target="_blank"` oraz `rel="noopener noreferrer nofollow"`

#### Scenario: Gra bez adresu sklepu

- **WHEN** w bazie istnieje gra z `storeUrl = null`
- **THEN** jej strona szczegółów nie zawiera przycisku „Otwórz stronę gry ↗” i nadal zwraca kod `200`

### Requirement: Sekcja gier podobnych z tego samego gatunku

System SHALL pokazywać sekcję „Więcej z gatunku {genre}” z maksymalnie 3 innymi grami tego samego gatunku (wykluczając bieżącą grę, sortowane `featured DESC, releaseDate DESC`); gdy brak jest jakiejkolwiek podobnej gry, cała sekcja jest pomijana.

#### Scenario: Gry podobne dla Hollow Knight

- **WHEN** klient otwiera `/gry/hollow-knight` przy domyślnych danych fixtures
- **THEN** sekcja `.related-section` pokazuje „Więcej z gatunku Metroidvania” i zawiera dokładnie 1 podpowiedź: „Ori and the Blind Forest”

#### Scenario: Brak podobnych gier dla gatunku z jedną pozycją

- **WHEN** klient otwiera `/gry/celeste` (Platformówka ma tylko jedną grę w bazie)
- **THEN** strona odpowiada kodem `200` i nie zawiera elementu `.related-section`

### Requirement: Odpowiedź 404 dla nieistniejącego sluga

Gdy ścieżka pasuje do trasy `/gry/{slug}`, ale w bazie nie istnieje gra o podanym slugu, system SHALL odrzucić żądanie wyjątkiem `NotFoundHttpException` i zwrócić stronę błędu HTTP z kodem `404` (bez wycieku śladu stosu w środowisku produkcyjnym).

#### Scenario: Żądanie nieistniejącej gry

- **WHEN** klient wysyła żądanie `GET /gry/nie-ma-takiej-gry-xyz`
- **THEN** serwer odpowiada kodem `404` i strona nie zawiera danych innej gry
EOF

mkdir -p "$(dirname 'openspec/specs/turbo-stimulus-i-assety/spec.md')"
cat > openspec/specs/turbo-stimulus-i-assety/spec.md <<'EOF'
# Turbo Frames, Stimulus i assety Specification

## Purpose

Zdolność określa zachowanie warstwy interfejsu: działanie katalogu wewnątrz Turbo Frame z aktualizacją URL, automatyczne wysyłanie formularza przez kontroler Stimulus `filter-form` z debounce i zachowaniem fokusu, ładowanie JavaScriptu przez Importmap bez Node.js oraz ciemny motyw w czystym CSS.

## Requirements

### Requirement: Cały obszar interakcji katalogu w jednym Turbo Frame

Formularz filtrów, chipy gatunków, pasek wyników, siatka kart (lub stan pusty) oraz paginacja SHALL znajdować się wewnątrz `<turbo-frame id="games" data-turbo-action="advance">`, a formularz ma mieć `method="get"`, akcję do `/gry` oraz `data-turbo-frame="games"`.

#### Scenario: Chip i paginacja aktualizują również kontrolki formularza

- **WHEN** użytkownik z włączonym JavaScriptem klika chip gatunku lub numer strony wewnątrz katalogu
- **THEN** Turbo wymienia zawartość ramki `games`, dzięki czemu `selected` w `<select>` oraz klasa `chip-active` odzwierciedlają nowy URL

#### Scenario: Formularz wysyłany do własnej ramki

- **WHEN** klient odczytuje HTML `/gry`
- **THEN** element `form.filter-form` ma atrybuty `method="get"`, `data-turbo-frame="games"` oraz `action` wskazujący `/gry`

### Requirement: Aktualizacja paska adresu i historii przeglądarki

Atrybut `data-turbo-action="advance"` na ramie `games` SHALL powodować, że po przejściu Turbo Frame przeglądarka zapisuje nowy wpis historii i wyświetla filtrowany adres URL (`?q=...&genre=...&sort=...&page=...`), dzięki czemu przyciski Wstecz i Dalej przywracają wcześniejsze widoki katalogu.

#### Scenario: Powrót przyciskiem Wstecz po filtracji

- **WHEN** użytkownik wybierze gatunek „Roguelike”, a następnie użyje przycisku Wstecz przeglądarki
- **THEN** pasek adresu wraca do poprzedniego URL katalogu, a zawartość ramki `games` odpowiada temu poprzedniemu widokowi

### Requirement: Automatyczne wysyłanie formularza przez Stimulus z debounce

Kontroler Stimulus `filter-form` podpięty pod `form.filter-form` (`data-controller="filter-form"`) SHALL wysyłać formularz po 350 ms bezczynności podczas wpisywania w polu tekstowym (target `query`, akcja `input->filter-form#onQueryInput`) oraz natychmiast po zmianie pól `genre` i `sort` (akcja `change->filter-form#submitForm`) poprzez `this.element.requestSubmit()`.

#### Scenario: Kilka szybkich naciśnięć klawiszy daje jedno wysłanie

- **WHEN** użytkownik wpisuje kolejne litery słowa w odstępach krótszych niż 350 ms
- **THEN** każda litera kasuje poprzedni licznik czasowy (`clearTimeout`) i wysyłka następuje tylko raz, 350 ms po ostatnim naciśnięciu

#### Scenario: Zmiana sortowania z listy rozwijanej

- **WHEN** użytkownik wybierze opcję „Tytuł A–Z” w `<select name="sort">`
- **THEN** kontroler wywołuje `requestSubmit()` bez oczekiwania na opóźnienie debounce

#### Scenario: Odmontowanie kontrolera przed upływem opóźnienia

- **WHEN** element formularza zostanie usunięty z DOM przed upływem 350 ms po wpisaniu znaku
- **THEN** metoda `disconnect()` czyści oczekujący timer i nie wysyła zbędnego żądania

### Requirement: Przywracanie fokusu i pozycji kursora po podmianie ramki

Przed wysłaniem formularza kontroler Stimulus SHALL zapisać znacznik `1` pod kluczem `sessionStorage` równym `indieshelf.filterFocus`, jeśli aktywnym elementem jest pole `input[type="search"]`, a po podpięciu kontrolera (`connect()`) przy ustawionym znaczniku usunąć go i przywrócić fokus z kursorem na końcu tekstu.

#### Scenario: Dopisywanie kolejnej frazy po przeładowaniu ramki

- **WHEN** użytkownik wpisuje „Hades” w pole wyszukiwania i ramka `games` zostaje wymieniona przez Turbo
- **THEN** po ponownym podpięciu kontrolera fokus wraca do pola `queryTarget`, a kursor ustawia się na końcu wpisanego tekstu

#### Scenario: Brak wymuszania fokusu przy zmianie selecta

- **WHEN** użytkownik zmienia wartość `<select>` i fokus nie był w polu wyszukiwania
- **THEN** kontroler nie zapisuje znacznika fokusu i po podmianie ramki nie przenosi kursora do wyszukiwarki

### Requirement: Pełna obsługa katalogu bez JavaScriptu

Filtrowanie i stronicowanie SHALL działać także z całkowicie wyłączonym JavaScriptem: formularz `GET` z przyciskiem „Filtruj” oraz klasyczne odnośniki `<a href="...">` dla chipów, stron i kart zwracają pełne strony HTML z kodem `200`.

#### Scenario: Wysłanie formularza bez JavaScriptu

- **WHEN** klient HTTP nie wykonujący JavaScriptu przesyła formularz GET z `q=Celeste`
- **THEN** serwer zwraca pełny dokument HTML katalogu z przefiltrowanymi wynikami (1 karta Celeste)

#### Scenario: Przejście po klasycznym linku paginacji bez JavaScriptu

- **WHEN** klient HTTP otwiera bezpośrednio adres `/gry?page=2&sort=title`
- **THEN** otrzymuje pełny dokument HTML z drugą stroną wyników i działającymi linkami dalszej nawigacji

### Requirement: JavaScript przez Importmap i lokalne pliki bez Node.js

Strona SHALL zawierać blok `<script type="importmap">` wygenerowany przez `{{ importmap('app') }}`, wpis `app` w `importmap.php` oraz lokalne mapowania dla `@hotwired/turbo`, `@hotwired/stimulus` i `@symfony/stimulus-bundle`; paczki JS mają być pobierane lokalnie do `assets/vendor/`, a nie ładowane z publicznych CDN.

#### Scenario: Sprawdzenie mapy importów w odpowiedzi HTML

- **WHEN** klient pobiera `/gry`
- **THEN** w dokumencie istnieje `script[type="importmap"]` zawierający klucze `app`, `@hotwired/turbo`, `@hotwired/stimulus` oraz `@symfony/stimulus-bundle` wskazujące lokalne adresy aplikacji

#### Scenario: Uruchomienie aplikacji Stimulus bez bundlera

- **WHEN** przeglądarka pobiera moduł `app` z importmapy
- **THEN** moduł importuje `stimulus_bootstrap.js`, który uruchamia `startStimulusApp()` z `@symfony/stimulus-bundle` i rejestruje kontroler `filter-form` (bez lazy-load)

### Requirement: Ciemny motyw graficzny i responsywność w czystym CSS

Wygląd serwisu SHALL być zapewniony wyłącznie przez własny arkusz `assets/styles/app.css` dołączony przez `asset('styles/app.css')` (bez frameworków CSS), oparty na ciemnych zmiennych kolorów, widocznym stylu fokusu klawiatury, responsywnych siatkach oraz obsłudze `prefers-reduced-motion`.

#### Scenario: Arkusz CSS dostępny przez serwer WWW

- **WHEN** klient odczyta adres `href` z `<link rel="stylesheet">` na stronie `/gry` i pobierze ten URL
- **THEN** serwer odpowiada kodem `200` i typem treści `text/css` zawierającym zmienne motywu (m.in. `--bg: #0d0c14` i `--accent: #ff6b4a`)

#### Scenario: Układ na różnych szerokościach ekranu

- **WHEN** strona jest wyświetlana na ekranie szerokim, średnim (<= 980 px) lub telefonie (<= 680 px)
- **THEN** siatka `.games-grid` układa karty odpowiednio w 3, 2 lub 1 kolumnie, a `.filter-form` przełącza się z 4 kolumn na 2, a następnie 1

#### Scenario: Widoczność fokusu i ograniczenie animacji

- **WHEN** użytkownik nawiguje klawiszem Tab lub ma w systemie włączone `prefers-reduced-motion: reduce`
- **THEN** arkusz definiuje kontrastowy obrys `:focus-visible` i skraca czasy animacji oraz przejść w regule `@media (prefers-reduced-motion: reduce)`
EOF


# Skille OpenSpec dla OpenCode (oficjalnie wygenerowane przez `openspec init --tools opencode --scope project --language "Polish (pl-PL)"`).
# Są zapisane w skrypcie jako archiwum base64, dzięki czemu instalator nie potrzebuje Node.js ani dostępu do npm.
python3 - <<'PY'
import base64, io, tarfile

B64 = """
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
"""
raw = base64.b64decode(B64)
with tarfile.open(fileobj=io.BytesIO(raw), mode="r:gz") as tf:
    tf.extractall(path=".", filter="data")
PY

AGENTS_OPENSPEC_BLOCK=$(cat <<'EOF'

## OpenSpec — specyfikacja systemu (język polski)

Projekt prowadzi specyfikację zachowania w **OpenSpec** (schemat `spec-driven`). Źródłem prawdy o tym, jak system działa dziś, jest katalog `openspec/specs/`:

- `openspec/specs/katalog-gier/spec.md` — strona `/gry`, karty gier, nagłówek, podsumowanie liczby wyników, pusty stan.
- `openspec/specs/filtrowanie-i-sortowanie/spec.md` — `q`, `genre`, whitelist sortowań, paginacja (9/stronę), chipy i czyszczenie filtrów.
- `openspec/specs/szczegoly-gry/spec.md` — `/gry/{slug}`, metadane, opis, link sklepu, podobne gry, błąd 404.
- `openspec/specs/turbo-stimulus-i-assety/spec.md` — `<turbo-frame id="games">`, Stimulus `filter-form` (debounce, fokus), Importmap/AssetMapper bez Node.js, ciemny CSS.
- `openspec/specs/model-i-dane-gier/spec.md` — encja `Game` i tabela `games`, walidacje, migracje, baza testowa `_test`, 12 gier z fixtures, okładki SVG, testy WebTestCase.
- `openspec/specs/srodowisko-docker-i-instalator/spec.md` — Docker Compose, Makefile, `install.sh`, brak deployu i Node.js, sama specyfikacja OpenSpec po polsku.

### Zasady językowe i formatu

- **Wszystko piszemy po polsku**: cele, opisy wymagań, nazwy wymagań i scenariuszy, kroki oraz dokumenty zmian (`proposal.md`, `design.md`, `tasks.md`).
- **Po angielsku zostawiamy wyłącznie składnię wymaganą przez parser OpenSpec**: nagłówki `## Purpose`, `## Requirements`, `## ADDED Requirements` / `MODIFIED` / `REMOVED` / `RENAMED`, prefiksy `### Requirement:` i `#### Scenario:`, kroki `- **WHEN**`, `- **GIVEN**`, `- **THEN**`, `- **AND**` oraz słowa normatywne `SHALL` / `MUST`.
- Każde wymaganie ma co najmniej jeden `#### Scenario:` z `- **WHEN**` i `- **THEN**`; opis wymagania ma <= 500 znaków, a `Purpose` w głównym specu >= 50 znaków.
- Zasady te są też zapisane w `openspec/config.yaml` (`context` i `rules`), więc generowane artefakty mają automatycznie powstawać po polsku.

### Praca ze zmianami (OpenCode)

W katalogu `.agents/skills/` są zainstalowane oficjalne skille OpenSpec dla OpenCode (`openspec`, `openspec-propose`, `openspec-apply-change`, `openspec-update-change`, `openspec-sync-specs`, `openspec-archive-change`, `openspec-explore`). Stosuj workflow:

1. **Propozycja** — zanim zmienisz zachowanie aplikacji, utwórz zmianę w `openspec/changes/<nazwa-zmiany>/` (delta `specs/...`, `proposal.md`, `design.md`, `tasks.md`) albo skorzystaj ze skilla `openspec-propose`.
2. **Implementacja** — realizuj zadania ze `tasks.md` (skill `openspec-apply-change`), trzymając się specyfikacji i zasad projektu (Docker Compose, brak Node.js, brak skryptów deployowych).
3. **Synchronizacja / archiwizacja** — po wdrożeniu przenieś delty do `openspec/specs/` (skill `openspec-sync-specs`) i zarchiwizuj zmianę do `openspec/changes/archive/` (`openspec-archive-change`).

### Walidacja specyfikacji

Sama aplikacja nie potrzebuje Node.js ani CLI OpenSpec. Opcjonalnie, przy edycji specyfikacji na komputerze z Node.js (lub z globalnie zainstalowanym CLI `openspec`), możesz sprawdzić poprawność plików:

```bash
npx -y @fission-ai/openspec@latest validate --all --strict --no-interactive
npx -y @fission-ai/openspec@latest list --specs
```

Możesz też ustawić `OPENSPEC_TELEMETRY=0`, aby wyłączyć anonimowe statystyki CLI.
EOF
)

if [[ -f AGENTS.md ]]; then
    if ! grep -q '^## OpenSpec' AGENTS.md; then
        printf '\n' >> AGENTS.md
        printf '%s\n' "${AGENTS_OPENSPEC_BLOCK}" >> AGENTS.md
    fi
else
    printf '# Instrukcje dla asystentów AI\n\nProjekt: IndieShelf — katalog gier indie (Symfony 8.2, PHP 8.4, Symfony UX, Docker Compose, PostgreSQL 16). Wszystkie komendy PHP/Composer wykonuj w kontenerze `php` przez Docker Compose. Odpowiadaj po polsku.\n%s\n' "${AGENTS_OPENSPEC_BLOCK}" > AGENTS.md
fi
ok "Specyfikacja OpenSpec po polsku i skille OpenCode gotowe."


# Na koniec jeszcze raz szybki test HTTP z hosta do działającego Nginxa.
info "Sprawdzanie odpowiedzi HTTP przez Nginx (http://localhost:${HTTP_PORT})..."
HTTP_CODE="$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:${HTTP_PORT}/gry" || true)"
if [[ "${HTTP_CODE}" != "200" ]]; then
    docker compose logs --tail=60 nginx php
    fail "Aplikacja nie odpowiedziała kodem 200 pod /gry (otrzymano: ${HTTP_CODE})."
fi

DETAIL_CODE="$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:${HTTP_PORT}/gry/hollow-knight" || true)"
INDEX_HTML="$(curl -s "http://localhost:${HTTP_PORT}/gry" || true)"
CSS_PATH="$(printf '%s' "${INDEX_HTML}" | grep -oE 'href="[^"]*styles/app[^"]*\.css"' | head -n 1 | cut -d'"' -f2 || true)"
CSS_CODE="0"
if [[ -n "${CSS_PATH}" ]]; then
    CSS_CODE="$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:${HTTP_PORT}${CSS_PATH}" || true)"
fi

ok "Kod HTTP dla /gry: ${HTTP_CODE}"
ok "Kod HTTP dla /gry/hollow-knight: ${DETAIL_CODE}"
ok "Kod HTTP dla arkusza CSS (${CSS_PATH:-brak}): ${CSS_CODE}"

if [[ "${DETAIL_CODE}" != "200" || "${CSS_CODE}" != "200" ]]; then
    fail "Weryfikacja HTTP szczegółów lub arkusza CSS nie powiodła się (szczegóły: ${DETAIL_CODE}, CSS: ${CSS_CODE})."
fi

printf "\n${c_green}Gotowe!${c_reset} Szkielet katalogu gier indie działa pod adresem:\n"
printf "  ${c_cyan}http://localhost:%s/gry${c_reset}\n\n" "${HTTP_PORT}"
printf "Przydatne komendy:\n"
printf "  docker compose ps\n"
printf "  make test\n"
printf "  make logs\n\n"
