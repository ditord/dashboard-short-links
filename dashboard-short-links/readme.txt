=== Dashboard Short Links ===
Contributors: ditord
Tags: short links, url shortener, redirect, links, marketing
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A simple team URL shortener on your own domain. Your editors create links like example.com/go/report-2026 that send anyone to any address.

== Description ==

Dashboard Short Links turns your WordPress site into a small URL shortener for your team. Use it to share long report links, PDFs from your Media Library, partner pages or YouTube videos under a short address on your own domain.

* Only logged-in users with an allowed role (Administrator and Editor by default) can create, edit or delete links.
* Anyone who has a short link can open it. No login is needed.
* Pick your own code (example.com/go/annual-report) or let the plugin make a random one.
* Choose a PDF or any file straight from the Media Library.
* Click counts, with link-preview bots (Telegram, Slack, Facebook and others) and HEAD requests left out.
* Redirects are 302, so you can change where a link points later and the short link keeps working.
* Links live in one table in your site's own database. No external service, no tracking, no accounts.
* The prefix (`go` by default) is configurable, and the plugin refuses prefixes that would clash with your pages or WordPress itself.

Made by [CyberHUB-AM](https://cyberhub.am) for sharing reports with partners. Source and issues: [GitHub](https://github.com/ditord/dashboard-short-links).

== Installation ==

1. Install the plugin from Plugins → Add New, or upload the zip from Plugins → Add New → Upload Plugin.
2. Activate it.
3. Open Short Links in the admin menu to create your first link.
4. Short Links → Settings sets the prefix and which roles may create links.

Pretty permalinks must be on (Settings → Permalinks, anything but "Plain").

== Frequently Asked Questions ==

= Can visitors who are not logged in open the links? =

Yes. Anyone with a short link is redirected. Only creating and managing links needs a login.

= A new short link shows "page not found" =

If a page cache or a CDN such as Cloudflare caches 404 pages, a code that was opened before it existed can keep returning 404 until that cache clears. Purge the cache for that address.

= What happens if I change the prefix? =

Links you already shared under the old prefix stop working. Choose the prefix before you share links.

= Does uninstalling delete my links? =

Not by default. Deleting the plugin keeps the links table so a reinstall brings every link back. Tick "When uninstalling" in Settings to remove everything.

== Changelog ==

= 1.0.0 =
* First release.
