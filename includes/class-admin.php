<?php
/**
 * Admin interface class
 *
 * @package Lottery_Results
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin class
 */
class LR_Admin {
    
    /**
     * Instance of this class
     *
     * @var LR_Admin
     */
    private static $instance = null;
    
    /**
     * Get instance of this class
     *
     * @return LR_Admin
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
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'admin_init', array( $this, 'handle_form_submissions' ) );
        add_action( 'admin_init', array( $this, 'handle_csv_export' ), 1 );
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        // Main menu
        add_menu_page(
            __( 'Lottery Results', 'lottery-results' ),
            __( 'Lottery Results', 'lottery-results' ),
            'manage_options',
            'lottery-results',
            array( $this, 'render_lotteries_page' ),
            'dashicons-tickets-alt',
            30
        );
        
        // Lotteries submenu (same as main)
        add_submenu_page(
            'lottery-results',
            __( 'Lotteries', 'lottery-results' ),
            __( 'Lotteries', 'lottery-results' ),
            'manage_options',
            'lottery-results',
            array( $this, 'render_lotteries_page' )
        );
        
        // All Results submenu
        add_submenu_page(
            'lottery-results',
            __( 'All Results', 'lottery-results' ),
            __( 'All Results', 'lottery-results' ),
            'manage_options',
            'lottery-results-all',
            array( $this, 'render_results_page' )
        );
        
        // Settings submenu
        add_submenu_page(
            'lottery-results',
            __( 'Settings', 'lottery-results' ),
            __( 'Settings', 'lottery-results' ),
            'manage_options',
            'lottery-results-settings',
            array( $this, 'render_settings_page' )
        );
    }
    
    /**
     * Enqueue admin assets
     *
     * @param string $hook Current admin page hook.
     */
    public function enqueue_admin_assets( $hook ) {
        // Only load on our plugin pages
        $plugin_pages = array(
            'toplevel_page_lottery-results',
            'lottery-results_page_lottery-results-all',
            'lottery-results_page_lottery-results-settings',
        );
        
        if ( ! in_array( $hook, $plugin_pages, true ) ) {
            return;
        }
        
        // Enqueue WordPress color picker
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script( 'wp-color-picker' );
        
        // Admin styles
        wp_enqueue_style(
            'lr-admin-style',
            LR_PLUGIN_URL . 'admin/css/admin-styles.css',
            array( 'wp-color-picker' ),
            LR_VERSION
        );
        
        // Admin scripts
        wp_enqueue_script(
            'lr-admin-script',
            LR_PLUGIN_URL . 'admin/js/admin-scripts.js',
            array( 'jquery', 'wp-color-picker' ),
            LR_VERSION,
            true
        );
        
        // Get all lottery types for the script
        $lottery_types = LR_Lottery_Type::get_instance()->get_all();
        
        wp_localize_script( 'lr-admin-script', 'lrAdmin', array(
            'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
            'nonce'          => wp_create_nonce( 'lr_admin_nonce' ),
            'lotteryTypes'   => $lottery_types,
            'defaultSettings' => LR_Database::get_default_settings(),
            'i18n'           => array(
                'confirmDelete'       => __( 'Are you sure you want to delete this?', 'lottery-results' ),
                'confirmBulkDelete'   => __( 'Are you sure you want to delete the selected items?', 'lottery-results' ),
                'confirmDeleteLottery' => __( 'Are you sure you want to delete this lottery type? All associated results will also be deleted.', 'lottery-results' ),
                'invalidDate'         => __( 'Please enter a valid date in DD/MM/YYYY format', 'lottery-results' ),
                'copied'              => __( 'Copied!', 'lottery-results' ),
                'selectLottery'       => __( 'Please select a lottery type', 'lottery-results' ),
                'enterNumbers'        => __( 'Please enter all numbers', 'lottery-results' ),
                'enterName'           => __( 'Please enter a name', 'lottery-results' ),
                'processing'          => __( 'Processing...', 'lottery-results' ),
            ),
        ) );
    }
    
    /**
     * Handle form submissions
     */
    public function handle_form_submissions() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        
        // Handle lottery type creation
        if ( ( isset( $_POST['lr_create_lottery'] ) || ( isset( $_POST['lr_action'] ) && 'create_lottery' === $_POST['lr_action'] ) ) && check_admin_referer( 'lr_create_lottery', 'lr_nonce' ) ) {
            $this->handle_create_lottery();
        }
        
