<?php
/**
 * Post Meta Context
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Context;

/**
 * Fields stored as post metadata.
 *
 * @since 1.0.0
 */
final class PostMetaContext extends AbstractMetaContext {

	/**
	 * The metadata type.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function meta_type(): string {
		return 'post';
	}
}
