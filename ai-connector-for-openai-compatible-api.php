<?php
 /**
 * @copyright Copyright (C) 2025-2026 - tech@nojanstudio.com
 * @license   http://www.gnu.org/licenses/gpl-3.0.html GNU General Public License, version 3 or higher
 *
 * @wordpress-plugin
 * Plugin URI: https://nojanstudio.com/?utm_source=wp-plugins&utm_campaign=plugin-uri&utm_medium=ai-connector-for-openai-compatible-api
 * Plugin Name: AI Connector for OpenAI Compatible API
 * Description: OpenAI-compatible API connector for the WordPress AI Client, with a configurable API key and base URL.
 * Version: 1.2.0
 * Requires at least: 7.0
 * Requires PHP: 7.4
 * Author: Shayan Shahsavari | Nojan Studio
 * Author URI: https://artbyshayan.com/?utm_source=wp-plugins&utm_campaign=plugin-uri&utm_medium=ai-connector-for-openai-compatible-api
 * Text Domain: ai-connector-for-openai-compatible-api
 * Domain Path: /languages
 * License: GPL-3.0
 * License URI: http://www.gnu.org/licenses/gpl-3.0.txt
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

declare(strict_types=1);

namespace NojanStudio\OpenAiCompatibleAiConnector;

use NojanStudio\OpenAiCompatibleAiConnector\Admin\ConnectorsIntegration;
use NojanStudio\OpenAiCompatibleAiConnector\Admin\SettingsPage;
use NojanStudio\OpenAiCompatibleAiConnector\Authentication\OpenAiCompatibleRequestAuthentication;
use NojanStudio\OpenAiCompatibleAiConnector\Connector\OpenAiCompatibleConnector;
use NojanStudio\OpenAiCompatibleAiConnector\Settings\Settings;
use WordPress\AiClient\AiClient;

if (!defined('ABSPATH')) {
    return;
}

if (!defined('AI_CONNECTOR_FOR_OPENAI_COMPATIBLE_API_PLUGIN_FILE')) {
    define('AI_CONNECTOR_FOR_OPENAI_COMPATIBLE_API_PLUGIN_FILE', __FILE__);
}

// Preserve the path beneath WP_PLUGIN_DIR when WordPress loads the plugin through a symlink.
if (!defined('AI_CONNECTOR_FOR_OPENAI_COMPATIBLE_API_PLUGIN_DIR')) {
    define(
        'AI_CONNECTOR_FOR_OPENAI_COMPATIBLE_API_PLUGIN_DIR',
        WP_PLUGIN_DIR . '/' . dirname(plugin_basename(__FILE__))
    );
}

require_once __DIR__ . '/src/autoload.php';

/**
 * Registers the AI Connector for OpenAI Compatible API with the AI Client.
 *
 * @return void
 */
function register_connector(): void
{
    if (!class_exists(AiClient::class)) {
        return;
    }

    $registry = AiClient::defaultRegistry();

    if ($registry->hasProvider(OpenAiCompatibleConnector::class)) {
        return;
    }

    $registry->registerProvider(OpenAiCompatibleConnector::class);
}

add_action('init', __NAMESPACE__ . '\\register_connector', 5);

/**
 * Binds the API key together with the configured base URL to the connector.
 *
 * WordPress core passes the API key stored on the Connectors screen to the AI Client
 * as a plain ApiKeyRequestAuthentication instance at priority 20. Re-running at priority
 * 21 ensures the connector receives the base URL alongside the key.
 *
 * @return void
 */
function register_request_authentication(): void
{
    if (!class_exists(AiClient::class)) {
        return;
    }

    $apiKey = Settings::getApiKey();
    if ($apiKey === '') {
        return;
    }

    $registry = AiClient::defaultRegistry();

    if (!$registry->hasProvider(OpenAiCompatibleConnector::CONNECTOR_ID)) {
        return;
    }

    $registry->setProviderRequestAuthentication(
        OpenAiCompatibleConnector::CONNECTOR_ID,
        new OpenAiCompatibleRequestAuthentication($apiKey, Settings::getBaseUrl())
    );
}

add_action('init', __NAMESPACE__ . '\\register_request_authentication', 21);

SettingsPage::register();
ConnectorsIntegration::register();
