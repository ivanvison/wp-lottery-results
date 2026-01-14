<?php
/**
 * AJAX handlers class
 *
 * @package Lottery_Results
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * AJAX class
 */
class LR_Ajax {
    
    /**
     * Instance of this class
     *
     * @var LR_Ajax
     */
    private static $instance = null;
    
    /**
     * Get instance of this class
     *
     * @return LR_Ajax
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        // Add AJAX handlers if needed
        // Example:
        // add_action('wp_ajax_lsd_action', array($this, 'handle_ajax_action'));
    }
}

