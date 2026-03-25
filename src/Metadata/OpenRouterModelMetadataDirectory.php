<?php

declare(strict_types=1);

namespace Openrouter\Connector\Metadata;

use WordPress\AiClient\Common\Exception\InvalidArgumentException;
use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use WordPress\AiClient\Providers\Models\Enums\CapabilityEnum;
use WordPress\AiClient\Providers\Models\Enums\OptionEnum;
use WordPress\AiClient\Messages\Enums\ModalityEnum;
use WordPress\AiClient\Files\Enums\FileTypeEnum;
use WordPress\AiClient\Providers\Models\DTO\SupportedOption;

/**
 * Model metadata directory for OpenRouter.
 *
 * @since 0.1.0
 */
class OpenRouterModelMetadataDirectory implements ModelMetadataDirectoryInterface
{
    /**
     * @var array<string, ModelMetadata> Model metadata cache.
     */
    private array $models;

    public function __construct()
    {
        $this->models = $this->get_default_models();
    }

    /**
     * {@inheritDoc}
     *
     * @since 0.1.0
     */
    public function listModelMetadata(): array
    {
        return array_values($this->models);
    }

    /**
     * {@inheritDoc}
     *
     * @since 0.1.0
     */
    public function hasModelMetadata(string $modelId): bool
    {
        return isset($this->models[$modelId]);
    }

    /**
     * {@inheritDoc}
     *
     * @since 0.1.0
     *
     * @throws InvalidArgumentException If model metadata not found.
     */
    public function getModelMetadata(string $modelId): ModelMetadata
    {
        if (!isset($this->models[$modelId])) {
            throw new InvalidArgumentException(
                sprintf('Model metadata not found for: %s', esc_html($modelId))
            );
        }
        return $this->models[$modelId];
    }

