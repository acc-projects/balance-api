FROM php:8.2-fpm


ARG USER_ID=1000
ARG GROUP_ID=1000


RUN groupadd -g ${GROUP_ID} www && \
    useradd -u ${USER_ID} -g www -m www-user


WORKDIR /var/www/myapp

RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    libpq-dev \
    postgresql-client

RUN apt-get clean && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install \
    pdo_pgsql \
    pgsql \
    mbstring \
    exif \
    pcntl \
    bcmath \
    gd

RUN chown -R www-user:www /var/www/myapp

USER www-user
