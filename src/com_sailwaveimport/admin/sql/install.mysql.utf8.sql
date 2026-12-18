-- A season's regattas. The address (season + alias) is what the public links point to.
CREATE TABLE IF NOT EXISTS `#__sailwaveimport_regattas` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `season` smallint unsigned NOT NULL,
  `kind` varchar(12) NOT NULL DEFAULT 'regatta',
  `name` varchar(255) NOT NULL,
  `alias` varchar(100) NOT NULL,
  `regatta_date` date DEFAULT NULL,
  `match_text` varchar(255) NOT NULL DEFAULT '',
  `published` tinyint NOT NULL DEFAULT 1,
  `created` datetime DEFAULT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_season_alias` (`season`, `alias`),
  KEY `idx_published` (`published`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Every file that reaches the inbox or the upload form, kept as received.
-- `content` holds the raw bytes; the stored file is never altered.
CREATE TABLE IF NOT EXISTS `#__sailwaveimport_uploads` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `regatta_id` int unsigned DEFAULT NULL,
  `slot` tinyint unsigned NOT NULL DEFAULT 1,
  `state` varchar(16) NOT NULL DEFAULT 'waiting',
  `source_type` varchar(8) NOT NULL DEFAULT 'ftp',
  `source` varchar(255) NOT NULL DEFAULT '',
  `original_name` varchar(255) NOT NULL DEFAULT '',
  `received` datetime NOT NULL,
  `sha256` char(64) NOT NULL,
  `size` int unsigned NOT NULL DEFAULT 0,
  `charset` varchar(32) NOT NULL DEFAULT '',
  `template_kind` varchar(16) NOT NULL DEFAULT '',
  `summary` mediumtext DEFAULT NULL,
  `warnings` mediumtext DEFAULT NULL,
  `decided_by` int unsigned NOT NULL DEFAULT 0,
  `decided` datetime DEFAULT NULL,
  `search_text` mediumtext DEFAULT NULL,
  `content` mediumblob NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_regatta_slot_state` (`regatta_id`, `slot`, `state`),
  KEY `idx_sha256` (`sha256`),
  KEY `idx_state` (`state`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
