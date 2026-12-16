# Image officielle : PHP 8.3 avec le serveur web Apache
FROM php:8.3-apache

# Ajoute l'extension PostgreSQL de PHP (pour se connecter à Supabase)
RUN apt-get update && apt-get install -y libpq-dev
RUN docker-php-ext-install pdo_pgsql

# Copie le projet dans le dossier du site d'Apache
COPY . /var/www/html/
