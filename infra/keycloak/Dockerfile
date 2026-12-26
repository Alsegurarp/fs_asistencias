# Java 25 recibe el CPU de octubre y el bloqueo de certificados eMudhra.
# La imagen oficial aún incluye Java 21 y certificados vulnerables de UBI.
ARG TARGETARCH
# UBI 9.9 trae glibc 2.34-290.el9_9.3 (CVE-2026-136270 y CVE-2026-146838, altas).
# Al cambiar el digest también se descartan los paquetes viejos de la caché local.
FROM registry.access.redhat.com/ubi9:9.9@sha256:2d21cd0f4df65ece0483d3c4469887d09070077ebef20efb9f3da67016718096 AS system
RUN mkdir /mnt/rootfs && \
    dnf install --installroot /mnt/rootfs --releasever 9 --setopt=install_weak_deps=false --nodocs -y \
        bash coreutils-single glibc-langpack-en grep sed findutils zlib tar gzip && \
    dnf --installroot /mnt/rootfs clean all && \
    printf 'keycloak:x:1000:0:Keycloak:/opt/keycloak:/sbin/nologin\n' >> /mnt/rootfs/etc/passwd

FROM scratch AS base
COPY --from=system /mnt/rootfs/ /

FROM base AS java-amd64
ADD --checksum=sha256:3d40d69461200594380ac84c17be6224539022028730cffe043ac70c41ffd1d5 https://download.oracle.com/java/25/archive/jdk-25.0.5.1_linux-x64_bin.tar.gz /tmp/java.tar.gz

FROM base AS java-arm64
ADD --checksum=sha256:2c30d5fe69796452732d32e746c5f4b4031e4991e2be9a3313f76e51fe5196ee https://download.oracle.com/java/25/archive/jdk-25.0.5.1_linux-aarch64_bin.tar.gz /tmp/java.tar.gz

FROM java-${TARGETARCH} AS java
RUN mkdir /opt/java && tar -xzf /tmp/java.tar.gz -C /opt/java --strip-components=1

FROM quay.io/keycloak/keycloak:26.8.1@sha256:79c623a22abacf3fe6c00a5fb30f5b7843d717b234033b80995891c06116d244 AS keycloak
# GHSA-xxph-c9ww-hj94: retirar el reemplazo cuando Keycloak incluya Guava >=33.7.2.
# Se conserva el nombre referenciado por Quarkus; los metadatos del JAR declaran 33.7.2-jre.
# Se descarga del espejo oficial de Maven Central en Google Cloud: repo.maven.apache.org
# responde 429 a los runners de GitHub y el checksum fijo garantiza el mismo archivo.
ADD --chown=1000:0 --chmod=0644 --checksum=sha256:b530942257fb935f8b2cfaa5f8eb5bd59c555fd8e8d01b8ce98912e077ea606c https://maven-central.storage-download.googleapis.com/maven2/com/google/guava/guava/33.7.2-jre/guava-33.7.2-jre.jar /opt/keycloak/lib/lib/main/com.google.guava.guava-33.6.0-jre.jar

FROM base AS runtime
ENV JAVA_HOME=/opt/java \
    PATH=/opt/java/bin:/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin \
    LANG=en_US.UTF-8 \
    KC_RUN_IN_CONTAINER=true
COPY --from=java /opt/java/ /opt/java/
USER 1000

# El motor y la sonda quedan fijados al construir con el mismo Java del runtime.
FROM runtime AS build
ENV KC_DB=postgres KC_HEALTH_ENABLED=true
COPY --from=keycloak --chown=1000:0 /opt/keycloak/ /opt/keycloak/
RUN /opt/keycloak/bin/kc.sh build

FROM runtime
COPY --from=build --chown=1000:0 /opt/keycloak/ /opt/keycloak/
# Definición del realm. No lleva claves, secretos ni usuarios.
COPY --chown=1000:0 realm/ /opt/keycloak/data/import/
# Pantallas de acceso con la marca: estilos y textos sobre el tema de Keycloak.
COPY --chown=1000:0 themes/ /opt/keycloak/themes/
ENTRYPOINT ["/opt/keycloak/bin/kc.sh"]
