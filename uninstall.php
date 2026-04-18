<?php
/**
 * Fired when the plugin is uninstalled.
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Table names
$table_polls   = $wpdb->prefix . 'atom_polls';
$table_options = $wpdb->prefix . 'atom_options';
$table_votes   = $wpdb->prefix . 'atom_votes';

// Drop tables
$wpdb->query( "DROP TABLE IF EXISTS $table_polls" );
$wpdb->query( "DROP TABLE IF EXISTS $table_options" );
$wpdb->query( "DROP TABLE IF EXISTS $table_votes" );

// Note: If we had stored any options in wp_options, we would delete them here too.
// delete_option( 'atom_option_name' ); 
