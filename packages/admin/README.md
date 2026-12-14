# @onepress/admin

Reusable UI primitives, hooks and helpers for the OnePress plugins' admin screens.

The package is consumed and bundled by the individual plugins.

## Directory Structure

```
src/
├── components/  React components
├── hooks/       React hooks
├── styles/      Shared stylesheet
├── types/       Shared types
├── utils/       Helpers
└── index.ts     Public exports
```

## Usage

```ts
import { ConfirmModal, useNoticeState } from '@onepress/admin';
```

### Translations

Strings that every plugin shares use the `onepress-admin` text domain. Each plugin's build replaces it with the plugin's own text domain ([`@onepress/config/babel`](../config/babel/index.ts)), so the strings land in the plugin's POT file. Plugin-specific copy is passed in as props or children.

### Styles

Each plugin builds the shared stylesheet from a one-line `assets/src/css/onepress-admin.scss`:

```scss
@use '@onepress/admin/styles/admin';
```

It registers the result under its own prefix, like `onedesign-onepress-admin`, and makes its own admin style depend on it. The styles apply inside an element with the `onepress-admin` class.
