<div align="center">
  <a href="https://vera-tag.com">
    <img src="docs/images/vera-tag-wordmark.svg" alt="vera[tag]" width="250">
  </a>

  <h1>AI content disclosures, seamlessly connected to Bolt.</h1>

  <p>
    The official <strong>vera[tag] Bolt integration</strong> by <strong>Kladero GmbH</strong>.<br>
    Synchronize disclosure data from vera[tag], manage your integration in the Bolt backend,
    and deliver language-aware AI content disclosures to website visitors.
  </p>

  <p>
    <a href="https://vera-tag.com"><strong>Explore vera[tag]</strong></a>
    &nbsp;·&nbsp;
    <a href="#getting-started"><strong>Get started</strong></a>
    &nbsp;·&nbsp;
    <a href="#build-from-source"><strong>Build from source</strong></a>
    &nbsp;·&nbsp;
    <a href="#how-it-works"><strong>How it works</strong></a>
  </p>

  <p>
    <img alt="Release 1.0.0" src="https://img.shields.io/badge/release-1.0.0-0066FF?style=flat-square">
    <img alt="Bolt 6.1.10" src="https://img.shields.io/badge/Bolt-6.1.10-2C9AB7?style=flat-square">
    <img alt="PHP 8.4" src="https://img.shields.io/badge/PHP-8.4-777BB4?style=flat-square&logo=php&logoColor=white">
    <img alt="License GPL version 2 or later" src="https://img.shields.io/badge/license-GPLv2%2B-002255?style=flat-square">
    <img alt="Source available" src="https://img.shields.io/badge/source-available-10B981?style=flat-square">
  </p>
</div>

![vera[tag] Bolt integration — product overview](docs/images/veratag-bolt-banner.png)

> **Disclosure data belongs in one place.** Manage your AI content disclosures in the vera[tag] platform; let the Bolt integration take care of synchronization and delivery on your website.

---

## At a glance

| Capability | Description |
| :-- | :-- |
| **Centralized disclosure management** | Connect a Bolt site to its corresponding vera[tag] channel. |
| **Automatic synchronization** | Periodically fetch current disclosure data from the platform with a system cron job. |
| **Optional push updates** | Receive authenticated changes from vera[tag] without waiting for the next scheduled pull. |
| **Language-aware delivery** | Use the page's locale or visitors' preferred languages, according to the configured mode and available disclosure translations. |
| **Content visibility** | Review synchronized content and disclosure-related issues in the Bolt backend. |
| **Integrated administration** | Manage connection settings, verification, synchronization, and disclosure status from a **vera[tag]** entry in the Bolt backend menu. |

### Explore the admin experience

<table>
  <tr>
    <td width="50%" valign="top">
      <img src="docs/images/bolt-general.png" alt="vera[tag] General page showing the channel and connection overview" width="100%"><br>
      <strong>01 — General</strong><br>
      <sub>Connection overview, channel information, and synchronization status.</sub>
    </td>
    <td width="50%" valign="top">
      <img src="docs/images/bolt-content.png" alt="vera[tag] Content page with synchronized content and disclosure information" width="100%"><br>
      <strong>02 — Content</strong><br>
      <sub>Content overview, disclosure status, and render-script information.</sub>
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <img src="docs/images/bolt-synchronization.png" alt="vera[tag] Synchronization page showing pull and push activity" width="100%"><br>
      <strong>03 — Synchronization</strong><br>
      <sub>Latest pull and push activity, with status and diagnostics.</sub>
    </td>
    <td width="50%" valign="top">
      <img src="docs/images/bolt-settings.png" alt="vera[tag] Settings page with integration configuration" width="100%"><br>
      <strong>04 — Settings</strong><br>
      <sub>API connection, domain verification, optional push, language preferences, and extension setup status.</sub>
    </td>
  </tr>
</table>

---

## Getting started

### Requirements

