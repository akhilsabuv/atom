<?php
// templates/admin-results.php

$poll_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
global $wpdb;

// Fetch Poll
$poll = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}atom_polls WHERE id = %d", $poll_id));
if (!$poll) {
    echo '<div class="wrap"><h1>Poll not found</h1></div>';
    return;
}

// Fetch Options
$options = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}atom_options WHERE poll_id = %d ORDER BY id ASC", $poll_id));

// Search / Filters
$per_page = get_user_meta(get_current_user_id(), 'votes_per_page', true);
if (!$per_page) $per_page = 20;

$vote_type = isset($_GET['vote_type']) ? sanitize_text_field($_GET['vote_type']) : 'all';

$current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$offset = ($current_page - 1) * $per_page;

// 1. Calculate Stats (Efficiently)
// Use $sql_where from above (which uses $vote_type)
// Re-define where args for stats if needed, or reuse. 
// Note: $sql_where and $where_args are defined AFTER this block in previous file. I need to move Logic UP or duplicate.
// BETTER: Move the $vote_type logic to TOP of file (already done? No, it was line 21).
// Move the $sql_where construction ABOVE stats calculation.

$where_args_stats = array($poll_id);
$sql_where_stats = "WHERE poll_id = %d";

if ($vote_type === 'manual') {
    $sql_where_stats .= " AND ip_address = 'Manual Entry'";
} elseif ($vote_type === 'public') {
    $sql_where_stats .= " AND ip_address != 'Manual Entry'";
}

// Get Total
$total_votes = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}atom_votes $sql_where_stats", $where_args_stats));

// Get Counts per Option
$raw_counts = $wpdb->get_results($wpdb->prepare("
    SELECT option_id, 
           COUNT(*) as count,
           SUM(CASE WHEN ip_address = 'Manual Entry' THEN 1 ELSE 0 END) as manual_count
    FROM {$wpdb->prefix}atom_votes 
    $sql_where_stats 
    GROUP BY option_id
", $where_args_stats), OBJECT_K);

$stats = array();
foreach ($options as $opt) {
    $count = isset($raw_counts[$opt->id]) ? intval($raw_counts[$opt->id]->count) : 0;
    $manual = isset($raw_counts[$opt->id]) ? intval($raw_counts[$opt->id]->manual_count) : 0;
    $public = $count - $manual;
    $percent = ($total_votes > 0) ? round(($count / $total_votes) * 100, 1) : 0;
    
    $stats[] = array(
        'text' => $opt->text,
        'count' => $count,
        'manual' => $manual,
        'public' => $public,
        'percent' => $percent
    );
}

// 2. Fetch Votes (Paginated for Log)
$where_args = array($poll_id);
$sql_where = "WHERE v.poll_id = %d";

if ($vote_type === 'manual') {
    $sql_where .= " AND v.ip_address = 'Manual Entry'";
} elseif ($vote_type === 'public') {
    $sql_where .= " AND v.ip_address != 'Manual Entry'";
}

// Recalculate Total Items based on filter for pagination
$total_items = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM {$wpdb->prefix}atom_votes v $sql_where", 
    $where_args
));

$total_pages = ceil($total_items / $per_page);

$query_args = $where_args;
$query_args[] = $per_page;
$query_args[] = $offset;

