<?php

declare(strict_types=1);

namespace Openrouter\Connector\Authentication;

use WordPress\AiClient\Providers\Http\Contracts\RequestAuthenticationInterface;
use WordPress\AiClient\Providers\Http\DTO\Request;

/**
 * Class for HTTP requests that require OpenRouter API key authentication.
 *
 * This handles authentication for OpenRouter API requests including:
 * - Bearer token authentication
 * - Optional HTTP-Referer header for attribution
 * - Optional X-Title header for attribution
 *
 * @since 0.1.0
 */
class OpenRouterRequestAuthentication implements RequestAuthenticationInterface {

    /**
     * The API key for authentication.
     *
     * @var string
     */
    private string $api_key;

    /**
     * The site URL for HTTP-Referer header (optional).
     *
     * @var string|null
     */
    private ?string $site_url;

    /**
     * The site name for X-Title header (optional).
     *
     * @var string|null
     */
    private ?string $site_name;

    /**
     * Constructor.
     *
     * @since 0.1.0
     *
     * @param string      $api_key   The API key for authentication.
     * @param string|null $site_url  Optional site URL for HTTP-Referer header.
     * @param string|null $site_name Optional site name for X-Title header.
     */
    public function __construct( string $api_key, ?string $site_url = null, ?string $site_name = null ) {
        $this->api_key   = $api_key;
        $this->site_url  = $site_url;
        $this->site_name = $site_name;
    }

    /**
     * Authenticates an HTTP request by adding the API key and optional attribution headers.
     *
     * @since 0.1.0
     *
     * @param Request $request The request to authenticate.
     * @return Request The authenticated request.
     */
    public function authenticateRequest( Request $request ): Request {
        $headers = $request->getHeaders();

        // Add Authorization header with API key.
        $headers['Authorization'] = array( 'Bearer ' . $this->api_key );

        // Add HTTP-Referer header for attribution if provided.
        if ( ! empty( $this->site_url ) ) {
            $headers['HTTP-Referer'] = array( $this->site_url );
        }

        // Add X-Title header for attribution if provided.
        if ( ! empty( $this->site_name ) ) {
            $headers['X-Title'] = array( $this->site_name );
        }

        $data = $request->getData();
        if ( $request->getMethod()->isGet() ) {
            $data = null;
        } elseif ( null === $data ) {
            $data = $request->getBody();
        }

        return new Request(
            $request->getMethod(),
            $request->getUri(),
            $headers,
            $data,
            $request->getOptions()
        );
    }

    /**
     * Get the JSON schema for this authentication method.
     *
     * @since 0.1.0
     *
     * @return array<string, mixed> JSON schema for OpenRouter authentication.
     */
    public static function getJsonSchema(): array {
        return array(
            'type'       => 'object',
            'properties' => array(
                'api_key'   => array(
                    'type'        => 'string',
                    'description' => 'API key for OpenRouter authentication',
                ),
                'site_url'  => array(
                    'type'        => 'string',
                    'description' => 'Site URL for HTTP-Referer attribution header',
                ),
                'site_name' => array(
                    'type'        => 'string',
                    'description' => 'Site name for X-Title attribution header',
                ),
            ),
            'required'   => array( 'api_key' ),
        );
    }
}