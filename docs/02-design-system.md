# WK158847-T02: 5060 시니어 친화 디자인 시스템 & 스타일 가이드

구현 위치: `wp-content/themes/seniorstay/assets/css/tokens.css` (CSS Custom Properties)

---

## 1. 타이포그래피

| 토큰 | 크기 | 용도 |
|------|------|------|
| `--fs-hero` | 40px / 모바일 32px | 메인 헤드라인 (H1) |
| `--fs-h2` | 30px / 모바일 26px | 섹션 제목 |
| `--fs-h3` | 24px / 모바일 22px | 소제목 |
| `--fs-body` | **18px** | 기본 본문 (시니어 최소 기준) |
| `--fs-body-lg` | 20px | 강조 본문, 리드 문단 |
| `--fs-small` | 16px | 캡션·메타 (16px 미만 금지) |

- 서체: **Pretendard** (CDN), fallback `-apple-system, "Noto Sans KR", sans-serif`
- `line-height: 1.7` (170%), `letter-spacing: -0.02em`
- 숫자·가격: `font-variant-numeric: tabular-nums`

## 2. 컬러 팔레트 (WCAG AAA ≥ 7:1)

| 역할 | 토큰 | 값 | 대비 |
|------|------|-----|------|
| 배경 | `--c-bg` | `#FDFBF7` 웜 크림 (Warm Editorial) | — |
| 서피스 | `--c-surface` | `#FFFFFF` | — |
| 본문 | `--c-text` | `#1C1917` 스톤 블랙 | 17.6:1 (AAA) |
| 보조 텍스트 | `--c-text-2` | `#44403C` | 9.4:1 (AAA) |
| 브랜드 | `--c-primary` | `#1B4332` 포레스트 그린 | 11.4:1 (AAA) |
| 강조 | `--c-accent` | `#78350F` 딥 앰버 | 8.9:1 (AAA) |
| 경계선 | `--c-border` | `#E4DDD1` | — |
| 카카오 CTA | `--c-kakao` | `#FEE500` 배경 + `#191919` 텍스트 | 버튼 전용 |
| 체크(포함) | `--c-include` | `#15803D` | — |
| 엑스(불포함) | `--c-exclude` | `#64748B` | — |

원칙: 흐린 회색 본문 금지. `accent`는 소형 텍스트에 단독 사용하지 않고 배지/아이콘으로만 사용.

## 3. 터치 & 간격 (시니어 오터치 방지)

- `--touch-min: 54px` — 모든 버튼·탭·링크 최소 높이
- `--touch-gap: 16px` — 인터랙션 요소 간 최소 간격
- `--radius-card: 16px`, `--radius-btn: 12px`, `--radius-badge: 999px`
- 섹션 수직 여백: 데스크톱 96px / 모바일 64px

## 4. 반응형 브레이크포인트

| 이름 | 범위 | 레이아웃 |
|------|------|----------|
| Mobile | ~ 767px | 1열, Sticky 카카오 바, 드로어 내비 |
| Tablet | 768 ~ 1023px | 2열 카드 |
| Desktop | 1024px ~ | 최대 폭 1200px, 3열 카드 |

## 5. 컴포넌트 규격

- **카카오 CTA 버튼**: `#FEE500` 배경, `#191919` 18px Bold, 높이 56px, 좌측 카카오 로고
- **활동 강도 뱃지**: `산책형`(그린) / `탐방형`(앰버) — pill, 16px Bold
- **포함/불포함 카드**: 포함 `#15803D` ✓ / 불포함 `#64748B` ✗ 2단 대비 카드
- **타임라인 아코디언**: 주차별 카드, 헤더 높이 ≥ 56px, 펼침 상태 명확한 화살표
- **Sticky 바**: 모바일 전용, 뷰포트 하단 고정 56~64px, safe-area 패딩 포함

## 6. 안티패턴 (금지 목록)

- 본문 16px 미만, 회색 대비 4.5:1 미만 텍스트
- 레이어 팝업, 자동 슬라이드 캐러셀, 깜빡이는 배너
- 다단 드롭다운 메뉴, hover 전용 인터랙션
- 영문 UI 라벨 ("Detail", "Contact" 등) — 전면 한글화
