<?php
/**
 * Plugin Name: Lottery Results
 * Plugin URI: https://wordpress.org/plugins/lottery-results
 * Description: A professional, secure, and modern WordPress plugin for displaying lottery results with multiple lottery types. Includes REST API, CSV export, full visual customization, and responsive design.
 * Version: 1.0.0
 * Author: Ivan Vison
 * Author URI: https://github.com/ivanvison/lottery-results
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: lottery-results
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.4
 *
 * @package Lottery_Results
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants.
define( 'LR_VERSION', '1.0.0' );
define( 'LR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'LR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'LR_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'LR_PLUGIN_FILE', __FILE__ );

/**
 * Main plugin class
 */
class Lottery_Results {
    
    /**
     * Instance of this class
     *
     * @var Lottery_Results
     */
    private static $instance = null;
    
    /**
     * Get instance of this class
     *
     * @return Lottery_Results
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
        $this->init();
    }
    
    /**
     * Initialize plugin
     */
    private function init() {
        // Load plugin files.
        $this->load_dependencies();
        
        // Register activation and deactivation hooks.
        register_activation_hook( LR_PLUGIN_FILE, array( $this, 'activate' ) );
        register_deactivation_hook( LR_PLUGIN_FILE, array( $this, 'deactivate' ) );
        
        // Initialize components.
        add_action( 'plugins_loaded', array( $this, 'load_components' ) );
        
        // Load text domain.
        add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
        
        // Check for database upgrade.
        add_action( 'plugins_loaded', array( $this, 'maybe_upgrade' ) );
    }
    
    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        require_once LR_PLUGIN_DIR . 'includes/class-database.php';
        require_once LR_PLUGIN_DIR . 'includes/class-lottery-type.php';
        require_once LR_PLUGIN_DIR . 'includes/class-lottery-result.php';
        require_once LR_PLUGIN_DIR . 'includes/class-admin.php';
        require_once LR_PLUGIN_DIR . 'includes/class-shortcodes.php';
        require_once LR_PLUGIN_DIR . 'includes/class-ajax.php';
        require_once LR_PLUGIN_DIR . 'includes/class-api.php';
    }
    
    /**
     * Load plugin components
     */
    public function load_components() {
        // Initialize database.
        LR_Database::get_instance();
        
        // Initialize admin.
        if ( is_admin() ) {
            LR_Admin::get_instance();
        }
        
        // Initialize shortcodes.
        LR_Shortcodes::get_instance();
        
        // Initialize AJAX.
        LR_Ajax::get_instance();
        
        // Initialize REST API.
        new LR_REST_API();
    }
    
    /**
     * Load plugin text domain
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'lottery-results',
            false,
            dirname( LR_PLUGIN_BASENAME ) . '/languages'
        );
    }
    
    /**
     * Check if database needs upgrade
     */
    public function maybe_upgrade() {
        $db = LR_Database::get_instance();
        
        if ( $db->needs_upgrade() ) {
            $db->create_tables();
        }
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Create database tables.
        LR_Database::get_instance()->create_tables();
        
        // Set default options.
        $default_options = array(
            'lr_results_per_page' => 10,
            'lr_sort_order'       => 'DESC',
            'lr_enable_search'    => '1',
            'lr_date_format'      => 'MM-DD-YYYY',
            'lr_language'         => 'en_US',
        );
        
        foreach ( $default_options as $option => $value ) {
            if ( false === get_option( $option ) ) {
                update_option( $option, $value );
            }
        }
        
        // Generate API key if not exists.
        if ( ! get_option( 'lr_api_key' ) ) {
            $api_key = wp_generate_password( 32, false );
            update_option( 'lr_api_key', $api_key );
        }
        
        // Flush rewrite rules.
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Flush rewrite rules.
        flush_rewrite_rules();
    }
}

// Initialize plugin.
Lottery_Results::get_instance();
