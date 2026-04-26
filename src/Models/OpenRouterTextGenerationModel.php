<?php

declare(strict_types=1);

namespace Openrouter\Connector\Models;

use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
use WordPress\AiClient\Providers\OpenAiCompatibleImplementation\AbstractOpenAiCompatibleTextGenerationModel;
use Openrouter\Connector\Provider\OpenRouterProvider;

/**
 * Class for an OpenRouter text generation model.
 *
 * OpenRouter provides an OpenAI-compatible API at /api/v1/, so we can use
 * the AbstractOpenAiCompatibleTextGenerationModel base class with minimal changes.
 *
 * @since 0.1.0
 */
class OpenRouterTextGenerationModel extends AbstractOpenAiCompatibleTextGenerationModel {

    /**
     * Create an HTTP request for the OpenRouter API.
     *
     * @since 0.1.0
     *
     * @param HttpMethodEnum $method  HTTP method.
     * @param string         $path    API path.
     * @param array          $headers Request headers.
     * @param mixed          $data    Request data.
     * @return Request HTTP request.
     */
    protected function createRequest( HttpMethodEnum $method, string $path, array $headers = array(), $data = null ): Request {
        // OpenRouter's base URL is already at /api/v1, so paths work directly.
        // The AbstractOpenAiCompatibleTextGenerationModel uses paths like /chat/completions
        // which should resolve to https://openrouter.ai/api/v1/chat/completions.
        return new Request(
            $method,
            OpenRouterProvider::url( $path ),
            $headers,
            $data,
            $this->getRequestOptions()
        );
    }

    /**
     * Wraps the user-supplied JSON schema in OpenAI's structured-output envelope.
     *
     * The base class emits `json_schema` containing the schema directly, but
     * OpenRouter forwards requests to upstream providers (OpenAI/Azure) that
     * require the OpenAI Structured Outputs envelope: `{name, strict, schema}`.
     * Without `name`, Azure rejects the request with HTTP 400
     * `missing_required_parameter: response_format.json_schema.name`.
     *
     * @since 0.1.0
     *
     * @param array<string, mixed>|null $outputSchema The output schema.
     * @return array<string, mixed> The prepared response format parameter.
     */
    protected function prepareResponseFormatParam( ?array $outputSchema ): array {
        if ( ! is_array( $outputSchema ) ) {
            return array( 'type' => 'json_object' );
        }

        // If caller already provided the OpenAI envelope, pass it through unchanged.
        if ( isset( $outputSchema['schema'] ) && is_array( $outputSchema['schema'] ) ) {
            $envelope = $outputSchema;
            if ( ! isset( $envelope['name'] ) || ! is_string( $envelope['name'] ) || '' === $envelope['name'] ) {
                $envelope['name'] = 'response';
            }
            return array(
                'type'        => 'json_schema',
                'json_schema' => $envelope,
            );
        }

        return array(
            'type'        => 'json_schema',
            'json_schema' => array(
                'name'   => 'response',
                'strict' => true,
                'schema' => $outputSchema,
            ),
        );
    }
}