# HPR Recovery

Independent WordPress plugin. Install and activate it while the current client theme is still working, before activating HPR. Requires WordPress 6.6+, PHP 7.4+, a single-site installation and a working fallback theme.

## Prepare recovery

1. Open **Tools → HPR Recovery**.
2. Select the current working client theme as **Backup theme**. Keep its files installed.
3. Check **Generate a new single-use emergency code** and save. Store the code in a password manager; the plugin stores only its hash and displays the plaintext once.
4. Bookmark the emergency address shown on the page, normally `https://your-site.example/?hpr_recovery=1`. Open it in another tab before starting the migration to verify the recovery form is accessible. Do not submit the code during this check.
5. Activate HPR. If HPR detects a fatal error from the theme, the plugin attempts to restore the fallback theme. A failed activation or import request that never completes is also detected on a subsequent request after its guard timeout.

## If the site shows a critical error

Refresh or open `/wp-admin/`. If the automatic fallback has not restored access, open the bookmarked emergency address. A standalone **HPR Recovery** screen asks for the recovery code. Enter the code and click **Restore backup theme**. The plugin switches the active theme before loading its PHP and redirects to WordPress admin. Sign in normally if your session expired. The code is consumed and must be regenerated before another migration.

The emergency screen is served before the active theme loads. It still requires WordPress core, the database and active plugins to initialize; a failure in those components, server downtime, disabled Recovery plugin or unavailable fallback theme may require hosting access. WordPress Recovery Mode remains available separately.

## Protected Demo Import

Version 1.2 adds metadata-only rollback for product images in Existing Store Migration. This restores image references without restoring the product's price, stock, other metadata or terms. The current WooCommerce and Ultimate Member settings are preserved by the store migration mode.

In **HPR THEME → Demo Content → Full HPR site demo**, analyze conflicts, choose Keep existing, Update existing, or Create draft copy for pages. Product/variation conflicts match by slug and SKU; their default is Keep existing. Existing pages retain their ID, URL, parent and publication status when updated. Draft copies are isolated and live links continue to reference the original page. Existing categories remain unless you explicitly import the relevant settings.

Choose which groups of settings to apply and confirm the reviewed import plan. Before any content changes, the importer creates an independent mandatory archive of every existing page, including draft, private and trashed pages. Download the original pages as a JSON backup from Tools → HPR Recovery → Original page backups. The archive remains available after rollback or acceptance. Import runs in checkpointed batches under an exclusive operation lock. If it stops, resume from the demo screen, or open **Tools → HPR Recovery → Rollback full import**, even while the fallback theme is active. Rollback restores saved original posts, metadata, taxonomy assignments and options, removes imported media/terms and moves newly created content to Trash where supported. It does not restore the entire database or undo orders/customer activity. Run the migration during a maintenance window and retain a separate full backup. Once satisfied, accept the import and discard the rollback point explicitly.
