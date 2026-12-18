<?php
/**
 * What an upload is checked with: core's file-type and size helpers,
 * reduced to what the upload tests ask.
 *
 * @package SugarCommerce\Fields
 */

if ( ! function_exists( 'wp_get_mime_types' ) ) {
	function wp_get_mime_types() {
		return [
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'pdf'          => 'application/pdf',
			'txt|asc|c|cc|h|srt' => 'text/plain',
		];
	}
}

if ( ! function_exists( 'wp_check_filetype_and_ext' ) ) {
	/**
	 * Core's check, reduced to what the bytes say: a PDF starts %PDF, a PNG
	 * with its signature, anything else is not what it says.
	 */
	function wp_check_filetype_and_ext( $file, $filename, $mimes = null ) {
		$head  = (string) file_get_contents( $file, false, null, 0, 8 );
		$found = match ( true ) {
			str_starts_with( $head, '%PDF' )        => [ 'pdf', 'application/pdf' ],
			str_starts_with( $head, "\x89PNG" )     => [ 'png', 'image/png' ],
			default                                 => [ false, false ],
		};

		if ( false !== $found[0] && null !== $mimes && ! in_array( $found[1], $mimes, true ) ) {
			$found = [ false, false ];
		}

		return [
			'ext' => $found[0],
			'type' => $found[1],
			'proper_filename' => false,
		];
	}
}

if ( ! function_exists( 'sanitize_file_name' ) ) {
	function sanitize_file_name( $name ) {
		return str_replace( ' ', '-', trim( (string) $name ) );
	}
}

if ( ! function_exists( 'size_format' ) ) {
	function size_format( $bytes ) {
		return round( $bytes / 1048576 ) . ' MB';
	}
}

// The server's upload limit: 2 MB here (the uploader's default size).
if ( ! function_exists( 'wp_max_upload_size' ) ) {
	function wp_max_upload_size() {
		return 2 * 1048576;
	}
}

// A new id each call, as WordPress's.
if ( ! function_exists( 'wp_unique_id' ) ) {
	function wp_unique_id( $prefix = '' ) {
		static $n = 0;

		return $prefix . ++$n;
	}
}
