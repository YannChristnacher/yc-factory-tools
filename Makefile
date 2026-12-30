# "make" alone lists the commands. The text after "##" is their description.

COMPOSE := docker compose
# T=-T disables the terminal, for the Git hooks.
PHP := $(COMPOSE) exec $(T) php
NODE := $(COMPOSE) exec $(T) node
ARTISAN := $(PHP) php artisan

.DEFAULT_GOAL := help

# No target is a file: without this, a "docs" or "test" file would disable its command.
.PHONY: help install hooks require-up up down restart build ps logs \
	shell shell-node artisan composer npm tinker queue \
	migrate seed fresh admin routes \
	check check-format check-back check-front test test-back test-front fix

help: ## Afficher cette aide
	@awk 'BEGIN { FS = ":.*## " } \
		/^##@/ { printf "\n%s\n", substr($$0, 5) } \
		/^[a-z-]+:.*## / { printf "  \033[36m%-14s\033[0m %s\n", $$1, $$2 }' $(MAKEFILE_LIST)

##@ Docker

install: ## Installer le projet (peut être relancé sans risque)
	@test -f .env || cp .env.example .env
	@if git rev-parse --git-dir >/dev/null 2>&1; then $(MAKE) -s hooks; fi
	$(COMPOSE) run --rm php composer install
	@# A new key would make the existing sessions and encrypted data unreadable.
	@grep -q '^APP_KEY=.' .env || $(COMPOSE) run --rm php php artisan key:generate
	$(COMPOSE) up -d
	$(ARTISAN) migrate --seed

hooks: ## Activer les vérifications avant un commit et un push
	git config core.hooksPath .githooks

require-up:
	@for name in php node; do \
		$(COMPOSE) ps --status running --services | grep -qx $$name \
			|| { echo 'Les conteneurs ne tournent pas : lancer make up.' >&2; exit 1; }; \
	done

up: ## Démarrer les conteneurs
	$(COMPOSE) up -d

down: ## Arrêter les conteneurs (les données sont gardées)
	$(COMPOSE) down

restart: ## Redémarrer les conteneurs, ou un seul : make restart s=node
	$(COMPOSE) restart $(s)

build: ## Reconstruire les images, après un changement dans docker/
	$(COMPOSE) up -d --build

ps: ## Voir l'état des conteneurs
	$(COMPOSE) ps

logs: ## Suivre les logs, ou d'un seul conteneur : make logs s=node
	$(COMPOSE) logs -f --tail=100 $(s)

##@ Outils

shell: ## Ouvrir un terminal dans le conteneur php
	$(PHP) bash

shell-node: ## Ouvrir un terminal dans le conteneur node
	$(NODE) bash

artisan: ## Lancer une commande artisan : make artisan c="route:list"
	$(ARTISAN) $(c)

composer: ## Lancer une commande composer : make composer c="require x/y"
	$(PHP) composer $(c)

npm: ## Lancer une commande npm : make npm c="install x"
	$(NODE) npm $(c)

tinker: ## Ouvrir la console Laravel
	$(ARTISAN) tinker

queue: ## Traiter les jobs de la file (aucun worker ne tourne sinon)
	$(ARTISAN) queue:work

routes: ## Régénérer les routes typées (Wayfinder)
	$(ARTISAN) wayfinder:generate --with-form

##@ Base de données

migrate: ## Lancer les migrations
	$(ARTISAN) migrate

seed: ## Créer les comptes de développement
	$(ARTISAN) db:seed

fresh: ## EFFACER la base, puis la recréer avec les comptes de développement
	@printf 'Toutes les données locales seront effacées. Continuer ? [o/N] '; \
		read answer; [ "$$answer" = o ] || { echo 'Annulé.'; exit 1; }
	$(ARTISAN) migrate:fresh --seed

admin: ## Créer un administrateur
	$(ARTISAN) user:create-admin

##@ Qualité

check: check-back check-front ## Tout vérifier, comme la CI

check-format: ## Vérifier seulement le format et le lint (rapide)
	$(PHP) composer lint:check
	$(NODE) npm run check

check-back: ## Vérifier le back : format, types, tests
	$(PHP) composer test

check-front: ## Vérifier le front : format, types, tests
	$(NODE) npm run check
	$(NODE) npm run types:check
	$(NODE) npm run test -- --run

test: test-back test-front ## Lancer tous les tests

test-back: ## Lancer les tests back, ou une partie : make test-back f=UserListTest
	$(ARTISAN) test $(if $(f),--filter="$(f)")

test-front: ## Lancer les tests front, ou une partie : make test-front f=dataTable
	$(NODE) npm run test -- --run $(f)

fix: ## Corriger le format du back et du front
	$(PHP) composer lint
	$(NODE) npm run check:fix
