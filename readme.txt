=== Ceacliu Notice Timer ===
Contributors: ceacliu
Tags: announcement, banner, notice, schedule, timer
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Schedule an announcement on your WordPress site and automatically restore the regular message when it expires.

== Description ==

**Try it:** [live demo](https://ceacliustudio.github.io/ceacliu-notice-timer-demo/) – start a flash sale in 10 seconds and watch the banner switch by itself.

Use Ceacliu Notice Timer for holiday hours, planned downtime, promotions, and temporary updates.

Set a start and end time and write your scheduled message. An optional regular message appears before and after the scheduled announcement. Leave it empty to hide the banner outside its schedule.

Ceacliu Notice Timer supports one scheduled announcement and one regular message. Dates use the site timezone under Settings > General. The message changes at the scheduled times, including on an open page with JavaScript enabled.

== Installation ==

1. In WordPress, open Plugins > Add New Plugin > Upload Plugin and upload ceacliu-notice-timer.zip.
2. Activate Ceacliu Notice Timer.
3. Open Settings > Notice Timer and save your messages and schedule.
4. Add [ceacliu_notice_timer] in a Shortcode block wherever you want the banner, or enable automatic display for the whole site. Use one placement per page to avoid duplicate banners.
5. Open the public page to check the result.

== Frequently Asked Questions ==

= Does automatic display work in every theme? =

Automatic display uses the WordPress wp_body_open hook. If your theme does not call that hook, use the shortcode.

= What happens if I use a page cache? =

Clear the page cache after changing settings or placement. On a cached page that contains the latest settings, JavaScript chooses which message to show. If JavaScript is disabled, the banner reflects the time at which the cached page was generated.

= Can I remove the schedule and keep my regular message? =

Clear the scheduled message and both dates, keep the regular message, and save.

== Screenshots ==

1. A scheduled flash sale showing on the site, with the settings next to it.
2. The regular message with a countdown to the scheduled announcement.
3. Holiday hours scheduled weeks in advance.
4. A clear error when the end time is before the start time.
5. The settings and banner in Romanian.

== Changelog ==

= 1.0.0 =
* First release.
