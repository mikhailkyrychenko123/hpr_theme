# Full HPR demo snapshot

Open **HPR THEME → Demo Content → Full HPR site demo** on a fresh WordPress site with WooCommerce and Ultimate Member activated. Confirm and click **Import full site demo**. Keep the tab open while the importer runs. If interrupted, click the same button to resume.

The December 18, 2026 snapshot contains 32 pages, 33 products, 66 product variations, 139 linked media attachments (including processed product images and their existing thumbnail sizes), navigation, active theme styles, Ultimate Member forms and selected storefront settings. Existing objects with matching slugs are reused and updated, so use a fresh installation or staging copy. The older individual demo import buttons remain available.

User accounts, customer data, real orders, payment credentials, API keys, plugin licenses and arbitrary database options are excluded. Install and configure payment, shipping and external services separately. Imported content uses new local WordPress IDs and upload URLs.

Source export: run `wp eval-file tools/export-demo.php` and `wp eval-file tools/export-demo-um.php` from the source WordPress installation, create `media.tar.gz` from the recorded files with `tar -czf media.tar.gz -C wp-content/uploads -T /tmp/hpr-demo-snapshot/files.txt`, then download the two JSON files and the TAR into a temporary directory. Run `python tools/package-demo.py <directory>` to build the ZIP and normalize the snapshot. Copy `snapshot.json`, `um.json` and `media.zip` to this directory.
