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

The package has no strings of its own: plugins pass translated copy as props or children.

### Styles

Each plugin builds the shared stylesheet from a one-line `assets/src/css/onepress-admin.scss`:

```scss
@use '@onepress/admin/styles/admin';
```

It registers the result as the `onepress-admin` style and makes its own admin style depend on it. The styles apply inside an element with the `onepress-admin` class.
