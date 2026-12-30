COMPOSE ?= docker compose
EXEC    := $(COMPOSE) exec -T php
CONSOLE := $(EXEC) php bin/console

.DEFAULT_GOAL := help
.PHONY: help init up down restart build ps logs shell composer console cache cc migrate diff fixtures test test-db assets lint cs cs-fix sniff psalm mutation qa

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

fixtures: ## Załaduj ponownie fixtures na bazie dev (czyści wszystkie tabele!)
	$(CONSOLE) doctrine:fixtures:load --no-interaction --purge-with-truncate

test-db: ## Utwórz od nowa bazę testową z migracjami i fixtures
	$(CONSOLE) doctrine:database:drop --env=test --force --if-exists
	$(CONSOLE) doctrine:database:create --env=test --no-interaction
	$(CONSOLE) cache:clear --env=test
	$(CONSOLE) doctrine:migrations:migrate --env=test --no-interaction
	$(CONSOLE) doctrine:fixtures:load --env=test --no-interaction --purge-with-truncate

test: test-db ## Przygotuj bazę testową i uruchom PHPUnit
	$(EXEC) env APP_ENV=test php bin/phpunit

cs: ## Sprawdź styl kodu (PHP CS Fixer, bez zmian w plikach)
	$(EXEC) vendor/bin/php-cs-fixer check --diff

cs-fix: ## Popraw styl kodu (PHP CS Fixer)
	$(EXEC) vendor/bin/php-cs-fixer fix

sniff: ## Sprawdź kod (PHP_CodeSniffer)
	$(EXEC) vendor/bin/phpcs

psalm: ## Analiza statyczna (Psalm)
	$(CONSOLE) cache:warmup
	$(EXEC) vendor/bin/psalm --no-progress

mutation: test-db ## Testy mutacyjne (Infection, kilka minut)
	$(EXEC) vendor/bin/infection --no-progress

qa: lint cs sniff psalm mutation ## Wszystkie kontrole z CI

assets: ## Skompiluj assety produkcyjne (AssetMapper, bez Node.js)
	$(CONSOLE) asset-map:compile

lint: ## Sprawdź kontener DI, szablony Twig, YAML i spójność schematu bazy
	$(CONSOLE) lint:container
	$(CONSOLE) lint:twig templates
	$(CONSOLE) lint:yaml config
	$(CONSOLE) doctrine:schema:validate
