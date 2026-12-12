<?php
namespace Decorchi\Connect\Events;

use Decorchi\Connect\Format;
use Decorchi\Connect\Queue;
use Decorchi\Connect\Settings;
use Decorchi\Connect\Linking;

defined( 'ABSPATH' ) || exit;

/** Hooks WooCommerce / WordPress / Decorchi events and sends the configured messages. */
class Listeners {

	public static function init() {
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'order_status' ), 20, 4 );
		add_action( 'woocommerce_payment_complete', array( __CLASS__, 'order_paid' ), 20 );
		add_action( 'woocommerce_order_refunded', array( __CLASS__, 'refund' ), 20, 2 );
		add_action( 'woocommerce_created_customer', array( __CLASS__, 'user_new' ), 30 );
		add_action( 'dccore_partner_requested', array( __CLASS__, 'partner_requested' ) );
		add_action( 'dccore_partner_approved', array( __CLASS__, 'partner_approved' ) );
		add_action( 'comment_post', array( __CLASS__, 'review' ), 20, 3 );
		add_action( 'dcc_request_created', array( __CLASS__, 'request' ) );
		add_action( 'woocommerce_low_stock', array( __CLASS__, 'low_stock' ) );
		add_action( 'woocommerce_no_stock', array( __CLASS__, 'low_stock' ) );
		add_action( 'dccore_new_product_notice', array( __CLASS__, 'new_product' ), 10, 2 );
	}

	/** Render and send an admin event. */
	public static function fire( $event, array $ctx ) {
		$ev = Settings::get( 'events' );
		if ( empty( $ev[ $event ]['on'] ) ) {
			return;
		}
		$ids = Queue::targets( $event );
		if ( ! $ids ) {
			return;
		}
		$tpl = isset( $ev[ $event ]['tpl'] ) && '' !== $ev[ $event ]['tpl'] ? $ev[ $event ]['tpl'] : Registry::events()[ $event ]['tpl'];
		Queue::dispatch( $event, $ids, Format::render( $tpl, $ctx ) );
	}

	public static function order_status( $order_id, $from, $to, $order ) {
		if ( ! $order ) {
			return;
		}
		$ctx = Format::order( $order );

		// New order: first time the order reaches a "real" status (avoids noise from abandoned pending orders).
		if ( in_array( $to, array( 'on-hold', 'processing', 'completed' ), true ) && ! $order->get_meta( '_dcc_new' ) ) {
			$order->update_meta_data( '_dcc_new', 1 );
			$order->save_meta_data();
			self::fire( 'order_new', $ctx );
		}
		if ( 'failed' === $to ) {
			self::fire( 'order_failed', $ctx );
		} elseif ( 'cancelled' === $to ) {
			self::fire( 'order_cancelled', $ctx );
		}
		$ev = Settings::get( 'events' );
		if ( isset( $ev['order_status']['statuses'] ) && in_array( $to, (array) $ev['order_status']['statuses'], true ) && ! in_array( $to, array( 'failed', 'cancelled' ), true ) ) {
			self::fire( 'order_status', $ctx );
		}

		// Customer message (only if the buyer linked their messenger account).
		$cust = Settings::get( 'cust' );
		if ( Settings::get( 'link_enabled' ) && ! empty( $cust[ $to ]['on'] ) && ! empty( $cust[ $to ]['tpl'] ) && $order->get_customer_id() ) {
			$chat = Linking::chat_for( $order->get_customer_id(), 'orders' );
			if ( $chat ) {
				$c2        = $ctx;
				$c2['url'] = $order->get_view_order_url();
				Queue::dispatch( 'customer_order', array( $chat ), Format::render( $cust[ $to ]['tpl'], $c2 ) );
			}
		}
	}

	public static function order_paid( $order_id ) {
		$o = wc_get_order( $order_id );
		if ( $o ) {
			self::fire( 'order_paid', Format::order( $o ) );
		}
	}

	public static function refund( $order_id, $refund_id ) {
		$o = wc_get_order( $order_id );
		$r = wc_get_order( $refund_id );
		if ( ! $o || ! $r ) {
			return;
		}
		$ctx                  = Format::order( $o );
		$ctx['refund_amount'] = Format::money( $r->get_amount(), $o->get_currency() );
		$ctx['reason']        = $r->get_reason() ? $r->get_reason() : '-';
		self::fire( 'refund_new', $ctx );
	}

	private static function user_ctx( $uid ) {
		$u = get_userdata( $uid );
		if ( ! $u ) {
			return array();
		}
		$type = in_array( 'dc_partner_pending', (array) $u->roles, true ) ? __( 'Partner (pending)', 'decorchi-connect' ) : ( in_array( 'dc_partner', (array) $u->roles, true ) ? __( 'Partner', 'decorchi-connect' ) : __( 'Customer', 'decorchi-connect' ) );
		return array(
			'name'     => $u->display_name,
			'email'    => $u->user_email,
			'phone'    => (string) get_user_meta( $uid, 'dc_phone', true ),
			'company'  => (string) get_user_meta( $uid, 'dc_company_name', true ),
			'business' => (string) get_user_meta( $uid, 'dc_business', true ),
			'type'     => $type,
			'url'      => get_edit_user_link( $uid ),
		);
	}

	public static function user_new( $uid ) {
		self::fire( 'user_new', self::user_ctx( $uid ) );
	}

	public static function partner_requested( $uid ) {
		$ctx        = self::user_ctx( $uid );
		$ctx['url'] = admin_url( 'admin.php?page=decorchi-partners' );
		self::fire( 'partner_request', $ctx );
	}

	public static function partner_approved( $uid ) {
		self::fire( 'partner_approved', self::user_ctx( $uid ) );
	}

	public static function review( $comment_id, $approved, $data ) {
		$c = get_comment( $comment_id );
		if ( ! $c || 'review' !== $c->comment_type ) {
			return;
		}
		$rating = (int) get_comment_meta( $comment_id, 'rating', true );
		self::fire(
			'review_new',
			array(
				'product'  => get_the_title( $c->comment_post_ID ),
				'rating'   => $rating ? str_repeat( '★', $rating ) . str_repeat( '☆', max( 0, 5 - $rating ) ) : '-',
				'author'   => $c->comment_author,
				'content'  => mb_substr( wp_strip_all_tags( $c->comment_content ), 0, 400 ),
				'approved' => 1 === (int) $approved ? __( 'Published', 'decorchi-connect' ) : __( 'Waiting for moderation', 'decorchi-connect' ),
				'url'      => admin_url( 'comment.php?action=editcomment&c=' . $comment_id ),
			)
		);
	}

	public static function request( $post_id ) {
		self::fire( 'request_new', \Decorchi\Connect\Requests::context( $post_id ) );
	}

	public static function low_stock( $product ) {
		self::fire(
			'low_stock',
			array(
				'product' => $product->get_name(),
				'stock'   => (string) wc_stock_amount( $product->get_stock_quantity() ),
				'url'     => get_edit_post_link( $product->get_id(), 'raw' ),
			)
		);
	}

	/** New product: post to the channel and message linked customers who opted in. */
	public static function new_product( $notice_id, $post ) {
		$p = wc_get_product( $post->ID );
		if ( ! $p ) {
			return;
		}
		$ctx = array(
			'product' => $p->get_name(),
			'excerpt' => mb_substr( wp_strip_all_tags( $p->get_short_description() ), 0, 200 ),
			'price'   => $p->get_price() !== '' ? Format::money( $p->get_price() ) : '',
			'url'     => get_permalink( $post->ID ),
		);
		$text = Format::render( Settings::get( 'channel_tpl' ), $ctx );
		if ( Settings::get( 'channel_on' ) && Settings::get( 'channel_chat' ) ) {
			Queue::dispatch( 'channel_new_product', array( Settings::get( 'channel_chat' ) ), $text );
		}
		if ( Settings::get( 'link_enabled' ) && Settings::get( 'notify_linked_new' ) ) {
			$chats = Linking::opted_in_chats( 'new' );
			if ( $chats ) {
				Queue::dispatch( 'customer_new_product', $chats, $text );
			}
		}
	}
}
