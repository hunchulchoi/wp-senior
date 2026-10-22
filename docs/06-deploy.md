# wp-senior 배포 (devfor.link)

Portainer > Stacks 에서 Git 리포 + 아래 Environment variables로 배포.
`docker compose up`은 로컬에서 실행하지 않는다 — 배포는 Portainer가 한다.
로컬 개발은 기존 `docker-compose.yml` 사용.

- URL: https://wp-senior.devfor.link (Traefik + Let's Encrypt)
- Sablier group: `wp-senior` — idle 1h 뒤 stop, 요청 시 wakeup-ko 페이지 표시
- 미들웨어: `crowdsec-bouncer@file`, `global-ratelimit@file`, `sablier-wp-senior@file`
  (dynamic.yml에 등록 완료)

## 산출물

| 파일 | 용도 |
|---|---|
| `compose.yaml` | Portainer 스택 정의 (build + traefik/sablier 라벨) |
| `Dockerfile` | `wordpress:6.8.2-php8.4-apache` + 테마/mu-plugins 베이크 |
| `docker/wordpress/entrypoint.sh` | 컨테이너 시작 시 `/opt/wp-senior` → `wp-content` 동기화 + wp-config env fingerprint |
| `docker/apache/hardening.conf` | uploads 디렉터리 PHP 실행 차단 |
| `.dockerignore` | `.env` 등 빌드 컨텍스트에서 시크릿 제외 |
| `tests/deploy.sh` | 배포 산출물 검증 (22 checks) |

## Portainer 스택 변수

### 필수
| 변수 | 설명 |
|---|---|
| `WORDPRESS_DB_PASSWORD` | 공용 mariadb `wp_senior` 계정 비밀번호 (`.env` 참조, 미설정 시 배포 즉시 실패) |

### 선택 (기본값 있음)
| 변수 | 기본값 |
|---|---|
| `WORDPRESS_DB_HOST` | `mariadb:3306` (공용 컨테이너) |
| `WORDPRESS_DB_NAME` / `WORDPRESS_DB_USER` | `wp_senior` |
| `WORDPRESS_TABLE_PREFIX` | `ss_` (프로덕션 — 로컬 `wp_`와 분리) |
| `WORDPRESS_DEBUG` | `0` |
| `WP_ENVIRONMENT_TYPE` | `production` |
| `WP_URL` | `https://wp-senior.devfor.link` |
| `WP_PORT` | `18088` (127.0.0.1 직접 접근용, 디버깅) |
| `TRAEFIK_HOST` | `wp-senior.devfor.link` |
| `TRAEFIK_NETWORK` / `MARIADB_NETWORK` | `traefik_default` / `mariadb_default` |
| `TRAEFIK_ENTRYPOINTS` / `TRAEFIK_CERTRESOLVER` | `web,websecure` / `letsencrypt` |

## CD — 태그 push 시 자동 리빌드

autoerp와 동일한 패턴. 스택은 `refs/heads/main`을 추적하고,
태그는 트리거일 뿐 배포 대상은 main HEAD다.

```
git tag vX.Y.Z && git push origin vX.Y.Z
  → Forgejo repo webhook (events=push, branch_filter=refs/tags/*)
  → POST https://portainer.devfor.link/api/stacks/webhooks/<uuid>
  → Portainer stack: git pull + build + redeploy
```

### 설정 현황 (2026-10-02 완료)

- Portainer 스택 id `22` — Git repo 추적 `refs/heads/main`, `compose.yaml`,
  AutoUpdate=Webhook + ForceUpdate + ForcePullImage
- Forgejo webhook id `19` — push / `refs/tags/*` → Portainer stack webhook
- `v0.1.0` 태그 push로 end-to-end 검증 완료 (리빌드 + 재배포 + healthy)

### 남은 수동 작업

- **DNS**: `wp-senior.devfor.link` 레코드 미등록 — devfor.link는 서브도메인
  개별 등록 방식(Cloudflare). 레코드 추가 후 Let's Encrypt 발급·외부 접속 가능.
  (호스트 내부 라우팅은 이미 동작 — `curl -k --resolve` 로 확인)

### 함정 (이번에 실제로 겪은 것 — 다른 프로젝트도 동일)

- compose에 `image:` 선언 → Portainer의 `compose pull`이 레지스트리 조회 →
  "pull access denied"로 배포 실패. `build:`만 두고 `image:`는 제거할 것.
- 호스트 docker 브리지 IPv4 풀 고갈 → `<stack>_default` 네트워크 생성 실패.
  외부 네트워크만 쓰는 서비스는 `default` 네트워크를 아예 제거할 것.

### 릴리스 절차

