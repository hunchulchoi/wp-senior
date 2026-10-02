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
| `Dockerfile` | `wordpress:6.8.2-php8.3-apache` + 테마/mu-plugins 베이크 |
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

### 최초 1회 설정 (수동)

1. **Portainer 스택 생성**
   - Portainer > Stacks > Add stack > Git repository
   - Repository URL: `ssh://git@forgejo.dgst.me:2222/choihunchul/wp-senior.git`
     (또는 https URL + 자격증명)
   - Compose path: `compose.yaml`
   - Environment variables: 위 표의 `WORDPRESS_DB_PASSWORD` 등 등록
   - **GitOps updates 활성화** — webhook 방식 선택 → 생성되는
     `.../api/stacks/webhooks/<uuid>` URL 복사
   - AutoUpdate 설정에서 **ForceUpdate + ForcePullImage = true**
     (이 옵션이 없으면 동일 커밋에 태그만 붙인 push는 재배포를 스킵한다)

2. **Forgejo repo webhook 등록**
   - forgejo.dgst.me > choihunchul/wp-senior > Settings > Webhooks > Add (Gitea)
   - Target URL: 위에서 복사한 Portainer webhook URL
   - HTTP Method: POST, Trigger On: Push Events, Branch filter: `refs/tags/*`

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

## 운영 명령 (Portainer 호스트에서)

```bash
# WP-CLI (예: 플러그인 목록, 시드 데이터)
docker exec -i <stack>_wpcli_1 wp plugin list        # wpcli 컨테이너가 살아있을 때
docker run --rm --network mariadb_default \
  -v wp-senior_wp_core:/var/www/html --user 33:33 \
  wordpress:cli-php8.3 wp --info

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
