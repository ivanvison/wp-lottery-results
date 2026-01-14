<?php
/**
 * Database operations class
 *
 * @package Lottery_Results
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Database class - handles table creation and schema management
 */
class LR_Database {
    
    /**
     * Instance of this class
     *
     * @var LR_Database
     */
    private static $instance = null;
    
    /**
     * Database version
     *
     * @var string
     */
    private $db_version = '2.0.0';
    
    /**
     * Lottery types table name
     *
     * @var string
     */
    private $types_table;
    
    /**
     * Lottery results table name
     *
     * @var string
     */
    private $results_table;
    
    /**
     * Get instance of this class
     *
     * @return LR_Database
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        global $wpdb;
        $this->types_table   = $wpdb->prefix . 'lottery_types';
        $this->results_table = $wpdb->prefix . 'lottery_results';
    }
    
    /**
     * Get lottery types table name
     *
     * @return string
     */
    public function get_types_table() {
        return $this->types_table;
    }
    
    /**
     * Get lottery results table name
     *
     * @return string
     */
    public function get_results_table() {
        return $this->results_table;
    }
    
    /**
     * Create database tables
     */
    public function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        
        // Create lottery_types table
        $sql_types = "CREATE TABLE {$this->types_table} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            slug varchar(50) NOT NULL,
            ball_count tinyint(3) UNSIGNED NOT NULL DEFAULT 3,
            settings longtext,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY slug (slug)
        ) $charset_collate;";
        
        dbDelta( $sql_types );
        
        // Create lottery_results table
        $sql_results = "CREATE TABLE {$this->results_table} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            lottery_type_id bigint(20) UNSIGNED NOT NULL,
            draw_date date NOT NULL,
            numbers varchar(255) NOT NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY lottery_type_id (lottery_type_id),
            KEY draw_date (draw_date),
            KEY lottery_date (lottery_type_id, draw_date)
        ) $charset_collate;";
        
        dbDelta( $sql_results );
        
        // Update database version
        update_option( 'lr_db_version', $this->db_version );
    }
    
    /**
     * Check if database needs upgrade
     *
     * @return bool
     */
    public function needs_upgrade() {
        $installed_version = get_option( 'lr_db_version', '1.0.0' );
        return version_compare( $installed_version, $this->db_version, '<' );
    }
    
    /**
     * Get default settings for a lottery type
     *
     * @return array
     */
    public static function get_default_settings() {
        return array(
            'display' => array(
                'title'       => '',
                'show_title'  => true,
                'show_date'   => true,
                'date_format' => 'MM-DD-YYYY',
            ),
            'balls' => array(
                'size'             => 'medium',
                'color_filled'     => '#E31E24',
                'color_empty'      => '#d1d5db',
                'text_color'       => '#ffffff',
                'text_color_empty' => '#6b7280',
                'border_radius'    => '50%',
                'border_width'     => 0,
                'border_color'     => '#000000',
                'spacing'          => 15,
                'shadow'           => true,
                'animation'        => true,
            ),
            'table' => array(
                'header_bg'     => '#f3f4f6',
                'header_text'   => '#374151',
                'row_hover'     => '#f9fafb',
                'border_color'  => '#e5e7eb',
                'numbers_font'  => 'monospace',
                'numbers_color' => '#1e3a8a',
            ),
        );
    }
    
    /**
     * Drop all plugin tables (for uninstall)
     */
    public function drop_tables() {
        global $wpdb;
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $wpdb->query( "DROP TABLE IF EXISTS {$this->results_table}" );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $wpdb->query( "DROP TABLE IF EXISTS {$this->types_table}" );
    }
}
