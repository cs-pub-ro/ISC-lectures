SHELL := /bin/bash
COMPOSE ?= docker compose
BASE ?= http://127.0.0.1:8080

.DEFAULT_GOAL := help

.PHONY: help up down logs ps shell get post head options raw test

help: ## Show this help
	@grep -E '^[a-zA-Z0-9_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  %-12s %s\n", $$1, $$2}'

up: ## Start nginx
	$(COMPOSE) up -d --build

down: ## Stop and remove the container
	$(COMPOSE) down

logs: ## Follow the access log
	$(COMPOSE) logs -f

ps: ## Show container status
	$(COMPOSE) ps

shell: ## Open a shell in the container
	$(COMPOSE) exec web sh

get: ## GET with a query string
	curl -si "$(BASE)/index.html?name=Alice&token=secret"

post: ## POST a form body
	curl -si -X POST -d 'user=alice&pass=s3cret' "$(BASE)/login"

head: ## HEAD request
	curl -sI "$(BASE)/index.html"

options: ## OPTIONS request
	curl -si -X OPTIONS "$(BASE)/index.html"

raw: ## Raw HTTP request over netcat (needs nc)
	printf 'GET /index.html?name=Alice HTTP/1.1\r\nHost: demo\r\nConnection: close\r\n\r\n' | nc 127.0.0.1 8080

test: ## Run the whole demo sequence
	@echo '=== GET ==='; $(MAKE) get
	@echo; echo '=== POST ==='; $(MAKE) post
	@echo; echo '=== HEAD ==='; $(MAKE) head
	@echo; echo '=== OPTIONS ==='; $(MAKE) options
	@echo; echo '=== last log lines ==='; $(COMPOSE) logs --tail=5 web || true
