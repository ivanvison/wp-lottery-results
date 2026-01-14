<?php
/**
 * Admin view: All Results management
 *
 * @package Lottery_Results
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$is_editing = ! empty( $edit_result );
?>
<div class="wrap lr-admin-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'All Results', 'lottery-results' ); ?></h1>
    <hr class="wp-header-end">
    
    <?php if ( empty( $lottery_types ) ) : ?>
        <div class="notice notice-warning">
            <p>
                <?php 
                printf(
                    /* translators: %s: link to create lottery type */
                    esc_html__( 'No lottery types found. Please %s first.', 'lottery-results' ),
                    '<a href="' . esc_url( admin_url( 'admin.php?page=lottery-results' ) ) . '">' . esc_html__( 'create a lottery type', 'lottery-results' ) . '</a>'
                );
                ?>
            </p>
        </div>
    <?php else : ?>
        
        <div class="lr-admin-container">
            <!-- Left Column: Results Table -->
            <div class="lr-admin-main">
                <div class="lr-card">
                    <div class="lr-card-header">
                        <h2><?php esc_html_e( 'Results', 'lottery-results' ); ?></h2>
                        <div class="lr-card-actions">
                            <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'export_csv', 'lottery_type_id' => $lottery_type_id ), admin_url( 'admin.php?page=lottery-results-all' ) ), 'export_csv' ) ); ?>" class="button">
                                <?php esc_html_e( 'Export CSV', 'lottery-results' ); ?>
                            </a>
                        </div>
                    </div>
                    <div class="lr-card-body">
                        <!-- Filters -->
                        <form method="get" action="" class="lr-filter-form">
                            <input type="hidden" name="page" value="lottery-results-all">
                            
                            <div class="lr-filter-row">
                                <div class="lr-filter-group">
                                    <label for="lottery_type_id"><?php esc_html_e( 'Lottery Type', 'lottery-results' ); ?></label>
                                    <select name="lottery_type_id" id="lottery_type_id">
                                        <option value=""><?php esc_html_e( 'All Types', 'lottery-results' ); ?></option>
                                        <?php foreach ( $lottery_types as $lt ) : ?>
                                            <option value="<?php echo esc_attr( $lt->id ); ?>" <?php selected( $lottery_type_id, $lt->id ); ?>>
                                                <?php echo esc_html( $lt->name ); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="lr-filter-group">
                                    <label for="search_date"><?php esc_html_e( 'Date', 'lottery-results' ); ?></label>
                                    <input type="date" name="search_date" id="search_date" value="<?php echo esc_attr( $search_date ); ?>">
                                </div>
                                
                                <div class="lr-filter-group">
                                    <label for="search_numbers"><?php esc_html_e( 'Numbers', 'lottery-results' ); ?></label>
                                    <input type="text" name="search_numbers" id="search_numbers" value="<?php echo esc_attr( $search_numbers ); ?>" placeholder="<?php esc_attr_e( 'e.g., 12,34,56', 'lottery-results' ); ?>">
                                </div>
                                
                                <div class="lr-filter-group lr-filter-actions">
                                    <button type="submit" class="button"><?php esc_html_e( 'Filter', 'lottery-results' ); ?></button>
                                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=lottery-results-all' ) ); ?>" class="button"><?php esc_html_e( 'Clear', 'lottery-results' ); ?></a>
                                </div>
                            </div>
                        </form>
                        
                        <!-- Results Table -->
                        <form method="post" action="" id="lr-results-form">
                            <?php wp_nonce_field( 'lr_bulk_delete_results', 'lr_nonce' ); ?>
                            
                            <div class="tablenav top">
                                <div class="alignleft actions bulkactions">
                                    <button type="submit" name="lr_bulk_delete_results" class="button action" onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to delete the selected results?', 'lottery-results' ); ?>');">
                                        <?php esc_html_e( 'Delete Selected', 'lottery-results' ); ?>
                                    </button>
                                </div>
                                <div class="tablenav-pages">
                                    <span class="displaying-num">
                                        <?php 
                                        /* translators: %s: number of items */
                                        printf( esc_html( _n( '%s item', '%s items', $results_data['total'], 'lottery-results' ) ), number_format_i18n( $results_data['total'] ) );
                                        ?>
                                    </span>
                                </div>
                            </div>
                            
                            <table class="wp-list-table widefat fixed striped">
                                <thead>
                                    <tr>
                                        <td class="manage-column column-cb check-column">
                                            <input type="checkbox" id="cb-select-all">
                                        </td>
                                        <th><?php esc_html_e( 'Date', 'lottery-results' ); ?></th>
                                        <th><?php esc_html_e( 'Lottery', 'lottery-results' ); ?></th>
                                        <th><?php esc_html_e( 'Numbers', 'lottery-results' ); ?></th>
                                        <th><?php esc_html_e( 'Actions', 'lottery-results' ); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ( empty( $results_data['results'] ) ) : ?>
                                        <tr>
                                            <td colspan="5" class="lr-no-results">
                                                <?php esc_html_e( 'No results found.', 'lottery-results' ); ?>
                                            </td>
                                        </tr>
                                    <?php else : ?>
                                        <?php foreach ( $results_data['results'] as $result ) : ?>
                                            <tr>
                                                <th scope="row" class="check-column">
                                                    <input type="checkbox" name="result_ids[]" value="<?php echo esc_attr( $result->id ); ?>">
                                                </th>
                                                <td><?php echo esc_html( LR_Admin::convert_date_to_display_format( $result->draw_date ) ); ?></td>
                                                <td>
                                                    <span class="lr-lottery-badge"><?php echo esc_html( $result->lottery_name ); ?></span>
                                                </td>
                                                <td class="lr-numbers-cell">
                                                    <?php echo esc_html( LR_Lottery_Result::get_instance()->format_numbers( $result->numbers ) ); ?>
                                                </td>
                                                <td>
                                                    <a href="<?php echo esc_url( add_query_arg( array( 'action' => 'edit', 'result_id' => $result->id ), admin_url( 'admin.php?page=lottery-results-all' ) ) ); ?>" class="button button-small">
                                                        <?php esc_html_e( 'Edit', 'lottery-results' ); ?>
                                                    </a>
                                                    <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'delete_result', 'result_id' => $result->id ), admin_url( 'admin.php?page=lottery-results-all' ) ), 'delete_result_' . $result->id ) ); ?>" class="button button-small lr-delete-btn" data-confirm="<?php esc_attr_e( 'Are you sure you want to delete this result?', 'lottery-results' ); ?>">
                                                        <?php esc_html_e( 'Delete', 'lottery-results' ); ?>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </form>
                        
                        <!-- Pagination -->
                        <?php if ( $results_data['total_pages'] > 1 ) : ?>
                            <div class="tablenav bottom">
                                <div class="lr-admin-pagination">
                                    <?php
                                    $base_url = remove_query_arg( 'paged' );
                                    
                                    // First page
                                    if ( $page > 1 ) {
                                        echo '<a href="' . esc_url( $base_url ) . '" class="lr-admin-page-link">&laquo;</a>';
                                    }
                                    
                                    // Previous page
                                    if ( $page > 1 ) {
                                        $prev_url = 2 === $page ? $base_url : add_query_arg( 'paged', $page - 1, $base_url );
                                        echo '<a href="' . esc_url( $prev_url ) . '" class="lr-admin-page-link">&lt;</a>';
                                    }
                                    
                                    // Page numbers
                                    $start = max( 1, $page - 2 );
                                    $end   = min( $results_data['total_pages'], $page + 2 );
                                    
                                    if ( $start > 1 ) {
                                        echo '<a href="' . esc_url( $base_url ) . '" class="lr-admin-page-link">1</a>';
                                        if ( $start > 2 ) {
                                            echo '<span class="lr-admin-page-ellipsis">...</span>';
                                        }
                                    }
                                    
                                    for ( $i = $start; $i <= $end; $i++ ) {
                                        $page_url = 1 === $i ? $base_url : add_query_arg( 'paged', $i, $base_url );
                                        $class    = $i === $page ? 'lr-admin-page-link lr-admin-page-current' : 'lr-admin-page-link';
                                        echo '<a href="' . esc_url( $page_url ) . '" class="' . esc_attr( $class ) . '">' . esc_html( $i ) . '</a>';
                                    }
                                    
                                    if ( $end < $results_data['total_pages'] ) {
                                        if ( $end < $results_data['total_pages'] - 1 ) {
                                            echo '<span class="lr-admin-page-ellipsis">...</span>';
                                        }
                                        $last_url = add_query_arg( 'paged', $results_data['total_pages'], $base_url );
                                        echo '<a href="' . esc_url( $last_url ) . '" class="lr-admin-page-link">' . esc_html( $results_data['total_pages'] ) . '</a>';
                                    }
                                    
                                    // Next page
                                    if ( $page < $results_data['total_pages'] ) {
                                        $next_url = add_query_arg( 'paged', $page + 1, $base_url );
                                        echo '<a href="' . esc_url( $next_url ) . '" class="lr-admin-page-link">&gt;</a>';
                                    }
                                    
                                    // Last page
                                    if ( $page < $results_data['total_pages'] ) {
                                        $last_url = add_query_arg( 'paged', $results_data['total_pages'], $base_url );
                                        echo '<a href="' . esc_url( $last_url ) . '" class="lr-admin-page-link">&raquo;</a>';
                                    }
                                    ?>
                                </div>
                            </div>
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
                                esc_html_e( 'Edit Result', 'lottery-results' );
                            } else {
                                esc_html_e( 'Add New Result', 'lottery-results' );
                            }
                            ?>
                        </h2>
                        <?php if ( $is_editing ) : ?>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=lottery-results-all' ) ); ?>" class="lr-cancel-edit">
                                <?php esc_html_e( 'Cancel', 'lottery-results' ); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="lr-card-body">
                        <form method="post" action="" class="lr-form" id="lr-result-form">
                            <?php 
                            if ( $is_editing ) {
                                wp_nonce_field( 'lr_update_result', 'lr_nonce' );
                                echo '<input type="hidden" name="result_id" value="' . esc_attr( $edit_result->id ) . '">';
                                echo '<input type="hidden" name="lr_action" value="update_result">';
                            } else {
                                wp_nonce_field( 'lr_create_result', 'lr_nonce' );
                                echo '<input type="hidden" name="lr_action" value="create_result">';
                            }
                            $date_format = get_option( 'lr_date_format', 'MM-DD-YYYY' );
                            ?>
                            
                            <div class="lr-form-group">
                                <label for="result_lottery_type_id"><?php esc_html_e( 'Lottery Type', 'lottery-results' ); ?> <span class="required">*</span></label>
                                <select id="result_lottery_type_id" name="lottery_type_id" required>
                                    <option value=""><?php esc_html_e( 'Select Lottery Type', 'lottery-results' ); ?></option>
                                    <?php foreach ( $lottery_types as $lt ) : ?>
                                        <option value="<?php echo esc_attr( $lt->id ); ?>" data-ball-count="<?php echo esc_attr( $lt->ball_count ); ?>" <?php selected( $is_editing && $edit_result->lottery_type_id == $lt->id ); ?>>
                                            <?php echo esc_html( $lt->name ); ?> (<?php echo esc_html( $lt->ball_count ); ?> <?php esc_html_e( 'balls', 'lottery-results' ); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="lr-form-group">
                                <label for="result_draw_date"><?php esc_html_e( 'Date', 'lottery-results' ); ?> <span class="required">*</span></label>
                                <input type="date" id="result_draw_date" name="draw_date" value="<?php echo $is_editing ? esc_attr( $edit_result->draw_date ) : esc_attr( gmdate( 'Y-m-d' ) ); ?>" required>
                                <p class="description"><?php echo esc_html( sprintf( __( 'Display format: %s', 'lottery-results' ), $date_format ) ); ?></p>
                            </div>
                            
                            <div class="lr-form-group">
                                <label><?php esc_html_e( 'Numbers', 'lottery-results' ); ?> <span class="required">*</span></label>
                                <div class="lr-numbers-input-container" id="lr-numbers-container">
                                    <?php 
                                    if ( $is_editing ) {
                                        $numbers = LR_Lottery_Result::get_instance()->parse_numbers( $edit_result->numbers );
                                        foreach ( $numbers as $index => $num ) {
                                            printf(
                                                '<input type="number" name="numbers[]" min="0" max="99" value="%s" class="lr-number-input" placeholder="00">',
                                                esc_attr( $num )
                                            );
                                        }
                                    } else {
                                        // Show 3 inputs by default
                                        for ( $i = 0; $i < 3; $i++ ) {
                                            echo '<input type="number" name="numbers[]" min="0" max="99" class="lr-number-input" placeholder="00">';
                                        }
                                    }
                                    ?>
                                </div>
                                <p class="description"><?php esc_html_e( 'Number of inputs will adjust based on selected lottery type.', 'lottery-results' ); ?></p>
                            </div>
                            
                            <div class="lr-form-actions">
                                <button type="submit" name="<?php echo $is_editing ? 'lr_update_result' : 'lr_create_result'; ?>" class="button button-primary">
                                    <?php 
                                    if ( $is_editing ) {
                                        esc_html_e( 'Update Result', 'lottery-results' );
                                    } else {
                                        esc_html_e( 'Add Result', 'lottery-results' );
                                    }
                                    ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

