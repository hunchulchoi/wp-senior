FROM maven:3.9.9-eclipse-temurin-17 AS build
WORKDIR /build
COPY pom.xml ./
COPY src ./src
# test runs the real KoreanAnalyzer and HTTP contract tests before packaging.
RUN mvn --batch-mode --no-transfer-progress verify
# Distribute original, unmodified Lucene jars AND their actual license/notice files.
# Each jar retains its META-INF notices; extracted files are also human-readable in /app/legal.
RUN set -eu; \
    mkdir -p target/legal; \
    for dependency in /build/target/lib/*.jar; do \
      name="$(basename "$dependency" .jar)"; \
      mkdir -p "/build/target/legal/$name"; \
      cd "/build/target/legal/$name"; \
      notices="$(jar tf "$dependency" | grep -E '^META-INF/(LICENSE|NOTICE)(\.[^/]*)?$')"; \
      test -n "$notices"; \
      jar xf "$dependency" $notices; \
    done

FROM eclipse-temurin:17-jre-jammy AS runtime
WORKDIR /app
RUN groupadd --gid 10001 nori && useradd --uid 10001 --gid nori --no-create-home --shell /usr/sbin/nologin nori
COPY --from=build /build/target/nori-service-1.0.0.jar /app/nori-service.jar
COPY --from=build /build/target/lib /app/lib
COPY --from=build /build/target/legal /app/legal
USER 10001:10001
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --retries=3 \
  CMD ["java", "-Xmx32m", "-cp", "/app/nori-service.jar", "internal.nori.HealthCheck"]
ENTRYPOINT ["java", "-Xmx128m", "-cp", "/app/nori-service.jar:/app/lib/*", "internal.nori.NoriService"]
