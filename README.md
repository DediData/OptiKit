# OptiKit

Modular WordPress toolkit: small performance, security and utility tools bundled as **modules** you switch on or off from one screen, instead of installing many small plugins. A module that is off loads no code.

This is the **public development repository of the free plugin** published on WordPress.org as [`optikit`](https://wordpress.org/plugins/optikit/). Licensed GPLv3.

- Requirements: WordPress 6.0+, PHP 7.4+.
- Modules: performance and security tweaks, Persian tools (Jalali dates, digits, letters, half-spaces, fonts), WooCommerce helpers and more; the full list with tiers and status is in [docs/FEATURES.md](docs/FEATURES.md).
- Features (bigger components with their own screens): Payment Gateways (Iranian gateways for WooCommerce and forms) and Payment Forms ([docs/PAYMENTS.md](docs/PAYMENTS.md), [docs/PAYMENT_FORMS.md](docs/PAYMENT_FORMS.md)).
- OptiKit Pro is a separate commercial add-on; its code is **not** in this repository. The free plugin only lists Pro modules (metadata) as locked or "Coming soon" cards; planned free modules are listed the same way from `planned-modules.php`.

## Development

```bash
composer install
composer check          # php -l, PHPCS (WordPress Coding Standards + PHPCompatibilityWP), PHPStan level 8
composer test:unit      # unit tests of pure classes (no WordPress or database needed)
OPTIKIT_WP_PATH=/path/to/wp composer test   # integration tests against a disposable local WordPress
tools/build-assets.sh   # minify assets/**/*.js|css into .min files + source maps (esbuild via npx)
tools/build-zip.sh      # build/optikit-<version>.zip, honouring .distignore
```

Readable sources of every minified file are kept next to it (`admin.js` → `admin.min.js`). There is no GitHub Actions CI: all checks run locally (see [ADR-0006](docs/adr/0006-build-release-and-git-workflow-without-github-actions.md)). Every change is a branch + pull request, squash-merged; every change to the plugin itself is released as `vX.Y.Z` with a zip on the GitHub Releases page.

Start with [AGENTS.md](AGENTS.md) (working rules and documentation reading order) and [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) (module API). Decisions are recorded in [docs/DECISIONS.md](docs/DECISIONS.md).

Contributions: open an issue or a pull request against `main`. Security issues: please report privately (see [docs/SECURITY.md](docs/SECURITY.md)) rather than in a public issue.
