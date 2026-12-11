=== Verpackio – Packaging Volumes for LUCID ===
Contributors: verpackio
Tags: verpackungsgesetz, lucid, packaging, germany, export
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Export your WooCommerce orders to calculate packaging volumes for the German Packaging Act (VerpackG / VerpackDG): LUCID and dual system reports.

== Description ==

Online shops that ship to private customers in Germany must license their packaging with a dual system and report the same quantities per material to LUCID, the register of the Zentrale Stelle Verpackungsregister. The year-end report is due by 15 May (dual system) and 1 June (LUCID).

This plugin adds **WooCommerce → Packaging volumes**. Choose the reporting year and download a CSV file with one row per order item:

* order number, order date, shipping country, order status
* SKU (or product name if a product has no SKU) and quantity, minus refunded items

The file contains **no customer names, email addresses or postal addresses**. It is created on your server; the plugin sends no data anywhere and adds no tracking.

Then open the [Verpackio calculator](https://verpackio.de/rechner), upload the file, and enter your shipping boxes and product packaging once. It counts only orders shipped to Germany and skips cancelled and refunded orders.

* **Free:** see whether you must report, by when, and an estimate of your total volume.
* **License (from 79 € incl. VAT per reporting year by order volume: up to 2,000 orders to Germany 79 €, up to 20,000 149 €, above 249 €; no subscription):** exact volumes per material, the LUCID XML file for the year-end report and planned quantities, and a record per order for audits.

The CSV export itself is free and works without the calculator, for example to hand the data to your accountant or another tool.

Verpackio is a calculation aid and not legal advice.

== External services ==

The plugin itself makes no external requests. The "Open the Verpackio calculator" button links to the Verpackio web calculator (https://verpackio.de/rechner), operated by Verpackio. When you use it, your CSV file is read in your browser, and only order number, date, shipping country, status, SKU, quantity and your packaging weights are sent to the Verpackio server to calculate the volumes. They are not stored. Licenses are sold by Polar Software, Inc. as merchant of record.

* Privacy policy: https://verpackio.de/datenschutz.html
* Legal notice: https://verpackio.de/impressum.html
* Polar buyer terms: https://polar.sh/legal/terms

== Installation ==

1. Install and activate the plugin. WooCommerce must be active.
2. Go to **WooCommerce → Packaging volumes**.
3. Choose the reporting year and click **Download order CSV**.

== Frequently Asked Questions ==

= Does the plugin work with High-Performance Order Storage (HPOS)? =

Yes. It reads orders through the WooCommerce order API and supports both order storages.

= Which orders are exported? =

Orders with the status completed, processing, on hold, cancelled or refunded, created in the chosen calendar year (shop time zone). Cancelled and refunded orders are flagged in the status column, and the calculator ignores them. Developers can change the list with the `verpackio_order_statuses` filter.

= My products have no SKU. =

Then the product name is used. The calculator lets you assign packaging per product, by SKU or name.

= Is this legal advice? =

No. Verpackio calculates volumes from your order and packaging data. You remain responsible for your registration and reports.

== Screenshots ==

1. WooCommerce → Packaging volumes: choose the reporting year and download the order CSV (no customer data).
2. The Verpackio web calculator (German): the free check shows whether and by when you must report and an estimate of your total packaging volume.

== Changelog ==

= 1.0.0 =
* First release: CSV export of order items per reporting year.
