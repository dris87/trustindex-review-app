# Trustindex review app — developer shortcuts.
# Everything runs through Docker; you do not need PHP or Composer on the host.

DC ?= docker compose
EXEC = $(DC) exec app

.DEFAULT_GOAL := help

.PHONY: help
help: ## Show this help
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) \
		| awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-14s\033[0m %s\n", $$1, $$2}'

.PHONY: up
up: ## Build and start the app, in the background (http://localhost:8080)
	$(DC) up --build -d

.PHONY: start
start: ## Start the app in the background (no host-file setup)
	$(DC) up --build -d

.PHONY: down
down: ## Stop and remove the containers
	$(DC) down

.PHONY: destroy
destroy: ## Stop containers and delete the database volume
	$(DC) down -v

.PHONY: logs
logs: ## Follow the application logs
	$(DC) logs -f app

.PHONY: shell
shell: ## Open a shell inside the running container
	$(EXEC) sh

.PHONY: test
test: ## Run the PHPUnit test suite
	$(EXEC) php bin/phpunit

.PHONY: cs
cs: ## Fix code style with php-cs-fixer
	$(EXEC) vendor/bin/php-cs-fixer fix

.PHONY: cs-check
cs-check: ## Check code style without changing files
	$(EXEC) vendor/bin/php-cs-fixer fix --dry-run --diff --allow-risky=yes

.PHONY: migration
migration: ## Generate a migration from entity changes
	$(EXEC) php bin/console make:migration

.PHONY: migrate
migrate: ## Apply pending migrations
	$(EXEC) php bin/console doctrine:migrations:migrate --no-interaction

.PHONY: fixtures
fixtures: ## Reload demo data (purges the database)
	$(EXEC) php bin/console doctrine:fixtures:load --no-interaction
