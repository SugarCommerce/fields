<?php
/**
 * Field Renderer
 *
 * @package     SugarCommerce\Fields
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL2+
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields;

use SugarCommerce\Fields\Support\Badge;
use SugarCommerce\Fields\Support\Tooltip;
use SugarCommerce\Fields\Support\Markup;
use SugarCommerce\Fields\Utils\Runtime;

/**
 * Wraps a control in its label, description and accessibility associations.
 *
 * Every type renders the control and nothing else. Everything a screen reader
 * needs is added here, once, so accessibility is a property of the kit rather
 * than something each of fifty-odd types has to remember:
 *
 * - a single control gets `<label for>`; a group of controls gets
 *   `<fieldset>` + `<legend>`, because there is no one element for a label to
 *   point at.
 * - a description is given an id and referenced by `aria-describedby`, so it
 *   is announced with the control instead of being orphaned text.
 * - `required` is mirrored to `aria-required`, and an error sets
 *   `aria-invalid` and announces through `role="alert"`.
 * - a self-labelling control (a checkbox with its text beside the box) is not
 *   given a second label above it.
 *
 * @since 1.0.0
 */
final class Renderer {

	/**
	 * The widths a field may take, as shares of the line it sits on.
	 *
	 * A list rather than free text so a typo is inert instead of emitting a
	 * class no stylesheet defines -- which renders as full width and reads as
	 * the key having been ignored.
	 *
	 * Spelled out rather than built from the key, so the class names appear
	 * in the source as themselves and can be matched against the stylesheet.
	 *
	 * @var array<string, string>
	 */
	private const array WIDTHS = [
		'half'       => 'field-kit__field--half',
		'third'      => 'field-kit__field--third',
		'two-thirds' => 'field-kit__field--two-thirds',
		'quarter'    => 'field-kit__field--quarter',
	];

	/**
	 * Render one field, wrapper and all.
	 *
	 * @param Field  $field      The normalized field.
	 * @param string $error      Optional validation message.
	 * @param bool   $with_label Whether this renderer supplies the visible
	 *                           heading. False means the caller has drawn one
	 *                           itself — a term screen's table header cell,
	 *                           say — so a second visible heading here would
	 *                           read as a duplicate.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public function render( Field $field, string $error = '', bool $with_label = true ): string {

		$type = $field->type();

		if ( ! $type->stores_value() && ! $field->has( 'label' ) ) {
			// Layout types with nothing to label render bare -- unless they
			// show only sometimes: the wrapper is what carries the
			// condition, and without it a message for one choice showed
			// for every choice.
			$bare = $type->render( $field, $this->control_attributes( $field, $error ) );

			return Conditions::from( $field->get( 'show_when', $field->get( 'depends', [] ) ) )->is_empty()
				? $bare
				: $this->wrapper( $field, $bare );
		}

		$attributes = $this->control_attributes( $field, $error );

		/*
		 * A caller drawing its own heading suppresses the label — a table
		 * repeater puts it in the column header, a one-column repeater has
		 * the parent field's label above the whole list. Neither is a
		 * <label>, and dropping the element left the control with no
		 * accessible name whatsoever: a screen reader announced the cells of
		 * a rates table as "edit text", "edit text", "edit text".
		 *
		 * Not applied to a grouped control, whose legend is never dropped,
		 * only hidden; nor to a self-labelling one, which carries its text
		 * inside its own label already.
		 */
		if (
			! $with_label
			&& ! $type->is_grouped()
			&& ! $type->is_self_labelling()
			&& '' !== $field->label()
		) {
			$attributes->set( 'aria-label', $field->label() );
		}

		$control    = $type->render( $field, $attributes );
		$describers = $this->describer_markup( $field, $error );

		// Another field's control in the same box (AbstractNestedType's
		// `joined`), already rendered.
		$joined = (string) $field->get( 'joined_control', '' );

		if ( '' !== $joined ) {
			$control = sprintf( '<div class="field-kit__joined"><div class="field-kit__joined-control">%s</div>%s</div>', $control, $joined );
		}

		if ( $type->is_grouped() ) {
			return $this->wrap_fieldset( $field, $control, $describers, $error, $with_label );
		}

