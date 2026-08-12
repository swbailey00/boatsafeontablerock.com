CREATE TABLE IF NOT EXISTS lake_levels (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lake_name VARCHAR(64) NOT NULL,
  elevation_ft_ngvd29 DECIMAL(8,3) NOT NULL,
  observed_at_hint VARCHAR(64) NULL,
  source_url VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_latest (lake_name, created_at)
);

CREATE OR REPLACE VIEW lake_levels_latest AS
SELECT ll.*
FROM lake_levels ll
JOIN (
  SELECT lake_name, MAX(created_at) AS max_created
  FROM lake_levels
  GROUP BY lake_name
) x ON x.lake_name = ll.lake_name AND x.max_created = ll.created_at;
