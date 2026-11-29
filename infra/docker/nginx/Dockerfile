# LUMRET web entry point: serves the staff SPA and the public runtime assets, proxies application paths to php-fpm.
# Build context: repository root. Runs as non-root (uid 101) on :8080.

FROM node:22-alpine AS spa
WORKDIR /src/frontend
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY frontend/ ./
RUN npm run build

FROM node:22-alpine AS runtime-assets
WORKDIR /src/runtime
COPY runtime/package.json runtime/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY runtime/ ./
RUN mkdir -p /src/backend/public && npx vite build

FROM nginxinc/nginx-unprivileged:1.29-alpine AS web
COPY infra/docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=spa /src/frontend/dist /usr/share/nginx/spa
COPY --from=runtime-assets /src/backend/public/runtime /usr/share/nginx/runtime
EXPOSE 8080
HEALTHCHECK --interval=10s --timeout=3s --retries=6 CMD wget -q -O /dev/null http://127.0.0.1:8080/nginx-health || exit 1
