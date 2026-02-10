FROM php:8.2-apache

# -j2 and --no-install-recommends keep this buildable on a 4-core / 8GB machine
RUN apt-get update \
 && apt-get install -y --no-install-recommends \
      libicu-dev libzip-dev libxslt1-dev libpng-dev libjpeg62-turbo-dev \
      libfreetype6-dev unzip git \
 && docker-php-ext-configure gd --with-jpeg --with-freetype \
 && docker-php-ext-install -j2 gd intl pdo_mysql xsl zip opcache \
 && apt-get clean \
 && find /var/lib/apt/lists -type f -delete

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN a2enmod rewrite \
 && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
 && printf '<Directory /var/www/html/public>\n  AllowOverride All\n  Require all granted\n</Directory>\n' \
      > /etc/apache2/conf-available/chrotrack.conf \
 && a2enconf chrotrack

RUN printf 'memory_limit=512M\nopcache.enable=1\nopcache.memory_consumption=96\n' \
      > /usr/local/etc/php/conf.d/chrotrack.ini

WORKDIR /var/www/html

ENV COMPOSER_ALLOW_SUPERUSER=1
ENV COMPOSER_MEMORY_LIMIT=-1

# dependency layer first so source edits do not re-run composer install
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-progress

COPY . .

# composer ran with --no-scripts, so Symfony's auto-scripts never fired.
# assets:install is the one that matters: without it public/bundles/ is empty
# and every Tabler css/js 404s.
RUN composer dump-autoload --optimize --no-dev \
 && bin/console assets:install public \
 && mkdir -p var/cache var/log var/data \
 && chown -R www-data:www-data var public

COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
CMD ["apache2-foreground"]
