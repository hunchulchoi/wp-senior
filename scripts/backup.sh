#!/usr/bin/env bash
# SeniorStay 백업 스크립트 — DB + wp-content + 문서 패키징
# 사용법: ./scripts/backup.sh  (프로젝트 루트에서)
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
STAMP="$(date +%Y%m%d-%H%M%S)"
OUT="$ROOT/backups/seniorstay-$STAMP"
mkdir -p "$OUT"

echo "== 1/4 DB 덤프"
docker compose -f "$ROOT/docker-compose.yml" exec -T db \
	mariadb-dump -u wordpress -pwordpress_pw wordpress > "$OUT/db.sql"
echo "  → db.sql ($(wc -l < "$OUT/db.sql") lines)"

echo "== 2/4 wp-content 소스 (테마+mu-plugins+플러그인 목록)"
tar czf "$OUT/wp-content-src.tar.gz" \
	-C "$ROOT/wp-content" themes mu-plugins
docker compose -f "$ROOT/docker-compose.yml" run --rm wpcli plugin list --format=csv > "$OUT/plugins.csv" 2>/dev/null || true

echo "== 3/4 업로드 미디어"
docker compose -f "$ROOT/docker-compose.yml" cp wordpress:/var/www/html/wp-content/uploads "$OUT/uploads" 2>/dev/null || true

echo "== 4/4 문서·디자인·설정"
tar czf "$OUT/docs-design.tar.gz" -C "$ROOT" docs design scripts docker-compose.yml docker 2>/dev/null || true

echo ""
echo "완료 → $OUT"
du -sh "$OUT"
