# Harbor en WSL (modo HTTP, puerto 8081)

Guia corta para instalar Harbor en WSL con Docker, igual que lo hemos montado.

## Requisitos
- Docker funcionando en WSL
- Puerto 8081 libre en WSL
- Espacio en disco (el instalador offline pesa ~650MB)

## 1) Descargar e instalar el paquete offline
```bash
mkdir -p /tmp/harbor-install
cd /tmp/harbor-install
curl -L -o harbor-offline.tgz https://github.com/goharbor/harbor/releases/download/v2.14.1/harbor-offline-installer-v2.14.1.tgz
tar -xzf harbor-offline.tgz
```

## 2) Crear y editar `harbor.yml`
```bash
cd /tmp/harbor-install/harbor
cp harbor.yml.tmpl harbor.yml
```

Edita estos valores:
- `hostname`: usa la IP de WSL (`hostname -I | awk '{print $1}'`)
- `http.port`: `8081`
- Comenta el bloque `https:`
- `data_volume`: ` /home/dfaustino/harbor-data`

Ejemplo minimo:
```yaml
hostname: 172.23.197.96

http:
  port: 8081

# https:
#   port: 443
#   certificate: /your/certificate/path
#   private_key: /your/private/key/path

data_volume: /home/dfaustino/harbor-data
```

## 3) Instalar Harbor (requiere sudo)
```bash
cd /tmp/harbor-install/harbor
sudo ./install.sh
```

## 4) Acceso
- URL: `http://<IP_WSL>:8081`
- Usuario: `admin`
- Password inicial: `Harbor12345`

## 5) Crear usuario nuevo (opcional)
1. UI -> Users -> New User
2. Username: `Usuario01`
3. Password: `Pass12345`
4. Guardar

## 6) Crear proyecto
1. UI -> Projects -> New Project
2. Name: `helm-weekly`
3. Access Level: Public (o Private)

## 7) Login y push del chart (OCI)
```bash
helm registry login <IP_WSL>:8081 -u dfaustino -p rgr123 --plain-http
mkdir -p dist
helm package . -d dist
helm push dist/helm-weekly-0.1.0.tgz oci://<IP_WSL>:8081/helm-weekly --plain-http
```

## 8) Pull / Install
```bash
helm pull oci://172.23.197.96:8081/helm-weekly/helm-weekly --version 0.1.0 --plain-http

helm install hw oci://<IP_WSL>:8081/helm-weekly/helm-weekly \
  --version 0.1.0 -n laravel --create-namespace --plain-http
```

## Notas
- HTTP es solo para laboratorio. En serio, usa HTTPS con TLS.
- Si el puerto 8081 esta ocupado, cambia `http.port` en `harbor.yml`.
- Para reiniciar Harbor:
  ```bash
  cd /tmp/harbor-install/harbor
  sudo docker compose down
  sudo docker compose up -d
  ```
