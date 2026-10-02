# Relevanssi·Nori 검색 실행 환경

2026-10-02 · Plane #25 · 사용자 추가 요청. 테마 버전 0.1.7.

## 구성

- 검색 색인은 WordPress의 MariaDB에 저장하는 Relevanssi 무료판 4.28.4를 사용한다. 공식 WordPress 배포 ZIP을 빌드 중 내려받고 SHA-256 `44a042ee2c255fc5a1eb2a9793643147e528b4400e0b0949a58ef772f2eddff5`를 검증한다. 운영 요청 중 다운로드하지 않는다.
- Nori는 공식 Apache Lucene 9.12.3 `KoreanAnalyzer`를 Java 17 내부 HTTP 서비스로 실행한다. MIXED 복합어 분석, 조사·품사 필터, 한자 독음 변환, 소문자 처리를 제공한다. 별도 Elasticsearch 색인이나 라이선스가 필요하지 않은 직접 라이브러리 사용이다.
- `POST /analyze`의 본문은 UTF-8 `text/plain`, 응답은 `{"tokens":["숙소","병원"]}`다. 순서와 중복을 보존한다. 요청 한도 64KiB, 잘못된 UTF-8 400, 과대 요청 413, 지원하지 않는 메서드 405, 과부하 503. `GET /health`는 준비 상태를 확인한다.
- 서비스는 컨테이너 내부 8080만 사용하며 호스트 포트·공개 라우터가 없다. 운영 WordPress 연결은 `http://wp-senior-nori:8080`, 로컬은 `http://nori:8080`이다. `SS_NORI_URL`은 서버 환경변수이며 검색 화면에서 변경할 수 없다.
- 런타임은 비특권 사용자, 읽기 전용 파일시스템, 128MiB Java 힙과 256MiB 컨테이너 한도를 사용한다. Apache 라이선스와 NOTICE를 원본 JAR 및 `/app/legal`에 보존한다.

## 설치·배포

`docker compose -f docker-compose.yml up -d --build`로 로컬 WordPress와 Nori를 실행한다. 공통 Dockerfile의 `local` 타깃과 로컬 entrypoint가 플러그인 바인드 마운트에 Relevanssi를 설치하므로 새 체크아웃에서도 수동 플러그인 다운로드가 필요 없다. 데이터·업로드 볼륨은 유지한다.

운영은 기존 Portainer `compose.yaml` 배포를 사용한다. Nori의 healthcheck 통과 후 WordPress가 시작된다. WordPress 이미지에는 고정 버전 Relevanssi와 검색 MU 플러그인을 포함한다. 기존 `main` 푸시 후 버전 태그 푸시 절차로 두 서비스를 함께 재배포한다.

## 검증

- 실제 Java 17 컨테이너 빌드에서 Lucene 사전과 HTTP 서비스 self-test 164 assertions 통과. 초기 테스트 실패 → 구현 → 검증을 거쳤다. 과대 본문을 너무 일찍 거절할 때 Java 17에서 413 응답이 유실되던 문제를 동일 실패 테스트로 수정했다.
- 로컬 WordPress 이미지 및 운영 이미지 빌드 통과. Python 배포 계약 테스트에서 내부 서비스의 비공개 연결·설치 버전·체크섬을 검증한다.
- 로컬 Docker 디스크 부족으로 색인이 저장되지 않는 상황을 발견했다. 미사용 빌드 캐시만 정리하고 누락된 검색 테이블을 재생성하여 복구했다. 실행 데이터·업로드 볼륨은 삭제하지 않았다.

근거: [Relevanssi 공식 플러그인](https://wordpress.org/plugins/relevanssi/), [공식 언어 지원 설명](https://www.relevanssi.com/knowledge-base/relevanssi-and-languages/), [Apache Lucene Nori API](https://lucene.apache.org/core/9_12_3/analysis/nori/index.html).
