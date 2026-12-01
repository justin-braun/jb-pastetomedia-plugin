/**
 * JB Paste to Media: Media Library integration.
 *
 * Pasting an image works wherever a file can be dropped: the Media Library grid, the
 * Add Media File screen and the "Add media" popup. The file is handed to WordPress's own
 * uploader, so progress, errors and selection behave as they do for any other upload.
 */
( function ( window, document, wp, jbptm ) {
	'use strict';

	if ( ! jbptm ) {
		return;
	}

	// Extra POST fields read by the server, keyed by the names jbptm.process() uses.
	var PARAMS = {
		jbptm_paste: 'jbptm_paste',
		alt_text: 'jbptm_alt',
		title: 'jbptm_title',
		caption: 'jbptm_caption',
		description: 'jbptm_description'
	};

	var windows = []; // wp.media.view.UploaderWindow instances on this page.
	var queue = Promise.resolve();

	// Remember each media frame's uploader as it is created.
	var proto = wp && wp.media && wp.media.view && wp.media.view.UploaderWindow && wp.media.view.UploaderWindow.prototype;
	if ( proto ) {
		var ready = proto.ready;
		proto.ready = function () {
			if ( windows.indexOf( this ) === -1 ) {
				windows.push( this );
			}
			return ready.apply( this, arguments );
		};
	}

	function isVisible( el ) {
		return !! ( el && el.isConnected && el.getClientRects().length );
	}

	/** The plupload instance that should receive a paste right now, or null. */
	function findUploader() {
		var modals = Array.prototype.filter.call( document.querySelectorAll( '.media-modal' ), isVisible );
		var modal = modals[ modals.length - 1 ]; // The one on top.

		for ( var i = windows.length - 1; i >= 0; i-- ) {
			var view = windows[ i ];
			var frame = view.controller;
			var up = view.uploader && view.uploader.uploader;
			if ( ! up || ! frame ) {
				continue;
			}
			// With a popup open, only that popup's uploader counts. Otherwise only a
			// frame embedded in the page (the Media Library grid).
			var match = modal
				? !! ( frame.modal && frame.modal.el.contains( modal ) )
				: ! frame.modal && isVisible( frame.el );
			if ( match ) {
				return up;
			}
		}

		// Add Media File screen, unless switched to the single-file browser uploader.
		if ( ! modal && document.body.classList.contains( 'media-new-php' ) && window.uploader && window.uploader.addFile ) {
			return document.querySelector( '.media-upload-form.html-uploader' ) ? null : window.uploader;
		}
		return null;
	}

	/** Send each pasted file's name and text along with that file only. */
	function prepare( up ) {
		if ( up.jbptmBound ) {
			return;
		}
		up.jbptmBound = true;
		up.bind( 'BeforeUpload', function ( uploader, file ) {
			var params = uploader.settings.multipart_params;
			var source = file.getNative && file.getNative();
			var meta = source && source.jbptmMeta;
			Object.keys( PARAMS ).forEach( function ( k ) {
				delete params[ PARAMS[ k ] ];
				if ( meta && meta[ k ] ) {
					params[ PARAMS[ k ] ] = meta[ k ];
				}
			} );
		} );
	}

	function onPaste( event ) {
		var target = event.target;
		if ( target && target.closest && target.closest( '.jbptm-overlay' ) ) {
			return;
		}
		if ( ! jbptm.isImagePaste( event.clipboardData ) ) {
			return;
		}
		var up = findUploader();
		if ( ! up ) {
			return;
		}
		// Keep editor paste handlers from also acting on this image.
		event.preventDefault();
		event.stopPropagation();

		// Process one at a time so review dialogs appear one after another.
		jbptm.imageFiles( event.clipboardData ).forEach( function ( file ) {
			queue = queue.then( function () {
				return jbptm.process( file ).then( function ( result ) {
					if ( ! result ) {
						return;
					}
					prepare( up );
					result.file.jbptmMeta = result.meta;
					up.addFile( result.file );
				} );
			} ).catch( function () {
				// eslint-disable-next-line no-alert
				window.alert( jbptm.__( 'Paste upload failed.', 'jb-paste-to-media' ) );
			} );
		} );
	}

	// Capture on window so this runs before any document-level paste handler.
	window.addEventListener( 'paste', onPaste, true );
} )( window, document, window.wp, window.jbptm );
