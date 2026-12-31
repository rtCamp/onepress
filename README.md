# OnePress

Monorepo for rtCamp's [OnePress](https://rtcamp.com/onepress/) plugins.

| Plugin                         | What it does                                                            |
| ------------------------------ | ----------------------------------------------------------------------- |
| [OneAccess](plugins/oneaccess) | Manage users and their roles across sites from a governing site.        |
| [OneDesign](plugins/onedesign) | Sync block patterns and templates from a governing site to brand sites. |
| [OneSearch](plugins/onesearch) | Cross-site search across a network of sites, powered by Algolia.        |

Each plugin is built, versioned and released on its own. Download the latest release of a plugin:

- [oneaccess.zip](https://github.com/rtCamp/onepress/releases/download/stable/oneaccess.zip)
- [onedesign.zip](https://github.com/rtCamp/onepress/releases/download/stable/onedesign.zip)
- [onesearch.zip](https://github.com/rtCamp/onepress/releases/download/stable/onesearch.zip)

OneDesign and OneSearch were developed in [rtCamp/onedesign](https://github.com/rtCamp/onedesign) and [rtCamp/onesearch](https://github.com/rtCamp/onesearch) up to version 2.0.0. Their history was imported with them. OneAccess was developed in [rtCamp/oneaccess](https://github.com/rtCamp/oneaccess) up to version 1.1.3.

## Contributing

- [Development guide](docs/DEVELOPMENT.md): repository setup, shared tooling and releases.
- Each plugin's own guide, for its local environment, commands and tests: [OneAccess](plugins/oneaccess/docs/DEVELOPMENT.md), [OneDesign](plugins/onedesign/docs/DEVELOPMENT.md), [OneSearch](plugins/onesearch/docs/DEVELOPMENT.md).
- [Contributing guidelines](docs/CONTRIBUTING.md), [Security policy](docs/SECURITY.md) and [Code of conduct](docs/CODE_OF_CONDUCT.md).
