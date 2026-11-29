-- Collapse duplicate sphinx_search_log rows so ON CONFLICT (index_id,
-- search_phrase) DO UPDATE has a single target. PostgreSQL.
-- Sum search_count in a temp table, delete extras, then write the sum
-- onto the remaining row. Updating duplicates in place hits the unique
-- index.
--
-- Prefer admin/upgrade_search_log_unique.php (one invocation per site
-- database). This file is the same statements for a psql session.

-- SELECT index_id, search_phrase, count(*)
-- FROM sphinx_search_log
-- GROUP BY 1, 2
-- HAVING count(*) > 1;

BEGIN;
LOCK TABLE sphinx_search_log IN ACCESS EXCLUSIVE MODE;
-- Discover duplicates from the heap even when the existing index is inconsistent.
SET LOCAL enable_indexscan = off;
SET LOCAL enable_indexonlyscan = off;
SET LOCAL enable_bitmapscan = off;

CREATE TEMP TABLE sphinx_search_log_sum ON COMMIT DROP AS
SELECT index_id, search_phrase,
	SUM(COALESCE(search_count, 1)) AS total,
	MAX(last_searched) AS last_searched,
	(ARRAY_AGG(last_searched_ip ORDER BY last_searched DESC NULLS LAST, ctid))[1] AS last_searched_ip
FROM sphinx_search_log
GROUP BY 1, 2
HAVING COUNT(*) > 1;

DELETE FROM sphinx_search_log a
WHERE a.ctid IN (
	SELECT ctid FROM (
		SELECT ctid,
			row_number() OVER (
				PARTITION BY index_id, search_phrase
				ORDER BY last_searched DESC NULLS LAST, ctid
			) AS rn
		FROM sphinx_search_log
	) x
	WHERE rn > 1
);

REINDEX TABLE sphinx_search_log;

UPDATE sphinx_search_log s
SET search_count = t.total,
	last_searched = t.last_searched,
	last_searched_ip = t.last_searched_ip
FROM sphinx_search_log_sum t
WHERE s.index_id = t.index_id
  AND s.search_phrase = t.search_phrase;

COMMIT;
