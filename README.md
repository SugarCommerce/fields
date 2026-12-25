# Fields

Render, sanitise and store a form field — once, so nothing has to render
one again, in wp-admin or on the front of the site.

## What it does

Every library that puts a field on a screen ends up writing the same three
things: the markup, the sanitising, and the reading and writing of wherever
the value lives. Do it five times and you have five subtly different text
inputs, four of which forget `esc_attr` somewhere.

This is the one implementation. A field describes itself; the engine renders
it, coerces what comes back by type, and reads and writes it through a
context — post meta, term meta, an option, an array — so the same declaration
works wherever the screen happens to be. The screens WordPress already has
for it — a post's metabox, a term's form, a profile, quick edit and bulk
edit — are here too, each one array away.

## Features

* Render any of the field types below, escaped, with a label and description
* Sanitise on save by type, rather than a callback per field
* Put fields on a post, a term, a user profile, quick edit or bulk edit with one array
* Draw a post's simpler fields in the block editor's sidebar, saved with the post over REST
* Store to post meta, term meta, user meta, an option or a plain array
* Show a field only when another has a given value
* Search posts, users or terms from one endpoint, whatever the field type
* Refuse a value that fails a rule — required, email, url, your own callable — and say why
* Encrypt a value at rest, for an API key
* Pick a colour with the browser's own picker, paste a hex beside it, or choose a preset
* Pick an icon from Heroicons, WordPress's own, Dashicons or a theme's set in a searchable dialog
* Draw the same fields in a public form on a storefront, checked exactly as wp-admin checks them
* Take an address laid out the way its country writes one, with its postcode checked
* Give a rating in stars, keyboard first, halves if you like
* Build a page from rows of different layouts -- flexible content -- and draw it with your own templates
* Choose a gallery of images from the media library, in order, with each picture's own alt text
* Let another package offer more places a file can come from -- a bucket, a cloud drive
* Warn before leaving a form with changes, and mark what changed -- where a form asks

## Installation

```bash
composer require sugarcommerce/fields
```

## Quick start

```php
use SugarCommerce\Fields\FieldSet;
use SugarCommerce\Fields\Context\OptionContext;

$set = new FieldSet(
	[
		'site_name' => [ 'type' => 'text', 'label' => __( 'Site name', 'my-plugin' ) ],
		'per_page'  => [ 'type' => 'number', 'label' => __( 'Per page', 'my-plugin' ), 'min' => 1 ],
	],
	new OptionContext( 'my_plugin' ),
	'my_plugin'
);

echo $set->render();

// Each value is coerced by its own type; a key you did not declare is dropped.
$set->save( $_POST['my_plugin'] ?? [] );
```

## Field types

Text and numeric
: `text` `email` `url` `tel` `password` `hidden` `number` `percentage` `range` `textarea` `code` `wysiwyg` `code_generator` `slug` `dimension` `duration` `rating`

Date, time and colour
: `date` `time` `datetime` `color` `date_range` `time_range`

Choice
: `select` `enhanced_select` `select_multiple` `checkbox` `toggle` `radio` `checkbox_group` `button_group` `card_choice` `country` `region` `currency`

Places
: `address` `location`

Relational — one search endpoint behind all of them
: `post` `page` `user` `taxonomy` `ajax` `tags`

Media
: `image` `file` `file_url` `files` `attachments` `gallery` `embed` (also `video`) `upload`

Compound
: `group` `repeater` `flexible` `list` `key_value` `sortable` `amount_type` `money`

Layout and display
: `heading` `separator` `message` `html` `facts` `rows` `preview` `clipboard` `custom` `tab` `accordion` `icon`

Purpose-built
: `license` `email_editor` `action_button`

## Beyond the quick start

Sanitising coerces; it does not refuse. `required` and `validate` do the
refusing on the server: a value that fails is left where it was, every other
field is saved, and the message is kept for the next render. Options can name
a preset instead of listing choices. Any single-line input takes a `prefix`
or a `suffix`, a password can offer a reveal, and a `maxlength` fills a bar. A
`region` follows the country beside it, starts again when the country changes,
and with `'searchable' => true` has a search box over its list. Any select
can follow another field the same way: `'options_by' => [ 'field' =>
'provider', 'options' => [ 'aws' => [ 'eu-west-2' => 'London' ], … ] ]`
swaps its list as that field changes, keeping the choice where the new
list has it -- or, `creatable`, as typed. A field followed this way (by
`options_by`, `options_from` or `words_by`) may be a `radio` or
`button_group`: it is read by the option chosen.

When the lists are the server's -- a product's own price options -- a select
asks for its list instead, as the form loads and each time the other field
changes, with no script of your own:

```php
'price_id' => [
	'type'         => 'select',
	'label'        => __( 'Price option', 'my-plugin' ),
	'empty_label'  => __( 'Single price', 'my-plugin' ),
	'options_from' => [
		'field'   => 'product',                  // the field it follows
		'ability' => 'my-plugin/list-prices',    // or 'path' => '/my-plugin/v1/prices'
		'waiting' => __( 'Choose a product first', 'my-plugin' ),
	],
],
```

An `ability` (read-only) is run with the value as `input[{param}]`; a `path`
is asked with it as `?{param}=`, and `param` is the followed field's key
unless given. The answer is a list of `{ value, label }` (or `{ id, label }`),
a map of value to label, or `{ options: …, default: … }`. The saved choice is
kept while the list still has it; after a change the answer's `default` is
chosen. Each repeater row asks for its own row's value. A list with nothing in
it leaves only the empty option (`empty_label`); while the other field is
empty the option says `waiting` and nothing is asked. A choice is stored
without being checked against a list the page never had, so the route, or
the field's `validate`, is what decides whether it is one.

