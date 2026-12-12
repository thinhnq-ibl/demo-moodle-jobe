FROM moodlehq/moodle-php-apache:8.2

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates curl git \
    && rm -rf /var/lib/apt/lists/*

RUN curl -fsSL https://packaging.moodle.org/stable404/moodle-latest-404.tgz -o /tmp/moodle.tgz \
    && tar -xzf /tmp/moodle.tgz -C /var/www \
    && rm /tmp/moodle.tgz \
    && rm -rf /var/www/html \
    && mv /var/www/moodle /var/www/html

RUN git clone --depth 1 --branch v5.9.3 https://github.com/trampgeek/moodle-qtype_coderunner.git \
        /var/www/html/question/type/coderunner \
    && git clone --depth 1 --branch v1.4.8 \
        https://github.com/trampgeek/moodle-qbehaviour_adaptive_adapted_for_coderunner.git \
        /var/www/html/question/behaviour/adaptive_adapted_for_coderunner \
    && install -d -o www-data -g www-data -m 0770 /var/www/moodledata \
    && printf 'max_input_vars = 5000\nmemory_limit = 512M\n' > /usr/local/etc/php/conf.d/moodle.ini

COPY entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh
WORKDIR /var/www/html
EXPOSE 80
ENTRYPOINT ["/entrypoint.sh"]
