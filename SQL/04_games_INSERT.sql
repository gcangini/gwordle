INSERT INTO `games` (`play_date`, `wordle_num`, `solution_word`)
SELECT
    `day` AS `play_date`,
    CAST(`wordle` AS UNSIGNED) AS `wordle_num`,
    UPPER(`word`) AS `solution_word`
FROM `words`
WHERE `day` >= '2022-11-01'
  AND `wordle` IS NOT NULL
ORDER BY CAST(`wordle` AS UNSIGNED) ASC
ON DUPLICATE KEY UPDATE
    `solution_word` = VALUES(`solution_word`);