Any field's words can follow another field the same way: `'words_by' => [
'field' => 'provider', 'label' => [ 'aws' => 'Access key ID', 'b2' => 'Key
ID' ], 'placeholder' => [ … ], 'description' => [ … ] ]` changes its label,
its box's placeholder and its description to that field's value's -- when
the form loads (each repeater row its own row's) and as it changes. Give a
value for every choice (an empty string for "none"), or a `'*'` for every
value the map does not name -- an address's postcode box is `[ '*' =>
'Postcode', 'US' => 'ZIP code', … ]` under its country select; without
one, a value the map does not name gets the words the field was drawn with.
The placeholder goes on every box in the field (a `region`'s list and its
text box alike), and a control named by an `aria-label` that says what the
label said is renamed with it.

A `number` (and a `percentage`) left empty stays empty, and the field is not
stored -- an empty box is not its `min`, and not 0: a "leave empty for no
limit" box means no limit. A number below `min` is still raised to it.
`'empty_value' => 0` says what an empty box is stored as where a value must
be.

A `money` field keeps the digits, separators and sign of what was typed for
its caller to parse -- the box shows what that leaves when it is left, so
"twenty" is seen to be nothing -- unless it is in one currency known when it
is drawn: `'minor' => true, 'currency' => 'GBP'` stores minor units (4900),
draws them in the currency's decimals ("49.00") with its symbol, reads what is
typed with sugarcommerce/money's `Money::parse()`, refuses an amount finer
than the currency (49.999 dollars) or too large to hold, and takes `min` and
`max` in minor units. An integer handed back is minor units already, so
writing a stored value again changes nothing. It needs sugarcommerce/money;
without it the field keeps the text.

A field hidden by its `show_when` is not stored, so a stale value does not
linger behind a switch that is off. `'keep_when_hidden' => true` keeps what it
holds instead -- the keys under a "Use this service" toggle survive switching
it off for a while -- and nothing posted for it changes it while it is hidden.

A password is never shown back, so its box saved empty keeps what is stored.
Beside a box with something stored there is a Remove button: it marks the
field, the mark is submitted with the form as `{prefix}[__clear][{key}]`
(`FieldSet::CLEAR_KEY`), and `save()` deletes the value. A typed value wins
over the mark, a required secret has no button, and `'removable' => false`
leaves it off -- which is right for a surface that sanitises a submission
into an empty store and saves it itself, where the mark has nothing to act on.

```php
$set = new FieldSet(
	[
		'contact'  => [ 'type' => 'email', 'label' => __( 'Contact', 'my-plugin' ), 'required' => true ],
		'notify'   => [ 'type' => 'tags', 'label' => __( 'Notify', 'my-plugin' ), 'validate' => 'email' ],
		'api_key'  => [
			'type'     => 'password',
			'label'    => __( 'API key', 'my-plugin' ),
			'reveal'   => true,
			'validate' => static fn( $value ) => str_starts_with( $value, 'sk_' ) ? true : __( 'An API key starts with sk_.', 'my-plugin' ),
		],
		'role'     => [ 'type' => 'select', 'label' => __( 'Notify role', 'my-plugin' ), 'options' => 'roles' ],
		'price'    => [ 'type' => 'number', 'label' => __( 'Price', 'my-plugin' ), 'prefix' => '$', 'step' => 0.01 ],
		'discount' => [ 'type' => 'percentage', 'label' => __( 'Discount', 'my-plugin' ) ],
		'tagline'  => [ 'type' => 'text', 'label' => __( 'Tagline', 'my-plugin' ), 'maxlength' => 80 ],
		'country'  => [ 'type' => 'country', 'label' => __( 'Country', 'my-plugin' ), 'continents' => true ],
		'region'   => [ 'type' => 'region', 'label' => __( 'State or province', 'my-plugin' ), 'country_key' => 'country' ],
		'currency' => [ 'type' => 'currency', 'label' => __( 'Currency', 'my-plugin' ) ],
	],
	new OptionContext( 'my_plugin' ),
	'my_plugin'
);

$set->save( $_POST['my_plugin'] ?? [] );

// Rendered after a save in the same request, each failing field is marked
// and shows its message; errors() has them for a notice of your own.
echo $set->render();
```

Reading a stored value back, `Value` answers the questions every template
asks, the same way wherever the value was stored. `Value::is_on()` is true
only for a clear yes -- true, 1, or `"1"`, `"true"`, `"yes"`, `"y"`, `"on"` or
`"t"` in any case -- and false for anything else, `"false"`, `"0"` and
`"banana"` included: the rule of sugarcommerce/text's `Booleans::truthy()`,
which it calls. `Value::ids()` (and `GalleryType::ids()`, which is it) reads a
list or a string of ids with core's `wp_parse_id_list()` -- commas or spaces
between, each a positive id, each once -- and drops a zero.

```php
Value::is_on( get_option( 'my_plugin_beta' ) );    // "on" from a checkbox is true, "banana" false
Value::ids( '12, 15 15' );                          // [ 12, 15 ]
```

Rules are `email`, `url`, `numeric`, `integer`, `slug` and `alphanumeric`; a
callable returns `true`, a message or a `WP_Error`; on `tags` and `list` the
rule applies to each item; `validate()` checks without storing. Presets are
`roles`, `post_types`, `taxonomies`, `pages`, `timezones`, `image_sizes`,
`page_templates`, `cron_schedules`, `countries` and `currencies`, resolved on
render and filtered by `sugarcommerce_fields_preset_options` (prefixed in a
Strauss build, `Runtime::hook( 'preset_options' )`), with
`Presets::register()` for your own. Countries and regions come from
`sugarcommerce/geo`, currencies from `sugarcommerce/money` when it is
installed; a region is a select where the country has subdivisions on file and
a text input where it does not.

## Showing a field only sometimes

`show_when` (or its older spelling `depends`) shows a field only while other
fields hold what it says. Every condition in it must hold. Write it short, as
field => value (a list of values means "one of"), or long, as
`field`/`operator`/`value`; the operators are `=`, `!=`, `>`, `>=`, `<`, `<=`,
`in`, `not_in`, `contains`, `not_contains`, `empty` and `not_empty`.

```php
'show_when' => [ 'enabled' => 1 ],                                      // equals
'show_when' => [ 'mode' => [ 'a', 'b' ] ],                              // one of
'show_when' => [ [ 'field' => 'count', 'operator' => '>', 'value' => 3 ] ],
'show_when' => [ 'field' => 'note', 'operator' => 'not_empty' ],       // one, unwrapped
```

For "this or that", give `any` a list of groups. The field is shown when every
condition of at least one group holds; each group is written in any of the
shapes above, `any` included, and an `any` can sit beside other conditions,
which must hold too.

```php
// Turnstile or hCaptcha, or reCAPTCHA unless it is v3.
'show_when' => [
	'any' => [
		[ 'provider' => [ 'turnstile', 'hcaptcha' ] ],
		[ 'provider' => 'recaptcha', [ 'field' => 'recaptcha_version', 'operator' => '!=', 'value' => 'v3' ] ],
	],
],
```

That is the case it is for: a field that keeps its value while it is out of
play (`keep_when_hidden`) still holds it, so `recaptcha_version != v3` beside
`provider in [...]` would hide the field from Turnstile whenever v3 was left
behind. `any` is read as groups only when it holds a list of lists; a field
called `any` compared the short way (`[ 'any' => 1 ]`) is still that field.
An empty group is left out, and an `any` with none left is dropped.

The script, saving, the block editor's sidebar and a repeater row's `summary`
read conditions the same way, from `Conditions::from()`: `to_array()` is the
one list they all get -- `{field, operator, value}`, or `{any: [[...], [...]]}`
as one entry -- and `fields()` names every field read, groups included.

## Posts, terms, users, quick edit and bulk edit

The same field array goes on any of WordPress's own editing screens. Each
screen registers its meta keys (so REST and the block editor know them,
`show_in_rest` off unless a field asks), checks its nonce and capability, saves
each value through its type, and reads it back with decryption and defaults
applied.

```php
use SugarCommerce\Fields\Screens\PostFields;
use SugarCommerce\Fields\Screens\TermFields;
use SugarCommerce\Fields\Screens\UserFields;

add_action( 'init', function () {
	PostFields::register( 'product_info', [
		'title'      => __( 'Product information', 'my-plugin' ),
		'post_types' => 'product',
		'fields'     => [
			'sku'   => [ 'type' => 'text', 'label' => __( 'SKU', 'my-plugin' ) ],
			'price' => [ 'type' => 'number', 'label' => __( 'Price', 'my-plugin' ), 'min' => 0, 'step' => 0.01 ],
		],
	] );

	TermFields::register( 'download_category', [
		'_sale_amount' => [
			'type'          => 'amount_type',
			'label'         => __( 'Sale discount', 'my-plugin' ),
			'type_meta_key' => '_sale_type',
			'type_options'  => [ 'percent' => '%', 'flat' => '$' ],
		],
	] );

	UserFields::register(
		[ 'tax_exempt' => [ 'type' => 'toggle', 'label' => __( 'Tax exempt', 'my-plugin' ), 'capability' => 'manage_options' ] ],
		__( 'Tax', 'my-plugin' )
	);
} );

$sku    = PostFields::value( $post_id, 'sku' );
$amount = TermFields::value( $term_id, '_sale_amount', 0 );
$exempt = UserFields::value( $user_id, 'tax_exempt', false );
```

`QuickEditFields::register( $post_types, $fields )` and
`BulkEditFields::register( $post_types, $fields )` put the inline types on a
list table's quick and bulk edit panels. Bulk edit leaves a field alone unless
it is changed — an empty box or a "No change" choice writes nothing. A
password or an encrypted field is never put in a row: a row carries every
value it edits in the page, and the list table writes post meta directly.

A metabox takes `prefix` (applied to every meta key -- and to the fields a
field names in its `show_when`, `words_by`, `options_by` and `options_from`,
written by their own keys as they are in the box; a name that is not one of
the box's keys, such as the full meta key, is left as written), `capability` (per field
too), `context`, `priority` and `panels` for tabs; a term or quick edit field
takes a `permission_callback` (and so does a bulk edit one), as well as
`capability`; a user field takes `own_capability` for when
someone edits their own profile and `show_on_add` to keep it off the add-user
screen. A value a rule refuses is not stored, and the post, term or profile
screen says why when it reloads.

## In the block editor

`'block_editor' => true` on a metabox moves the fields the block editor can
draw itself into the Post sidebar, as a panel with the metabox's title, using
the editor's own controls. The editor saves them with the post, over REST, so
a change there is unsaved until the post is, and undone by undo. The rest stay
in the metabox under the content, which then holds and saves only those. In
the classic editor nothing changes: every field is in the metabox.

```php
PostFields::register( 'pack_details', [
	'title'        => __( 'Pack details', 'my-plugin' ),
	'post_types'   => 'sample_pack',
	'prefix'       => '_pack_',
	'block_editor' => true,
	'fields'       => [
		'bpm'      => [ 'type' => 'number', 'label' => __( 'Tempo', 'my-plugin' ), 'min' => 40, 'max' => 240 ],
		'key'      => [ 'type' => 'select', 'label' => __( 'Key', 'my-plugin' ), 'options' => [ 'c' => 'C', 'a_minor' => 'A minor' ] ],
		'loops'    => [ 'type' => 'toggle', 'label' => __( 'Has loops', 'my-plugin' ) ],
		'loop_bpm' => [ 'type' => 'text', 'label' => __( 'Loop tempos', 'my-plugin' ), 'show_when' => [ 'loops' => 1 ] ],
		'demo'     => [ 'type' => 'file', 'label' => __( 'Demo track', 'my-plugin' ) ], // stays in the metabox
	],
] );
```

The sidebar takes `text`, `email`, `url`, `tel`, `number`, `percentage`,
`range`, `textarea`, `select`, `radio`, `button_group`, `checkbox`, `toggle`,
`date`, `time`, `datetime` and `color` -- the types one of the editor's
controls stores exactly as the metabox would. A field of any of those stays
in the metabox when moving it would change what a save does:

- it is `encrypted` (REST would hand the editor ciphertext);
- it, or the metabox, asks for a `capability` other than `edit_posts` -- REST
  gives a post's meta to everyone who may edit the post;
- it is `required` or has a `validate` rule or a `sanitize_callback`, which
  the metabox's save runs and a REST save does not;
- it is `disabled`, `readonly` or carries a `badge`;
- it is a select with `multiple` or `creatable`, or a colour with `alpha`;
- its `show_when` names a field in the metabox, or a field in the metabox
  names it -- the two are saved by different requests, so a condition and its
  field always end up on the same side;
- it says `'block_editor' => false`.

Everything else -- media, relational, compound, code and visual editors,
layout types -- is the metabox's. A metabox left with nothing that stores a
value is not shown in the block editor at all. In the sidebar, `show_when`
shows and hides as it does in the metabox, and after a save a field whose
conditions are not met is deleted, as the metabox's own save would.

Each sidebar field is registered with `show_in_rest`, its type's own schema
and the `edit` context only -- the one the editor asks for, and the one
WordPress answers only for someone who may edit the post -- with its type as
`sanitize_callback` and `edit_posts` as its `auth_callback`. A field that set
`show_in_rest` itself keeps what it asked for. REST leaves out a post's meta
when its type does not support `custom-fields`, so add it to the post type's
`supports`; without it every field stays in the metabox. The block editor's
own Custom Fields panel, when someone turns it on, posts every unprotected
key it lists, so give these keys a leading underscore -- a `prefix` such as
`_pack_` does it.

### Choosers for a block's settings

`assets/js/block-editor/pickers.js` is source a block's own build imports
-- wp-scripts resolves its `@wordpress/*` packages to the editor's -- for a
setting that chooses records a REST route lists. Each asks the route as the
editor's user, asks again for what is chosen so its name shows when a
search would not find it, and keeps only the newest answer. What a record
is called and how it is drawn are the caller's, and so are the words.

```js
import {
	OrderedPicker,
	RecordCombobox,
	RecordTokens,
	RecordSelect,
	useRecordSearch,
} from '../../../../my-plugin/libraries/sugarcommerce/fields/assets/js/block-editor/pickers';
import '../../../../my-plugin/libraries/sugarcommerce/fields/assets/js/block-editor/pickers.css'; // OrderedPicker's layout

// Records one by one, in an order: search, add, move up and down, remove.
<OrderedPicker
	value={ attributes.reviews }
	onChange={ ( reviews ) => setAttributes( { reviews } ) }
	route="/my-plugin/v1/reviews"
	listKey="reviews"
	renderItem={ ( review ) => <span>{ review.title }</span> }
	labels={ { find: __( 'Find a review', 'my-plugin' ), none: __( 'No reviews yet.', 'my-plugin' ) } }
/>;

// Records as tokens, by name: from a route searched as somebody types, or
// from a short list the block already has.
<RecordTokens value={ ids } onChange={ setIds } route="/my-plugin/v1/products" label={ __( 'Products', 'my-plugin' ) } exclude={ postId } />;
<RecordTokens value={ ids } onChange={ setIds } records={ collections } label={ __( 'Collections', 'my-plugin' ) } />;

// One record found by searching, or none.
<RecordCombobox value={ id } onChange={ setId } route="/my-plugin/v1/products" label={ __( 'Product', 'my-plugin' ) } />;

// The same, where the block needs the records too (a product's prices).
const { records, search } = useRecordSearch( '/my-plugin/v1/products', { chosen: id } );
<RecordCombobox value={ id } onChange={ setId } records={ records } search={ search } label={ __( 'Product', 'my-plugin' ) } />;

// One record from all the route lists, or none.
<RecordSelect value={ id } onChange={ setId } route="/my-plugin/v1/collections" label={ __( 'Collection', 'my-plugin' ) } />;
```

The route is searched with `search` and `per_page` and read with `include`;
`listKey` names where the records are when it answers with an object.
`toName` (the tokens, combobox and select; `recordName`, a record's title
or name with its entities read, when left out) and `renderItem` (the
ordered picker) say what a record is called. A token is a record's name,
with its number after it where two share one ("Bass #12"), and a record
chosen before and not found any more stays as its number; only a record
found can be typed in, and `exclude` is never offered. `help`,
`placeholder`, `perPage`, `debounce`, `noneLabel`, `allowReset`, `className`
and `labels` (`ORDERED_LABELS`: `find`, `help`, `moveUp`, `moveDown`,
`remove`, `add`, `added`, `loading`, `gone`, `none`, `noMatch`, `failed`)
change the rest. The ordered picker's layout is `pickers.css`, which a
build using it imports beside it (`import
'…/block-editor/pickers.css'`), so it is in the block's editor stylesheet
and nowhere else, at `:where()` so the block's own rules win; its classes are `sugarcommerce-ordered-picker` and
its `__chosen`, `__found`, `__none`, `__missing` and `__actions`, with
`className` beside them. `useFetched( path, none )` is the request on its own,
`useRecordSearch()` the search with the chosen kept known, and
`recordsIn()`, `byId()`, `moved()`, `tokenNames()` and `tokenIds()` the
arithmetic.

### A block's settings panel

`assets/js/block-editor/settings-panel.js` lays a block's sidebar out as
core's blocks lay theirs: a panel whose menu puts one setting, or all of
them, back as they were. What a setting is when nobody has changed it is
its attribute's `default` in block.json, so the panel never says it again.

```js
import {
	PanelHelp,
	Setting,
	SettingsPanel,
} from '../../../my-plugin/libraries/sugarcommerce/fields/assets/js/block-editor/settings-panel';

<SettingsPanel title={ __( 'Totals', 'my-plugin' ) }>
	<Setting name="showTaxNote">
		<ToggleControl label={ __( 'Show the tax note', 'my-plugin' ) } checked={ showTaxNote } onChange={ ( value ) => setAttributes( { showTaxNote: value } ) } />
	</Setting>
	<PanelHelp>{ __( 'The rates are set under Settings.', 'my-plugin' ) }</PanelHelp>
</SettingsPanel>;
```

A `Setting` is changed when any of its attributes (`name`, one or a list)
is not its default; putting it back writes the defaults of those and of
`also` (a price, with the product it is of), and calls `onReset` for a
control that remembers more. The menu calls it by its control's label, or
`label`. "Reset all" is one change, so one Undo brings it all back.
`PanelHelp` (a line of words) and `PanelNote` (a notice, a link) go across
the panel. `useToolsPanelDropdownMenuProps()` opens a ToolsPanel's menu
beside the sidebar, as core's do, for a panel of your own.

### A gallery in the sidebar

`assets/js/block-editor/gallery.js` is source to import in the same way: the
pictures chosen, as a grid of squares, for a panel of the document sidebar.
They are dragged into order, a cross takes one out, and pressing one opens
WordPress's own gallery window. From the keyboard the arrow keys move the
picture with the focus and Delete takes it out.

```js
import { ImageGallery } from '../../../my-plugin/libraries/sugarcommerce/fields/assets/js/block-editor/gallery';

const [ gallery, setGallery ] = useEntityProp( 'postType', 'my_product', 'my_gallery', postId );

<PluginDocumentSettingPanel name="my-gallery" title={ __( 'Product gallery', 'my-plugin' ) }>
	<ImageGallery value={ gallery } onChange={ setGallery } labels={ { add: __( 'Add images', 'my-plugin' ) } } />
</PluginDocumentSettingPanel>;
```

`value` is a list of attachment ids in order, and `onChange` is given the new
one; keeping it is the caller's, as a field of the post's in the REST API
above. `labels` (`GALLERY_LABELS`: `add`, `addTitle`, `editTitle`, `image`,
`edit`, `remove`, `moved`, `removed`, `help`) are its words. Its layout is
`gallery.css`, which the importing build puts in its editor stylesheet, under
`sugarcommerce-gallery` with `className` beside it.

### Audio and video in the sidebar

`assets/js/block-editor/media-gallery.js` is the same grid for audio or video, or
for pictures and videos together.
A tile shows the file's picture from the media library (an audio file's cover
art) or an icon and what it is (MP3, WAV), with its title under it. Under the
pointer it has a play button: audio plays where it is until it is stopped, one
at a time, and a video opens in a window. Pressing a tile opens the media
library on that file, where its title and caption are changed.

```js
import { MediaGallery } from '../../../my-plugin/libraries/sugarcommerce/fields/assets/js/block-editor/media-gallery';

<MediaGallery
	kind="audio"
	value={ audio }
	onChange={ setAudio }
	labels={ { add: __( 'Add audio', 'my-plugin' ) } }
/>;
```

`kind` is `audio` or `video`, or `[ 'image', 'video' ]` for a gallery of both,
whose tiles have no titles under them and whose videos always show a play
button. `value` is a list of `{ id, title, link }` in order: the attachment, a
`title` where it has one of its own, and whether it is a link. `onFile( file )` is told of each file chosen, as the media library
gives it. `labels` (`MEDIA_LABELS`) are its words, and its layout is
`gallery.css` too.

For links to YouTube, SoundCloud and the rest, register
[sugarcommerce/media-links](https://github.com/SugarCommerce/media-links). The
media window then takes one under "Select Files", and a tile shows its picture
or its site and plays it in a window.

## Adding an item from a search

A `post`, `page`, `taxonomy` or `user` picker with `'create' => true` offers
to make what it could not find. Type a name nothing matches and the last row
of the list reads “Add “Sample Packs” as a new collection”; choose it, by
pointer or by Enter, and the term (or post, or user) is made over REST and
chosen. It is stored as its id, like anything found, so the schema stays
integers. Something of that name already there is chosen instead and said to
be, and a refusal is shown at the top of the list without losing the search.

```php
$set = new FieldSet(
	[
		'collection' => [ 'type' => 'taxonomy', 'label' => __( 'Collection', 'my-plugin' ), 'taxonomy' => 'pack_collection', 'create' => true ],
		'bundle'     => [ 'type' => 'post', 'label' => __( 'Bundle', 'my-plugin' ), 'post_type' => 'bundle', 'create' => [ 'status' => 'draft' ] ],
		'customer'   => [ 'type' => 'user', 'label' => __( 'Customer', 'my-plugin' ), 'role' => 'customer', 'create' => true ],
	],
	new OptionContext( 'my_plugin' ),
	'my_plugin'
);
```

The noun is the post type's or taxonomy's singular label as it reads
mid-sentence ("Collection" becomes "collection", "FAQ Group" "FAQ group"), or
`'create' => [ 'noun' => 'pack' ]`. Nobody can make anything here they could
not make on WordPress's own screens. The row is only drawn for someone the
route would allow, and the route checks again when it is chosen:

- A term needs the taxonomy's `edit_terms` -- for a tag as well, where core's
  tag box settles for `assign_terms`.
- A post needs the post type's `create_posts`. It is published when the person
  may publish that type and a draft when they may not; `'status'` can ask for
  `draft` or `pending`, and asking for `publish` without the right gives a
  draft. Either way the search finds it again. A post already carrying that
  title is chosen rather than made twice; an attachment is never made.
- A user needs `create_users` and is added by email address, with a login made
  from it and a random password; nothing is emailed, as with core's users
  route. The role is `'create' => [ 'role' => … ]`, else the field's own
  `role`, else the site's default, and has to be one the person may give
  (`get_editable_roles()`). Anything that is not an address is refused.

It is not `creatable`. That keeps what was typed as text -- a tag that never
needs to be more than its name -- and makes the schema strings. `create` makes
a real object and keeps its id. With both set, `create` wins.

The route is `POST /{namespace}/search/create` (`Runtime::rest_namespace()`,
beside the search) with `source`, `text` and `args`. A source of your own
offers creation by implementing `Search\Creates` -- `can_create( $args )` and
`create( $text, $args )` -- and an `ajax` field by naming a callable:
`'create' => [ 'callback' => fn( $text, $args ) => $id_or_wp_error, 'noun' =>
'size', 'capability' => 'manage_options' ]`, which is registered with its search
and never reaches the page.

## A list before anything is typed

A search control waits for something to search on. An `ajax` field can offer
a list the moment it is opened instead -- the ten best sellers this month,
the people most often picked -- and narrow it as somebody types:

```php
'product' => [
	'type'             => 'ajax',
	'label'            => __( 'Product', 'my-plugin' ),
	'search_callback'  => [ My\Products::class, 'search' ],    // ( $term, $ids, $args )
	'initial_callback' => [ My\Products::class, 'best_sellers' ], // ( $args ) => ten of them
	'search_args'      => [ 'month' => '2026-06' ],            // reaches both
],
```

Opening the control, or clearing what was typed, asks the search route with
an empty term, and the source answers with the `initial_callback`'s list, in
the shapes a search callback answers in. The list scrolls past its height
like any other; typing searches as before.

A source registered by hand takes the callable as `CallbackSource`'s last
argument, `new CallbackSource( 'my_products', $search, 'manage_options',
[ 'month' ], null, '', $best_sellers )`, and the field that names it says it
wants the list with `'initial' => true` beside `'search_source'`. The
callable is handed only the `search_args` keys the source declared, as the
search is.

## Encrypted fields

`'encrypted' => true` on any field -- a string, a number, a group, a repeater --
stores it encrypted, in an option or in post, term or user meta. The value is
written as `fkenc:v3:` and the payload of `sugarcommerce/encryption`'s
`Cipher` (AES-256-GCM, so a value altered in the database does not
decrypt) under a key derived from the site's -- `WP_ENCRYPTION_KEY`, or one
made from the salts in `wp-config.php` -- for a **purpose**. Encryption is the
encryption package's: this one keeps only the `fkenc:` markers. A value that will
not decrypt reads as empty and is never deleted by a blank save, and a field
marked encrypted where encryption is not possible refuses to save rather than
store plaintext. A value typed with the marker in front (`fkenc:…`) is refused
with "This value can't start with fkenc:" -- stored, it would pass for
ciphertext and read back as nothing. Ciphertext the store wrote and can open,
which is what a reset or an import hands back, passes through as before (a
context that seals says so through `Contracts\Sealer::opens()`).

Say it on the group or the repeater, not on a field inside one. A field in there is saved as part of the
whole: its own `encrypted`, `validate`, `show_when`, `sanitize_callback` and locks are not read, and a `password`
left blank in there is stored blank, where one of the set's own keeps what it had.

Each purpose seals under a key of its own, so a secret one plugin stored does
not open under another's even though both start from the same salts. The
context names the purpose, `sugarcommerce/fields` when it is not told, and a
field can name its own:

```php
$context = new EncryptedContext( new OptionContext( 'my_plugin' ), 'my-plugin/settings' );

// A field of its own:
$fields = [
	'secret_key' => [ 'type' => 'password', 'label' => __( 'Secret key', 'my-plugin' ), 'encrypted' => 'my-plugin/stripe' ],
];
```

A purpose is for good: a value sealed for one does not read under another, so
choose it once per kind of secret.

Values written before purposes still read, under any purpose: `fkenc:j:` ones
(under the shared site key) and `fkenc:` ones from before the move to the
security package (under the key this package made from `LOGGED_IN_KEY`,
`LOGGED_IN_SALT`, `AUTH_KEY` and `SECURE_AUTH_KEY`; `tests/fixtures/fkenc`
holds values both older codes wrote). Saving one writes it under its purpose.
To move them all at once, `EncryptedContext::is_legacy( $stored )` finds them
and either write each back through the context or seal the stored string again:

```php
if ( EncryptedContext::is_legacy( $stored ) ) {
	$moved = EncryptedContext::reseal( $stored, 'my-plugin/stripe' ); // null when it does not open: keep the old one
}
```

## Markup that arrives later

`$set->dependencies()` is everything the set's fields need on the page --
script and style handles, `code_editors` (a language per code field) and
`editor` (a visual editor is among them) -- fields inside groups and
repeaters included, and `Support\Dependencies::of( $configs )` answers the
same for configuration that is not a set. `( new Assets() )->enqueue( $needs )`
loads it. That matters to markup drawn after the page has loaded, a panel
fetched over REST, where nothing a field would enqueue while rendering
reaches the page.

Such markup is started with the kit's `init( root )` and let go of with its
`destroy( root )` before it is removed -- the modules of your own build, at
`window.SugarCommerceFields[ handle ].modules` ("Globals and events"). A visual editor core did not start is started from core's own
defaults on the markup `wp_editor()` drew, and `destroy()` stops it, so the
same editor drawn again is a new editor rather than the old one's ghost.
A `wysiwyg` field's editor is drawn in core's content styles, never the
theme's editor styles: those are written for the block editor, whose
`--wp--preset--` values TinyMCE does not have (a theme's `::selection` in
one drew selected text with no highlight). Stylesheets a plugin adds
through `mce_css` stay.

`AmountType::posted_unit( $field, $input )` is the unit a submission chose,
when it is one the field offers, and `unit_key( $field )` where it goes: the
surface that stores the amount stores the unit beside it.

## Public forms

The same field arrays, on the front of the site: a checkout's address, a
product's options, an account's details, a review. `Form` draws them inside
a `<form>` with a nonce and a honeypot, checks a submission with the same
field set wp-admin uses -- each value sanitised by its type, `required`,
`validate`, a `maxlength`, conditions -- and hands the clean values to you.

```php
use SugarCommerce\Fields\Form;

add_action( 'init', function () {
	Form::register( 'order', [
		'email'   => [ 'type' => 'email', 'label' => __( 'Email', 'my-plugin' ), 'required' => true, 'autocomplete' => 'email' ],
		'address' => [ 'type' => 'address', 'label' => __( 'Delivery address', 'my-plugin' ), 'required' => true, 'autocomplete' => 'shipping' ],
		'terms'   => [ 'type' => 'checkbox', 'label' => __( 'I accept the terms', 'my-plugin' ), 'required' => true ],
	], [
		'submit'    => __( 'Place order', 'my-plugin' ),
		'rest'      => true,   // sent without leaving the page
		'guard'     => true,   // warn before leaving it with changes
		'redirect'  => home_url( '/thanks/' ),
		'on_submit' => function ( array $values, Form $form ) {
			$order = my_plugin_create_order( $values );

			return is_wp_error( $order ) ? $order : __( 'Thank you: your order is in.', 'my-plugin' );
		},
	] );
} );

// In a template, a block or a shortcode:
echo Form::get( 'order' )->render();
```

A public form is all or nothing. One refused field and nothing is sent or
stored: the refusals are listed at the top, each a link to its field
(`role="alert"`, focused), each field shows its own message
(`aria-invalid`, `aria-describedby`), and the form comes back with what was
typed. `on_submit` refuses with a `WP_Error`, whose data's `fields` may name
a message per field; a string it returns is the success message. With
`context` and `object_id` -- a `UserMetaContext` for an account page -- an
accepted submission is also saved there, exactly as a profile screen would
save it, and the form is drawn from what is stored.

`Form::register()` on `init` is what lets the form be handled before the page
is drawn (and redirected after, so a reload does not send it twice) and what
gives it its REST route, `POST /{namespace}/forms/{id}`, for `'rest' =>
true`: the script sends the form with `wp.apiFetch`, and the answer -- `ok`,
`message`, `errors` and the `ids` of the controls they are about, a 422 when
refused -- is drawn where the server would have drawn it. The route checks
the same nonce and `capability` as a post. A form only built with `new
Form()` inside a shortcode still handles a post sent to it, but cannot
redirect or be sent over REST. `$form->handle( $input )`, `validate()`,
`values()`, `errors()` and `result()` are there for a caller with its own
flow.

Other arguments: `success`, `action`, `class`, `capability` (empty for
anyone), `nonce` (`false` only for a page a cache serves to everybody, which a
nonce would break), `honeypot` (on; sugarcommerce/security's `FormGuard`: a
robot that fills the hidden box is told it worked and nothing happens, and a
send within three seconds of the page being drawn, a day after it, or without
the form's signed stamp is refused with "please send it again" -- the stamp
needs the site's salts, and without them only the box stands), `limiter` and `limit` (security's
`RateLimit\Limiter` to count sends per visitor, and
`[ sends, seconds ]`, five in ten minutes by default: past it a send is
refused before any field is checked or `on_submit` runs).

The honeypot and the limit come from sugarcommerce/security, which this package
suggests rather than requires: a plugin that only draws fields in wp-admin
ships none of its captcha, two-factor or rate-limit code. Require it (and list
it in Strauss's packages) for a public form, and both are on. A plugin with a
captcha of its own adds it through two filters, named for this build
(`Runtime::hook()`, `sugarcommerce_fields_` unprefixed):

```php
// Drawn above the button: a widget, escaped as you build it.
add_filter( Runtime::hook( 'form_markup' ), fn ( string $html, Form $form ) => $html . my_captcha_widget(), 10, 2 );

// Checked after the honeypot and before the fields: '' lets it by, a message refuses it.
add_filter( Runtime::hook( 'form_refusal' ), function ( string $refusal, Form $form, array $input ) {
	return '' !== $refusal || my_captcha_passed( $input ) ? $refusal : __( 'Please confirm you are not a robot.', 'my-plugin' );
}, 10, 3 );
```

The markup is the engine's -- labels, fieldsets and legends, descriptions --
and the stylesheet is `css/fields-front.css`, not wp-admin's: spacing, a
visible focus, an error colour and a box for each choice widget, every rule
inside `:where()` so a theme's rules win without a fight, and the colours as
custom properties on the form:

```css
.sugarcommerce-form { --fk-accent: #0a7d5a; --fk-error: #b00020; --fk-radius: 0; }
```

A file goes on a public form as an `upload`: the browser's own file box,
for somebody with no media library -- a certificate, a receipt. Nothing is
stored. `on_submit` is handed the file PHP received -- `name`, `tmp_name`,
`size`, and `type` and `ext` as its bytes say -- to move somewhere of its
own (a protected folder, say) before the request ends. A file whose bytes
are not one of the `accept` extensions is refused whatever it is called,
as is one heavier than `max_size` (bytes; the server's limit when not
given) or one the request did not carry (`is_uploaded_file()`; the
`upload_trusted` filter, named by `Runtime::hook()`, answers for a file a
test or an import hands over itself). The form posts as
`multipart/form-data` and is never sent over REST, `rest` or not; leave
`context` off a form with one.

```php
'certificate' => [
	'type'     => 'upload',
	'label'    => __( 'Certificate', 'my-plugin' ),
	'required' => true,
	'accept'   => [ 'pdf', 'jpg', 'png' ],
	'max_size' => 5 * MB_IN_BYTES,
],
```

`tests/browser/front-form.js` drives the SugarCommerce Playground's demo
page in a real browser, logged out, at a desktop's width and a phone's; see
the top of the file for how to run it.

`render()` enqueues what the form needs; call `$form->enqueue()` on
`wp_enqueue_scripts` as well to have the stylesheet in the head.
`Assets::enqueue_front( $needs )` does the same for markup of your own.

Every type works on the front end except the ones that lean on wp-admin,
which say so with the `Contracts\AdminOnly` contract and are left off a
public form with a `_doing_it_wrong()` notice -- nested in a repeater too:
`image`, `file`, `file_url`, `files`, `gallery` (the media library), `code`
and `wysiwyg` and `email_editor` (core's editors), `post`, `page`, `user`,
`taxonomy`, `ajax` (searches that need a login), `icon`, `license`,
`action_button` and `flexible` (drawn on the front with
`FlexibleType::display()` rather than edited there). A `region` on a public form asks the open address route for
its list, so it works with nobody logged in.

## Address

One field for a postal address that is laid out the way its country writes
one. Country first, because it decides the rest: which boxes there are,
what they are called (a State and a ZIP code, a County and a Postcode, a
Prefecture), which of them an address there must have, whether the region is
chosen from a list or typed, which boxes share a line, and what a postcode
there looks like -- all of it `sugarcommerce/geo`'s `Addresses`,
`AddressFormats` and `Regions`, made from the data Google publishes for
Chrome's own address forms.

```php
'ship_to' => [
	'type'            => 'address',
	'label'           => __( 'Shipping address', 'my-plugin' ),
	'required'        => true,
	'default_country' => 'GB',
	'countries'       => [ 'GB', 'IE', 'FR', 'DE' ], // all of them when left out
	'parts'           => [ 'name', 'company' ],      // as well as the address
	'line2'           => true,
	'autocomplete'    => 'shipping',                 // shipping address-line1 and so on
],
```

Changing the country moves the boxes, renames them, marks the ones it
requires, swaps the region list and starts the region again; the page asks
`GET /{namespace}/address/{country}`, which is public and cached for a day,
so it works at a checkout. The postcode is checked against the country's
pattern as it is left and again on the server, and a refusal shows an
example ("ZIP code is not in the form used in United States, such as
95014."). A country geo has no pattern for is not refused.

Stored as one array, `line1`, `line2`, `city`, `state`, `postcode`, `country`
(and `name` and `company` where asked for), the shape `Addresses::format()`
takes. `state` is a region code where the country has a list; a postcode is
written the country's way (`ec1y 8sy` is `EC1Y 8SY`); a part the country does
not have is dropped, so a state typed for Germany is not kept. An address
that has been started has to be finished for its country, whether or not the
field is required; `required` makes an empty one a refusal too.

```php
AddressType::format( $address, true ); // [ '1 Main St', 'Austin, TX 78701', 'United States' ]
AddressType::layout( 'JP' );           // lines, labels, required parts, regions, postcode pattern
```

## Rating

Stars, from a group of radio buttons: Tab reaches the group, the arrow keys
move along it and choose, and a screen reader hears "4 out of 5". The strip
of stars is painted by the stylesheet alone, filled to the chosen value or
to the one under the pointer, so nothing waits for a script.

```php
'score'   => [ 'type' => 'rating', 'label' => __( 'Your rating', 'my-plugin' ), 'required' => true ],
'quality' => [ 'type' => 'rating', 'label' => __( 'Quality', 'my-plugin' ), 'max' => 10, 'half' => true ],
'average' => [ 'type' => 'rating', 'label' => __( 'Average', 'my-plugin' ), 'display' => true ], // read-only
```

`max` is one to ten (five by default), `half` allows halves, and `display`
(or `readonly`) draws the stars with nothing to change, keeping the value in
the form. What is stored is the number -- held between one step and `max`,
rounded to the step -- and no rating is stored as nothing, so `required`
means somebody chose. Anywhere else -- a product page, a review list:

```php
echo RatingType::stars( 4.3 );                                    // role="img", "4.3 out of 5 stars"
echo RatingType::stars( $average, 10, [ 'size' => 16, 'class' => 'review-stars' ] );
```

`--fk-rating-size`, `--fk-rating-fill` and `--fk-rating-empty` restyle them.

## Smaller types

**`dimension`** -- a number and its unit, stored together as `[ 'value' =>
2.5, 'unit' => 'kg' ]`. `units` is a list, a map of value to label, or a set:
`length` (px em rem % vw vh, the default), `size` (cm mm m in ft) or
`weight` (kg g lb oz); `unit_default`, `min`, `max`, `step`, `placeholder`. One
unit draws as a suffix. `DimensionType::format( $value )` gives `12px` or `2.5 kg`.

**`duration`** -- a length of time, typed as a number and minutes, hours,
days, weeks, months or years, and kept as one whole number of its `unit`
(`day` by default): 2 Weeks is 14. Drawn again in the largest unit it is a
whole number of. `units` narrows what is offered; `unit_default` is what an
empty box starts at; `min` and `max` are in the field's `unit`; `placeholder`
says what empty means. A month is a twelfth of 365 days, so 3 months is 91
days: where the calendar matters, keep the two apart with a `dimension`.
`DurationType::words( 14 )` is `2 weeks`, `::count( 2, 'week' )` is 14, and
`::read( $sent, 'day' )` reads what the two boxes sent. A `show_when` on one
sees the number typed, so ask it only whether there is one (`>` 0).

**`slug`** -- cleaned as WordPress cleans a post name, as it is typed and
when it is saved. `source` names a field to make it from, which it follows
until somebody edits it; `prefix` shows where it sits (`example.com/shop/`).
Whether a slug is free is yours to say: `unique_callback` is given the slug
and returns true, false, or a free one to suggest. The field asks it as
somebody types, through `GET /{namespace}/lookup` (who may ask:
`lookup_capability`, `edit_posts` by default, empty for a public form), and
the save asks again. The slug the field already holds is never checked
against itself.

```php
'handle' => [
	'type'            => 'slug',
	'label'           => __( 'Address', 'my-plugin' ),
	'source'          => 'title',
	'prefix'          => home_url( '/shop/' ),
	'unique_callback' => fn( string $slug ) => my_plugin_slug_taken( $slug ) ? $slug . '-2' : true,
],
```

**`location`** -- an address, its latitude and longitude, and a map, stored
as `[ 'address', 'lat', 'lng' ]`. `geocoder` is a `sugarcommerce/geocoding`
Geocoder (anything with `locate()`), or a callable returning `[ 'lat', 'lng',
'address' ]` or a `WP_Error`; with one, the address has a Find button (and
Enter finds). Without, the numbers are typed. The map is OpenStreetMap's
embed -- an iframe with a marker that needs no key, no script and no account
-- and follows the numbers; allow `https://www.openstreetmap.org` in a
content security policy's `frame-src`, or set `map => false`. Each Find may
cost money, so `lookup_capability` is `edit_posts` unless a public form says
`''`.

```php
'store' => [ 'type' => 'location', 'label' => __( 'Shop', 'my-plugin' ), 'geocoder' => new MapsCo( $key ) ],
```

**`embed`** (alias `video`) -- a link to a video or a track and the player it
becomes, from `sugarcommerce/embeds`: exact hosts, a fresh `src` built from
the id, never the pasted link. The preview follows as somebody types (`GET
/{namespace}/embed`, public, no request made); a link no player can be made
from is refused on save, naming what would be taken. `platforms` limits it
(`[ 'youtube', 'vimeo' ]`), `preview => false` leaves the player off. The
package is suggested, not required. `'preview' => 'thumbnail'` draws the
player small at the start of the line instead, a picture of what the link is
-- for a list of links. A plugin with an embed field requires
`sugarcommerce/embeds` itself; without it the field is a plain link.

**Character counts** -- every text input and textarea counts against its
`maxlength`, which is now refused on the server too ("Title can be at most 60
characters long."), not only stopped by the browser. The count is a thin bar
along the control's bottom edge, filled to the share of the limit typed: the
admin colour scheme's (`--fk-count-color`), a warning near the limit
(`--fk-count-warning`, from 85%) and the error colour at it
(`--fk-count-error`). No number is shown and nothing sits between the control
and its description; a visually hidden live region the control is described
by says "12 of 40 characters" (and "Limit reached.") once typing pauses.
`soft_limit` is a length to aim for: the bar fills towards it and warns past
it ("5 of 60 characters suggested, 160 at most" with both), never refused.
`'counter' => false` turns it off.

```php
'meta_description' => [ 'type' => 'textarea', 'label' => __( 'Meta description', 'my-plugin' ), 'soft_limit' => 155, 'maxlength' => 320 ],
```

A required `checkbox` or `toggle` now has to be ticked on the server as in
the browser: an unticked box is stored as 0, which is a value, and was let
through.

**A closed row's summary** -- a `collapsible` repeater's `summary` says what
a closed row holds after its name, muted, on the name's line where there is
room and under it where there is not: "Studio £19.99 · one-off · Licence".
It is a list of parts joined with a middle dot. A part is a template, or
`text` (one template, or several: the first the row can fill) and `when` (a
condition in `show_when`'s shape). `{key}` is a sub-field as the row shows
it -- a choice by its label, an amount with its symbol --, `{key|lower}`
lower-cases it and `{key|count}` says how many are chosen in a list, or how
many lines a textarea has. A key that is empty or zero leaves its part out, so
a trial of 0 days is not mentioned. The script writes it when the panel opens and
again as the fields change; it is hidden while the row is open.

```php
'prices' => [
	'type'        => 'repeater',
	'collapsible' => true,
	'row_title'   => 'name',
	'summary'     => [
		[ 'text' => '{amount} / {interval|lower}', 'when' => [ 'recurring' => '1' ] ],
		[ 'text' => [ '{amount} · one-off', 'Free · one-off' ], 'when' => [ 'field' => 'recurring', 'operator' => '!=', 'value' => '1' ] ],
		'was {compare_at}',
	],
	'fields'      => [ /* name, amount, recurring, interval, compare_at */ ],
],
```

**A table** (`'layout' => 'table'`) has a column for each of the row's
fields except a `hidden` one -- a row's id -- whose input goes in the row's
last cell, with no header and no empty cell under it.

**A row's heading** is what it is dragged by on a `collapsible` list, so
`drag_icon` `false` leaves the handle's picture out where the room is wanted;
the handle stays for the keyboard, seen when it has the focus. The heading
can say more, too. `preview` takes
the same parts as `summary` and draws them as a small pill after the name,
open or closed -- a badge as it will look. `row_switch` names a `toggle`
among the row's fields that is drawn in the heading instead, so a row is
switched on and off without being opened. `row_lock` names a field whose
truthy value takes the row's Remove away -- a row the plugin keeps -- and
leaves its room, so every row's controls line up. `row_link`, `( array $row,
Field $field ): array`, gives a saved row a link in its heading, by `url` and
`label` -- the page a row stands for -- opened in a new tab, since the form may
hold changes nobody has saved; `[]` for none. `placeholders`, field =>
field, gives a field another of its row's values as its placeholder: the
words a row shows when it is left empty. And
`prepare_rows`, `( array $rows, Field $field ): array`, makes the rows drawn
from the rows stored -- one for each thing registered, say, in the order
saved, a new one at the end.

```php
'badges' => [
	'type'         => 'repeater',
	'collapsible'  => true,
	'row_title'    => 'name',
	'row_switch'   => 'on',
	'row_lock'     => 'registered',
	'preview'      => [ [ 'text' => [ '{wording}', '{word}' ] ] ],
	'placeholders' => [ 'wording' => 'word' ],
	'prepare_rows' => [ My_Badges::class, 'rows' ],
	'fields'       => [ /* name, on, registered, wording, word */ ],
],
```

**Removing a row** can be undone: a notice at the foot of the screen says
it went, with Undo, for ten seconds (`modules.Snackbar.show()` draws one for
anything else), and puts it back where it was. Nothing is stored until the
form is saved. A row with something behind it asks first, in a bar under its
heading: `remove_confirm`, `( array $row, Field $field ): string`, says what
a saved row has behind it -- "27 products have a value for Keys." -- or ''
for nothing, which removes at once; a row holding a list says what each of
that list's rows says too. `remove_question` and `remove_note` are said with
it. `connect`, a name, lets the rows of a list nested in a row be dragged
into every other list of that name -- onto a closed row's heading too -- or
moved past either end of theirs with the arrow keys; their names follow
them.

```php
'groups' => [
	'type'            => 'repeater',
	'remove_question' => 'Delete the group and its fields?',
	'fields'          => [
		'name'   => [ 'type' => 'text' ],
		'fields' => [
			'type'            => 'repeater',
			'connect'         => 'spec_fields',
			'remove_confirm'  => [ My_Specs::class, 'in_use' ],
			'remove_question' => 'Delete the field?',
			'remove_note'     => 'Their values stay.',
			'fields'          => [ /* key, label */ ],
		],
	],
],
```

An ordered picker (`'sortable' => true` on a multiple `post`, `ajax` and the
like) gives each chosen item a grab handle and Remove, the same two in the
same place on every row, as a repeater's rows have: drag it, or focus it and
use the arrow keys. An empty `image` field is a dashed box with a picture
and its `choose_label` in it.

**An image's size** -- `sizes` on an `image` field offers how big it is
drawn, as Small / Medium / Large (or whatever it names) over the picture:
shown when the picture is pointed at or tabbed into, always on a touch
screen, and the picture is redrawn at the height chosen. They are radios, so
Tab reaches the chosen one and the arrow keys move between them. The size is
stored beside the image under `size_key` (`{key}_size` when left out) -- the
image is still an attachment id to everything that reads it -- and read back
as `size_default`, or the first, until one is chosen. A size is `name =>
height` in pixels, or `name => [ 'label', 'height' ]`; `size_label` names the
group for a screen reader.

```php
'logo' => [
	'type'         => 'image',
	'label'        => __( 'Logo', 'my-plugin' ),
	'sizes'        => [
		'small'  => [ 'label' => __( 'Small', 'my-plugin' ), 'height' => 32 ],
		'medium' => [ 'label' => __( 'Medium', 'my-plugin' ), 'height' => 48 ],
		'large'  => [ 'label' => __( 'Large', 'my-plugin' ), 'height' => 72 ],
	],
	'size_key'     => 'logo_height',
	'size_default' => 'medium',
],
```

A field set writes a size only when the submission carries one, so saving
something else leaves it alone. Any type can keep a value beside its own the
same way, by implementing `Contracts\Companions`.

**Cards with their words in a tooltip** -- `tooltips => true` on a
`card_choice` keeps each card to its picture and its name, and shows its
`description` over the card while it is pointed at or focused. The words
stay in the card's label, so a screen reader reads them with the name.

**An email's card** -- an `email_editor` folded with `collapsed` is a header
that says what the email is: its name, a `status` pill (`[ 'field' =>
'enabled', 'on' => 'On', 'off' => 'Off' ]` follows the card's switch), who it
goes to, and a `summary` line saying when it is sent. Who it goes to is `to`,
an outline pill with a mark for the kind of recipient, chosen by meaning and
not by the words: `site` a person, `customer` an envelope, `address` (the
address as its `label`, cut short with an ellipsis, whole in its title) an at
sign. `'field' => 'recipient'` makes it the address typed in that part, as it
is typed, and `address` is how one is read out (`To %s`); the mark is hidden
from a screen reader, which reads the words. A part of the card can have a
`show_when` on another part of the same card, and `keep_when_hidden` keeps
what it holds while it is hidden.

```php
'to' => [ 'kind' => 'site', 'label' => __( 'To you', 'my-plugin' ), 'field' => 'recipient', 'address' => __( 'To %s', 'my-plugin' ) ],
```

## Tabs and accordions

A `tab` or `accordion` field is a marker: it opens a section holding every
field after it, up to the next marker. Two or more make a layout; one is
ignored. A marker with `endpoint` closes the sections, and what follows is
drawn under them, shared by every tab.

Tabs run down the side by default. `'appearance' => 'switch'` on the first
marker draws segments across the top instead: two or three sets of the
same fields, one shown at a time. Without the script nothing is hidden --
each set stands under its own heading -- so a switch is safe for fields
that must all be saved.

```php
'test_tab' => [
    'type'       => 'tab',
    'label'      => 'Test',
    'appearance' => 'switch',
    'selected'   => fn() => is_test_mode(),
    'status'     => [ 'label' => 'Connected', 'tone' => 'success' ],
],
// … the test fields …
'live_tab' => [
    'type'        => 'tab',
    'label'       => 'Live',
    'description' => 'Your live keys.',
    'status'      => fn() => [ 'label' => 'Needs keys', 'tone' => 'warning' ],
],
// … the live fields …
'keys_end' => [ 'type' => 'tab', 'endpoint' => true ],
'shared'   => [ 'type' => 'text', 'label' => 'Under both' ],
```

`selected` (a bool or a closure) opens that tab first; `status` (a word, or
`label` and `tone` -- success, warning, error, info -- or a closure) is a
dot and a word beside the label, so a set not on screen still says how it
stands; `description` is a line atop its panel. An accordion marker takes
`open` and `endpoint`.

Among a card repeater's fields, one `accordion` marker is enough: it folds
the fields after it (up to an `endpoint`) behind a heading in each row --
the optional fields most rows never need. The fold starts closed unless it
is marked `open` or something in it is filled in -- not a switch that is
off, a value at its `default` or a field its `show_when` hides -- and lays
its fields out as the row does. It carries its marker's key
(`data-field-key`), as a field does. Two or more `tab` markers draw segments across each row
(always a `switch`), one set of its fields shown at a time, with the fields
before the first above them and those after an `endpoint` under them; a set
may hold folds of its own. `selected` and `description` work as above.

```php
'wires'   => [ 'type' => 'accordion', 'label' => 'International wires (optional)' ],
'wire'    => [ 'type' => 'text', 'label' => 'Wire routing number', 'width' => 'half' ],
'address' => [ 'type' => 'textarea', 'label' => 'Bank address' ],
```

A fold in a row may say what it holds, after its heading: `summary`, a
template like a closed row's (`{key}`, `{key|count}`), and `none`, the words
for nothing. It follows the fields as they change, and the fold starts closed
whatever is in it. One of its fields, a toggle, may go on its heading:
`switch` names it. The fold can be opened while it is on, and turning it on
opens it. A `show_when` on the marker shows the fold, with everything in it,
only while it holds.

```php
'says'     => [ 'type' => 'accordion', 'label' => 'Message', 'summary' => [ '{message}' ], 'none' => 'None' ],
'message'  => [ 'type' => 'textarea', 'label' => 'Message to the buyer' ],
'key'      => [ 'type' => 'accordion', 'label' => 'Licence key', 'switch' => 'licensed', 'summary' => [ '{sites} sites' ], 'none' => 'No limit' ],
'licensed' => [ 'type' => 'toggle', 'label' => 'Licence key' ],
'sites'    => [ 'type' => 'number', 'label' => 'Sites' ],
```

`'layout' => 'cards'` on the repeater draws its rows side by side, up to
`columns` on a line (4) and fewer where there is no room, with the add button
as the space the next one goes in.

Any two fields of a row or a group may share one box: `joined` names the
field whose control goes at the end of this one's. Each is still a field of
its own, saved, watched and named to a screen reader as it was.

```php
'amount'   => [ 'type' => 'text', 'label' => 'Price', 'joined' => 'interval' ],
'interval' => [ 'type' => 'select', 'label' => 'How often it is paid', 'options' => [ '' => 'One-time', 'month' => 'Monthly' ] ],
```

## Facts

**`facts`** -- how something works, as short facts to scan instead of
paragraphs to read: "How Mollie works here" on a payment gateway's settings
page. It draws and stores nothing. `sections` is a list, or a Closure or a
method that returns one when the field is drawn (so a live answer -- the
payment methods an account has on -- is asked only on the page that shows
it). Each section is a small `title` over its `rows`; a row is

- `icon` -- a `set:name` value (Heroicons, or a set of yours)
- `title` -- a few words in bold; beside the text where the card is wide,
  above it where it is not
- `text` -- one plain sentence
- `link` -- `url`, `label`, and `external` for a new tab; only `http`,
  `https` or a relative address
- `chips` -- a short list (methods, currencies) drawn as pills, folded
  behind a disclosure when `fold` is `true` ("Show all") or the words to
  show; a chip is a word, or a `label` with a `state` after it, a `tone`
  and a `title` (below)
- `tone` -- `info`, `success`, `warning` or `error`: a callout, tinted in
  core's notice colours, for something to act on; with no `icon` it takes
  the tone's own

Every word is text and is escaped; no markup goes in. A row with nothing to
say, and a section with no rows, are left out.

```php
'how_it_works' => [
	'type'     => 'facts',
	'label'    => __( 'How it works', 'my-plugin' ),
	'sections' => fn(): array => [
		[
			'title' => __( 'Payment methods', 'my-plugin' ),
			'rows'  => [
				[ 'icon' => 'heroicons-outline:credit-card', 'title' => __( 'On offer', 'my-plugin' ), 'chips' => [ 'Card', 'PayPal' ] ],
				[
					'tone'  => 'warning',
					'title' => __( 'Subscriptions are off', 'my-plugin' ),
					'text'  => __( 'Switch on card payments to offer them.', 'my-plugin' ),
					'link'  => [ 'url' => 'https://example.com/dashboard', 'label' => __( 'Open dashboard', 'my-plugin' ), 'external' => true ],
				],
			],
		],
		[
			'title' => __( 'Currencies', 'my-plugin' ),
			'rows'  => [ [ 'title' => __( '3 currencies', 'my-plugin' ), 'chips' => [ 'EUR', 'GBP', 'USD' ], 'fold' => true ] ],
		],
	],
],
```

### Chips on their own

The same pills, anywhere -- an `html` field, a panel:
`Support\Chips::html( $chips, [ 'fold' => …, 'class' => … ] )`. A chip is a
word, or an array: `label`, a `state` said after it ("VPN  Paid plans"),
a `tone` the state is coloured in (`success`, `warning`, `muted`) and a
`title` on hover. Every word is text and escaped; a chip with nothing to
say is left out.

```php
use SugarCommerce\Fields\Support\Chips;