```bash
git commit -m "..." && git push origin main   # 코드 먼저
git tag vX.Y.Z && git push origin vX.Y.Z      # 태그 → 자동 리빌드/재배포
```

- 커밋만 push하면 배포되지 않는다 — 커밋+태그가 릴리스 표준 절차.
- 수동 재배포: Portainer UI > Stacks > wp-senior > Pull and redeploy
  또는 webhook URL에 POST (204 = 수락).
- webhook URL의 `<uuid>`는 인증 없는 트리거 엔드포인트 — 외부 노출 금지.

## 런타임 구조

- `wp_core` 볼륨: WP 코어 + wp-config.php + 동기화된 코드 (wordpress/wpcli 공유)
- `wp_uploads` 볼륨: 업로드 파일 (재배포해도 유지)
- 테마/mu-plugins는 **이미지에 베이크** + 시작 시 entrypoint가 볼륨으로
  강제 동기화 → 리빌드된 새 이미지의 코드가 항상 반영된다
  (공식 엔트리포인트는 같은 WP 버전이면 기존 파일을 덮지 않는 함정이 있음).
- wp-config.php는 DB/URL 등 설정 env가 바뀐 경우에만 재생성
  (매번 지우면 인증 salt가 재발급돼 세션이 깨진다).
- `plugins`는 gitignore — 운영 중 wp-admin에서 설치하는 플러그인은 볼륨에 유지되고,
  리포에 베이크된 플러그인은 서브디렉터리 단위로만 동기화된다.

## 최초 초기화 (신규 배포 시 1회)

DB가 비어있으면 `/` 가 `wp-admin/install.php`로 리다이렉트된다. 브라우저 마법사 대신
wp-cli로 설치한 기록:

```bash
docker run --rm --network mariadb_default --user 33:33 \
  -v wp-senior_wp_core:/var/www/html \
  -v wp-senior_wp_uploads:/var/www/html/wp-content/uploads \
  -v "$PWD/scripts:/opt/scripts:ro" \
  -e WORDPRESS_DB_HOST=mariadb:3306 -e WORDPRESS_DB_NAME=wp_senior \
  -e WORDPRESS_DB_USER=wp_senior -e WORDPRESS_DB_PASSWORD=<pw> \
  -e WORDPRESS_TABLE_PREFIX=ss_ \
  wordpress:cli-php8.4 bash -c "
    wp core install --url=https://wp-senior.devfor.link --title='SeniorStay 시니어 여행' \
      --admin_user=ss_manager --admin_password=<pw> --admin_email=<email> --skip-email
    wp theme activate seniorstay
    wp option update permalink_structure '/%postname%/'
    wp post create --post_type=page --post_status=publish --post_name=about --post_title='브랜드 소개'
    wp post create --post_type=page --post_status=publish --post_name=faq --post_title='자주 묻는 질문'
    wp eval-file /opt/scripts/seed-products.php
  "
# uploads 볼륨 소유권 (named volume은 root 소유로 생성됨)
docker exec wp-senior-wordpress-1 chown -R www-data:www-data /var/www/html/wp-content/uploads
```

- ★ wp-cli 컨테이너에 **`WORDPRESS_TABLE_PREFIX` 등 env를 빠뜨리면 안 된다** —
  wp-config.php가 `getenv_docker()`로 읽으므로 빠뜨리면 `wp_` 프리픽스로 잘못 설치된다.
  (실제로 겪은 사고: `wp_` 테이블에 설치 → 컨테이너는 `ss_` 조회 → 설치 화면 무한 리다이렉트)
- 테마의 `ss_*` 옵션(카카오 링크, 사업자 정보)은 `wp option update ss_kakao_url ...` 또는
  관리자 화면에서 설정. `ss_opt()` 헬퍼가 `ss_<key>` 옵션을 읽는다.

## 운영 명령 (Portainer 호스트에서)

```bash
# WP-CLI (예: 플러그인 목록, 시드 데이터)
docker exec -i <stack>_wpcli_1 wp plugin list        # wpcli 컨테이너가 살아있을 때
docker run --rm --network mariadb_default \
  -v wp-senior_wp_core:/var/www/html --user 33:33 \
  wordpress:cli-php8.4 wp --info

# DB 덤프 (공용 mariadb)
docker exec mariadb mariadb-dump -u wp_senior -p"<pw>" wp_senior > backup.sql
```

## 검증

```bash
./tests/deploy.sh                                            # 산출물 스모크 테스트
docker compose -f compose.yaml config --quiet                # .env로 렌더링 확인
docker compose -f compose.yaml --env-file /dev/null config   # 필수 변수 누락 → 실패 확인
docker build -t wp-senior:test .                             # 이미지 빌드 확인
```
