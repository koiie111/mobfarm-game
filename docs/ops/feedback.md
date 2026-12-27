# Ежемесячный разбор ошибок

В первый рабочий день месяца или по запросу владельца разберите обращения игроков по этому регламенту. Источники — раздел форума «Баги/Ошибки» (7), заявки «Ошибка» и общий чат. Автоматической публикации сообщений нет.

## Подготовка выборки

1. Владелец готовит изолированную обезличенную копию с сохранёнными связями и порядком записей. Удалите персональные данные и секреты в том числе из свободного текста, заголовков, ссылок и цитат. Используйте доступ только на чтение. Не подключайте к рабочей БД тестовый стенд или агента.
2. Сверьте номер раздела и три последние обработанные позиции с закрытым журналом разбора. При первом запуске с нуля просмотрите доступную историю с учётом уже зарегистрированных ошибок. После пересоздания базы проверьте непрерывность нумерации. В тикетах нет отдельной даты или столбца типа, [форма](../../inc/support.php) записывает тип первой строкой.
3. Подставьте позиции вместо нулей и выполните блок в одной сессии MySQL 8. Сохраните три верхние границы отдельно до конца разбора. Если у источника нет новых сообщений, это не означает, что другие источники пусты.

```sql
SET @forum_after = 0, @ticket_after = 0, @chat_after = 0;
START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY;

SELECT GREATEST(@forum_after, COALESCE(MAX(id), 0)) AS forum_until FROM kolhoz_forum;
SELECT GREATEST(@ticket_after, COALESCE(MAX(id), 0)) AS ticket_until FROM kolhoz_tikets;
SELECT GREATEST(@chat_after, COALESCE(MAX(id), 0)) AS chat_until FROM kolhoz_chat;

SELECT id, name, msg FROM kolhoz_forum
WHERE type = 'tema' AND mother = 7 AND id > @forum_after
UNION ALL
SELECT f.id, t.name, f.msg FROM kolhoz_forum AS f
JOIN kolhoz_forum AS t ON t.id = f.mother AND t.type = 'tema' AND t.mother = 7
WHERE f.type = 'komm' AND f.id > @forum_after
ORDER BY id;

SELECT id, msg FROM kolhoz_tikets
WHERE id > @ticket_after
  AND TRIM(TRAILING CHAR(13) FROM SUBSTRING_INDEX(msg, CHAR(10), 1)) = 'Тип заявки: Ошибка'
ORDER BY id;

SELECT c.id, c.msg FROM kolhoz_chat AS c
JOIN kolhoz_chat AS r ON r.id = c.mother AND r.type = 'room' AND r.admod = '0'
WHERE c.id > @chat_after AND c.type = 'komm' AND COALESCE(c.privat, 0) = 0 AND c.admod = '0'
ORDER BY c.id;
COMMIT;
```

## Итоги

Сгруппируйте обращения по темам (старт игры, покупки, ошибки, удобство) и объедините дубликаты. Отделите предложения от воспроизводимых ошибок. Повторите описанные действия на анонимной копии. В закрытом журнале укажите период, охват, число обращений и три самые частые подтверждённые проблемы. При отсутствии данных отметьте это явно. Не публикуйте тексты сообщений, ники и идентификаторы игроков.
