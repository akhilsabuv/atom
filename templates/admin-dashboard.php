<?php
// templates/admin-dashboard.php

global $wpdb;
$table_polls = $wpdb->prefix . 'atom_polls';
$table_votes = $wpdb->prefix . 'atom_votes';

// --- 1. HANDLE REQUEST PARAMETERS ---
$per_page = get_user_meta(get_current_user_id(), 'polls_per_page', true);
if (!$per_page) $per_page = 20;
$current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$offset = ($current_page - 1) * $per_page;

$status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : 'all';
$search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
$allowed_orderby = array('title', 'created_at', 'status', 'id');
$orderby = isset($_GET['orderby']) && in_array($_GET['orderby'], $allowed_orderby) ? $_GET['orderby'] : 'created_at';

$order = isset($_GET['order']) && strtoupper($_GET['order']) === 'ASC' ? 'ASC' : 'DESC';

// --- 2. BUILD QUERY ---
$where = "WHERE 1=1";

// Status Filter
if ($status === 'trash') {
    $where .= " AND status = 'trash'";
} else {
    // 'all' or 'publish' usually excludes trash
    $where .= " AND status != 'trash'";
}

// Search Filter
if (!empty($search)) {
    $where .= $wpdb->prepare(" AND title LIKE %s", '%' . $wpdb->esc_like($search) . '%');
}

// Counts for Views
$count_all = $wpdb->get_var("SELECT COUNT(*) FROM $table_polls WHERE status != 'trash'");
$count_trash = $wpdb->get_var("SELECT COUNT(*) FROM $table_polls WHERE status = 'trash'");
$count_published = $count_all; // Simple assumption for now, or query specifically if 'draft' exists

// Fetch Items
$total_items = $wpdb->get_var("SELECT COUNT(*) FROM $table_polls $where");
$total_pages = ceil($total_items / $per_page);

$polls = $wpdb->get_results("SELECT * FROM $table_polls $where ORDER BY $orderby $order LIMIT $per_page OFFSET $offset");

// --- 3. PAGINATION URLS ---
$base_url = admin_url('admin.php?page=atom_polls');
if ($status !== 'all') $base_url = add_query_arg('status', $status, $base_url);
if (!empty($search)) $base_url = add_query_arg('s', $search, $base_url);

?>

