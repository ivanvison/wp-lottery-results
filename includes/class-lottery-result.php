<?php
/**
 * Lottery Result model class
 *
 * @package Lottery_Results
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Lottery Result class - handles CRUD operations for lottery results
 */
class LR_Lottery_Result {
    
    /**
     * Instance of this class
     *
     * @var LR_Lottery_Result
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
     * @return LR_Lottery_Result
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
        $this->table_name = LR_Database::get_instance()->get_results_table();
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
     * Create a new lottery result
     *
     * @param array $data Result data.
     * @return int|false Insert ID or false on failure.
     */
    public function create( $data ) {
        global $wpdb;
        
        $lottery_type_id = isset( $data['lottery_type_id'] ) ? absint( $data['lottery_type_id'] ) : 0;
        $draw_date       = isset( $data['draw_date'] ) ? sanitize_text_field( $data['draw_date'] ) : '';
        $numbers         = isset( $data['numbers'] ) ? $this->sanitize_numbers( $data['numbers'] ) : '';
        
        // Validate required fields
        if ( ! $lottery_type_id || empty( $draw_date ) || empty( $numbers ) ) {
            return false;
        }
        
        // Validate lottery type exists
        $lottery_type = LR_Lottery_Type::get_instance()->get( $lottery_type_id );
        if ( ! $lottery_type ) {
            return false;
        }
        
        // Validate date format
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $draw_date ) ) {
            return false;
        }
        
        // Validate number count matches lottery type
        $numbers_array = $this->parse_numbers( $numbers );
        if ( count( $numbers_array ) !== (int) $lottery_type->ball_count ) {
            return false;
        }
        
        // Validate each number is within range (0-99)
        foreach ( $numbers_array as $num ) {
            if ( $num < 0 || $num > 99 ) {
                return false;
            }
        }
        
        $now = current_time( 'mysql' );
        
        $result = $wpdb->insert(
            $this->table_name,
            array(
                'lottery_type_id' => $lottery_type_id,
                'draw_date'       => $draw_date,
                'numbers'         => $numbers,
                'created_at'      => $now,
                'updated_at'      => $now,
            ),
            array( '%d', '%s', '%s', '%s', '%s' )
        );
        
        if ( false === $result ) {
            return false;
        }
        
        return $wpdb->insert_id;
    }
    
    /**
     * Update a lottery result
     *
     * @param int   $id   Result ID.
     * @param array $data Result data.
     * @return bool Success.
     */
    public function update( $id, $data ) {
        global $wpdb;
        
        $id = absint( $id );
        
        if ( ! $id ) {
            return false;
        }
        
        // Get existing result
        $existing = $this->get( $id );
        if ( ! $existing ) {
            return false;
        }
        
        $update_data   = array();
        $update_format = array();
        
        // Get lottery type for validation
        $lottery_type_id = isset( $data['lottery_type_id'] ) ? absint( $data['lottery_type_id'] ) : $existing->lottery_type_id;
        $lottery_type    = LR_Lottery_Type::get_instance()->get( $lottery_type_id );
        
        if ( ! $lottery_type ) {
            return false;
        }
        
        // Update lottery type
        if ( isset( $data['lottery_type_id'] ) && $data['lottery_type_id'] != $existing->lottery_type_id ) {
            $update_data['lottery_type_id'] = $lottery_type_id;
            $update_format[]                = '%d';
        }
        
        // Update draw date
        if ( isset( $data['draw_date'] ) ) {
            $draw_date = sanitize_text_field( $data['draw_date'] );
            if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $draw_date ) ) {
                return false;
            }
            $update_data['draw_date'] = $draw_date;
            $update_format[]          = '%s';
        }
        
        // Update numbers
        if ( isset( $data['numbers'] ) ) {
            $numbers       = $this->sanitize_numbers( $data['numbers'] );
            $numbers_array = $this->parse_numbers( $numbers );
            
            // Validate number count matches lottery type
            if ( count( $numbers_array ) !== (int) $lottery_type->ball_count ) {
                return false;
            }
            
            // Validate each number is within range (0-99)
            foreach ( $numbers_array as $num ) {
                if ( $num < 0 || $num > 99 ) {
                    return false;
                }
            }
            
            $update_data['numbers'] = $numbers;
            $update_format[]        = '%s';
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
     * Delete a lottery result
     *
     * @param int $id Result ID.
     * @return bool Success.
     */
    public function delete( $id ) {
        global $wpdb;
        
        $id = absint( $id );
        
        if ( ! $id ) {
            return false;
        }
        
        $result = $wpdb->delete(
            $this->table_name,
            array( 'id' => $id ),
            array( '%d' )
        );
        
        return false !== $result;
    }
    
    /**
     * Delete multiple lottery results
     *
     * @param array $ids Array of result IDs.
     * @return int Number of deleted results.
     */
    public function delete_multiple( $ids ) {
        global $wpdb;
        
        if ( ! is_array( $ids ) || empty( $ids ) ) {
            return 0;
        }
        
        $deleted = 0;
        
        foreach ( $ids as $id ) {
            if ( $this->delete( absint( $id ) ) ) {
                $deleted++;
            }
        }
        
        return $deleted;
    }
    
    /**
     * Get a lottery result by ID
     *
     * @param int $id Result ID.
     * @return object|null Result object or null.
     */
    public function get( $id ) {
        global $wpdb;
        
        $id = absint( $id );
        
        if ( ! $id ) {
            return null;
        }
        
        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE id = %d",
                $id
            )
        );
    }
    
    /**
     * Get latest result for a lottery type
     *
     * @param int $lottery_type_id Lottery type ID.
     * @return object|null Result object or null.
     */
    public function get_latest( $lottery_type_id ) {
        global $wpdb;
        
        $lottery_type_id = absint( $lottery_type_id );
        
        if ( ! $lottery_type_id ) {
            return null;
        }
        
        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE lottery_type_id = %d ORDER BY draw_date DESC, id DESC LIMIT 1",
                $lottery_type_id
            )
        );
    }
    
    /**
     * Get result by lottery type and date
     *
     * @param int    $lottery_type_id Lottery type ID.
     * @param string $draw_date       Draw date in YYYY-MM-DD format.
     * @return object|null Result object or null.
     */
    public function get_by_lottery_and_date( $lottery_type_id, $draw_date ) {
        global $wpdb;
        
        $lottery_type_id = absint( $lottery_type_id );
        $draw_date       = sanitize_text_field( $draw_date );
        
        if ( ! $lottery_type_id || empty( $draw_date ) ) {
            return null;
        }
        
        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE lottery_type_id = %d AND draw_date = %s",
                $lottery_type_id,
                $draw_date
            )
        );
    }
    
    /**
     * Get results with pagination and filtering
     *
     * @param array $args Query arguments.
     * @return array Results and pagination info.
     */
    public function get_results( $args = array() ) {
        global $wpdb;
        
        $types_table = LR_Database::get_instance()->get_types_table();
        
        $defaults = array(
            'per_page'        => get_option( 'lr_results_per_page', 10 ),
            'page'            => 1,
            'lottery_type_id' => 0,
            'search_date'     => '',
            'search_numbers'  => '',
            'orderby'         => 'draw_date',
            'order'           => get_option( 'lr_sort_order', 'DESC' ),
        );
        
        $args = wp_parse_args( $args, $defaults );
        
        $per_page = absint( $args['per_page'] );
        $page     = absint( $args['page'] );
        $offset   = ( $page - 1 ) * $per_page;
        
        $where        = array( '1=1' );
        $where_values = array();
        
        // Filter by lottery type
        if ( ! empty( $args['lottery_type_id'] ) ) {
            $where[]        = 'r.lottery_type_id = %d';
            $where_values[] = absint( $args['lottery_type_id'] );
        }
        
        // Search by date
        if ( ! empty( $args['search_date'] ) ) {
            $search_date = sanitize_text_field( $args['search_date'] );
            // Convert DD-MM-YYYY or DD/MM/YYYY to YYYY-MM-DD if needed
            if ( preg_match( '/^(\d{2})[-\/](\d{2})[-\/](\d{4})$/', $search_date, $matches ) ) {
                $search_date = $matches[3] . '-' . $matches[2] . '-' . $matches[1];
            }
            if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $search_date ) ) {
                $where[]        = 'r.draw_date = %s';
                $where_values[] = $search_date;
            }
        }
        
        // Search by numbers
        if ( ! empty( $args['search_numbers'] ) ) {
            $search_numbers = sanitize_text_field( $args['search_numbers'] );
            $where[]        = 'r.numbers LIKE %s';
            $where_values[] = '%' . $wpdb->esc_like( $search_numbers ) . '%';
        }
        
        $where_clause = implode( ' AND ', $where );
        
        // Get total count
        $count_query = "SELECT COUNT(*) FROM {$this->table_name} r WHERE {$where_clause}";
        if ( ! empty( $where_values ) ) {
            $count_query = $wpdb->prepare( $count_query, $where_values );
        }
        $total = (int) $wpdb->get_var( $count_query );
        
        // Validate orderby
        $allowed_orderby = array( 'draw_date', 'lottery_type_id', 'created_at', 'updated_at', 'id' );
        $orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? 'r.' . $args['orderby'] : 'r.draw_date';
        $order           = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';
        
        // Get results with lottery type info
        $query = "SELECT r.*, t.name as lottery_name, t.slug as lottery_slug, t.ball_count 
                  FROM {$this->table_name} r 
                  LEFT JOIN {$types_table} t ON r.lottery_type_id = t.id 
                  WHERE {$where_clause} 
                  ORDER BY {$orderby} {$order}, r.id DESC 
                  LIMIT %d OFFSET %d";
        
        $query_values = array_merge( $where_values, array( $per_page, $offset ) );
        $results      = $wpdb->get_results( $wpdb->prepare( $query, $query_values ) );
        
        $total_pages = ( $per_page > 0 && $total > 0 ) ? (int) ceil( $total / $per_page ) : 0;
        
        return array(
            'results'     => $results ? $results : array(),
            'total'       => $total,
            'per_page'    => $per_page,
            'page'        => $page,
            'total_pages' => $total_pages,
        );
    }
    
    /**
     * Get all results for a lottery type
     *
     * @param int   $lottery_type_id Lottery type ID.
     * @param array $args            Additional arguments.
     * @return array Array of result objects.
     */
    public function get_by_lottery_type( $lottery_type_id, $args = array() ) {
        global $wpdb;
        
        $lottery_type_id = absint( $lottery_type_id );
        
        if ( ! $lottery_type_id ) {
            return array();
        }
        
        $defaults = array(
            'orderby' => 'draw_date',
            'order'   => 'DESC',
            'limit'   => 0,
        );
        
        $args = wp_parse_args( $args, $defaults );
        
        // Validate orderby
        $allowed_orderby = array( 'draw_date', 'created_at', 'updated_at', 'id' );
        $orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'draw_date';
        $order           = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';
        
        $query = $wpdb->prepare(
            "SELECT * FROM {$this->table_name} WHERE lottery_type_id = %d ORDER BY {$orderby} {$order}",
            $lottery_type_id
        );
        
        if ( $args['limit'] > 0 ) {
            $query .= $wpdb->prepare( ' LIMIT %d', absint( $args['limit'] ) );
        }
        
        $results = $wpdb->get_results( $query );
        
        return $results ? $results : array();
    }
    
    /**
     * Get total result count
     *
     * @param int $lottery_type_id Optional. Filter by lottery type ID.
     * @return int
     */
    public function count( $lottery_type_id = 0 ) {
        global $wpdb;
        
        if ( $lottery_type_id > 0 ) {
            return (int) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(*) FROM {$this->table_name} WHERE lottery_type_id = %d",
                    absint( $lottery_type_id )
                )
            );
        }
        
        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table_name}" );
    }
    
    /**
     * Sanitize numbers string
     *
     * @param string|array $numbers Numbers as string or array.
     * @return string Comma-separated numbers.
     */
    public function sanitize_numbers( $numbers ) {
        if ( is_array( $numbers ) ) {
            $numbers = array_map( 'absint', $numbers );
            return implode( ',', $numbers );
        }
        
        // Handle various formats: "1,2,3" or "01-02-03" or "1 2 3"
        $numbers = preg_replace( '/[^0-9,\-\s]/', '', $numbers );
        $numbers = preg_replace( '/[\-\s]+/', ',', $numbers );
        $numbers = explode( ',', $numbers );
        $numbers = array_filter( $numbers, function( $n ) {
            return $n !== '';
        });
        $numbers = array_map( 'absint', $numbers );
        
        return implode( ',', $numbers );
    }
    
    /**
     * Parse numbers string to array
     *
     * @param string $numbers Comma-separated numbers.
     * @return array Array of integers.
     */
    public function parse_numbers( $numbers ) {
        if ( empty( $numbers ) ) {
            return array();
        }
        
        $numbers = explode( ',', $numbers );
        return array_map( 'absint', $numbers );
    }
    
    /**
     * Format numbers for display
     *
     * @param string $numbers    Comma-separated numbers.
     * @param string $separator  Separator for display.
     * @param bool   $pad        Whether to pad with leading zeros.
     * @return string Formatted numbers string.
     */
    public function format_numbers( $numbers, $separator = '-', $pad = true ) {
        $numbers_array = $this->parse_numbers( $numbers );
        
        if ( $pad ) {
            $numbers_array = array_map( function( $n ) {
                return sprintf( '%02d', $n );
            }, $numbers_array );
        }
        
        return implode( $separator, $numbers_array );
    }
    
    /**
     * Format numbers as HTML styled balls for table display
     *
     * @param string $numbers Numbers string.
     * @return string HTML output.
     */
    public function format_numbers_html( $numbers ) {
        $numbers_array = $this->parse_numbers( $numbers );
        
        $html = '<span class="lr-winning-numbers">';
        foreach ( $numbers_array as $num ) {
            $html .= '<span class="lr-number-ball">' . esc_html( sprintf( '%02d', $num ) ) . '</span>';
        }
        $html .= '</span>';
        
        return $html;
    }
    
    /**
     * Add or update a result (upsert)
     *
     * @param int    $lottery_type_id Lottery type ID.
     * @param string $draw_date       Draw date in YYYY-MM-DD format.
     * @param string $numbers         Comma-separated numbers.
     * @return int|false Result ID or false on failure.
     */
    public function upsert( $lottery_type_id, $draw_date, $numbers ) {
        $existing = $this->get_by_lottery_and_date( $lottery_type_id, $draw_date );
        
        $data = array(
            'lottery_type_id' => $lottery_type_id,
            'draw_date'       => $draw_date,
            'numbers'         => $numbers,
        );
        
        if ( $existing ) {
            $success = $this->update( $existing->id, $data );
            return $success ? $existing->id : false;
        }
        
        return $this->create( $data );
    }
    
    /**
     * Get results for CSV export
     *
     * @param int $lottery_type_id Optional. Filter by lottery type ID.
     * @return array Array of result objects with lottery info.
     */
    public function get_for_export( $lottery_type_id = 0 ) {
        global $wpdb;
        
        $types_table = LR_Database::get_instance()->get_types_table();
        
        $where = '1=1';
        $query = "SELECT r.*, t.name as lottery_name, t.slug as lottery_slug, t.ball_count 
                  FROM {$this->table_name} r 
                  LEFT JOIN {$types_table} t ON r.lottery_type_id = t.id";
        
        if ( $lottery_type_id > 0 ) {
            $query = $wpdb->prepare(
                "{$query} WHERE r.lottery_type_id = %d ORDER BY r.draw_date DESC, r.id DESC",
                absint( $lottery_type_id )
            );
        } else {
            $query .= ' ORDER BY t.name ASC, r.draw_date DESC, r.id DESC';
        }
        
        $results = $wpdb->get_results( $query );
        
        return $results ? $results : array();
    }
}

