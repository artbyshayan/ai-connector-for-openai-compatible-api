<?php

declare(strict_types=1);

namespace NojanStudio\OpenAiCompatibleAiConnector\Settings;

/**
 * Resolves and normalizes the plugin settings.
 *
 * Setting precedence:
 * - Base URL: filter, environment variable / constant, database option.
 * - API key:  filter, environment variable / constant, database option.
 *
 * The API key database option is shared with the WordPress Connectors screen.
 */
final class Settings
{
    public const OPTION_BASE_URL = 'ai_connector_for_openai_compatible_base_url';
    public const OPTION_BASE_URL_LEGACY = 'ai_provider_for_openai_compatible_base_url';
    public const OPTION_API_KEY = 'connectors_ai_openai_compatible_api_key';

    public const ENV_BASE_URL = 'OPENAI_COMPATIBLE_BASE_URL';
    public const ENV_API_KEY = 'OPENAI_COMPATIBLE_API_KEY';

    /**
     * Gets the effective base URL, or an empty string if none is configured.
     *
     * @return string
     */
    public static function getBaseUrl(): string
    {
        $baseUrl = self::resolveBaseUrlFromEnvironmentOrConstant();
        if ($baseUrl === '') {
            $stored = self::getStoredBaseUrl();
            if ($stored !== '') {
                $baseUrl = self::normalizeBaseUrl($stored);
            }
        }

        if (function_exists('apply_filters')) {
            $filtered = apply_filters('ai_connector_for_openai_compatible_base_url', $baseUrl);
            if (is_string($filtered)) {
                $baseUrl = self::normalizeBaseUrl($filtered);
            }
        }

        return $baseUrl;
    }

    /**
     * Gets the effective API key, or an empty string if none is configured.
     *
     * @return string
     */
    public static function getApiKey(): string
    {
        $apiKey = self::getApiKeyFromEnvironmentOrConstant();
        if ($apiKey === '') {
            $apiKey = self::getStoredApiKey();
        }

        if (function_exists('apply_filters')) {
            $filtered = apply_filters('ai_connector_for_openai_compatible_api_key', $apiKey);
            if (is_string($filtered)) {
                $apiKey = trim($filtered);
            }
        }

        return $apiKey;
    }

    /**
     * Gets the API key provided through the environment variable or PHP constant.
     *
     * @return string
     */
    public static function getApiKeyFromEnvironmentOrConstant(): string
    {
        $env = self::getEnvironmentValue(self::ENV_API_KEY);
        if ($env !== '') {
            return $env;
        }

        return self::getConstantValue(self::ENV_API_KEY);
    }

    /**
     * Gets the normalized base URL provided through the environment variable or PHP constant.
     *
     * @return string
     */
    public static function resolveBaseUrlFromEnvironmentOrConstant(): string
    {
        $env = self::getEnvironmentValue(self::ENV_BASE_URL);
        if ($env !== '') {
            return self::normalizeBaseUrl($env);
        }

        return self::normalizeBaseUrl(self::getConstantValue(self::ENV_BASE_URL));
    }

    /**
     * Gets the base URL stored in the database, without normalization.
     *
     * @return string
     */
    public static function getStoredBaseUrl(): string
    {
        $stored = get_option(self::OPTION_BASE_URL, '');
        if (is_string($stored) && trim($stored) !== '') {
            return trim($stored);
        }

        // Migrate the pre-1.2.0 base URL option to the current one.
        $legacy = get_option(self::OPTION_BASE_URL_LEGACY, '');
        if (is_string($legacy) && trim($legacy) !== '') {
            update_option(self::OPTION_BASE_URL, trim($legacy));
            delete_option(self::OPTION_BASE_URL_LEGACY);

            return trim($legacy);
        }

        return '';
    }

    /**
     * Gets the API key stored in the database.
     *
     * @return string
     */
    public static function getStoredApiKey(): string
    {
        $stored = get_option(self::OPTION_API_KEY, '');

        return is_string($stored) ? trim($stored) : '';
    }

    /**
     * Describes where the effective base URL comes from.
     *
     * @return string One of 'filter', 'environment', 'constant', 'database', or 'none'.
     */
    public static function getBaseUrlSource(): string
    {
        if (function_exists('has_filter') && has_filter('ai_connector_for_openai_compatible_base_url') && self::getBaseUrl() !== '') {
            return 'filter';
        }
        if (self::getEnvironmentValue(self::ENV_BASE_URL) !== '') {
            return 'environment';
        }
        if (self::getConstantValue(self::ENV_BASE_URL) !== '') {
            return 'constant';
        }
        if (self::getStoredBaseUrl() !== '') {
            return 'database';
        }

        return 'none';
    }

    /**
     * Describes where the effective API key comes from.
     *
     * @return string One of 'filter', 'environment', 'constant', 'database', or 'none'.
     */
    public static function getApiKeySource(): string
    {
        if (function_exists('has_filter') && has_filter('ai_connector_for_openai_compatible_api_key') && self::getApiKey() !== '') {
            return 'filter';
        }
        if (self::getEnvironmentValue(self::ENV_API_KEY) !== '') {
            return 'environment';
        }
        if (self::getConstantValue(self::ENV_API_KEY) !== '') {
            return 'constant';
        }
        if (self::getStoredApiKey() !== '') {
            return 'database';
        }

        return 'none';
    }

    /**
     * Normalizes a base URL by trimming whitespace and trailing slashes.
     *
     * A URL without an explicit scheme (for example "api.example.com/v1") is treated as HTTPS.
     * Returns an empty string if the URL is empty or is not a valid HTTP(S) URL.
     *
     * @param string $url The base URL to normalize.
     * @return string
     */
    public static function normalizeBaseUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        if (!preg_match('~^[a-z][a-z0-9+.-]*://~i', $url)) {
            $url = 'https://' . ltrim($url, '/');
        }

        $url = rtrim($url, '/');
        if ($url === '') {
            return '';
        }

        $parts = wp_parse_url($url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return '';
        }

        $scheme = strtolower((string) $parts['scheme']);
        if ($scheme !== 'http' && $scheme !== 'https') {
            return '';
        }

        if (preg_match('/\s/', (string) $parts['host'])) {
            return '';
        }

        return $url;
    }

    /**
     * Masks an API key for display in the admin.
     *
     * @param string $apiKey The API key to mask.
     * @return string
     */
    public static function maskApiKey(string $apiKey): string
    {
        $apiKey = trim($apiKey);
        if ($apiKey === '') {
            return '';
        }

        $suffix = strlen($apiKey) > 4 ? substr($apiKey, -4) : '';

        return '********' . $suffix;
    }

    /**
     * Reads an environment variable from the available sources.
     *
     * @param string $name The variable name.
     * @return string
     */
    private static function getEnvironmentValue(string $name): string
    {
        $value = getenv($name);
        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Superglobals hold environment configuration values, not request input.
        if (isset($_ENV[$name]) && is_string($_ENV[$name]) && trim($_ENV[$name]) !== '') {
            return trim(sanitize_text_field(wp_unslash($_ENV[$name])));
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Superglobals hold environment configuration values, not request input.
        if (isset($_SERVER[$name]) && is_string($_SERVER[$name]) && trim($_SERVER[$name]) !== '') {
            return trim(sanitize_text_field(wp_unslash($_SERVER[$name])));
        }

        return '';
    }

    /**
     * Reads a PHP constant as a string.
     *
     * @param string $name The constant name.
     * @return string
     */
    private static function getConstantValue(string $name): string
    {
        if (!defined($name)) {
            return '';
        }

        $value = constant($name);

        return is_string($value) ? trim($value) : '';
    }
}
