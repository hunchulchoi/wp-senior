# wp-senior 배포 이미지 — Portainer가 git 리포에서 빌드한다.
# 로컬 개발은 docker-compose.yml(바인드 마운트)을 사용; 이 파일은 프로덕션 전용.
FROM wordpress:6.8.2-php8.3-apache

# PHP 업로드/메모리 한도 (로컬 compose와 같은 파일 공용)
COPY docker/php/uploads.ini /usr/local/etc/php/conf.d/uploads.ini

# 업로드 디렉터리 PHP 실행 차단 등 Apache 하드닝
COPY docker/apache/hardening.conf /etc/apache2/conf-enabled/seniorstay-hardening.conf

# 소스를 /opt에 베이크 — 커스텀 entrypoint가 컨테이너 시작 시 wp-content로 동기화.
# (볼륨 위에 직접 COPY하면 볼륨에 남은 구버전이 덮이지 않는 함정이 있다)
COPY wp-content/themes/seniorstay /opt/wp-senior/themes/seniorstay
COPY wp-content/mu-plugins /opt/wp-senior/mu-plugins
COPY wp-content/plugins /opt/wp-senior/plugins
COPY scripts /opt/wp-senior/scripts

COPY docker/wordpress/entrypoint.sh /usr/local/bin/wp-senior-entrypoint.sh
RUN chmod +x /usr/local/bin/wp-senior-entrypoint.sh

ENTRYPOINT ["/usr/local/bin/wp-senior-entrypoint.sh"]
CMD ["apache2-foreground"]
