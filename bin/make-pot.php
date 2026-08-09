#!/usr/bin/env php
<?php
/**
 * Build a minimal POT from PHP/JS gettext calls (no WP-CLI required).
 *
 * Usage: php bin/make-pot.php
 *
 * @package GeoDelivery_Pro
 */

$root = dirname( __DIR__ );
$out  = $root . '/languages/geodelivery-pro.pot';

$patterns = array(
	"/__\(\s*'((?:\\\\'|[^'])*)'\s*,\s*'geodelivery-pro'\s*\)/u",
	'/__\(\s*"((?:\\\\"|[^"])*)"\s*,\s*"geodelivery-pro"\s*\)/u',
	"/esc_html__\(\s*'((?:\\\\'|[^'])*)'\s*,\s*'geodelivery-pro'\s*\)/u",
	"/esc_attr__\(\s*'((?:\\\\'|[^'])*)'\s*,\s*'geodelivery-pro'\s*\)/u",
	"/_e\(\s*'((?:\\\\'|[^'])*)'\s*,\s*'geodelivery-pro'\s*\)/u",
	"/_n\(\s*'((?:\\\\'|[^'])*)'\s*,\s*'((?:\\\\'|[^'])*)'\s*,/u",
);

$strings = array();
$iterator = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS )
);

foreach ( $iterator as $file ) {
	$path = $file->getPathname();
	if ( ! preg_match( '/\.(php|js)$/', $path ) ) {
		continue;
	}
	if ( false !== strpos( $path, '/tests/' ) || false !== strpos( $path, '/bin/' ) ) {
		continue;
	}
	$src = file_get_contents( $path );
	if ( false === $src ) {
		continue;
	}
	$rel = ltrim( str_replace( $root, '', $path ), '/' );
	foreach ( $patterns as $pattern ) {
		if ( ! preg_match_all( $pattern, $src, $matches, PREG_SET_ORDER ) ) {
			continue;
		}
		foreach ( $matches as $m ) {
			$msgid = stripcslashes( $m[1] );
			if ( '' === $msgid ) {
				continue;
			}
			if ( ! isset( $strings[ $msgid ] ) ) {
				$strings[ $msgid ] = array();
			}
			$strings[ $msgid ][ $rel ] = true;
			if ( ! empty( $m[2] ) ) {
				$plural = stripcslashes( $m[2] );
				$strings[ $msgid ]['__plural'] = $plural;
			}
		}
	}
}

ksort( $strings, SORT_STRING );

$pot  = "# Copyright (C) GeoDelivery Pro\n";
$pot .= "# This file is distributed under the same license as the GeoDelivery Pro package.\n";
$pot .= "msgid \"\"\n";
$pot .= "msgstr \"\"\n";
$pot .= "\"Project-Id-Version: GeoDelivery Pro " . '1.3.0' . "\\n\"\n";
$pot .= "\"Report-Msgid-Bugs-To: \\n\"\n";
$pot .= "\"POT-Creation-Date: " . gmdate( 'Y-m-d H:iO' ) . "\\n\"\n";
$pot .= "\"MIME-Version: 1.0\\n\"\n";
$pot .= "\"Content-Type: text/plain; charset=UTF-8\\n\"\n";
$pot .= "\"Content-Transfer-Encoding: 8bit\\n\"\n";
$pot .= "\"X-Domain: geodelivery-pro\\n\"\n\n";

foreach ( $strings as $msgid => $meta ) {
	$plural = isset( $meta['__plural'] ) ? $meta['__plural'] : null;
	unset( $meta['__plural'] );
	foreach ( array_keys( $meta ) as $file ) {
		$pot .= '#: ' . $file . "\n";
	}
	$pot .= 'msgid "' . pot_escape( $msgid ) . "\"\n";
	if ( null !== $plural ) {
		$pot .= 'msgid_plural "' . pot_escape( $plural ) . "\"\n";
		$pot .= "msgstr[0] \"\"\n";
		$pot .= "msgstr[1] \"\"\n\n";
	} else {
		$pot .= "msgstr \"\"\n\n";
	}
}

if ( ! is_dir( dirname( $out ) ) ) {
	mkdir( dirname( $out ), 0755, true );
}
file_put_contents( $out, $pot );
echo 'Wrote ' . $out . ' (' . count( $strings ) . " strings)\n";

/**
 * @param string $s String.
 * @return string
 */
function pot_escape( $s ) {
	return addcslashes( $s, "\"\\\n\r\t" );
}
