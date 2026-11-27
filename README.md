# DevMail Archive & Intelligence Engine

A lightweight full-stack mailing list archive indexer and analytics dashboard built with **Nginx**, **PHP 8.5 (PHP-FPM)**, **Python 3**, and **SQLite**.

## Features
- Parses and indexes large `.mbox` mailing list archives into SQLite.
- Automatic topic categorization (`RISC-V`, `x86_64`, `ARM64`, `PULL Request`, `Code Patch`).
- Instant full-text search with pagination and one-click `.patch` export.
- Python JSON REST API (`/py-api/stats`) for archive metrics and top contributors.
