<?php

declare(strict_types=1);

namespace NojanStudio\OpenAiCompatibleAiConnector\Metadata;

use NojanStudio\OpenAiCompatibleAiConnector\Connector\OpenAiCompatibleConnector;
use NojanStudio\OpenAiCompatibleAiConnector\Settings\Settings;
use WordPress\AiClient\Files\Enums\FileTypeEnum;
use WordPress\AiClient\Files\Enums\MediaOrientationEnum;
use WordPress\AiClient\Messages\Enums\ModalityEnum;
use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\DTO\Response;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
use WordPress\AiClient\Providers\Http\Exception\ResponseException;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use WordPress\AiClient\Providers\Models\DTO\SupportedOption;
use WordPress\AiClient\Providers\Models\EmbeddingGeneration\Contracts\EmbeddingGenerationModelInterface;
use WordPress\AiClient\Providers\Models\Enums\CapabilityEnum;
use WordPress\AiClient\Providers\Models\Enums\OptionEnum;
use WordPress\AiClient\Providers\OpenAiCompatibleImplementation\AbstractOpenAiCompatibleModelMetadataDirectory;

/**
 * Model metadata directory for OpenAI-compatible APIs.
 *
 * OpenAI-compatible APIs do not return model capabilities, so capabilities are
 * inferred from common model ID naming conventions. Unrecognized model IDs are
 * treated as text generation models, since that is the common case for chat models.
 */
class OpenAiCompatibleModelMetadataDirectory extends AbstractOpenAiCompatibleModelMetadataDirectory
{
    /**
     * Connector name used in error messages.
     *
     * @var string
     */
    private const CONNECTOR_NAME = 'OpenAI Compatible API';

    /**
     * {@inheritDoc}
     */
    protected function createRequest(HttpMethodEnum $method, string $path, array $headers = [], $data = null): Request
    {
        return new Request(
            $method,
            OpenAiCompatibleConnector::url($path),
            $headers,
            $data
        );
    }

    /**
     * {@inheritDoc}
     *
     * Models are classified from their ID without requiring a live `GET /models` request,
     * so arbitrary model IDs accepted by the configured endpoint can be used directly.
     */
    protected function createModelMetadataForExplicitModelIds(array $modelIds): array
    {
        $metadataMap = [];
        foreach ($modelIds as $modelId) {
            if (!is_string($modelId) || $modelId === '') {
                continue;
            }

            $metadata = $this->createModelMetadata($modelId);
            if ($metadata !== null) {
                $metadataMap[$modelId] = $metadata;
            }
        }

        return $metadataMap;
    }

    /**
     * {@inheritDoc}
     */
    protected function parseResponseToModelMetadataList(Response $response): array
    {
        /** @var array<string, mixed>|null $responseData */
        $responseData = $response->getData();
        if (!is_array($responseData)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            throw ResponseException::fromMissingData(self::CONNECTOR_NAME, 'data');
        }

        $rawModels = null;
        if (isset($responseData['data']) && is_array($responseData['data'])) {
            $rawModels = $responseData['data'];
        } elseif (isset($responseData['models']) && is_array($responseData['models'])) {
            $rawModels = $responseData['models'];
        }

        if ($rawModels === null) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            throw ResponseException::fromMissingData(self::CONNECTOR_NAME, 'data');
        }

        $modelIds = [];
        foreach ($rawModels as $modelData) {
            $modelId = '';
            if (is_string($modelData)) {
                $modelId = $modelData;
            } elseif (is_array($modelData) && isset($modelData['id']) && is_string($modelData['id'])) {
                $modelId = $modelData['id'];
            }

            $modelId = trim($modelId);
            if ($modelId !== '') {
                $modelIds[$modelId] = true;
            }
        }

        $models = [];
        foreach (array_keys($modelIds) as $modelId) {
            $metadata = $this->createModelMetadata((string) $modelId);
            if ($metadata !== null) {
                $models[] = $metadata;
            }
        }

        usort($models, [$this, 'modelSortCallback']);