        // Handle lottery type update
        if ( ( isset( $_POST['lr_update_lottery'] ) || ( isset( $_POST['lr_action'] ) && 'update_lottery' === $_POST['lr_action'] ) ) && check_admin_referer( 'lr_update_lottery', 'lr_nonce' ) ) {
            $this->handle_update_lottery();
        }
        
        // Handle lottery type delete
        if ( isset( $_GET['action'] ) && 'delete_lottery' === $_GET['action'] && isset( $_GET['lottery_id'] ) ) {
            $this->handle_delete_lottery();
        }
        
        // Handle result creation
        if ( ( isset( $_POST['lr_create_result'] ) || ( isset( $_POST['lr_action'] ) && 'create_result' === $_POST['lr_action'] ) ) && check_admin_referer( 'lr_create_result', 'lr_nonce' ) ) {
            $this->handle_create_result();
        }
        
        // Handle result update
        if ( ( isset( $_POST['lr_update_result'] ) || ( isset( $_POST['lr_action'] ) && 'update_result' === $_POST['lr_action'] ) ) && check_admin_referer( 'lr_update_result', 'lr_nonce' ) ) {
            $this->handle_update_result();
        }
        
        // Handle result delete
        if ( isset( $_GET['action'] ) && 'delete_result' === $_GET['action'] && isset( $_GET['result_id'] ) ) {
            $this->handle_delete_result();
        }
        
        // Handle bulk delete results
        if ( isset( $_POST['lr_bulk_delete_results'] ) && check_admin_referer( 'lr_bulk_delete_results', 'lr_nonce' ) ) {
            $this->handle_bulk_delete_results();
        }
        
        // Handle settings save
        if ( isset( $_POST['lr_save_settings'] ) && check_admin_referer( 'lr_save_settings', 'lr_nonce' ) ) {
            $this->handle_save_settings();
        }
        
