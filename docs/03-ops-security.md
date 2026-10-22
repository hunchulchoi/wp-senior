# WK158847-T06: 워드프레스 코어 세팅 / 도메인·SSL / 보안 최적화

## 1. 로컬 개발 환경 (완료)

```bash
docker compose up -d        # WP 6.x + MariaDB 11 + WP-CLI
open http://localhost:8088  # 사이트 / 관리자: /wp-admin (admin / admin1234)
```

- `docker-compose.yml`: wordpress:6-php8.4-apache, mariadb:11, wordpress:cli-php8.4
- `WORDPRESS_DEBUG=1`, `DISALLOW_FILE_EDIT`, `WP_ENVIRONMENT_TYPE=local`
- 테마 `wp-content/themes/seniorstay` 바인드 마운트, 업로드는 네임드 볼륨
- PHP limits: `docker/php/uploads.ini` (upload 32M / memory 256M)

## 2. 프로덕션 배포 런북 (미팅 후 확정 항목)

### 도메인 & SSL
1. 도메인 등록 (가비아/후이즈) → 호스팅 DNS A레코드 지정
2. 호스팅: 카페24/닷홈 매니지드 WP 또는 VPS + Caddy/Nginx
3. SSL: Let's Encrypt 자동 발급 (Caddy `https://` 자동, 또는 certbot)
4. `wp option update siteurl/home https://도메인` → HTTP→HTTPS 301 리다이렉트
5. HSTS 헤더 적용 (SSL 확정 후)

### 보안 체크리스트 (코드 적용 완료 → mu-plugins/seniorstay-hardening.php)
- [x] XML-RPC 비활성화
- [x] WP 버전(generator) 숨김
- [x] `?author=N` 사용자 열거 차단 + REST `/wp/v2/users` 비공개
- [x] 로그인 오류 메시지 일반화
- [x] 보안 헤더 (nosniff / SAMEORIGIN / Referrer-Policy)
- [x] 관리자 파일 편집기 비활성화 (`DISALLOW_FILE_EDIT`)
- [ ] 프로덕션: `DISALLOW_FILE_MODS` 활성화, 테이블 프리픽스 변경, 관리자 계정명 `admin` 미사용
- [ ] 로그인 2FA (플러그인: WP 2FA) — 대표자 계정 적용 권장
- [ ] 업로드 디렉터리 PHP 실행 차단 (웹서버 레벨)

### 캐싱/성능
- 로컬: 미적용. 프로덕션: 서버 레벨 캐시(카페24/또는 WP Super Cache) + 이미지 WebP 변환 + Lazy load (WP 기본 탑재)

## 3. 백업
- DB: `docker compose exec db mariadb-dump -u wordpress -pwordpress_pw wordpress > backup.sql`
- 프로덕션: 호스팅 스냅샷 + UpdraftPlus 주 1회 외부 백업
