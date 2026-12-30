FROM php:8.2-apache

# Verify cURL and OpenSSL are built into php:8.2-apache (no redundant apt-get/ext-install)
RUN php -r "if (!extension_loaded('curl') || !extension_loaded('openssl')) { fwrite(STDERR, 'Missing curl or openssl extension\n'); exit(1); }"

# Enable Apache mod_rewrite and mod_headers
RUN a2enmod rewrite headers

# Allow .htaccess overrides inside /var/www/html
RUN printf '<Directory /var/www/html>\n    Options -Indexes +FollowSymLinks\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/app-override.conf \
    && a2enconf app-override

# Basic production PHP upload/session settings
RUN printf 'expose_php = Off\ndisplay_errors = Off\nlog_errors = On\nupload_max_filesize = 20M\npost_max_size = 25M\nmax_file_uploads = 20\n' > /usr/local/etc/php/conf.d/app.ini

WORKDIR /var/www/html
COPY . /var/www/html

# Ensure uploads directory exists and is writable by Apache
RUN mkdir -p /var/www/html/assets/uploads \
    && chown -R www-data:www-data /var/www/html/assets/uploads \
    && chmod -R 775 /var/www/html/assets/uploads

EXPOSE 8080

# Bind Apache dynamically to Render's $PORT inline (avoids CRLF/chmod issues)
CMD ["sh", "-c", "PORT=${PORT:-8080}; sed -i \"s/Listen 80/Listen ${PORT}/\" /etc/apache2/ports.conf && sed -i \"s/:80>/:${PORT}>/\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
