FROM php:8.2-apache

# Gelen tüm eşleşmeyen istekleri doğrudan ws.php'ye yönlendir (.htaccess gerekmez)
RUN echo "FallbackResource /ws.php" > /etc/apache2/conf-available/wschecker.conf && \
    a2enconf wschecker

# Proje dosyalarını sunucu dizinine kopyala
COPY . /var/www/html/

# Dosya izinlerini ayarla
RUN chown -R www-data:www-data /var/www/html/

EXPOSE 80