    /**
     * Returns the default models supported by OpenRouter.
     *
     * @return array<string, ModelMetadata>
     */
    private function get_default_models(): array
    {
        // inputModalities and outputModalities expect array of modality combinations
        $textOnlyInput  = array( array( ModalityEnum::text() ) );
        $textOnlyOutput = array( array( ModalityEnum::text() ) );
        $textToImageInput = array( array( ModalityEnum::text() ) );
        $imageOnlyOutput = array( array( ModalityEnum::image() ) );

        return array(
            // Text generation models
            'openai/gpt-4o' => new ModelMetadata(
                'openai/gpt-4o',
                'GPT-4o',
                array( CapabilityEnum::textGeneration() ),
                array(
                    new SupportedOption( OptionEnum::systemInstruction() ),
                    new SupportedOption( OptionEnum::temperature() ),
                    new SupportedOption( OptionEnum::maxTokens() ),
                    new SupportedOption( OptionEnum::topP() ),
                    new SupportedOption( OptionEnum::inputModalities(), $textOnlyInput ),
                    new SupportedOption( OptionEnum::outputModalities(), $textOnlyOutput ),
                )
            ),
            'openai/gpt-4o-mini' => new ModelMetadata(
                'openai/gpt-4o-mini',
                'GPT-4o Mini',
                array( CapabilityEnum::textGeneration() ),
                array(
                    new SupportedOption( OptionEnum::systemInstruction() ),
                    new SupportedOption( OptionEnum::temperature() ),
                    new SupportedOption( OptionEnum::maxTokens() ),
                    new SupportedOption( OptionEnum::topP() ),
                    new SupportedOption( OptionEnum::inputModalities(), $textOnlyInput ),
                    new SupportedOption( OptionEnum::outputModalities(), $textOnlyOutput ),
                )
            ),
            'anthropic/claude-3.5-sonnet' => new ModelMetadata(
                'anthropic/claude-3.5-sonnet',
                'Claude 3.5 Sonnet',
                array( CapabilityEnum::textGeneration() ),
                array(
                    new SupportedOption( OptionEnum::systemInstruction() ),
                    new SupportedOption( OptionEnum::temperature() ),
                    new SupportedOption( OptionEnum::maxTokens() ),
                    new SupportedOption( OptionEnum::topP() ),
                    new SupportedOption( OptionEnum::inputModalities(), $textOnlyInput ),
                    new SupportedOption( OptionEnum::outputModalities(), $textOnlyOutput ),
                )
            ),
            'google/gemini-2.0-flash' => new ModelMetadata(
                'google/gemini-2.0-flash',
                'Gemini 2.0 Flash',
                array( CapabilityEnum::textGeneration() ),
                array(
                    new SupportedOption( OptionEnum::systemInstruction() ),
                    new SupportedOption( OptionEnum::temperature() ),
                    new SupportedOption( OptionEnum::maxTokens() ),
                    new SupportedOption( OptionEnum::topP() ),
                    new SupportedOption( OptionEnum::inputModalities(), $textOnlyInput ),
                    new SupportedOption( OptionEnum::outputModalities(), $textOnlyOutput ),
                )
            ),
            'meta-llama/llama-3-8b-instruct' => new ModelMetadata(
                'meta-llama/llama-3-8b-instruct',
                'Llama 3 8B Instruct',
                array( CapabilityEnum::textGeneration() ),
                array(
                    new SupportedOption( OptionEnum::systemInstruction() ),
                    new SupportedOption( OptionEnum::temperature() ),
                    new SupportedOption( OptionEnum::maxTokens() ),
                    new SupportedOption( OptionEnum::topP() ),
                    new SupportedOption( OptionEnum::inputModalities(), $textOnlyInput ),
                    new SupportedOption( OptionEnum::outputModalities(), $textOnlyOutput ),
                )
            ),
            'mistralai/mistral-7b-instruct' => new ModelMetadata(
                'mistralai/mistral-7b-instruct',
                'Mistral 7B Instruct',
                array( CapabilityEnum::textGeneration() ),
                array(
                    new SupportedOption( OptionEnum::systemInstruction() ),
                    new SupportedOption( OptionEnum::temperature() ),
                    new SupportedOption( OptionEnum::maxTokens() ),
                    new SupportedOption( OptionEnum::topP() ),
                    new SupportedOption( OptionEnum::inputModalities(), $textOnlyInput ),
                    new SupportedOption( OptionEnum::outputModalities(), $textOnlyOutput ),
                )
            ),
            // Vision/Image generation models (multimodal models with image output)
            // Note: Using ID without provider prefix (gemini-2.5-flash-image) for WordPress compatibility
            // The actual API call will use the full ID (google/gemini-2.5-flash-image)
            'gemini-2.5-flash-image' => new ModelMetadata(
                'gemini-2.5-flash-image',
                'Gemini 2.0 Flash Image',
                array( CapabilityEnum::textGeneration(), CapabilityEnum::imageGeneration() ),
                array(
                    new SupportedOption( OptionEnum::systemInstruction() ),
                    new SupportedOption( OptionEnum::temperature() ),
                    new SupportedOption( OptionEnum::maxTokens() ),
                    new SupportedOption( OptionEnum::topP() ),
                    new SupportedOption( OptionEnum::inputModalities(), array( array( ModalityEnum::text() ) ) ),
                    new SupportedOption( OptionEnum::outputModalities(), array( array( ModalityEnum::text() ), array( ModalityEnum::image() ) ) ),
                    new SupportedOption( OptionEnum::outputFileType(), array( FileTypeEnum::inline() ) ),
                )
            ),
            'gemini-3.1-flash-image-preview' => new ModelMetadata(
                'gemini-3.1-flash-image-preview',
                'Gemini 3.1 Flash Image Preview',
                array( CapabilityEnum::textGeneration(), CapabilityEnum::imageGeneration() ),
                array(
                    new SupportedOption( OptionEnum::systemInstruction() ),
                    new SupportedOption( OptionEnum::temperature() ),
                    new SupportedOption( OptionEnum::maxTokens() ),
                    new SupportedOption( OptionEnum::topP() ),
                    new SupportedOption( OptionEnum::inputModalities(), array( array( ModalityEnum::text() ) ) ),
                    new SupportedOption( OptionEnum::outputModalities(), array( array( ModalityEnum::text() ), array( ModalityEnum::image() ) ) ),
                    new SupportedOption( OptionEnum::outputFileType(), array( FileTypeEnum::inline() ) ),
                )
            ),
        );
    }
}
