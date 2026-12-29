# Development Guidelines - OnePress

Code contributions, bug reports, and feature requests are welcome! The following sections provide guidelines for contributing to this project, as well as information about development processes and testing.

This guide covers every plugin in the repository. Each plugin's own guide only holds what is specific to that plugin, such as its directory structure:

- [OneDesign](../plugins/onedesign/docs/DEVELOPMENT.md)
- [OneLogs](../plugins/onelogs/docs/DEVELOPMENT.md)
- [OneSearch](../plugins/onesearch/docs/DEVELOPMENT.md)

## Table of Contents

- [Directory Structure](#directory-structure)
- [Local setup](#local-setup)
  - [Prerequisites](#prerequisites)
  - [Installation](#installation)
  - [Running commands for a plugin](#running-commands-for-a-plugin)
  - [Useful Commands](#useful-commands)
    - [Installing Dependencies](#installing-dependencies)
    - [Accessing the Local Environment](#accessing-the-local-environment)
    - [Linting and Formatting](#linting-and-formatting)
    - [Building and Watching Assets](#building-and-watching-assets)
  - [JavaScript dependencies](#javascript-dependencies)
  - [Shared tooling](#shared-tooling)
- [Code Contributions (Pull Requests)](#code-contributions-pull-requests)
  - [Workflow](#workflow)
  - [Code Quality / Code Standards](#code-quality--code-standards)
    - [ESLint](#eslint)
    - [PHP_CodeSniffer](#php_codesniffer)
    - [PHPStan](#phpstan)
    - [Prettier](#prettier)
    - [Stylelint](#stylelint)
    - [TypeScript](#typescript)
  - [Pre-commit Hooks](#pre-commit-hooks)
  - [WordPress Playground Previews](#wordpress-playground-previews)
- [Running Tests](#running-tests)
  - [PHPUnit](#phpunit)
  - [Vitest (JavaScript Unit Tests)](#vitest-javascript-unit-tests)
  - [Playwright](#playwright)
  - [GitHub Workflows](#github-workflows)
- [Internationalization](#internationalization)
- [Building a plugin for distribution](#building-a-plugin-for-distribution)
- [Releasing](#releasing)

## Directory Structure

```bash
.
├── .github/
│   ├── workflows/     # See "GitHub Workflows".
│   ├── .codecov.yml   # Codecov configuration for test coverage reporting.
│   └── dependabot.yml # Dependabot configuration for automated dependency updates.
│
├── docs/                      # Contributing, development, security and code of conduct guides.
│
├── lib/
│   └── framework/             # Shared PHP framework (rtcamp/onepress-framework), required by the plugins through Composer.
│
├── packages/
│   ├── admin/                 # Shared admin UI components, hooks and styles (@onepress/admin). See its README.
│   └── config/                # Shared tooling configuration. See "Shared tooling".
│
│   # See plugins/<plugin>/docs/DEVELOPMENT.md for its tree.
├── plugins/
│   ├── onedesign/
│   ├── onelogs/
│   └── onesearch/
│
├── tests/
│   ├── _data/
│   │   └── plugins/
│   │       └── localhost-helper.php # Lets the wp-env sites reach each other. Used in every site.
│   └── _output/               # Debug logs of the governing and brand sites.
│
│   # Prettier config.
├── .prettierignore
├── prettier.config.ts
│
│   # wp-env developer environment with all plugins.
│   # Plugin-specific environments are defined within each plugin's directory.
├── .wp-env.json               # wp-env: governing site with every plugin.
├── .wp-env.child.json         # wp-env: brand site with every plugin.
│
│   # release-please configuration for automated releases.
├── release-please-config.json
├── .release-please-manifest.json
│
│   # Git hooks and pre-commit configuration.
├── lefthook.yml
├── lint-staged.config.ts
│
├── package.json
└── pnpm-workspace.yaml        # Monorepo workspace. All deps should be managed here.
```

## Local setup

### Prerequisites

- [Node.js](https://nodejs.org/) and [pnpm](https://pnpm.io/) 11 + [NVM](https://nvm.sh/)
- [Docker](https://www.docker.com/)
- [PHP](https://www.php.net/) 8.2+ and [Composer](https://getcomposer.org/)

### Installation

1. Clone the repository:

   ```bash
   git clone https://github.com/rtCamp/onepress.git
   ```

2. Change into the project folder and install the pnpm dependencies of every plugin. This also installs the Git hooks.

   ```bash
   # If you're using NVM, make sure to use the correct Node.js version:
   nvm install && nvm use

   # Then install the pnpm dependencies:
   pnpm install
   ```

3. Change into the folder of the plugin you want to work on (`plugins/<plugin>`) and build its assets:

   ```bash
   # cd plugins/<plugin>

   pnpm run build:dev
   ```

4. Start the local development environments.
   The governing and brand sites are shared by every plugin (`pnpm run wp-env` runs the root `.wp-env.json` from the repository root or any plugin's directory). Each plugin has its own test site:

   ```bash
   pnpm run wp-env start
   pnpm run wp-env:child start

   # cd plugins/<plugin>
   pnpm run wp-env:test start
   ```

   The governing and brand sites have every plugin active, along with `tests/_data/plugins/localhost-helper.php`, so the two sites can reach each other. OneLogs needs the Stream plugin, which both sites install from a pinned WordPress.org zip (`stream.4.5.2.zip` in `.wp-env.json` and `.wp-env.child.json`). Stream comes first in both files, because wp-env activates the plugins in list order and OneLogs requires Stream. Their default configuration:

   **Governing Site (wp-env):**

   - Site URL: <http://localhost:8888>
   - WP Admin URL: <http://localhost:8888/wp-admin/>
     - WP Admin Username: `admin`
     - WP Admin Password: `password`

   **Brand Site (wp-env:child):**

   - Site URL: <http://localhost:8889>
   - WP Admin URL: <http://localhost:8889/wp-admin/>
     - WP Admin Username: `admin`
     - WP Admin Password: `password`

   **Test Environment (wp-env:test), one per plugin, with only that plugin and what it needs:**

   - Site URL: <http://localhost:8891> (OneDesign), <http://localhost:8892> (OneSearch), <http://localhost:8896> (OneLogs). Each plugin's port is in its `.wp-env.test.json`.
   - WP Admin URL: the site URL followed by `/wp-admin/`
     - WP Admin Username: `admin`
     - WP Admin Password: `password`

   Every site has its own port, so they can all run at the same time. A new plugin's test site takes a port from 8891 up that no other `.wp-env*.json` uses.

5. Install the plugin's PHP dependencies with Composer:

   ```bash
   # cd plugins/<plugin>

   composer install
   ```

You should now have a fully functional local development environment with the plugin ready for development and testing.

### Running commands for a plugin

Unless a section says otherwise, the commands in this guide run one plugin's scripts: run them from its directory (`plugins/<plugin>`), or from anywhere with `pnpm --filter <plugin> run <script>`.

### Useful Commands

#### Installing Dependencies

- `pnpm install`: Install the JavaScript dependencies of every plugin, from anywhere in the repository.
- `composer install`: Install the plugin's PHP dependencies.

#### Accessing the Local Environment

- `pnpm run wp-env start`: Start the shared development environment (governing site on port 8888).
- `pnpm run wp-env:child start`: Start the shared brand site (on port 8889).
- `pnpm run wp-env:test start`: Start the plugin's test environment (on its own port, from 8891 up).
- `pnpm run wp-env stop`: Stop the shared development environment.
- `pnpm run wp-env run cli --env-cwd=wp-content/plugins/<plugin> {YOUR_CMD_HERE}`: Run WP-CLI commands in the local environment.
- `pnpm run wp-env:test run cli --env-cwd=wp-content/plugins/<plugin> {YOUR_CMD_HERE}`: Run commands, such as PHPUnit, in the tests container.

For more information on using `wp-env`, see the [wp-env documentation](https://developer.wordpress.org/block-editor/packages/packages-env/).

#### Linting and Formatting

- `pnpm run format`: Formats code using Prettier. Runs at the repository root.
- `pnpm run lint:css`: Runs stylelint on the CSS code.
- `pnpm run lint:css:fix`: Autofixes stylelint issues.
- `pnpm run lint:js`: Runs ESLint on the JavaScript code.
- `pnpm run lint:js:fix`: Autofixes ESLint issues.
- `pnpm run lint:js:types`: Runs TypeScript's `tsc` to check for type errors.
- `pnpm run lint:php`: Runs PHPCS linting on the PHP code.
- `pnpm run lint:php:fix`: Autofixes PHPCS linting issues.
- `pnpm run lint:php:stan`: Runs PHPStan static analysis on the PHP code.

#### Building and Watching Assets

- `pnpm run start:js`: Starts the JS/CSS watcher (development mode).
- `pnpm run build:dev`: Builds assets for development.
- `pnpm run build:prod`: Cleans `build/` and builds assets for production.
- `pnpm run clean`: Cleans generated assets.

### JavaScript dependencies

The repository uses a PNPM monorepo to manage dependencies across multiple packages and plugins.

[`pnpm-workspace.yaml`](../pnpm-workspace.yaml) holds:

- **`catalog`**: the version of each dependency that several plugins use. A plugin's `package.json` refers to it as `"catalog:"`. Dependencies only one plugin uses, or whose major versions differ between the plugins, keep their version in that plugin's `package.json`.
- **`overrides`**: they apply to every plugin, since pnpm only reads overrides for the whole workspace. Each one says why it exists.

### Shared tooling

[`packages/config`](../packages/config) (`@onepress/config`) contains the shared tooling configs for reuse.

| Plugin file            | Shared configuration                  | What the plugin adds                                  |
| ---------------------- | ------------------------------------- | ----------------------------------------------------- |
| `eslint.config.mjs`    | `@onepress/config/eslint`             | Its text domain.                                      |
| `stylelint.config.ts`  | `@onepress/config/stylelint`          | Nothing.                                              |
| `tsconfig.json`        | `@onepress/config/tsconfig/base.json` | Its paths, includes and excludes.                     |
| `babel.config.js`      | `@onepress/config/babel`              | Its text domain, for the shared packages' strings.    |
| `webpack.config.ts`    | `@onepress/config/webpack`            | Its entry points.                                     |
| `vitest.config.mts`    | `@onepress/config/vitest`             | Its setup file, for its own globals.                  |
| `playwright.config.ts` | `@onepress/config/playwright`         | Nothing: the port comes from its `.wp-env.test.json`. |
| `.phpcs.xml.dist`      | `packages/config/phpcs/ruleset.xml`   | The files to scan, its prefixes and text domain.      |
| `phpstan.neon.dist`    | `packages/config/phpstan/base.neon`   | Its paths, stubs and scanned directories.             |

Files use .ts where supported by `@wordpress/scripts`.

## Code Contributions (Pull Requests)

### Workflow

This repository uses a single long-lived branch: `main`. Always create a new branch from `main` when working on a feature or bug fix.

Branches should be prefixed with the type of change (e.g. `feat`, `chore`, `tests`, `fix`, etc.) followed by a short description of the change. For example, a branch for a new feature called "Add new feature" could be named `feat/add-new-feature`.

Pull requests are **squash-merged** into `main`. Use a [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/) title (for example, `feat: add settings page`) so the squash commit on `main` can drive automated releases.

### Code Quality / Code Standards

This project uses several tools to ensure code quality and standards are maintained. Prettier runs once for the whole repository. The other tools run per plugin, with the plugin's config file around a shared configuration (see [Shared tooling](#shared-tooling)).

#### ESLint

This project uses [ESLint](https://eslint.org) through `@wordpress/scripts` and `@wordpress/eslint-plugin` for JavaScript linting, following WordPress coding standards and best practices.

The ESLint configuration is defined in [`packages/config/eslint`](../packages/config/eslint/index.ts) and used by each plugin's `eslint.config.mjs`.

You can run ESLint on JavaScript files using:

```bash
pnpm run lint:js
```

To automatically fix JavaScript linting issues:

```bash
pnpm run lint:js:fix
```

#### PHP_CodeSniffer

This project uses [PHP_CodeSniffer](https://github.com/PHPCSStandards/PHP_CodeSniffer/) to enforce WordPress Coding Standards. We use [rtCamp's coding-standards-d ruleset](https://github.com/rtCamp/coding-standards-d), which is tailored for modern WordPress development.

The shared ruleset is [`packages/config/phpcs/ruleset.xml`](../packages/config/phpcs/ruleset.xml) and used by each plugin's `.phpcs.xml.dist`.

You can run the PHP_CodeSniffer checks using the following command:

```bash
pnpm run lint:php
```

PHP_CodeSniffer can automatically fix some issues. To fix issues automatically, run:

```bash
pnpm run lint:php:fix
```

#### PHPStan

This project uses [PHPStan](https://phpstan.org/) to perform static analysis on the PHP code. PHPStan is a PHP Static Analysis Tool that focuses on finding errors in your code without actually running it.

The shared rules are in [`packages/config/phpstan/base.neon`](../packages/config/phpstan/base.neon) and used by each plugin's `phpstan.neon.dist`.

You can run PHPStan using the following command:

```bash
pnpm run lint:php:stan
```

#### Prettier

This project uses [wp-prettier](https://www.npmjs.com/package/wp-prettier), a WordPress-specific fork of Prettier for code formatting that is compatible with WordPress Coding Standards.

Prettier runs from the repository root. Its configuration is the root [`prettier.config.ts`](../prettier.config.ts), files in [`.prettierignore`](../.prettierignore) and `.gitignore` are skipped.

You can run Prettier to format the code using:

```bash
pnpm run format
pnpm run format:check
```

#### Stylelint

This project uses [Stylelint](https://stylelint.io/) through `@wordpress/scripts` for CSS linting, following WordPress coding standards and best practices.

The Stylelint configuration is defined in [`packages/config/stylelint`](../packages/config/stylelint/index.ts), which is used by each plugin's `stylelint.config.ts`.

You can run Stylelint on CSS files using:

```bash
pnpm run lint:css
```

To automatically fix CSS linting issues:

```bash
pnpm run lint:css:fix
```

#### TypeScript

This project uses [TypeScript](https://www.typescriptlang.org/) for type checking in JavaScript files. Each plugin's configuration is in its `tsconfig.json` file, which extends the shared base configuration in [`packages/config/tsconfig/base.json`](../packages/config/tsconfig/base.json).

You can run the TypeScript compiler to check for type errors using:

```bash
pnpm run lint:js:types
```

### Pre-commit Hooks

This project uses [Lefthook](https://lefthook.dev/) to manage Git hooks. The configuration is defined in the root [`lefthook.yml`](../lefthook.yml) file, and `pnpm install` installs the hooks (run `pnpm run prepare` from the repository root to reinstall them).

Before each commit, lefthook runs [lint-staged](https://github.com/lint-staged/lint-staged) with the root [`lint-staged.config.ts`](../lint-staged.config.ts).

### WordPress Playground Previews

The project uses WordPress Playground to demo the plugins. A [`blueprint.json`](https://wordpress.github.io/wordpress-playground/blueprints) file enables testing and demos in the [WordPress Playground](https://playground.wordpress.net/).

Each plugin's `blueprint.json` loads the plugin's latest release for testing and demos.

## Running Tests

### PHPUnit

PHPUnit tests can be run using the following command:

```bash
pnpm run test:php
```

To generate a code coverage report, make sure to start the testing environment with coverage mode enabled:

```bash
pnpm run wp-env:test start --xdebug=coverage

pnpm run test:php
```

You should see the html coverage report in the plugin's `tests/_output/html` directory and the clover XML report in `tests/_output/php-coverage.xml`.

### Vitest (JavaScript Unit Tests)

The plugins use [Vitest](https://vitest.dev/) for JavaScript/TypeScript unit testing, using the shared configuration in [`@onepress/config/vitest`](../packages/config/vitest) and used by each plugin's `vitest.config.mts`.

```bash
# Run all tests
pnpm run test:js

# Run tests in watch mode
pnpm run test:js:watch

# Run tests with coverage
pnpm run test:js:coverage
```

### Playwright

End-to-end tests start the plugin's test sites and run against them:

```bash
pnpm run test:e2e
```

To run Playwright tests with UI mode enabled (which opens the browser and shows the test execution), use:

```bash
pnpm run test:e2e --ui
```

### GitHub Workflows

The workflow files are located in the root [`.github/workflows/`](../.github/workflows) directory:

- [`ci.yml`](../.github/workflows/ci.yml): runs on pull requests to `main` and `release/**`, pushes to `main`, and manual dispatch. It runs actionlint when a workflow changes, the root Prettier check, and `packages/config`'s ESLint and TypeScript checks when it changes. Each plugin's checks run in [`package-ci.yml`](../.github/workflows/package-ci.yml): PHPCS, PHPStan, ESLint, TypeScript, Stylelint, unit tests, PHPUnit on PHP 8.2–8.5 and E2E tests, each only when the plugin's files of that kind (or the shared files they use) change. The shared packages use the same workflow when their files change. Every run builds each plugin's zip. Draft pull requests only build the zips, and a manual run runs every check.
- [`wp-playground-pr-preview.yml`](../.github/workflows/wp-playground-pr-preview.yml): after `ci.yml` succeeds on a pull request, publishes its zips and adds a "Preview in WordPress Playground" button, with every plugin installed, to the pull request description.
- [`release.yml`](../.github/workflows/release.yml): releases the plugins. See [Releasing](#releasing).
- [`pr-title.yml`](../.github/workflows/pr-title.yml): checks that pull request titles follow Conventional Commits.
- [`pr-cleanup.yml`](../.github/workflows/pr-cleanup.yml): when a pull request is closed, cancels its runs and deletes their artifacts and Playground preview zips.
- [`copilot-setup-steps.yml`](../.github/workflows/copilot-setup-steps.yml): sets up the environment for the GitHub Copilot cloud agent. Copilot code review reuses it.

Coverage is uploaded to Codecov with one flag per package and language (`<package>-js`, `<package>-php`). See [`.codecov.yml`](../.github/.codecov.yml).

## Internationalization

To generate a plugin's translation files, you can use the following commands:

```bash
# Start the plugin's test environment, if it isn't running.
pnpm run wp-env:test start

# Build the production assets before generating the POT file.
pnpm run build:prod

# Generate the POT file.
pnpm run i18n:make-pot

# Generate the JSON translation files.
pnpm run i18n:make-json
```

## Building a plugin for distribution

To build a plugin for distribution, you can use the following commands:

```bash
# Clean install of node modules.
nvm use && pnpm install --frozen-lockfile

# Only install production dependencies with Composer:
composer install --optimize-autoloader --no-dev

# Create a production-ready build:
pnpm run build:prod

# Generate translation files:
pnpm run i18n:make-pot

# Create the zip file for distribution:
pnpm run plugin-zip
```

Underneath the hood, the plugins use [@wordpress/scripts](https://developer.wordpress.org/block-editor/packages/packages-scripts/) for the build process, which uses each plugin's webpack configuration to compile the assets and prepare the plugin for distribution.

## Releasing

Releases are automated with [Release Please](https://github.com/googleapis/release-please-action) and Conventional Commits, using:

- [`.github/workflows/release.yml`](../.github/workflows/release.yml)
- [`release-please-config.json`](../release-please-config.json)
- [`.release-please-manifest.json`](../.release-please-manifest.json)

Each plugin is released on its own:

1. Merge pull requests into `main` with **squash merge** and a Conventional Commit title. A commit counts towards a plugin when it changes a file in `plugins/<plugin>/` (outside its `docs/`).
2. Release Please opens and maintains one release PR per plugin that has changes.
3. Merge a plugin's release PR when you're ready to ship it.
4. Release Please tags the plugin as `<plugin>/v<version>` and creates its GitHub Release, and the same workflow then builds the plugin zip and uploads it to the release. It also replaces the zip on the rolling `stable` release, so `https://github.com/rtCamp/onepress/releases/download/stable/<plugin>.zip` is always the latest released version. The first release creates `stable`.

Releasing one plugin never releases the others.

Set the `RELEASE_PLEASE_TOKEN` repository secret to a token that can write contents, issues and pull requests. Without it, Release Please uses `GITHUB_TOKEN`, and pull requests created with that token don't start CI on their own.

> **Note:** In `readme.txt` the Release Please markers are written as `<!-- x-release-please-start-version: -->` (with a colon). The WordPress.org readme parser stops reading the header at the first line without a colon, so a plain HTML comment would hide `Stable tag`, `Requires PHP` and `License`. With the colon the line is parsed as an unknown header key and ignored, and Release Please still matches the marker text.
