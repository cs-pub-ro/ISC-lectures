SHELL := /bin/bash
COMPOSE ?= docker compose
BASE ?= http://127.0.0.1:8081

.DEFAULT_GOAL := help

.PHONY: help up down reset logs ps shell cookie session sid hijack flags test

help: ## Show this help
	@grep -E '^[a-zA-Z0-9_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  %-12s %s\n", $$1, $$2}'

up: ## Build and start the PHP demo
	$(COMPOSE) up -d --build

down: ## Stop and remove the container
	$(COMPOSE) down

reset: down up ## Recreate the container (drops server-side sessions)

logs: ## Follow Apache logs
	$(COMPOSE) logs -f

ps: ## Show container status
	$(COMPOSE) ps

shell: ## Open a shell in the container
	$(COMPOSE) exec web bash

cookie: ## Log in to cookie.php and show the Set-Cookie header
	curl -si -c /tmp/isc-cookies.txt -b /tmp/isc-cookies.txt "$(BASE)/cookie.php?login=1"

session: ## Log in to session.php and save the cookie jar
	curl -si -c /tmp/isc-session.txt -b /tmp/isc-session.txt "$(BASE)/session.php?login=1"

sid: ## Print the PHPSESSID from the last `make session`
	@test -f /tmp/isc-session.txt || { echo "run 'make session' first"; exit 1; }
	@awk '/PHPSESSID/ {print $$7}' /tmp/isc-session.txt

hijack: ## Reuse a stolen session: make hijack SID=<PHPSESSID>
	@test -n "$(SID)" || { echo "usage: make hijack SID=<PHPSESSID>"; exit 1; }
	curl -si -H "Cookie: PHPSESSID=$(SID)" "$(BASE)/session.php"

flags: ## Show the raw Set-Cookie headers for all flags
	curl -si "$(BASE)/flags.php"

test: ## Run the shell-side demo sequence
	@echo '=== plain cookie login ==='; $(MAKE) cookie
	@echo; echo '=== server session login ==='; $(MAKE) session
	@echo; echo '=== session id ==='; $(MAKE) sid
	@echo; echo '=== flags ==='; $(MAKE) flags
