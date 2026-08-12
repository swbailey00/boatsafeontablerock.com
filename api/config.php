<?php
/**
 * Lake-data API configuration.
 *
 * Production values must be supplied through the environment. The application
 * intentionally has no credential-bearing fallbacks.
 */
return [
  'dsn'     => getenv('LAKE_DB_DSN') ?: '',
  'user'    => getenv('LAKE_DB_USER') ?: '',
  'pass'    => getenv('LAKE_DB_PASSWORD') ?: '',
  'api_key' => getenv('LAKE_INGEST_API_KEY') ?: '',
];
