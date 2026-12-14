FROM mcr.microsoft.com/devcontainers/php:1-8.2-bookworm

# mysqli để PHP kết nối MariaDB; mariadb-client để gõ lệnh `mysql` trong terminal khi cần
# (bỏ kho Yarn có sẵn trong image vì khóa ký của nó đã hết hạn, làm apt-get update bị lỗi)
RUN docker-php-ext-install mysqli \
    && rm -f /etc/apt/sources.list.d/yarn.list \
    && apt-get update \
    && apt-get install -y --no-install-recommends mariadb-client \
    && rm -rf /var/lib/apt/lists/*
