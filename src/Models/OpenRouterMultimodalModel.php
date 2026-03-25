<?php

declare(strict_types=1);

namespace Openrouter\Connector\Models;

use WordPress\AiClient\Common\Exception\InvalidArgumentException;
use WordPress\AiClient\Common\Exception\RuntimeException;
use WordPress\AiClient\Files\DTO\File;
use WordPress\AiClient\Messages\DTO\Message;
use WordPress\AiClient\Messages\Enums\MessageRoleEnum;
use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\DTO\Response;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
use WordPress\AiClient\Providers\Http\Exception\ResponseException;
use WordPress\AiClient\Providers\Http\Util\ResponseUtil;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use WordPress\AiClient\Providers\Models\ImageGeneration\Contracts\ImageGenerationModelInterface;
use WordPress\AiClient\Providers\OpenAiCompatibleImplementation\AbstractOpenAiCompatibleTextGenerationModel;
use WordPress\AiClient\Results\DTO\Candidate;
use WordPress\AiClient\Results\DTO\GenerativeAiResult;
use WordPress\AiClient\Results\DTO\TokenUsage;
use WordPress\AiClient\Results\Enums\FinishReasonEnum;
use Openrouter\Connector\Provider\OpenRouterProvider;

/**
 * Class for an OpenRouter multimodal model (text + image generation).
 *
 * This model supports both text generation and image generation via
 * the OpenRouter /chat/completions endpoint with modalities.
 *
 * @since 0.1.0
 */
class OpenRouterMultimodalModel extends AbstractOpenAiCompatibleTextGenerationModel implements ImageGenerationModelInterface {

    /**
     * Generates images from a prompt.
     *
     * Uses the OpenRouter /chat/completions endpoint with modalities: ["image"]
     * to generate images from multimodal models like gemini-2.5-flash-image.
     *
     * @since 0.1.0
     *
     * @param list<Message> $prompt Array of messages containing the image generation prompt.
     * @return GenerativeAiResult Result containing generated images.
     */
    public function generateImageResult(array $prompt): GenerativeAiResult
    {
        $httpTransporter = $this->getHttpTransporter();
        $params = $this->prepareGenerateImageParams($prompt);
        $request = $this->createRequest(
            HttpMethodEnum::POST(),
            'chat/completions',
            ['Content-Type' => 'application/json'],
            $params
        );
        // Add authentication credentials to the request.
        $request = $this->getRequestAuthentication()->authenticateRequest($request);
        // Send and process the request.
        $response = $httpTransporter->send($request);
        $this->throwIfNotSuccessful($response);
        return $this->parseChatResponseToGenerativeAiResult($response);
    }

    /**
     * Creates a request object for the OpenRouter API.
     *
     * @since 0.1.0
     *
     * @param HttpMethodEnum $method  HTTP method.
     * @param string         $path    API path.
     * @param array          $headers Request headers.
     * @param mixed          $data    Request data.
     * @return Request HTTP request.
     */
    protected function createRequest(HttpMethodEnum $method, string $path, array $headers = array(), $data = null): Request {
        return new Request(
            $method,
            OpenRouterProvider::url($path),
            $headers,
            $data,
            $this->getRequestOptions()
        );
    }

    /**
     * Prepares the given prompt and the model configuration into parameters for the API request.
     *
     * @since 0.1.0
     *
     * @param list<Message> $prompt The prompt to generate an image for.
     * @return array<string, mixed> The parameters for the API request.
     */
    protected function prepareGenerateImageParams(array $prompt): array
    {
        $config = $this->getConfig();
        $params = [
            'model' => OpenRouterProvider::getFullModelId($this->metadata()->getId()),
            'messages' => $this->prepareMessagesParam($prompt),
            'modalities' => ['image']
        ];

        $candidateCount = $config->getCandidateCount();
        if ($candidateCount !== null) {
            $params['n'] = $candidateCount;
        }

        $outputMediaOrientation = $config->getOutputMediaOrientation();
        $outputMediaAspectRatio = $config->getOutputMediaAspectRatio();
        if ($outputMediaOrientation !== null || $outputMediaAspectRatio !== null) {
            $params['size'] = $this->prepareSizeParam($outputMediaOrientation, $outputMediaAspectRatio);
        }

        /*
         * Any custom options are added to the parameters as well.
         */
        $customOptions = $config->getCustomOptions();
        foreach ($customOptions as $key => $value) {
            if (isset($params[$key])) {
                throw new InvalidArgumentException(sprintf('The custom option "%s" conflicts with an existing parameter.', esc_html($key)));
            }
            $params[$key] = $value;
        }

        return $params;
    }

    /**
     * Prepares the messages parameter for the chat completions request.
     *
     * @since 0.1.0
     *
     * @param list<Message> $messages The messages to prepare.
     * @return array<string, mixed> The prepared messages parameter.
     */
    protected function prepareMessagesParam(array $messages, ?string $systemInstruction = null): array
    {
        $result = [];

        foreach ($messages as $message) {
            $role = $message->getRole()->value;
            $content = [];

            foreach ($message->getParts() as $part) {
                $text = $part->getText();
                if ($text !== null) {
                    $content[] = ['type' => 'text', 'text' => $text];
                }
            }

            if (!empty($content)) {
                $result[] = ['role' => $role, 'content' => $content];
            }
        }

        return $result;
    }

