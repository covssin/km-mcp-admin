<?php
/**
 * Plugin Name: KM MCP Admin Panel
 * Plugin URI: https://github.com/covssin/km-mcp-admin
 * Description: Management panel in wp-admin for Multi-site WordPress MCP Server daemon.
 * Version: 1.0.0
 * Author: kmucha
 * Author URI: https://kmucha.pl
 * License: GPL-2.0+
 * Text Domain: km-mcp-admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KM_MCP_ADMIN_VERSION', '1.0.0' );
define( 'KM_MCP_ADMIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'KM_MCP_ADMIN_URL', plugin_dir_url( __FILE__ ) );

require_once KM_MCP_ADMIN_PATH . 'includes/class-admin-api-client.php';
require_once KM_MCP_ADMIN_PATH . 'includes/class-admin-ui.php';
require_once KM_MCP_ADMIN_PATH . 'includes/class-github-updater.php';

/**
 * Initialize Admin Panel UI in wp-admin.
 */
add_action( 'plugins_loaded', function () {
	if ( is_admin() ) {
		$ui = new KM_MCP_Admin_UI();
		$ui->init();
	}
} );

/**
 * GitHub Auto-Updater
 */
add_action( 'init', function () {
	$github_token = defined( 'KM_MCP_GITHUB_PAT' ) ? KM_MCP_GITHUB_PAT : '';
	new KM_MCP_Admin_GitHub_Updater(
		__FILE__,
		'covssin',
		'km-mcp-admin',
		KM_MCP_ADMIN_VERSION,
		$github_token
	);
} );
