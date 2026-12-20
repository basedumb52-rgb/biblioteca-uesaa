FROM php:8.3-apache

RUN docker-php-ext-install mysqli \
 && a2enmod rewrite headers \
 && sed -ri '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
 && printf 'display_errors=Off\nlog_errors=On\nsession.cookie_httponly=1\n' > /usr/local/etc/php/conf.d/produccion.ini

COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html

# Las plataformas indican el puerto en la variable PORT.
CMD ["sh", "-c", "sed -ri \"s/Listen 80/Listen ${PORT:-80}/\" /etc/apache2/ports.conf && sed -ri \"s/:80>/:${PORT:-80}>/\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
