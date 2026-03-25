<?php

declare(strict_types=1);

namespace Openrouter\Connector\Provider;

use WordPress\AiClient\Providers\ApiBasedImplementation\AbstractApiProvider;
use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;
use WordPress\AiClient\Providers\Contracts\ProviderAvailabilityInterface;
use WordPress\AiClient\Providers\DTO\ProviderMetadata;
use WordPress\AiClient\Providers\Enums\ProviderTypeEnum;
use WordPress\AiClient\Providers\Models\Contracts\ModelInterface;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use Openrouter\Connector\Metadata\OpenRouterModelMetadataDirectory;
use Openrouter\Connector\Models\OpenRouterTextGenerationModel;
use Openrouter\Connector\Models\OpenRouterImageGenerationModel;
use Openrouter\Connector\Models\OpenRouterMultimodalModel;

/**
 * Simple provider availability that always returns available when API key is set.
 *
 * @since 0.1.0
 */
class OpenRouterProviderAvailability implements ProviderAvailabilityInterface {
    private ModelMetadataDirectoryInterface $modelMetadataDirectory;

    public function __construct(ModelMetadataDirectoryInterface $modelMetadataDirectory) {
        $this->modelMetadataDirectory = $modelMetadataDirectory;
    }

    public function isAvailable(): bool {
        return openrouter_has_api_key();
    }

    public function isConfigured(): bool {
        return openrouter_has_api_key();
    }

    public function getModelMetadataDirectory(): ModelMetadataDirectoryInterface {
        return $this->modelMetadataDirectory;
    }
}

/**
 * Class for the OpenRouter provider.
 *
 * @since 0.1.0
 */
class OpenRouterProvider extends AbstractApiProvider
{
    /**
     * Mapping from short model IDs to full OpenRouter API model IDs.
     * This is needed because WordPress AI expects model IDs without provider prefix.
     *
     * @var array<string, string>
     */
    private static $modelIdMap = array(
        'gemini-2.5-flash-image' => 'google/gemini-2.5-flash-image',
        'gemini-3.1-flash-image-preview' => 'google/gemini-3.1-flash-image-preview',
    );

    /**
     * {@inheritDoc}
     *
     * @since 0.1.0
     */
    protected static function baseUrl(): string
    {
        return 'https://openrouter.ai/api/v1';
    }

    /**
     * Get the full OpenRouter API model ID from the internal model ID.
     *
     * @since 0.1.0
     *
     * @param string $modelId The internal model ID.
     * @return string The full OpenRouter API model ID.
     */
    public static function getFullModelId(string $modelId): string
    {
        if (isset(self::$modelIdMap[$modelId])) {
            return self::$modelIdMap[$modelId];
        }
        return $modelId;
    }

    /**
     * {@inheritDoc}
     *
     * @since 0.1.0
     */
    protected static function createModel(
        ModelMetadata $modelMetadata,
        ProviderMetadata $providerMetadata
    ): ModelInterface {
        $capabilities = $modelMetadata->getSupportedCapabilities();

        // Check if model supports both text and image generation (multimodal)
        $hasTextGeneration = false;
        $hasImageGeneration = false;
        foreach ($capabilities as $capability) {
            if ($capability->isTextGeneration()) {
                $hasTextGeneration = true;
            }
            if ($capability->isImageGeneration()) {
                $hasImageGeneration = true;
            }
        }

        // Multimodal model: supports both text and image generation
        if ($hasTextGeneration && $hasImageGeneration) {
            return new OpenRouterMultimodalModel($modelMetadata, $providerMetadata);
        }

        // Text generation only
        if ($hasTextGeneration) {
            return new OpenRouterTextGenerationModel($modelMetadata, $providerMetadata);
        }

        // Image generation only
        if ($hasImageGeneration) {
            return new OpenRouterImageGenerationModel($modelMetadata, $providerMetadata);
        }

        throw new \RuntimeException(
            'Unsupported model capabilities: ' . esc_html(implode(', ', $capabilities))
        );
    }

    /**
     * {@inheritDoc}
     *
     * @since 0.1.0
     */
    protected static function createProviderMetadata(): ProviderMetadata
    {
        return new ProviderMetadata(
            'openrouter',
            'OpenRouter',
            ProviderTypeEnum::cloud(),
            'https://openrouter.ai/keys',
            \WordPress\AiClient\Providers\Http\Enums\RequestAuthenticationMethod::apiKey(),
            __('Access hundreds of AI models through a unified API.', 'openrouter-connector'),
            plugin_dir_path(__FILE__) . '../../assets/openrouter.svg'
        );
    }

    /**
     * {@inheritDoc}
     *
     * @since 0.1.0
     */
    protected static function createProviderAvailability(): ProviderAvailabilityInterface
    {
        // Use simple availability check that returns true when API key is configured
        return new OpenRouterProviderAvailability(
            static::modelMetadataDirectory()
        );
    }

    /**
     * {@inheritDoc}
     *
     * @since 0.1.0
     */
    protected static function createModelMetadataDirectory(): ModelMetadataDirectoryInterface
    {
        return new OpenRouterModelMetadataDirectory();
    }
}
