# Skyrocket String replacer

# Skyrocket String Replacer

A DOM-aware WordPress plugin that replaces visible text strings on published pages using plain text or Regular Expressions (Regex), while safely ignoring HTML markup, CSS classes, attributes, and JavaScript. Supports optional CSS class context filtering and provides a clean settings UI under **Settings > Skyrocket String Replacer**.

## Features

* **Safe Text-Only Replacement:** Parses the rendered HTML via `DOMDocument` and `DOMXPath`, targeting `DOMText` (`XML_TEXT_NODE`) nodes inside `<body>` while excluding `<script>`, `<style>`, `<noscript>`, and `<textarea>` elements. HTML tags, attributes, URLs, and CSS classes are never altered.
* **Plain Text & Regex Support:** Toggle **Use Regex** per rule. Supports raw patterns (e.g., `\bColor\b`) as well as delimited patterns with flags (e.g., `/\bcolor\b/i`) and capture groups (`$1`, `$2`, etc.) in the replacement field.
* **Regex Syntax Validation:** Validates regular expressions when saving settings and displays a WordPress admin error notice if a pattern is invalid, preventing broken frontend output.
* **Optional CSS Class Context:** Restrict a replacement rule so it only applies to text inside elements matching a specific CSS class (exact class name match, without needing a leading dot).
* **Dynamic Settings UI:** Add and remove replacement rules dynamically from **Settings > Skyrocket String Replacer** (`manage_options` capability required).

## Installation

1. Create a folder named `skyrocket-string-replacer` inside `/wp-content/plugins/`.
2. Place `skyrocket-string-replacer.php` inside `/wp-content/plugins/skyrocket-string-replacer/`.
3. Log in to **WordPress Admin > Plugins** and activate **Skyrocket String Replacer**.

## Configuration & Usage

1. Navigate to **Settings > Skyrocket String Replacer**.
2. Click **+ Add Replacement Rule** to add a row:
* **Find (String or Regex):** The text or regular expression pattern to search for.
* **Replace With:** The replacement text (supports regex backreferences when **Use Regex** is checked).
* **CSS Class Context (Optional):** Enter a single class name (e.g., `entry-content` or `product-title`) to limit replacements to text inside elements with that class. Omit the leading `.`.
* **Use Regex:** Check to evaluate **Find** as a regular expression.


3. Click **Save Replacement Rules**.

### Examples

| Find | Replace With | CSS Class Context | Use Regex | Behavior |
| --- | --- | --- | --- | --- |
| `Colour` | `Color` | *(blank)* | No | Replaces `Colour` with `Color` in visible body text across the page. |
| `\b\d{4}\b` | `2026` | `copyright` | Yes | Replaces 4-digit years inside elements with the `copyright` class. |
| `/sale ends (.*)/i` | `Offer closes $1` | `promo-banner` | Yes | Case-insensitive match with capture group inside `.promo-banner`. |

## How It Works

* **Output Buffering:** On frontend HTML requests (excluding `admin`, AJAX, REST API, feeds, and cron), the plugin starts an output buffer on `template_redirect` (priority `999`).
* **DOM & XPath Filtering:** `DOMDocument` loads the HTML in UTF-8 mode and queries text nodes via `DOMXPath`. Only `DOMText` (`XML_TEXT_NODE`) instances are modified, avoiding read-only/non-text nodes and keeping markup intact.

## Requirements & Compatibility

* **WordPress:** Tested with modern WordPress versions (requires `manage_options` access to configure).
* **PHP:** Requires PHP 7.4+ (8.x recommended) with `ext-dom` and `libxml` enabled.
* **Caching Note:** Because replacements run on rendered HTML output, clear any page or full-site cache after updating or removing rules.

## License

GPL-2.0+

## Building a release

The plugin uses [Skyrocket Plugin Updater](https://github.com/lavamitts/skyrocket-plugin-updater) as a Composer dependency.

The updater dependency also provides the distribution build script, which prepares the plugin files for release.

After installing the Composer dependencies, run the following command from the plugin root directory:

```bash
./vendor/lavamitts/skyrocket-plugin-updater/tools/build-distribution.sh
```

This builds the release candidate, preparing a distributable version of the plugin without requiring the development dependency structure to be included in the release.

The resulting distribution package is intended for installation through the standard WordPress plugin installation process.

## Licence

See the repository for licensing information.