=== SpotSend ===
Contributors: siaccslv
Tags: report, form, map, user submissions, photo upload
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A public form for visitors to send you a place, a problem to fix or a spot worth seeing, with categories, photos and their location.

== Description ==

SpotSend adds two blocks: a form your visitors use to tell you about a place, and a map of the reports you have resolved. Each report is saved in the admin with its photos and coordinates, and emailed to you.

It suits any site that collects places from its visitors:

* problems to deal with, such as litter, potholes, broken lights or a fallen tree on a trail;
* places worth a visit, such as a waterfall, an unusual rock, an old building or a viewpoint;
* sightings and finds, such as wildlife, rare plants or lost property.

You name the categories, the button that closes a report ("Mark as resolved", "Mark as visited") and what a closed report is called.

What the plugin does:

* **A form that works everywhere.** It submits without JavaScript, and with JavaScript it sends in the background, checks the place before sending and keeps the visitor on the page.
* **"Use my location".** On phones, one tap fills in the visitor's coordinates, and the report links straight to the spot on a map.
* **Choose on the map.** A "Choose on map" button opens a map where visitors tap the spot and drag the pin to adjust it. The map starts where you set it, and its images load only when someone opens it.
* **Place names, if you want them.** Turn it on and a picked point is filled in as a street or village name. Your site looks the name up and caches it, so visitors' IP addresses are not sent to the lookup service.
* **Categories you choose.** Set the list under Reports → Settings (litter, waterfalls, old buildings, anything), and visitors tick what applies.
* **Ready-made category sets.** Start from problems to deal with, places worth a visit, or sightings and finds: pick one under Reports → Settings and it fills in the categories and the wording for closing a report, which you can then edit.
* **Photos with the report.** Up to three by default, or as many as you allow, each a JPG, PNG or WEBP up to the size you set. On a phone, each photo taken is added to the ones already picked, with a preview to remove it again. GPS position, camera and time details are removed before a photo is saved, without re-compressing the picture. The photos go into the media library, attached to the report.
* **Reports in the admin.** A Reports menu with a waiting count, a column for each answer, the photos, and a link to the map. Mark a report resolved when it is dealt with, in your own words.
* **A map of what is done.** The Resolved Reports Map block shows every resolved report that has coordinates, with the place, its categories, the day it was resolved and, if you choose, the first photo. The description and who sent it stay private.
* **Onto your own map.** With KML Places Map active, choose a map layer per category, and a resolved report becomes a place on the map with its title, coordinates, first photo and the day it was resolved. The description and who sent it stay private.
* **Emailed to you.** Every report is sent to the address you choose, with a link to open it. When the visitor gave an email address, replying to the notification reaches them.
* **A confirmation for the visitor.** A visitor who gives their email gets a short message, in your words, with the report number. It never repeats what they typed, so the form cannot be used to send spam from your site.
* **Spam protection without a captcha.** A hidden field, a signed form time and a per-visitor hourly limit stop bots without asking people to solve puzzles. It keeps working behind a page cache.
* **Your wording.** Every question, hint, button and status message on the form can be changed on the block, and the plugin is translation-ready.
* **Your map service.** Location links in emails and the admin open in OpenStreetMap, Google Maps or Apple Maps, as you choose.
* **Personal data tools.** Reports are included in WordPress's Export Personal Data and Erase Personal Data tools, and a suggested privacy policy paragraph is added. Erasing removes the visitor's name and email; the photos stay with the report.

For developers: `spotsend_submitted` fires after a report is saved, `spotsend_resolved` when it is marked resolved, and `spotsend_resolve_label` has the last word on the resolve button's text. The form sets `--raplace-filled` and `.is-sent` for themes that want to show progress.

== Installation ==

1. Install and activate the plugin.
2. Set the recipient, categories and map service under Reports → Settings.
3. Add the Report a Place block to a page.

== Frequently Asked Questions ==

= Does it work with page caching? =

Yes. The form is protected by a signed timestamp that stays valid for a day, not by a nonce, so cached pages keep working as long as they are refreshed at least daily.

