<?php
/**
 * Routes pasted uploads into the configured uploads subfolder.
 *
 * @package JB_Paste_To_Media
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles uploads flagged as pasted: editor pastes use the core REST media endpoint,
 * Media Library pastes use WordPress's own uploader (async-upload.php).
 */
class JBPTM_Upload {

	/**
	 * Rendered subfolder for the current request, or null.
	 *
	 * @var string|null
	 */
	private static $subdir = null;

	/**
	 * Title and text for the Media Library paste being uploaded, or null.
	 *
	 * @var array|null
	 */
	private static $meta = null;

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_filter( 'rest_request_before_callbacks', array( __CLASS__, 'before' ), 10, 3 );
		add_filter( 'rest_request_after_callbacks', array( __CLASS__, 'after' ), 10, 3 );
		add_filter( 'wp_handle_upload_prefilter', array( __CLASS__, 'media_before' ) );
		add_filter( 'wp_insert_attachment_data', array( __CLASS__, 'media_text' ) );
		add_action( 'add_attachment', array( __CLASS__, 'media_after' ) );
	}

	/**
	 * Is this a pasted upload to POST /wp/v2/media?
	 *
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	private static function is_paste_upload( $request ) {
		return $request instanceof WP_REST_Request
			&& 'POST' === $request->get_method()
			&& '/wp/v2/media' === untrailingslashit( $request->get_route() )
			&& $request->get_param( 'jbptm_paste' )
			&& current_user_can( 'upload_files' );
	}

	/**
	 * Install the upload_dir filter before core handles the upload.
	 *
	 * @param mixed           $response Response (passed through).
	 * @param array           $handler  Route handler.
	 * @param WP_REST_Request $request  Request.
	 * @return mixed
	 */
	public static function before( $response, $handler, $request ) {
		if ( self::is_paste_upload( $request ) ) {
			self::use_folder( absint( $request->get_param( 'post' ) ) );
		}
		return $response;
	}

	/**
	 * Remove the filter once the request is done.
	 *
	 * @param mixed $response Response (passed through).
	 * @return mixed
	 */
	public static function after( $response ) {
		self::reset_folder();
		return $response;
	}

	/**
	 * Pick up a Media Library paste just before core stores the file.
	 *
	 * Core has already verified the upload nonce by the time this filter runs.
	 *
	 * @param array $file Entry from $_FILES (passed through).
	 * @return array
	 */
	public static function media_before( $file ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || empty( $_POST['jbptm_paste'] ) || ! current_user_can( 'upload_files' ) ) {
			return $file;
		}
		self::$meta = array();
		foreach ( array( 'title', 'alt', 'caption', 'description' ) as $key ) {
			self::$meta[ $key ] = isset( $_POST[ 'jbptm_' . $key ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ 'jbptm_' . $key ] ) ) : '';
		}
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		self::use_folder( $post_id && current_user_can( 'edit_post', $post_id ) ? $post_id : 0 );
		return $file;
	}

	/**
	 * Apply the title, caption and description before the attachment is saved.
	 *
	 * @param array $data Slashed attachment post data.
	 * @return array
	 */
	public static function media_text( $data ) {
		if ( null === self::$meta ) {
			return $data;
		}
		$fields = array(
			'title'       => 'post_title',
			'caption'     => 'post_excerpt',
			'description' => 'post_content',
		);
		foreach ( $fields as $key => $column ) {
			if ( '' !== self::$meta[ $key ] ) {
				$data[ $column ] = wp_slash( self::$meta[ $key ] );
			}
		}
		return $data;
	}

	/**
	 * Save the alt text and finish the Media Library paste.
	 *
	 * @param int $attachment_id New attachment.
	 */
	public static function media_after( $attachment_id ) {
		if ( null === self::$meta ) {
			return;
		}
		if ( '' !== self::$meta['alt'] ) {
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', wp_slash( self::$meta['alt'] ) );
		}
		self::$meta = null;
		self::reset_folder();
	}

	/**
	 * Send the current upload to the configured subfolder, if one is set.
	 *
	 * @param int $post_id Post the upload is attached to, if any.
	 */
	private static function use_folder( $post_id ) {
		$settings = JBPTM_Settings::get();
		$type     = 'image';
		$template = isset( $settings[ $type ]['folder'] ) ? $settings[ $type ]['folder'] : '';
		if ( '' === $template ) {
			return;
		}
		$folder = JBPTM_Settings::sanitize_folder( self::render( $template, $post_id ) );
		if ( '' !== $folder ) {
			self::$subdir = '/' . $folder;
			add_filter( 'upload_dir', array( __CLASS__, 'upload_dir' ), 20 );
		}
	}

	/**
	 * Go back to the normal upload folder.
	 */
	private static function reset_folder() {
		if ( null !== self::$subdir ) {
			remove_filter( 'upload_dir', array( __CLASS__, 'upload_dir' ), 20 );
			self::$subdir = null;
		}
	}

	/**
	 * Point uploads at the configured subfolder.
	 *
	 * @param array $dirs Upload dir data.
	 * @return array
	 */
	public static function upload_dir( $dirs ) {
		if ( null === self::$subdir ) {
			return $dirs;
		}
		$dirs['subdir'] = self::$subdir;
		$dirs['path']   = $dirs['basedir'] . self::$subdir;
		$dirs['url']    = $dirs['baseurl'] . self::$subdir;
		return $dirs;
	}

	/**
	 * Resolve tokens on the server (the folder is never taken from the client).
	 *
	 * @param string $template Template.
	 * @param int    $post_id  Post the upload is attached to, if any.
	 * @return string
	 */
	public static function render( $template, $post_id = 0 ) {
		$post = $post_id ? get_post( $post_id ) : null;
		$user = wp_get_current_user();
		$now  = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- local time wanted for folder names.
		$slug = '';
		if ( $post ) {
			$slug = $post->post_name ? $post->post_name : sanitize_title( $post->post_title );
		}

		$map = array(
			'{post_id}'    => $post ? (string) $post->ID : '',
			'{post_title}' => $post ? sanitize_title( $post->post_title ) : '',
			'{post_slug}'  => $slug,
			'{post_type}'  => $post ? $post->post_type : '',
			'{user}'       => $user && $user->exists() ? sanitize_title( $user->user_login ) : '',
			'{site}'       => sanitize_title( get_bloginfo( 'name' ) ),
			'{date}'       => gmdate( 'Y-m-d', $now ),
			'{time}'       => gmdate( 'His', $now ),
			'{year}'       => gmdate( 'Y', $now ),
			'{month}'      => gmdate( 'm', $now ),
			'{day}'        => gmdate( 'd', $now ),
			'{rand}'       => strtolower( wp_generate_password( 6, false ) ),
		);
		return strtr( $template, $map );
	}
}
