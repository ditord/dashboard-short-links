# Dashboard Short Links (WordPress plugin)

A team URL shortener for any WordPress site, made by [CyberHUB-AM](https://cyberhub.am).
Team members create short links like `https://cyberhub.am/go/annual-report-2026`
that send anyone to any address: a report, a partner's page, a YouTube video.

- Only logged-in users with an allowed role (Administrator and Editor by default) can create, edit or delete links.
- Anyone who has a short link can open it; no login is needed.
- Links live in one table (`<prefix>dshl_links`) in the site's own database. Each site has its own links.
- Click counts skip link-preview bots (Telegram, Slack, Facebook...) and HEAD requests.
- Redirects are 302, so you can change a link's destination later and the same short link follows.

## Install

1. Download `dashboard-short-links.zip` from the [latest release](https://github.com/ditord/dashboard-short-links/releases/latest).
2. In WordPress admin: **Plugins → Add New → Upload Plugin**, choose the zip, **Install**, **Activate**.
3. Open **Short Links** in the admin menu. **Short Links → Settings** sets the prefix (`go` by default) and which roles may create links.

Pretty permalinks must be on (Settings → Permalinks, anything but "Plain").

If a page cache or Cloudflare rule caches 404 pages, a short code opened before it existed may keep returning 404 until that cache clears.

## Uninstall

Deleting the plugin keeps the links table unless **Settings → When uninstalling** is ticked, so a reinstall brings every link back.

## Build the zip

```sh
rm -f dist/dashboard-short-links.zip && mkdir -p dist && zip -rq dist/dashboard-short-links.zip dashboard-short-links -x "*.DS_Store"
```

Requires WordPress 6.2+ and PHP 7.4+.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
