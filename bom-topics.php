<?php
/**
 * Plugin Name: Topic Browser
 * Description: A Topics page built on the blog's categories: top categories as boxes, each category's groups and topics as boxes within boxes, and a page of its own for each topic, at addresses like /topics/doctrine/faith/. Use the shortcode [topic_browser]. Edit the outline under Tools > Topic browser.
 * Version: 0.3.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: bom-topics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BOMT_VERSION', '0.3.1' );
define( 'BOMT_URL', plugin_dir_url( __FILE__ ) );
define( 'BOMT_DIR', __DIR__ );

require_once __DIR__ . '/includes/outline.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/routes.php';
require_once __DIR__ . '/includes/shortcode.php';
require_once __DIR__ . '/includes/admin.php';
