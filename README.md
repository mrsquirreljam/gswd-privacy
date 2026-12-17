# GSWD Privacy

A lightweight cookie consent banner and Privacy Settings dialog for WordPress. Works with any theme or page builder (Bricks, Avada, Divi, Elementor, block themes).

## What it does

- Banner with Accept all, Reject all and Customize. The Customize dialog has Necessary (always active), Analytics and Advertising, each with an expandable list of the cookies it sets, who sets them and how long they last.
- Shows only the categories a site actually uses.
- Loads Google Analytics, Google Ads and the Meta Pixel itself, and only after consent.
- Google Consent Mode v2: every signal starts as denied in the first line of `<head>`, and GA4 measurement IDs are blocked until Analytics is allowed. This holds even if another plugin, such as Site Kit, still places its own Google tag.
- Global Privacy Control is treated as Reject all, with no banner.
- Turning a category off later clears its cookies and reloads the page.
- A shield button, any link to `#privacy-settings`, and the shortcode `[gswd_privacy_settings]` reopen the dialog.
- Other tools can wait for consent:
  - `<script type="text/plain" data-gswd-consent="marketing" src="..."></script>`
  - `<iframe data-gswd-consent="marketing" data-src="https://..."></iframe>`
  - Use `analytics` or `marketing`, then tick "Other analytics tools" or "Other advertising tools" in settings so that category shows.
- Warns in wp-admin when Site Kit places its own Analytics code, or when another cookie banner plugin is active.
- Hidden inside page builder editors. Excluded from SiteGround Optimizer's combine, minify and defer.

## Install

1. Download `gswd-privacy.zip` from the latest release, then Plugins > Add New > Upload Plugin > Activate.
2. Remove any other cookie banner, and any Analytics, Ads or Pixel code placed by the theme or another plugin. With Site Kit: Settings > Connected Services > Analytics > Edit, turn off "Place Google Analytics code".
3. Settings > Privacy (GSWD): add the tracking IDs the site uses, pick the Privacy Policy and Cookie Policy pages, and set the brand color.
4. Add a "Privacy Settings" link with the URL `#privacy-settings` to the footer.
5. Purge any page cache, then check in a private window: the banner shows, no `_ga` cookie until Accept all.

## Updates

Sites check this repository for new releases. To ship one:

1. Raise the version in the plugin header and `GSWD_PRIVACY_VERSION`.
2. Create a release tagged to match (for example `v1.0.1`), with `gswd-privacy.zip` attached and the folder `gswd-privacy/` at the top of the zip.

## License

GPL-2.0-or-later. Includes [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) (MIT).

This plugin handles the mechanics of consent. It is not legal advice, and each site still needs policies that match the tools it runs.
