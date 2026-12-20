# Vue + Nginx, versi P12 (dikeraskan)

# ---------- Tahap 1: build aplikasi Vue dengan Node.js ----------
FROM node:22.23.4-alpine AS build
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
ARG VITE_API_URL=/api
ENV VITE_API_URL=${VITE_API_URL}
RUN npm run build

# ---------- Tahap 2: sajikan hasil build dengan Nginx sebagai user "nginx" ----------
FROM nginx:1.30.7-alpine

# Nginx bawaan berjalan sebagai root. Supaya bisa jalan sebagai user "nginx":
# - file pid dipindah ke /tmp (folder yang boleh ditulis user biasa)
# - baris "user nginx;" dihapus (hanya berarti kalau dijalankan root)
# - folder cache/temp nginx diberikan ke user nginx
# apk upgrade: pasang tambalan keamanan paket Alpine (busybox, openssl, libxml2, dll.)
RUN apk upgrade --no-cache \
    && sed -i -e 's,^pid .*,pid /tmp/nginx.pid;,' -e '/^user /d' /etc/nginx/nginx.conf \
    && chown -R nginx:nginx /var/cache/nginx

# File web cukup BISA DIBACA nginx, tidak perlu bisa ditulis -> tetap milik root
COPY nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/dist /usr/share/nginx/html

USER nginx

# User biasa tidak boleh membuka port < 1024, jadi pakai 8080
EXPOSE 8080
