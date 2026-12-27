up:      ; docker compose up -d --build
down:    ; docker compose down
logs:    ; docker compose logs -f web
dump:    ; sh docker/import-dump.sh
lint:
	@git ls-files -z -- '*.php' | docker compose run --rm -T --no-deps tools php docker/check-php-encoding.php
	docker compose run --rm --no-deps tools sh docker/lint.sh
lint-all:
	@git ls-files -z -- '*.php' | docker compose run --rm -T --no-deps tools php docker/check-php-encoding.php
	@result=0; for service in tools tools-84 tools-85; do \
	  echo "Проверка синтаксиса: $$service"; \
	  docker compose run --rm --no-deps $$service sh docker/lint.sh || result=1; \
	done; exit $$result
smoke:   ; sh docker/smoke.sh
shell:   ; docker compose exec web bash
migrate: ; docker compose run --rm tools php docker/migrate.php
migrate-status: ; docker compose run --rm tools php docker/migrate.php --status
.PHONY: crawl reset up down logs dump lint lint-all smoke shell migrate migrate-status
crawl:
	DB_NAME=kolhoz_test PHP_LOG_ALL=1 docker compose up -d --force-recreate web
	sh docker/reset-test.sh
	python3 docker/crawl.py $(ARGS)
	@echo 'ВАЖНО: обход менял БД. Выполните make reset.'
reset:   ; sh docker/reset.sh
fixture: ; docker compose run --rm tools php docker/make-fixture.php
reset-test: ; sh docker/reset-test.sh
check-fixture: ; docker compose run --rm tools php docker/check-fixture.php
.PHONY: fixture reset-test check-fixture
check-images: ; docker compose run --rm tools php docker/check-images.php
column-types: ; docker compose run --rm tools php docker/column-types.php
.PHONY: check-images

errors: ; python3 docker/php_errors.py
errors-clear: ; python3 docker/php_errors.py --clear
.PHONY: errors errors-clear
composer: ; docker compose run --rm tools composer install --no-interaction
stan:     ; docker compose run --rm tools vendor/bin/phpstan analyse --no-progress $(ARGS)
sql-input-check: ; python3 docker/check-sql-input.py
# HTTP-тесты: web-test на kolhoz_test, фикстура заливается перед прогоном и перед каждым тест-классом
test:     ; docker compose --profile test up -d --force-recreate web-test && sh docker/reset-test.sh && docker compose run --rm -e DB_NAME=kolhoz_test tools vendor/bin/phpunit --exclude-group known-bug --exclude-group snapshot --exclude-group budget $(ARGS)
test-bugs: ; docker compose --profile test up -d --force-recreate web-test && sh docker/reset-test.sh && docker compose run --rm -e DB_NAME=kolhoz_test tools vendor/bin/phpunit --filter testSecondBuyAddsToSameRow $(ARGS)
phpcompat: ; docker compose run --rm --no-deps tools sh docker/phpcompat.sh $(ARGS)
.PHONY: composer stan sql-input-check test test-bugs phpcompat

# Снапшоты HTML (F-06): make snapshots — перезаписать эталоны, make snapshots-check — сравнить
snapshots:       ; docker compose --profile test up -d --force-recreate web-test && sh docker/reset-test.sh && docker compose run --rm -e SNAPSHOT_UPDATE=1 -e DB_NAME=kolhoz_test tools vendor/bin/phpunit --group snapshot $(ARGS)
snapshots-check: ; docker compose --profile test up -d --force-recreate web-test && sh docker/reset-test.sh && docker compose run --rm -e DB_NAME=kolhoz_test tools vendor/bin/phpunit --group snapshot $(ARGS)
.PHONY: snapshots snapshots-check

# Бюджеты SQL-запросов (F-07): make queries P=myfarm U=t_mid — число и топ-20 шаблонов; queries-check — сверка с tests/budgets.json
queries:       ; docker compose --profile test up -d --force-recreate web-test && sh docker/reset-test.sh && docker compose run --rm -e DB_NAME=kolhoz_test tools php docker/queries.php $(or $(P),myfarm) $(or $(U),t_mid)
queries-check: ; docker compose --profile test up -d --force-recreate web-test && sh docker/reset-test.sh && docker compose run --rm -e DB_NAME=kolhoz_test tools vendor/bin/phpunit --group budget $(ARGS)
.PHONY: queries queries-check

# Единая проверка (F-10): lint + stan + reset-test + test + snapshots-check + smoke. Нужен запущенный make up
check:
	$(MAKE) lint
	$(MAKE) stan
	$(MAKE) sql-input-check
	$(MAKE) reset-test
	$(MAKE) test
	$(MAKE) snapshots-check
	$(MAKE) smoke
	@echo 'make check: всё зелёное'
.PHONY: check

# Проверка восстановления из бэкапа (OPS-03). Нужен запущенный make up и заполненный kolhoz_test
backup-check: ; sh docker/backup-check.sh
.PHONY: backup-check
