#!/usr/bin/env bash
set -euo pipefail

# Usage:
#   sudo ./scripts/install-harbor-wsl.sh [--online|--offline] [--version vX.Y.Z] [--port 8081] [--host <ip>] [--data /path]

MODE="offline"
HARBOR_VERSION="v2.14.1"
HTTP_PORT="8081"
HARBOR_HOST=""
DATA_VOLUME=""
FORCE="false"

while [[ $# -gt 0 ]]; do
  case "$1" in
    --online)
      MODE="online"
      shift
      ;;
    --offline)
      MODE="offline"
      shift
      ;;
    --version)
      HARBOR_VERSION="$2"
      shift 2
      ;;
    --port)
      HTTP_PORT="$2"
      shift 2
      ;;
    --host)
      HARBOR_HOST="$2"
      shift 2
      ;;
    --data)
      DATA_VOLUME="$2"
      shift 2
      ;;
    --force)
      FORCE="true"
      shift
      ;;
    *)
      echo "Argumento no reconocido: $1" >&2
      exit 1
      ;;
  esac
 done

if [[ "$(id -u)" -ne 0 ]]; then
  echo "Este script debe ejecutarse con sudo." >&2
  exit 1
fi

if [[ -z "${HARBOR_HOST}" ]]; then
  HARBOR_HOST=$(hostname -I | awk '{print $1}')
fi

if [[ -z "${HARBOR_HOST}" ]]; then
  echo "No se pudo detectar la IP de WSL. Usa --host <ip>." >&2
  exit 1
fi

if [[ -z "${DATA_VOLUME}" ]]; then
  if [[ -n "${SUDO_USER:-}" ]]; then
    USER_HOME=$(getent passwd "${SUDO_USER}" | cut -d: -f6)
    DATA_VOLUME="${USER_HOME}/harbor-data"
  else
    DATA_VOLUME="/root/harbor-data"
  fi
fi

INSTALL_BASE="/tmp/harbor-install"
INSTALL_DIR="${INSTALL_BASE}/harbor"

if [[ -d "${INSTALL_DIR}" ]]; then
  if [[ "${FORCE}" == "true" ]]; then
    rm -rf "${INSTALL_DIR}"
  else
    echo "Ya existe ${INSTALL_DIR}. Usa --force para reemplazar." >&2
    exit 1
  fi
fi

mkdir -p "${INSTALL_BASE}"
cd "${INSTALL_BASE}"

ARCHIVE="harbor-${MODE}.tgz"
URL="https://github.com/goharbor/harbor/releases/download/${HARBOR_VERSION}/harbor-${MODE}-installer-${HARBOR_VERSION}.tgz"

echo "Descargando ${URL}..."
curl -L -o "${ARCHIVE}" "${URL}"

echo "Descomprimiendo..."
tar -xzf "${ARCHIVE}"

cd "${INSTALL_DIR}"
cp harbor.yml.tmpl harbor.yml

python3 - <<PY
from pathlib import Path
import re

path = Path("${INSTALL_DIR}/harbor.yml")
text = path.read_text()

host = "${HARBOR_HOST}"
port = "${HTTP_PORT}"
data_volume = "${DATA_VOLUME}"

lines = text.splitlines()
new_lines = []
inside_https = False
inside_http = False
for line in lines:
    if line.startswith('hostname:'):
        new_lines.append(f'hostname: {host}')
        continue
    if line.startswith('http:'):
        inside_http = True
        new_lines.append(line)
        continue
    if inside_http:
        if re.match(r'^\S', line):
            inside_http = False
        else:
            if line.strip().startswith('port:'):
                new_lines.append(f'  port: {port}')
                continue
    if line.startswith('https:'):
        inside_https = True
        new_lines.append('# https:')
        continue
    if inside_https:
        if line.strip() == '' or re.match(r'^\S', line):
            inside_https = False
            new_lines.append(line)
            continue
        new_lines.append('# ' + line)
        continue
    if line.startswith('data_volume:'):
        new_lines.append(f'data_volume: {data_volume}')
        continue
    new_lines.append(line)

path.write_text('\n'.join(new_lines) + '\n')
PY

mkdir -p "${DATA_VOLUME}"

echo "Instalando Harbor..."
./install.sh

echo ""
echo "Harbor instalado."
echo "URL: http://${HARBOR_HOST}:${HTTP_PORT}"
echo "Usuario: admin"
echo "Password: Harbor12345"
