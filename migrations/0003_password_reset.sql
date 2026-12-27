-- SEC-03: одноразовые токены восстановления пароля (в БД только sha256 токена).
-- Старый «автологин» бессрочен и нигде не обрабатывается: зануляем его.
-- Откат: DROP TABLE kolhoz_password_reset; (автологины не восстанавливаются, они не использовались).
CREATE TABLE IF NOT EXISTS kolhoz_password_reset (
  id int NOT NULL AUTO_INCREMENT,
  id_user int NOT NULL,
  token_hash char(64) NOT NULL,
  expires int NOT NULL,
  used tinyint NOT NULL DEFAULT 0,
  created int NOT NULL,
  ip varchar(45) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY token_hash (token_hash),
  KEY id_user_created (id_user, created),
  KEY ip_created (ip, created)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

UPDATE kolhoz_user SET autologin = '' WHERE autologin <> '';
