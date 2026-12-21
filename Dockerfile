FROM php:8.2-cli

# Install ekstensi PHP untuk MySQL + curl + mbstring + Node.js
RUN apt-get update && apt-get install -y \
    curl \
    libonig-dev \
    libzip-dev \
    unzip \
    nodejs \
    npm \
    && docker-php-ext-install pdo_mysql mysqli mbstring \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY . .

# Install dependency Node.js (untuk baca-pdf.mjs)
RUN if [ -f package.json ]; then npm install; fi

# Jalankan PHP built-in server sesuai PORT dari Railway
CMD sh -c "php -S 0.0.0.0:${PORT:-8080} index.php"