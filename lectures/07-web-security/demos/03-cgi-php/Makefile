SHELL := /bin/bash
COMPOSE ?= docker compose
PHP ?= http://127.0.0.1:8082
CGI ?= http://127.0.0.1:8083

.DEFAULT_GOAL := help

.PHONY: help up down logs ps shell-php shell-cgi env hello-cgi hello xss test

help: ## Show this help
	@grep -E '^[a-zA-Z0-9_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  %-12s %s\n", $$1, $$2}'

up: ## Build and start PHP + CGI
	$(COMPOSE) up -d --build

down: ## Stop and remove both containers
	$(COMPOSE) down

logs: ## Follow both services
	$(COMPOSE) logs -f

ps: ## Show container status
	$(COMPOSE) ps

shell-php: ## Shell in the PHP container
	$(COMPOSE) exec php bash

shell-cgi: ## Shell in the CGI container
	$(COMPOSE) exec cgi sh

env: ## Dump the CGI environment
	curl -si "$(CGI)/cgi-bin/env.py?name=Alice"

hello-cgi: ## CGI hello with a query string
	curl -si "$(CGI)/cgi-bin/hello.sh?name=Alice"

hello: ## PHP hello with a query string
	curl -si "$(PHP)/hello.php?name=Alice"

xss: ## Show the unescaped reflection (XSS teaser)
	curl -si "$(PHP)/hello.php?name=%3Cscript%3Ealert(1)%3C/script%3E"

test: ## Run the whole demo sequence
	@echo '=== CGI environment ==='; $(MAKE) env
	@echo; echo '=== CGI hello ==='; $(MAKE) hello-cgi
	@echo; echo '=== PHP hello ==='; $(MAKE) hello
	@echo; echo '=== XSS teaser ==='; $(MAKE) xss
