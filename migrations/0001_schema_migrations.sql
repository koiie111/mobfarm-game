-- DB-01: служебная таблица применённых миграций.
-- Откат: DROP TABLE schema_migrations; только если нужно заново считать миграции неприменёнными.
CREATE TABLE IF NOT EXISTS schema_migrations (
  version varchar(255) NOT NULL,
  applied_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