<div class="wrap">
    <!-- Header -->
    <h1 class="wp-heading-inline">
        <img src="<?php echo ATOM_PLUGIN_URL . 'assets/images/logo.png'; ?>" alt="Atom Polls" style="height: 32px; vertical-align: bottom; margin-right: 10px;">
        Atom Polls
    </h1>
    <a href="<?php echo admin_url('admin.php?page=atom_new_poll'); ?>" class="page-title-action">Add New</a>
    <hr class="wp-header-end">

    <!-- Views (Filters) -->
    <ul class="subsubsub">
        <li class="all">
            <a href="<?php echo admin_url('admin.php?page=atom_polls'); ?>" class="<?php echo $status === 'all' ? 'current' : ''; ?>">
                All <span class="count">(<?php echo $count_all; ?>)</span>
            </a> |
        </li>
        <li class="publish">
            <a href="<?php echo admin_url('admin.php?page=atom_polls&status=publish'); ?>" class="<?php echo $status === 'publish' ? 'current' : ''; ?>">
                Published <span class="count">(<?php echo $count_published; ?>)</span>
            </a> |
        </li>
        <li class="trash">
            <a href="<?php echo admin_url('admin.php?page=atom_polls&status=trash'); ?>" class="<?php echo $status === 'trash' ? 'current' : ''; ?>">
                Trash <span class="count">(<?php echo $count_trash; ?>)</span>
            </a>
        </li>
    </ul>

    <!-- Search Box -->
    <form method="get">
        <input type="hidden" name="page" value="atom_polls" />
        <?php if ($status !== 'all') : ?>
            <input type="hidden" name="status" value="<?php echo esc_attr($status); ?>" />
        <?php endif; ?>
        <?php wp_nonce_field('atom_bulk_action', 'atom_bulk_nonce'); ?>

        <p class="search-box">
            <label class="screen-reader-text" for="post-search-input">Search Polls:</label>
            <input type="search" id="post-search-input" name="s" value="<?php echo esc_attr($search); ?>">
            <input type="submit" id="search-submit" class="button" value="Search Polls">
        </p>

        <!-- Table Nav Top -->
        <div class="tablenav top">
            <div class="alignleft actions bulkactions">
                <label for="bulk-action-selector-top" class="screen-reader-text">Select bulk action</label>
                <select name="action" id="bulk-action-selector-top">
                    <option value="-1">Bulk actions</option>
                    <option value="trash">Move to Trash</option>
                    <option value="delete">Delete Permanently</option>
                </select>
                <input type="submit" id="doaction" class="button action" value="Apply">
            </div>

            <?php if ($total_pages > 1) : ?>
                <div class="tablenav-pages">
                    <span class="displaying-num"><?php echo $total_items; ?> items</span>
                    <span class="pagination-links">
                        <?php 
                        $first_page_url = remove_query_arg('paged');
                        $last_page_url = add_query_arg('paged', $total_pages);
                        $prev_page_url = $current_page > 1 ? add_query_arg('paged', $current_page - 1) : '#';
                        $next_page_url = $current_page < $total_pages ? add_query_arg('paged', $current_page + 1) : '#';
                        
                        $disable_first = $current_page == 1 ? 'disabled' : '';
                        $disable_last = $current_page == $total_pages ? 'disabled' : '';
                        ?>

                        <a class="first-page button <?php echo $disable_first; ?>" href="<?php echo $current_page == 1 ? '#' : esc_url($first_page_url); ?>">
                            <span class="screen-reader-text">First page</span><span aria-hidden="true">&laquo;</span>
                        </a>
                        <a class="prev-page button <?php echo $disable_first; ?>" href="<?php echo $current_page == 1 ? '#' : esc_url($prev_page_url); ?>">
                            <span class="screen-reader-text">Previous page</span><span aria-hidden="true">&lsaquo;</span>
                        </a>
                        
                        <span class="paging-input">
                            <label for="current-page-selector" class="screen-reader-text">Current Page</label>
                            <span class="tablenav-paging-text"><?php echo $current_page; ?> of <span class="total-pages"><?php echo $total_pages; ?></span></span>
                        </span>

                        <a class="next-page button <?php echo $disable_last; ?>" href="<?php echo $current_page == $total_pages ? '#' : esc_url($next_page_url); ?>">
                            <span class="screen-reader-text">Next page</span><span aria-hidden="true">&rsaquo;</span>
                        </a>
                        <a class="last-page button <?php echo $disable_last; ?>" href="<?php echo $current_page == $total_pages ? '#' : esc_url($last_page_url); ?>">
                            <span class="screen-reader-text">Last page</span><span aria-hidden="true">&raquo;</span>
                        </a>
                    </span>
                </div>
            <?php endif; ?>
            <br class="clear">
        </div>

        <!-- Table -->
        <table class="wp-list-table widefat fixed striped table-view-list posts">
            <thead>
                <tr>
                    <td id="cb" class="manage-column column-cb check-column"><input type="checkbox" id="cb-select-all-1"></td>
                    <th scope="col" class="manage-column column-title column-primary sortable <?php echo $orderby === 'title' ? $order : 'desc'; ?>">
                        <a href="<?php echo add_query_arg(array('orderby' => 'title', 'order' => ($order === 'ASC' ? 'DESC' : 'ASC')), $base_url); ?>">
                            <span>Title</span><span class="sorting-indicator"></span>
                        </a>
                    </th>
                    <th scope="col" class="manage-column column-shortcode">Shortcode</th>
                    <th scope="col" class="manage-column column-results">Results</th>
                    <th scope="col" class="manage-column column-date sortable <?php echo $orderby === 'created_at' ? $order : 'desc'; ?>">
                        <a href="<?php echo add_query_arg(array('orderby' => 'created_at', 'order' => ($order === 'ASC' ? 'DESC' : 'ASC')), $base_url); ?>">
                            <span>Date</span><span class="sorting-indicator"></span>
                        </a>
                    </th>
                    <th scope="col" class="manage-column column-status">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($polls) : ?>
                    <?php foreach ($polls as $poll) : ?>
                        <?php
                        $edit_link = admin_url('admin.php?page=atom_new_poll&id=' . $poll->id);
                        $trash_url = wp_nonce_url(admin_url('admin-post.php?action=atom_trash_poll&id=' . $poll->id), 'atom_trash_poll_' . $poll->id);
                        $delete_url = wp_nonce_url(admin_url('admin-post.php?action=atom_delete_poll&id=' . $poll->id), 'atom_delete_poll_' . $poll->id);
                        $restore_url = wp_nonce_url(admin_url('admin-post.php?action=atom_restore_poll&id=' . $poll->id), 'atom_restore_poll_' . $poll->id);
                        ?>
                        <tr>
                            <th scope="row" class="check-column"><input type="checkbox" name="post[]" value="<?php echo $poll->id; ?>"></th>
                            
                            <td class="title column-title has-row-actions column-primary" data-colname="Title">
                                <strong><a class="row-title" href="<?php echo esc_url($edit_link); ?>"><?php echo esc_html($poll->title); ?></a></strong>
                                <div class="row-actions">
                                    <?php if ($poll->status === 'trash') : ?>
                                        <span class="restore"><a href="<?php echo esc_url($restore_url); ?>">Restore</a> | </span>
                                        <span class="delete"><a href="<?php echo esc_url($delete_url); ?>" class="submitdelete" onclick="return confirm('Delete permanently?');">Delete Permanently</a></span>
                                    <?php else : ?>
                                        <span class="edit"><a href="<?php echo esc_url($edit_link); ?>">Edit</a> | </span>
                                        <span class="trash"><a href="<?php echo esc_url($trash_url); ?>" class="submitdelete">Trash</a></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            
                            <td class="shortcode column-shortcode" data-colname="Shortcode">
                                <span class="atom-shortcode-box" title="Click to Copy">
                                    <span class="dashicons dashicons-admin-page"></span> [atom id="<?php echo $poll->id; ?>"]
                                </span>
                            </td>
                            
                            <td class="results column-results" data-colname="Results">
                                <a href="<?php echo admin_url('admin.php?page=atom_results&id=' . $poll->id); ?>" class="button button-small"><span class="dashicons dashicons-chart-bar"></span> View Results</a>
                            </td>
                            
                            <td class="date column-date" data-colname="Date">
                                <?php echo date('Y/m/d', strtotime($poll->created_at)); ?><br>
                                <span style="color:#666; font-size:11px;"><?php echo ($poll->status === 'publish') ? 'Published' : ucfirst($poll->status); ?></span>
                            </td>

                            <td class="status column-status" data-colname="Status">
                                <?php 
                                $status_label = ucfirst($poll->status);
                                $status_class = $poll->status;

                                if ($poll->status === 'publish' && !empty($poll->end_date) && $poll->end_date !== '0000-00-00 00:00:00') {
                                    if (strtotime($poll->end_date) < current_time('timestamp')) {
                                        $status_label = 'Expired';
                                        $status_class = 'expired';
                                    }
                                }
                                ?>
                                <span class="atom-status-<?php echo esc_attr($status_class); ?>"><?php echo esc_html($status_label); ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr><td colspan="5">No polls found.</td></tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td class="manage-column column-cb check-column"><input type="checkbox" id="cb-select-all-2"></td>
                    <th scope="col" class="manage-column column-title column-primary">Title</th>
                    <th scope="col" class="manage-column column-shortcode">Shortcode</th>
                    <th scope="col" class="manage-column column-results">Results</th>
                    <th scope="col" class="manage-column column-date">Date</th>
                     <th scope="col" class="manage-column column-status">Status</th>
                </tr>
            </tfoot>
        </table>

        <!-- Table Nav Bottom -->
        <div class="tablenav bottom">
            <?php if ($total_pages > 1) : ?>
                <div class="tablenav-pages">
                    <span class="displaying-num"><?php echo $total_items; ?> items</span>
                    <span class="pagination-links">
                        <?php 
                        // Variables already defined above
                        $first_page_url = remove_query_arg('paged');
                        $last_page_url = add_query_arg('paged', $total_pages);
                        $prev_page_url = $current_page > 1 ? add_query_arg('paged', $current_page - 1) : '#';
                        $next_page_url = $current_page < $total_pages ? add_query_arg('paged', $current_page + 1) : '#';
                        
                        $disable_first = $current_page == 1 ? 'disabled' : '';
                        $disable_last = $current_page == $total_pages ? 'disabled' : '';
                        ?>

                        <a class="first-page button <?php echo $disable_first; ?>" href="<?php echo $current_page == 1 ? '#' : esc_url($first_page_url); ?>">
                            <span class="screen-reader-text">First page</span><span aria-hidden="true">&laquo;</span>
                        </a>
                        <a class="prev-page button <?php echo $disable_first; ?>" href="<?php echo $current_page == 1 ? '#' : esc_url($prev_page_url); ?>">
                            <span class="screen-reader-text">Previous page</span><span aria-hidden="true">&lsaquo;</span>
                        </a>
                        
                        <span class="paging-input">
                            <label for="current-page-selector" class="screen-reader-text">Current Page</label>
                            <span class="tablenav-paging-text"><?php echo $current_page; ?> of <span class="total-pages"><?php echo $total_pages; ?></span></span>
                        </span>

                        <a class="next-page button <?php echo $disable_last; ?>" href="<?php echo $current_page == $total_pages ? '#' : esc_url($next_page_url); ?>">
                            <span class="screen-reader-text">Next page</span><span aria-hidden="true">&rsaquo;</span>
                        </a>
                        <a class="last-page button <?php echo $disable_last; ?>" href="<?php echo $current_page == $total_pages ? '#' : esc_url($last_page_url); ?>">
                            <span class="screen-reader-text">Last page</span><span aria-hidden="true">&raquo;</span>
                        </a>
                    </span>
                </div>
            <?php endif; ?>
            <br class="clear">
        </div>

    </form>
</div>
