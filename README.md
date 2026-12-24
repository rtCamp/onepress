# OnePress

Monorepo for rtCamp's [OnePress](https://rtcamp.com/onepress/) plugins.

| Plugin                         | What it does                                                            |
| ------------------------------ | ----------------------------------------------------------------------- |
| [OneDesign](plugins/onedesign) | Sync block patterns and templates from a governing site to brand sites. |
| [OneLogs](plugins/onelogs)     | View activity logs from every site in one dashboard, using Stream.      |
| [OneSearch](plugins/onesearch) | Cross-site search across a network of sites, powered by Algolia.        |

Each plugin is built, versioned and released on its own. Download the latest release of a plugin:

- [onedesign.zip](https://github.com/rtCamp/onepress/releases/download/stable/onedesign.zip)
- [onelogs.zip](https://github.com/rtCamp/onepress/releases/download/stable/onelogs.zip)
- [onesearch.zip](https://github.com/rtCamp/onepress/releases/download/stable/onesearch.zip)

OneDesign and OneSearch were developed in [rtCamp/onedesign](https://github.com/rtCamp/onedesign) and [rtCamp/onesearch](https://github.com/rtCamp/onesearch) up to version 2.0.0. Their history was imported with them. OneLogs was developed in [rtCamp/onelogs](https://github.com/rtCamp/onelogs) up to version 1.0.3.

## Contributing

- [Development guide](docs/DEVELOPMENT.md): repository setup, shared tooling and releases.
- Each plugin's own guide, for its local environment, commands and tests: [OneDesign](plugins/onedesign/docs/DEVELOPMENT.md), [OneLogs](plugins/onelogs/docs/DEVELOPMENT.md), [OneSearch](plugins/onesearch/docs/DEVELOPMENT.md).
- [Contributing guidelines](docs/CONTRIBUTING.md), [Security policy](docs/SECURITY.md) and [Code of conduct](docs/CODE_OF_CONDUCT.md).
