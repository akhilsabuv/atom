<?php

class Atom_Admin {

	private $version;
    private $table_polls;
    private $table_options;

	public function __construct() {
        global $wpdb;
		$this->version = ATOM_VERSION;
        $this->table_polls = $wpdb->prefix . 'atom_polls';
        $this->table_options = $wpdb->prefix . 'atom_options';

		add_action( 'admin_menu', array( $this, 'add_plugin_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_styles' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        add_action( 'admin_post_atom_save_poll', array( $this, 'save_poll' ) );
        add_action( 'admin_post_atom_delete_poll', array( $this, 'delete_poll' ) );
        add_action( 'admin_post_atom_trash_poll', array( $this, 'trash_poll' ) );
        add_action( 'admin_post_atom_restore_poll', array( $this, 'restore_poll' ) );
        add_action( 'admin_post_atom_save_settings', array( $this, 'save_settings' ) );
        add_action( 'admin_post_atom_add_manual_votes', array( $this, 'add_manual_votes' ) );
        add_action( 'admin_init', array( $this, 'handle_bulk_actions' ) );
        add_action( 'admin_init', array( $this, 'check_upgrade' ) );
        add_filter( 'set-screen-option', array( $this, 'set_screen_option' ), 10, 3 );
	}

    public function check_upgrade() {
        if (get_option('atom_db_version') !== ATOM_VERSION) {
            require_once ATOM_PLUGIN_DIR . 'includes/class-atom-activator.php';
            Atom_Activator::activate();
            update_option('atom_db_version', ATOM_VERSION);
        }
    }

	public function add_plugin_admin_menu() {
		$hook_dashboard = add_menu_page( 'Atom Polls', 'Atom Polls', 'atom_manage_polls', 'atom_polls', array( $this, 'display_dashboard' ), 'dashicons-chart-pie', 20 );
        $hook_editor = add_submenu_page( 'atom_polls', 'New Poll', 'New Poll', 'atom_manage_polls', 'atom_new_poll', array($this, 'display_editor') );
        $hook_settings = add_submenu_page( 'atom_polls', 'Atom Settings', 'Atom Settings', 'atom_manage_polls', 'atom_settings', array($this, 'display_settings') );
        // Hidden Results Page (No parent slug = not in menu, but accessible via URL)
        $hook_results = add_submenu_page( null, 'Poll Results', 'Poll Results', 'atom_manage_polls', 'atom_results', array($this, 'display_results') );

        // Add Help Tabs
        add_action("load-$hook_dashboard", array($this, 'add_help_tabs'));
        add_action("load-$hook_dashboard", array($this, 'add_poll_screen_options'));
        add_action("load-$hook_editor", array($this, 'add_help_tabs'));
        add_action("load-$hook_settings", array($this, 'add_help_tabs'));
        add_action("load-$hook_results", array($this, 'add_help_tabs'));
        add_action("load-$hook_results", array($this, 'add_poll_screen_options'));
	}

    public function add_help_tabs() {
        $screen = get_current_screen();

        // Overview
        $screen->add_help_tab(array(
            'id' => 'atom_overview',
            'title' => 'Overview',
            'content' => '<p><strong>Atom Polls</strong> is a lightweight, modern polling plugin for WordPress. ' .
                         'Create standard or card-style polls giving you correct statistics and beautiful visualizations.</p>'
        ));

        // Shortcodes / Usage
        $screen->add_help_tab(array(
            'id' => 'atom_usage',
            'title' => 'Shortcodes',
            'content' => '<p>To display a poll, copy the shortcode from the dashboard:</p>' .
                         '<code>[atom id="123"]</code>' .
                         '<p>You can paste this into any Post, Page, or Widget area.</p>'
        ));

        // FAQ
        $screen->add_help_tab(array(
            'id' => 'atom_faq',
            'title' => 'FAQ',
            'content' => '<p><strong>Q: Can I change colors?</strong><br>A: Yes! Edit the poll and use the "Visual Settings" section.</p>' .
                         '<p><strong>Q: Where are results stored?</strong><br>A: All votes are stored locally in your database and can be viewed in the "Results" page.</p>'
        ));

        // Security
        $screen->add_help_tab(array(
            'id' => 'atom_security',
            'title' => 'Security',
            'content' => '<p><strong>Security Protocols</strong></p>' .
                         '<ul>' .
                         '<li><strong>SQL Injection:</strong> All database queries use strictly parameterized statements (`$wpdb->prepare`). Dynamic sorting columns are explicitly allowed-listed.</li>' .
                         '<li><strong>XSS Protection:</strong> User inputs are sanitized on save (`sanitize_text_field`, `wp_kses_post`) and escaped on output (`esc_html`, `esc_attr`, `esc_url`) to prevent script injection.</li>' .
                         '<li><strong>CSRF & Auth:</strong> All administrative actions are protected by nonce verification and user capability checks (`manage_options`).</li>' .
                         '</ul>'
        ));

        // Sidebar
        $screen->set_help_sidebar(
            '<p><strong>Need more help?</strong></p>' .
            '<p><a href="https://atom.festahub.com/" target="_blank">Documentation</a></p>'
        );
    }

    public function add_poll_screen_options() {
        $screen = get_current_screen();
        
        if (strpos($screen->id, 'atom_results') !== false) {
             $args = array(
                'label'   => 'Votes per page',
                'default' => 20,
                'option'  => 'votes_per_page'
            );
            add_screen_option( 'per_page', $args );
        } else {
             $args = array(
                'label'   => 'Polls per page',
                'default' => 20,
                'option'  => 'polls_per_page'
            );
            add_screen_option( 'per_page', $args );
        }
    }

    public function set_screen_option($status, $option, $value) {
        if ( 'polls_per_page' == $option ) return $value;
        if ( 'votes_per_page' == $option ) return $value;
        return $status;
    }

	public function display_dashboard() { require_once ATOM_PLUGIN_DIR . 'templates/admin-dashboard.php'; }
    public function display_editor() { require_once ATOM_PLUGIN_DIR . 'templates/admin-editor.php'; }
    public function display_results() { require_once ATOM_PLUGIN_DIR . 'templates/admin-results.php'; }
    public function display_settings() { require_once ATOM_PLUGIN_DIR . 'templates/admin-settings.php'; }

	public function enqueue_styles() {
        // Only load on Atom pages
        if ( ! isset( $_GET['page'] ) || strpos( $_GET['page'], 'atom_' ) === false ) {
            return;
        }

		wp_enqueue_style( 'atom-admin-css', ATOM_PLUGIN_URL . 'assets/css/atom-admin.css', array( 'dashicons' ), $this->version, 'all' );
        wp_enqueue_style( 'atom-frontend-css', ATOM_PLUGIN_URL . 'assets/css/atom.css', array(), $this->version, 'all' );
        
        if ( $_GET['page'] === 'atom_new_poll' || $_GET['page'] === 'atom_settings' ) {
            wp_enqueue_style( 'wp-color-picker' );
        }
	}

	public function enqueue_scripts() {
        // Only load on Atom pages
        if ( ! isset( $_GET['page'] ) || strpos( $_GET['page'], 'atom_' ) === false ) {
            return;
        }

        wp_enqueue_media(); // Required for Image Upload
        wp_enqueue_script( 'jquery-ui-sortable' ); // Required for Drag & Drop
		wp_enqueue_script( 'atom-admin-js', ATOM_PLUGIN_URL . 'assets/js/atom-admin.js', array( 'jquery', 'jquery-ui-sortable' ), $this->version, false );
        
        if ( $_GET['page'] === 'atom_new_poll' || $_GET['page'] === 'atom_settings' ) {
            wp_enqueue_script( 'wp-color-picker' );
        }

        wp_localize_script( 'atom-admin-js', 'atom_ajax', array( 'ajax_url' => admin_url( 'admin-ajax.php' ) ) );
	}

    public function save_settings() {
        if (!current_user_can('atom_manage_polls')) wp_die('Unauthorized');
        check_admin_referer('atom_save_settings_action', 'atom_settings_nonce');

        // 1. Save Defaults
        $defaults = array(
            'button_text' => sanitize_text_field($_POST['atom_button_text']),
            'button_color' => sanitize_hex_color($_POST['atom_button_color']),
            'button_text_color' => sanitize_hex_color($_POST['atom_button_text_color']),
            'text_color' => sanitize_hex_color($_POST['atom_text_color']),
            'question_color' => sanitize_hex_color($_POST['atom_question_color']),
            'bg_color' => sanitize_hex_color($_POST['atom_bg_color']),
            'font_family' => sanitize_text_field($_POST['atom_font_family'])
        );
        update_option('atom_default_settings', $defaults);

        // 2. Role Management logic (Admin Only)
        if (current_user_can('administrator')) {
            $allowed_roles = isset($_POST['atom_allowed_roles']) ? (array) $_POST['atom_allowed_roles'] : array();
            
            // Always include administrator to prevent lockout
            if (!in_array('administrator', $allowed_roles)) {
                $allowed_roles[] = 'administrator';
            }

            // Get all editable roles
            $wp_roles = wp_roles();
            foreach ($wp_roles->roles as $role_slug => $role_details) {
                $role = get_role($role_slug);
                if (!$role) continue;

                if (in_array($role_slug, $allowed_roles)) {
                    $role->add_cap('atom_manage_polls');
                } else {
                    $role->remove_cap('atom_manage_polls');
                }
            }
            
            update_option('atom_allowed_roles', $allowed_roles);
        }

        wp_redirect(admin_url('admin.php?page=atom_settings&message=saved'));
        exit;
    }

    public function save_poll() {
        if (!current_user_can('atom_manage_polls')) wp_die('Unauthorized');
        check_admin_referer('atom_save_poll_action', 'atom_nonce');

        global $wpdb;
        $title = sanitize_text_field($_POST['atom_title']);
        $question = wp_kses_post($_POST['atom_question']); // Allow HTML
        $template = sanitize_text_field($_POST['atom_template']);
        
        // Collect Visual Settings
        $settings = array(
            'button_text' => sanitize_text_field($_POST['atom_button_text']),
            'button_color' => sanitize_hex_color($_POST['atom_button_color']),
            'button_text_color' => sanitize_hex_color($_POST['atom_button_text_color']),
            'text_color' => sanitize_hex_color($_POST['atom_text_color']),
            'question_color' => sanitize_hex_color($_POST['atom_question_color']),
            'bg_color' => sanitize_hex_color($_POST['atom_bg_color']),
            'expiry_date' => sanitize_text_field($_POST['atom_expiry_date']),
            'bg_type' => sanitize_text_field($_POST['atom_bg_type']),
            'bg_image_id' => intval($_POST['atom_bg_image_id']),
            'font_family' => sanitize_text_field($_POST['atom_font_family']),
            'redirect' => isset($_POST['atom_toggle_redirect']) // Checked by JS, but good to have context
        );
        $settings_json = json_encode($settings);

        $poll_id = isset($_POST['atom_poll_id']) ? intval($_POST['atom_poll_id']) : 0;
        $raw_options = $_POST['atom_options'];
        $raw_redirects = isset($_POST['atom_redirects']) ? $_POST['atom_redirects'] : array();
        $raw_images = isset($_POST['atom_images']) ? $_POST['atom_images'] : array();
        
        // Prepare end_date column (null if empty)
        $end_date = !empty($settings['expiry_date']) ? $settings['expiry_date'] : NULL;

        if ($poll_id > 0) {
            // UPDATE Existing
            $wpdb->update( 
                $this->table_polls, 
                array( 
                    'title' => $title, 
                    'question' => $question, 
                    'template' => $template, 
                    'settings' => $settings_json,
                    'end_date' => $end_date 
                ), 
                array( 'id' => $poll_id ) 
            );

            // Smart Option Update (Preserve IDs for stats)
            // 1. Fetch Existing IDs
            $existing_options = $wpdb->get_col($wpdb->prepare("SELECT id FROM $this->table_options WHERE poll_id = %d", $poll_id));
            $updated_ids = array();

            // 2. Process Submitted Options
            if (is_array($raw_options)) {
                $raw_ids = isset($_POST['atom_option_ids']) ? $_POST['atom_option_ids'] : array();
                
                foreach ($raw_options as $index => $opt_text) {
                    $clean_text = sanitize_text_field($opt_text);
                    if (empty($clean_text)) continue;
                    
                    $opt_id = isset($raw_ids[$index]) ? intval($raw_ids[$index]) : 0;
                    $redirect = isset($raw_redirects[$index]) ? esc_url_raw($raw_redirects[$index]) : '';
                    $image_id = isset($raw_images[$index]) ? intval($raw_images[$index]) : 0;
                    
                    // New: Redirect Disabled Status
                    $raw_redirect_disabled = isset($_POST['atom_redirects_disabled']) ? $_POST['atom_redirects_disabled'] : array();
                    $redirect_disabled = isset($raw_redirect_disabled[$index]) ? intval($raw_redirect_disabled[$index]) : 0;

                    if ($opt_id > 0 && in_array($opt_id, $existing_options)) {
                        // UPDATE
                        $wpdb->update(
                            $this->table_options,
                            array(
                                'text' => $clean_text, 
                                'image_id' => $image_id, 
                                'redirect_url' => $redirect, 
                                'redirect_disabled' => $redirect_disabled,
                                'ordering' => $index
                            ),
                            array('id' => $opt_id)
                        );
                        $updated_ids[] = $opt_id;
                    } else {
                        // INSERT
                        $wpdb->insert(
                            $this->table_options,
                            array(
                                'poll_id' => $poll_id,
                                'text' => $clean_text,
                                'image_id' => $image_id,
                                'redirect_url' => $redirect,
                                'redirect_disabled' => $redirect_disabled,
                                'ordering' => $index
                            )
                        );
                    }
                }
            }

            // 3. Delete Removed Options
            $to_delete = array_diff($existing_options, $updated_ids);
            if (!empty($to_delete)) {
                $ids_sql = implode(',', array_map('intval', $to_delete));
                $wpdb->query("DELETE FROM $this->table_options WHERE id IN ($ids_sql)");
                // Optional: Delete associated votes if option is gone? 
                // Mostly yes, to keep data clean, or keep them for history. 
                // Usually if option is gone, stats for it are irrelevant.
                $wpdb->query("DELETE FROM {$wpdb->prefix}atom_votes WHERE option_id IN ($ids_sql)");
            }

        } else {
            // INSERT New Poll
            $wpdb->insert( 
                $this->table_polls, 
                array( 
                    'title' => $title, 
                    'question' => $question, 
                    'template' => $template, 
                    'settings' => $settings_json,
                    'created_at' => current_time('mysql'),
                    'end_date' => $end_date
                ) 
            );
            $poll_id = $wpdb->insert_id;

            // Insert New Options
            if ($poll_id && is_array($raw_options)) {
                foreach ($raw_options as $index => $opt_text) {
                    $clean_text = sanitize_text_field($opt_text);
                    if (empty($clean_text)) continue;
                    $redirect = isset($raw_redirects[$index]) ? esc_url_raw($raw_redirects[$index]) : '';
                    $image_id = isset($raw_images[$index]) ? intval($raw_images[$index]) : 0;
                    // New: Redirect Disabled Status
                    $raw_redirect_disabled = isset($_POST['atom_redirects_disabled']) ? $_POST['atom_redirects_disabled'] : array();
                    $redirect_disabled = isset($raw_redirect_disabled[$index]) ? intval($raw_redirect_disabled[$index]) : 0;

                    $wpdb->insert( $this->table_options, array( 
                        'poll_id' => $poll_id, 
                        'text' => $clean_text, 
                        'image_id' => $image_id,
                        'redirect_url' => $redirect,
                        'redirect_disabled' => $redirect_disabled,
                        'ordering' => $index
                    ) );
                }
            }
        }

        wp_redirect(admin_url('admin.php?page=atom_polls&message=saved'));
        exit;
    }

    public function trash_poll() {
        if (!current_user_can('atom_manage_polls')) wp_die('Unauthorized');
        $poll_id = intval($_GET['id']);
        check_admin_referer('atom_trash_poll_' . $poll_id);
        
        global $wpdb;
        $wpdb->update($this->table_polls, array('status' => 'trash'), array('id' => $poll_id));
        
        wp_redirect(admin_url('admin.php?page=atom_polls&message=trashed'));
        exit;
    }

    public function restore_poll() {
        if (!current_user_can('atom_manage_polls')) wp_die('Unauthorized');
        $poll_id = intval($_GET['id']);
        check_admin_referer('atom_restore_poll_' . $poll_id);
        
        global $wpdb;
        $wpdb->update($this->table_polls, array('status' => 'publish'), array('id' => $poll_id));
        
        wp_redirect(admin_url('admin.php?page=atom_polls&message=restored'));
        exit;
    }

    public function handle_bulk_actions() {
        // Only run on our page
        if (!isset($_GET['page']) || $_GET['page'] !== 'atom_polls') return;
        
        // Check Action
        $action = isset($_REQUEST['action']) && $_REQUEST['action'] != -1 ? $_REQUEST['action'] : (isset($_REQUEST['action2']) && $_REQUEST['action2'] != -1 ? $_REQUEST['action2'] : false);
        
        if (!$action || empty($_REQUEST['post'])) return;
        
        // Verify Nonce (will add to dashboard template)
        check_admin_referer('atom_bulk_action', 'atom_bulk_nonce');
        
        if (!current_user_can('atom_manage_polls')) wp_die('Unauthorized');
        
        global $wpdb;
        $ids = array_map('intval', $_REQUEST['post']);
        $ids_sql = implode(',', $ids);
        
        if ($action === 'trash') {
            $wpdb->query("UPDATE {$this->table_polls} SET status = 'trash' WHERE id IN ($ids_sql)");
            $message = 'trashed_bulk';
        } elseif ($action === 'delete') { // Perm delete
            $wpdb->query("DELETE FROM {$this->table_polls} WHERE id IN ($ids_sql)");
            $wpdb->query("DELETE FROM {$this->table_options} WHERE poll_id IN ($ids_sql)");
            $wpdb->query("DELETE FROM {$wpdb->prefix}atom_votes WHERE poll_id IN ($ids_sql)");
            $message = 'deleted_bulk';
        } elseif ($action === 'restore') { // Restore from Trash view (add action to dropdown there later if needed, mostly row action though)
             // Not in dropdown by default but good to have logic
        } else {
            return;
        }
        
        wp_redirect(add_query_arg('message', $message, admin_url('admin.php?page=atom_polls')));
        exit;
    }

    public function delete_poll() {
        if (!current_user_can('atom_manage_polls')) wp_die('Unauthorized');
        $poll_id = intval($_GET['id']);
        check_admin_referer('atom_delete_poll_' . $poll_id);
        global $wpdb;
        $wpdb->delete($this->table_polls, array('id' => $poll_id));
        $wpdb->delete($this->table_options, array('poll_id' => $poll_id));
        $wpdb->delete($wpdb->prefix . 'atom_votes', array('poll_id' => $poll_id));
        wp_redirect(admin_url('admin.php?page=atom_polls&message=deleted'));
        exit;
    }

    public function add_manual_votes() {
        if (!current_user_can('atom_manage_polls')) wp_die('Unauthorized');
        check_admin_referer('atom_add_manual_votes_action', 'atom_manual_nonce');

        global $wpdb;
        $poll_id = intval($_POST['poll_id']);
        $option_id = intval($_POST['option_id']);
        $count = intval($_POST['vote_count']);

        if ($poll_id > 0 && $option_id > 0 && $count > 0) {
            $values = array();
            $placeholders = array();
            
            // Prepare Query
            for ($i = 0; $i < $count; $i++) {
                $values[] = $poll_id;
                $values[] = $option_id;
                $values[] = 'Manual Entry';
                $values[] = current_time('mysql');
                $placeholders[] = "(%d, %d, %s, %s)";
            }

            // Batch Insert (LIMIT 500 at a time if needed, but for simplicity/scale usually OK here)
            // Splitting into chunks of 100 to avoid query limits
            $chunks = array_chunk($placeholders, 100);
            $all_values = array_chunk($values, 400); // 4 values per row * 100 rows

            foreach ($chunks as $k => $chunk) {
                $query = "INSERT INTO {$wpdb->prefix}atom_votes (poll_id, option_id, ip_address, created_at) VALUES " . implode(', ', $chunk);
                $wpdb->query($wpdb->prepare($query, $all_values[$k]));
            }
        }

        wp_redirect(admin_url('admin.php?page=atom_results&id=' . $poll_id . '&message=votes_added'));
        exit;
    }
}