echo Chips::html(
	[
		[ 'label' => __( 'Country', 'my-plugin' ), 'state' => __( 'Yes', 'my-plugin' ), 'tone' => 'success' ],
		[ 'label' => __( 'VPN', 'my-plugin' ), 'state' => __( 'Paid plans', 'my-plugin' ), 'tone' => 'warning', 'title' => __( 'On the Pro plan and up.', 'my-plugin' ) ],
		[ 'label' => __( 'Proxy', 'my-plugin' ), 'state' => __( 'No', 'my-plugin' ), 'tone' => 'muted' ],
	]
);
```

## Rows

**`rows`** -- a short list of things, a framed row each: a name in bold and
a quiet line about it on the right (under it on a phone) -- the devices an
app is connected on, the rules that stopped somebody most recently. It draws
and stores nothing. `rows` is a list, or a Closure or a method returning one
when the field is drawn; each row is a `title` and a `meta`, both text and
escaped, or `meta_html` for markup you escaped (a date with its exact time
on hover). `heading` is a small label over it. A row with no title is left
out, and no rows draws nothing.

```php
'devices' => [
	'type'    => 'rows',
	'heading' => __( 'Connected', 'my-plugin' ),
	'rows'    => fn(): array => array_map(
		static fn( array $device ): array => [ 'title' => $device['name'], 'meta' => $device['last_used'] ],
		my_plugin_devices()
	),
],
```

`RowsType::list( $rows, $heading )` is the same list as markup, for a card
a plugin draws itself.

## A sortable of your own rows

**`sortable`** with a `row` callback lists rows of your own markup in an
order the user sets: each row a grab handle, your markup, and with
`selectable` a switch (`appearance` `switch`) and what you put after it --
a list of payment gateways, each with its logo, its status and a Manage
button. The handle is dragged -- the row lifted and following the pointer,
a finger's too, while a gap marks where it will land -- or focused and moved
with the arrow keys, and each move is said aloud ("Stripe moved to 2 of
4."). A list of one has no handle.

`row` is given the key, its label and whether it is on, and returns your
markup (escaped by you), or `body`, `after` and `prefer`. `min` keeps that
many switched on (the last one is ticked back, with the `min` words). `lead`
shows the `[data-sortable-lead]` element of the first row on -- the first
that says `prefer`, else the first -- after every move and switch.
`keep_order` keeps the place of the rows switched off: the value is `order`
(every key) and `on`, read back from `on` or from `off` (the keys not on),
and a save keeps at least `min` on. `head` is markup drawn over the list,
`labels` its words (`handle`, `help`, `moved`, `first`, `last`, `switch`,
`switch_for`, `min`), and `class` goes on its wrapper. The rows are a
`.field-kit__sortable-row` each, `is-off` when switched off, their parts
`.field-kit__sortable-body`, `-on` and `-after`.

```php
'gateways' => [
	'type'       => 'sortable',
	'label'      => __( 'Payment gateways', 'my-plugin' ),
	'options'    => [ 'stripe' => 'Stripe', 'paypal' => 'PayPal' ],
	'selectable' => true,
	'appearance' => 'switch',
	'min'        => 1,
	'keep_order' => true,
	'lead'       => true,
	'row'        => fn( string $key, string $label, bool $on ): array => [
		'body'   => '<strong>' . esc_html( $label ) . '</strong> <span data-sortable-lead hidden>' . esc_html__( 'Default', 'my-plugin' ) . '</span>',
		'after'  => '<a class="button" href="' . esc_url( my_plugin_gateway_url( $key ) ) . '">' . esc_html__( 'Manage', 'my-plugin' ) . '</a>',
		'prefer' => my_plugin_gateway_ready( $key ),
	],
],
```

## A value to copy

A `clipboard` field shows a value nobody edits, with a Copy button. One whose
line breaks matter -- a public key -- says how many `rows` it takes, and is
copied with them:

```php
'public_key' => [ 'type' => 'clipboard', 'label' => 'Public key', 'rows' => 3 ],
```

## The clipboard, for any script

`assets/js/copy.js` is a script module with no dependencies:
`copyText( text )` -- a promise of whether it was copied, by the clipboard
API on a secure page and the older way on any other -- and `selectText(
element )`, for copying by hand where neither would. The `clipboard` field's
button is built from it, and a page's own module imports it by its id:

```php
use SugarCommerce\Fields\Clipboard;

