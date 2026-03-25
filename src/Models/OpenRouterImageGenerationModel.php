<?php

declare(strict_types=1);

namespace Openrouter\Connector\Models;

use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
use WordPress\AiClient\Providers\OpenAiCompatibleImplementation\AbstractOpenAiCompatibleImageGenerationModel;
use Openrouter\Connector\Provider\OpenRouterProvider;

/**
 * Class for an OpenRouter image generation model.
 *
 * OpenRouter provides an OpenAI-compatible API at /api/v1/, so we can use
 * the AbstractOpenAiCompatibleImageGenerationModel base class with minimal changes.
 *
 * @since 0.1.0
 */
class OpenRouterImageGenerationModel extends AbstractOpenAiCompatibleImageGenerationModel {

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
        // The AbstractOpenAiCompatibleImageGenerationModel uses paths like /images/generations
        // which should resolve to https://openrouter.ai/api/v1/images/generations.
        return new Request(
            $method,
            OpenRouterProvider::url( $path ),
            $headers,
            $data,
            $this->getRequestOptions()
        );
    }
}