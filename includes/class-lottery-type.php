<?php
/**
 * Lottery Type model class
 *
 * @package Lottery_Results
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Lottery Type class - handles CRUD operations for lottery types
 */
class LR_Lottery_Type {
    
    /**
     * Instance of this class
     *
     * @var LR_Lottery_Type
     */
    private static $instance = null;
    
    /**
     * Table name
     *
     * @var string
     */
    private $table_name;
    
    /**
     * Get instance of this class
     *
     * @return LR_Lottery_Type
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
        $this->table_name = LR_Database::get_instance()->get_types_table();
    }
    
    /**
     * Get table name
     *
     * @return string
     */
    public function get_table_name() {
        return $this->table_name;
    }
    
    /**
     * Ensure the table exists
     */
    private function ensure_table_exists() {
        global $wpdb;
        
        // Check if table exists
        $table_exists = $wpdb->get_var( $wpdb->prepare(
            "SHOW TABLES LIKE %s",
            $this->table_name
        ) );
        
        if ( ! $table_exists ) {
            // Force table creation
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                error_log( 'LR: Table ' . $this->table_name . ' does not exist. Creating...' );
            }
            LR_Database::get_instance()->create_tables();
            
            // Verify it was created
            $table_exists_now = $wpdb->get_var( $wpdb->prepare(
                "SHOW TABLES LIKE %s",
                $this->table_name
            ) );
            
            if ( ! $table_exists_now && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                error_log( 'LR: Failed to create table ' . $this->table_name );
                error_log( 'wpdb last error: ' . $wpdb->last_error );
            }
        }
    }
    
    /**
     * Create a new lottery type
     *
     * @param array $data Lottery type data.
     * @return int|false Insert ID or false on failure.
     */
    public function create( $data ) {
        global $wpdb;
        
        // Ensure table exists
        $this->ensure_table_exists();
        
        $name       = isset( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '';
        $slug       = isset( $data['slug'] ) ? sanitize_title( $data['slug'] ) : sanitize_title( $name );
        $ball_count = isset( $data['ball_count'] ) ? absint( $data['ball_count'] ) : 3;
        $settings   = isset( $data['settings'] ) ? $data['settings'] : LR_Database::get_default_settings();
        
        // Validate required fields
        if ( empty( $name ) || empty( $slug ) ) {
            return false;
        }
        
        // Validate ball count (1-99)
        if ( $ball_count < 1 || $ball_count > 99 ) {
            return false;
        }
        
        // Check for duplicate slug
        if ( $this->get_by_slug( $slug ) ) {
            return false;
        }
        
        // Merge with default settings
        $default_settings = LR_Database::get_default_settings();
        $settings = $this->merge_settings( $default_settings, $settings );
        
        // Set display title if not provided
        if ( empty( $settings['display']['title'] ) ) {
            $settings['display']['title'] = $name;
        }
        
        $now = current_time( 'mysql' );
        
        $result = $wpdb->insert(
            $this->table_name,
            array(
                'name'       => $name,
                'slug'       => $slug,
                'ball_count' => $ball_count,
                'settings'   => wp_json_encode( $settings ),
                'created_at' => $now,
                'updated_at' => $now,
            ),
            array( '%s', '%s', '%d', '%s', '%s', '%s' )
        );
        
        if ( false === $result ) {
            // Log the error for debugging
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                error_log( 'LR_Lottery_Type::create() failed. Table: ' . $this->table_name );
                error_log( 'wpdb last error: ' . $wpdb->last_error );
                error_log( 'wpdb last query: ' . $wpdb->last_query );
            }
            return false;
        }
        
        return $wpdb->insert_id;
    }
    
    /**
     * Update a lottery type
     *
     * @param int   $id   Lottery type ID.
     * @param array $data Lottery type data.
     * @return bool Success.
     */
    public function update( $id, $data ) {
        global $wpdb;
        
        $id = absint( $id );
        
        if ( ! $id ) {
            return false;
        }
        
        // Get existing lottery type
        $existing = $this->get( $id );
        if ( ! $existing ) {
            return false;
        }
        
        $update_data   = array();
        $update_format = array();
        
        // Update name
        if ( isset( $data['name'] ) ) {
            $update_data['name'] = sanitize_text_field( $data['name'] );
            $update_format[]     = '%s';
        }
        
        // Update slug
        if ( isset( $data['slug'] ) ) {
            $new_slug = sanitize_title( $data['slug'] );
            // Check for duplicate slug (excluding current)
            $existing_slug = $this->get_by_slug( $new_slug );
            if ( $existing_slug && $existing_slug->id != $id ) {
                return false;
            }
            $update_data['slug'] = $new_slug;
            $update_format[]     = '%s';
        }
        
        // Update ball count
        if ( isset( $data['ball_count'] ) ) {
            $ball_count = absint( $data['ball_count'] );
            if ( $ball_count < 1 || $ball_count > 99 ) {
                return false;
            }
            $update_data['ball_count'] = $ball_count;
            $update_format[]           = '%d';
        }
        
        // Update settings
        if ( isset( $data['settings'] ) ) {
            $current_settings = json_decode( $existing->settings, true );
            if ( ! is_array( $current_settings ) ) {
                $current_settings = LR_Database::get_default_settings();
            }
            $update_data['settings'] = wp_json_encode( $this->merge_settings( $current_settings, $data['settings'] ) );
            $update_format[]         = '%s';
        }
        
        if ( empty( $update_data ) ) {
            return true; // Nothing to update
        }
        
        $update_data['updated_at'] = current_time( 'mysql' );
        $update_format[]           = '%s';
        
        $result = $wpdb->update(
            $this->table_name,
            $update_data,
            array( 'id' => $id ),
            $update_format,
            array( '%d' )
        );
        
        return false !== $result;
    }
    
    /**
     * Delete a lottery type
     *
     * @param int  $id              Lottery type ID.
     * @param bool $delete_results  Whether to delete associated results.
     * @return bool Success.
     */
    public function delete( $id, $delete_results = true ) {
        global $wpdb;
        
        $id = absint( $id );
        
        if ( ! $id ) {
            return false;
        }
        
        // Delete associated results if requested
        if ( $delete_results ) {
            $results_table = LR_Database::get_instance()->get_results_table();
            $wpdb->delete(
                $results_table,
                array( 'lottery_type_id' => $id ),
                array( '%d' )
            );
        }
        
        // Delete the lottery type
        $result = $wpdb->delete(
            $this->table_name,
            array( 'id' => $id ),
            array( '%d' )
        );
        
        return false !== $result;
    }
    
    /**
     * Get a lottery type by ID
     *
     * @param int $id Lottery type ID.
     * @return object|null Lottery type object or null.
     */
    public function get( $id ) {
        global $wpdb;
        
        $id = absint( $id );
        
        if ( ! $id ) {
            return null;
        }
        
        $result = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE id = %d",
                $id
            )
        );
        
        return $result;
    }
    
    /**
     * Get a lottery type by slug
     *
     * @param string $slug Lottery type slug.
     * @return object|null Lottery type object or null.
     */
    public function get_by_slug( $slug ) {
        global $wpdb;
        
        $slug = sanitize_title( $slug );
        
        if ( empty( $slug ) ) {
            return null;
        }
        
        $result = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE slug = %s",
                $slug
            )
        );
        
        return $result;
    }
    
    /**
     * Get all lottery types
     *
     * @param array $args Query arguments.
     * @return array Array of lottery type objects.
     */
    public function get_all( $args = array() ) {
        global $wpdb;
        
        $defaults = array(
            'orderby' => 'name',
            'order'   => 'ASC',
        );
        
        $args = wp_parse_args( $args, $defaults );
        
        // Validate orderby
        $allowed_orderby = array( 'id', 'name', 'slug', 'ball_count', 'created_at', 'updated_at' );
        $orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'name';
        $order           = 'DESC' === strtoupper( $args['order'] ) ? 'DESC' : 'ASC';
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $results = $wpdb->get_results(
            "SELECT * FROM {$this->table_name} ORDER BY {$orderby} {$order}"
        );
        
        return $results ? $results : array();
    }
    
    /**
     * Get lottery type count
     *
     * @return int
     */
    public function count() {
        global $wpdb;
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table_name}" );
    }
    
    /**
     * Get parsed settings for a lottery type
     *
     * @param int|object $lottery Lottery type ID or object.
     * @return array Settings array.
     */
    public function get_settings( $lottery ) {
        if ( is_numeric( $lottery ) ) {
            $lottery = $this->get( $lottery );
        }
        
        if ( ! $lottery ) {
            return LR_Database::get_default_settings();
        }
        
        $settings = json_decode( $lottery->settings, true );
        
        if ( ! is_array( $settings ) ) {
            return LR_Database::get_default_settings();
        }
        
        // Merge with defaults to ensure all keys exist
        return $this->merge_settings( LR_Database::get_default_settings(), $settings );
    }
    
    /**
     * Recursively merge settings arrays
     *
     * @param array $default Default settings.
     * @param array $custom  Custom settings.
     * @return array Merged settings.
     */
    private function merge_settings( $default, $custom ) {
        if ( ! is_array( $custom ) ) {
            return $default;
        }
        
        $merged = $default;
        
        foreach ( $custom as $key => $value ) {
            if ( is_array( $value ) && isset( $merged[ $key ] ) && is_array( $merged[ $key ] ) ) {
                $merged[ $key ] = $this->merge_settings( $merged[ $key ], $value );
            } else {
                $merged[ $key ] = $value;
            }
        }
        
        return $merged;
    }
    
    /**
     * Generate unique slug from name
     *
     * @param string $name Base name for slug.
     * @param int    $exclude_id ID to exclude from duplicate check.
     * @return string Unique slug.
     */
    public function generate_unique_slug( $name, $exclude_id = 0 ) {
        $slug          = sanitize_title( $name );
        $original_slug = $slug;
        $counter       = 1;
        
        while ( true ) {
            $existing = $this->get_by_slug( $slug );
            
            if ( ! $existing || ( $exclude_id && $existing->id == $exclude_id ) ) {
                break;
            }
            
            $slug = $original_slug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }
}

