<?php
/**
 * Bring an upstream icon release into assets/icons.
 *
 * The kit ships Heroicons as one PHP file per style, each returning its
 * icons' markup by name. (The `wordpress` set is not shipped: it is core's
 * own icon library, read from WP 7.1's Icons API by Icons\CoreIcons.) This
 * reads them out of an upstream release, each icon put through the same
 * cleaning every icon gets before it is drawn (security's Svg::sanitize())
 * -- so what is committed is exactly what is printed: no comments, no
 * `aria-hidden`, no `data-slot`, no `style`, no whitespace between tags.
 *
 * One file a style, not one file an icon: a plugin that bundles the kit
 * ships to WordPress.org as a zip with a size limit, and 648 small files
 * cost more there in headers and lost compression than the markup itself.
 * A set reads its file once, on first use, and OPcache keeps the array.
 *
 * Usage, from the library's root, with the release unpacked somewhere:
 *
 *   php bin/build-icons.php heroicons /path/to/heroicons-2.2.0
 *
 * Arguments:
 *
 *   <set>      the set to bring in: `heroicons`, the only one it knows
 *   <release>  the unpacked upstream release
 *
 * It rewrites each of the set's files under assets/icons, so an icon
 * upstream removed goes too, prints how many icons and bytes it wrote to
 * each, and copies the licence in beside them. An icon the cleaning leaves
 * nothing of is skipped and named on standard error.
 *
 * Exit status: 0 when the icons are written; 1, with the usage, when the
 * set is not one it knows or the release folder does not exist.
 *
 * Heroicons comes from https://github.com/tailwindlabs/heroicons/releases
 * (`optimized/24/outline` and `optimized/24/solid`). Update
 * Icons\Icons::HEROICONS_VERSION and the README's table when a release
 * changes.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

use SugarCommerce\Security\Svg;

require __DIR__ . '/../vendor/autoload.php';

$fk_set    = $argv[1] ?? '';
$fk_source = rtrim( $argv[2] ?? '', '/' );
$fk_assets = dirname( __DIR__ ) . '/assets/icons';

$fk_plans = [
	'heroicons' => [
		'title'   => 'Heroicons',
		'license' => [ 'LICENSE' ],
		'folder'  => 'heroicons',
		'files'   => [
			'optimized/24/outline' => [ 'outline.php', '24px outline' ],
			'optimized/24/solid'   => [ 'solid.php', '24px solid' ],
		],
	],
];

if ( ! isset( $fk_plans[ $fk_set ] ) || ! is_dir( $fk_source ) ) {
	fwrite( STDERR, "Usage: php bin/build-icons.php heroicons <unpacked release>\n" );
	exit( 1 );
}

$fk_plan   = $fk_plans[ $fk_set ];
$fk_folder = $fk_assets . '/' . $fk_plan['folder'];

if ( ! is_dir( $fk_folder ) ) {
	mkdir( $fk_folder, 0755, true );
}

foreach ( $fk_plan['files'] as $fk_from => [ $fk_to, $fk_what ] ) {
	$fk_icons = [];
	$fk_bytes = 0;

	foreach ( glob( $fk_source . '/' . $fk_from . '/*.svg' ) ?: [] as $fk_file ) {
		$fk_clean = Svg::sanitize( (string) file_get_contents( $fk_file ) );

		if ( '' === $fk_clean ) {
			fwrite( STDERR, 'skipped, not a clean icon: ' . basename( $fk_file ) . "\n" );
			continue;
		}

		$fk_icons[ strtolower( basename( $fk_file, '.svg' ) ) ] = $fk_clean;
		$fk_bytes += strlen( $fk_clean );
	}

	ksort( $fk_icons, SORT_STRING );

	$fk_lines = [];

	foreach ( $fk_icons as $fk_name => $fk_markup ) {
		$fk_lines[] = "\t" . var_export( $fk_name, true ) . ' => ' . var_export( $fk_markup, true ) . ',';
	}

	file_put_contents(
		$fk_folder . '/' . $fk_to,
		"<?php\n/**\n * " . $fk_plan['title'] . ', ' . $fk_what . ": each icon's markup by name.\n *\n"
		. " * Written by bin/build-icons.php from the upstream release, through\n"
		. " * Svg::sanitize(). Not edited by hand.\n *\n * @package SugarCommerce\\Fields\n */\n\n"
		. "defined( 'ABSPATH' ) || exit;\n\nreturn [\n" . implode( "\n", $fk_lines ) . "\n];\n"
	);

	printf( "%s/%s: %d icons, %s bytes\n", $fk_plan['folder'], $fk_to, count( $fk_icons ), number_format( $fk_bytes ) );
}

// The licence goes beside the icons it covers, as the licence asks.
foreach ( $fk_plan['license'] as $fk_license ) {
	copy( $fk_source . '/' . $fk_license, $fk_folder . '/' . $fk_license );
	printf( "%s copied to %s\n", $fk_license, $fk_folder );
}
