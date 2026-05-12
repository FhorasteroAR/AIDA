<?php
/**
 * Plugin Name: FIA Chat
 * Description: Chat institucional basado en OpenAI Assistants.
 * Version: 1.0
 * Author: Fiscalía de Investigaciones Administrativas
 */

if (!defined('ABSPATH')) exit;

// Incluye el endpoint de la API REST + OpenAI
require_once plugin_dir_path(__FILE__) . 'fia-chat-endpoint.php';

/**
 * Shortcode: [fia_chat]
 * Muestra el popup del chat donde se inserte el shortcode.
 */
function fia_chat_shortcode() {
    ob_start();
    include plugin_dir_path(__FILE__) . 'popup.php';
    return ob_get_clean();
}
add_shortcode('fia_chat', 'fia_chat_shortcode');