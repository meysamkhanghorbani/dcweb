<?php
namespace Decorchi\Core\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Workshop order statuses: Pre-order, In production, Packing, Ready.
 * Registered as normal WooCommerce statuses, so they appear in lists, filters, bulk actions, the panel,
 * and (with Decorchi Connect) can send customer/admin messages.
 */
class Statuses {

	/** slug => [label, color] */
	public static function all() {
		return array(
			'preorder'      => array( __( 'Pre-order', 'decorchi-core' ), '#8C979B' ),
			'in-production' => array( __( 'In production', 'decorchi-core' ), '#0B6B47' ),
			'packing'       => array( __( 'Preparing and packing', 'decorchi-core' ), '#B7791F' ),
			'ready'         => array( __( 'Ready', 'decorchi-core' ), '#30C898' ),
		);
	}

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_filter( 'wc_order_statuses', array( __CLASS__, 'add' ) );
		add_filter( 'woocommerce_order_is_paid_statuses', array( __CLASS__, 'paid' ) );
		add_filter( 'bulk_actions-edit-shop_order', array( __CLASS__, 'bulk' ) );
		add_filter( 'bulk_actions-woocommerce_page_wc-orders', array( __CLASS__, 'bulk' ) );
		add_action( 'admin_head', array( __CLASS__, 'css' ) );
	}

	public static function register() {
		foreach ( self::all() as $slug => $d ) {
			register_post_status(
				'wc-' . $slug,
				array(
					'label'                     => $d[0],
					'public'                    => false,
					'exclude_from_search'       => false,
					'show_in_admin_all_list'    => true,
					'show_in_admin_status_list' => true,
					/* translators: %s: number of orders */
					'label_count'               => _n_noop( $d[0] . ' <span class="count">(%s)</span>', $d[0] . ' <span class="count">(%s)</span>', 'decorchi-core' ),
				)
			);
		}
	}

	/** Insert the new statuses after "Processing" so the list reads like the workshop flow. */
	public static function add( $statuses ) {
		$out = array();
		foreach ( $statuses as $k => $l ) {
			$out[ $k ] = $l;
			if ( 'wc-processing' === $k ) {
				foreach ( self::all() as $slug => $d ) {
					$out[ 'wc-' . $slug ] = $d[0];
				}
			}
		}
		foreach ( self::all() as $slug => $d ) {
			if ( ! isset( $out[ 'wc-' . $slug ] ) ) {
				$out[ 'wc-' . $slug ] = $d[0];
			}
		}
		return $out;
	}

	/** Production steps count as paid (stock and reports behave like Processing). Pre-order does not. */
	public static function paid( $statuses ) {
		return array_merge( $statuses, array( 'in-production', 'packing', 'ready' ) );
	}

	public static function bulk( $actions ) {
		foreach ( self::all() as $slug => $d ) {
			/* translators: %s: status name */
			$actions[ 'mark_' . $slug ] = sprintf( __( 'Change status to %s', 'decorchi-core' ), $d[0] );
		}
		return $actions;
	}

	public static function css() {
		$css = '';
		foreach ( self::all() as $slug => $d ) {
			$css .= '.order-status.status-' . $slug . '{background:' . $d[1] . ';color:#fff}';
		}
		echo '<style>' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput -- static values.
	}
}