Clipboard::register();
wp_register_script_module( 'my-plugin-keys', plugins_url( 'keys.js', __FILE__ ), [ Clipboard::id() ] );
```

```js
// keys.js
import { copyText } from 'sugarcommerce-clipboard';

copyText( 'KEY-123' ).then( ( copied ) => {} );
```

A page's copy buttons -- a licence key's "Copy" on a storefront, a list's
copy cells -- are `copyOnClick( root, options )`: one listener, so rows
drawn later copy too; the button marked `is-copied` for a moment
(`copiedFor`, 2000 ms), its `label` element's words swapped for its
`copied` words and put back, those words handed to `announce` (a screen
reader's `wp.a11y.speak`), and where the clipboard says no, the element
`fallback` names selected to copy by hand. Two copies of the package on a
page copy a click once.

```js
import { copyOnClick } from 'sugarcommerce-clipboard';

copyOnClick( document, {
	selector: '[data-myshop-copy]',
	value: ( button ) => button.dataset.myshopCopy,
	label: '.myshop-copy__label',
	fallback: ( button ) => button.parentElement.querySelector( 'code' ),
} );
```

A webpack-built script of another SugarCommerce package that requires this
one imports the same file from its sibling at build time
(`../../../fields/assets/js/copy.js`), as the tables' copy cells and
the panels' copy button do.

`Clipboard::id()` is `sugarcommerce-clipboard` unprefixed; a prefixed copy
of the package registers its own.

## A panel over the page

`assets/js/modal.js` is a script module with no dependencies for drawers,
sheets and choosers -- a storefront's cart drawer, its filters panel, a
currency list:

- `openModal( dialog, { focus, closeOn, opener } )` shows a `<dialog>` as
  a modal. The browser keeps the keyboard inside it, Escape shuts it and
  the page behind is inert; this adds what each drawer would otherwise
  write again. The keyboard goes to the panel itself (`focus`, else the
  dialog, which wants `tabindex="-1"`): a screen reader says its name, and
  no browser rings a close button the keyboard did not reach. A click on
  the backdrop shuts it, but only when it is shown as a modal, not in
  place. So does a click on what `closeOn` matches. Shut, the keyboard
  goes back to `opener`, else to what had it, while that is still on the
  page. Name the `opener` where a click opens it, since a click does not
  focus a button in every browser. Called again on a dialog it has set
  up, it adds no listeners; it returns false with no dialog.
- `closeModal( dialog, { giveBack: false } )` shuts it without giving the
  keyboard back, for when something else is opening over it.
- `tabStops( container )` lists what the keyboard reaches, in order: what
  can take focus, switched on and shown, with a group of radios as one
  stop. `keepFocusIn( container, event )`, called from a `keydown`
  listener, keeps Tab inside a panel the browser does not keep it in, such
  as a popover.
- `swipeDown( { handle, sheet, close } )` is for a phone's sheet: it
  follows a finger down from its top (`handle`), and goes if let go far
  enough down (80 px) or quickly. A short pull springs back. `sheet(
  handle )` returns the sheet to move, or null for none, and `close( sheet )`
  shuts it. A press on a button in the top stays the button's. It listens
  on the document, so call it once for a kind of sheet. It returns a
  function that stops it.

```php
use SugarCommerce\Fields\Modal;

