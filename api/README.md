# DreamHost API for Lake Levels

## Files
- `config.sample.php` → copy to `config.php` and fill DB creds + API key.
- `schema.sql` → run once in your DreamHost MySQL to create tables/views.
- `/lakes/ingest/index.php` → POST endpoint for n8n.
- `/lakes/latest/index.php` → GET endpoint for your site.
- `.htaccess` → minimal hardening for the `/api` directory.

## Ingest example
```bash
curl -X POST "https://YOURDOMAIN/api/lakes/ingest"   -H "Content-Type: application/json"   -H "X-API-Key: YOUR_SECRET_KEY"   -d '{"source":"USACE","lake":"Table Rock","elevation_ft_ngvd29":916.12,"observed_at_hint":"19SEP2025 0600","source_url":"https://www.swl-wc.usace.army.mil/pages/data/tabular/htm/tabrock.htm"}'
```

## Read latest example
```bash
curl "https://YOURDOMAIN/api/lakes/latest?lake=Table%20Rock"
```
