/**
 * A file uploaded to the media library as WordPress's own window uploads
 * one: the same address, the same nonce, the same limits, all of which
 * `wp_enqueue_media()` puts on the page.
 */

/**
 * What WordPress's uploader is set up with.
 *
 * @return {Object|null} Its defaults, or null where it is not on the page.
 */
function defaults() {
	const set = window._wpPluploadSettings?.defaults;

	return set?.url && set.multipart_params ? set : null;
}

/**
 * Whether files can be uploaded from this page.
 *
 * @return {boolean} Whether they can.
 */
export function canUpload() {
	return !! defaults();
}

/**
 * Whether a file is larger than the site allows, known before sending it.
 *
 * @param {File} file The file.
 * @return {boolean} Whether it is.
 */
export function tooLarge( file ) {
	const most = parseInt( defaults()?.filters?.max_file_size || '0', 10 );

	return most > 0 && file.size > most;
}

/**
 * Upload a file.
 *
 * @param {File}     file   The file.
 * @param {Object}   params What else the request carries.
 * @param {Function} says   Called with how much of it is there, in percent.
 * @return {Promise<Object>} The attachment, as the media library describes it.
 */
export function upload( file, params, says ) {
	return new Promise( function ( resolve, reject ) {
		const set = defaults();
		const body = new window.FormData();
		const request = new window.XMLHttpRequest();

		Object.entries( {
			name: file.name,
			...set.multipart_params,
			...params,
		} ).forEach( ( [ key, value ] ) => body.append( key, value ) );

		body.append( set.file_data_name || 'async-upload', file, file.name );

		request.upload.addEventListener( 'progress', function ( event ) {
			if ( event.lengthComputable ) {
				says( Math.floor( ( event.loaded / event.total ) * 100 ) );
			}
		} );

		request.addEventListener( 'load', function () {
			let answer = null;

			try {
				answer = JSON.parse( request.responseText );
			} catch {
				// A server that refused it before WordPress was asked.
			}

			if ( answer?.success && answer.data?.url ) {
				resolve( answer.data );
			} else {
				reject( new Error( answer?.data?.message || '' ) );
			}
		} );

		request.addEventListener( 'error', () => reject( new Error( '' ) ) );
		request.open( 'POST', set.url );
		request.send( body );
	} );
}
