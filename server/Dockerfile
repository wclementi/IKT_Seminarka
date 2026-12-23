FROM php:8.2-cli-alpine

WORKDIR /app
COPY init_db.php index.php /app/

EXPOSE 80
CMD ["sh", "-c", "php /app/init_db.php && exec php -S 0.0.0.0:80 /app/index.php"]
