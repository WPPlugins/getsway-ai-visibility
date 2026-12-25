=== GetSway AI Visibility ===
Contributors: getsway
Tags: seo, ai search, chatgpt, yoast, rank math
Requires at least: 5.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lets Sway update the SEO title and meta description in Yoast SEO, Rank Math or SEOPress, and counts AI crawler visits.

== Description ==

Sway finds why ChatGPT, Google's AI answers and Google search leave your site out, writes the fix, and puts it in your site for you to approve. This plugin is the WordPress side of that.

* **SEO title and description.** Yoast SEO, Rank Math and SEOPress keep each post's SEO title and meta description in fields WordPress hides from its REST API. This plugin opens those two fields, and only those, to accounts that may edit the post. Sway can then change them when you approve a fix. Search engines usually use these fields, but Google and others may still choose their own title or snippet for a result.
* **Ready to connect.** Settings, Sway shows whether your site has https, application passwords and an SEO plugin Sway can write to, and which page builders Sway cannot edit yet (Bricks, Divi, Beaver Builder, Oxygen, WPBakery).
* **AI crawler reads.** ChatGPT, Claude and Perplexity read your pages with crawlers that never show up in Google Analytics, because they do not run JavaScript. The plugin counts their visits per page and day (GPTBot, OAI-SearchBot, ChatGPT-User, ClaudeBot, Claude-SearchBot, Claude-User, PerplexityBot, Perplexity-User), so Sway can show when a page it fixed was read again. A page cache that answers before WordPress runs is not counted, so the numbers are a minimum.
* **Nothing changes without you.** The plugin never edits anything by itself. Sway writes only after you approve a fix, and every change can be undone in Sway.

A Sway account is needed: https://getsway.ai

== Installation ==

1. In WordPress, open Plugins, Add New, search for "GetSway AI Visibility", then Install and Activate.
2. Open Settings, Sway. It shows whether your site is ready and what to fix if it is not.
3. Press Connect in Sway and follow the steps there. Sway connects with an application password you make for it. Use an administrator account: the setup report and the crawler counts are readable by administrators only.

== Frequently Asked Questions ==

= Does the plugin change my site by itself? =

No. It only opens your SEO plugin's title and description to the WordPress REST API for accounts that may edit the post, and counts AI crawler visits. Sway writes only after you approve a fix in Sway.

= Which SEO plugins work? =

Yoast SEO, Rank Math and SEOPress. With no SEO plugin, this plugin keeps the two fields itself. All in One SEO is detected, but its fields cannot be written; Sway gives you the text to paste instead.

= How do I disconnect? =

Disconnect in Sway, or remove the application password under Users, Profile. Deleting the plugin removes the crawler counts it kept.

== External services ==

This plugin is the WordPress side of Sway (https://getsway.ai), a service that checks how your site shows up in AI answers and Google and writes fixes for it.

* The plugin itself sends no data anywhere.
* The Connect in Sway button opens https://app.getsway.ai with your site's address filled in.
* Once you connect, Sway reads /wp-json/sway/v1/status and /wp-json/sway/v1/crawlers and writes the posts you approve, using the application password you gave it.

Sway terms of service: https://getsway.ai/terms
Sway privacy policy: https://getsway.ai/privacy

== Privacy ==

The plugin sends nothing anywhere. Crawler counts hold only the day, the page path, the crawler's name and a number: no IP addresses, nothing about people. Sway reads /wp-json/sway/v1/status and /wp-json/sway/v1/crawlers with the application password you give it, and WordPress answers only when that account is an administrator; a public /wp-json/sway/v1/ping says only that the plugin is installed and its version.

== Changelog ==

= 0.3.0 =
* No SEO plugin needed: on a site without one, this plugin keeps the SEO title and meta description itself and prints them only on pages where they were filled in.

= 0.2.3 =
* Only administrators can read the crawler counts and the setup report over the REST API.
* The SEO title and description fields are returned over the REST API only to accounts that may edit the post.

= 0.2.2 =
* New name, GetSway AI Visibility, a clearer description of what the SEO title and description fields do, and tested up to WordPress 7.2.

= 0.2.1 =
* Ready for the WordPress.org directory: deleting the plugin removes its crawler counts, stricter input and output escaping, tested up to WordPress 7.1.

= 0.2.0 =
* Counts AI crawler reads per page and day, kept 90 days, for Sway to read.

= 0.1.0 =
* First version: SEO title and description over REST for Yoast SEO, Rank Math and SEOPress; readiness status; Settings, Sway screen.
