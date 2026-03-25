<?php
/**
 * Plugin Name:       OpenRouter Connector
 * Description:       Connect WordPress to OpenRouter AI models through the Connectors API
 * Version:           0.1.0
 * Requires at least: 7.0
 * Requires PHP:      7.4
 * Author:            benridane
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       openrouter-connector
 *
 * @package Openrouter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'OPENROUTER_CONNECTOR_VERSION', '0.1.0' );
define( 'OPENROUTER_CONNECTOR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'OPENROUTER_CONNECTOR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Load the OpenRouter Provider autoloader
require_once OPENROUTER_CONNECTOR_PLUGIN_DIR . 'src/autoload.php';

/**
 * Registers the OpenRouter provider with the AI Client.
 *
 * @since 0.1.0
 */
function openrouter_register_provider(): void {
	// Only register if AiClient is available
	if ( ! class_exists( 'WordPress\\AiClient\\AiClient' ) ) {
		return;
	}

	$registry = WordPress\AiClient\AiClient::defaultRegistry();
	$provider_class = 'Openrouter\\Connector\\Provider\\OpenRouterProvider';

	// Check if already registered
	if ( $registry->hasProvider( $provider_class ) ) {
		return;
	}

	$registry->registerProvider( $provider_class );

	// Set authentication with API key.
	$api_key = openrouter_get_api_key();

	if ( ! empty( $api_key ) ) {
		$auth = new \WordPress\AiClient\Providers\Http\DTO\ApiKeyRequestAuthentication( $api_key );
		$registry->setProviderRequestAuthentication( 'openrouter', $auth );
	}
}
add_action( 'init', 'openrouter_register_provider', 5 );

/**
 * Filters the connector script module data.
 * Currently not modifying plugin data as the UI uses REST API for plugin status.
 *
 * @since 0.1.0
 *
 * @param array $data Script module data.
 * @return array Modified data.
 */
function openrouter_filter_connector_script_data( $data ) {
	if ( ! isset( $data['connectors']['openrouter'] ) ) {
		return $data;
	}

	// Note: The UI uses REST API /wp/v2/plugins to check installation status,
	// not this script module data. The plugin.slug causes the UI to show
	// "Install" button if the slug is not found in WordPress.org registry.
	// To avoid confusion, we don't add plugin.slug here.

	return $data;
}
add_filter( 'script_module_data_options-connectors-wp-admin', 'openrouter_filter_connector_script_data' );

/**
 * Gets the OpenRouter API key from various sources.
 *
 * Priority: Environment variable > PHP constant > Database option.
 *
 * @since 0.1.0
 *
 * @return string|null The API key or null if not set.
 */
function openrouter_get_api_key() {
	// Environment variable: OPENROUTER_API_KEY
	$key = getenv( 'OPENROUTER_API_KEY' );
	if ( ! empty( $key ) ) {
		return $key;
	}

	// PHP constant
	if ( defined( 'OPENROUTER_API_KEY' ) ) {
		return OPENROUTER_API_KEY;
	}

	// Database option
	return get_option( 'connectors_ai_openrouter_api_key', null );
}

/**
 * Checks if OpenRouter API key is configured.
 *
 * @since 0.1.0
 *
 * @return bool True if API key is set, false otherwise.
 */
function openrouter_has_api_key() {
	return ! empty( openrouter_get_api_key() );
}

/**
 * Adds the OpenRouter settings link to the plugin action links.
 *
 * @since 0.1.0
 *
 * @param array $links Existing action links.
 * @return array Modified action links.
 */
function openrouter_plugin_action_links( $links ) {
	$settings_url = admin_url( 'options-general.php?page=openrouter-connector' );
	if ( ! function_exists( 'wp_get_connectors' ) || ! wp_is_connector_registered( 'openrouter' ) ) {
		$settings_link = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( $settings_url ),
			esc_html__( 'Settings', 'openrouter-connector' )
		);
		array_unshift( $links, $settings_link );
	}
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'openrouter_plugin_action_links' );

/**
 * Initializes the fallback settings page when Connectors API is not available.
 *
 * @since 0.1.0
 */
function openrouter_init_settings_page() {
	// Only add settings page if Connectors API is not available
	if ( function_exists( 'wp_get_connectors' ) && wp_is_connector_registered( 'openrouter' ) ) {
		return;
	}

	add_options_page(
		__( 'OpenRouter', 'openrouter-connector' ),
		__( 'OpenRouter', 'openrouter-connector' ),
		'manage_options',
		'openrouter-connector',
		'openrouter_render_settings_page'
	);
}
add_action( 'admin_menu', 'openrouter_init_settings_page' );

