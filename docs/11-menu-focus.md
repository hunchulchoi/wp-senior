# 모바일 메뉴 키보드 포커스 관리

2026-10-02 · Plane #24 담당 구현. DESIGN.md 6장의 모바일 모달 메뉴 기준을 적용했다.

## 변경 파일

- `wp-content/themes/seniorstay/assets/js/main.js`: 드로어 포커스 이동·순환·복귀와 기존 overflow 복구.
- `tests/test_drawer_focus.mjs`: 실제 main.js를 Node vm에서 실행하는 동작 테스트 16개.
- `docs/11-menu-focus.md`: 구현 범위와 red/green 검증 결과.

기존 header.php의 dialog, aria-modal, 닫기 버튼을 사용하므로 마크업 변경은 필요하지 않았다.

## 동작과 설계

- 메뉴를 열면 사용 가능한 닫기 버튼에 포커스한다. 닫기 버튼이 없거나 비활성이면 첫 번째 사용 가능한 항목으로 이동한다.
- 열려 있는 동안 Tab/Shift+Tab을 처리해 항목 사이를 순환한다. 외부로 이동한 포커스도 다음 Tab 입력에서 내부 첫 항목/마지막 항목으로 회수한다.
- 포커스 가능한 항목은 매번 조회한다. hidden 속성·조상, display:none, visibility:hidden/collapse, inert·aria-hidden 조상, disabled(비활성 fieldset 포함), 숨김 input, 음수 tabindex는 제외한다.
- 사용 가능한 항목이 없으면 dialog에 tabindex=-1을 지정해 포커스하며, 양방향 Tab 입력도 dialog에 유지한다.
- Escape, 닫기 버튼(중첩 요소 클릭 포함), 배경, burger 토글로 닫으면 aria-expanded를 false로 바꾸고 burger로 포커스를 돌린다. 화면 회전·리사이즈로 burger가 숨겨졌다면 보이는 홈 로고 링크로 복귀한다.
- 열기 직전 body의 inline overflow를 보관하고 닫을 때 복원한다. 다시 열면 당시 값을 새로 저장한다. 닫힌 메뉴는 키보드 입력을 가로채지 않는다.
- 기존 카카오 상담 토스트의 클릭 차단, 안내 문구, 알림 역할, 재사용·타이머, 포커스를 옮기지 않는 동작을 유지한다.

## TDD 검증

테스트를 먼저 작성하고 구현 전 다음 명령을 실행해 실패를 확인했다.

```bash
node --test tests/test_drawer_focus.mjs tests/test_kakao_demo.mjs
```

- **Red**: 총 17개 중 포커스 테스트 14개 실패, 기존 카카오 테스트 3개 통과. exit code 1.
- **Green**: 구현 후 동일 명령에서 17개 모두 통과. exit code 0.

테스트의 DOM fixture는 이벤트 버블링·동일 이벤트의 복수 리스너, activeElement/focus, 스타일·조상의 숨김, 미처리 Tab의 기본 이동을 모델링한다. main.js를 복제하거나 소스 문자열만 검사하지 않는다. 일반 순방향·역방향 이동, 양 끝 순환, 외부 포커스 회수, 각 닫기 경로, 항목 추가·숨김, 빈 메뉴, 반복 열기와 overflow 복구, 메뉴 내 카카오 아이콘 클릭을 검증한다. 실제 Chrome 390px 화면에서 열기·양방향 Tab 순환·Escape·닫기 버튼 복귀를 검증했다. 1024px로 넓힌 뒤 닫으면 홈 로고 링크로 복귀하는 경로도 확인했다. 안내문은 16px이며 가로 넘침이 없었다. 보조기술 검수는 수행하지 않았다.

## 독립 리뷰 및 반영

루트에서 `codex exec --sandbox read-only`로 독립 리뷰를 완료했다. 공고 요구사항 일치(최우선), 코드 품질·버그·엣지 케이스, 테스트 커버리지를 검토했다.

리뷰에서 모바일 메뉴를 연 뒤 데스크톱 너비로 변경하면 숨겨진 burger에 포커스를 돌릴 수 없는 결함 1건을 발견했다. 이 경로의 Escape·닫기 버튼 테스트 2개를 먼저 실패 확인 후, 보이는 홈 로고 링크로 포커스를 복귀하도록 수정했다. 최종 Node 테스트 19개 모두 통과했다. Python 18개와 기존 PHP 회귀·구문 검사도 통과했다.

테마 및 스크립트 캐시 버전은 0.1.6이다. Plane 문서와 #24 댓글·상태에 작업 결과를 기록한다.
