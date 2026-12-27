-- SEC-04: неудачные попытки входа на стороне сервера (счётчик в сессии обходился сбросом cookie).
-- Откат: DROP TABLE kolhoz_login_attempts;
CREATE TABLE IF NOT EXISTS kolhoz_login_attempts (
  id int NOT NULL AUTO_INCREMENT,
  ip varchar(45) NOT NULL DEFAULT '',
  nick varchar(64) NOT NULL DEFAULT '',
  time int NOT NULL,
  PRIMARY KEY (id),
  KEY ip_time (ip, time),
  KEY nick_time (nick, time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
