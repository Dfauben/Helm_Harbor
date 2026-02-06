#!/usr/bin/env bash
set -euo pipefail

CLUSTER_NAME=${CLUSTER_NAME:-helm-weekly}
NAMESPACE=${NAMESPACE:-laravel}
VALUES_FILE=${VALUES_FILE:-values-ip.yaml}
RELEASE=${RELEASE:-hw}

ROOT_DIR=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)

if ! command -v kind >/dev/null 2>&1; then
  echo "kind no está instalado."
  exit 1
fi
if ! command -v kubectl >/dev/null 2>&1; then
  echo "kubectl no está instalado."
  exit 1
fi
if ! command -v helm >/dev/null 2>&1; then
  echo "helm no está instalado."
  exit 1
fi

if ! kind get clusters | grep -q "^${CLUSTER_NAME}$"; then
  echo "Creando cluster ${CLUSTER_NAME}..."
  kind create cluster --name "${CLUSTER_NAME}" --config "${ROOT_DIR}/kind-config.yaml"
else
  echo "Cluster ${CLUSTER_NAME} ya existe."
fi

kubectl apply -f "${ROOT_DIR}/manifests/ingress-nginx-kind.yaml"

kubectl label node "${CLUSTER_NAME}-control-plane" ingress-ready=true --overwrite
kubectl -n ingress-nginx rollout status deploy/ingress-nginx-controller --timeout=120s

helm upgrade --install "${RELEASE}" "${ROOT_DIR}" -n "${NAMESPACE}" --create-namespace -f "${ROOT_DIR}/${VALUES_FILE}" --set namespaceCreate=false

echo "\nEstado:"
kubectl get pods -n "${NAMESPACE}"
kubectl get svc -n "${NAMESPACE}"
kubectl get ingress -n "${NAMESPACE}"
