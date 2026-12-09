<?php
/**
 * Uninstall handler for mesajeComenzi.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('mesajecomenzi_settings');
