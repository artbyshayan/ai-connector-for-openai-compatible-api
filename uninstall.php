<?php

/**
 * Removes the options stored by the plugin on uninstall.
 *
 * @package NojanStudio\OpenAiCompatibleAiConnector
 */

declare(strict_types=1);

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('ai_connector_for_openai_compatible_base_url');
delete_option('ai_provider_for_openai_compatible_base_url');
delete_option('connectors_ai_openai_compatible_api_key');
