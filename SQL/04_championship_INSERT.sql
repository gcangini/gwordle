INSERT IGNORE INTO championship (ym, start_id, end_id)
WITH RECURSIVE months AS (
    SELECT DATE('2022-11-01') AS m_start
    UNION ALL
    SELECT DATE_ADD(m_start, INTERVAL 1 MONTH)
    FROM months
    WHERE m_start < DATE_FORMAT(CURDATE(), '%Y-%m-01')
)
SELECT
    DATE_FORMAT(m_start, '%Y-%m')                   AS ym,
    500 + DATEDIFF(m_start, '2022-11-01')           AS start_id,
    500 + DATEDIFF(LAST_DAY(m_start), '2022-11-01') AS end_id
FROM months
WHERE NOT EXISTS (
    SELECT 1 FROM championship c WHERE c.ym = DATE_FORMAT(m_start, '%Y-%m')
);