<?php
/**
 * A file sent with a public form: the upload type and the form around it.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Context;

use SugarCommerce\Fields\Form;
use SugarCommerce\Fields\Utils\Runtime;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/stubs/Assets.php';
require_once dirname( __DIR__ ) . '/stubs/Uploads.php';

/**
 * The file is handed to on_submit with its real type; a wrong type, too
 * big, or one the request did not carry is refused.
 */
final class FormUploadTest extends TestCase {

	/** @var string[] */
	private array $temp = [];

	protected function setUp(): void {
		unset( $GLOBALS['pf_nonce_ok'], $GLOBALS['fk_filters'][ Runtime::hook( 'upload_trusted' ) ] );
		$_POST  = [];
		$_FILES = [];
	}

	protected function tearDown(): void {
		unset( $GLOBALS['fk_filters'][ Runtime::hook( 'upload_trusted' ) ] );
		$_POST  = [];
		$_FILES = [];

		foreach ( $this->temp as $path ) {
			if ( is_file( $path ) ) {
				unlink( $path );
			}
		}
	}

	private function trust(): void {
		$GLOBALS['fk_filters'][ Runtime::hook( 'upload_trusted' ) ][] = static fn(): bool => true;
	}

	private function file( string $bytes ): string {
		$path         = (string) tempnam( sys_get_temp_dir(), 'fk-upload' );
		$this->temp[] = $path;

		file_put_contents( $path, $bytes );

		return $path;
	}

	private function entry( string $path, string $name, int $error = UPLOAD_ERR_OK ): array {
		return [
			'name'     => $name,
			'type'     => 'application/pdf',
			'tmp_name' => $path,
			'error'    => $error,
			'size'     => is_file( $path ) ? (int) filesize( $path ) : 0,
		];
	}

	private function form( ?callable $on_submit = null, array $field = [] ): Form {
		return new Form(
			'cert',
			[
				'number' => [
					'type' => 'text',
					'label' => 'Number',
					'required' => true,
				],
				'file'   => $field + [
					'type'     => 'upload',
					'label'    => 'Certificate',
					'required' => true,
					'accept'   => [ 'pdf', '.PNG', 'jpg' ],
					'max_size' => 1024,
				],
			],
			[ 'on_submit' => $on_submit ]
		);
	}

	private function post(): array {
		return [
			Form::field()    => 'cert',
			'cert'           => [ 'number' => 'EX-1' ],
			'_cert_nonce'    => 'nonce',
			'_cert_website'  => '',
		];
	}

	public function test_it_draws_a_file_box_and_posts_as_multipart_never_over_rest(): void {
		$html = $this->form()->render();

		$this->assertStringContainsString( 'enctype="multipart/form-data"', $html );
		$this->assertStringContainsString( 'name="cert[file]" required aria-required="true" type="file" accept=".pdf,.png,.jpg"', $html );
		$this->assertStringContainsString( 'required', $html );

		$registered = Form::register( 'cert_rest', [
			'file' => [
				'type' => 'upload',
				'label' => 'File',
			],
		], [ 'rest' => true ] );

		$this->assertStringNotContainsString( 'data-rest', $registered->render() );
	}

	public function test_a_good_file_reaches_on_submit_with_the_type_its_bytes_say(): void {
		$this->trust();

		$got  = null;
		$path = $this->file( "%PDF-1.7\nhello" );

		$result = $this->form(
			function ( array $values ) use ( &$got ) {
				$got = $values;
			}
		)->handle( $this->post(), [ 'file' => $this->entry( $path, 'my cert.pdf' ) ] );

		$this->assertTrue( $result['ok'], (string) $result['message'] );
		$this->assertSame( 'EX-1', $got['number'] );
		$this->assertSame( 'my-cert.pdf', $got['file']['name'] );
		$this->assertSame( $path, $got['file']['tmp_name'] );
		$this->assertSame( 'pdf', $got['file']['ext'] );
		$this->assertSame( 'application/pdf', $got['file']['type'] );
	}

	public function test_files_are_read_from_the_request_by_field(): void {
		$this->trust();

		$got  = null;
		$path = $this->file( "\x89PNG\r\n\x1a\nxx" );

		$_FILES = [
			'cert' => [
				'name'     => [ 'file' => 'scan.png' ],
				'type'     => [ 'file' => 'image/png' ],
				'tmp_name' => [ 'file' => $path ],
				'error'    => [ 'file' => UPLOAD_ERR_OK ],
				'size'     => [ 'file' => 10 ],
			],
		];

		$result = $this->form( function ( array $values ) use ( &$got ) {
$got = $values;
} )->handle( $this->post() );

		$this->assertTrue( $result['ok'] );
		$this->assertSame( 'png', $got['file']['ext'] );
	}

	public function test_a_file_that_is_not_what_it_says_is_refused(): void {
		$this->trust();

		$called = false;
		$path   = $this->file( '<?php echo 1;' );
		$result = $this->form( function () use ( &$called ) {
$called = true; } )
			->handle( $this->post(), [ 'file' => $this->entry( $path, 'cert.pdf' ) ] );

		$this->assertFalse( $result['ok'] );
		$this->assertFalse( $called );
		$this->assertSame( 'Certificate must be one of these types: PDF, PNG, JPG.', $result['errors']['file'] );
	}

	public function test_a_type_not_accepted_is_refused_even_when_real(): void {
		$this->trust();

		$path   = $this->file( "\x89PNG\r\n\x1a\nxx" );
		$result = $this->form( null, [ 'accept' => [ 'pdf' ] ] )->handle( $this->post(), [ 'file' => $this->entry( $path, 'scan.png' ) ] );

		$this->assertSame( 'Certificate must be one of these types: PDF.', $result['errors']['file'] );
	}

	public function test_too_big_is_refused(): void {
		$this->trust();

		$path   = $this->file( '%PDF' . str_repeat( 'x', 2048 ) );
		$result = $this->form()->handle( $this->post(), [ 'file' => $this->entry( $path, 'cert.pdf' ) ] );

		$this->assertStringStartsWith( 'Certificate must be ', $result['errors']['file'] );
		$this->assertStringEndsWith( ' or smaller.', $result['errors']['file'] );

		$result = $this->form()->handle( $this->post(), [ 'file' => $this->entry( '', 'cert.pdf', UPLOAD_ERR_INI_SIZE ) ] );

		$this->assertStringEndsWith( ' or smaller.', $result['errors']['file'] );
	}

	public function test_a_file_the_request_did_not_carry_is_refused(): void {
		$path   = $this->file( '%PDF-1.7' );
		$result = $this->form()->handle( $this->post(), [ 'file' => $this->entry( $path, 'cert.pdf' ) ] );

		$this->assertSame( 'Certificate could not be uploaded. Please try again.', $result['errors']['file'] );
	}

	public function test_no_file_is_required_like_any_field(): void {
		$result = $this->form()->handle( $this->post(), [ 'file' => $this->entry( '', '', UPLOAD_ERR_NO_FILE ) ] );

		$this->assertSame( 'Certificate is required.', $result['errors']['file'] );

		$result = $this->form()->handle( $this->post(), [] );

		$this->assertSame( 'Certificate is required.', $result['errors']['file'] );
	}
}
