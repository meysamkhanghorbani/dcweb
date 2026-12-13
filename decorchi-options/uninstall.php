<?php
/**
 * Uninstall: keeps option groups (your data); only removes the cache version flag.
 *
 * @package DecorchiOptions
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'dcopt_ver' );
