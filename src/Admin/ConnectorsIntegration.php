<?php

declare(strict_types=1);

namespace NojanStudio\OpenAiCompatibleAiConnector\Admin;

use NojanStudio\OpenAiCompatibleAiConnector\Connector\OpenAiCompatibleConnector;
use NojanStudio\OpenAiCompatibleAiConnector\Settings\Settings;

/**
 * Integrates the Base URL field with the WordPress Connectors screen.
 */
final class ConnectorsIntegration
{
    public const SCRIPT_MODULE_ID = 'ai-connector-for-openai-compatible-api-connectors';

    private const SCRIPT_PATH = 'assets/js/connectors-admin.js';
    private const VERSION = '1.2.0';

    /**
     * Registers the integration hooks.
     *
     * @return void
     */
    public static function register(): void
    {
        add_action('init', [self::class, 'registerBaseUrlSetting'], 9);
        add_filter('script_module_data_options-connectors-wp-admin', [self::class, 'addScriptModuleData'], 20, 1);
        add_filter('options-connectors-wp-admin_boot_dependencies', [self::class, 'addBootDependency'], 10, 1);
    }

    /**
     * Exposes the Base URL option to the REST settings endpoint used by the Connectors screen.
     *
     * @return void
     */
    public static function registerBaseUrlSetting(): void
    {
        if (!function_exists('register_setting')) {
            return;
        }

        register_setting(
            'connectors',
            Settings::OPTION_BASE_URL,
            [
                'type' => 'string',
                'label' => 'OpenAI Compatible API Base URL',
                'description' => 'Base URL for the OpenAI Compatible API connector.',
                'default' => '',
                'show_in_rest' => true,
                'sanitize_callback' => [self::class, 'sanitizeBaseUrlSetting'],
            ]
        );
    }

    /**
     * Sanitizes the Base URL submitted through the REST settings endpoint.
     *
     * Keeps the last valid stored value when invalid data is submitted.
     *
     * @param mixed $value The submitted value.
     * @return string
     */
    public static function sanitizeBaseUrlSetting($value): string
    {
        if (!is_string($value)) {
            return '';
        }

        $value = trim($value);
        if ($value === '') {
            return '';
        }

        $normalized = Settings::normalizeBaseUrl($value);
        if ($normalized === '') {
            return Settings::getStoredBaseUrl();
        }

        return $normalized;
    }

    /**
     * Adds the connector configuration to the Connectors screen script module data.
     *
     * @param mixed $data Existing script module data.
     * @return array<string, mixed>
     */
    public static function addScriptModuleData($data): array
    {
        if (!is_array($data)) {
            $data = [];
        }

        $baseUrlSource = Settings::getBaseUrlSource();

        $data['openaiCompatible'] = [
            'connectorId' => OpenAiCompatibleConnector::CONNECTOR_ID,
            'baseUrlSettingName' => Settings::OPTION_BASE_URL,
            'effectiveBaseUrl' => Settings::getBaseUrl(),
            'baseUrlSource' => $baseUrlSource,
            'baseUrlEditable' => !in_array($baseUrlSource, ['environment', 'constant', 'filter'], true),
            'apiKeyDescription' => 'کلید API را می توانید از هر پلتفرمی که با استاندارد OpenAI Compatible API سازگار است دریافت کنید.',
            'baseUrlDescription' => 'آدرس اندپوینت سرویسی که از آن API دریافت کرده اید را اینجا وارد کنید.',
        ];

        return $data;
    }

    /**
     * Enqueues the custom connector card script module on the Connectors screen.
     *
     * @param mixed $dependencies Existing boot dependencies.
     * @return array<int, array<string, string>>
     */
    public static function addBootDependency($dependencies): array
    {
        if (!is_array($dependencies)) {
            $dependencies = [];
        }

        if (!function_exists('wp_register_script_module')) {
            return $dependencies;
        }

        $src = self::scriptUrl();
        if ($src === '') {
            return $dependencies;
        }

        wp_register_script_module(self::SCRIPT_MODULE_ID, $src, ['@wordpress/connectors'], self::VERSION);

        $dependencies[] = [
            'import' => 'static',
            'id' => self::SCRIPT_MODULE_ID,
        ];

        return $dependencies;
    }

    /**
     * Builds the public URL of the connector card script module.
     *
     * @return string
     */
    private static function scriptUrl(): string
    {
        if (!function_exists('plugins_url')) {
            return '';
        }

        $pluginDir = dirname(__DIR__, 2);
        if (defined('AI_CONNECTOR_FOR_OPENAI_COMPATIBLE_API_PLUGIN_DIR')) {
            $defined = constant('AI_CONNECTOR_FOR_OPENAI_COMPATIBLE_API_PLUGIN_DIR');
            if (is_string($defined) && $defined !== '') {
                $pluginDir = $defined;
            }
        }

        $relativeDir = '';
        if (defined('WP_PLUGIN_DIR')) {
            $pluginsDir = rtrim(str_replace('\\', '/', (string) constant('WP_PLUGIN_DIR')), '/');
            $normalizedPluginDir = rtrim(str_replace('\\', '/', $pluginDir), '/');
            if ($pluginsDir !== '' && strpos($normalizedPluginDir, $pluginsDir) === 0) {
                $relativeDir = trim(substr($normalizedPluginDir, strlen($pluginsDir)), '/');
            }
        }

        if ($relativeDir === '' &&
            defined('AI_CONNECTOR_FOR_OPENAI_COMPATIBLE_API_PLUGIN_FILE') &&
            function_exists('plugin_basename')) {
            $pluginFile = constant('AI_CONNECTOR_FOR_OPENAI_COMPATIBLE_API_PLUGIN_FILE');
            if (is_string($pluginFile) && $pluginFile !== '') {
                $relativeDir = trim(str_replace('\\', '/', dirname(plugin_basename($pluginFile))), '/');
            }
        }

        $path = ($relativeDir !== '' && $relativeDir !== '.' ? $relativeDir . '/' : '') . self::SCRIPT_PATH;

        return plugins_url($path);
    }
}
