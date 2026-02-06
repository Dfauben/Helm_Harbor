# Arquitectura del chart

## Componentes
- **Laravel (Deployment)**
  - Imagen: `bitnami/laravel`
  - Servicio interno ClusterIP
  - Ingress para acceso HTTP
  - Probes de liveness/readiness
  - PVC para `/app/public`

- **MySQL (StatefulSet)**
  - Imagen oficial `mysql`
  - Servicio Headless
  - PVC para datos
  - Credenciales desde Secret

- **phpMyAdmin (Deployment, opcional)**
  - Imagen oficial `phpmyadmin`
  - Autenticación activada (cookie)
  - Ingress para acceso HTTP

- **Backup (CronJob, opcional)**
  - Usa la imagen de MySQL para `mysqldump`
  - PVC dedicado
  - Horario configurable

## Flujos
1. Laravel consume MySQL via Service interno (`<release>-mysql`).
2. phpMyAdmin se conecta al mismo Service.
3. Ingress expone Laravel y phpMyAdmin según `values.yaml`.

## Decisiones clave
- **MySQL = StatefulSet**: cumple el requisito de no usar Deployment.
- **Secret con stringData**: contraseñas en claro en values (requisito), no codificadas.
- **GPU opcional**: `gpu: 0` por defecto; si hay GPU, se habilita `nvidia.com/gpu`.
