# Changelog

## [Unreleased]

### Added
- Warning on the Inquira screens when every submission becomes a WooCommerce order but Cloudflare Turnstile is off.
- Setting "Keep IP address and user agent (days)" with a daily WP-Cron cleanup. Default `0` keeps them, as before.
- Filter `inquira_product_available` to refuse products requested by ID, such as hidden-catalog products.
- GitHub Actions workflow that runs the tests on PHP 7.4 to 8.4.

### Fixed
- Deactivating the plugin moves orders that still carry the Inquira status to on-hold, so they stay in the WooCommerce order list.
- The rate limit is checked and counted under a MySQL named lock, so parallel requests from one visitor cannot all pass.
- The translation template now holds every string.

## [1.0.0]

- First release.