/**
 * Renders the OpenRouter settings page.
 *
 * @since 0.1.0
 */
function openrouter_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$api_key = openrouter_get_api_key();
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

		<?php if ( function_exists( 'wp_get_connectors' ) && wp_is_connector_registered( 'openrouter' ) ) : ?>
			<p>
				<?php
				printf(
					/* translators: %s: Link to the Connectors settings page. */
					esc_html__( 'OpenRouter is registered as a connector. Manage it from the %s page.', 'openrouter-connector' ),
					sprintf(
						'<a href="%s">%s</a>',
						esc_url( admin_url( 'options-connectors.php' ) ),
						esc_html__( 'Connectors', 'openrouter-connector' )
					)
				);
				?>
			</p>
		<?php else : ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'openrouter_connector_options' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="openrouter_api_key"><?php esc_html_e( 'API Key', 'openrouter-connector' ); ?></label>
						</th>
						<td>
							<input
								type="password"
								id="openrouter_api_key"
								name="connectors_ai_openrouter_api_key"
								value="<?php echo esc_attr( $api_key ); ?>"
								class="regular-text"
								placeholder="<?php esc_attr_e( 'sk-or-...', 'openrouter-connector' ); ?>"
							/>
							<p class="description">
								<?php
								printf(
									/* translators: %s: Link to get an API key. */
									esc_html__( 'Get your API key from %s.', 'openrouter-connector' ),
									sprintf(
										'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
										esc_url( 'https://openrouter.ai/keys' ),
										esc_html__( 'OpenRouter Keys', 'openrouter-connector' )
									)
								);
								?>
							</p>
							<p class="description">
								<?php esc_html_e( 'You can also set the API key via the OPENROUTER_API_KEY environment variable or the OPENROUTER_API_KEY PHP constant.', 'openrouter-connector' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>

		<?php endif; ?>
	</div>
	<?php
}

/**
 * Registers the settings for the settings API.
 *
 * @since 0.1.0
 */
function openrouter_register_settings() {
	// Only register settings if Connectors API is not handling it
	if ( function_exists( 'wp_get_connectors' ) && wp_is_connector_registered( 'openrouter' ) ) {
		return;
	}

	register_setting(
		'openrouter_connector_options',
		'connectors_ai_openrouter_api_key',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => '',
		)
	);
}
add_action( 'admin_init', 'openrouter_register_settings' );

/**
 * Adds OpenRouter models to the preferred models for text generation.
 *
 * This allows the Connectors API to use OpenRouter as a provider for
 * text generation tasks like summarization.
 *
 * @since 0.1.0
 *
 * @param array<int, array{string, string}> $preferred_models The preferred models.
 * @return array<int, array{string, string}> Modified preferred models.
 */
function openrouter_add_preferred_models_for_text_generation( $preferred_models ) {
	// Only add if OpenRouter API key is configured
	if ( ! openrouter_has_api_key() ) {
		return $preferred_models;
	}

	// Add OpenRouter models to the beginning of the list (highest priority)
	$openrouter_models = array(
		array( 'openrouter', 'openai/gpt-4o' ),
		array( 'openrouter', 'openai/gpt-4o-mini' ),
		array( 'openrouter', 'anthropic/claude-3.5-sonnet' ),
		array( 'openrouter', 'google/gemini-2.0-flash' ),
		array( 'openrouter', 'meta-llama/llama-3-8b-instruct' ),
		array( 'openrouter', 'mistralai/mistral-7b-instruct' ),
	);

	return array_merge( $openrouter_models, $preferred_models );
}
add_filter( 'ai_experiments_preferred_models_for_text_generation', 'openrouter_add_preferred_models_for_text_generation' );

/**
 * Adds OpenRouter models to the preferred models for image generation.
 *
 * @since 0.1.0
 *
 * @param array<int, array{string, string}> $preferred_models The preferred models.
 * @return array<int, array{string, string}> Modified preferred models.
 */
function openrouter_add_preferred_models_for_image_generation( $preferred_models ) {
	// Only add if OpenRouter API key is configured
	if ( ! openrouter_has_api_key() ) {
		return $preferred_models;
	}

	// Add OpenRouter vision models for image generation
	// Note: Using full model IDs for WordPress compatibility
	$openrouter_models = array(
		array( 'openrouter', 'gemini-2.5-flash-image' ),
		array( 'openrouter', 'gemini-3.1-flash-image-preview' ),
	);

	return array_merge( $openrouter_models, $preferred_models );
}
add_filter( 'wpai_preferred_image_models', 'openrouter_add_preferred_models_for_image_generation' );