		return $this->wrap_labelled( $field, $control, $describers, $with_label );
	}

	/**
	 * Build the attributes a control must carry.
	 *
	 * @param Field  $field The field.
	 * @param string $error Validation message, if any.
	 *
	 * @return Attributes
	 * @since 1.0.0
	 */
	public function control_attributes( Field $field, string $error = '' ): Attributes {
		$attributes = new Attributes();
		$type       = $field->type();

		$attributes->set( 'id', $field->input_id() );
		$attributes->set( 'name', $field->input_name() );

		// A grouped control is described by its legend, so the individual
		// inputs inside it must not each repeat the association.
		if ( ! $type->is_grouped() ) {
			$described = $this->describedby_ids( $field, $error );

			$attributes->set_if( [] !== $described, 'aria-describedby', implode( ' ', $described ) );
		}

		$attributes->set_if( $field->is_required(), 'required', true );
		$attributes->set_if( $field->is_required(), 'aria-required', 'true' );
		$attributes->set_if( '' !== $error, 'aria-invalid', 'true' );

		$attributes->set_if(
			$type->supports_placeholder() && '' !== $field->placeholder(),
			'placeholder',
			$field->placeholder()
		);

		// A showing badge locks the control. Rendering the field but leaving it
		// settable would let someone configure a feature the install will not
		// honour, and then wonder why nothing happens.
		$attributes->set_if(
			(bool) $field->get( 'disabled' ) || Badge::locks( $field ),
			'disabled',
			true
		);
		$attributes->set_if( (bool) $field->get( 'readonly' ), 'readonly', true );
		$attributes->set_if( $field->has( 'class' ), 'class', $field->get( 'class' ) );
		$attributes->set_if( $field->has( 'autocomplete' ), 'autocomplete', $field->get( 'autocomplete' ) );

		foreach ( (array) $field->get( 'data', [] ) as $key => $value ) {
			$attributes->set( 'data-' . $key, $value );
		}

		return $attributes;
	}

	/**
	 * Ids the control should point `aria-describedby` at.
	 *
	 * @param Field  $field The field.
	 * @param string $error Validation message, if any.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	private function describedby_ids( Field $field, string $error ): array {
		$ids = [];

		if ( '' !== $field->description() ) {
			$ids[] = $field->input_id() . '__description';
		}

		if ( '' !== $error ) {
			$ids[] = $field->input_id() . '__error';
		}

		return $ids;
	}

	/**
	 * The description and error markup a control refers to.
	 *
	 * @param Field  $field The field.
	 * @param string $error Validation message, if any.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function describer_markup( Field $field, string $error ): string {
		$markup = '';

		if ( '' !== $field->description() ) {
			// core's .description, so help text matches every other admin
			// screen and follows the user's colour scheme without restyling.
			$markup .= sprintf(
				'<p class="description" id="%s">%s</p>',
				esc_attr( $field->input_id() . '__description' ),
				wp_kses_post( $field->description() )
			);
		}

		if ( '' !== $error ) {
			// role="alert" so the message is announced when it appears rather
			// than only being found by someone already navigating the field.
			//
			// Not core's .notice, which this used to be. A notice is a boxed
			// block sized for the top of a page, and the kit's own full-bleed
			// screens give every .notice a page-width margin — inside a field
			// it looked as though an admin notice had fallen into the form. A
			// line of text under the control, in the colour core uses for its
			// own invalid state, is what a field-level message looks like on
			// every other admin screen.
			$markup .= sprintf(
				'<p class="field-kit__error" id="%s" role="alert">%s</p>',
				esc_attr( $field->input_id() . '__error' ),
				esc_html( $error )
			);
		}

		return $markup;
	}

	/**
	 * Wrap a single control in its label.
	 *
	 * @param Field  $field      The field.
	 * @param string $control    Rendered control markup.
	 * @param string $describers Description and error markup.
	 * @param bool   $with_label False when the caller draws the heading itself:
	 *                           the label, badge and tooltip are left out.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function wrap_labelled( Field $field, string $control, string $describers, bool $with_label = true ): string {
		$label = '';

		// A caller drawing its own heading — a table row's header cell — owns
		// the badge too, and gets it from Badge::for_field(). Rendering one
		// here as well would put a pill against the side of the control,
		// which is where it looked wrong enough to be reported.
		$badge = $with_label ? Badge::for_field( $field ) : '';

		// The same reasoning as the badge, for the same reason: a caller
		// drawing its own heading puts the help icon beside that heading, not
		// beside the control.
		$tooltip = $with_label ? Tooltip::for_field( $field ) : '';

		// A label the caller wants kept for assistive technology and not
		// drawn. Unlike $with_label, which means somebody else is drawing the
		// heading and owns the badge and tooltip with it, this leaves the
		// tooltip where it is -- there is no other heading for it to sit
		// beside.
		if ( $field->get( 'hide_label', false ) ) {
			$badge = '';

			return $this->wrapper(
				$field,
				sprintf(
					'<label class="screen-reader-text" for="%s">%s</label>%s%s%s',
					esc_attr( $field->input_id() ),
					esc_html( $field->label() ),
					$tooltip,
					$control,
					$describers
				)
			);
		}

		// A self-labelling control already carries its text; a second label
		// above it would announce the field twice.
		if ( $with_label && ! $field->type()->is_self_labelling() && '' !== $field->label() ) {
			$label = sprintf(
				// The tooltip is outside the <label> — its button would
				// otherwise be a control inside a label, and clicking it
				// would move focus to the field rather than open the panel —
				// but on the same line as it. Without the wrapper the label
				// is a block and the icon falls onto the next line, beside
				// the control, which is where it looked like a stray button.
				'%s<label for="%s">%s%s%s</label>%s%s',
				'' === $tooltip ? '' : '<span class="field-kit__label-row">',
				esc_attr( $field->input_id() ),
				esc_html( $field->label() ),
				$this->required_marker( $field ),
				$badge,
				$tooltip,
				'' === $tooltip ? '' : '</span>'
			);

			$badge   = '';
			$tooltip = '';
		}

		// A self-labelling control puts its own text inside its own label, so
		// there is nothing to append the badge to. It follows the control
		// rather than preceding it — before the checkbox it reads as a label
		// for the box.
		return $this->wrapper( $field, $label . $control . $badge . $tooltip . $describers );
	}

	/**
	 * Wrap a group of controls in a fieldset.
	 *
	 * @param Field  $field      The field.
	 * @param string $control    Rendered control markup.
	 * @param string $describers Description and error markup.
	 * @param string $error      The field's error message, if any: the
	 *                           fieldset is described by it.
	 * @param bool   $with_label False when the caller draws the heading itself:
	 *                           the legend is hidden, not dropped.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function wrap_fieldset( Field $field, string $control, string $describers, string $error = '', bool $with_label = true ): string {
		// The legend is never dropped, only hidden. A fieldset without one is
		// announced as an unnamed group, so a caller drawing its own visible
		// heading still needs this to exist for assistive technology — it is
		// simply not shown twice.
		// As above: a caller drawing its own heading owns the badge. A hidden
		// legend would hide it anyway, which for a badge is the same as
		// leaving it out.
		$badge     = $with_label ? Badge::for_field( $field ) : '';
		$tooltip   = $with_label ? Tooltip::for_field( $field ) : '';
		$in_legend = $badge . $tooltip;

		// A field whose name is obvious from what surrounds it -- a billing
		// chooser on the Pricing tab -- can keep its legend for assistive
		// technology without drawing it. That is not the same as a caller
		// drawing its own heading, which is what $with_label means and why
		// that one takes the badge and tooltip with it: here nobody draws a
		// heading, so the tooltip has to stay or it goes nowhere at all.
		$show_label = $with_label && ! $field->get( 'hide_label', false );

		if ( ! $show_label ) {
			$badge     = '';
			$tooltip   = $with_label ? Tooltip::for_field( $field ) : '';
			$in_legend = '';
		}

		$legend = '' === $field->label()
			? ''
			: sprintf(
				// The inner span is core's own shape — options-general.php and
				// options-discussion.php both write it this way — and exists
				// because a legend cannot be positioned reliably on its own.
				'<legend class="field-kit__legend%s"><span>%s%s%s</span></legend>',
				$show_label ? '' : ' screen-reader-text',
				esc_html( $field->label() ),
				$this->required_marker( $field ),
				$in_legend
			);

		if ( '' !== $in_legend ) {
			$badge   = '';
			$tooltip = '';
		}

		$fieldset = new Attributes();
		$fieldset->add_class( 'field-kit__fieldset' );
		$fieldset->set_if( $field->is_required(), 'aria-required', 'true' );

		// The group is described as a whole; the individual inputs inside it
		// deliberately do not each repeat the association.
		$described = $this->describedby_ids( $field, $error );
		$fieldset->set_if( [] !== $described, 'aria-describedby', implode( ' ', $described ) );

		return $this->wrapper(
			$field,
			sprintf( '<fieldset%s>%s%s%s%s%s</fieldset>', $fieldset->render(), $legend, $badge, $tooltip, $control, $describers )
		);
	}

	/**
	 * The visual and announced marker for a required field.
	 *
	 * The asterisk is decorative — `aria-required` on the control is what
	 * conveys the state — so it is hidden from assistive technology and the
	 * word is provided for it instead.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function required_marker( Field $field ): string {
		return Markup::required_marker( $field->is_required() );
	}

	/**
	 * The outer wrapper, carrying conditional-logic state.
	 *
	 * @param Field  $field The field.
	 * @param string $inner Inner markup.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function wrapper( Field $field, string $inner ): string {
		$attributes = new Attributes();

		$attributes->add_class( 'field-kit__field', 'field-kit__field--' . $field->type()->id() );
		$attributes->set( 'data-field-key', $field->key() );

		// Whose script drives what is inside: another plugin's copy of the
		// kit on the same page leaves it alone.
		$attributes->set( Runtime::BUILD_ATTRIBUTE, Runtime::handle() );

		// A width is a share of the line, not a measurement: the wrapper is a
		// flex child and the class sets its basis, so two halves sit beside
		// each other and wrap on a narrow screen instead of overflowing.
		$width = (string) $field->get( 'width', '' );

		if ( isset( self::WIDTHS[ $width ] ) ) {
			$attributes->add_class( self::WIDTHS[ $width ] );
		}

		if ( Badge::locks( $field ) ) {
			$attributes->add_class( 'field-kit__field--locked' );
		}

		$conditions = Conditions::from( $field->get( 'show_when', $field->get( 'depends', [] ) ) );

		if ( ! $conditions->is_empty() ) {
			// Set as an array; Attributes JSON-encodes and escapes it once,
			// which is the whole reason it is an object and not a string.
			$attributes->set( 'data-conditions', $conditions->to_array() );
			$attributes->add_class( 'field-kit__field--conditional' );
		}

		$words = self::words_by( $field->get( 'words_by' ) );

		if ( null !== $words ) {
			$attributes->set( 'data-words-by', $words );
		}

		return sprintf( '<div%s>%s</div>', $attributes->render(), $inner );
	}

	/**
	 * A field's `words_by`, as its wrapper carries it: `field`, the key of
	 * the field whose value decides, and `label`, `placeholder` and
	 * `description`, each a map of that field's values to the words to show
	 * (assets/js/fields/choices/words-by.js); a map's `*` is the words for
	 * any value it does not name. What is drawn is the field's own words;
	 * the script puts the other field's value's words on at once -- a
	 * repeater row's own, whatever the first row says -- and again each time
	 * that field changes.
	 *
	 * @param mixed $by The field's `words_by`.
	 *
	 * @return array<string, mixed>|null Null when there is nothing to follow.
	 * @since 1.0.0
	 */
	private static function words_by( mixed $by ): ?array {
		if ( ! is_array( $by ) || '' === (string) ( $by['field'] ?? '' ) ) {
			return null;
		}

		$words = [ 'field' => (string) $by['field'] ];

		foreach ( [ 'label', 'placeholder', 'description' ] as $kind ) {
			if ( isset( $by[ $kind ] ) && is_array( $by[ $kind ] ) ) {
				$words[ $kind ] = (object) array_map( 'strval', array_filter( $by[ $kind ], 'is_scalar' ) );
			}
		}

		return $words;
	}
}
