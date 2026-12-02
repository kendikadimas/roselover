#!/bin/bash
# Database terpisah untuk Laravel (dan untuk test).
set -e
mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" <<SQL
CREATE DATABASE IF NOT EXISTS roselover CHARACTER SET utf8mb4;
CREATE DATABASE IF NOT EXISTS roselover_test CHARACTER SET utf8mb4;
CREATE USER IF NOT EXISTS 'roselover'@'%' IDENTIFIED BY '$APP_DB_PASSWORD';
GRANT ALL ON roselover.* TO 'roselover'@'%';
GRANT ALL ON roselover_test.* TO 'roselover'@'%';
SQL
