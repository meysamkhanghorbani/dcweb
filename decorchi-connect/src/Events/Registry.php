<?php
namespace Decorchi\Connect\Events;

defined( 'ABSPATH' ) || exit;

/** Event catalogue: label, default template (editable in settings) and available placeholders. */
class Registry {

	public static function events() {
		$order = '{order_number} {total} {customer} {customer_type} {phone} {email} {payment} {status} {items} {note} {url}';
		return array(
			'order_new'        => array( 'label' => __( 'New order', 'decorchi-connect' ), 'on' => true, 'vars' => $order, 'tpl' => "🛒 <b>سفارش جدید #{order_number}</b>\nمبلغ: {total}\nمشتری: {customer} ({customer_type})\nتلفن: {phone}\nپرداخت: {payment}\n\n{items}\n{note}\n{url}" ),
			'order_paid'       => array( 'label' => __( 'Payment completed', 'decorchi-connect' ), 'on' => false, 'vars' => $order, 'tpl' => "💳 <b>پرداخت موفق #{order_number}</b>\nمبلغ: {total}\nمشتری: {customer}\n{url}" ),
			'order_status'     => array( 'label' => __( 'Order status changed (selected statuses)', 'decorchi-connect' ), 'on' => true, 'vars' => $order, 'tpl' => "📦 سفارش #{order_number} → <b>{status}</b>\nمشتری: {customer}\n{url}" ),
			'order_failed'     => array( 'label' => __( 'Payment failed', 'decorchi-connect' ), 'on' => true, 'vars' => $order, 'tpl' => "⚠️ <b>پرداخت ناموفق #{order_number}</b>\nمبلغ: {total}\nمشتری: {customer} {phone}\n{url}" ),
			'order_cancelled'  => array( 'label' => __( 'Order cancelled', 'decorchi-connect' ), 'on' => true, 'vars' => $order, 'tpl' => "❌ سفارش #{order_number} لغو شد\nمشتری: {customer}\n{url}" ),
			'refund_new'       => array( 'label' => __( 'Refund', 'decorchi-connect' ), 'on' => true, 'vars' => '{order_number} {refund_amount} {reason} {customer} {total} {url}', 'tpl' => "↩️ <b>برگشت وجه سفارش #{order_number}</b>\nمبلغ برگشتی: {refund_amount}\nدلیل: {reason}\n{url}" ),
			'user_new'         => array( 'label' => __( 'New registration', 'decorchi-connect' ), 'on' => true, 'vars' => '{name} {email} {phone} {company} {type} {url}', 'tpl' => "👤 <b>ثبت‌نام جدید</b>\n{name}\n{email}\nنوع: {type}\n{url}" ),
			'partner_request'  => array( 'label' => __( 'Partner request', 'decorchi-connect' ), 'on' => true, 'vars' => '{name} {email} {phone} {company} {business} {url}', 'tpl' => "🤝 <b>درخواست همکاری</b>\nشرکت: {company}\nنام: {name}\nتلفن: {phone}\nنوع کسب‌وکار: {business}\nبررسی: {url}" ),
			'partner_approved' => array( 'label' => __( 'Partner approved', 'decorchi-connect' ), 'on' => false, 'vars' => '{name} {company} {url}', 'tpl' => "✅ همکار تأیید شد: {company} ({name})" ),
			'review_new'       => array( 'label' => __( 'New product review', 'decorchi-connect' ), 'on' => true, 'vars' => '{product} {rating} {author} {content} {approved} {url}', 'tpl' => "⭐️ <b>نظر جدید</b> روی {product}\nامتیاز: {rating}\n{author}: {content}\nوضعیت: {approved}\n{url}" ),
			'request_new'      => array( 'label' => __( 'Order / quote request', 'decorchi-connect' ), 'on' => true, 'vars' => '{name} {phone} {email} {type} {product} {quantity} {message} {url}', 'tpl' => "📝 <b>درخواست سفارش/استعلام</b>\nنوع: {type}\nنام: {name}\nتلفن: {phone}\nمحصول: {product}\nتعداد: {quantity}\n{message}\n{url}" ),
			'low_stock'        => array( 'label' => __( 'Low stock', 'decorchi-connect' ), 'on' => true, 'vars' => '{product} {stock} {url}', 'tpl' => "📉 موجودی کم: <b>{product}</b>\nباقی‌مانده: {stock}\n{url}" ),
			'daily_report'     => array( 'label' => __( 'Daily report', 'decorchi-connect' ), 'on' => false, 'vars' => '{date} {orders} {revenue} {new_customers} {requests} {pending_partners}', 'tpl' => "📊 <b>گزارش روزانه {date}</b>\nسفارش‌ها: {orders}\nفروش: {revenue}\nثبت‌نام جدید: {new_customers}\nدرخواست‌ها: {requests}\nهمکار در انتظار: {pending_partners}" ),
		);
	}

	/** Customer-facing default templates by order status. */
	public static function customer_defaults() {
		return array(
			'processing' => "✅ سفارش شما #{order_number} ثبت شد و در حال پردازش است.\nمبلغ: {total}\n{url}",
			'completed'  => "📦 سفارش #{order_number} تکمیل شد. ممنون از خرید شما.\n{url}",
			'cancelled'  => "سفارش #{order_number} لغو شد. برای راهنمایی با ما در تماس باشید.",
			'refunded'   => "برگشت وجه سفارش #{order_number} انجام شد.",
		);
	}

	public static function channel_default() {
		return "🆕 <b>{product}</b>\n{excerpt}\nقیمت: {price}\n{url}";
	}
}
