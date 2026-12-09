# @onepress/admin

Reusable UI primitives, hooks and helpers for the OnePress plugins' admin screens.

The package ships its TypeScript source: each plugin's webpack build bundles what it imports.

## Package boundary

`@onepress/admin` holds what the plugins genuinely share: layout primitives, the requests behind shared settings, and helpers. Each plugin composes its own screens and sections from them. It owns the headings, labels, help text, notices and optional panels, and any UI only it needs.

Don't add a plugin's section or copy here to support one plugin. When a shared component helps, give it slots (`children` or props that take React nodes) so the plugin supplies and arranges the content.

The hooks don't show notices: their actions resolve with the result and reject with the request's error, so the plugin decides what to say. They take the plugin's slug, which names its REST namespace (`<slug>/v1`) and prefixes its options.

## Translations

The package has no strings of its own. ESLint stops `src` from importing `@wordpress/i18n`.

Each plugin translates its copy with static calls in its own text domain, such as `__( 'API Key', 'onedesign' )`. The calls stay in the plugin's built scripts, so `wp i18n make-pot` puts them in its POT file.

## Contents

- `SettingsCard`: a settings section's card, with `title`, `actions` beside it, an optional `notice` above it, and the body as `children`.
- `ConfirmModal`: a modal that asks to confirm an action, with the question as `children`.
- `useSiteTypeSetting( slug )`: saves the site's type, then reloads the screen.
- `useBooleanSetting( option, initialValue )`: a boolean option saved through `/wp/v2/settings`.
- `useApiKey( slug, initialApiKey )`: the site's API key, and regenerating it.
- `useGoverningSiteConnection( slug, onLoadError )`: a brand site's governing site, and disconnecting from it.
- `useNoticeState()`: a screen's notice and its setter. Each notice gets a new `id`: use it as the `Snackbar`'s `key` to restart its timer. The plugin renders the notice.
- `copyText()`, `getErrorMessage()`, `isValidUrl()`, `withTrailingSlash()`: helpers.
- `normalizeSiteUrlForComparison()`: a site URL to compare with another, like when catching a duplicate brand site. It ignores whitespace, a trailing slash and an `http` or `https` scheme.
- `SiteType`, `NoticeType`, `SetNotice`, `SharedSite`, `GoverningSiteDisconnection`: the types the screens share. `SharedSite` is a brand site as the plugins localize it in `sharedSites`, without its API key.

## Styles

The plugins' stylesheets can `@use` Sass partials from `src/styles`, through the `@onepress/admin/styles/*` export:

```scss
@use '@onepress/admin/styles/snackbar-notices';

#plugin-settings-page {
  @include snackbar-notices.snackbar-notices;
  @include snackbar-notices.notice-colors( 'plugin' );
}
```

- `snackbar-notices.snackbar-notices`: pins the screen's `Snackbar` to the bottom right and keeps a multiline notice's line breaks.
- `snackbar-notices.notice-colors( $prefix )`: colors `.<prefix>-success-notice` and `.<prefix>-error-notice`. The plugin still sets those classes on its notices.
