<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Atom_Activator {

	public static function activate() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		$sql = array();

		// Table: Polls
		$table_polls = $wpdb->prefix . 'atom_polls';
		$sql[] = "CREATE TABLE $table_polls (
			id mediumint(9) NOT NULL AUTO_INCREMENT,
            title text NOT NULL,
			question text NOT NULL,
            template varchar(50) DEFAULT 'default',
            settings text DEFAULT NULL,
			created_at datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
            end_date datetime DEFAULT NULL,
            status varchar(20) DEFAULT 'publish',
			PRIMARY KEY  (id)
		) $charset_collate;";

		// Table: Options
		$table_options = $wpdb->prefix . 'atom_options';
		$sql[] = "CREATE TABLE $table_options (
			id mediumint(9) NOT NULL AUTO_INCREMENT,
			poll_id mediumint(9) NOT NULL,
			text text NOT NULL,
			image_id mediumint(9) DEFAULT NULL,
            redirect_url text DEFAULT NULL,
            redirect_disabled tinyint(1) DEFAULT 0,
            ordering int(11) DEFAULT 0,
			PRIMARY KEY  (id),
			KEY poll_id (poll_id)
		) $charset_collate;";

		// Table: Votes
		$table_votes = $wpdb->prefix . 'atom_votes';
		$sql[] = "CREATE TABLE $table_votes (
			id mediumint(9) NOT NULL AUTO_INCREMENT,
			poll_id mediumint(9) NOT NULL,
			option_id mediumint(9) NOT NULL,
            user_id mediumint(9) DEFAULT NULL,
			ip_address varchar(100) NOT NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
			PRIMARY KEY  (id),
			KEY poll_id (poll_id),
			KEY option_id (option_id)
		) $charset_collate;";

		require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
		foreach ( $sql as $query ) {
			dbDelta( $query );
		}

        // 4. Role Management: Grant capability to Admin
        $role = get_role('administrator');
        if ($role) {
            $role->add_cap('atom_manage_polls');
        }
	}
}
