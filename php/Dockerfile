FROM php:8.3-fpm-alpine
RUN docker-php-ext-install pdo_mysql
ENV TZ=Asia/Jakarta
RUN echo 'date.timezone=Asia/Jakarta' > /usr/local/etc/php/conf.d/tz.ini \
 && printf '[global]\nerror_log=/var/log/php/fpm.log\n[www]\nclear_env=no\ncatch_workers_output=yes\naccess.log=/var/log/php/access.log\nphp_admin_value[error_log]=/var/log/php/php_error.log\nphp_admin_flag[log_errors]=on\n' > /usr/local/etc/php-fpm.d/zz-wmt.conf
