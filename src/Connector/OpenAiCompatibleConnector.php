<?php

declare(strict_types=1);

namespace NojanStudio\OpenAiCompatibleAiConnector\Connector;

use NojanStudio\OpenAiCompatibleAiConnector\Admin\SettingsPage;
use NojanStudio\OpenAiCompatibleAiConnector\Metadata\OpenAiCompatibleModelMetadataDirectory;
use NojanStudio\OpenAiCompatibleAiConnector\Models\OpenAiCompatibleEmbeddingGenerationModel;
use NojanStudio\OpenAiCompatibleAiConnector\Models\OpenAiCompatibleImageGenerationModel;
use NojanStudio\OpenAiCompatibleAiConnector\Models\OpenAiCompatibleTextGenerationModel;
use NojanStudio\OpenAiCompatibleAiConnector\Models\OpenAiCompatibleTextToSpeechConversionModel;
use NojanStudio\OpenAiCompatibleAiConnector\Settings\Settings;
use WordPress\AiClient\AiClient;
use WordPress\AiClient\Common\Exception\RuntimeException;
use WordPress\AiClient\Providers\ApiBasedImplementation\AbstractApiProvider;
use WordPress\AiClient\Providers\ApiBasedImplementation\ListModelsApiBasedProviderAvailability;
use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;
use WordPress\AiClient\Providers\Contracts\ProviderAvailabilityInterface;
use WordPress\AiClient\Providers\DTO\ProviderMetadata;
use WordPress\AiClient\Providers\Enums\ProviderTypeEnum;
use WordPress\AiClient\Providers\Http\Enums\RequestAuthenticationMethod;
use WordPress\AiClient\Providers\Models\Contracts\ModelInterface;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use WordPress\AiClient\Providers\Models\EmbeddingGeneration\Contracts\EmbeddingGenerationModelInterface;

/**
 * AI Connector for any OpenAI-compatible API.
 */
class OpenAiCompatibleConnector extends AbstractApiProvider
{
    public const CONNECTOR_ID = 'openai-compatible';

    /**
     * {@inheritDoc}
     *
     * @throws RuntimeException If the base URL is not configured.
     */
    protected static function baseUrl(): string
    {
        $baseUrl = Settings::getBaseUrl();
        if ($baseUrl === '') {
            throw new RuntimeException(
                'The OpenAI Compatible API base URL is not configured. '
                . 'Set it under Settings > OpenAI Compatible API.'
            );
        }

        return $baseUrl;
    }

    /**
     * {@inheritDoc}
     */
    protected static function createModel(
        ModelMetadata $modelMetadata,
        ProviderMetadata $providerMetadata
    ): ModelInterface {
        $capabilities = $modelMetadata->getSupportedCapabilities();
        foreach ($capabilities as $capability) {
            if ($capability->isTextGeneration()) {
                return new OpenAiCompatibleTextGenerationModel($modelMetadata, $providerMetadata);
            }
            if ($capability->isImageGeneration()) {
                return new OpenAiCompatibleImageGenerationModel($modelMetadata, $providerMetadata);
            }
            // Embedding generation support was added in AI Client 1.4.0.
            if (
                $capability->isEmbeddingGeneration() &&
                interface_exists(EmbeddingGenerationModelInterface::class)
            ) {
                return new OpenAiCompatibleEmbeddingGenerationModel($modelMetadata, $providerMetadata);
            }
            if ($capability->isTextToSpeechConversion()) {
                return new OpenAiCompatibleTextToSpeechConversionModel($modelMetadata, $providerMetadata);
            }
        }

        throw new RuntimeException(
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            'Unsupported model capabilities: ' . implode(', ', $capabilities)
        );
    }

    /**
     * {@inheritDoc}
     */
    protected static function createProviderMetadata(): ProviderMetadata
    {
        $name = function_exists('__')
            ? __('OpenAI Compatible API', 'ai-connector-for-openai-compatible-api')
            : 'OpenAI Compatible API';

        $settingsUrl = function_exists('admin_url')
            ? admin_url('options-general.php?page=' . SettingsPage::PAGE_SLUG)
            : '';
        if (!is_string($settingsUrl) || $settingsUrl === '') {
            $settingsUrl = 'https://platform.openai.com/docs/api-reference';
        }

        $providerMetadataArgs = [
            self::CONNECTOR_ID,
            $name,
            ProviderTypeEnum::cloud(),
            $settingsUrl,
            RequestAuthenticationMethod::apiKey(),
        ];

        // The description argument was added to the AI Client in version 1.2.0.
        if (version_compare(AiClient::VERSION, '1.2.0', '>=')) {
            $description = 'Text, image, embedding and speech generation with any OpenAI-compatible API.';
            if (function_exists('__')) {
                $description = __('Text, image, embedding and speech generation with any OpenAI-compatible API.', 'ai-connector-for-openai-compatible-api');
            }
            $providerMetadataArgs[] = $description;
        }

        // The logoPath argument was added to the AI Client in version 1.3.0.
        if (version_compare(AiClient::VERSION, '1.3.0', '>=')) {
            $pluginDir = dirname(__DIR__, 2);
            if (defined('AI_CONNECTOR_FOR_OPENAI_COMPATIBLE_API_PLUGIN_DIR')) {
                $definedPluginDir = constant('AI_CONNECTOR_FOR_OPENAI_COMPATIBLE_API_PLUGIN_DIR');
                if (is_string($definedPluginDir)) {
                    $pluginDir = $definedPluginDir;
                }
            }
            $providerMetadataArgs[] = $pluginDir . '/assets/images/openai-compatible.svg';
        }

        return new ProviderMetadata(...$providerMetadataArgs);
    }

    /**
     * {@inheritDoc}
     */
    protected static function createProviderAvailability(): ProviderAvailabilityInterface
    {
        // Check valid API access by attempting to list models.
        return new ListModelsApiBasedProviderAvailability(
            static::modelMetadataDirectory()
        );
    }

    /**
     * {@inheritDoc}
     */
    protected static function createModelMetadataDirectory(): ModelMetadataDirectoryInterface
    {
        return new OpenAiCompatibleModelMetadataDirectory();
    }
}
