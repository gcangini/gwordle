INSERT INTO `games` (`id`, `day`, `word`)
SELECT
    CAST(`wordle` AS UNSIGNED) AS `id`,
    `day`,
    UPPER(`word`) AS `word`
FROM `words`
WHERE `day` >= '2022-11-01'
  AND `wordle` IS NOT NULL
ORDER BY CAST(`wordle` AS UNSIGNED) ASC
ON DUPLICATE KEY UPDATE
    `word` = VALUES(`word`);


-- mese con parametri inziali di data e id
INSERT INTO `games` (`id`, `day`, `word`)
WITH RECURSIVE
params AS (
    SELECT DATE '2026-12-01' AS start_date, 1991 AS start_id
),
giorni AS (
    SELECT
        start_date AS d,
        start_id AS id,
        LAST_DAY(start_date) AS end_date
    FROM params
    UNION ALL
    SELECT
        DATE_ADD(d, INTERVAL 1 DAY),
        id + 1,
        end_date
    FROM giorni
    WHERE d < end_date
)
SELECT g.id, g.d, NULL
FROM giorni g
WHERE NOT EXISTS (
    SELECT 1
    FROM `games` AS existing
    WHERE existing.`id` = g.id
);