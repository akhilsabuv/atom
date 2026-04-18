<?php

class Atom_API {

	public function __construct() {
		add_action( 'wp_ajax_atom_submit_vote', array( $this, 'submit_vote' ) );
		add_action( 'wp_ajax_nopriv_atom_submit_vote', array( $this, 'submit_vote' ) );
	}

	public function submit_vote() {
        global $wpdb;

        // Security Check
        check_ajax_referer('atom_vote_nonce', 'nonce');

        if (!isset($_POST['poll_id']) || !isset($_POST['option_id'])) {
            wp_send_json_error(array('message' => 'Invalid data'));
        }

        $poll_id = intval($_POST['poll_id']);
        $option_id = intval($_POST['option_id']);
        $user_ip = $_SERVER['REMOTE_ADDR'];
        
        $table_votes = $wpdb->prefix . 'atom_votes';
        $table_options = $wpdb->prefix . 'atom_options';

        // Check vote (Cookie based)
        if (isset($_COOKIE['atom_voted_' . $poll_id])) {
             wp_send_json_error(array('message' => 'You have already voted.'));
        }

        // Insert vote
        $inserted = $wpdb->insert(
            $table_votes,
            array(
                'poll_id' => $poll_id,
                'option_id' => $option_id,
                'ip_address' => $user_ip
            )
        );

        if ($inserted === false) {
            wp_send_json_error(array('message' => 'Database error. Could not save vote.'));
        }

        // Get updated stats
        $total_votes = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table_votes WHERE poll_id = %d", $poll_id ) );
        $options = $wpdb->get_results( $wpdb->prepare( "SELECT id FROM $table_options WHERE poll_id = %d", $poll_id ) );
        
        $stats = array();
        foreach ($options as $opt) {
            $count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table_votes WHERE option_id = %d", $opt->id ) );
            $percent = ($total_votes > 0) ? round(($count / $total_votes) * 100) : 0;
            $stats[$opt->id] = array(
                'percent' => $percent,
                'count' => $count
            );
        }

		wp_send_json_success(array(
            'message' => 'Vote saved!',
            'stats' => $stats,
            'total' => $total_votes
        ));
	}
}
