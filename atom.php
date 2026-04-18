<?php
/**
 * Plugin Name: Atom
 * Plugin URI:  https://atom.festahub.com
 * Description: A powerful WordPress polling plugin with Visual and Text options.
 * Version:     1.1.27
 * Author:      Akhil
 * Author URI:  https://akhil.festahub.com
 * License:     GPL-2.0+
 * Text Domain: atom
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'ATOM_VERSION', '1.1.27' );
define( 'ATOM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ATOM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * The code that runs during plugin activation.
 */
function activate_atom() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-atom-activator.php';
	Atom_Activator::activate();
}
register_activation_hook( __FILE__, 'activate_atom' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require_once plugin_dir_path( __FILE__ ) . 'includes/class-atom-admin.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-atom-renderer.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-atom-api.php';

function run_atom() {
	$plugin_admin = new Atom_Admin();
	$plugin_public = new Atom_Renderer();
	$plugin_api = new Atom_API();
}
run_atom();
