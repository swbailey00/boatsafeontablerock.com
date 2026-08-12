# Boat Safe on Table Rock Lake

A self-hosted boating-safety education and lake-information platform created for
the U.S. Coast Guard Auxiliary's Kimberling City Flotilla.

Live site: https://boatsafeontablerock.com

## Features

- Boating-safety class schedules, registration, waitlist, and calendar files
- Administrative class and registration workflows
- Email notifications through PHPMailer
- Live lake level, weather, wind, alerts, tailwater temperature, fuel-price,
  boating-statistics, and ramp information
- Leaflet/OpenStreetMap marina and ramp map
- Safety resources, emergency information, and downloadable checklist
- ElevenLabs voice-agent integration for class lookup, enrollment, and messaging
- Privacy-focused retention that removes participant records after class completion
  while retaining aggregate counts

## Architecture

- PHP application behind Nginx and Cloudflare
- SQLite for class and registration data
- MySQL-backed lake-data ingestion API
- Scheduled ingestion and caching of NWS, USGS, USACE, and related public data
- Docker deployment configuration
- UptimeRobot monitoring and self-managed backups

## Security design

- Secrets supplied through environment variables
- Prepared database statements
- CSRF protection and strict session controls
- Password hashing with PHP's standard password APIs
- Login rate limiting and security headers
- Sensitive databases, environment files, archives, and backups excluded from Git

This public repository contains no production credentials or participant database.
See [.env.example](.env.example) for configuration names.

## Local setup

1. Copy `.env.example` to `.env` and provide development-only values.
2. Build and start the containers using the included Docker configuration.
3. Keep databases and generated runtime data outside version control.

The production deployment is maintained separately from this public portfolio copy.

## Author

Designed, developed, hosted, and maintained by Scott Bailey / OzarkGigWorks LLC.