Modal::register();
wp_register_script_module( 'my-plugin-drawer', plugins_url( 'drawer.js', __FILE__ ), [ Modal::id() ] );
```

```js
// drawer.js
import { openModal } from 'sugarcommerce-modal';

const drawer = document.getElementById( 'myshop-drawer' );

document.querySelector( '.myshop-open' ).addEventListener( 'click', ( event ) =>
	openModal( drawer, { closeOn: '.myshop-close', opener: event.currentTarget } )
);
```

A webpack build that bundles a script importing it lists
`sugarcommerce-modal` as an external module, so that the page has one copy.
`Modal::id()` is `sugarcommerce-modal` unprefixed, and a prefixed copy of
the package registers its own.

## Asking before something happens

`assets/js/dialog.js` is a script module with no dependencies, for any
script -- admin or storefront -- that would call the browser's `confirm()`,
`prompt()` or `alert()`: those stop the page, cannot be worded or styled by the
site, and some browsers offer to stop showing them, after which every
question is answered no. It asks in a native modal `<dialog>` instead:
the page behind cannot be reached, Escape answers no, the focus starts on
the answer that loses nothing and goes back where it was. Its stylesheet,
`assets/css/dialog.css`, is linked by the module from beside it, at
`:where()` but for the title's and words' margins and a destructive yes's
red, at one class against the admin's own; a dark storefront sets `--sugarcommerce-dialog-background` and
`--sugarcommerce-dialog-color`.

```php
use SugarCommerce\Fields\Dialog;

