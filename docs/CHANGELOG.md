# Changelog

All notable changes to the vera[tag] Bolt extension are documented in this file. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses [Semantic Versioning](https://semver.org/).

## [1.0.0] - 2026-12-06

Initial release of the vera[tag] extension for Bolt.

### Added

- A **vera[tag]** entry in the Bolt backend menu, with General, Content, Synchronization and Settings pages.
- Domain verification through a verification file served by the extension.
- Pull synchronization when the API key is saved, on request, and every 45 minutes through the `veratag:tick` console command.
- Optional authenticated push synchronization.
- Language-aware disclosures on published pages, following either the page locale or the visitor's preferred language, with a configured fallback.
- Render scripts kept in private storage and served from your own site.
- An **Extension setup** checklist for the database schema, encryption key, public site URL, private storage and recurring synchronization, plus your confirmation of the public routes and the page caching.
- Removal of the connection, which deletes the locally stored disclosures, credentials, settings and render scripts.
- Encrypted storage of the API key and the push credential.

It requires Bolt 6.1.10 and PHP 8.4.
