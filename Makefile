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
