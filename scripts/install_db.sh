#!/usr/bin/env bash
set -euo pipefail

# Usage: ./scripts/install_db.sh [mysql_user] [database]
USER_NAME="${1:-root}"
DB_NAME="${2:-hey_db}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"

echo "==> Hey DB install (user=$USER_NAME db=$DB_NAME)"
mysql -u "$USER_NAME" -p < "$ROOT/database/schema.sql"
mysql -u "$USER_NAME" -p "$DB_NAME" < "$ROOT/database/migrations/002_indexes.sql" || true
mysql -u "$USER_NAME" -p "$DB_NAME" < "$ROOT/database/migrations/003_procedures.sql"
mysql -u "$USER_NAME" -p "$DB_NAME" < "$ROOT/database/seeds/seed.sql"
echo "==> Done. Admin: admin / Admin@123456"
