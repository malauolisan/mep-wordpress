#!/bin/sh
# Gera os arquivos .zip do plugin e do tema para enviar pelo painel do WordPress.
set -e
cd "$(dirname "$0")"
rm -rf dist && mkdir -p dist
zip -rq dist/mep-core.zip mep-core -x '*.DS_Store'
zip -rq dist/mep-tema.zip mep-tema -x '*.DS_Store'
ls -la dist
