<?php
/**
 * Plugin Name: Topic Browser
 * Description: A Topics page for the blog: doctrine groups that follow the Religion 275 lessons, practical groups below them, and each group's main insights with the posts behind them. Use the shortcode [topic_browser].
 * Version: 0.1.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: bom-topics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BOMT_VERSION', '0.1.0' );
define( 'BOMT_URL', plugin_dir_url( __FILE__ ) );
define( 'BOMT_DIR', __DIR__ );

require_once __DIR__ . '/includes/taxonomy.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/setup.php';
require_once __DIR__ . '/includes/shortcode.php';
