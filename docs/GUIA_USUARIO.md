# Guía de usuario

## Cluster local (kind)
```bash
kind create cluster --name helm-weekly --config kind-config.yaml
kubectl apply -f manifests/ingress-nginx-kind.yaml
kubectl label node helm-weekly-control-plane ingress-ready=true --overwrite
kubectl -n ingress-nginx rollout status deploy/ingress-nginx-controller --timeout=120s
```

## Instalación

Laravel + MySQL:
```bash
helm install hw . -n laravel --create-namespace -f values-laravel.yaml --set namespaceCreate=false
```

Laravel + MySQL + phpMyAdmin:
```bash
helm install hw . -n laravel --create-namespace -f values-full.yaml --set namespaceCreate=false
```

Acceso por IP (sin hosts/DNS):
```bash
helm install hw . -n laravel --create-namespace -f values-ip.yaml --set namespaceCreate=false
```
## Actualización
```bash
helm upgrade hw . -n laravel -f values-full.yaml --set namespaceCreate=false
```

## Desinstalar
```bash
helm uninstall hw -n laravel
```

## Verificar
```bash
kubectl get pods -n laravel
kubectl get svc -n laravel
kubectl get ingress -n laravel
```

## Acceso
- Laravel: host definido en `values.yaml`
- phpMyAdmin: host definido en `values.yaml`
Si usas `values-ip.yaml`, accedes por IP y el phpMyAdmin queda en `/pma/`.

## Exponer en LAN (Windows)
Ejecuta `scripts/ingress-menu.cmd` para abrir/cerrar puertos 80/443.

## Credenciales
- MySQL user: `laravel`
- MySQL password: `laravelpass`
- DB: `laraveldb`

## Seed de datos
Activado por defecto con `seed.enabled: true`.

## Backup (opcional)
Activa en `values.yaml`:
```yaml
backup:
  enabled: true
  schedule: "0 2 * * *"
```
