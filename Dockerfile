# Image du site pour Render : PHP 8.3 avec Apache, comme dans le cours
FROM php:8.3-apache

# extension pdo_pgsql pour parler a la base PostgreSQL (Neon)
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev && rm -rf /var/lib/apt/lists/*
RUN docker-php-ext-install pdo_pgsql

# seul le dossier public/ doit etre visible depuis le navigateur :
# on change la racine d'Apache (methode donnee dans la doc de l'image php officielle)
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf

# on ne montre pas la version d'Apache et de PHP dans les reponses
RUN echo "ServerTokens Prod" >> /etc/apache2/apache2.conf && echo "ServerSignature Off" >> /etc/apache2/apache2.conf
RUN echo "expose_php = Off" > /usr/local/etc/php/conf.d/securite.ini

COPY . /var/www/html/
