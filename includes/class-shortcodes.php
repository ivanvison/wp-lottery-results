<?php
/**
 * Shortcodes class
 *
 * @package Lottery_Results
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Shortcodes class
 */
class LR_Shortcodes {
    
    /**
     * Instance of this class
     *
     * @var LR_Shortcodes
     */
    private static $instance = null;
    
    /**
     * Get instance of this class
     *
     * @return LR_Shortcodes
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
        add_action( 'init', array( $this, 'register_shortcodes' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_public_assets' ) );
    }
    
    /**
     * Register shortcodes
     */
    public function register_shortcodes() {
        add_shortcode( 'lottery_balls', array( $this, 'render_lottery_balls' ) );
        add_shortcode( 'lottery_table', array( $this, 'render_lottery_table' ) );
        add_shortcode( 'lottery_all_results', array( $this, 'render_all_results' ) );
        
        // Legacy shortcodes for backwards compatibility
        add_shortcode( 'lottery_latest_results', array( $this, 'render_lottery_balls' ) );
        add_shortcode( 'lottery_results_table', array( $this, 'render_all_results' ) );
    }
    
    /**
     * Enqueue public assets
     */
    public function enqueue_public_assets() {
        wp_enqueue_style(
            'lr-public-style',
            LR_PLUGIN_URL . 'public/css/public-styles.css',
            array(),
            LR_VERSION
        );
        
        // Local jQuery UI CSS instead of CDN
        wp_enqueue_style(
            'lr-jquery-ui',
            LR_PLUGIN_URL . 'public/css/vendor/jquery-ui.min.css',
            array(),
            '1.13.2'
        );
        
        wp_enqueue_script(
            'lr-public-script',
            LR_PLUGIN_URL . 'public/js/public-scripts.js',
            array( 'jquery' ),
            LR_VERSION,
            true
        );
        
        wp_localize_script( 'lr-public-script', 'lrPublic', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'lr_public_nonce' ),
        ) );
    }
    
    /**
     * Get lottery type from shortcode attributes
     *
     * @param array $atts Shortcode attributes.
     * @return object|null Lottery type object or null.
     */
    private function get_lottery_from_atts( $atts ) {
        $lottery_type = LR_Lottery_Type::get_instance();
        
        // Try by slug first
        if ( ! empty( $atts['lottery'] ) ) {
            return $lottery_type->get_by_slug( sanitize_title( $atts['lottery'] ) );
        }
        
        // Try by ID
        if ( ! empty( $atts['id'] ) ) {
            return $lottery_type->get( absint( $atts['id'] ) );
        }
        
        return null;
    }
    
    /**
     * Generate CSS variables for a lottery type
     *
     * @param object $lottery  Lottery type object.
     * @param array  $settings Lottery settings.
     * @return string CSS variables as inline style.
     */
    private function get_css_variables( $lottery, $settings ) {
        $balls = $settings['balls'];
        $table = $settings['table'];
        
        $size_map = array(
            'small'  => '50px',
            'medium' => '60px',
            'large'  => '70px',
        );
        
        $font_size_map = array(
            'small'  => '20px',
            'medium' => '24px',
            'large'  => '28px',
        );
        
        $size      = isset( $size_map[ $balls['size'] ] ) ? $size_map[ $balls['size'] ] : '60px';
        $font_size = isset( $font_size_map[ $balls['size'] ] ) ? $font_size_map[ $balls['size'] ] : '24px';
        
        $css_vars = array(
            '--lr-ball-size'             => $size,
            '--lr-ball-font-size'        => $font_size,
            '--lr-ball-color'            => $balls['color_filled'],
            '--lr-ball-text'             => $balls['text_color'],
            '--lr-ball-color-empty'      => $balls['color_empty'],
            '--lr-ball-text-empty'       => $balls['text_color_empty'],
            '--lr-ball-radius'           => $balls['border_radius'],
            '--lr-ball-spacing'          => $balls['spacing'] . 'px',
            '--lr-ball-shadow'           => $balls['shadow'] ? '0 2px 8px rgba(0, 0, 0, 0.15)' : 'none',
            '--lr-table-header-bg'       => $table['header_bg'],
            '--lr-table-header-text'     => $table['header_text'],
            '--lr-table-row-hover'       => $table['row_hover'],
            '--lr-table-numbers-font'    => $table['numbers_font'],
            '--lr-table-numbers-color'   => $table['numbers_color'],
        );
        
        // Only include border properties if border width > 0 (avoids WP global border-style rule)
        if ( ! empty( $balls['border_width'] ) && intval( $balls['border_width'] ) > 0 ) {
            $css_vars['--lr-ball-border-width'] = $balls['border_width'] . 'px';
            $css_vars['--lr-ball-border-color'] = $balls['border_color'];
        }
        
        $style_parts = array();
        foreach ( $css_vars as $var => $value ) {
            $style_parts[] = $var . ': ' . $value;
        }
        
        return implode( '; ', $style_parts );
    }
    
    /**
     * Format date according to settings
     *
     * @param string $date   Date in YYYY-MM-DD format.
     * @param string $format Format preference.
     * @return string Formatted date.
     */
    private function format_date( $date, $format ) {
        if ( empty( $date ) ) {
            return '';
        }
        
        $timestamp = strtotime( $date );
        
        switch ( $format ) {
            case 'DD-MM-YYYY':
                return gmdate( 'd-m-Y', $timestamp );
            case 'YYYY-MM-DD':
                return gmdate( 'Y-m-d', $timestamp );
            case 'MM-DD-YYYY':
            default:
                return gmdate( 'm-d-Y', $timestamp );
        }
    }
    
    /**
     * Render lottery balls shortcode
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output.
     */
    public function render_lottery_balls( $atts ) {
        $atts = shortcode_atts( array(
            'lottery' => '',
            'id'      => '',
            'theme'   => 'light',
        ), $atts, 'lottery_balls' );
        
        $lottery = $this->get_lottery_from_atts( $atts );
        
        if ( ! $lottery ) {
            return '<p class="lr-error">' . esc_html__( 'Lottery type not found. Please check your shortcode attributes.', 'lottery-results' ) . '</p>';
        }
        
        // Validate ball count is within reasonable limits for display
        if ( $lottery->ball_count > 99 || $lottery->ball_count < 1 ) {
            return '<p class="lr-error">' . esc_html__( 'Invalid ball count configuration.', 'lottery-results' ) . '</p>';
        }
        
        $lottery_type = LR_Lottery_Type::get_instance();
        $settings     = $lottery_type->get_settings( $lottery );
        $result       = LR_Lottery_Result::get_instance()->get_latest( $lottery->id );
        
        $css_vars       = $this->get_css_variables( $lottery, $settings );
        $display_title  = ! empty( $settings['display']['title'] ) ? $settings['display']['title'] : $lottery->name;
        $date_format    = get_option( 'lr_date_format', 'MM-DD-YYYY' );
        $show_animation = $settings['balls']['animation'];
        
        ob_start();
        ?>
        <div class="lr-lottery-balls lr-lottery-<?php echo esc_attr( $lottery->slug ); ?> lr-theme-<?php echo esc_attr( $atts['theme'] ); ?>" style="<?php echo esc_attr( $css_vars ); ?>">
            <?php if ( $settings['display']['show_title'] || $settings['display']['show_date'] ) : ?>
                <div class="lr-balls-header">
                    <?php if ( $settings['display']['show_title'] ) : ?>
                        <h2 class="lr-title"><?php echo esc_html( $display_title ); ?></h2>
                    <?php endif; ?>
                    <?php if ( $settings['display']['show_date'] && $result ) : ?>
                        <p class="lr-date">
                            <?php 
                            /* translators: %s: date */
                            echo esc_html( sprintf( __( 'Date: %s', 'lottery-results' ), $this->format_date( $result->draw_date, $date_format ) ) ); 
                            ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <div class="lr-balls-content">
                <div class="lr-numbers">
                    <?php if ( $result ) : ?>
                        <?php 
                        $numbers = LR_Lottery_Result::get_instance()->parse_numbers( $result->numbers );
                        foreach ( $numbers as $index => $num ) :
                            $delay = $show_animation ? 'style="animation-delay: ' . ( $index * 0.1 ) . 's"' : '';
                        ?>
                            <span class="lr-ball <?php echo $show_animation ? 'lr-animate' : ''; ?>" <?php echo $delay; ?>>
                                <?php echo esc_html( sprintf( '%02d', $num ) ); ?>
                            </span>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <?php for ( $i = 0; $i < $lottery->ball_count; $i++ ) : ?>
                            <span class="lr-ball lr-ball-empty">--</span>
                        <?php endfor; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render lottery table shortcode
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output.
     */
    public function render_lottery_table( $atts ) {
        $atts = shortcode_atts( array(
            'lottery'     => '',
            'id'          => '',
            'per_page'    => get_option( 'lr_results_per_page', 10 ),
            'show_search' => get_option( 'lr_enable_search', '1' ) === '1' ? 'true' : 'false',
        ), $atts, 'lottery_table' );
        
        $lottery = $this->get_lottery_from_atts( $atts );
        
        if ( ! $lottery ) {
            return '<p class="lr-error">' . esc_html__( 'Lottery type not found. Please check your shortcode attributes.', 'lottery-results' ) . '</p>';
        }
        
        $lottery_type   = LR_Lottery_Type::get_instance();
        $lottery_result = LR_Lottery_Result::get_instance();
        $settings       = $lottery_type->get_settings( $lottery );
        
        $per_page       = absint( $atts['per_page'] );
        $show_search    = 'true' === $atts['show_search'];
        $page           = isset( $_GET[ 'lr_page_' . $lottery->slug ] ) ? absint( $_GET[ 'lr_page_' . $lottery->slug ] ) : 1;
        $search_date    = isset( $_GET[ 'lr_date_' . $lottery->slug ] ) ? sanitize_text_field( $_GET[ 'lr_date_' . $lottery->slug ] ) : '';
        $search_numbers = isset( $_GET[ 'lr_num_' . $lottery->slug ] ) ? sanitize_text_field( $_GET[ 'lr_num_' . $lottery->slug ] ) : '';
        
        $data = $lottery_result->get_results( array(
            'per_page'        => $per_page,
            'page'            => $page,
            'lottery_type_id' => $lottery->id,
            'search_date'     => $search_date,
            'search_numbers'  => $search_numbers,
        ) );
        
        $css_vars    = $this->get_css_variables( $lottery, $settings );
        $date_format = get_option( 'lr_date_format', 'MM-DD-YYYY' );
        
        ob_start();
        ?>
        <div class="lr-table-wrapper lr-lottery-<?php echo esc_attr( $lottery->slug ); ?>" style="<?php echo esc_attr( $css_vars ); ?>">
            <?php if ( $show_search ) : ?>
                <div class="lr-search-form">
                    <form method="get" action="">
                        <input type="text" name="lr_num_<?php echo esc_attr( $lottery->slug ); ?>" placeholder="<?php esc_attr_e( 'Search by numbers (e.g., 12-34)', 'lottery-results' ); ?>" value="<?php echo esc_attr( $search_numbers ); ?>" class="lr-search-input">
                        <input type="date" name="lr_date_<?php echo esc_attr( $lottery->slug ); ?>" value="<?php echo esc_attr( $search_date ); ?>" class="lr-date-input">
                        <button type="submit" class="lr-search-button"><?php esc_html_e( 'Search', 'lottery-results' ); ?></button>
                        <?php if ( $search_date || $search_numbers ) : ?>
                            <a href="<?php echo esc_url( remove_query_arg( array( 'lr_date_' . $lottery->slug, 'lr_num_' . $lottery->slug, 'lr_page_' . $lottery->slug ) ) ); ?>" class="lr-clear-search"><?php esc_html_e( 'Clear', 'lottery-results' ); ?></a>
                        <?php endif; ?>
                        <?php $this->preserve_query_vars( array( 'lr_date_' . $lottery->slug, 'lr_num_' . $lottery->slug, 'lr_page_' . $lottery->slug ) ); ?>
                    </form>
                </div>
            <?php endif; ?>
            
            <div class="lr-table-container">
                <table class="lr-results-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Date', 'lottery-results' ); ?></th>
                            <th><?php esc_html_e( 'Winning Numbers', 'lottery-results' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( ! empty( $data['results'] ) ) : ?>
                            <?php foreach ( $data['results'] as $result ) : ?>
                                <tr>
                                    <td data-label="<?php esc_attr_e( 'Date', 'lottery-results' ); ?>"><?php echo esc_html( $this->format_date( $result->draw_date, $date_format ) ); ?></td>
                                    <td data-label="<?php esc_attr_e( 'Numbers', 'lottery-results' ); ?>" class="lr-winning-numbers">
                                        <?php echo esc_html( $lottery_result->format_numbers( $result->numbers ) ); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="2" class="lr-no-results">
                                    <?php esc_html_e( 'No results found.', 'lottery-results' ); ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ( $data['total_pages'] > 1 ) : ?>
                <?php echo $this->render_pagination( $data, 'lr_page_' . $lottery->slug ); ?>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render all results shortcode
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output.
     */
    public function render_all_results( $atts ) {
        $atts = shortcode_atts( array(
            'per_page'        => get_option( 'lr_results_per_page', 10 ),
            'show_filter'     => 'true',
            'default_lottery' => '',
            'show_search'     => get_option( 'lr_enable_search', '1' ) === '1' ? 'true' : 'false',
        ), $atts, 'lottery_all_results' );
        
        $lottery_type   = LR_Lottery_Type::get_instance();
        $lottery_result = LR_Lottery_Result::get_instance();
        $lottery_types  = $lottery_type->get_all();
        
        $per_page        = absint( $atts['per_page'] );
        $show_filter     = 'true' === $atts['show_filter'];
        $show_search     = 'true' === $atts['show_search'];
        $page            = isset( $_GET['lr_page'] ) ? absint( $_GET['lr_page'] ) : 1;
        $search_date     = isset( $_GET['lr_date'] ) ? sanitize_text_field( $_GET['lr_date'] ) : '';
        $search_numbers  = isset( $_GET['lr_num'] ) ? sanitize_text_field( $_GET['lr_num'] ) : '';
        $lottery_type_id = isset( $_GET['lr_lottery'] ) ? absint( $_GET['lr_lottery'] ) : 0;
        
        // Use default lottery if set and no filter applied
        if ( ! $lottery_type_id && ! empty( $atts['default_lottery'] ) ) {
            $default_lottery = $lottery_type->get_by_slug( $atts['default_lottery'] );
            if ( $default_lottery ) {
                $lottery_type_id = $default_lottery->id;
            }
        }
        
        $data = $lottery_result->get_results( array(
            'per_page'        => $per_page,
            'page'            => $page,
            'lottery_type_id' => $lottery_type_id,
            'search_date'     => $search_date,
            'search_numbers'  => $search_numbers,
        ) );
        
        $date_format = get_option( 'lr_date_format', 'MM-DD-YYYY' );
        
        ob_start();
        ?>
        <div class="lr-table-wrapper lr-all-results">
            <?php if ( $show_filter || $show_search ) : ?>
                <div class="lr-search-form">
                    <form method="get" action="">
                        <?php if ( $show_filter && ! empty( $lottery_types ) ) : ?>
                            <select name="lr_lottery" class="lr-lottery-filter">
                                <option value=""><?php esc_html_e( 'All Lotteries', 'lottery-results' ); ?></option>
                                <?php foreach ( $lottery_types as $lt ) : ?>
                                    <option value="<?php echo esc_attr( $lt->id ); ?>" <?php selected( $lottery_type_id, $lt->id ); ?>>
                                        <?php echo esc_html( $lt->name ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                        
                        <?php if ( $show_search ) : ?>
                            <input type="text" name="lr_num" placeholder="<?php esc_attr_e( 'Search by numbers', 'lottery-results' ); ?>" value="<?php echo esc_attr( $search_numbers ); ?>" class="lr-search-input">
                            <input type="date" name="lr_date" value="<?php echo esc_attr( $search_date ); ?>" class="lr-date-input">
                        <?php endif; ?>
                        
                        <button type="submit" class="lr-search-button"><?php esc_html_e( 'Filter', 'lottery-results' ); ?></button>
                        <?php if ( $search_date || $search_numbers || $lottery_type_id ) : ?>
                            <a href="<?php echo esc_url( remove_query_arg( array( 'lr_date', 'lr_num', 'lr_page', 'lr_lottery' ) ) ); ?>" class="lr-clear-search"><?php esc_html_e( 'Clear', 'lottery-results' ); ?></a>
                        <?php endif; ?>
                        <?php $this->preserve_query_vars( array( 'lr_date', 'lr_num', 'lr_page', 'lr_lottery' ) ); ?>
                    </form>
                </div>
            <?php endif; ?>
            
            <div class="lr-table-container">
                <table class="lr-results-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Date', 'lottery-results' ); ?></th>
                            <th><?php esc_html_e( 'Lottery', 'lottery-results' ); ?></th>
                            <th><?php esc_html_e( 'Winning Numbers', 'lottery-results' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( ! empty( $data['results'] ) ) : ?>
                            <?php foreach ( $data['results'] as $result ) : ?>
                                <tr>
                                    <td data-label="<?php esc_attr_e( 'Date', 'lottery-results' ); ?>"><?php echo esc_html( $this->format_date( $result->draw_date, $date_format ) ); ?></td>
                                    <td data-label="<?php esc_attr_e( 'Lottery', 'lottery-results' ); ?>">
                                        <span class="lr-lottery-badge"><?php echo esc_html( $result->lottery_name ); ?></span>
                                    </td>
                                    <td data-label="<?php esc_attr_e( 'Numbers', 'lottery-results' ); ?>" class="lr-winning-numbers">
                                        <?php echo esc_html( $lottery_result->format_numbers( $result->numbers ) ); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="3" class="lr-no-results">
                                    <?php esc_html_e( 'No results found.', 'lottery-results' ); ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ( $data['total_pages'] > 1 ) : ?>
                <?php echo $this->render_pagination( $data, 'lr_page' ); ?>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render pagination
     *
     * @param array  $data      Pagination data.
     * @param string $page_param Page parameter name.
     * @return string HTML output.
     */
    private function render_pagination( $data, $page_param ) {
        $page        = $data['page'];
        $total_pages = $data['total_pages'];
        $base_url    = remove_query_arg( $page_param );
        
        ob_start();
        ?>
        <div class="lr-pagination">
            <?php
            // First page
            if ( $page > 1 ) {
                echo '<a href="' . esc_url( $base_url ) . '" class="lr-page-link">&laquo;</a>';
            }
            
            // Previous page
            if ( $page > 1 ) {
                $prev_url = 2 === $page ? $base_url : add_query_arg( $page_param, $page - 1, $base_url );
                echo '<a href="' . esc_url( $prev_url ) . '" class="lr-page-link">&lt;</a>';
            }
            
            // Page numbers
            $start = max( 1, $page - 2 );
            $end   = min( $total_pages, $page + 2 );
            
            if ( $start > 1 ) {
                echo '<a href="' . esc_url( $base_url ) . '" class="lr-page-link">1</a>';
                if ( $start > 2 ) {
                    echo '<span class="lr-page-ellipsis">...</span>';
                }
            }
            
            for ( $i = $start; $i <= $end; $i++ ) {
                $page_url = 1 === $i ? $base_url : add_query_arg( $page_param, $i, $base_url );
                $class    = $i === $page ? 'lr-page-link lr-page-current' : 'lr-page-link';
                echo '<a href="' . esc_url( $page_url ) . '" class="' . esc_attr( $class ) . '">' . esc_html( $i ) . '</a>';
            }
            
            if ( $end < $total_pages ) {
                if ( $end < $total_pages - 1 ) {
                    echo '<span class="lr-page-ellipsis">...</span>';
                }
                $last_url = add_query_arg( $page_param, $total_pages, $base_url );
                echo '<a href="' . esc_url( $last_url ) . '" class="lr-page-link">' . esc_html( $total_pages ) . '</a>';
            }
            
            // Next page
            if ( $page < $total_pages ) {
                $next_url = add_query_arg( $page_param, $page + 1, $base_url );
                echo '<a href="' . esc_url( $next_url ) . '" class="lr-page-link">&gt;</a>';
            }
            
            // Last page
            if ( $page < $total_pages ) {
                $last_url = add_query_arg( $page_param, $total_pages, $base_url );
                echo '<a href="' . esc_url( $last_url ) . '" class="lr-page-link">&raquo;</a>';
            }
            ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Preserve allowed query variables in form
     *
     * @param array $exclude Query vars to exclude.
     */
    private function preserve_query_vars( $exclude = array() ) {
        $allowed_keys = array( 'page_id', 'post_id', 'p', 'page', 'pagename' );
        
        foreach ( $_GET as $key => $value ) {
            $key = sanitize_key( $key );
            if ( in_array( $key, $allowed_keys, true ) && ! in_array( $key, $exclude, true ) ) {
                echo '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( sanitize_text_field( $value ) ) . '">';
            }
        }
    }
}
