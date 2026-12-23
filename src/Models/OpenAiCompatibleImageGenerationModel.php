<?php

declare(strict_types=1);

namespace NojanStudio\OpenAiCompatibleAiConnector\Models;

use NojanStudio\OpenAiCompatibleAiConnector\Connector\OpenAiCompatibleConnector;
use WordPress\AiClient\Messages\DTO\Message;
use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
use WordPress\AiClient\Providers\OpenAiCompatibleImplementation\AbstractOpenAiCompatibleImageGenerationModel;
use WordPress\AiClient\Results\DTO\GenerativeAiResult;

/**
 * Image generation model using the standard Images API (`/images/generations`).
 */
class OpenAiCompatibleImageGenerationModel extends AbstractOpenAiCompatibleImageGenerationModel
{
    /**
     * {@inheritDoc}
     */
    protected function createRequest(
        HttpMethodEnum $method,
        string $path,
        array $headers = [],
        $data = null
    ): Request {
        return new Request(
            $method,
            OpenAiCompatibleConnector::url($path),
            $headers,
            $data,
            $this->getRequestOptions()
        );
    }

    /**
     * {@inheritDoc}
     *
     * GPT image models use `output_format` and always return base64 images, while most
     * other models use `response_format` and reject unknown parameters.
     */
    protected function prepareGenerateImageParams(array $prompt): array
    {
        $params = parent::prepareGenerateImageParams($prompt);

        if ($this->isGptImageModel($params['model'])) {
            unset($params['response_format']);
        } else {
            unset($params['output_format']);
        }

        return $params;
    }

    /**
     * {@inheritDoc}
     */
    public function generateImageResult(array $prompt): GenerativeAiResult
    {
        $httpTransporter = $this->getHttpTransporter();

        $params = $this->prepareGenerateImageParams($prompt);

        $request = $this->createRequest(
            HttpMethodEnum::POST(),
            'images/generations',
            ['Content-Type' => 'application/json'],
            $params
        );

        $request = $this->getRequestAuthentication()->authenticateRequest($request);

        $response = $httpTransporter->send($request);
        $this->throwIfNotSuccessful($response);

        if (isset($params['output_format']) && is_string($params['output_format']) && $params['output_format'] !== '') {
            $expectedMimeType = 'image/' . $params['output_format'];
        } else {
            $configuredMimeType = $this->getConfig()->getOutputMimeType();
            $expectedMimeType = is_string($configuredMimeType) && str_starts_with($configuredMimeType, 'image/')
                ? $configuredMimeType
                : 'image/png';
        }

        return $this->parseResponseToGenerativeAiResult($response, $expectedMimeType);
    }

    /**
     * {@inheritDoc}
     */
    protected function getResultId(array $responseData): string
    {
        if (isset($responseData['id']) && is_string($responseData['id']) && $responseData['id'] !== '') {
            return $responseData['id'];
        }

        // The OpenAI Images API returns a `created` timestamp instead of an `id`.
        return isset($responseData['created']) && is_int($responseData['created'])
            ? 'img-' . $responseData['created']
            : '';
    }

    /**
     * Checks if the given model ID is a GPT image model.
     *
     * @param string $modelId The model ID to check.
     * @return bool
     */
    protected function isGptImageModel(string $modelId): bool
    {
        return str_starts_with($modelId, 'gpt-image-')
            || str_starts_with($modelId, 'chatgpt-image-');
    }
}
