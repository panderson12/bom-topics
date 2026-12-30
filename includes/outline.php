<?php
/**
 * The outline: top categories, groups and topic headings, each heading holding
 * blog categories. It is kept as plain text (see data/outline.txt for the format)
 * in the option bomt_outline; until that is saved, the plugin's file is used.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The outline text in use. */
function bomt_outline_text() {
	$saved = get_option( 'bomt_outline', '' );
	if ( is_string( $saved ) && '' !== trim( $saved ) ) {
		return $saved;
	}
	return bomt_default_outline_text();
}

/** The outline text that ships with the plugin. */
function bomt_default_outline_text() {
	$file = BOMT_DIR . '/data/outline.txt';
	return file_exists( $file ) ? (string) file_get_contents( $file ) : '';
}

/** A name in a form that matches however quotes, dashes, case and entities were typed. */
function bomt_norm( $s ) {
	$s = html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' );
	$s = str_replace( array( "\u{2018}", "\u{2019}", "\u{201C}", "\u{201D}", "\u{2013}", "\u{2014}" ), array( "'", "'", '"', '"', '-', '-' ), $s );
	$s = preg_replace( '/\s+/u', ' ', $s );
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( $s ), 'UTF-8' ) : strtolower( trim( $s ) );
}

/** Splits "a; b; c" into trimmed, non-empty parts. */
function bomt_split( $s, $sep = ';' ) {
	$out = array();
	foreach ( explode( $sep, (string) $s ) as $p ) {
		$p = trim( $p );
		if ( '' !== $p ) {
			$out[] = $p;
		}
	}
	return $out;
}

/**
 * Parses outline text into
 * [ tops => [ [ name, groups => [ [ name, heads => [ [ name, cats => [names], opp => [names], subs => [ [ name, posts => [ids or urls] ] ] ] ] ] ] ] ] ]
 * plus a list of lines that could not be read.
 */
function bomt_parse_outline( $text ) {
	$tops   = array();
	$errors = array();
	$t      = -1;
	$g      = -1;
	$h      = -1;
	$n      = 0;
	$last   = '';
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $raw ) {
		$n++;
		$line = trim( $raw );
		if ( '' === $line || 0 === strpos( $line, '//' ) ) {
			continue;
		}
		if ( 0 === strpos( $line, '= ' ) || '=' === $line ) {
			$desc = trim( substr( $line, 1 ) );
			if ( 'top' === $last ) {
				$tops[ $t ]['desc'] = trim( $tops[ $t ]['desc'] . ' ' . $desc );
			} elseif ( 'group' === $last ) {
				$tops[ $t ]['groups'][ $g ]['desc'] = trim( $tops[ $t ]['groups'][ $g ]['desc'] . ' ' . $desc );
			} elseif ( 'head' === $last ) {
				$tops[ $t ]['groups'][ $g ]['heads'][ $h ]['desc'] = trim( $tops[ $t ]['groups'][ $g ]['heads'][ $h ]['desc'] . ' ' . $desc );
			} elseif ( 'sub' === $last ) {
				$s = count( $tops[ $t ]['groups'][ $g ]['heads'][ $h ]['subs'] ) - 1;
				$tops[ $t ]['groups'][ $g ]['heads'][ $h ]['subs'][ $s ]['desc'] = trim( $tops[ $t ]['groups'][ $g ]['heads'][ $h ]['subs'][ $s ]['desc'] . ' ' . $desc );
			} else {
				$errors[] = array( $n, $line, 'A description line needs a top category, group, heading or subtopic above it.' );
			}
			continue;
		}
		if ( 0 === strpos( $line, '## ' ) ) {
			if ( $t < 0 ) {
				$errors[] = array( $n, $line, 'A group needs a top category (a line starting with "# ") above it.' );
				continue;
			}
			$tops[ $t ]['groups'][] = array( 'name' => trim( substr( $line, 3 ) ), 'heads' => array(), 'own' => true, 'desc' => '' );
			$g    = count( $tops[ $t ]['groups'] ) - 1;
			$h    = -1;
			$last = 'group';
			continue;
		}
		if ( 0 === strpos( $line, '# ' ) ) {
			$tops[] = array( 'name' => trim( substr( $line, 2 ) ), 'groups' => array(), 'desc' => '' );
			$t      = count( $tops ) - 1;
			$g      = -1;
			$h      = -1;
			$last   = 'top';
			continue;
		}
		if ( 0 === strpos( $line, '>' ) ) {
			$parts = explode( ':', ltrim( substr( $line, 1 ) ), 2 );
			if ( $t < 0 || $g < 0 || $h < 0 || 2 !== count( $parts ) ) {
				$errors[] = array( $n, $line, 'A subtopic line needs a heading above it and a colon after its name.' );
				continue;
			}
			$refs = preg_split( '/[\s,;]+/', trim( $parts[1] ), -1, PREG_SPLIT_NO_EMPTY );
			$tops[ $t ]['groups'][ $g ]['heads'][ $h ]['subs'][] = array( 'name' => trim( $parts[0] ), 'posts' => $refs, 'desc' => '' );
			$last = 'sub';
			continue;
		}
		$parts = explode( ':', $line, 2 );
		if ( $t < 0 || 2 !== count( $parts ) || '' === trim( $parts[0] ) ) {
			$errors[] = array( $n, $line, 'A heading line needs a top category above it and a colon after its name.' );
			continue;
		}
		if ( $g < 0 ) {
			$tops[ $t ]['groups'][] = array( 'name' => $tops[ $t ]['name'], 'heads' => array(), 'own' => false, 'desc' => '' );
			$g = count( $tops[ $t ]['groups'] ) - 1;
		}
		$sides = explode( '|', $parts[1], 2 );
		$tops[ $t ]['groups'][ $g ]['heads'][] = array(
			'name' => trim( $parts[0] ),
			'cats' => bomt_split( $sides[0] ),
			'opp'  => isset( $sides[1] ) ? bomt_split( $sides[1] ) : array(),
			'subs' => array(),
			'desc' => '',
		);
		$h    = count( $tops[ $t ]['groups'][ $g ]['heads'] ) - 1;
		$last = 'head';
	}
	return array( 'tops' => $tops, 'errors' => $errors );
}
