=== MyEasy Lite ===
Contributors: 01generator
Tags: woocommerce, easy-mail, courier, shipping, tracking
Requires at least: 6.5
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 0.1.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create, print, cancel, and manually track Easy Mail vouchers from WooCommerce orders.

== Description ==

MyEasy Lite adds a focused Easy Mail shipment panel to WooCommerce orders. Store managers can configure carrier options, create a voucher, open its PDF, cancel it, and retrieve the latest tracking checkpoint without leaving WordPress.

Features include:

* Create Easy Mail vouchers from the WooCommerce order screen.
* Print voucher PDFs in A4, A6, or envelope format.
* Support COD, multiple parcels, total weight, Saturday delivery, and comments.
* Save the main and additional voucher numbers in the plugin table and order metadata.
* Link voucher numbers to the public Easy Mail tracking page.
* Manually retrieve and store the latest tracking checkpoint.
* Cancel vouchers through the Easy Mail API.
* Clear locally stored generated PDFs from the settings page.
* Support both classic WooCommerce orders and HPOS.

MyEasy Pro adds mass printing and cancellation, order-list tools, scheduled tracking, automatic order status changes, WooCommerce customer emails, automatic PDF cleanup, licensing, and secure private updates.

This plugin requires an active Easy Mail web-service account and the PHP SOAP extension.

== External services ==

This plugin connects to the Easy Mail Shipping SOAP service when an authorized store administrator creates, prints, cancels, or tracks a voucher. Depending on the action, it sends the configured Easy Mail username and password, voucher references, and shipment data required by the carrier. Shipment data can include the recipient name, address, area, city, postcode, email address, telephone numbers, order reference, COD amount, parcel count, weight, Saturday-delivery selection, and shipment comment.

The service is provided by Easy Mail S.A. Review the [Easy Mail website](https://www.easymail.gr/), [privacy policy](https://www.easymail.gr/politiki-aporritou), and [general courier terms](https://www.easymail.gr/images/up20/cotc2020en-n.pdf).

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install its ZIP through WordPress.
2. Activate MyEasy Lite.
3. Open WooCommerce > MyEasy Lite.
4. Enter the Easy Mail username and password.
5. Select the correct environment and paper format, then save.
6. Open a WooCommerce order and use the MyEasy Lite shipment panel.

== Frequently Asked Questions ==

= Does Lite support mass printing? =

No. Mass printing and bulk cancellation are available in MyEasy Pro.

= Does Lite automatically change order statuses or send customer emails? =

No. Those automation features are available in MyEasy Pro.

= Does Lite support manual tracking? =

Yes. The Track Voucher action requests and stores the latest Easy Mail checkpoint.

== Changelog ==

= 0.1.3 =

* Fixed voucher cancellation so persisted tracking status and history are removed from both the shipment table and WooCommerce order metadata.

= 0.1.2 =

* Added localized links to the published MyEasy Pro product pages.

= 0.1.1 =

* Added complete Greek translations for settings, order tools, Easy Mail API feedback, tracking, and administration messages.
* Added explicit WordPress and PHP requirements to the plugin header.
* Updated WordPress compatibility metadata.
* Normalized the public plugin bootstrap function for WordPress coding standards.

= 0.1.0 =

* Initial MyEasy Lite release.
* Added production and development Easy Mail Shipping SOAP integration.
* Added voucher creation, supported paper formats, cancellation, and manual tracking.
* Added WooCommerce classic order and HPOS compatibility.
* Added AJAX loading feedback and isolated plugin namespaces.

== Upgrade Notice ==

= 0.1.3 =

Ensures canceled vouchers no longer display stale tracking information after the order page is refreshed.

= 0.1.2 =

Adds the published English and Greek MyEasy Pro product links.

= 0.1.1 =

Adds complete Greek localization and publication metadata improvements.