Dialog::register();
wp_register_script_module( 'my-plugin-devices', plugins_url( 'devices.js', __FILE__ ), [ Dialog::id() ] );
```

```js
// devices.js
import { ask, askFor, askForm, askBefore, askOnClick, tell } from 'sugarcommerce-dialog';

// Yes or no.
if ( await ask( { title: 'Delete this file?', text: 'It cannot be undone.', accept: 'Delete', danger: true } ) ) {
	// …
}

// Something typed, or null.
const name = await askFor( { title: 'Rename the folder', label: 'Name', value: 'Loops', required: true } );

// A form, button or link that asks first, then goes as it would have.
document.querySelectorAll( 'form.myshop-revoke' ).forEach( ( form ) =>
	askBefore( form, { title: 'Disconnect this device?', accept: 'Disconnect', danger: true } )
);

// Something said, with only an OK: what went wrong.
await tell( { title: 'The file could not be deleted.', text: response.message } );

// Every button a selector matches, drawn now or later: a list's row actions.
askOnClick( document, '.myshop-delete', ( button ) => ( {
	title: button.dataset.question,
	accept: button.textContent,
	danger: true,
} ) );
```

Several things at once -- a date and a number, a reason -- are `askForm()`:
each of `fields` is a box as `askFor()` draws one (`name`, `label`, `value`,
`type`, `placeholder`, `required`, `multiline`, `min`, `description`, and
`options`, `[ { value, label } ]`, for a select), and the answer is every
value by its name, or null for no. A question `askOnClick()` asks with
`fields` asks for them, and its `onAccept` is handed what was typed:

```js
const values = await askForm( {
	title: 'Approve the request',
	accept: 'Approve',
	fields: [
		{ name: 'expires', label: 'Expires', type: 'date' },
		{ name: 'number', label: 'Certificate number', required: true },
	],
} ); // { expires: '2027-01-31', number: 'EX-2' }, or null
```

`ask()` takes `title`, `text`, `accept`, `cancel` (English, "OK" and
"Cancel", unless given), `danger`, `className` and `document`; `askFor()`
those and `label`, `value`, `type`, `placeholder`, `required` and
`multiline`. `askBefore( element, options )` takes the options or a
function of the element returning them (null not to ask) and returns a
function that stops it asking; `askOnClick( root, selector, options )`
the same for every match within the root, with one listener that hears
the click before the page's own, which hear it only after yes. A question
with `onAccept` has it called with the element on yes, before the click
goes on -- a link that carries its answer to the server
(`link.href += '&confirmed=1'`) adds it there, and a no leaves it as it
was. `tell()` takes `title`, `text`, `accept`, `className` and
`document`: one button, a promise kept once it is closed, by the button or
Escape.
`Dialog::id()` is `sugarcommerce-dialog` unprefixed.

A webpack-built script of another SugarCommerce package takes the
questions alone, from its sibling at build time
(`../../../fields/assets/js/dialog/ask.js`), and their look with them, into
the build's own stylesheet:

```js
import '../../../fields/assets/css/dialog.css';
import { ask } from '../../../fields/assets/js/dialog/ask.js';
```

The field kit's own build does the same and depends on `Dialog::style()`,
the stylesheet registered as a classic style. Its action buttons ask their
`confirm` this way, with yes in the button's words, and
`modules.Guard.confirm( element )` is a promise.

## A file uploader

`Uploader::markup()` draws a box to drop files on -- or anywhere on its
form, which lights up while something is dragged over it -- paste them
into, or browse from: a tile for each file with its picture, its progress
and its error, a way to take it off, a count against the limit, and each of
those said to a screen reader. For a buyer's photos with a review, say, in
the admin or on a storefront; it enqueues its own script and stylesheet
(one handle, `Uploader::id()`).

```php
use SugarCommerce\Fields\Uploader;

echo Uploader::markup( [
	'name'      => 'photos[]',
	'label'     => __( 'Add photos', 'my-plugin' ),
	'accept'    => [ 'image/jpeg', 'image/png', 'image/webp' ],
	'max_files' => 4,
	'max_size'  => 8 * MB_IN_BYTES,
] );
```

What the browser checks -- the type, the size, how many -- is a courtesy:
the route that takes the files checks them again. With `endpoint`, each file
is sent there as soon as it is added; without, the form sends them. In the
browser, each copy of the kit publishes into its own registry entry, keyed
by the handle the box names, so two plugins' copies never share a global:

```js
const kit = window.SugarCommerceFields[ box.dataset.sugarcommerceUploader ];
const uploader = kit.uploader.get( box );
```

`uploader` is the box's API:
`files()` the files waiting, `upload( { url, field, data, headers, identify
} )` to send them one by one, `addExisting( [ { id, url, name } ] )` for files
already there, `reset()`; it fires `sugarcommerce-uploader:change`, and
`sugarcommerce-uploader:remove` with the `id` of a file already there that
was taken off. An uploader added to the page later is set up with
`kit.uploader.init( root )`. The stylesheet is neutral -- the
text colour mixed for lines and tints -- and every class is
`sugarcommerce-uploader*`, for a theme to style.

## Preview

**`preview`** -- what the server makes of what is being typed, drawn as it
is typed: the text a card statement will show for the name in the box, how
each line of a list of rules will be read, whether a review will count as a
verified purchase. The answer is the server's -- the same code the save
runs -- never a second idea of it in a script. It draws and stores nothing
itself.

```php
'statement_preview' => [
	'type'     => 'preview',
	'label'    => __( 'On a statement', 'my-plugin' ),
	'watch'    => [ 'statement_name', 'statement_items' ],
	'wait'     => 250,
	'html'     => fn(): string => my_plugin_statement_html( get_option( 'my_statement_name' ), true ),
	'callback' => static fn( array $values ): string => my_plugin_statement_html( $values['statement_name'], '1' === $values['statement_items'] ),
],
```

- `watch` -- the controls it follows, by `name` or the end of one in
  brackets (`statement_name` is `settings[statement_name]` too), anywhere
  in the same form or panel
- `callback` -- given those values (each as text, a list keeping its lines;
  a ticked box its value, an unticked one `''`), returns markup -- built and
  escaped by you, printed as it is -- or a `WP_Error`, which leaves the
  preview as it was
- `html` -- what shows before anything is typed (a string, or a Closure
  asked as the field is drawn)
- `wait` -- how long typing pauses before it asks, in milliseconds (300); a
  choice or a switch asks at once
- `lookup_capability` -- what asking needs (`edit_posts`)

Only the latest answer is drawn, so a slow one for what was in the box a
moment ago never replaces a fast one for what is in it now. It asks `POST
/preview` under the kit's REST namespace, with the name its field set
registered it under, the way a slug asks whether it is free.

## Flexible content

Rows that are each one of several layouts: a hero, then two columns of
text, then a list of features, in any order, each as often as the page
wants. Each layout is its own set of fields, drawn and checked by the same
engine as any other field, nested repeaters and editors included.

```php
'sections' => [
	'type'     => 'flexible',
	'label'    => __( 'Page sections', 'my-plugin' ),
	'max_rows' => 12,
	'layouts'  => [
		'hero'     => [
			'label'     => __( 'Hero', 'my-plugin' ),
			'max'       => 1,          // at most one hero
			'row_title' => 'heading',  // a closed row says what it is
			'fields'    => [
				'heading' => [ 'type' => 'text', 'label' => __( 'Heading', 'my-plugin' ) ],
				'image'   => [ 'type' => 'image', 'label' => __( 'Background', 'my-plugin' ) ],
			],
		],
		'text'     => [
			'label'  => __( 'Text', 'my-plugin' ),
			'min'    => 1,             // at least one
			'fields' => [ 'body' => [ 'type' => 'wysiwyg', 'label' => __( 'Text', 'my-plugin' ) ] ],
		],
		'features' => [
			'label'  => __( 'Features', 'my-plugin' ),
			'fields' => [ 'items' => [ 'type' => 'list', 'label' => __( 'Features', 'my-plugin' ) ] ],
		],
		'divider'  => [ 'label' => __( 'Divider', 'my-plugin' ) ], // nothing to fill in
	],
],
```

Each row is a strip with the layout's name (and its `row_title` field's
value), a handle that drags or takes the arrow keys, Duplicate, Remove and
a chevron that folds it away; a saved row starts folded, a new one open.
There is an Add button per layout, or a list and one button once there are
more than four. A layout's `max` turns its button off when reached and
`max_rows` turns them all off; Remove is off where taking the row out would
leave a layout below its `min` or the field below `min_rows`. On the server
a layout's rows past its `max` and rows past `max_rows` are dropped, and a
field short of a minimum is refused ("Page sections needs at least 1 “Text”
row.") -- an empty field only when it is `required`. A row with nothing
filled in is dropped, as an empty repeater row is, unless its layout has
nothing to fill in.

Duplicate copies a row beneath it: built from the layout's template, as a
new row is, and given the row's values, the rows of any list in it, and
its pictures -- not a clone of the row, whose combobox, colour picker or
editor would be built a second time on top of the first.

Stored as a clean list, the layout beside its values:

```php
[
	[ 'layout' => 'hero', 'values' => [ 'heading' => 'Spring sale', 'image' => 128 ] ],
	[ 'layout' => 'text', 'values' => [ 'body' => '<p>Everything is 20% off.</p>' ] ],
	[ 'layout' => 'divider', 'values' => [] ],
]
```

A row whose layout has been taken out of the configuration is kept: drawn
as a notice, its values posted back as they were, so putting the layout
back brings the row back.

On the front of the site the field is read, not edited (it is `AdminOnly`).
`FlexibleType::display()` hands each row to what draws its layout -- a
callable, or a template part named for it -- and `FlexibleType::rows_of()`
is the stored value cleaned to that shape for a loop of your own:

```php
use SugarCommerce\Fields\Types\Nested\FlexibleType;

echo FlexibleType::display( get_post_meta( get_the_ID(), 'sections', true ), [
	'hero' => fn( array $values ) => sprintf( '<h2 class="hero">%s</h2>', esc_html( $values['heading'] ?? '' ) ),
	'text' => fn( array $values ) => wp_kses_post( $values['body'] ?? '' ),
	'*'    => fn( array $values, string $layout, int $index ) => '', // anything else
] );

// Or parts/section-hero.php, parts/section-text.php ..., each given
// $args['values'], $args['layout'] and $args['index']:
echo FlexibleType::display( $sections, 'parts/section' );
```

The schema says what every row has -- `layout`, a string, and `values`, an
object -- and no more, because the values' shape depends on the layout.

## Gallery

An ordered set of images from the media library: a grid of tiles, each
dragged to a new place (or moved with the arrow keys from its handle, which
appears when it is tabbed to) and taken out with its cross. Add images opens
the library to add several at once; a picture already in the gallery is not
added twice.

```php
'photos' => [
	'type'      => 'gallery',
	'label'     => __( 'Photos', 'my-plugin' ),
	'min'       => 2,
	'max'       => 8,
	'add_label' => __( 'Add photos', 'my-plugin' ),
],
```

What is stored is the attachment ids, in order (`[ 128, 131, 140 ]`). The
alt text is the attachment's own, read whenever the picture is drawn, so it
is corrected once, in the library, for everywhere the picture appears; a tile
whose picture has none says "No alt text". `max` turns Add off when the
gallery is full and the server keeps the first that many; fewer than `min`
is refused ("Photos needs at least 2 images."), an empty gallery only when it
is `required`. `preview_size` is the tile's image size (`medium`), and
`library` and `frame_title` go to the media frame. A `file` field takes
`library` too, and its picker then offers only that kind
(`'library' => 'audio'`); a type with a kind of its own, an `image` or a
`gallery`, keeps it.

On the front of the site, through `wp_get_attachment_image()` -- the
attachment's alt text, `srcset` and lazy loading as core draws them:

```php
use SugarCommerce\Fields\Types\Media\GalleryType;