$votes = $wpdb->get_results($wpdb->prepare("
    SELECT v.*, o.text as option_text 
    FROM {$wpdb->prefix}atom_votes v 
    LEFT JOIN {$wpdb->prefix}atom_options o ON v.option_id = o.id 
    $sql_where
    ORDER BY v.created_at DESC
    LIMIT %d OFFSET %d
", $query_args));

// Tabs
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'statistics';
?>

<div class="wrap">
    <h1 class="wp-heading-inline">
        <img src="<?php echo ATOM_PLUGIN_URL . 'assets/images/logo.png'; ?>" alt="Atom Polls" style="height: 32px; vertical-align: bottom; margin-right: 10px;">
        Poll Results: <?php echo esc_html($poll->title); ?>
    </h1>
    <a href="<?php echo admin_url('admin.php?page=atom_polls'); ?>" class="page-title-action">Back to Polls</a>
    <hr class="wp-header-end">

    <nav class="nav-tab-wrapper">
        <a href="<?php echo add_query_arg('tab', 'statistics'); ?>" class="nav-tab <?php echo $active_tab === 'statistics' ? 'nav-tab-active' : ''; ?>">Statistics</a>
        <a href="<?php echo add_query_arg('tab', 'results'); ?>" class="nav-tab <?php echo $active_tab === 'results' ? 'nav-tab-active' : ''; ?>">Results</a>
    </nav>

    <div class="atom-results-content" style="margin-top: 20px; background: #fff; padding: 20px; border: 1px solid #c3c4c7; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
        
        <?php if ($active_tab === 'statistics') : ?>
            <!-- Statistics Tab -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0;">Vote Breakdown</h2>
                <div class="atom-stats-filter">
                    <a href="<?php echo add_query_arg('vote_type', 'all'); ?>" class="button <?php echo $vote_type === 'all' ? 'button-primary' : 'button-secondary'; ?>">All Votes</a>
                    <a href="<?php echo add_query_arg('vote_type', 'public'); ?>" class="button <?php echo $vote_type === 'public' ? 'button-primary' : 'button-secondary'; ?>">Public Only</a>
                </div>
            </div>
            
            <div style="max-width: 800px; margin-top: 30px;">
                <?php foreach ($stats as $stat) : ?>
                    <div style="margin-bottom: 25px; display: flex; align-items: center;">
                        <div style="width: 150px; text-align: right; padding-right: 15px; font-weight: 500;">
                            <?php echo esc_html($stat['text']); ?>
                            <div style="font-size: 11px; color: #666; font-weight: normal;"><?php echo $stat['count']; ?> (<?php echo $stat['percent']; ?>%)</div>
                            <div style="font-size: 10px; color: #999; margin-top: 2px;">
                                <span title="Public Votes">Pub: <?php echo $stat['public']; ?></span> | <span title="Manual Votes">Man: <?php echo $stat['manual']; ?></span>
                            </div>
                        </div>
                        <div style="flex: 1; border-left: 1px solid #ccc; padding-left: 0; position: relative; height: 40px;">
                            <!-- Grid lines approximation -->
                            <?php for($i=0; $i<=10; $i++): ?>
                                <div style="position: absolute; left: <?php echo $i*10; ?>%; top:0; bottom: -10px; border-left: 1px solid #eee; height: 125%; z-index: 0;"></div>
                            <?php endfor; ?>
                            
                            <!-- Bar -->
                            <div style="
                                height: 100%; 
                                background-color: #2271b1; 
                                width: <?php echo $stat['percent']; ?>%; 
                                position: relative; 
                                z-index: 1; 
                                border-radius: 0 4px 4px 0;
                                transition: width 0.5s ease;
                                display: flex;
                                align-items: center;
                                color: #fff;
                                font-weight: bold;
                                padding-left: 10px;
                                box-sizing: border-box;
                            ">
                                <?php if($stat['percent'] > 5) echo $stat['count']; ?>
                            </div>
                        </div>
                         <!-- Number label if bar is too short -->
                        <div style="width: 50px; padding-left: 10px;">
                            <?php if($stat['percent'] <= 5) echo $stat['count']; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <!-- X-Axis Labels (Simulated) -->
                <div style="display: flex; margin-left: 150px; margin-top: -10px; padding-top: 10px; border-top: 1px solid #ccc;">
                    <div style="width: 20%; font-size: 10px; color: #999;">0%</div>
                    <div style="width: 20%; font-size: 10px; color: #999;">20%</div>
                    <div style="width: 20%; font-size: 10px; color: #999;">40%</div>
                    <div style="width: 20%; font-size: 10px; color: #999;">60%</div>
                    <div style="width: 20%; font-size: 10px; color: #999;">80%</div>
                    <div style="width: 0%; font-size: 10px; color: #999;">100%</div>
                </div>

                <div style="margin-top: 30px; text-align: center; color: #666;">
                    Total Votes: <strong><?php echo $total_votes; ?></strong>
                </div>
            </div>

        <?php else : ?>
            <!-- Results Tab -->
            
            <?php if ($total_pages > 1) : ?>
                <div class="tablenav top" style="margin: 0 0 10px;">
                    <div class="alignleft actions">
                        <form method="get">
                            <input type="hidden" name="page" value="atom_results" />
                            <input type="hidden" name="id" value="<?php echo $poll_id; ?>" />
                            <input type="hidden" name="tab" value="results" />
                            <select name="vote_type">
                                <option value="all" <?php selected($vote_type, 'all'); ?>>All Types</option>
                                <option value="public" <?php selected($vote_type, 'public'); ?>>Public Votes</option>
                            </select>
                            <input type="submit" class="button" value="Filter">
                        </form>
                    </div>

                    <div class="tablenav-pages">
                         <span class="displaying-num"><?php echo $total_items; ?> items</span>
                         <span class="pagination-links">
                            <?php 
                            $base_url = add_query_arg('vote_type', $vote_type); 
                            $first_page_url = remove_query_arg('paged', $base_url);
                            $last_page_url = add_query_arg('paged', $total_pages, $base_url);
                            $prev_page_url = $current_page > 1 ? add_query_arg('paged', $current_page - 1, $base_url) : '#';
                            $next_page_url = $current_page < $total_pages ? add_query_arg('paged', $current_page + 1, $base_url) : '#';
                            
                            $disable_first = $current_page == 1 ? 'disabled' : '';
                            $disable_last = $current_page == $total_pages ? 'disabled' : '';
                            ?>
                            <a class="first-page button <?php echo $disable_first; ?>" href="<?php echo $current_page == 1 ? '#' : esc_url($first_page_url); ?>">&laquo;</a>
                            <a class="prev-page button <?php echo $disable_first; ?>" href="<?php echo $current_page == 1 ? '#' : esc_url($prev_page_url); ?>">&lsaquo;</a>
                            <span class="paging-input"><span class="tablenav-paging-text"><?php echo $current_page; ?> of <span class="total-pages"><?php echo $total_pages; ?></span></span></span>
                            <a class="next-page button <?php echo $disable_last; ?>" href="<?php echo $current_page == $total_pages ? '#' : esc_url($next_page_url); ?>">&rsaquo;</a>
                            <a class="last-page button <?php echo $disable_last; ?>" href="<?php echo $current_page == $total_pages ? '#' : esc_url($last_page_url); ?>">&raquo;</a>
                         </span>
                    </div>
                    <br class="clear">
                </div>
            <?php endif; ?>

            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th style="width: 20%;">Date</th>
                        <th style="width: 10%;">Type</th>
                        <th style="width: 20%;">Source / IP</th>
                        <th>Option Selected</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($votes) : ?>
                        <?php foreach ($votes as $vote) : ?>
                            <tr>
                                <td><?php echo date('Y/m/d H:i:s', strtotime($vote->created_at)); ?></td>
                                <td>
                                    <?php if($vote->ip_address === 'Manual Entry'): ?>
                                        <span style="color:#d63638; font-weight:bold;">Manual</span>
                                    <?php else: ?>
                                        <span style="color:#008a20; font-weight:bold;">Public</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo esc_html($vote->ip_address); ?></td>
                                <td><?php echo esc_html($vote->option_text); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr><td colspan="3">No votes yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if ($total_pages > 1) : ?>
                <div class="tablenav bottom">
                    <div class="tablenav-pages">
                         <span class="displaying-num"><?php echo $total_items; ?> items</span>
                         <span class="pagination-links">
                            <a class="first-page button <?php echo $disable_first; ?>" href="<?php echo $current_page == 1 ? '#' : esc_url($first_page_url); ?>">&laquo;</a>
                            <a class="prev-page button <?php echo $disable_first; ?>" href="<?php echo $current_page == 1 ? '#' : esc_url($prev_page_url); ?>">&lsaquo;</a>
                            <span class="paging-input"><span class="tablenav-paging-text"><?php echo $current_page; ?> of <span class="total-pages"><?php echo $total_pages; ?></span></span></span>
                            <a class="next-page button <?php echo $disable_last; ?>" href="<?php echo $current_page == $total_pages ? '#' : esc_url($next_page_url); ?>">&rsaquo;</a>
                            <a class="last-page button <?php echo $disable_last; ?>" href="<?php echo $current_page == $total_pages ? '#' : esc_url($last_page_url); ?>">&raquo;</a>
                         </span>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>

    </div>

    <!-- Manual Vote Entry (Fake Results) -->
    <div class="atom-results-content" style="margin-top: 20px; background: #fff; padding: 20px; border: 1px solid #c3c4c7; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
        <h2 style="margin-top: 0;">Add Manual Votes</h2>
        <p class="description">Manually add votes to a specific option. These will be logged as "Manual Entry".</p>
        
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="margin-top: 15px; display: flex; gap: 10px; align-items: flex-end;">
            <input type="hidden" name="action" value="atom_add_manual_votes">
            <input type="hidden" name="poll_id" value="<?php echo $poll_id; ?>">
            <?php wp_nonce_field('atom_add_manual_votes_action', 'atom_manual_nonce'); ?>

            <div>
                <label style="font-weight: 500; display: block; margin-bottom: 5px;">Option</label>
                <select name="option_id" required style="min-width: 200px;">
                    <option value="">Select Option</option>
                    <?php foreach ($options as $opt) : ?>
                        <option value="<?php echo $opt->id; ?>"><?php echo esc_html($opt->text); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label style="font-weight: 500; display: block; margin-bottom: 5px;">Count</label>
                <input type="number" name="vote_count" min="1" value="1" style="width: 80px;" required>
            </div>

            <div>
                <input type="submit" class="button button-primary" value="Add Votes">
            </div>
        </form>
    </div>

</div>