    /**
     * Prepares the size parameter for the API request.
     *
     * @since 0.1.0
     *
     * @param \WordPress\AiClient\Files\Enums\MediaOrientationEnum|null $orientation The desired media orientation.
     * @param string|null $aspectRatio The desired media aspect ratio.
     * @return string The prepared size parameter.
     */
    protected function prepareSizeParam(?\WordPress\AiClient\Files\Enums\MediaOrientationEnum $orientation, ?string $aspectRatio): string
    {
        if ($aspectRatio !== null) {
            switch ($aspectRatio) {
                case '1:1':
                    return '1024x1024';
                case '3:2':
                    return '1536x1024';
                case '7:4':
                    return '1792x1024';
                case '2:3':
                    return '1024x1536';
                case '4:7':
                    return '1024x1792';
                default:
                    throw new InvalidArgumentException('The aspect ratio "' . esc_html($aspectRatio) . '" is not supported.');
            }
        }

        if ($orientation !== null) {
            if ($orientation->isLandscape()) {
                return '1536x1024';
            }
            if ($orientation->isPortrait()) {
                return '1024x1536';
            }
        }

        return '1024x1024';
    }

    /**
     * Throws an exception if the response is not successful.
     *
     * @since 0.1.0
     *
     * @param Response $response The HTTP response to check.
     * @throws ResponseException If the response is not successful.
     */
    protected function throwIfNotSuccessful(Response $response): void
    {
        ResponseUtil::throwIfNotSuccessful($response);
    }

    /**
     * Parses the chat completions response from the API endpoint to a generative AI result.
     *
     * @since 0.1.0
     *
     * @param Response $response The response from the API endpoint.
     * @return GenerativeAiResult The parsed generative AI result.
     */
    protected function parseChatResponseToGenerativeAiResult(Response $response): GenerativeAiResult
    {
        /** @var array<string, mixed> */
        $responseData = $response->getData();

        if (!isset($responseData['choices']) || !is_array($responseData['choices'])) {
            throw ResponseException::fromMissingData(esc_html($this->providerMetadata()->getName()), 'choices');
        }

        $candidates = [];
        $index = 0;
        foreach ($responseData['choices'] as $choiceData) {
            $candidates[] = $this->parseChatChoiceToCandidate($choiceData, $index);
            $index++;
        }

        $id = isset($responseData['id']) && is_string($responseData['id']) ? $responseData['id'] : '';

        $tokenUsage = new TokenUsage(0, 0, 0);
        if (isset($responseData['usage']) && is_array($responseData['usage'])) {
            $usage = $responseData['usage'];
            $tokenUsage = new TokenUsage(
                $usage['input_tokens'] ?? 0,
                $usage['output_tokens'] ?? 0,
                $usage['total_tokens'] ?? 0
            );
        }

        // Use any other data from the response as provider-specific response metadata.
        $providerMetadata = $responseData;
        unset($providerMetadata['id'], $providerMetadata['choices'], $providerMetadata['usage']);

        return new GenerativeAiResult($id, $candidates, $tokenUsage, $this->providerMetadata(), $this->metadata(), $providerMetadata);
    }

    /**
     * Parses a single chat choice from the API response into a Candidate object.
     *
     * @since 0.1.0
     *
     * @param array<string, mixed> $choiceData The choice data from the API response.
     * @param int $index The index of the choice in the choices array.
     * @return Candidate The parsed candidate.
     * @throws RuntimeException If the choice data is invalid.
     */
    protected function parseChatChoiceToCandidate(array $choiceData, int $index): Candidate
    {
        if (!isset($choiceData['message']) || !is_array($choiceData['message'])) {
            throw ResponseException::fromInvalidData(esc_html($this->providerMetadata()->getName()), esc_html("choices[{$index}]"), 'The choice must contain a message.');
        }

        $messageData = $choiceData['message'];

        // Check for images in the message
        if (!isset($messageData['images']) || !is_array($messageData['images'])) {
            throw ResponseException::fromInvalidData(esc_html($this->providerMetadata()->getName()), esc_html("choices[{$index}].message.images"), 'The message must contain images.');
        }

        // Take the first image
        $imageData = $messageData['images'][0];
        if (!is_array($imageData)) {
            throw ResponseException::fromInvalidData(esc_html($this->providerMetadata()->getName()), esc_html("choices[{$index}].message.images[0]"), 'The image data must be an array.');
        }

        // Determine if it's a URL or base64
        $imageFile = null;
        if (isset($imageData['image_url']['url']) && is_string($imageData['image_url']['url'])) {
            $url = $imageData['image_url']['url'];
            // Check if it's a base64 image or a URL
            if (str_starts_with($url, 'data:')) {
                // It's a base64 data URL
                $imageFile = new File($url, 'image/png');
            } else {
                // It's a remote URL
                $imageFile = new File($url, 'image/png');
            }
        } else {
            throw ResponseException::fromInvalidData(esc_html($this->providerMetadata()->getName()), esc_html("choices[{$index}].message.images[0]"), 'The image must contain a url.');
        }

        $parts = [new \WordPress\AiClient\Messages\DTO\MessagePart($imageFile)];
        $message = new Message(MessageRoleEnum::model(), $parts);

        $finishReason = FinishReasonEnum::stop();
        if (isset($choiceData['finish_reason'])) {
            $fr = $choiceData['finish_reason'];
            if (is_string($fr)) {
                $finishReason = FinishReasonEnum::tryFrom(strtolower($fr)) ?? FinishReasonEnum::stop();
            }
        }

        return new Candidate($message, $finishReason);
    }
}