echo GalleryType::images( $ids, 'large', [ 'class' => 'product-gallery' ] ); // <ul> of <li><img></li>
GalleryType::alt( 128 ); // the alt text the library holds
```

## A file address's media library

A `file_url` field's library takes the field's `frame_title` and
`frame_button` (its title and its button's words) and `library` (the kind
of file it shows, `audio` say). In a repeater's row, `'multiple' => 'rows'`
lets several files be chosen at once: the first is that row's, each of the
others gets a row of its own after it (until the repeater's `max_rows`).

Whatever a media field is given -- from the library or another source --
it says with `field-kit:media-chosen` on the field, bubbling, after its
value's `change`, `detail.attachment` being the file as the media library
gives it: for a script that keeps more of the file than the address, its
title or its id.

```js
document.addEventListener( 'field-kit:media-chosen', ( event ) => {
	const row = event.target.closest( '.field-kit__repeater-row' );
	const { id, title } = event.detail.attachment;
} );
```

## More places a file can come from

A `file_url` can be filled from somewhere besides the media library -- a
bucket, a cloud drive -- offered by whichever package knows it, through a
filter, as plain values, so neither package need know the other. Only
`file_url`: `file` stores an attachment id, and a file in a bucket has none.

```php
use SugarCommerce\Fields\Utils\Runtime;

// sugarcommerce/storage-browser's picker hands over exactly this shape:
add_filter( Runtime::hook( 'file_sources' ), fn( array $sources ) => $sources + [
	$picker->id() => $picker->source() + [ 'protocols' => [ 's3' ] ],
] );

// Or any source of your own:
add_filter( Runtime::hook( 'file_sources' ), fn( array $sources ) => $sources + [
	'my_drive' => [
		'label'     => __( 'Choose from the drive', 'my-plugin' ),
		'icon'      => '<svg …>',                           // cleaned like any icon
		'enqueue'   => fn(): bool => my_drive_enqueue(),    // false: not for this person
		'protocols' => [ 'drive' ],                         // the schemes its addresses use
	],
] );
```

Each source is a button under the field (`Runtime::hook()` is
`sugarcommerce_fields_file_sources`, prefixed in a Strauss build).
`enqueue` loads the source's script as the field is drawn, and returning
false leaves the button off for that person. The script registers the
source under the same id:

```js
window.sugarcommerceFileSources = window.sugarcommerceFileSources || {};
window.sugarcommerceFileSources.my_drive = {
	label: 'Choose from the drive',
	pick: ( { accept, returns } ) => Promise.resolve( { value: 'drive://files/pack.zip', name: 'pack.zip' } ), // or null
};
```

What `pick` resolves fills the field the way a media-library choice does --
the address, the file name, Remove -- and a `null` (dismissed) changes
nothing. A button whose source never registered is hidden, so a script that
failed to load leaves no button that does nothing.

On the field: `sources` is `true` for every source (the default), `false`
for none, or a list of ids; `accept` (`[ 'zip', 'wav' ]`) is handed to
`pick` so a source can narrow what it offers; `protocols` adds schemes of the
field's own. A value is kept on save when its scheme is the web's, the
field's, or one its sources declare -- never `javascript:`, `data:` or
`vbscript:` -- so a source should be offered wherever the field is saved, or
the field should name the scheme itself.

Any media field (`image`, `file`, `file_url`, ...) takes `upload_params`:
names and plain values every upload from its picker carries, read by the
server's upload handler -- `[ 'my_plugin_private' => 1 ]` lets an
`upload_dir` filter put those uploads in a folder of their own.

## Attachments

`attachments` is a list of files: each row one path -- an address in a
bucket, a path on the server, a file in the media library -- shown as what
the file is (an icon tinted by its kind, or the picture itself), its name cut
short in the middle so the end that tells two apart is kept, and its size and
where it is kept. The list ends in one place to add to it: "Add files" (the
media library, several at once), files dropped on the list, uploaded one
after another as that window uploads them, and a button for each file source a
`file_url` would offer. With `rename`, a pencil on each file gives it a name
of its own, written in place and stored as the row's `label`. Rows are a
repeater's -- reordered by dragging or the arrow keys, removed with undo --
and are stored as `[ [ 'path' => …, 'label' => … ], … ]`.

```php
'files' => [
	'type'          => 'attachments',
	'label'         => __( 'Files', 'my-plugin' ),
	'rename'        => true,
	'locations'     => [ // first match wins; `link` for any other link
		'bucket' => [ 'label' => 'Bucket', 'prefixes' => [ 's3://' ] ],
		'server' => [ 'label' => 'This server', 'plain' => true ], // a path with no scheme
		'media'  => [ 'label' => 'Media library', 'prefixes' => [ $uploads . '/' ], 'pictures' => true ],
		'link'   => [ 'label' => 'Link' ],
	],
	'paths'         => true,               // a plain path is kept
	'protocols'     => [ 's3' ],           // and an s3://bucket/key
	'upload_params' => [ 'my_private' => 1 ],
	'describe'      => fn( string $path ): array => [ 'meta' => my_size( $path ) ], // name, kind, source, meta, picture
	'below'         => fn( string $path, $field, array $about ): string => my_note( $path ), // under the file; $about is describe's answer
	'checkboxes'    => [ // a box under each file, kept in its row
		'my_stamp' => [ 'label' => __( 'Stamp each page', 'my-plugin' ), 'tooltip' => '…', 'kinds' => [ 'pdf' ] ],
	],
	'shared'        => true,               // the same file on two lists of the form says the same
	'sanitize_path' => 'my_sanitize_path',
	'strings'       => [ 'drop' => __( 'or drop your files here', 'my-plugin' ) ],
],
```

`kinds` (extensions by kind) and `icons` (an icon by kind, `file` for the
rest) have defaults for archives, audio, video, images, PDFs, documents,
code and text. A file carries `data-kind`, `data-source` and `data-name`,
so a stylesheet can show a plugin's own markup under some of them only; a
kind's tint is `--fk-attachment-tint` and `--fk-attachment-ink` on its
`.field-kit__attachment-icon`. A file just added is drawn in the browser by
the same rules, and its hidden `.field-kit__attachment-path` sends `change`.
A value is kept when it is a link on the web, an address in one of
`protocols` or a source's, or -- with `paths` -- a plain path; the same one
twice is kept once.

`checkboxes` puts a box under each file, a yes or no kept in the row beside
its path (`[ 'path' => …, 'my_stamp' => true ]`). A box is offered only
under a file of a kind it names, or every file where it names none: under
any other it is hidden and sends nothing, and it appears as soon as a file
of its kind is put in a row. A box drawn sends its answer either way; a row
sent without the key -- from the REST API, say -- leaves it as it was, so
what a box means stays the plugin's to decide. With `shared`, a file is one
thing on every list of the form, as a file on two prices is: its name and
its boxes say the same in each, as either is changed, and a file just put in
a row says what another list already says of it.

## Unsaved changes

Off unless a form asks. A guarded form notes what it would submit when it is
drawn; a field whose value is no longer that is marked -- a bar beside it and
"Changed" in its label -- and while any is, leaving the page asks first.
Changing a field back takes the mark away; sending the form ends it.

```php
// A form of your own:
printf( '<form method="post" %s>', esc_attr( Guard::ATTRIBUTE ) ); // data-fk-guard

// A public form:
Form::register( 'account', $fields, [ 'guard' => true ] );

// A form another library draws -- a settings page, a flyout panel:
Guard::enable( '.my-plugin-settings form' );
Guard::enable( '.wp-flyout form' );
```

In a flyouts panel, closing it is the way out inside the page, and the panel
already asks before it throws changes away; the guard adds the marks and the
warning on leaving the page, and starts again when the panel saves (it
listens for `wpflyout:dirty`). Code of your own about to remove a guarded
form awaits its build's `modules.Guard.confirm( element )` first -- a
promise of whether to go ahead, asked in the page -- and a
form fires `field-kit:dirty` with `{ dirty, count }` as it changes.

## Colour

The `color` field is the browser's own colour input -- the operating
system's picker, eyedropper and all -- drawn as a chip inside a box holding
the hex. Either moves the other: pick a colour and the hex follows, paste
`#E8A5C4` or `e8a5c4` and the chip follows. Clear empties both. `presets`
adds a row of swatches, as a list or with names:

```php
'tint' => [
	'type'    => 'color',
	'label'   => __( 'Colour', 'my-plugin' ),
	'presets' => [ '#e8a5c4' => __( 'Rose', 'my-plugin' ), '#3858e9' => __( 'Blue', 'my-plugin' ), '#1e1e1e' ],
],
```

