=== OpenRouter Connector ===
Contributors:      benridane
Tags:              ai, openrouter, connectors, openai-compatible
Tested up to:      7.0
Requires at least: 7.0
Stable tag:        0.1.0
License:           GPL-2.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Connect WordPress to OpenRouter AI models through the Connectors API.

== Description ==

OpenRouter Connector integrates OpenRouter with WordPress 7.0's Connectors API, providing access to hundreds of AI models through a unified API.

Features:

* Registers OpenRouter as an AI provider connector in WordPress 7.0+
* Automatic discovery through the Connectors API
* API key management via Settings > Connectors or fallback settings page
* OpenAI-compatible API for broad compatibility

= Supported Models =

OpenRouter provides access to models from Anthropic, Google, OpenAI, Meta, Mistral, and many others. Visit [openrouter.ai/models](https://openrouter.ai/models) for the full list.

= API Key Settings =

The API key can be configured via:

1. Environment variable: `OPENROUTER_API_KEY`
2. PHP constant: `define( 'OPENROUTER_API_KEY', 'your-key' );`
3. Database setting (via admin UI)

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/openrouter-connector` directory, or install the plugin through the WordPress plugins screen directly.
1. Activate the plugin through the 'Plugins' screen in WordPress
1. Go to Settings > Connectors (or Settings > OpenRouter if Connectors API is not available)
1. Enter your OpenRouter API key

== Frequently Asked Questions ==

= What is OpenRouter? =

OpenRouter is a unified API that provides access to multiple AI models from different providers through a single API. See [openrouter.ai](https://openrouter.ai) for more information.

= Do I need WordPress 7.0? =

This plugin is designed for WordPress 7.0+ which includes the Connectors API. On earlier versions, it provides a fallback settings page but some features may not work.

== Changelog ==

= 0.1.0 =
* Initial release
* OpenRouter connector registration
* Connectors API integration (WordPress 7.0+)
* Fallback settings page for earlier WordPress versions
