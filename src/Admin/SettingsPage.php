<?php

declare(strict_types=1);

namespace NojanStudio\OpenAiCompatibleAiConnector\Admin;

use NojanStudio\OpenAiCompatibleAiConnector\Connector\OpenAiCompatibleConnector;
use NojanStudio\OpenAiCompatibleAiConnector\Settings\Settings;

/**
 * Admin settings page for the base URL and API key.
 */
final class SettingsPage
{
    public const PAGE_SLUG = 'ai-connector-for-openai-compatible';

    private const ACTION = 'ai_connector_for_openai_compatible_save_settings';

    private const NOTICE_QUERY_ARG = 'aioc_notice';

    /**
     * Registers the admin hooks.
     *
     * @return void
     */
    public static function register(): void
    {
        add_action('admin_menu', [self::class, 'addPage']);

        add_action('admin_post_' . self::ACTION, [self::class, 'handleSave']);

        if (defined('AI_CONNECTOR_FOR_OPENAI_COMPATIBLE_API_PLUGIN_FILE')) {
            $pluginFile = constant('AI_CONNECTOR_FOR_OPENAI_COMPATIBLE_API_PLUGIN_FILE');
            if (is_string($pluginFile) && $pluginFile !== '') {
                add_filter(
                    'plugin_action_links_' . plugin_basename($pluginFile),
                    [self::class, 'addPluginActionLink']
                );
            }
        }
    }

    /**
     * Adds the settings page under the Settings menu.
     *
     * @return void
     */
    public static function addPage(): void
    {
        add_options_page(
            __('OpenAI Compatible API', 'ai-connector-for-openai-compatible-api'),
            __('OpenAI Compatible API', 'ai-connector-for-openai-compatible-api'),
            'manage_options',
            self::PAGE_SLUG,
            [self::class, 'render']
        );
    }

    /**
     * Adds a Settings link to the plugin row on the Plugins screen.
     *
     * @param list<string> $links Existing plugin action links.
     * @return list<string>
     */
    public static function addPluginActionLink($links): array
    {
        if (!is_array($links)) {
            $links = [];
        }

        $settingsUrl = admin_url('options-general.php?page=' . self::PAGE_SLUG);
        $links[] = sprintf(
            '<a href="%s">%s</a>',
            esc_url($settingsUrl),
            esc_html__('Settings', 'ai-connector-for-openai-compatible-api')
        );

        return $links;
    }

    /**
     * Renders the settings page.
     *
     * @return void
     */
    public static function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $storedBaseUrl = Settings::getStoredBaseUrl();
        $effectiveBaseUrl = Settings::getBaseUrl();
        $baseUrlSource = Settings::getBaseUrlSource();

        $storedApiKey = Settings::getStoredApiKey();
        $effectiveApiKey = Settings::getApiKey();
        $apiKeySource = Settings::getApiKeySource();
        $apiKeyFromEnvironmentOrConstant = Settings::getApiKeyFromEnvironmentOrConstant() !== '';

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin notice, no state change.
        $notice = isset($_GET[self::NOTICE_QUERY_ARG]) && is_string($_GET[self::NOTICE_QUERY_ARG])
            ? sanitize_key(wp_unslash($_GET[self::NOTICE_QUERY_ARG]))
            : '';
        ?>
        <div class="wrap">
            <h1><?php echo esc_html__('OpenAI Compatible API', 'ai-connector-for-openai-compatible-api'); ?></h1>

            <?php if ($notice === 'saved') : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php echo esc_html__('Settings saved.', 'ai-connector-for-openai-compatible-api'); ?></p>
                </div>
            <?php elseif ($notice === 'invalid_base_url') : ?>
                <div class="notice notice-error is-dismissible">
                    <p>
                        <?php
                        echo esc_html__(
                            'The Base URL is not valid and was not saved. Enter a valid URL such as https://api.example.com/v1.',
                            'ai-connector-for-openai-compatible-api'
                        );
                        ?>
                    </p>
                </div>
            <?php endif; ?>

