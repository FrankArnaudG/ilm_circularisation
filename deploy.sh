#!/usr/bin/env bash
# Script de déploiement : à lancer depuis la racine du projet sur le serveur
# (`./deploy.sh`), après la configuration initiale (.env, base de données,
# clé d'application). Récupère la dernière version du code, réinstalle les
# dépendances, reconstruit les assets et remet les caches à jour.
set -euo pipefail

cd "$(dirname "$0")"

echo "==> git pull"
git pull origin main

echo "==> composer install"
composer install --no-dev --optimize-autoloader

echo "==> npm install && npm run build"
npm install
npm run build

echo "==> php artisan migrate"
php artisan migrate --force

echo "==> php artisan storage:link"
php artisan storage:link || true

echo "==> mise en cache config/routes/vues"
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Déploiement terminé."
