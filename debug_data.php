<?php
require_once('wp-load.php');
global $wpdb;

$polls = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}atom_polls");
$options = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}atom_options");
$votes = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}atom_votes");

echo "POLLS:\n";
print_r($polls);
echo "\nOPTIONS:\n";
print_r($options);
echo "\nVOTES:\n";
print_r($votes);
