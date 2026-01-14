<?php
/**
 * Uninstall script for Lottery Results plugin
 *
 * This file is executed when the plugin is deleted from WordPress.
 * It removes all plugin data including database tables and options.
 *
 * @package Lottery_Results
 */

// Exit if not called by WordPress.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Remove plugin options.
$options_to_delete = array(
    'lr_db_version',
    'lr_results_per_page',
    'lr_sort_order',
    'lr_enable_search',
    'lr_date_format',
    'lr_language',
    'lr_api_key',
    'lr_ball_size',
    'lr_ball_color',
    'lr_show_animations',
    'lr_show_date_header',
    'lr_label_title',
    'lr_label_time_1230',
    'lr_label_time_600',
);

foreach ( $options_to_delete as $option ) {
    delete_option( $option );
}

// Remove database tables.
global $wpdb;

$tables_to_drop = array(
    $wpdb->prefix . 'lottery_results',
    $wpdb->prefix . 'lottery_types',
);

foreach ( $tables_to_drop as $table ) {
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    $wpdb->query( "DROP TABLE IF EXISTS {$table}" );
}

// Remove any transients.
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
        $wpdb->esc_like( '_transient_lr_' ) . '%'
    )
);

$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
        $wpdb->esc_like( '_transient_timeout_lr_' ) . '%'
    )
);

// Clear any cached data.
wp_cache_flush();

