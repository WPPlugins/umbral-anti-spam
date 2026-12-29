<?php
/**
 * Plugin Name: Umbral Anti-Spam
 * Plugin URI: https://umbral.programador-web.com/
 * Description: Reduce spam in comments, registration, password resets and Contact Form 7 with a free visual or audio CAPTCHA.
 * Version: 1.0.1
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * Author: Programador Web
 * Author URI: https://programador-web.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: umbral-anti-spam
 * Domain Path: /languages
 */
namespace ProgramadorWeb\Umbral;
defined('ABSPATH') || exit;

// The standalone edition uses the same API. Leave exactly one copy in control.
if (in_array('umbral/umbral.php', (array) get_option('active_plugins', []), true)
    || (is_multisite() && isset(get_site_option('active_sitewide_plugins', [])['umbral/umbral.php']))) {
    add_action('admin_notices', static function () {
        echo '<div class="notice notice-warning"><p>';
        esc_html_e('Deactivate the standalone Umbral plugin before using Umbral Anti-Spam.', 'umbral-anti-spam');
        echo '</p></div>';
    });
    return;
}

require_once __DIR__ . '/integration.php';

add_filter('plugin_action_links_' . plugin_basename(__FILE__), static function (array $links): array {
    if (current_user_can('manage_options')) {
        array_unshift($links, '<a href="' . esc_url(admin_url('options-general.php?page=pw-umbral')) . '">'
            . esc_html(message('settings')) . '</a>');
    }
    return $links;
});
