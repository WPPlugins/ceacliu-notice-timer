<?php
/**
 * Removes the Ceacliu Notice Timer settings when the plugin is deleted.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'ceacliu_notice_timer_settings' );
