<?php
/**
 * Tools > Topic browser: edit the outline, and see what it leaves out, which
 * headings are large, and what is left over from version 0.1.0.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function () {
	add_management_page( 'Topic browser', 'Topic browser', 'manage_options', 'bomt-outline', 'bomt_admin_page' );
} );

function bomt_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="wrap"><h1>Topic browser</h1>';
	if ( isset( $_POST['bomt_outline_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bomt_outline_nonce'] ) ), 'bomt_outline' ) ) {
		if ( ! empty( $_POST['bomt_reset'] ) ) {
			delete_option( 'bomt_outline' );
			delete_option( 'bomt_outline_version' );
			echo '<div class="notice notice-success"><p>The outline is back to the one that came with the plugin.</p></div>';
		} elseif ( isset( $_POST['bomt_outline'] ) ) {
			update_option( 'bomt_outline', sanitize_textarea_field( wp_unslash( $_POST['bomt_outline'] ) ), false );
			update_option( 'bomt_outline_version', BOMT_VERSION, false );
			echo '<div class="notice notice-success"><p>Outline saved. The Topics page shows it now.</p></div>';
		}
		bomt_clear_cache();
	}

	$struct = bomt_structure();
	$map    = bomt_category_map();
	$saved  = '' !== trim( (string) get_option( 'bomt_outline', '' ) );

	echo '<p>Put <code>[topic_browser]</code> on a page to show the topics. Counts come from your categories, so new posts appear by themselves.</p>';

	echo '<h2>Outline</h2>';
	echo '<p>' . ( $saved ? 'You are using your own saved outline.' : 'You are using the outline that came with the plugin.' ) . ' The notes at the top of the outline explain each kind of line.</p>';
	if ( $saved && get_option( 'bomt_outline_version', '' ) !== BOMT_VERSION && bomt_norm( bomt_outline_text() ) !== bomt_norm( bomt_default_outline_text() ) ) {
		echo '<div class="notice notice-warning inline"><p>This version of the plugin comes with a changed outline, but the Topics page shows your saved one. To use the new outline, click "Go back to the plugin\'s outline" below; then make your own changes again if you had any.</p></div>';
	}
	echo '<form method="post">';
	wp_nonce_field( 'bomt_outline', 'bomt_outline_nonce' );
	printf( '<textarea name="bomt_outline" rows="28" class="large-text code" spellcheck="false">%s</textarea>', esc_textarea( bomt_outline_text() ) );
	echo '<p>';
	submit_button( 'Save outline', 'primary', 'bomt_save', false );
	echo ' ';
	submit_button( 'Go back to the plugin\'s outline', 'secondary', 'bomt_reset', false, array( 'onclick' => "return window.confirm('Replace your saved outline with the one that came with the plugin?');" ) );
	echo '</p></form>';

	echo '<h2>Check</h2>';
	if ( $struct['errors'] ) {
		echo '<p><strong>Lines that could not be read:</strong></p><ul>';
		foreach ( $struct['errors'] as $e ) {
			printf( '<li>Line %d, "%s": %s</li>', (int) $e[0], esc_html( $e[1] ), esc_html( $e[2] ) );
		}
		echo '</ul>';
	}
	if ( $struct['unknown'] ) {
		printf( '<p><strong>Category names not found on the site</strong> (check the spelling): %s</p>', esc_html( implode( '; ', $struct['unknown'] ) ) );
	}
	if ( $struct['missing'] ) {
		printf( '<p><strong>Subtopic posts not found</strong> (not a published post): %s</p>', esc_html( implode( ', ', $struct['missing'] ) ) );
	}
	$total = (int) wp_count_posts( 'post' )->publish;
	printf( '<p>%s of your %s published posts are in a topic.</p>', esc_html( number_format_i18n( $struct['placed'] ) ), esc_html( number_format_i18n( $total ) ) );

	$big = array();
	foreach ( $struct['tops'] as $top ) {
		foreach ( $top['groups'] as $grp ) {
			foreach ( $grp['heads'] as $head ) {
				if ( $head['n'] > 100 ) {
					$big[] = $head['name'] . ' (' . $head['n'] . ')';
				}
			}
		}
	}
	if ( $big ) {
		printf( '<p><strong style="color:#b32d2e">Headings with more than 100 posts</strong>, which most need subtopics: %s</p>', esc_html( implode( '; ', $big ) ) );
	}

	$used = array_flip( $struct['used'] );
	$left = array();
	foreach ( $map['terms'] as $id => $t ) {
		if ( ! isset( $used[ $id ] ) && $t['n'] > 0 ) {
			$left[] = $t['name'] . ' (' . $t['n'] . ')';
		}
	}
	if ( $left ) {
		printf( '<p><strong>Categories not in the outline</strong>, so their posts show only if another category places them (they are still found by title search): %s</p>', esc_html( implode( '; ', $left ) ) );
	}

	global $wpdb;
	$old_terms = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE taxonomy = 'topic_group'" );
	$old_links = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tt.taxonomy = 'topic_group'" );
	echo '<h2>Left over from version 0.1.0</h2>';
	if ( $old_terms || $old_links ) {
		printf( '<p>This version no longer uses the Topic groups from version 0.1.0. They are still saved on your site and nothing was deleted: %s topic groups (with their lesson numbers, units, order and main insights) and %s post placements in them. They no longer show anywhere. They can be removed later if you decide you don\'t need them.</p>', esc_html( number_format_i18n( $old_terms ) ), esc_html( number_format_i18n( $old_links ) ) );
	} else {
		echo '<p>Nothing from version 0.1.0 is saved on the site.</p>';
	}
	echo '</div>';
}
