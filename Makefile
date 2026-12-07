# Raccourcis de développement. PHP tourne dans Docker (image pf-php, voir README).
PHP = docker run --rm -i --network host -u $$(id -u):$$(id -g) -v $(CURDIR):/app -w /app -e COMPOSER_HOME=/tmp/c pf-php

.PHONY: php-image install db serve test test-php test-admin deploy

php-image:
	docker build -t pf-php -f deploy/php.Dockerfile deploy

install:
	$(PHP) composer install
	cd admin && npm ci

db:
	docker compose up -d
	$(PHP) php bin/console doctrine:migrations:migrate -n
	$(PHP) php bin/console app:import-legacy

serve:
	cd admin && npm run build
	docker run --rm -it --network host -u $$(id -u):$$(id -g) -v $(CURDIR):/app -w /app pf-php php -S 127.0.0.1:8765 -t public

test: test-php test-admin

test-php:
	$(PHP) vendor/bin/php-cs-fixer fix --dry-run --diff
	$(PHP) php -d memory_limit=1G vendor/bin/phpstan analyse --no-progress
	$(PHP) php bin/phpunit

test-admin:
	cd admin && npm run typecheck && npm run lint && npm test

deploy:
	deploy/deploy.sh