The hex box is the field: it has the name and the label, so the form works
with the script off. What is stored is `#rrggbb`, lowercase, or empty --
`SugarCommerce\Display\Color::hex()` (from `sugarcommerce/display`, the
family's one colour helper) is the rule, and any form of a hex is read. `'picker' =>
'wordpress'` gives core's Iris picker instead, for its look or its alpha
channel; `alpha` alone implies it, and only then is an `rgba()` kept. Only a
field that asks for Iris loads it.

## Icons

The `icon` field is a button showing the chosen icon and its name. It opens
a dialog -- search box, a tab per set, a grid of icons -- that asks the
`/icons` endpoint for a page at a time, so a set of thousands costs nothing
until somebody opens it. Arrow keys move through the grid, Enter chooses,
Escape closes (and only the dialog, inside a flyout panel), and focus goes
back to the button. `sets` limits the field to some of them:

```php
'badge' => [
	'type'        => 'icon',
	'label'       => __( 'Badge', 'my-plugin' ),
	'sets'        => [ 'heroicons-outline', 'heroicons-solid' ],
	'placeholder' => __( 'No badge', 'my-plugin' ),
],
```

An icon is stored as `set:name` -- `heroicons-outline:shopping-cart`,
`dashicons:cart` -- at most 48 characters for any built-in, and is held to
the registry when saved: an unknown set or name, or a set the field does not
offer, is stored as empty. The old form, a whole Dashicons class
(`dashicons-cart`), is read as `dashicons:cart`.

Drawing one, anywhere -- a template, an email, a REST response:

```php
use SugarCommerce\Fields\Icons\Icons;

echo Icons::svg( $value, [ 'size' => 24, 'class' => 'shop-icon' ] ); // aria-hidden, currentColor
echo Icons::svg( $value, [ 'label' => __( 'Basket', 'my-plugin' ) ] );  // role="img" with a name
Icons::exists( $value );    // a real icon?
Icons::label( $value );     // "Shopping cart"
Icons::sanitize( $value );  // `set:name`, or ''
```

### Taking an icon in a library

A library whose arguments take an `icon` -- a report tile, a table's empty
state, a flyout's menu item -- draws it with `Icons::render()`, which reads
both forms a caller may pass:

```php
echo Icons::render( 'heroicons-outline:chart-bar', [ 'class' => 'my-tile__icon' ] );
// <svg width="20" height="20" class="sugarcommerce-icon my-tile__icon" aria-hidden="true" …>

echo Icons::render( 'chart-bar', [ 'class' => 'my-tile__icon' ] ); // or 'dashicons-chart-bar'
// <span class="dashicons dashicons-chart-bar sugarcommerce-icon my-tile__icon" aria-hidden="true"></span>
```

A `set:name` value is inline SVG in `currentColor`; a bare Dashicons name, the
form libraries took before there were sets, is the font's span exactly as it
was (with the `dashicons` style enqueued). Either way the element has the
`sugarcommerce-icon` class (`Icons::ICON_CLASS`, the same in every prefixed
copy), so one rule sizes both:

```css
.my-tile__icon.sugarcommerce-icon { width: 24px; height: 24px; font-size: 24px; }
```

An SVG with no `size` is 20 by 20 -- a Dashicon's box -- set as attributes, so
the stylesheet still wins. `label` makes it `role="img"` with that name;
otherwise it is `aria-hidden`. A value that is neither form, or names an icon
no set has, draws nothing. `Icons::is_set_value()` tells the two forms apart,
for a library that also accepts a URL or an emoji.

### The engine's own icons

The controls the engine draws itself -- a tooltip's "?", the "×" that clears a
value or closes a dialog, a drag handle, a row's move and bin buttons, the
password eye, a licence's state, a file's kind --
are Heroicons outline, named once in `Glyphs::DEFAULTS` and drawn through
`Icons::render()`, so the stylesheet does not depend on Dashicons. The script
is handed every glyph already drawn (`Glyphs::markup()`), so no path is
written twice.

```php
use SugarCommerce\Fields\Icons\Glyphs;

echo Glyphs::get( 'close' );                  // heroicons-outline:x-mark, 20 by 20
echo Glyphs::get( 'drag', [ 'size' => 16 ] ); // any Icons::render() argument
```

### The sets that ship

| Set id | What | Version | Licence | Icons |
| --- | --- | --- | --- | --- |
| `heroicons-outline` | Heroicons, 24px outline | 2.2.0 | MIT, Tailwind Labs | 324 |
| `heroicons-solid` | Heroicons, 24px solid | 2.2.0 | MIT, Tailwind Labs | 324 |
| `wordpress` | Core's own icon library, read from WP 7.1's Icons API (`WP_Icons_Registry`, the `core` collection) | core's | GPL-2.0-or-later | 88 |
| `dashicons` | Dashicons, read from core's own `wp-includes/fonts/dashicons.svg` | core's | GPL-2.0-or-later | 342 |

Heroicons come from the v2.2.0 release with its MIT licence beside them in
`assets/icons/heroicons/LICENSE`. Each style is one PHP file returning its
icons' markup by name (`outline.php`, `solid.php`) -- one file, not 324, as a
plugin bundling the kit ships to WordPress.org as a zip with a size limit.
Every icon was written through the same cleaning an icon gets before it is
printed, by `bin/build-icons.php`, which is also how a new release is brought
in. Heroicons are not registered with core's
Icons API: its kses allow-list has no `stroke-*` attributes, so an outline icon
would lose its lines and fill solid.

Neither WordPress set is copied. The `wordpress` set is whatever core's
`core` icon collection holds (`CoreIcons::icons()`), as core sanitised it, drawn
in `currentColor` like the rest. A Dashicon is read from core's sprite as SVG,
so it draws on a storefront with no icon font loaded.

### Registering a set

Through the filter, named for the build (`Icons::filter()`, which is
`Runtime::hook( 'icon_sets' )`): `sugarcommerce_fields_icon_sets` in a plain
install, `{build}_sugarcommerce_fields_icon_sets` in a plugin's prefixed copy.
Each plugin's copy reads its own, so a set reaches the pickers of the plugin
it was added to and no other -- add it to each plugin that should offer it,
through that plugin's `Icons` class:

```php
add_filter( Icons::filter(), function ( array $sets ): array {
	$sets['my-theme'] = [
		'label'    => __( 'My theme', 'my-theme' ),
		'source'   => get_theme_file_path( 'icons' ), // one .svg per icon, named for it
		'license'  => 'CC BY 4.0 · Jane Doe',
		'style'    => 'outline',
		'keywords' => [ 'basket' => [ 'cart', 'bag', 'shop' ] ],
	];

	return $sets;
} );
```

From a plugin that has the class, `Icons::register( 'my-set', [ ... ] )`
does the same for its own copy, and `Icons::unregister( 'dashicons' )` takes
one away. `source` may be a callable returning `name => svg markup`;
`labels` names icons whose file names do not read well; `capability`
(default `edit_posts`) is what browsing the set over REST needs; `version`
should change when icons are edited in place. An icon font with no SVGs is a
set too: give `prefix` (`'fa fa-'`), `names` and the `stylesheet` handle.

Every icon is somebody else's markup printed into an admin screen, so
sugarcommerce/media's `Svg::sanitize()` parses it as XML (no network, no entities, no DOCTYPE) and
rebuilds it from an allow-list of shapes and presentation attributes: scripts,
event handlers, `<style>`, `<foreignObject>`, links, images, animation and
text are dropped, and a `href` or `url()` may only point inside the icon.

`GET /wp-json/sugarcommerce-fields/v1/icons?set=heroicons-outline&search=cart&page=1&per_page=96`
(the namespace is this build's: a Strauss-prefixed copy has its own) needs a
login and the set's capability, answers `{ set, total, page, pages, icons }`,
best match first, with an ETag and `Cache-Control: private, max-age=86400`.

## The scripts

Plain JavaScript in ES modules (`assets/js`), each with one job, built by
`@wordpress/scripts` into `assets/build` -- one file per script, with an
`.asset.php` naming the WordPress scripts it imports and a version that
changes with its contents. `SugarCommerce\Plugin\Assets::register_built_script()`
registers each from that file, in the footer. No jQuery: the kit is no
jQuery script, and a public form loads none.

| Entry | Handle, loaded by | Imports |
|---|---|---|
| `field-kit` | `{prefix}` (`Runtime::handle()`), wherever a set of fields is drawn: `Assets::enqueue()` on a settings page, a metabox, a term or profile screen, quick and bulk edit and a panel; `Assets::enqueue_front()` on a public form | `wp-api-fetch`, `wp-dom-ready` |
| `block-editor` | `{prefix}-block-editor`, on the block editor for a metabox with `'block_editor' => true` (`BlockEditorPanel`) | `wp-components`, `wp-data`, `wp-editor`, `wp-element`, `wp-plugins` |

A screen's fields add what they need and do not import -- core's colour
picker, the media frame, a code editor -- as dependencies of the kit's
handle, so they load first. The configuration is printed before the script,
as it was: `window.SugarCommerceFields[ handle ]`, with `codeEditors` and
`guard` added by the screens that need them.

The field kit's modules: one per field type or behaviour in `fields/`
(`conditions`, `range`, `toggle`, `clipboard`, `code-generator`, `combobox`,
`reorder`, `repeater` -- flexible content too -- `media`, `gallery`, `tags`,
`code-editor`, `wysiwyg`, `color-picker`, `color-field`, `icon-picker`,
`panel-tabs`, `tag-modal`, `email-panel`, `action-button` -- a licence's state
too -- `tooltip`, `money`, `region`, `password-reveal`, `password-remove`,
`counter`, `accordion`, `settings-bar`, `slug`, `location`, `embed`,
`address`), the unsaved-changes guard and public forms in `forms/`, and in
`lib/`: `config` (the one reader of what PHP published, found from the
script's own handle), `request` (apiFetch, read the way a fetch Response was),
`lookups` (the lookup routes' addresses), `dom`, `kit` (the published
modules), `lifecycle` (`init()` and `destroy()`) and `jquery`. The block
editor's sidebar is `block-editor/conditions` (the metabox's conditions, read
as PHP reads them), `block-editor/controls` and `block-editor/panel`;
`block-editor/pickers` is built by the blocks that import it (below).

### Globals and events

* `window.SugarCommerceFields` -- the kit's registry, keyed by the handle of
  each build's script (`Runtime::handle()`): `sugarcommerce-fields` in a plain
  install, `{build}-sugarcommerce-fields` in a plugin's prefixed copy. Two
  plugins' copies on one page each have their own entry, and nothing else is
  put on the window. An entry is the build's configuration (`restUrl`,
  `restNonce`, `i18n`, `icons`, and `codeEditors`, `guard` from the screens
  that need them) and, as soon as its script has run, `modules`: every module
  by name in the order it has always had, with `init( root )`,
  `destroy( root )`, `t()`, `icon()`, `config` and `request()`. A panel calls
  `init()` on markup it has just put in the page and `destroy()` before it
  takes it out; a plugin adds a repeater row with `Repeater.add()`, moves one
  with `Reorder.move()` and starts its media buttons with `Media.init()`.

  A plugin's own script reaches its build's modules by the handle, which its
  PHP hands it -- read from the plugin's own copy of the class, so a prefixed
  build names its prefixed handle:

  ```php
  wp_add_inline_script( 'my-admin', sprintf( 'window.myAdmin = %s;', wp_json_encode( [
  	'fields' => \SugarCommerce\Fields\Utils\Runtime::handle(),
  ] ) ), 'before' );
  ```

  ```js
  const entry = ( window.SugarCommerceFields || {} )[ window.myAdmin.fields ];
  const modules = entry && entry.modules; // asked when wanted, not at load
  ```

  A script that loads after the kit's (it depends on `Runtime::handle()`)
  finds `modules` there at once; one that may load first asks at the moment
  it needs them.

Each copy drives only markup stamped for it. A field's wrapper, a public
form, a set of panel tabs, a tooltip, a section, and a clipboard or action
button drawn bare carry `data-field-kit-build` (`Runtime::BUILD_ATTRIBUTE`)
holding the build's handle, and every module finds its controls with
`ours( root, selector )` (`lib/dom.js`), which takes only what sits inside
its own build's stamp -- the nearest one, itself or an ancestor; the
listeners a module puts on the document answer only their own build's
controls, and are marked bound per build.

Markup nobody stamped is nobody's. It used to be driven by whichever copy
ran first, which changed with the order plugins happened to load in. Claim
markup you write by hand with the kit's classes in one of two ways:

```php
use SugarCommerce\Fields\Utils\Runtime; // your build's prefixed copy

// Once, on your screen's wrapper: everything you write inside is your
// build's. A field another copy drew in there keeps its own stamp.
printf( '<div class="wrap"%s>', Runtime::stamp() ); // ` data-field-kit-build="…"`, escaped

// Or on the control's own outer tag.
echo '<select class="field-kit__relational"' . Runtime::stamp() . ' …>';
```

```js
// Markup a script builds outside anything stamped: claim it, then start it.
modules.claim( element );
modules.init( element );
```

A form named to `Guard::enable( $selector )` needs no stamp -- naming it is
the claim -- but a hand-written `data-fk-guard` does.
* `window.sugarcommerceFileSources` -- read, never written: the places a file
  can come from ("More places a file can come from").
* `field-kit:change` -- fired, bubbling, on a colour input core's picker
  changed, where a native `change` would reset the picker; conditions and the
  guard listen for it beside `input` and `change`.
* `field-kit:refresh` -- sent to a searchable select whose options changed
  under it (a region list for a new country); its combobox reads them again.
* `field-kit:clear` -- sent to a searchable select to empty it, as its own
  clear button does: for a box whose choice is the whole instruction (add
  this product, then find the next). Cleared, a remote select holds the
  empty option it was drawn with, so a form does not take it for a change.
* `fieldkit:action-payload` -- fired, bubbling, on an action button before it
  posts, `detail: { action, payload }`; a listener may add to the payload.

An action button with `unsaved` (a message) says it instead of running
while anything in its settings card -- or its form, outside a card -- differs
from what was there on load: for a button that checks what is saved ("Save
first, then check"). A handler may answer with `data.status` (`label`,
`tone`), and the pill beside the card's title says it; `data.tone`
(`warning` for "worked, but") and `data.note`, a quiet line under the
message ("Checked just now"). `result` (`message`, `tone`, `note`, or a
closure giving them) is what the button said last time, shown until it is
pressed again -- once, never beside the new answer.

`'report' => 'rows'` makes the button a check (Support\CheckRows): what it
found is a row a finding -- an icon for how it went (a tick, a warning, a
cross, each with its word for screen readers), a short label in bold, the
detail beside it, and `code` (an address, a command) in code with a Copy
button -- in a block tinted by the worst row, from `result['rows']` on load
and `data.rows` after. The button, its spinner and the note run along the
foot, and the block is dimmed while it asks. A check's `html` (in `result`
on load, `data.html` after) goes under the rows -- the rules to paste, a
button that applies a fix -- and each answer replaces it, one without any
clearing it. A button in it with `data-endpoint` and `data-action` runs
like any action button, and its answer lands in the same check. Any field's
`description` may be a closure, asked when the field is drawn -- for a line
read from what the screen itself stores ("Checked 5 minutes ago").
* `wpflyout:dirty` -- listened for natively on the document. The flyouts
  package fires it on a panel with `{ dirty }` as the detail; `dirty: false`
  means the panel saved, and a guarded form in it starts again from what it
  holds.

`lib/wp-color-picker.js` is the one module that touches jQuery, and only to start core's
colour picker (`wp-color-picker` is a jQuery plugin with no other way in) for a
colour field that asked for it -- which brings jQuery as its own dependency.
Without it the field is the plain input it was drawn as. The media frame is
`wp.media`'s own API; the code editor, the visual editor and TinyMCE are
core's, reached as core publishes them.

```bash
npm ci
npm run build      # assets/build, committed
npm run start      # rebuild on change
npm run test:js    # Vitest (composer test:js runs it too)
npm run lint:js
```

The build's files are what ship. CI builds again and fails when the result
differs from what was committed.

## Security

* A typed `fkenc:` value in an encrypted field: refused with a field error,
  unless it is ciphertext the store itself wrote and can open.
* Forged or cross-user saves: a metabox, term, profile, quick and bulk edit
  save checks its nonce and `edit_post` / `edit_term` / `edit_user`, then
  each field's `capability` and `permission_callback`. A key in REST asks the
  same before it is written there (`edit_users` for a user field that names
  nothing).
* Writing what the form never offered: only the set's own fields are read; a
  hidden-by-condition field is cleared, and a disabled, locked or read-only
  one (a rating drawn for `display`) keeps what it holds.
* Reading through a picker: a user field shows an address only to someone
  who may list users, and a post field names a post the user may not read by
  its number, whatever ids a request stored.
* Secrets in the page: a password is never drawn back, a licence key is
  masked, encrypted and password fields are refused for REST, and quick edit
  carries only the fields, and rows, the user may change.
* The REST routes: every search, action, lookup and create asks its own
  capability; searches name only sources registered for a field.
* Script in a value: every attribute is escaped as it is built, markup goes
  through `wp_kses_post()` (raw code only with `unfiltered_html`), URLs refuse
  `javascript:`, `vbscript:` and `data:`, and an SVG icon is rebuilt from an
  allow-list with no DOCTYPE, entities, scripts or outside references.
* Public forms: a user-bound nonce, `wp_safe_redirect()` and the admin-only types left out; with sugarcommerce/security
  bundled, a honeypot and a signed time stamp (its `FormGuard`) and a per-visitor limit when given a limiter.

## Layout

* At the top: `FieldSet` (a set of fields on one store), `Form` (a public
  form), `Field`, `Registry`, `Renderer`, `Attributes`, `Conditions`,
  `Value`, `MetaRegistrar`, `Assets`.
* `src/Types/`: one class per field type, on the abstracts beside them.
* `src/Context/`: where values live (post, term, user and comment meta, an
  option, an array, a constant, and the encrypting decorator).
* `src/Screens/`: posts, terms, users, quick and bulk edit, the block
  editor's sidebar. `src/Rest/`, `src/Search/` and `src/Actions/`: the
  routes, the search sources and the buttons' actions. `src/Icons/`: icon
  sets and the SVG cleaner. `src/Support/`: shared pieces of markup and rules.
* `src/Traits/<Class>/`: the jobs of the larger classes, one trait each
  (`FieldSet`, `Form`, `PostFields`, `TermFields`, `UserFields`,
  `BlockEditorPanel`, `RepeaterType`, `FlexibleType`, `AddressType`,
  `AbstractRelationalType`, `EncryptedContext`).
* `assets/js/`: the scripts' sources, built to `assets/build/`.

## Requirements

* PHP 8.3 or later
* WordPress 7.2 or later

The script's REST requests (searches, icon lists, action buttons, regions) go
through apiFetch (`wp-api-fetch`), a dependency of the script, so a screen left open past
its nonce's life renews the nonce and tries again instead of answering 403.

## License

GPL-2.0-or-later
