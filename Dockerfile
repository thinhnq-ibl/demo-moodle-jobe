FROM moodlehq/moodle-php-apache:8.4

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

LABEL org.opencontainers.image.version="1.0.0"
ARG LOCAL_PLUGIN_REF=v1.0.1
ARG QUIZ_PLUGIN_REF=v1.0.0

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates curl git \
    && rm -rf /var/lib/apt/lists/*

RUN curl -fsSL https://packaging.moodle.org/stable503/moodle-latest-503.tgz -o /tmp/moodle.tgz \
    && tar -xzf /tmp/moodle.tgz -C /var/www \
    && rm /tmp/moodle.tgz \
    && rm -rf /var/www/html \
    && mv /var/www/moodle /var/www/html

RUN git clone --depth 1 --branch v5.10.6 https://github.com/trampgeek/moodle-qtype_coderunner.git \
        /var/www/html/public/question/type/coderunner \
    && git clone --depth 1 --branch v1.4.8 \
        https://github.com/trampgeek/moodle-qbehaviour_adaptive_adapted_for_coderunner.git \
        /var/www/html/public/question/behaviour/adaptive_adapted_for_coderunner \
    && git clone --depth 1 --branch "${LOCAL_PLUGIN_REF}" \
        https://github.com/thinhnq-ibl/moodle-local_io_example_builder.git /var/www/html/public/local/io_example_builder \
    && git clone --depth 1 --branch "${QUIZ_PLUGIN_REF}" \
        https://github.com/thinhnq-ibl/moodle-quizaccess_io_example_builder.git /var/www/html/public/mod/quiz/accessrule/io_example_builder \
    && install -d -o www-data -g www-data -m 0770 /var/www/moodledata \
    && printf 'max_input_vars = 5000\nmemory_limit = 512M\n' > /usr/local/etc/php/conf.d/moodle.ini \
    && printf '<Directory /var/www/html/public>\n\tAllowOverride All\n\tRequire all granted\n\tFallbackResource /r.php\n</Directory>\n' > /etc/apache2/conf-available/moodle-public.conf \
    && a2enconf moodle-public

COPY entrypoint.sh /entrypoint.sh
COPY docker/reviewer-demo.php docker/double-integer.xml /opt/ioeb-demo/
RUN chmod +x /entrypoint.sh
WORKDIR /var/www/html
EXPOSE 80
ENTRYPOINT ["/entrypoint.sh"]
