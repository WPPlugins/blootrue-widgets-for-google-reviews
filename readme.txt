=== BlooTrue Widgets for Google Reviews ===
Contributors: blootrue
Tags: google reviews, google reviews widget, reviews widget, google business reviews, testimonials
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Google reviews widget for WordPress: your real Google rating and latest reviews in an animated slider, grid or badge. Free plan, unlimited views.

== Description ==

Your Google reviews are the first thing people check before they call you. This plugin puts them on your own site: your real Google rating and your latest Google reviews, in a slider, grid, list, masonry wall or rating badge, with animations that make people stop and read.

Connect your free BlooTrue account once under Settings → BlooTrue Google Reviews, add your Google reviews widget from the list and place it anywhere by name. No code to copy. No widget yet? Find your business on Google, choose a style and publish; it takes about a minute and shows up in the list.

Want to see it with your own reviews first? Build a widget in your browser on our [Google review widget for WordPress](https://www.blootrue.com/widgets/google/wordpress?utm_source=wordpress-plugin-google&utm_medium=plugin&utm_campaign=readme) page.

**Five ways to place your Google reviews**

* **Block editor**: the “Google Reviews” block, with a live preview in the editor.
* **Elementor**: the “Google Reviews” element; pick your widget from a list in the panel.
* **Beaver Builder** (free Lite and paid): the “Google Reviews” module, same list.
* **Shortcode**: `[blootrue_google_reviews id="YourWidgetId"]` in any page, post, Divi / WPBakery / Bricks text element or theme template.
* **Sidebar or footer**: Appearance → Widgets → “Google Reviews (BlooTrue)”.

**What you get**

* Your Google rating, review count and latest reviews, each one linked to the review on Google.
* 100+ styles and animations, designed to match your site.
* Unlimited widget views on every plan, including Free.
* Rich snippets on paid plans: review schema on your page, so Google and AI read your reviews as data.
* **Readable by AI search on paid plans**: the plugin also writes your review text into the page's own HTML and refreshes it every hour, so the crawlers behind ChatGPT, Claude and Perplexity can read it. A widget on its own is drawn by a script, which they do not run.
* Auto-translation into 68+ languages.
* Edit the design in BlooTrue and your site updates by itself. No re-paste.

**Free plan**: one widget, one review source, unlimited views, the latest 10 reviews from the day the widget is created. Starter ($7/month, billed yearly) syncs new reviews every day, removes the BlooTrue badge and unlocks every style and animation.

Reviews on more than Google? Yelp, Facebook, Trustpilot, TripAdvisor and 20+ other platforms, or several blended in one widget, are placed by our free [BlooTrue Reviews Widget](https://wordpress.org/plugins/blootrue-reviews-widget/) plugin. The two plugins work side by side and share one BlooTrue connection.

== Installation ==

1. Install and activate the plugin.
2. Go to **Settings → BlooTrue Google Reviews** and click **Connect BlooTrue**. Sign in, or create a free account at [app.blootrue.com](https://app.blootrue.com/signup?utm_source=wordpress-plugin-google&utm_medium=plugin&utm_campaign=readme), and approve.
3. Back in WordPress, click **Add to this site** next to your Google reviews widget. No widget yet? **Create a Google reviews widget** opens BlooTrue: find your business on Google, pick a style and publish. Reload the settings page and it is in the list.
4. Add the **Google Reviews** block to a page (or the **Google Reviews** element in Elementor or Beaver Builder), paste the shortcode, or use Appearance → Widgets.

Prefer not to connect? Open your widget in BlooTrue, click **Embed**, copy the code and paste it under **Or paste an embed code**.

== Frequently Asked Questions ==

= Where do the reviews come from? =

From your Google Business Profile, the listing your customers review on Google Maps and in Google Search. BlooTrue reads the reviews your customers left there; it never writes or edits a review, and every review links back to Google.

= Do I need a BlooTrue account? =

Yes. BlooTrue collects your Google reviews and draws the widget. Connecting creates a free account if you do not have one, or you can paste an embed code from BlooTrue instead.

= How do new Google reviews show up? =

On the Free plan a widget shows the latest 10 reviews from the day it is created. On Starter and up, new reviews sync every day, with nothing to do on your side.

= What can the connection do? =

Only list your widgets' names and types so you can pick them here. It cannot change your widgets or your BlooTrue account. Disconnect it any time from the settings page or in BlooTrue under Settings → Integrations; widgets already on your pages keep working.

= I also use the BlooTrue Reviews Widget plugin. Do they clash? =

No. Each has its own block, element and shortcode, and they share one BlooTrue connection, so connecting or disconnecting in either does it for both. The widget script loads once per page, however many widgets you place.

= Does the plugin slow my site down? =

No. It adds one small async script from api.blootrue.com to pages that contain a widget, and nothing to pages that do not. The widget is drawn in its own isolated container, so it cannot break your theme's CSS or JavaScript.

= Does it work with Elementor, Beaver Builder, Divi, WPBakery, Bricks and other builders? =

Yes. Elementor and Beaver Builder get a native “Google Reviews” element. In any other builder, use the shortcode in a text or HTML element.

= Can AI assistants read my Google reviews? =

On paid plans, yes. The widget is drawn by a script, and the crawlers behind ChatGPT, Claude and Perplexity do not run JavaScript, so a widget by itself is invisible to them. On a paid plan this plugin also writes your review text straight into the page's HTML, and refreshes it every hour, so those crawlers read the same reviews your visitors see. Your visitors never see it twice: the text is replaced by the live widget the moment it loads. Free widgets do not include it.

= Does the plugin add a link to BlooTrue on my site? =

Not unless you turn it on. The settings page has a “Show a Powered by BlooTrue link” checkbox, and it is off by default. When it is on, the plugin adds one nofollow link inside a noscript tag, which visitors only see with JavaScript turned off.

Separately, a widget on the BlooTrue free plan shows a small BlooTrue badge inside the widget itself. That badge is drawn by the BlooTrue service, not by this plugin, and a paid BlooTrue plan removes it.

= Is this plugin made by Google? =

No. BlooTrue is an independent service and is not affiliated with, endorsed or sponsored by Google. Google is a trademark of Google LLC.

== External services ==

This plugin displays widgets hosted by BlooTrue (BlooLab Technologies Inc.). It connects to `https://api.blootrue.com` and `https://app.blootrue.com` in the ways listed below, and to no other service.

**1. From your visitor's browser.** On any page where you have placed a widget, your visitor's browser loads a script from `https://api.blootrue.com` and the widget is rendered from there. That request sends what any web request sends (the visitor's IP address, browser user agent, the page URL as the referrer) and, for widget analytics, the host name of the page the widget is on.

**2. From your WordPress server.** For every widget you place, your server asks `https://api.blootrue.com/api/widgets/embed/{widget id}/content.html` for that widget's review text, so it can be written into the page's own HTML (see “Can AI assistants read my Google reviews?”). This happens when a page containing the widget is built and the saved copy is more than one hour old, or 15 minutes old if the last attempt returned nothing. The request sends the widget id, your server's IP address and a user agent that names this plugin and its version. It sends nothing about your visitors, your users or your content. BlooTrue returns the review text for widgets on a paid plan and an empty answer for free ones; the request is made either way, because the plugin does not know your plan.

**3. Only if you click Connect BlooTrue.** Your browser opens `https://app.blootrue.com/connect/wordpress` with your site's address, the address of the settings page and a one-time check value, so BlooTrue can show which site is asking and send you back. After you approve, your server sends the one-time code BlooTrue returned and your site's address to `https://api.blootrue.com/api/site-connections/token` and stores the read-only token it gets back in your database. While connected, your server sends that token to `https://api.blootrue.com/api/site-connections/widgets` when you open the plugin's settings page (at most once a minute) to list your widgets, and to `https://api.blootrue.com/api/site-connections/me` when you click Disconnect. While connected, it also tells `https://api.blootrue.com/api/site-connections/me/events` when the plugin is activated, deactivated or deleted (the event, the plugin version and the token), so your BlooTrue account shows whether the plugin is still on your site; while the BlooTrue Reviews Widget plugin is active, that plugin reports for the site instead. Nothing about your visitors, your users or your content is sent.

The widget list and any embed code you paste are stored in your own database. If you never click Connect, nothing from your WordPress admin is sent to BlooTrue.

* Terms of service: https://www.blootrue.com/legal/terms?utm_source=wordpress-plugin-google&utm_medium=plugin&utm_campaign=readme
* Privacy policy: https://www.blootrue.com/legal/privacy?utm_source=wordpress-plugin-google&utm_medium=plugin&utm_campaign=readme

The optional editor preview loads the same widget from `https://api.blootrue.com` inside the block editor only when you turn it on.

== Screenshots ==

1. Settings → BlooTrue Google Reviews: connect BlooTrue and add your Google reviews widget from the list.
2. The Google Reviews block: pick your widget, or preview the live one in the editor.
3. Google reviews running on a page.
4. The Google Reviews element in Elementor.

== Changelog ==

= 1.1.0 =
* “Create a free Google reviews widget” now connects this site to BlooTrue first (creating your free account if you need one) and brings you back here to add the widget.
* While connected, the plugin tells your BlooTrue account when it is activated, deactivated or deleted, so the account shows whether it is still on your site (see External services).
* One dismissible note on the Dashboard, Plugins or settings screen asking for a WordPress.org review, 2 days after your first widget went live. Not shown while the BlooTrue Reviews Widget plugin is active.

= 1.0.0 =
* First release: your Google reviews widget from BlooTrue, placed with the Google Reviews block, an Elementor element, a Beaver Builder module, a shortcode or a sidebar widget.
* Connect BlooTrue once and add your Google reviews widget from a list, or paste its embed code.
* On paid plans, the review text is written into the page's HTML for AI search, refreshed every hour.

== Upgrade Notice ==

= 1.1.0 =
Create links connect your site first and bring you back. The plugin reports activate, deactivate and delete to your BlooTrue account while connected.

= 1.0.0 =
First release.
