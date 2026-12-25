# OptiKit

Modular WordPress toolkit: small performance, security and utility tools bundled as **modules** you switch on or off from one screen, instead of installing many small plugins. A module that is off loads no code.

This is the **public development repository of the free plugin** published on WordPress.org as [`optikit`](https://wordpress.org/plugins/optikit/). Licensed GPLv3.

- Requirements: WordPress 6.0+, PHP 7.4+.
- Modules in 1.1.0: Disable Emojis, Disable XML-RPC.
- OptiKit Pro is a separate commercial add-on; its code is **not** in this repository. The free plugin only lists Pro modules (metadata) as locked cards.

## Development

```bash
composer install
composer check   # php -l, PHPCS (WordPress Coding Standards + PHPCompatibilityWP), PHPStan level 8
```

Start with [AGENTS.md](AGENTS.md) (working rules and documentation reading order) and [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) (module API). Decisions are recorded in [docs/DECISIONS.md](docs/DECISIONS.md).

Contributions: open an issue or a pull request against `main`. Security issues: please report privately (see [docs/SECURITY.md](docs/SECURITY.md)) rather than in a public issue.