| For a Bolt installation | Requirement |
| :-- | :-- |
| **Bolt** | **6.1.10** in **Composer mode** |
| **PHP** | **8.4** (the extension declares `>=8.4.0 <8.5.0`) with the `json`, `mbstring`, `pdo` and `sodium` extensions |
| **Server** | A working HTTPS site, a database, a backend user with the **admin** role, and shell access for one-time setup |
| **vera[tag]** | A vera[tag] account, a Bolt-enabled channel, and an API key |
| **Channel verification** | Follow the domain-verification instructions in the vera[tag] platform |

> **Note:** Node.js is **not** required on a Bolt server. It is needed only if you want to build the extension ZIP from this source repository.

### 1. Install the extension

In your Bolt Composer project:

```sh
composer require kladero/veratag-boltcms-extension
php bin/console extensions:configure
php bin/console veratag:migrate
php bin/console cache:clear
```

`extensions:configure` copies the extension's routes and services into your project, and `veratag:migrate` creates its database tables.

**Prefer a ZIP?** Download the release ZIP from the [GitHub releases page](https://github.com/kladero-official/veratag-boltcms-extension/releases), unpack it as `packages/veratag` in your project, register it as a Composer path repository, and require `kladero/veratag-boltcms-extension:*@dev`. Then run the same commands as above.

**Cloned or downloaded this GitHub source instead?** Composer can install the repository directly, because `composer.json` and the compiled admin UI are part of it. To create your own release ZIP, see [build from source](#build-from-source).

### 2. Prepare the server (one-time)

The extension cannot change web-server, environment or cron configuration itself. Some steps are automatic and some need an administrator with server access:

| Step | Automatic? | What to do |
| :-- | :-- | :-- |
| Database tables | After setup | Run `php bin/console veratag:migrate`. |
| Encryption key | **Manual** | Provide `VERATAG_SECRET_KEY` (base64 of 32 random bytes) in the web and command-line environments. Credentials are encrypted with it, and it must never be committed. |
| Public site URL | **Manual** | Set `VERATAG_SITE_URL` to the canonical HTTPS origin, without a trailing slash. |
| Private storage | Created on demand | `var/veratag/` must be writable by the web and cron users, and must not be inside the public directory. **Check extension setup** creates it. |
| System cron | **Manual, once** | Run `php bin/console veratag:tick` every minute under the site's service account. Without it, the scheduled pull never runs. |
| `Authorization` header for push | **Manual** | Only needed for push. See [step 4](#4-choose-your-synchronization-setup). |
| Public routes | **Manual** | Forward `/.well-known/veratag-verify-*.txt` and `/veratag/v1/push-api/receive` to Bolt. After you have checked them from outside, set `VERATAG_PUBLIC_ROUTES_CONFIRMED=1`. |
| Page caching | **Manual** | Exclude published HTML from full-page caches, so that every request reaches the extension and one visitor's language is not served to another. After you have checked this, set `VERATAG_CACHE_CONFIRMED=1`. |

Generate the encryption key once:

```sh
php -r 'echo base64_encode(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES)), PHP_EOL;'
```

Store it in your secret manager or a restricted service environment, outside the public directory, and back it up. Don't change it while encrypted credentials exist.

Add the cron job for the site's service account. Use your actual paths, and make sure the cron environment provides the same encryption key:

```cron
* * * * * cd /srv/bolt-site && /usr/bin/php8.4 bin/console veratag:tick --no-interaction
```

The **Extension setup** section in **Settings** lists what is still open and updates when you select **Check extension setup**. The database schema, encryption key, public site URL, private storage and recurring synchronization are checked from inside the application. The last two steps in the table are your confirmation that you have checked the public routes and the page caching from outside.

### 3. Connect your vera[tag] channel

1. Open **vera[tag]** in the Bolt backend menu.
2. Follow the connection instructions in the [vera[tag] platform](https://vera-tag.com) to obtain the API key for your channel.
3. Complete domain verification: under **Settings**, configure the verification token as instructed by the platform. The extension serves it at `/.well-known/veratag-verify-{token}.txt`.
4. Save the API key under **Settings**. Saving a changed key starts the first pull synchronization.
5. Check **General** or **Synchronization** to confirm that the first pull succeeded.

### 4. Choose your synchronization setup

**Pull synchronization is the standard connection mechanism.** It runs when you save the API key, when you start it manually in the backend, and every 45 minutes through the cron job from step 2.

For more immediate updates, you can **optionally configure push synchronization** under **Settings**. The extension generates the push credential and registers your receiving address with the platform. The address, `/veratag/v1/push-api/receive`, must use HTTPS and be reachable from the platform. Push does not need the cron job, and the scheduled pull then acts as a regular catch-up.

<details>
<summary><strong>Push returns 401 Unauthorized? The <code>Authorization</code> header must reach PHP</strong></summary>

The platform authenticates each push with `Authorization: Bearer <secret>`. Some CGI/FastCGI setups do not pass that header on to PHP, so the receiver sees no credential and rejects the request.

For nginx with PHP-FPM, in the PHP location:

```nginx
fastcgi_param HTTP_AUTHORIZATION $http_authorization;
```

For Apache with CGI/FastCGI:

```apache
CGIPassAuth On
```

Make sure that reverse proxies, firewalls and CDNs in front of your site pass the header on unchanged, then check that a push succeeds.

</details>

### 5. Configure disclosure language

After the first successful synchronization, **Settings** offers the visitor disclosure language:

- **Site-preferred:** Use the locale of the current page.
- **Visitor-preferred:** Follow the languages of the visitor's browser.

In both cases the configured fallback language is used when no suitable translation is available. A disclosure is shown only when its texts are complete in the fallback language.

### 6. Review the result

Use the **Content** page to review synchronized content and disclosure state, then open a matching published page. The extension adds the disclosure data registered for the page's address, and the vera[tag] render script draws the disclosures for visitors.

![Example of a vera[tag] disclosure displayed on a Bolt site](docs/images/bolt-frontend.png)

If nothing appears, check on the **Content** page that the page URL matches, including `https` and the host name, and that the render script was fetched successfully.

---

## How it works

The Bolt extension connects your website to the matching vera[tag] channel. Disclosure information is managed in the vera[tag] platform, synchronized into your database, and used to render the relevant disclosures for website visitors.

```mermaid
flowchart TD
    A["vera[tag] platform<br/>Channel & disclosure configuration"]
    B["Scheduled pull<br/>Bolt → vera[tag]"]
    C["Optional authenticated push<br/>vera[tag] → Bolt"]
    D["Bolt extension<br/>Local disclosure storage"]
    E["Page request<br/>Match content & language"]
    F["Frontend renderer<br/>Visitor-facing disclosures"]

    A --> B
    A --> C
    B --> D
    C --> D
    D --> E
    E --> F

    classDef platform fill:#002255,color:#fff,stroke:#002255;
    classDef process fill:#F0F6FF,color:#002255,stroke:#99C2FF;
    classDef output fill:#0066FF,color:#fff,stroke:#0066FF;
    class A platform;
    class B,C,D,E process;
    class F output;
```

**Behind the scenes:**

1. **Connect** — An administrator configures domain verification and saves the channel API key.
2. **Synchronize** — A cron-driven console command fetches disclosure data when it is due; an optional authenticated push endpoint accepts platform-originated changes.
3. **Store** — The PHP persistence layer keeps disclosure and synchronization records in the site's database, and the render scripts in private storage.
4. **Resolve** — On a published page response, the extension selects the disclosure data for the page address and determines the language according to the configured mode.
5. **Render** — It adds the disclosure data and the render script to the page; the script is served from your own site.

The extension does not change your content types or themes. **Removing the connection** under **Settings** asks the platform to remove the push configuration, then deletes the locally stored disclosures, credentials, settings and render scripts. Remote disclosure content is not deleted.

For further implementation detail, inspect [`src/Sync/`](src/Sync/), [`src/Frontend/`](src/Frontend/) and [`src/Persistence/`](src/Persistence/).

---

## Built for transparency

This repository contains the **readable PHP implementation**, the **React/TypeScript admin UI source**, the **public release builder**, and a **version-locked npm dependency graph**.

| What you can inspect | Where |
| :-- | :-- |
| Extension entry point and configuration | [`src/Extension.php`](src/Extension.php) · [`config/`](config/) |
| Backend pages, admin API and public controllers | [`src/Http/`](src/Http/) · [`src/Menu/`](src/Menu/) |
| Synchronization, renderer and push services | [`src/Sync/`](src/Sync/) · [`src/Console/`](src/Console/) |
| Page output and language selection | [`src/Frontend/`](src/Frontend/) |
| Persistence and database schema | [`src/Persistence/`](src/Persistence/) |
| Secret handling and settings | [`src/Settings/`](src/Settings/) |
| Communication with vera[tag] and payload decoding | [`src/Backend/`](src/Backend/) · [`src/Domain/`](src/Domain/) |
| React admin UI and styles | [`src/ui/admin/`](src/ui/admin/) |
| Public, standalone ZIP builder | [`scripts/build-zip-release.mjs`](scripts/build-zip-release.mjs) |
| Third-party dependencies and licenses | [`package-lock.json`](package-lock.json) · [`THIRD_PARTY_NOTICES.txt`](THIRD_PARTY_NOTICES.txt) |

### Security and service boundaries

- The extension communicates with the vera[tag] backend over **HTTPS**, only with the fixed service addresses built into the release.
- The API key and the push credential are **encrypted at rest** (libsodium) with a deployment key, `VERATAG_SECRET_KEY`, that is not stored in the repository or the database.
- Backend requests require a signed-in user with the **admin** role and a CSRF token. The push receiver uses a separate credential check and an explicit enable switch.
- The extension can serve a **publicly reachable verification file** so the platform can verify continued site control.
- Render scripts are downloaded by the extension, kept in private storage under `var/veratag/`, and served from your own site.
- An active connection requires the external vera[tag] service. It is **not** a standalone disclosure-management platform.

> **Handling credentials:** Never put real API keys, push secrets, verification tokens, or personal information in screenshots, GitHub issues, pull requests, or example configuration files.

Before deploying, also review the applicable vera[tag] service terms and privacy documentation provided by Kladero GmbH.

---

## Build from source

Want to verify the public source or create your own installable ZIP? The repository includes everything needed for the **public release build**.

### Prerequisites

- **Node.js 22.13 or newer within version 22, or Node.js 24 or newer**, with npm
- An internet connection for the initial npm dependency installation

The ZIP build needs no Composer and no PHP, and the installed extension does not need Node.js.

### Build commands

```bash
# Install the exact dependencies from package-lock.json
npm ci

# Optional: lint the React/TypeScript admin UI
npm run lint:ui

# Compile the admin UI and create the installable ZIP
npm run zip:release
```

**Output**

```text
dist/
└── veratag-boltcms-extension-<version>.zip
```

<details>
<summary><strong>What's inside the generated ZIP?</strong></summary>

```text
composer.json                      # Composer package kladero/veratag-boltcms-extension
config/                            # Routes and services
src/                               # PHP implementation
templates/                         # Page integration
assets/                            # Compiled admin UI and brand assets
LICENSE
TRADEMARKS.md
THIRD_PARTY_NOTICES.txt
```

</details>

<details>
<summary><strong>How reproducible is the release build?</strong></summary>

- `npm ci` installs dependency versions locked in `package-lock.json`.
- The Node.js ZIP writer sorts entries, normalizes text line endings, and uses fixed ZIP timestamps, so identical packaged inputs yield identical ZIP bytes.
- Vite output can still vary with the Node/npm version, operating system, or toolchain environment. Match the original build environment when comparing release hashes.
- The checked-in compiled admin assets are reference outputs; `npm run zip:release` rebuilds them from the included source.

</details>

### Repository map

```text
.
├── config/                      # Routes and services
├── templates/                   # Page integration
├── assets/                      # Static assets + compiled admin UI
├── src/
│   ├── Extension.php            # Extension entry point
│   ├── Backend/                 # Communication with vera[tag]
│   ├── Bootstrap/
│   ├── Console/                 # Migrate and tick commands
│   ├── Domain/
│   ├── Frontend/
│   ├── Http/
│   ├── Menu/
│   ├── Persistence/
│   ├── Settings/
│   ├── Sync/
│   └── ui/admin/                # React + TypeScript + Vite
├── scripts/
│   ├── build-zip-release.mjs    # Standalone public release builder
│   └── package-extension.mjs    # Deterministic ZIP writer
├── docs/                        # Changelog and images
├── composer.json                # Composer package definition
├── package.json                 # Build scripts and extension version
├── package-lock.json            # Locked npm dependency graph
├── LICENSE
├── TRADEMARKS.md
└── THIRD_PARTY_NOTICES.txt
```

---

## FAQ

<details>
<summary><strong>Is a vera[tag] account required?</strong></summary>

Yes. The extension connects a Bolt site to a channel on the external vera[tag] platform. You need the relevant channel and API key to synchronize disclosures.

</details>

<details>
<summary><strong>Do I need to enable push synchronization?</strong></summary>

No. Pull synchronization runs independently. Push synchronization is an optional mechanism for receiving platform changes more directly.

</details>

<details>
<summary><strong>Do disclosures update automatically?</strong></summary>

Yes, once the one-time setup is done. The cron job runs `veratag:tick` every minute and pulls the disclosures every 45 minutes. Without that cron job, no scheduled pull happens. Push updates arrive without the cron job, once push is enabled and configured.

</details>

<details>
<summary><strong>Why is the language setting unavailable?</strong></summary>

It becomes available after the first successful channel synchronization.

</details>

<details>
<summary><strong>Why are some disclosures not shown?</strong></summary>

A disclosure appears only when it is mapped to the current page address, has a usable configuration and render script, and its texts are complete in the fallback language. Published pages served from a full-page cache never reach the extension. The **Content** page shows the state of each item.

</details>

<details>
<summary><strong>Does my Bolt server need npm or Node.js?</strong></summary>

No. Node.js and npm are used only to build the release ZIP from source. A site installing the extension with Composer needs neither.

</details>

<details>
<summary><strong>What happens if my extension version is no longer supported?</strong></summary>

The admin UI includes a compatibility check against the vera[tag] backend. When the backend reports an unsupported version, the extension shows an update-required screen instead of the normal pages.

</details>

---

## Contributing and reporting issues

Source transparency is an important part of vera[tag]. You can inspect the implementation, reproduce the release build, and use this repository to discuss code-level issues or potential improvements. Please [open an issue](https://github.com/kladero-official/veratag-boltcms-extension/issues) for bug reports. See [`docs/CHANGELOG.md`](docs/CHANGELOG.md) for release notes.

For a useful report, include your Bolt and PHP versions, the vera[tag] extension version, the affected backend page or feature, and steps to reproduce the problem. **Redact all credentials and personal data.**

**Security issues:** Please report suspected vulnerabilities privately to Kladero GmbH through the [official company website](https://kladero.com), rather than publicly disclosing exploit details in an issue.

## Licensing and trademarks

The Bolt extension is published under the **GNU General Public License, version 2 or later**. See [`LICENSE`](LICENSE) for the complete license text. Bolt itself is a separate product with its own license.

Additional details:

- [`THIRD_PARTY_NOTICES.txt`](THIRD_PARTY_NOTICES.txt) lists relevant third-party components and their licenses.
- [`TRADEMARKS.md`](TRADEMARKS.md) explains the trademark and branding status of **vera[tag]** and **Kladero**.
- The extension is an integration with the separately operated vera[tag] service. Publishing the extension source does not mean that the service itself is part of this repository.

---

<div align="center">
  <img src="docs/images/vera-tag-wordmark.svg" alt="vera[tag]" width="155">
  <p><strong>Content transparency, connected.</strong></p>
  <p>
    Developed and maintained by <a href="https://kladero.com"><strong>Kladero GmbH</strong></a>.<br>
    <a href="https://vera-tag.com">vera-tag.com</a>
  </p>
</div>
