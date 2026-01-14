<?php
/**
 * Admin view: Lotteries management
 *
 * @package Lottery_Results
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$is_editing      = ! empty( $edit_lottery );
$form_action     = $is_editing ? 'lr_update_lottery' : 'lr_create_lottery';
$form_nonce      = $is_editing ? 'lr_update_lottery' : 'lr_create_lottery';
$current_settings = $is_editing ? LR_Lottery_Type::get_instance()->get_settings( $edit_lottery ) : LR_Database::get_default_settings();
?>
<div class="wrap lr-admin-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Lottery Results', 'lottery-results' ); ?></h1>
    <hr class="wp-header-end">
    
    <div class="lr-admin-container">
        <!-- Left Column: Lottery List -->
        <div class="lr-admin-main">
            <div class="lr-card">
                <div class="lr-card-header">
                    <h2><?php esc_html_e( 'Lottery Types', 'lottery-results' ); ?></h2>
                </div>
                <div class="lr-card-body">
                    <?php if ( empty( $lottery_types ) ) : ?>
                        <p class="lr-empty-state">
                            <?php esc_html_e( 'No lottery types created yet. Create your first lottery type using the form.', 'lottery-results' ); ?>
                        </p>
                    <?php else : ?>
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e( 'Name', 'lottery-results' ); ?></th>
                                    <th><?php esc_html_e( 'Slug', 'lottery-results' ); ?></th>
                                    <th><?php esc_html_e( 'Balls', 'lottery-results' ); ?></th>
                                    <th><?php esc_html_e( 'Shortcodes', 'lottery-results' ); ?></th>
                                    <th><?php esc_html_e( 'Actions', 'lottery-results' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ( $lottery_types as $lottery ) : ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo esc_html( $lottery->name ); ?></strong>
                                        </td>
                                        <td><code><?php echo esc_html( $lottery->slug ); ?></code></td>
                                        <td><?php echo esc_html( $lottery->ball_count ); ?></td>
                                        <td>
                                            <code class="lr-shortcode-copy" title="<?php esc_attr_e( 'Click to copy', 'lottery-results' ); ?>">[lottery_balls lottery="<?php echo esc_attr( $lottery->slug ); ?>"]</code>
                                            <br>
                                            <code class="lr-shortcode-copy" title="<?php esc_attr_e( 'Click to copy', 'lottery-results' ); ?>">[lottery_table lottery="<?php echo esc_attr( $lottery->slug ); ?>"]</code>
                                        </td>
                                        <td>
                                            <a href="<?php echo esc_url( add_query_arg( array( 'action' => 'edit', 'lottery_id' => $lottery->id ), admin_url( 'admin.php?page=lottery-results' ) ) ); ?>" class="button button-small">
                                                <?php esc_html_e( 'Edit', 'lottery-results' ); ?>
                                            </a>
                                            <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'delete_lottery', 'lottery_id' => $lottery->id ), admin_url( 'admin.php?page=lottery-results' ) ), 'delete_lottery_' . $lottery->id ) ); ?>" class="button button-small lr-delete-btn" data-confirm="<?php esc_attr_e( 'Are you sure you want to delete this lottery type? All associated results will also be deleted.', 'lottery-results' ); ?>">
                                                <?php esc_html_e( 'Delete', 'lottery-results' ); ?>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Right Column: Add/Edit Form -->
        <div class="lr-admin-sidebar">
            <div class="lr-card">
                <div class="lr-card-header">
                    <h2>
                        <?php 
                        if ( $is_editing ) {
                            esc_html_e( 'Edit Lottery Type', 'lottery-results' );
                        } else {
                            esc_html_e( 'Add New Lottery Type', 'lottery-results' );
                        }
                        ?>
                    </h2>
                    <?php if ( $is_editing ) : ?>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=lottery-results' ) ); ?>" class="lr-cancel-edit">
                            <?php esc_html_e( 'Cancel', 'lottery-results' ); ?>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="lr-card-body">
                    <form method="post" action="" class="lr-form" id="lr-lottery-form">
                        <?php wp_nonce_field( $form_nonce, 'lr_nonce' ); ?>
                        <input type="hidden" name="lr_action" value="<?php echo $is_editing ? 'update_lottery' : 'create_lottery'; ?>">
                        <?php if ( $is_editing ) : ?>
                            <input type="hidden" name="lottery_id" value="<?php echo esc_attr( $edit_lottery->id ); ?>">
                        <?php endif; ?>
                        
                        <!-- Basic Info -->
                        <div class="lr-form-section">
                            <h3><?php esc_html_e( 'Basic Information', 'lottery-results' ); ?></h3>
                            
                            <div class="lr-form-group">
                                <label for="lottery_name"><?php esc_html_e( 'Name', 'lottery-results' ); ?> <span class="required">*</span></label>
                                <input type="text" id="lottery_name" name="lottery_name" value="<?php echo $is_editing ? esc_attr( $edit_lottery->name ) : ''; ?>" required>
                            </div>
                            
                            <div class="lr-form-group">
                                <label for="lottery_slug"><?php esc_html_e( 'Slug', 'lottery-results' ); ?></label>
                                <input type="text" id="lottery_slug" name="lottery_slug" value="<?php echo $is_editing ? esc_attr( $edit_lottery->slug ) : ''; ?>" placeholder="<?php esc_attr_e( 'Auto-generated from name', 'lottery-results' ); ?>">
                                <p class="description"><?php esc_html_e( 'Used in shortcodes and URLs. Leave empty to auto-generate.', 'lottery-results' ); ?></p>
                            </div>
                            
                            <div class="lr-form-group">
                                <label for="ball_count"><?php esc_html_e( 'Number of Balls', 'lottery-results' ); ?> <span class="required">*</span></label>
                                <input type="number" id="ball_count" name="ball_count" min="1" max="99" value="<?php echo $is_editing ? esc_attr( $edit_lottery->ball_count ) : '3'; ?>" required>
                            </div>
                        </div>
                        
                        <!-- Display Settings -->
                        <div class="lr-form-section lr-collapsible">
                            <h3 class="lr-collapsible-header">
                                <?php esc_html_e( 'Display Settings', 'lottery-results' ); ?>
                                <span class="dashicons dashicons-arrow-down-alt2"></span>
                            </h3>
                            <div class="lr-collapsible-content">
                                <div class="lr-form-group">
                                    <label for="settings_display_title"><?php esc_html_e( 'Display Title', 'lottery-results' ); ?></label>
                                    <input type="text" id="settings_display_title" name="settings_display_title" value="<?php echo esc_attr( $current_settings['display']['title'] ); ?>">
                                    <p class="description"><?php esc_html_e( 'Title shown above the results. Leave empty to use lottery name.', 'lottery-results' ); ?></p>
                                </div>
                                
                                <div class="lr-form-group lr-checkbox-group">
                                    <label>
                                        <input type="checkbox" name="settings_display_show_title" value="1" <?php checked( $current_settings['display']['show_title'] ); ?>>
                                        <?php esc_html_e( 'Show title', 'lottery-results' ); ?>
                                    </label>
                                </div>
                                
                                <div class="lr-form-group lr-checkbox-group">
                                    <label>
                                        <input type="checkbox" name="settings_display_show_date" value="1" <?php checked( $current_settings['display']['show_date'] ); ?>>
                                        <?php esc_html_e( 'Show date', 'lottery-results' ); ?>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Ball Settings -->
                        <div class="lr-form-section lr-collapsible">
                            <h3 class="lr-collapsible-header">
                                <?php esc_html_e( 'Ball Appearance', 'lottery-results' ); ?>
                                <span class="dashicons dashicons-arrow-down-alt2"></span>
                            </h3>
                            <div class="lr-collapsible-content">
                                <div class="lr-form-group">
                                    <label for="settings_balls_size"><?php esc_html_e( 'Size', 'lottery-results' ); ?></label>
                                    <select id="settings_balls_size" name="settings_balls_size">
                                        <option value="small" <?php selected( $current_settings['balls']['size'], 'small' ); ?>><?php esc_html_e( 'Small (50px)', 'lottery-results' ); ?></option>
                                        <option value="medium" <?php selected( $current_settings['balls']['size'], 'medium' ); ?>><?php esc_html_e( 'Medium (60px)', 'lottery-results' ); ?></option>
                                        <option value="large" <?php selected( $current_settings['balls']['size'], 'large' ); ?>><?php esc_html_e( 'Large (70px)', 'lottery-results' ); ?></option>
                                    </select>
                                </div>
                                
                                <div class="lr-form-row">
                                    <div class="lr-form-group lr-form-group-half">
                                        <label for="settings_balls_color_filled"><?php esc_html_e( 'Ball Color', 'lottery-results' ); ?></label>
                                        <input type="text" id="settings_balls_color_filled" name="settings_balls_color_filled" value="<?php echo esc_attr( $current_settings['balls']['color_filled'] ); ?>" class="lr-color-picker">
                                    </div>
                                    <div class="lr-form-group lr-form-group-half">
                                        <label for="settings_balls_text_color"><?php esc_html_e( 'Text Color', 'lottery-results' ); ?></label>
                                        <input type="text" id="settings_balls_text_color" name="settings_balls_text_color" value="<?php echo esc_attr( $current_settings['balls']['text_color'] ); ?>" class="lr-color-picker">
                                    </div>
                                </div>
                                
                                <div class="lr-form-row">
                                    <div class="lr-form-group lr-form-group-half">
                                        <label for="settings_balls_color_empty"><?php esc_html_e( 'Empty Ball Color', 'lottery-results' ); ?></label>
                                        <input type="text" id="settings_balls_color_empty" name="settings_balls_color_empty" value="<?php echo esc_attr( $current_settings['balls']['color_empty'] ); ?>" class="lr-color-picker">
                                    </div>
                                    <div class="lr-form-group lr-form-group-half">
                                        <label for="settings_balls_text_color_empty"><?php esc_html_e( 'Empty Text Color', 'lottery-results' ); ?></label>
                                        <input type="text" id="settings_balls_text_color_empty" name="settings_balls_text_color_empty" value="<?php echo esc_attr( $current_settings['balls']['text_color_empty'] ); ?>" class="lr-color-picker">
                                    </div>
                                </div>
                                
                                <div class="lr-form-group">
                                    <label for="settings_balls_border_radius"><?php esc_html_e( 'Border Radius', 'lottery-results' ); ?></label>
                                    <input type="text" id="settings_balls_border_radius" name="settings_balls_border_radius" value="<?php echo esc_attr( $current_settings['balls']['border_radius'] ); ?>" placeholder="50%">
                                    <p class="description"><?php esc_html_e( 'Use 50% for circles, or values like 10px for rounded squares.', 'lottery-results' ); ?></p>
                                </div>
                                
                                <div class="lr-form-row">
                                    <div class="lr-form-group lr-form-group-half">
                                        <label for="settings_balls_border_width"><?php esc_html_e( 'Border Width (px)', 'lottery-results' ); ?></label>
                                        <input type="number" id="settings_balls_border_width" name="settings_balls_border_width" min="0" max="10" value="<?php echo esc_attr( $current_settings['balls']['border_width'] ); ?>">
                                    </div>
                                    <div class="lr-form-group lr-form-group-half">
                                        <label for="settings_balls_border_color"><?php esc_html_e( 'Border Color', 'lottery-results' ); ?></label>
                                        <input type="text" id="settings_balls_border_color" name="settings_balls_border_color" value="<?php echo esc_attr( $current_settings['balls']['border_color'] ); ?>" class="lr-color-picker">
                                    </div>
                                </div>
                                
                                <div class="lr-form-group">
                                    <label for="settings_balls_spacing"><?php esc_html_e( 'Spacing (px)', 'lottery-results' ); ?></label>
                                    <input type="number" id="settings_balls_spacing" name="settings_balls_spacing" min="0" max="50" value="<?php echo esc_attr( $current_settings['balls']['spacing'] ); ?>">
                                </div>
                                
                                <div class="lr-form-group lr-checkbox-group">
                                    <label>
                                        <input type="checkbox" name="settings_balls_shadow" value="1" <?php checked( $current_settings['balls']['shadow'] ); ?>>
                                        <?php esc_html_e( 'Enable shadow', 'lottery-results' ); ?>
                                    </label>
                                </div>
                                
                                <div class="lr-form-group lr-checkbox-group">
                                    <label>
                                        <input type="checkbox" name="settings_balls_animation" value="1" <?php checked( $current_settings['balls']['animation'] ); ?>>
                                        <?php esc_html_e( 'Enable animation', 'lottery-results' ); ?>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Table Settings -->
                        <div class="lr-form-section lr-collapsible">
                            <h3 class="lr-collapsible-header">
                                <?php esc_html_e( 'Table Appearance', 'lottery-results' ); ?>
                                <span class="dashicons dashicons-arrow-down-alt2"></span>
                            </h3>
                            <div class="lr-collapsible-content">
                                <div class="lr-form-row">
                                    <div class="lr-form-group lr-form-group-half">
                                        <label for="settings_table_header_bg"><?php esc_html_e( 'Header Background', 'lottery-results' ); ?></label>
                                        <input type="text" id="settings_table_header_bg" name="settings_table_header_bg" value="<?php echo esc_attr( $current_settings['table']['header_bg'] ); ?>" class="lr-color-picker">
                                    </div>
                                    <div class="lr-form-group lr-form-group-half">
                                        <label for="settings_table_header_text"><?php esc_html_e( 'Header Text', 'lottery-results' ); ?></label>
                                        <input type="text" id="settings_table_header_text" name="settings_table_header_text" value="<?php echo esc_attr( $current_settings['table']['header_text'] ); ?>" class="lr-color-picker">
                                    </div>
                                </div>
                                
                                <div class="lr-form-row">
                                    <div class="lr-form-group lr-form-group-half">
                                        <label for="settings_table_row_hover"><?php esc_html_e( 'Row Hover', 'lottery-results' ); ?></label>
                                        <input type="text" id="settings_table_row_hover" name="settings_table_row_hover" value="<?php echo esc_attr( $current_settings['table']['row_hover'] ); ?>" class="lr-color-picker">
                                    </div>
                                    <div class="lr-form-group lr-form-group-half">
                                        <label for="settings_table_border_color"><?php esc_html_e( 'Border Color', 'lottery-results' ); ?></label>
                                        <input type="text" id="settings_table_border_color" name="settings_table_border_color" value="<?php echo esc_attr( $current_settings['table']['border_color'] ); ?>" class="lr-color-picker">
                                    </div>
                                </div>
                                
                                <div class="lr-form-group">
                                    <label for="settings_table_numbers_font"><?php esc_html_e( 'Numbers Font', 'lottery-results' ); ?></label>
                                    <select id="settings_table_numbers_font" name="settings_table_numbers_font">
                                        <option value="monospace" <?php selected( $current_settings['table']['numbers_font'], 'monospace' ); ?>>Monospace</option>
                                        <option value="inherit" <?php selected( $current_settings['table']['numbers_font'], 'inherit' ); ?>>Inherit (Theme Font)</option>
                                        <option value="'Courier New', monospace" <?php selected( $current_settings['table']['numbers_font'], "'Courier New', monospace" ); ?>>Courier New</option>
                                    </select>
                                </div>
                                
                                <div class="lr-form-group">
                                    <label for="settings_table_numbers_color"><?php esc_html_e( 'Numbers Color', 'lottery-results' ); ?></label>
                                    <input type="text" id="settings_table_numbers_color" name="settings_table_numbers_color" value="<?php echo esc_attr( $current_settings['table']['numbers_color'] ); ?>" class="lr-color-picker">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Live Preview -->
                        <div class="lr-form-section">
                            <h3><?php esc_html_e( 'Preview', 'lottery-results' ); ?></h3>
                            <div class="lr-preview-container" id="lr-ball-preview">
                                <div class="lr-preview-balls">
                                    <span class="lr-preview-ball">12</span>
                                    <span class="lr-preview-ball">34</span>
                                    <span class="lr-preview-ball">56</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="lr-form-actions">
                            <button type="submit" name="<?php echo esc_attr( $form_action ); ?>" class="button button-primary button-large">
                                <?php 
                                if ( $is_editing ) {
                                    esc_html_e( 'Update Lottery Type', 'lottery-results' );
                                } else {
                                    esc_html_e( 'Create Lottery Type', 'lottery-results' );
                                }
                                ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

