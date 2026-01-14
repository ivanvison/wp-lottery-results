<?php
/**
 * REST API class
 *
 * @package Lottery_Results
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * REST API class
 */
class LR_REST_API {
    
    /**
     * Namespace for API routes
     *
     * @var string
     */
    private $namespace = 'lottery/v1';
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }
    
    /**
     * Register REST API routes
     */
    public function register_routes() {
        // GET lottery types (public)
        register_rest_route(
            $this->namespace,
            '/types',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'get_lottery_types' ),
                'permission_callback' => '__return_true',
            )
        );
        
        // GET single lottery type (public)
        register_rest_route(
            $this->namespace,
            '/types/(?P<slug>[a-zA-Z0-9-]+)',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'get_lottery_type' ),
                'permission_callback' => '__return_true',
                'args'                => array(
                    'slug' => array(
                        'required'          => true,
                        'type'              => 'string',
                        'sanitize_callback' => 'sanitize_title',
                    ),
                ),
            )
        );
        
        // GET results (public)
        register_rest_route(
            $this->namespace,
            '/results',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'get_results' ),
                'permission_callback' => '__return_true',
                'args'                => array(
                    'lottery'  => array(
                        'required'          => false,
                        'type'              => 'string',
                        'sanitize_callback' => 'sanitize_title',
                    ),
                    'per_page' => array(
                        'required'          => false,
                        'type'              => 'integer',
                        'default'           => 10,
                        'sanitize_callback' => 'absint',
                    ),
                    'page'     => array(
                        'required'          => false,
                        'type'              => 'integer',
                        'default'           => 1,
                        'sanitize_callback' => 'absint',
                    ),
                    'date'     => array(
                        'required'          => false,
                        'type'              => 'string',
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
            )
        );
        
        // POST results (requires API key)
        register_rest_route(
            $this->namespace,
            '/results',
            array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'add_result' ),
                'permission_callback' => array( $this, 'check_permission' ),
                'args'                => array(
                    'lottery_slug' => array(
                        'required'          => false,
                        'type'              => 'string',
                        'sanitize_callback' => 'sanitize_title',
                    ),
                    'lottery_id'   => array(
                        'required'          => false,
                        'type'              => 'integer',
                        'sanitize_callback' => 'absint',
                    ),
                    'draw_date'    => array(
                        'required'          => true,
                        'type'              => 'string',
                        'validate_callback' => array( $this, 'validate_date' ),
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'numbers'      => array(
                        'required'          => true,
                        'type'              => 'string',
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
            )
        );
        
        // Legacy endpoint for backwards compatibility
        register_rest_route(
            $this->namespace,
            '/add-result',
            array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'add_result_legacy' ),
                'permission_callback' => array( $this, 'check_permission' ),
            )
        );
        
        // Legacy GET endpoint
        register_rest_route(
            $this->namespace,
            '/get-results',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'get_results' ),
                'permission_callback' => '__return_true',
            )
        );
    }
    
    /**
     * Check API key permission
     *
     * @param WP_REST_Request $request Request object.
     * @return bool|WP_Error
     */
    public function check_permission( $request ) {
        $api_key = $request->get_header( 'X-API-Key' );
        
        if ( empty( $api_key ) ) {
            return new WP_Error(
                'missing_api_key',
                __( 'API Key is required. Please provide X-API-Key header.', 'lottery-results' ),
                array( 'status' => 403 )
            );
        }
        
        $stored_key = get_option( 'lr_api_key' );
        
        if ( empty( $stored_key ) ) {
            return new WP_Error(
                'api_key_not_configured',
                __( 'API Key is not configured on the server.', 'lottery-results' ),
                array( 'status' => 500 )
            );
        }
        
        // Use hash_equals for timing-attack safe comparison
        $is_valid = hash_equals( $stored_key, $api_key );
        
        // Allow filter to override validation
        $is_valid = apply_filters( 'lr_validate_api_key', $is_valid, $api_key );
        
        if ( ! $is_valid ) {
            $this->log_security_event( 'invalid_api_key', array(
                'ip'         => $this->get_client_ip(),
                'user_agent' => isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : 'Unknown',
            ) );
            
            return new WP_Error(
                'invalid_api_key',
                __( 'Invalid API Key.', 'lottery-results' ),
                array( 'status' => 403 )
            );
        }
        
        // Check rate limit
        if ( ! $this->check_rate_limit() ) {
            return new WP_Error(
                'rate_limit_exceeded',
                __( 'Too many requests. Please try again later.', 'lottery-results' ),
                array( 'status' => 429 )
            );
        }
        
        return true;
    }
    
    /**
     * Validate date parameter
     *
     * @param string          $param   Date parameter.
     * @param WP_REST_Request $request Request object.
     * @param string          $key     Parameter key.
     * @return bool|WP_Error
     */
    public function validate_date( $param, $request, $key ) {
        if ( ! is_string( $param ) ) {
            return new WP_Error(
                'invalid_date',
                __( 'Date must be a string.', 'lottery-results' ),
                array( 'status' => 400 )
            );
        }
        
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $param ) ) {
            return new WP_Error(
                'invalid_date_format',
                __( 'Date must be in YYYY-MM-DD format.', 'lottery-results' ),
                array( 'status' => 400 )
            );
        }
        
        // Validate that it's a valid date
        $date_parts = explode( '-', $param );
        if ( ! checkdate( (int) $date_parts[1], (int) $date_parts[2], (int) $date_parts[0] ) ) {
            return new WP_Error(
                'invalid_date',
                __( 'Invalid date value.', 'lottery-results' ),
                array( 'status' => 400 )
            );
        }
        
        return true;
    }
    
    /**
     * Get all lottery types
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function get_lottery_types( $request ) {
        $lottery_type  = LR_Lottery_Type::get_instance();
        $lottery_types = $lottery_type->get_all();
        
        $formatted = array();
        foreach ( $lottery_types as $lt ) {
            $formatted[] = array(
                'id'         => (int) $lt->id,
                'name'       => $lt->name,
                'slug'       => $lt->slug,
                'ball_count' => (int) $lt->ball_count,
                'created_at' => $lt->created_at,
            );
        }
        
        return new WP_REST_Response( array(
            'success' => true,
            'data'    => $formatted,
            'total'   => count( $formatted ),
        ), 200 );
    }
    
    /**
     * Get single lottery type
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function get_lottery_type( $request ) {
        $slug         = $request->get_param( 'slug' );
        $lottery_type = LR_Lottery_Type::get_instance();
        $lottery      = $lottery_type->get_by_slug( $slug );
        
        if ( ! $lottery ) {
            return new WP_Error(
                'lottery_not_found',
                __( 'Lottery type not found.', 'lottery-results' ),
                array( 'status' => 404 )
            );
        }
        
        $settings = $lottery_type->get_settings( $lottery );
        
        return new WP_REST_Response( array(
            'success' => true,
            'data'    => array(
                'id'         => (int) $lottery->id,
                'name'       => $lottery->name,
                'slug'       => $lottery->slug,
                'ball_count' => (int) $lottery->ball_count,
                'settings'   => $settings,
                'created_at' => $lottery->created_at,
                'updated_at' => $lottery->updated_at,
            ),
        ), 200 );
    }
    
    /**
     * Get results
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function get_results( $request ) {
        $lottery_slug = $request->get_param( 'lottery' );
        $per_page     = $request->get_param( 'per_page' ) ?: 10;
        $page         = $request->get_param( 'page' ) ?: 1;
        $draw_date    = $request->get_param( 'date' ) ?: $request->get_param( 'draw_date' );
        
        $lottery_type_id = 0;
        if ( ! empty( $lottery_slug ) ) {
            $lottery = LR_Lottery_Type::get_instance()->get_by_slug( $lottery_slug );
            if ( $lottery ) {
                $lottery_type_id = $lottery->id;
            }
        }
        
        $lottery_result = LR_Lottery_Result::get_instance();
        $data           = $lottery_result->get_results( array(
            'per_page'        => $per_page,
            'page'            => $page,
            'lottery_type_id' => $lottery_type_id,
            'search_date'     => $draw_date,
        ) );
        
        $formatted = array();
        foreach ( $data['results'] as $result ) {
            $formatted[] = array(
                'id'           => (int) $result->id,
                'lottery_id'   => (int) $result->lottery_type_id,
                'lottery_name' => $result->lottery_name,
                'lottery_slug' => $result->lottery_slug,
                'draw_date'    => $result->draw_date,
                'numbers'      => $lottery_result->parse_numbers( $result->numbers ),
                'numbers_formatted' => $lottery_result->format_numbers( $result->numbers ),
                'created_at'   => $result->created_at,
                'updated_at'   => $result->updated_at,
            );
        }
        
        return new WP_REST_Response( array(
            'success'    => true,
            'data'       => $formatted,
            'pagination' => array(
                'page'        => (int) $data['page'],
                'per_page'    => (int) $data['per_page'],
                'total'       => (int) $data['total'],
                'total_pages' => (int) $data['total_pages'],
            ),
        ), 200 );
    }
    
    /**
     * Add result
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function add_result( $request ) {
        $lottery_slug = $request->get_param( 'lottery_slug' );
        $lottery_id   = $request->get_param( 'lottery_id' );
        $draw_date    = $request->get_param( 'draw_date' );
        $numbers      = $request->get_param( 'numbers' );
        
        // Get lottery type
        $lottery_type = LR_Lottery_Type::get_instance();
        $lottery      = null;
        
        if ( ! empty( $lottery_slug ) ) {
            $lottery = $lottery_type->get_by_slug( $lottery_slug );
        } elseif ( ! empty( $lottery_id ) ) {
            $lottery = $lottery_type->get( $lottery_id );
        }
        
        if ( ! $lottery ) {
            return new WP_Error(
                'lottery_not_found',
                __( 'Lottery type not found. Provide lottery_slug or lottery_id.', 'lottery-results' ),
                array( 'status' => 400 )
            );
        }
        
        // Validate and process numbers
        $lottery_result = LR_Lottery_Result::get_instance();
        $numbers        = $lottery_result->sanitize_numbers( $numbers );
        $numbers_array  = $lottery_result->parse_numbers( $numbers );
        
        // Validate number count
        if ( count( $numbers_array ) !== (int) $lottery->ball_count ) {
            return new WP_Error(
                'invalid_numbers',
                /* translators: %d: expected number of balls */
                sprintf( __( 'Invalid number count. Expected %d numbers.', 'lottery-results' ), $lottery->ball_count ),
                array( 'status' => 400 )
            );
        }
        
        // Validate number range
        foreach ( $numbers_array as $num ) {
            if ( $num < 0 || $num > 99 ) {
                return new WP_Error(
                    'invalid_number_range',
                    __( 'Numbers must be between 0 and 99.', 'lottery-results' ),
                    array( 'status' => 400 )
                );
            }
        }
        
        // Check if result exists for this date and lottery
        $existing = $lottery_result->get_by_lottery_and_date( $lottery->id, $draw_date );
        
        if ( $existing ) {
            // Update existing
            $success = $lottery_result->update( $existing->id, array(
                'numbers' => $numbers,
            ) );
            
            if ( ! $success ) {
                return new WP_Error(
                    'update_failed',
                    __( 'Failed to update result.', 'lottery-results' ),
                    array( 'status' => 500 )
                );
            }
            
            $result_id = $existing->id;
            $action    = 'updated';
        } else {
            // Create new
            $result_id = $lottery_result->create( array(
                'lottery_type_id' => $lottery->id,
                'draw_date'       => $draw_date,
                'numbers'         => $numbers,
            ) );
            
            if ( ! $result_id ) {
                return new WP_Error(
                    'create_failed',
                    __( 'Failed to create result.', 'lottery-results' ),
                    array( 'status' => 500 )
                );
            }
            
            $action = 'created';
        }
        
        // Get the saved result
        $saved_result = $lottery_result->get( $result_id );
        
        $response_data = array(
            'id'           => (int) $saved_result->id,
            'lottery_id'   => (int) $lottery->id,
            'lottery_slug' => $lottery->slug,
            'lottery_name' => $lottery->name,
            'draw_date'    => $saved_result->draw_date,
            'numbers'      => $lottery_result->parse_numbers( $saved_result->numbers ),
            'action'       => $action,
        );
        
        // Fire action hook
        do_action( 'lr_result_added', $response_data );
        
        return new WP_REST_Response( array(
            'success' => true,
            'message' => 'created' === $action
                ? __( 'Result added successfully.', 'lottery-results' )
                : __( 'Result updated successfully.', 'lottery-results' ),
            'data'    => $response_data,
        ), 'created' === $action ? 201 : 200 );
    }
    
    /**
     * Add result (legacy endpoint for backwards compatibility)
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function add_result_legacy( $request ) {
        // Map old parameters to new format
        $params = $request->get_params();
        
        // If old format with number_1, number_2, number_3
        if ( isset( $params['number_1'] ) ) {
            $numbers = array();
            $i       = 1;
            while ( isset( $params[ 'number_' . $i ] ) ) {
                $numbers[] = absint( $params[ 'number_' . $i ] );
                $i++;
            }
            $request->set_param( 'numbers', implode( ',', $numbers ) );
        }
        
        // Map draw_time to lottery_slug if it matches old format
        if ( isset( $params['draw_time'] ) && ! isset( $params['lottery_slug'] ) && ! isset( $params['lottery_id'] ) ) {
            // Try to find a lottery type, fallback to first available
            $lottery_types = LR_Lottery_Type::get_instance()->get_all();
            if ( ! empty( $lottery_types ) ) {
                $request->set_param( 'lottery_id', $lottery_types[0]->id );
            }
        }
        
        return $this->add_result( $request );
    }
    
    /**
     * Get client IP address
     *
     * @return string Client IP.
     */
    private function get_client_ip() {
        $ip_keys = array(
            'HTTP_CF_CONNECTING_IP', // Cloudflare
            'HTTP_X_REAL_IP',
            'HTTP_X_FORWARDED_FOR',
            'REMOTE_ADDR',
        );
        
        foreach ( $ip_keys as $key ) {
            if ( ! empty( $_SERVER[ $key ] ) ) {
                $ip = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
                // Handle comma-separated IPs (X-Forwarded-For)
                if ( strpos( $ip, ',' ) !== false ) {
                    $ip = trim( explode( ',', $ip )[0] );
                }
                // Validate IP
                if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
                    return $ip;
                }
            }
        }
        
        return '0.0.0.0';
    }
    
    /**
     * Check rate limiting
     *
     * @return bool True if within limits.
     */
    private function check_rate_limit() {
        $ip            = $this->get_client_ip();
        $transient_key = 'lr_api_rate_' . md5( $ip );
        $attempts      = get_transient( $transient_key );
        
        // Allow 60 requests per hour per IP (configurable via filter)
        $max_attempts = apply_filters( 'lr_api_rate_limit', 60 );
        $time_window  = apply_filters( 'lr_api_rate_limit_window', HOUR_IN_SECONDS );
        
        if ( false === $attempts ) {
            set_transient( $transient_key, 1, $time_window );
            return true;
        }
        
        if ( $attempts >= $max_attempts ) {
            $this->log_security_event( 'rate_limit_exceeded', array(
                'ip'       => $ip,
                'attempts' => $attempts,
            ) );
            return false;
        }
        
        set_transient( $transient_key, $attempts + 1, $time_window );
        return true;
    }
    
    /**
     * Log security events
     *
     * @param string $event_type Event type.
     * @param array  $data       Additional data.
     */
    private function log_security_event( $event_type, $data = array() ) {
        if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
            return;
        }
        
        $log_entry = array(
            'timestamp' => current_time( 'mysql' ),
            'event'     => sanitize_text_field( $event_type ),
            'data'      => $data,
        );
        
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        error_log( 'LR Security Event: ' . wp_json_encode( $log_entry ) );
        
        // Allow other plugins to hook into security events
        do_action( 'lr_security_event', $event_type, $data );
    }
}
