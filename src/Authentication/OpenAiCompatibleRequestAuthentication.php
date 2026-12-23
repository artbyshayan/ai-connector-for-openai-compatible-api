<?php

declare(strict_types=1);

namespace NojanStudio\OpenAiCompatibleAiConnector\Authentication;

use WordPress\AiClient\Providers\Http\DTO\ApiKeyRequestAuthentication;

/**
 * Request authentication for OpenAI-compatible APIs, carrying both the API key
 * and the base URL the requests must be sent to.
 *
 * Extends ApiKeyRequestAuthentication so the AI Client registry accepts it for
 * connectors using the api_key authentication method.
 */
class OpenAiCompatibleRequestAuthentication extends ApiKeyRequestAuthentication
{
    public const KEY_BASE_URL = 'baseUrl';

    /**
     * The base URL of the OpenAI-compatible API.
     *
     * @var string
     */
    private string $baseUrl;

    /**
     * Constructor.
     *
     * @param string $apiKey  The API key used for authentication.
     * @param string $baseUrl The base URL of the OpenAI-compatible API.
     */
    public function __construct(string $apiKey, string $baseUrl = '')
    {
        parent::__construct($apiKey);
        $this->baseUrl = $baseUrl;
    }

    /**
     * Gets the base URL of the OpenAI-compatible API.
     *
     * @return string
     */
    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * Returns a copy of this authentication with the given base URL.
     *
     * @param string $baseUrl The base URL.
     * @return self
     */
    public function withBaseUrl(string $baseUrl): self
    {
        return new self($this->apiKey, $baseUrl);
    }

    /**
     * Returns a copy of this authentication with the given API key.
     *
     * @param string $apiKey The API key.
     * @return self
     */
    public function withApiKey(string $apiKey): self
    {
        return new self($apiKey, $this->baseUrl);
    }

    /**
     * {@inheritDoc}
     *
     * @return array{apiKey: string, baseUrl: string}
     */
    public function toArray(): array
    {
        return [
            self::KEY_API_KEY => $this->apiKey,
            self::KEY_BASE_URL => $this->baseUrl,
        ];
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $array The array data.
     * @return self
     */
    public static function fromArray(array $array): self
    {
        static::validateFromArrayData($array, [self::KEY_API_KEY]);

        $baseUrl = isset($array[self::KEY_BASE_URL]) && is_string($array[self::KEY_BASE_URL])
            ? $array[self::KEY_BASE_URL]
            : '';

        return new self((string) $array[self::KEY_API_KEY], $baseUrl);
    }

    /**
     * {@inheritDoc}
     *
     * @return array<string, mixed>
     */
    public static function getJsonSchema(): array
    {
        $schema = parent::getJsonSchema();

        $schema['properties'][self::KEY_BASE_URL] = [
            'type' => 'string',
            'title' => 'Base URL',
            'description' => 'The base URL of the OpenAI-compatible API.',
        ];

        return $schema;
    }
}
