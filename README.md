# MyEasy Lite for WooCommerce

MyEasy Lite integrates WooCommerce orders with the Easy Mail Shipping SOAP API. It provides a focused, manual shipment workflow for creating, printing, canceling, and tracking courier vouchers from the WordPress administration area.

## Features

- Create Easy Mail vouchers from individual WooCommerce orders.
- Print A4, A6, or envelope voucher PDFs.
- Configure COD, parcels, weight, Saturday delivery, and shipment comments.
- Store main and child voucher references in a dedicated table and order metadata.
- Open voucher references on the public Easy Mail tracking page.
- Retrieve and store the latest Easy Mail tracking checkpoint manually.
- Cancel vouchers through the Easy Mail API.
- Clear generated PDFs from the plugin settings page.
- Work with classic WooCommerce order storage and HPOS.
- Keep hooks, classes, options, assets, and AJAX actions isolated from other 01generator courier plugins.

## Requirements

- WordPress 6.5 or newer
- WooCommerce
- PHP 7.4 or newer with the SOAP extension
- Active Easy Mail web-service credentials

## Pro Edition

MyEasy Pro extends the same carrier integration with bulk order-list tools, mass printing and cancellation, scheduled tracking, automatic WooCommerce status changes, customer emails, automatic PDF cleanup, licensing, and private updates.

- [MyEasy Pro in English](https://01generator.com/wordpress-plugins/woocommerce-plugins/greek-woocommerce-plugins/courier-integration-woocommerce/myeasy-pro-for-woocommerce)
- [MyEasy Pro in Greek](https://01generator.com/el/wordpress-plugins/woocommerce-plugins/greek-woocommerce-plugins/courier-integration-woocommerce/myeasy-pro-sindesi-easy-mail-woocommerce)

## Development

The plugin follows WordPress and WooCommerce APIs, uses translatable strings, validates administrator capabilities and nonces, sanitizes input, escapes output, and declares HPOS compatibility.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