        // Handle API key regeneration
        if ( isset( $_POST['lr_regenerate_api_key'] ) && check_admin_referer( 'lr_regenerate_api_key', 'lr_nonce' ) ) {
            $this->handle_regenerate_api_key();
        }
    }
    
    /**
     * Handle lottery type creation
     */
    private function handle_create_lottery() {
        $lottery_type = LR_Lottery_Type::get_instance();
        
        $name = isset( $_POST['lottery_name'] ) ? sanitize_text_field( $_POST['lottery_name'] ) : '';
        $slug = isset( $_POST['lottery_slug'] ) ? sanitize_title( $_POST['lottery_slug'] ) : '';
        $ball_count = isset( $_POST['ball_count'] ) ? absint( $_POST['ball_count'] ) : 3;
        
        // Generate slug from name if empty
        if ( empty( $slug ) && ! empty( $name ) ) {
            $slug = sanitize_title( $name );
        }
        
        $data = array(
            'name'       => $name,
            'slug'       => $slug,
            'ball_count' => $ball_count,
            'settings'   => $this->get_settings_from_post(),
        );
        
        // Validate before attempting to create
        if ( empty( $name ) ) {
            $this->add_admin_notice( 'error', __( 'Please enter a lottery name.', 'lottery-results' ) );
            wp_safe_redirect( admin_url( 'admin.php?page=lottery-results' ) );
            exit;
        }
        
        // Check for duplicate slug
        $existing = $lottery_type->get_by_slug( $slug );
        if ( $existing ) {
            $this->add_admin_notice( 'error', __( 'A lottery type with this slug already exists. Please use a different name or slug.', 'lottery-results' ) );
            wp_safe_redirect( admin_url( 'admin.php?page=lottery-results' ) );
            exit;
        }
        
        $result = $lottery_type->create( $data );
        
        if ( $result ) {
            $this->add_admin_notice( 'success', __( 'Lottery type created successfully.', 'lottery-results' ) );
        } else {
            $this->add_admin_notice( 'error', __( 'Error creating lottery type. Please check your inputs and try again.', 'lottery-results' ) );
        }
        
        wp_safe_redirect( admin_url( 'admin.php?page=lottery-results' ) );
        exit;
    }
    
    /**
     * Handle lottery type update
     */
    private function handle_update_lottery() {
        $lottery_type = LR_Lottery_Type::get_instance();
        
        $id = isset( $_POST['lottery_id'] ) ? absint( $_POST['lottery_id'] ) : 0;
        
        if ( ! $id ) {
            $this->add_admin_notice( 'error', __( 'Invalid lottery type.', 'lottery-results' ) );
            wp_safe_redirect( admin_url( 'admin.php?page=lottery-results' ) );
            exit;
        }
        
        $data = array(
            'name'       => isset( $_POST['lottery_name'] ) ? sanitize_text_field( $_POST['lottery_name'] ) : '',
            'slug'       => isset( $_POST['lottery_slug'] ) ? sanitize_title( $_POST['lottery_slug'] ) : '',
            'ball_count' => isset( $_POST['ball_count'] ) ? absint( $_POST['ball_count'] ) : 3,
            'settings'   => $this->get_settings_from_post(),
        );
        
        $result = $lottery_type->update( $id, $data );
        
        if ( $result ) {
            $this->add_admin_notice( 'success', __( 'Lottery type updated successfully.', 'lottery-results' ) );
        } else {
            $this->add_admin_notice( 'error', __( 'Error updating lottery type. Please check your inputs.', 'lottery-results' ) );
        }
        
        wp_safe_redirect( admin_url( 'admin.php?page=lottery-results' ) );
        exit;
    }
    
    /**
     * Handle lottery type deletion
     */
    private function handle_delete_lottery() {
        $id = isset( $_GET['lottery_id'] ) ? absint( $_GET['lottery_id'] ) : 0;
        
        if ( ! $id || ! check_admin_referer( 'delete_lottery_' . $id ) ) {
            wp_die( esc_html__( 'Security check failed.', 'lottery-results' ) );
        }
        
        $lottery_type = LR_Lottery_Type::get_instance();
        $result       = $lottery_type->delete( $id, true );
        
        if ( $result ) {
            $this->add_admin_notice( 'success', __( 'Lottery type deleted successfully.', 'lottery-results' ) );
        } else {
            $this->add_admin_notice( 'error', __( 'Error deleting lottery type.', 'lottery-results' ) );
        }
        
        wp_safe_redirect( admin_url( 'admin.php?page=lottery-results' ) );
        exit;
    }
    
    /**
     * Handle result creation
     */
    private function handle_create_result() {
        $lottery_result = LR_Lottery_Result::get_instance();
        
        $lottery_type_id = isset( $_POST['lottery_type_id'] ) ? absint( $_POST['lottery_type_id'] ) : 0;
        $draw_date       = isset( $_POST['draw_date'] ) ? $this->convert_date_to_db_format( sanitize_text_field( $_POST['draw_date'] ) ) : '';
        $numbers         = isset( $_POST['numbers'] ) ? $lottery_result->sanitize_numbers( $_POST['numbers'] ) : '';
        
        $data = array(
            'lottery_type_id' => $lottery_type_id,
            'draw_date'       => $draw_date,
            'numbers'         => $numbers,
        );
        
        $result = $lottery_result->create( $data );
        
        if ( $result ) {
            $this->add_admin_notice( 'success', __( 'Result added successfully.', 'lottery-results' ) );
        } else {
            $this->add_admin_notice( 'error', __( 'Error adding result. Please check your inputs.', 'lottery-results' ) );
        }
        
        wp_safe_redirect( admin_url( 'admin.php?page=lottery-results-all' ) );
        exit;
    }
    
    /**
     * Handle result update
     */
    private function handle_update_result() {
        $lottery_result = LR_Lottery_Result::get_instance();
        
        $id              = isset( $_POST['result_id'] ) ? absint( $_POST['result_id'] ) : 0;
        $lottery_type_id = isset( $_POST['lottery_type_id'] ) ? absint( $_POST['lottery_type_id'] ) : 0;
        $draw_date       = isset( $_POST['draw_date'] ) ? $this->convert_date_to_db_format( sanitize_text_field( $_POST['draw_date'] ) ) : '';
        $numbers         = isset( $_POST['numbers'] ) ? $lottery_result->sanitize_numbers( $_POST['numbers'] ) : '';
        
        if ( ! $id ) {
            $this->add_admin_notice( 'error', __( 'Invalid result.', 'lottery-results' ) );
            wp_safe_redirect( admin_url( 'admin.php?page=lottery-results-all' ) );
            exit;
        }
        
        $data = array(
            'lottery_type_id' => $lottery_type_id,
            'draw_date'       => $draw_date,
            'numbers'         => $numbers,
        );
        
        $result = $lottery_result->update( $id, $data );
        
        if ( $result ) {
            $this->add_admin_notice( 'success', __( 'Result updated successfully.', 'lottery-results' ) );
        } else {
            $this->add_admin_notice( 'error', __( 'Error updating result. Please check your inputs.', 'lottery-results' ) );
        }
        
        wp_safe_redirect( admin_url( 'admin.php?page=lottery-results-all' ) );
        exit;
    }
    
    /**
     * Handle result deletion
     */
    private function handle_delete_result() {
        $id = isset( $_GET['result_id'] ) ? absint( $_GET['result_id'] ) : 0;
        
        if ( ! $id || ! check_admin_referer( 'delete_result_' . $id ) ) {
            wp_die( esc_html__( 'Security check failed.', 'lottery-results' ) );
        }
        
        $lottery_result = LR_Lottery_Result::get_instance();
        $result         = $lottery_result->delete( $id );
        
        if ( $result ) {
            $this->add_admin_notice( 'success', __( 'Result deleted successfully.', 'lottery-results' ) );
        } else {
            $this->add_admin_notice( 'error', __( 'Error deleting result.', 'lottery-results' ) );
        }
        
        wp_safe_redirect( admin_url( 'admin.php?page=lottery-results-all' ) );
        exit;
    }
    
    /**
     * Handle bulk delete results
     */
    private function handle_bulk_delete_results() {
        if ( ! isset( $_POST['result_ids'] ) || ! is_array( $_POST['result_ids'] ) ) {
            $this->add_admin_notice( 'error', __( 'No results selected.', 'lottery-results' ) );
            wp_safe_redirect( admin_url( 'admin.php?page=lottery-results-all' ) );
            exit;
        }
        
        $lottery_result = LR_Lottery_Result::get_instance();
        $ids            = array_map( 'absint', $_POST['result_ids'] );
        $deleted        = $lottery_result->delete_multiple( $ids );
        
        if ( $deleted > 0 ) {
            /* translators: %d: number of deleted results */
            $this->add_admin_notice( 'success', sprintf( __( '%d result(s) deleted successfully.', 'lottery-results' ), $deleted ) );
        } else {
            $this->add_admin_notice( 'error', __( 'Error deleting results.', 'lottery-results' ) );
        }
        
        wp_safe_redirect( admin_url( 'admin.php?page=lottery-results-all' ) );
        exit;
    }
    
    /**
     * Handle settings save
     */
    private function handle_save_settings() {
        // General settings
        if ( isset( $_POST['results_per_page'] ) ) {
            update_option( 'lr_results_per_page', absint( $_POST['results_per_page'] ) );
        }
        
        if ( isset( $_POST['sort_order'] ) ) {
            $sort_order = sanitize_text_field( $_POST['sort_order'] );
            if ( in_array( $sort_order, array( 'ASC', 'DESC' ), true ) ) {
                update_option( 'lr_sort_order', $sort_order );
            }
        }
        
        update_option( 'lr_enable_search', isset( $_POST['enable_search'] ) ? '1' : '0' );
        
        if ( isset( $_POST['date_format'] ) ) {
            $date_format = sanitize_text_field( $_POST['date_format'] );
            if ( in_array( $date_format, array( 'DD-MM-YYYY', 'MM-DD-YYYY', 'YYYY-MM-DD' ), true ) ) {
                update_option( 'lr_date_format', $date_format );
            }
        }
        
        if ( isset( $_POST['language'] ) ) {
            $language = sanitize_text_field( $_POST['language'] );
            if ( in_array( $language, array( 'en_US', 'es_ES' ), true ) ) {
                update_option( 'lr_language', $language );
            }
        }
        
        $this->add_admin_notice( 'success', __( 'Settings saved successfully.', 'lottery-results' ) );
        
        wp_safe_redirect( admin_url( 'admin.php?page=lottery-results-settings' ) );
        exit;
    }
    
    /**
     * Handle API key regeneration
     */
    private function handle_regenerate_api_key() {
        $new_api_key = wp_generate_password( 32, false );
        update_option( 'lr_api_key', $new_api_key );
        
        $this->add_admin_notice( 'success', __( 'API Key regenerated successfully. Please update your external applications with the new key.', 'lottery-results' ) );
        
        wp_safe_redirect( admin_url( 'admin.php?page=lottery-results-settings' ) );
        exit;
    }
    
    /**
     * Handle CSV export
     */
    public function handle_csv_export() {
        if ( ! isset( $_GET['action'] ) || 'export_csv' !== $_GET['action'] ) {
            return;
        }
        
        if ( ! isset( $_GET['page'] ) || ! in_array( $_GET['page'], array( 'lottery-results', 'lottery-results-all' ), true ) ) {
            return;
        }
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to export data.', 'lottery-results' ) );
        }
        
        if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'export_csv' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'lottery-results' ) );
        }
        
        $lottery_type_id = isset( $_GET['lottery_type_id'] ) ? absint( $_GET['lottery_type_id'] ) : 0;
        
        $this->export_csv( $lottery_type_id );
    }
    
    /**
     * Export results to CSV
     *
     * @param int $lottery_type_id Optional lottery type ID to filter.
     */
    private function export_csv( $lottery_type_id = 0 ) {
        $lottery_result = LR_Lottery_Result::get_instance();
        $results        = $lottery_result->get_for_export( $lottery_type_id );
        
        $filename = 'lottery-results';
        if ( $lottery_type_id > 0 ) {
            $lottery_type = LR_Lottery_Type::get_instance()->get( $lottery_type_id );
            if ( $lottery_type ) {
                $filename .= '-' . $lottery_type->slug;
            }
        }
        $filename .= '-' . gmdate( 'Y-m-d' ) . '.csv';
        
        // Set headers for CSV download
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=' . $filename );
        header( 'Pragma: no-cache' );
        header( 'Expires: 0' );
        
        // Output BOM for UTF-8
        echo "\xEF\xBB\xBF";
        
        // Open output stream
        $output = fopen( 'php://output', 'w' );
        
        // Add CSV headers
        fputcsv( $output, array(
            __( 'ID', 'lottery-results' ),
            __( 'Lottery', 'lottery-results' ),
            __( 'Date', 'lottery-results' ),
            __( 'Numbers', 'lottery-results' ),
            __( 'Created At', 'lottery-results' ),
            __( 'Updated At', 'lottery-results' ),
        ) );
        
        // Add data rows
        foreach ( $results as $result ) {
            fputcsv( $output, array(
                    $result->id,
                $result->lottery_name,
                    $result->draw_date,
                LR_Lottery_Result::get_instance()->format_numbers( $result->numbers ),
                    $result->created_at,
                    $result->updated_at,
            ) );
        }
        
        fclose( $output );
        exit;
    }
    
    /**
     * Render lotteries page
     */
    public function render_lotteries_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        
        // Ensure database tables exist
        $this->ensure_database_tables();
        
        $this->display_admin_notices();
        
        $lottery_type  = LR_Lottery_Type::get_instance();
        $lottery_types = $lottery_type->get_all();
        $edit_lottery  = null;
        
        // Check if editing
        if ( isset( $_GET['action'] ) && 'edit' === $_GET['action'] && isset( $_GET['lottery_id'] ) ) {
            $edit_lottery = $lottery_type->get( absint( $_GET['lottery_id'] ) );
        }
        
        include LR_PLUGIN_DIR . 'admin/views/lotteries.php';
    }
    
    /**
     * Ensure database tables exist
     */
    private function ensure_database_tables() {
        global $wpdb;
        
        $types_table = $wpdb->prefix . 'lottery_types';
        $results_table = $wpdb->prefix . 'lottery_results';
        
        // Check if tables exist
        $types_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $types_table ) );
        $results_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $results_table ) );
        
        if ( ! $types_exists || ! $results_exists ) {
            // Create tables
            LR_Database::get_instance()->create_tables();
            
            // Show notice
            $this->add_admin_notice( 'info', __( 'Database tables have been created.', 'lottery-results' ) );
        }
    }
    
    /**
     * Render results page
     */
    public function render_results_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        
        $this->display_admin_notices();
        
        $lottery_type   = LR_Lottery_Type::get_instance();
        $lottery_result = LR_Lottery_Result::get_instance();
        $lottery_types  = $lottery_type->get_all();
        
        // Pagination and filters
        $per_page        = get_option( 'lr_results_per_page', 10 );
        $page            = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1;
        $lottery_type_id = isset( $_GET['lottery_type_id'] ) ? absint( $_GET['lottery_type_id'] ) : 0;
        $search_date     = isset( $_GET['search_date'] ) ? sanitize_text_field( $_GET['search_date'] ) : '';
        $search_numbers  = isset( $_GET['search_numbers'] ) ? sanitize_text_field( $_GET['search_numbers'] ) : '';
        
        $results_data = $lottery_result->get_results( array(
            'per_page'        => $per_page,
            'page'            => $page,
            'lottery_type_id' => $lottery_type_id,
            'search_date'     => $search_date,
            'search_numbers'  => $search_numbers,
        ) );
        
        // Get result being edited
        $edit_result = null;
        if ( isset( $_GET['action'] ) && 'edit' === $_GET['action'] && isset( $_GET['result_id'] ) ) {
            $edit_result = $lottery_result->get( absint( $_GET['result_id'] ) );
        }
        
        include LR_PLUGIN_DIR . 'admin/views/results.php';
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        
        $this->display_admin_notices();
        
        include LR_PLUGIN_DIR . 'admin/views/settings.php';
    }
    
    /**
     * Get settings from POST data
     *
     * @return array Settings array.
     */
    private function get_settings_from_post() {
        $settings = LR_Database::get_default_settings();
        
        // Display settings
        if ( isset( $_POST['settings_display_title'] ) ) {
            $settings['display']['title'] = sanitize_text_field( $_POST['settings_display_title'] );
        }
        $settings['display']['show_title'] = isset( $_POST['settings_display_show_title'] );
        $settings['display']['show_date']  = isset( $_POST['settings_display_show_date'] );
        if ( isset( $_POST['settings_display_date_format'] ) ) {
            $settings['display']['date_format'] = sanitize_text_field( $_POST['settings_display_date_format'] );
        }
        
        // Ball settings
        if ( isset( $_POST['settings_balls_size'] ) ) {
            $settings['balls']['size'] = sanitize_text_field( $_POST['settings_balls_size'] );
        }
        if ( isset( $_POST['settings_balls_color_filled'] ) ) {
            $color = sanitize_hex_color( $_POST['settings_balls_color_filled'] );
            $settings['balls']['color_filled'] = $color ? $color : '#E31E24';
        }
        if ( isset( $_POST['settings_balls_color_empty'] ) ) {
            $color = sanitize_hex_color( $_POST['settings_balls_color_empty'] );
            $settings['balls']['color_empty'] = $color ? $color : '#d1d5db';
        }
        if ( isset( $_POST['settings_balls_text_color'] ) ) {
            $color = sanitize_hex_color( $_POST['settings_balls_text_color'] );
            $settings['balls']['text_color'] = $color ? $color : '#ffffff';
        }
        if ( isset( $_POST['settings_balls_text_color_empty'] ) ) {
            $color = sanitize_hex_color( $_POST['settings_balls_text_color_empty'] );
            $settings['balls']['text_color_empty'] = $color ? $color : '#6b7280';
        }
        if ( isset( $_POST['settings_balls_border_radius'] ) ) {
            $settings['balls']['border_radius'] = sanitize_text_field( $_POST['settings_balls_border_radius'] );
        }
        if ( isset( $_POST['settings_balls_border_width'] ) ) {
            $settings['balls']['border_width'] = absint( $_POST['settings_balls_border_width'] );
        }
        if ( isset( $_POST['settings_balls_border_color'] ) ) {
            $color = sanitize_hex_color( $_POST['settings_balls_border_color'] );
            $settings['balls']['border_color'] = $color ? $color : '#000000';
        }
        if ( isset( $_POST['settings_balls_spacing'] ) ) {
            $settings['balls']['spacing'] = absint( $_POST['settings_balls_spacing'] );
        }
        $settings['balls']['shadow']    = isset( $_POST['settings_balls_shadow'] );
        $settings['balls']['animation'] = isset( $_POST['settings_balls_animation'] );
        
        // Table settings
        if ( isset( $_POST['settings_table_header_bg'] ) ) {
            $color = sanitize_hex_color( $_POST['settings_table_header_bg'] );
            $settings['table']['header_bg'] = $color ? $color : '#f3f4f6';
        }
        if ( isset( $_POST['settings_table_header_text'] ) ) {
            $color = sanitize_hex_color( $_POST['settings_table_header_text'] );
            $settings['table']['header_text'] = $color ? $color : '#374151';
        }
        if ( isset( $_POST['settings_table_row_hover'] ) ) {
            $color = sanitize_hex_color( $_POST['settings_table_row_hover'] );
            $settings['table']['row_hover'] = $color ? $color : '#f9fafb';
        }
        if ( isset( $_POST['settings_table_border_color'] ) ) {
            $color = sanitize_hex_color( $_POST['settings_table_border_color'] );
            $settings['table']['border_color'] = $color ? $color : '#e5e7eb';
        }
        if ( isset( $_POST['settings_table_numbers_font'] ) ) {
            $settings['table']['numbers_font'] = sanitize_text_field( $_POST['settings_table_numbers_font'] );
        }
        if ( isset( $_POST['settings_table_numbers_color'] ) ) {
            $color = sanitize_hex_color( $_POST['settings_table_numbers_color'] );
            $settings['table']['numbers_color'] = $color ? $color : '#1e3a8a';
        }
        
        return $settings;
    }
    
    /**
     * Convert date from DD/MM/YYYY to YYYY-MM-DD format
     *
     * @param string $date Date in DD/MM/YYYY format.
     * @return string Date in YYYY-MM-DD format.
     */
    public function convert_date_to_db_format( $date ) {
        // If already in YYYY-MM-DD format, return as is
        if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
            return $date;
        }
        
        // Convert DD/MM/YYYY to YYYY-MM-DD
        if ( preg_match( '/^(\d{2})\/(\d{2})\/(\d{4})$/', $date, $matches ) ) {
            return $matches[3] . '-' . $matches[2] . '-' . $matches[1];
        }
        
        // Convert DD-MM-YYYY to YYYY-MM-DD
        if ( preg_match( '/^(\d{2})-(\d{2})-(\d{4})$/', $date, $matches ) ) {
            return $matches[3] . '-' . $matches[2] . '-' . $matches[1];
        }
        
        return $date;
    }
    
    /**
     * Convert date from YYYY-MM-DD to display format
     *
     * @param string $date Date in YYYY-MM-DD format.
     * @return string Date in display format.
     */
    public static function convert_date_to_display_format( $date ) {
        if ( empty( $date ) || '0000-00-00' === $date ) {
            return '';
        }
        
        // If already in DD/MM/YYYY format, return as is
        if ( preg_match( '/^\d{2}\/\d{2}\/\d{4}$/', $date ) ) {
            return $date;
        }
        
        // Convert YYYY-MM-DD to DD/MM/YYYY
        if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches ) ) {
            return $matches[3] . '/' . $matches[2] . '/' . $matches[1];
        }
        
        return $date;
    }
    
    /**
     * Add admin notice
     *
     * @param string $type    Notice type (success, error, warning, info).
     * @param string $message Notice message.
     */
    private function add_admin_notice( $type, $message ) {
        set_transient( 'lr_admin_notice', array(
            'type'    => $type,
            'message' => $message,
        ), 30 );
    }
    
    /**
     * Display admin notices
     */
    private function display_admin_notices() {
        $notice = get_transient( 'lr_admin_notice' );
        
        if ( $notice ) {
            delete_transient( 'lr_admin_notice' );
            $notice_class = 'success' === $notice['type'] ? 'notice-success' : 'notice-error';
            if ( 'warning' === $notice['type'] ) {
                $notice_class = 'notice-warning';
            } elseif ( 'info' === $notice['type'] ) {
                $notice_class = 'notice-info';
            }
            printf(
                '<div class="notice %s is-dismissible"><p>%s</p></div>',
                esc_attr( $notice_class ),
                esc_html( $notice['message'] )
            );
        }
    }
}