            <p>
                <?php
                echo esc_html__(
                    'Connect the WordPress AI Client to any OpenAI-compatible API. Enter the base URL and API key provided by your service.',
                    'ai-connector-for-openai-compatible-api'
                );
                ?>
            </p>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>" />
                <?php wp_nonce_field(self::ACTION); ?>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">
                            <label for="aioc-base-url">
                                <?php echo esc_html__('Base URL', 'ai-connector-for-openai-compatible-api'); ?>
                            </label>
                        </th>
                        <td>
                            <input
                                type="text"
                                id="aioc-base-url"
                                name="base_url"
                                class="regular-text code"
                                value="<?php echo esc_attr($storedBaseUrl); ?>"
                                placeholder="https://api.example.com/v1"
                                spellcheck="false"
                            />
                            <p class="description">
                                <?php
                                echo esc_html__(
                                    'The base URL of your OpenAI-compatible API, usually including the version path (for example https://api.example.com/v1). Requests are sent to {Base URL}/chat/completions, {Base URL}/models, and other endpoints below this URL.',
                                    'ai-connector-for-openai-compatible-api'
                                );
                                ?>
                            </p>
                            <?php if ($baseUrlSource === 'environment' || $baseUrlSource === 'constant' || $baseUrlSource === 'filter') : ?>
                                <p class="description">
                                    <?php
                                    printf(
                                        /* translators: 1: source name, 2: base URL. */
                                        esc_html__('The effective Base URL is currently provided by a %1$s and takes precedence: %2$s', 'ai-connector-for-openai-compatible-api'),
                                        esc_html($baseUrlSource === 'environment' ? __('environment variable', 'ai-connector-for-openai-compatible-api') : ($baseUrlSource === 'constant' ? __('PHP constant', 'ai-connector-for-openai-compatible-api') : __('filter', 'ai-connector-for-openai-compatible-api'))),
                                        '<code>' . esc_html($effectiveBaseUrl) . '</code>'
                                    );
                                    ?>
                                </p>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="aioc-api-key">
                                <?php echo esc_html__('API Key', 'ai-connector-for-openai-compatible-api'); ?>
                            </label>
                        </th>
                        <td>
                            <?php if ($apiKeySource === 'environment' || $apiKeySource === 'constant' || $apiKeySource === 'filter') : ?>
                                <input
                                    type="text"
                                    id="aioc-api-key"
                                    class="regular-text code"
                                    value="<?php echo esc_attr(Settings::maskApiKey($effectiveApiKey)); ?>"
                                    disabled="disabled"
                                />
                                <p class="description">
                                    <?php
                                    printf(
                                        /* translators: %s: configuration source name. */
                                        esc_html__('The API key is currently provided by a %s and takes precedence over any key saved here.', 'ai-connector-for-openai-compatible-api'),
                                        esc_html($apiKeySource === 'environment' ? __('environment variable', 'ai-connector-for-openai-compatible-api') : ($apiKeySource === 'constant' ? __('PHP constant', 'ai-connector-for-openai-compatible-api') : __('filter', 'ai-connector-for-openai-compatible-api')))
                                    );
                                    ?>
                                </p>
                            <?php else : ?>
                                <input
                                    type="password"
                                    id="aioc-api-key"
                                    name="api_key"
                                    class="regular-text code"
                                    value=""
                                    placeholder="<?php echo esc_attr($storedApiKey !== '' ? Settings::maskApiKey($storedApiKey) : 'sk-...'); ?>"
                                    autocomplete="new-password"
                                    spellcheck="false"
                                />
                                <p class="description">
                                    <?php
                                    echo esc_html__(
                                        'Leave blank to keep the currently stored key. This is the same API key shown on the Settings > Connectors screen.',
                                        'ai-connector-for-openai-compatible-api'
                                    );
                                    ?>
                                </p>
                                <?php if ($storedApiKey !== '') : ?>
                                    <p>
                                        <label>
                                            <input type="checkbox" name="clear_api_key" value="1" />
                                            <?php echo esc_html__('Remove the stored API key', 'ai-connector-for-openai-compatible-api'); ?>
                                        </label>
                                    </p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>

                <?php submit_button(__('Save Settings', 'ai-connector-for-openai-compatible-api')); ?>
            </form>

            <h2><?php echo esc_html__('Configuration Methods', 'ai-connector-for-openai-compatible-api'); ?></h2>
            <p>
                <?php
                echo esc_html__(
                    'Instead of the fields above, you can define these values in wp-config.php using constants or environment variables:',
                    'ai-connector-for-openai-compatible-api'
                );
                ?>
            </p>
            <p>
                <code>define('OPENAI_COMPATIBLE_BASE_URL', 'https://api.example.com/v1');</code><br />
                <code>define('OPENAI_COMPATIBLE_API_KEY', 'your-api-key');</code>
            </p>
            <p class="description">
                <?php
                echo esc_html__(
                    'Developers can also override the base URL and API key with the ai_connector_for_openai_compatible_base_url and ai_connector_for_openai_compatible_api_key filters.',
                    'ai-connector-for-openai-compatible-api'
                );
                ?>
            </p>
        </div>
        <?php
    }

    /**
     * Handles the settings form submission.
     *
     * @return void
     */
    public static function handleSave(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('You do not have permission to change these settings.', 'ai-connector-for-openai-compatible-api'),
                '',
                ['response' => 403]
            );
        }

        check_admin_referer(self::ACTION);

        $notice = 'saved';

        $rawBaseUrl = isset($_POST['base_url']) && is_string($_POST['base_url'])
            ? trim(sanitize_text_field(wp_unslash($_POST['base_url'])))
            : '';

        if ($rawBaseUrl === '') {
            update_option(Settings::OPTION_BASE_URL, '');
        } else {
            $normalizedBaseUrl = Settings::normalizeBaseUrl($rawBaseUrl);
            if ($normalizedBaseUrl === '') {
                $notice = 'invalid_base_url';
            } else {
                update_option(Settings::OPTION_BASE_URL, $normalizedBaseUrl);
            }
        }

        // The key from the environment or a constant always wins, so there is no point
        // updating the stored value while one of them is defined.
        if (Settings::getApiKeyFromEnvironmentOrConstant() === '') {
            $clearApiKey = isset($_POST['clear_api_key']) &&
                is_string($_POST['clear_api_key']) &&
                sanitize_text_field(wp_unslash($_POST['clear_api_key'])) !== '';
            if ($clearApiKey) {
                update_option(Settings::OPTION_API_KEY, '');
            } else {
                $rawApiKey = isset($_POST['api_key']) && is_string($_POST['api_key'])
                    ? trim(sanitize_text_field(wp_unslash($_POST['api_key'])))
                    : '';
                if ($rawApiKey !== '') {
                    update_option(Settings::OPTION_API_KEY, $rawApiKey);
                }
            }
        }

        wp_safe_redirect(
            add_query_arg(
                [self::NOTICE_QUERY_ARG => $notice],
                admin_url('options-general.php?page=' . self::PAGE_SLUG)
            )
        );
        exit;
    }
}