        return $models;
    }

    /**
     * {@inheritDoc}
     *
     * The model catalog depends on the configured base URL, so the cache key
     * includes a hash of the base URL to avoid serving models from a previous endpoint.
     */
    protected function getBaseCacheKey(): string
    {
        $baseUrl = Settings::getBaseUrl();

        return parent::getBaseCacheKey()
            . '_base_'
            . substr(hash('sha256', $baseUrl !== '' ? $baseUrl : 'unconfigured'), 0, 16);
    }

    /**
     * Creates model metadata for a single model ID.
     *
     * @param string $modelId The model ID.
     * @return ModelMetadata|null Model metadata, or null if the model type is unsupported.
     */
    private function createModelMetadata(string $modelId): ?ModelMetadata
    {
        $normalizedId = strtolower($modelId);
        $sets = $this->getOptionSets();

        if (
            preg_match('/(^|[-_\/])tts([-_.\/]|$)|text[-_]to[-_]speech/', $normalizedId) === 1
        ) {
            return new ModelMetadata(
                $modelId,
                $modelId,
                $sets['ttsCapabilities'],
                $sets['ttsOptions']
            );
        }

        if (
            str_contains($normalizedId, 'whisper') ||
            str_contains($normalizedId, 'transcribe') ||
            str_contains($normalizedId, 'moderation') ||
            str_contains($normalizedId, 'realtime') ||
            str_contains($normalizedId, 'rerank')
        ) {
            return null;
        }

        if (str_contains($normalizedId, 'embed')) {
            if (!$sets['supportsEmbedding']) {
                return null;
            }

            return new ModelMetadata(
                $modelId,
                $modelId,
                $sets['embeddingCapabilities'],
                $sets['embeddingOptions']
            );
        }

        if (self::isImageModelId($normalizedId)) {
            return new ModelMetadata(
                $modelId,
                $modelId,
                $sets['imageCapabilities'],
                $sets['imageOptions']
            );
        }

        return new ModelMetadata(
            $modelId,
            $modelId,
            $sets['textCapabilities'],
            self::supportsImageInput($normalizedId) ? $sets['textVisionOptions'] : $sets['textOptions']
        );
    }

    /**
     * Builds the capability and option sets used for model metadata.
     *
     * @return array<string, mixed>
     */
    private function getOptionSets(): array
    {
        static $sets = null;
        if ($sets !== null) {
            return $sets;
        }

        $textCapabilities = [
            CapabilityEnum::textGeneration(),
            CapabilityEnum::chatHistory(),
        ];

        $textOptions = [
            new SupportedOption(OptionEnum::systemInstruction()),
            new SupportedOption(OptionEnum::candidateCount()),
            new SupportedOption(OptionEnum::maxTokens()),
            new SupportedOption(OptionEnum::temperature()),
            new SupportedOption(OptionEnum::topP()),
            new SupportedOption(OptionEnum::stopSequences()),
            new SupportedOption(OptionEnum::presencePenalty()),
            new SupportedOption(OptionEnum::frequencyPenalty()),
            new SupportedOption(OptionEnum::logprobs()),
            new SupportedOption(OptionEnum::topLogprobs()),
            new SupportedOption(OptionEnum::outputMimeType(), ['text/plain', 'application/json']),
            new SupportedOption(OptionEnum::outputSchema()),
            new SupportedOption(OptionEnum::functionDeclarations()),
            new SupportedOption(OptionEnum::customOptions()),
            new SupportedOption(OptionEnum::inputModalities(), [[ModalityEnum::text()]]),
            new SupportedOption(OptionEnum::outputModalities(), [[ModalityEnum::text()]]),
        ];

        $textVisionOptions = [
            new SupportedOption(OptionEnum::systemInstruction()),
            new SupportedOption(OptionEnum::candidateCount()),
            new SupportedOption(OptionEnum::maxTokens()),
            new SupportedOption(OptionEnum::temperature()),
            new SupportedOption(OptionEnum::topP()),
            new SupportedOption(OptionEnum::stopSequences()),
            new SupportedOption(OptionEnum::presencePenalty()),
            new SupportedOption(OptionEnum::frequencyPenalty()),
            new SupportedOption(OptionEnum::logprobs()),
            new SupportedOption(OptionEnum::topLogprobs()),
            new SupportedOption(OptionEnum::outputMimeType(), ['text/plain', 'application/json']),
            new SupportedOption(OptionEnum::outputSchema()),
            new SupportedOption(OptionEnum::functionDeclarations()),
            new SupportedOption(OptionEnum::customOptions()),
            new SupportedOption(
                OptionEnum::inputModalities(),
                [
                    [ModalityEnum::text()],
                    [ModalityEnum::text(), ModalityEnum::image()],
                ]
            ),
            new SupportedOption(OptionEnum::outputModalities(), [[ModalityEnum::text()]]),
        ];

        $imageCapabilities = [
            CapabilityEnum::imageGeneration(),
        ];
        $imageOptions = [
            new SupportedOption(OptionEnum::inputModalities(), [[ModalityEnum::text()]]),
            new SupportedOption(OptionEnum::outputModalities(), [[ModalityEnum::image()]]),
            new SupportedOption(OptionEnum::candidateCount()),
            new SupportedOption(OptionEnum::outputMimeType(), ['image/png', 'image/jpeg', 'image/webp']),
            new SupportedOption(OptionEnum::outputFileType(), [FileTypeEnum::inline(), FileTypeEnum::remote()]),
            new SupportedOption(
                OptionEnum::outputMediaOrientation(),
                [
                    MediaOrientationEnum::square(),
                    MediaOrientationEnum::landscape(),
                    MediaOrientationEnum::portrait(),
                ]
            ),
            new SupportedOption(OptionEnum::outputMediaAspectRatio(), ['1:1', '3:2', '2:3', '7:4', '4:7']),
            new SupportedOption(OptionEnum::customOptions()),
        ];

        $supportsEmbedding = interface_exists(EmbeddingGenerationModelInterface::class);
        $embeddingCapabilities = [];
        $embeddingOptions = [];
        if ($supportsEmbedding) {
            $embeddingCapabilities = [
                CapabilityEnum::embeddingGeneration(),
            ];
            $embeddingOptions = [
                new SupportedOption(OptionEnum::inputModalities(), [[ModalityEnum::text()]]),
                new SupportedOption(OptionEnum::dimensions()),
                new SupportedOption(OptionEnum::customOptions()),
            ];
        }

        $ttsCapabilities = [
            CapabilityEnum::textToSpeechConversion(),
        ];
        $ttsOptions = [
            new SupportedOption(OptionEnum::inputModalities(), [[ModalityEnum::text()]]),
            new SupportedOption(OptionEnum::outputModalities(), [[ModalityEnum::audio()]]),
            new SupportedOption(
                OptionEnum::outputMimeType(),
                [
                    'audio/mpeg',
                    'audio/ogg',
                    'audio/wav',
                    'audio/flac',
                    'audio/aac',
                ]
            ),
            new SupportedOption(OptionEnum::outputFileType(), [FileTypeEnum::inline()]),
            new SupportedOption(OptionEnum::outputSpeechVoice()),
            new SupportedOption(OptionEnum::customOptions()),
        ];

        $sets = [
            'textCapabilities' => $textCapabilities,
            'textOptions' => $textOptions,
            'textVisionOptions' => $textVisionOptions,
            'imageCapabilities' => $imageCapabilities,
            'imageOptions' => $imageOptions,
            'supportsEmbedding' => $supportsEmbedding,
            'embeddingCapabilities' => $embeddingCapabilities,
            'embeddingOptions' => $embeddingOptions,
            'ttsCapabilities' => $ttsCapabilities,
            'ttsOptions' => $ttsOptions,
        ];

        return $sets;
    }

    /**
     * Checks whether a model ID looks like an image generation model.
     *
     * @param string $modelId The lowercased model ID.
     * @return bool
     */
    private static function isImageModelId(string $modelId): bool
    {
        return preg_match(
            '/(?:^|[-_\/.])(?:dall-e|gpt-image|chatgpt-image|imagen|flux|stable-diffusion|sdxl|sd3|ideogram|recraft|midjourney|kandinsky|cogview|wanx|image)(?:[-_.\/\d]|$)/',
            $modelId
        ) === 1;
    }

    /**
     * Checks whether a text model ID looks like a model that accepts image input.
     *
     * This only affects model metadata and automatic model selection; vision-capable
     * models can always be requested explicitly by ID.
     *
     * @param string $modelId The lowercased model ID.
     * @return bool
     */
    private static function supportsImageInput(string $modelId): bool
    {
        return preg_match(
            '/(?:^|[-_\/.])(?:vl|vision|llava|pixtral|internvl|minicpm-v|moondream)(?:[-_.\/]|$)|gpt-4o|gpt-4\.1|gpt-4-turbo|gpt-5|chatgpt-4o|(?:^|[-_\/.])o[134](?:[-_.\/]|$)|claude|gemini|gemma-?3|llama-?3\.[2-9]|llama-?4|qwen.*vl|glm-4(?:\.\d+)?v|phi-?[34][a-z0-9-]*vision/',
            $modelId
        ) === 1;
    }

    /**
     * Callback function for sorting models by ID, to be used with `usort()`.
     *
     * @param ModelMetadata $a First model.
     * @param ModelMetadata $b Second model.
     * @return int Comparison result.
     */
    protected function modelSortCallback(ModelMetadata $a, ModelMetadata $b): int
    {
        $aId = $a->getId();
        $bId = $b->getId();

        // Prefer stable models over preview, beta, or experimental variants.
        $aUnstable = (bool) preg_match('/(?:^|[-_.])(preview|beta|alpha|experimental|exp)(?:[-_.]|$)/i', $aId);
        $bUnstable = (bool) preg_match('/(?:^|[-_.])(preview|beta|alpha|experimental|exp)(?:[-_.]|$)/i', $bId);
        if ($aUnstable && !$bUnstable) {
            return 1;
        }
        if ($bUnstable && !$aUnstable) {
            return -1;
        }

        return strnatcasecmp($aId, $bId);
    }
}
