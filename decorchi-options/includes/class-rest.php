<?php
/**
 * REST: live price preview and logo upload.
 *
 * @package DecorchiOptions
 */

defined( 'ABSPATH' ) || exit;

class Decorchi_Options_Rest {

	const NS = 'decorchi-options/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		register_rest_route(
			self::NS,
			'/price',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'price' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'product_id'   => array( 'required' => true, 'sanitize_callback' => 'absint' ),
					'variation_id' => array( 'sanitize_callback' => 'absint' ),
					'qty'          => array( 'sanitize_callback' => 'absint' ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/upload',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'upload' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public static function price( WP_REST_Request $req ) {
		$pid     = (int) $req['product_id'];
		$product = wc_get_product( $pid );
		if ( ! $product || 'publish' !== get_post_status( $pid ) ) {
			return new WP_Error( 'dcopt_product', __( 'Product not found.', 'decorchi-options' ), array( 'status' => 404 ) );
		}
		$merged = Decorchi_Options_Config::merged_for_product( $pid );
		$units  = max( 1, (int) $req['qty'] );
		$raw    = $req->get_param( 'dcopt' );
		list( $selection, $errors ) = Decorchi_Options_Calculator::normalize( $merged, is_array( $raw ) ? $raw : array() );
		$qty_err = Decorchi_Options_Calculator::validate_qty( $units, $merged['qty'] );
		if ( $qty_err ) {
			$errors[] = $qty_err;
		}
		$base = Decorchi_Options_Cart::base_price( $pid, (int) $req['variation_id'], $units );
		$c    = Decorchi_Options_Calculator::calculate( $merged, $base, $units, $selection );

		$fmt = function ( $n ) { return wc_price( $n ); };
		$out = array(
			'ok'         => empty( $errors ),
			'errors'     => $errors,
			'units'      => $c['units'],
			'cartons'    => $c['cartons'],
			'tier_index' => $c['tier_index'],
			'unit_price' => $fmt( $c['unit_price'] ),
			'subtotal'   => $fmt( $c['subtotal'] ),
			'total'      => $fmt( $c['total'] ),
			'adjust'     => array(),
			'fees'       => array(),
			'next'       => null,
		);
		foreach ( $c['adjust'] as $a ) {
			$out['adjust'][] = array( 'label' => $a['label'], 'html' => '+' . $fmt( $a['per_unit'] ) );
		}
		foreach ( $c['fees'] as $f ) {
			$out['fees'][] = array( 'label' => $f['label'], 'html' => $fmt( $f['amount'] ) );
		}
		if ( $c['next'] ) {
			$span          = max( 1, $c['next']['min'] - $c['next']['from'] );
			$done          = max( 0, $c['next']['min'] - $c['next']['remaining'] - $c['next']['from'] );
			$out['next']   = array(
				'remaining' => $c['next']['remaining'],
				'basis'     => $c['next']['basis'],
				'price'     => $fmt( $c['next']['unit_price'] ),
				'progress'  => (int) min( 100, round( $done / $span * 100 ) ),
			);
		}
		return rest_ensure_response( $out );
	}

	private static function rate_limited() {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'x';
		$key = 'dcopt_rl_' . md5( $ip );
		$n   = (int) get_transient( $key );
		if ( $n >= 20 ) {
			return true;
		}
		set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );
		return false;
	}

	public static function upload( WP_REST_Request $req ) {
		if ( ! wp_verify_nonce( (string) $req->get_header( 'x_dcopt_nonce' ), 'dcopt_upload' ) ) {
			return new WP_Error( 'dcopt_nonce', __( 'Session expired. Reload the page and try again.', 'decorchi-options' ), array( 'status' => 403 ) );
		}
		if ( self::rate_limited() ) {
			return new WP_Error( 'dcopt_rate', __( 'Too many uploads. Please wait a few minutes.', 'decorchi-options' ), array( 'status' => 429 ) );
		}
		$files = $req->get_file_params();
		if ( empty( $files['file'] ) || ! empty( $files['file']['error'] ) ) {
			return new WP_Error( 'dcopt_file', __( 'No file received.', 'decorchi-options' ), array( 'status' => 400 ) );
		}
		$max = (int) apply_filters( 'dcopt_upload_max_bytes', 8 * MB_IN_BYTES );
		if ( $files['file']['size'] > $max ) {
			return new WP_Error( 'dcopt_size', __( 'File is too large.', 'decorchi-options' ), array( 'status' => 413 ) );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$mimes = apply_filters( 'dcopt_upload_mimes', array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf' ) );
		$dir_filter = function ( $dirs ) {
			$sub           = '/decorchi-options/' . gmdate( 'Y-m' );
			$dirs['subdir'] = $sub;
			$dirs['path']   = $dirs['basedir'] . $sub;
			$dirs['url']    = $dirs['baseurl'] . $sub;
			return $dirs;
		};
		$name_filter = function () {
			return strtolower( wp_generate_password( 20, false ) ) . '-logo';
		};
		add_filter( 'upload_dir', $dir_filter );
		$handled = wp_handle_upload(
			$files['file'],
			array(
				'test_form'                => false,
				'mimes'                    => $mimes,
				'unique_filename_callback' => function ( $dir, $name, $ext ) use ( $name_filter ) {
					return $name_filter() . $ext;
				},
			)
		);
		remove_filter( 'upload_dir', $dir_filter );
		if ( isset( $handled['error'] ) ) {
			return new WP_Error( 'dcopt_type', __( 'Unsupported file type. Use PNG, JPG, WebP or PDF.', 'decorchi-options' ), array( 'status' => 415 ) );
		}
		self::protect_dir( dirname( $handled['file'] ) );
		$token = wp_generate_password( 24, false );
		$name  = sanitize_file_name( $files['file']['name'] );
		set_transient( 'dcopt_up_' . $token, array( 'name' => $name, 'url' => $handled['url'], 'path' => $handled['file'] ), DAY_IN_SECONDS );
		return rest_ensure_response( array( 'token' => $token, 'name' => $name ) );
	}

	/** Block script execution and listing in the upload folder. */
	private static function protect_dir( $dir ) {
		$root = trailingslashit( dirname( $dir ) );
		foreach ( array( $root, trailingslashit( $dir ) ) as $d ) {
			if ( ! file_exists( $d . 'index.php' ) ) {
				file_put_contents( $d . 'index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			}
		}
		if ( ! file_exists( $root . '.htaccess' ) ) {
			file_put_contents( $root . '.htaccess', "Options -Indexes\n<FilesMatch \"\\.(php|phtml|php[0-9]|phar|pl|py|cgi|sh)$\">\nRequire all denied\n</FilesMatch>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}
}
