web: $(composer config bin-dir)/heroku-php-apache2 public/
cleanup_cache: php bin/console process:cleanup_cache
# cleanup_images: php bin/console process:cleanup_images
cleanup: php bin/console process:cleanup
geocode: php bin/console process:geocode
mail: php bin/console process:mail
worker2: php bin/console process:worker

# new approach: manage background processes with messenger and scheduler
schedule: env WORKER_ID=schedule php bin/console messenger:consume schedule_default -vv --time-limit=3600 --memory-limit=128M
worker: env WORKER_ID=worker php bin/console messenger:consume log mail_dispatch mail_hi mail_lo async -vv --time-limit=3611 --memory-limit=128M
images: env WORKER_ID=images php bin/console messenger:consume images geo -vv --time-limit=3622 --memory-limit=128M
# release is a special command that runs before the deploy
# it is used to clear caches and calculate asset hashes
# https://dokku.com/docs/advanced-usage/deployment-tasks/#procfile-release-command
release: php bin/console cache:clear && php bin/console sass:build && php bin/console asset-map:compile && php bin/console cache:warmup && php bin/console ux:icons:warm-cache

# development
dev: php -S 0.0.0.0:$PORT -t public/ -c public/.user.ini
test_periodic_overview: php bin/console test:periodic_overview x
test_expired_messages: php bin/console test:expired_messages x
