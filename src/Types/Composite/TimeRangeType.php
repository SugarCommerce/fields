<?php
/**
 * Time Range Field Type
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Composite;

use SugarCommerce\Fields\Types\AbstractRangePairType;

/**
 * A start and end time.
 *
 * @since 1.0.0
 */
final class TimeRangeType extends AbstractRangePairType {

	/**
	 * The HTML input type.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	protected function input_type(): string {
		return 'time';
	}
}
