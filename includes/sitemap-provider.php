<?php
/** The "topics" list in WordPress's own sitemap: one entry per category and topic address. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BOMT_Sitemap_Provider extends WP_Sitemaps_Provider {
	public function __construct() {
		$this->name        = 'topics';
		$this->object_type = 'topics';
	}

	public function get_url_list( $page_num, $object_subtype = '' ) {
		$out = array();
		foreach ( bomt_all_view_urls() as $u ) {
			$out[] = array( 'loc' => $u );
		}
		return 1 === (int) $page_num ? $out : array();
	}

	public function get_max_num_pages( $object_subtype = '' ) {
		return bomt_all_view_urls() ? 1 : 0;
	}
}
