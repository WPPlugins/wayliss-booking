=== WAYLISS Booking ===
Contributors: wayliss
Tags: booking, transfer, airport transfer, hotel, transport
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add your WAYLISS Booking Link to your hotel or riad website: transfer request button, embedded form, link or floating button.

== Description ==

WAYLISS is a tourist mobility platform in Morocco (pilot: Marrakech). Hotels, riads, concierge services and agencies use the WAYLISS Booking Link to receive their guests' transfer requests (airport, city, intercity, private driver).

This plugin displays your Booking Link on your WordPress site, without copying any code:

* **Pairing code**: generate a code in your WAYLISS space (Integrations → WordPress), paste it in Settings → WAYLISS Booking. The site is connected in one step; you can disconnect it at any time.
* **Block** « WAYLISS Booking » for the block editor: button (opens the form in a window), embedded form or simple link, with the choice of the Smart Link, the language and the button label.
* **Shortcode** for the classic editor and page builders: `[wayliss_booking mode="button|form|link" link="<code>" lang="fr|en|ar" label="..."]`.
* **Floating button** on every page (optional, position, Smart Link, label).
* **Remote configuration**: name, colour, Smart Links and languages come from your WAYLISS space (cached 10 minutes, « Refresh » button).
* **Installation check**: WAYLISS confirms that the Booking Link is visible on your home page (after connection, on demand, and once a day — can be disabled).
* If your site is not allowed to embed the form, a button opening the booking page is displayed instead (never an empty frame).
* « Powered by WAYLISS » link: off by default.

A WAYLISS professional account with an active Booking Link is required.

== Installation ==

1. Install the plugin from Plugins → Add New, or upload the ZIP file, then activate it.
2. In your WAYLISS space, open Integrations, choose WordPress and generate a pairing code (valid 10 minutes).
3. In WordPress, open Settings → WAYLISS Booking, paste the code and click Connect.
4. Add the « WAYLISS Booking » block or the `[wayliss_booking]` shortcode to a page, or enable the floating button.
5. Click « Check the installation ».

To allow the embedded form, the address of your site must be declared in your WAYLISS space (Booking Link → Website). A WordPress site connected with a pairing code is added automatically when the limit of 5 sites allows it.

== Frequently Asked Questions ==

= Is any data sent before I connect the site? =

No. The plugin makes no request to WAYLISS until an administrator enters a pairing code.

= Does the plugin collect my visitors' data? =

No. The plugin itself stores no visitor data. The booking form is displayed in a frame served by wayliss.com: what a guest types in it is sent directly to WAYLISS, under the WAYLISS privacy policy.

= My site uses a Content-Security-Policy =

Allow `https://wayliss.com` in `script-src` (loader), `frame-src` (form) and `connect-src` (verification made by the loader).

= The embedded form is replaced by a button =

The address of your site is not in the allowed sites of your Booking Link. Add it in your WAYLISS space, then click « Refresh » in Settings → WAYLISS Booking.

= How do I disconnect the site? =

Settings → WAYLISS Booking → Disconnect. The access token is revoked on WAYLISS and deleted from WordPress. Uninstalling the plugin deletes all its settings.

== External services ==

This plugin connects to the WAYLISS service (operated by WAYLISS, Morocco) to display the Booking Link of your property. It is needed to show your transfer request button and form.

1. WAYLISS integration API (`https://app.wayliss.com/hotel/api/integrations/v1`), called from your server only after an administrator has connected the site:
   * when connecting: the pairing code typed by the administrator, the type « wordpress », the address of the site (origin, e.g. https://example.com) and the site name;
   * to read the configuration (at most every 10 minutes, and when the administrator clicks « Refresh »): the access token only; WAYLISS returns the public name, colour, languages and Smart Links of the Booking Link;
   * to check the installation (after connection, on demand and once a day unless disabled): the access token and the address of the home page;
   * when disconnecting: the access token, to revoke it.
2. WAYLISS loader script (`https://wayliss.com/widgets/booking.v1.js`), loaded in your visitors' browsers on the pages that display the button, the embedded form or the floating button (not for the link mode). It displays the WAYLISS booking form in a frame served by wayliss.com; the visitor's browser sends the usual technical data (IP address, user agent) to wayliss.com, and what the visitor types in the form is sent to WAYLISS.

No visitor data, no personal data and no content of your site is sent by the plugin itself.

* Terms of use: https://wayliss.com/en/terms-of-use (French: https://wayliss.com/fr/conditions-utilisation)
* Privacy policy: https://wayliss.com/en/privacy (French: https://wayliss.com/fr/confidentialite)

== Screenshots ==

1. Connection with a pairing code.
2. Booking Link configuration, Smart Links and installation check.
3. « WAYLISS Booking » block settings in the editor.

== Changelog ==

= 1.0.0 =
* First version: pairing code, remote configuration, block, shortcode, floating button, installation check.

== Upgrade Notice ==

= 1.0.0 =
First version.