= Which map services does it use, and are they free? =

By default, map images come from OpenStreetMap's tile servers and place names from OpenStreetMap's Nominatim. Both are free to use and require no account, but they are run by volunteers on a best-effort basis for light use, and each has a usage policy: [tiles](https://operations.osmfoundation.org/policies/tiles/), [Nominatim](https://operations.osmfoundation.org/policies/nominatim/). For a busy site, set your own tile server or a commercial tile provider, and a Nominatim-compatible lookup service, under Reports → Settings. Place names are off until you turn them on.

= Can resolved reports appear on a map? =

Yes. Add the Resolved Reports Map block to a page: it shows resolved reports that have coordinates, using the map images set under Reports → Settings. A report's popup shows its first photo; turn off "Show photos" on the block to leave the visitors' photos out.

With KML Places Map installed, resolved reports can also become places on that map instead. Under Reports → Settings, pick a layer for each category. Resolving a report in that category adds it to the map. A report without coordinates is saved as a draft place and opened for you to set its location.

= What does the confirmation email say? =

The message you set under Reports → Settings (or a short thank-you by default), the report number, and your site's name and address. It does not repeat anything the visitor typed. Turn it off there if you do not want to send it.

= How many photos can a visitor add? =

Three by default. Change it under Reports → Settings → Limits. The server also limits how many files one upload may carry (PHP's `max_file_uploads`, usually 20) and how large the whole form may be (`post_max_size`); the form keeps to both and tells the visitor when the photos are too large together.

= Where do photos go? =

Into the media library, attached to the report. Deleting the report does not delete its photos, and neither does erasing a visitor's personal data.

= Does a photo reveal where or when it was taken? =

No. Phones store the GPS position, the camera and the time inside a photo. The plugin removes them from JPG, PNG and WEBP files before saving, and keeps only the colour profile and which way up the photo is, so the picture itself is unchanged. Photos already attached to reports are cleaned once when the plugin is updated. HEIC photos are not accepted, as their details cannot be removed this way; iPhones convert photos to JPG when they upload them to a form that does not ask for HEIC.

== External services ==

**Map tiles (OpenStreetMap, on by default).** The "Choose on map" picker and the Resolved Reports Map block show street maps. By default the images come from the OpenStreetMap tile server (https://tile.openstreetmap.org). The picker loads tiles only when a visitor opens it, and the resolved reports map when it is on the page. The visitor's browser requests the tiles for the part of the map in view, and the request carries the visitor's IP address and browser details, as any image request does. No report data is sent.

OpenStreetMap tile usage policy: https://operations.osmfoundation.org/policies/tiles/
OpenStreetMap privacy policy: https://osmfoundation.org/wiki/Privacy_Policy

You can point the maps at another tile provider under Reports → Settings → Map; that provider's terms then apply.

**Place names (OpenStreetMap Nominatim, off by default).** If you turn place names on, your site, not the visitor's browser, sends the picked coordinates to the Nominatim service (https://nominatim.openstreetmap.org/reverse) and caches the answer. Visitors' IP addresses are not sent. Nothing is sent while the setting is off.

Nominatim usage policy: https://operations.osmfoundation.org/policies/nominatim/
OpenStreetMap privacy policy: https://osmfoundation.org/wiki/Privacy_Policy

You can set another Nominatim-compatible service under Reports → Settings → Map.

== Screenshots ==

1. The report form: a point chosen on the map, the place name filled in, and the categories.
2. The rest of the form: photo previews with remove buttons, the visitor's name and email.
3. The map of resolved reports, with a report's photo, category and resolved date.
4. Reports in the admin, with categories, reporter, photos and status.
5. A single report with its photos, contact, a link to the map and the resolve button.
6. Report settings: recipient, categories and category sets, photo limits.

== Credits ==

The map uses [Leaflet](https://leafletjs.com) 1.9.4, BSD-2-Clause licensed, included in `vendor/leaflet`.

== Changelog ==

= 1.0.0 =
* First release.
