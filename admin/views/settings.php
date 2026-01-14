<?php
/**
 * Admin view: Settings
 *
 * @package Lottery_Results
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$api_key = get_option( 'lr_api_key' );
if ( empty( $api_key ) ) {
    $api_key = wp_generate_password( 32, false );
    update_option( 'lr_api_key', $api_key );
}
$api_endpoint = rest_url( 'lottery/v1/' );
?>
<div class="wrap lr-admin-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Settings', 'lottery-results' ); ?></h1>
    <hr class="wp-header-end">
    
    <div class="lr-admin-container lr-settings-container">
        <!-- General Settings -->
        <div class="lr-card">
            <div class="lr-card-header">
                <h2><?php esc_html_e( 'General Settings', 'lottery-results' ); ?></h2>
            </div>
            <div class="lr-card-body">
                <form method="post" action="" class="lr-form">
                    <?php wp_nonce_field( 'lr_save_settings', 'lr_nonce' ); ?>
                    
                    <div class="lr-form-group">
                        <label for="results_per_page"><?php esc_html_e( 'Results per page', 'lottery-results' ); ?></label>
                        <select id="results_per_page" name="results_per_page">
                            <?php
                            $current_per_page = get_option( 'lr_results_per_page', 10 );
                            foreach ( array( 5, 10, 15, 20, 25, 50 ) as $value ) :
                            ?>
                                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_per_page, $value ); ?>>
                                    <?php echo esc_html( $value ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e( 'Number of results to show per page in frontend tables.', 'lottery-results' ); ?></p>
                    </div>
                    
                    <div class="lr-form-group">
                        <label for="sort_order"><?php esc_html_e( 'Default sort order', 'lottery-results' ); ?></label>
                        <select id="sort_order" name="sort_order">
                            <option value="DESC" <?php selected( get_option( 'lr_sort_order', 'DESC' ), 'DESC' ); ?>>
                                <?php esc_html_e( 'Newest First', 'lottery-results' ); ?>
                            </option>
                            <option value="ASC" <?php selected( get_option( 'lr_sort_order', 'DESC' ), 'ASC' ); ?>>
                                <?php esc_html_e( 'Oldest First', 'lottery-results' ); ?>
                            </option>
                        </select>
                    </div>
                    
                    <div class="lr-form-group lr-checkbox-group">
                        <label>
                            <input type="checkbox" name="enable_search" value="1" <?php checked( get_option( 'lr_enable_search', '1' ), '1' ); ?>>
                            <?php esc_html_e( 'Enable search functionality in results tables', 'lottery-results' ); ?>
                        </label>
                    </div>
                    
                    <div class="lr-form-group">
                        <label for="date_format"><?php esc_html_e( 'Date format', 'lottery-results' ); ?></label>
                        <select id="date_format" name="date_format">
                            <?php
                            $current_format = get_option( 'lr_date_format', 'MM-DD-YYYY' );
                            $formats        = array(
                                'MM-DD-YYYY' => 'MM-DD-YYYY',
                                'DD-MM-YYYY' => 'DD-MM-YYYY',
                                'YYYY-MM-DD' => 'YYYY-MM-DD',
                            );
                            foreach ( $formats as $value => $label ) :
                            ?>
                                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_format, $value ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e( 'Default date format for displaying results. Can be overridden per lottery type.', 'lottery-results' ); ?></p>
                    </div>
                    
                    <div class="lr-form-group">
                        <label for="language"><?php esc_html_e( 'Plugin Language', 'lottery-results' ); ?></label>
                        <select id="language" name="language">
                            <?php
                            $current_language = get_option( 'lr_language', 'en_US' );
                            $languages        = array(
                                'en_US' => 'English',
                                'es_ES' => 'Español',
                            );
                            foreach ( $languages as $value => $label ) :
                            ?>
                                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_language, $value ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e( 'Language for plugin interface. Note: This setting is saved for reference. Full translations require .po/.mo files.', 'lottery-results' ); ?></p>
                    </div>
                    
                    <div class="lr-form-actions">
                        <button type="submit" name="lr_save_settings" class="button button-primary">
                            <?php esc_html_e( 'Save Settings', 'lottery-results' ); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- API Configuration -->
        <div class="lr-card">
            <div class="lr-card-header">
                <h2><?php esc_html_e( 'API Configuration', 'lottery-results' ); ?></h2>
            </div>
            <div class="lr-card-body">
                <p class="description">
                    <?php esc_html_e( 'Use the API to programmatically add or retrieve lottery results from external applications.', 'lottery-results' ); ?>
                </p>
                
                <div class="lr-form-group">
                    <label for="lr_api_key"><?php esc_html_e( 'API Key', 'lottery-results' ); ?></label>
                    <div class="lr-input-with-button">
                        <input type="text" id="lr_api_key" value="<?php echo esc_attr( $api_key ); ?>" readonly class="lr-api-key-input">
                        <button type="button" class="button lr-copy-btn" data-target="#lr_api_key" data-copied="<?php esc_attr_e( 'Copied!', 'lottery-results' ); ?>">
                            <?php esc_html_e( 'Copy', 'lottery-results' ); ?>
                        </button>
                    </div>
                    <p class="description"><?php esc_html_e( 'Use this key in the X-API-Key header when making authenticated requests.', 'lottery-results' ); ?></p>
                </div>
                
                <form method="post" action="" class="lr-form lr-inline-form">
                    <?php wp_nonce_field( 'lr_regenerate_api_key', 'lr_nonce' ); ?>
                    <button type="submit" name="lr_regenerate_api_key" class="button" onclick="return confirm('<?php esc_attr_e( 'Are you sure? External applications will need the new key.', 'lottery-results' ); ?>');">
                        <?php esc_html_e( 'Regenerate API Key', 'lottery-results' ); ?>
                    </button>
                </form>
                
                <hr>
                
                <h3><?php esc_html_e( 'API Endpoints', 'lottery-results' ); ?></h3>
                
                <div class="lr-api-endpoints">
                    <div class="lr-api-endpoint">
                        <div class="lr-api-method lr-method-get">GET</div>
                        <code><?php echo esc_html( $api_endpoint ); ?>types</code>
                        <span class="lr-api-desc"><?php esc_html_e( 'List all lottery types', 'lottery-results' ); ?></span>
                    </div>
                    
                    <div class="lr-api-endpoint">
                        <div class="lr-api-method lr-method-get">GET</div>
                        <code><?php echo esc_html( $api_endpoint ); ?>results</code>
                        <span class="lr-api-desc"><?php esc_html_e( 'Get results (with optional filters)', 'lottery-results' ); ?></span>
                    </div>
                    
                    <div class="lr-api-endpoint">
                        <div class="lr-api-method lr-method-post">POST</div>
                        <code><?php echo esc_html( $api_endpoint ); ?>results</code>
                        <span class="lr-api-desc"><?php esc_html_e( 'Add new result (requires API key)', 'lottery-results' ); ?></span>
                    </div>
                </div>
                
                <hr>
                
                <h3><?php esc_html_e( 'Example: Add Result', 'lottery-results' ); ?></h3>
                <pre class="lr-code-block"><code>curl -X POST <?php echo esc_html( $api_endpoint ); ?>results \
  -H "Content-Type: application/json" \
  -H "X-API-Key: <?php echo esc_html( $api_key ); ?>" \
  -d '{
    "lottery_slug": "loto",
    "draw_date": "<?php echo esc_html( gmdate( 'Y-m-d' ) ); ?>",
    "numbers": "12,34,56"
  }'</code></pre>
                
                <h3><?php esc_html_e( 'Example: Get Results', 'lottery-results' ); ?></h3>
                <pre class="lr-code-block"><code>curl "<?php echo esc_html( $api_endpoint ); ?>results?lottery=loto&per_page=10"</code></pre>
            </div>
        </div>
        
        <!-- Shortcode Reference -->
        <div class="lr-card">
            <div class="lr-card-header">
                <h2><?php esc_html_e( 'Shortcode Reference', 'lottery-results' ); ?></h2>
            </div>
            <div class="lr-card-body">
                <div class="lr-shortcode-reference">
                    <div class="lr-shortcode-item">
                        <h4><?php esc_html_e( 'Display Latest Results (Balls)', 'lottery-results' ); ?></h4>
                        <code>[lottery_balls lottery="your-lottery-slug"]</code>
                        <p class="description">
                            <?php esc_html_e( 'Displays the latest results for a specific lottery type with customizable ball display.', 'lottery-results' ); ?>
                        </p>
                        <table class="lr-shortcode-attrs">
                            <tr>
                                <td><code>lottery</code></td>
                                <td><?php esc_html_e( 'Lottery slug (required)', 'lottery-results' ); ?></td>
                            </tr>
                            <tr>
                                <td><code>id</code></td>
                                <td><?php esc_html_e( 'Lottery ID (alternative to slug)', 'lottery-results' ); ?></td>
                            </tr>
                            <tr>
                                <td><code>theme</code></td>
                                <td><?php esc_html_e( 'light or dark (default: light)', 'lottery-results' ); ?></td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="lr-shortcode-item">
                        <h4><?php esc_html_e( 'Results Table', 'lottery-results' ); ?></h4>
                        <code>[lottery_table lottery="your-lottery-slug"]</code>
                        <p class="description">
                            <?php esc_html_e( 'Displays a paginated table of results for a specific lottery type.', 'lottery-results' ); ?>
                        </p>
                        <table class="lr-shortcode-attrs">
                            <tr>
                                <td><code>lottery</code></td>
                                <td><?php esc_html_e( 'Lottery slug (required)', 'lottery-results' ); ?></td>
                            </tr>
                            <tr>
                                <td><code>id</code></td>
                                <td><?php esc_html_e( 'Lottery ID (alternative to slug)', 'lottery-results' ); ?></td>
                            </tr>
                            <tr>
                                <td><code>per_page</code></td>
                                <td><?php esc_html_e( 'Results per page (default: from settings)', 'lottery-results' ); ?></td>
                            </tr>
                            <tr>
                                <td><code>show_search</code></td>
                                <td><?php esc_html_e( 'true or false (default: from settings)', 'lottery-results' ); ?></td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="lr-shortcode-item">
                        <h4><?php esc_html_e( 'All Results Table', 'lottery-results' ); ?></h4>
                        <code>[lottery_all_results]</code>
                        <p class="description">
                            <?php esc_html_e( 'Displays a combined table with results from all lottery types, with a dropdown filter.', 'lottery-results' ); ?>
                        </p>
                        <table class="lr-shortcode-attrs">
                            <tr>
                                <td><code>per_page</code></td>
                                <td><?php esc_html_e( 'Results per page (default: from settings)', 'lottery-results' ); ?></td>
                            </tr>
                            <tr>
                                <td><code>show_filter</code></td>
                                <td><?php esc_html_e( 'true or false (default: true)', 'lottery-results' ); ?></td>
                            </tr>
                            <tr>
                                <td><code>default_lottery</code></td>
                                <td><?php esc_html_e( 'Pre-select a lottery slug', 'lottery-results' ); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

