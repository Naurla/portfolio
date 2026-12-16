# Tells Vercel how to run the site: PHP with Apache, the same as XAMPP.
FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql
RUN printf 'upload_max_filesize=4M\npost_max_size=5M\ndisplay_errors=0\nlog_errors=1\n' > /usr/local/etc/php/conf.d/portfolio.ini
COPY . /var/www/html/
