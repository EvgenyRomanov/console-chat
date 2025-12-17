init: down build up

test:
	@docker compose run --rm php-cli composer test

build:
	docker compose build --pull

up:
	docker compose up -d

down:
	docker compose down --remove-orphans

send_message:
	@docker compose attach client

lint:
	docker compose run --rm php-cli composer php-cs-fixer fix -- --dry-run --diff

cs-fix:
	docker compose run --rm php-cli composer php-cs-fixer fix
