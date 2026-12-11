<?php
defined( 'ABSPATH' ) || exit;
get_header();
$woo  = class_exists( 'WooCommerce' );
$shop = $woo ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$coop = decorchi_page_url( 'partners', $woo ? wc_get_page_permalink( 'myaccount' ) : wp_login_url() );
$req  = decorchi_page_url( 'request', $shop );
$a    = DECORCHI_URI . '/assets/img/art/';
$arr  = '<i class="at-go" aria-hidden="true">←</i>';
$cats = $woo ? get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'number' => 5, 'hide_empty' => true ) ) : array();
?>
<main id="primary" class="at">
<section class="at-hero">
	<div class="at-hero__head">
		<h1><?php echo esc_html( decorchi_opt( 'hero_title' ) ?: 'دکوری که با برش لیزر' ); ?> <span class="at-ring">جان می‌گیرد</span></h1>
		<div><p><?php echo esc_html( decorchi_opt( 'hero_text' ) ?: 'از کارگاه ملارد تا خانه، کافه و هدیهٔ سازمانی؛ تکی، عمده و با لوگوی شما.' ); ?></p>
		<a class="at-btn" href="<?php echo esc_url( $shop ); ?>">دیدن محصولات<?php echo $arr; ?></a></div>
	</div>
	<div class="at-bento">
		<a class="at-tile at-tile--big" href="<?php echo esc_url( $shop ); ?>"><img src="<?php echo esc_url( $a . 'lamp-lattice.svg' ); ?>" alt="">
			<div class="at-chip"><b>برش لیزر</b><span>CNC</span><span>لوگو</span><span>سفارشی</span></div></a>
		<a class="at-tile at-tile--tall at-t2" href="<?php echo esc_url( $coop ); ?>"><img src="<?php echo esc_url( $a . 'box-mandala.svg' ); ?>" alt=""><strong>خرید عمده</strong><?php echo $arr; ?></a>
		<a class="at-tile at-tile--tall at-t3" href="<?php echo esc_url( $req ); ?>"><img src="<?php echo esc_url( $a . 'gift-box.svg' ); ?>" alt=""><strong>هدیه سازمانی</strong><?php echo $arr; ?></a>
	</div>
</section>
<div class="at-wave" aria-hidden="true"></div>
<?php if ( $cats && ! is_wp_error( $cats ) ) : ?>
<nav class="at-cats" aria-label="دسته‌ها"><?php foreach ( $cats as $t ) : $im = get_term_meta( $t->term_id, 'thumbnail_id', true ); ?>
	<a href="<?php echo esc_url( get_term_link( $t ) ); ?>"><span><?php echo $im ? wp_get_attachment_image( $im, 'medium' ) : '<img src="' . esc_url( $a . 'panel-tree.svg' ) . '" alt="">'; ?></span><?php echo esc_html( $t->name ); ?></a>
<?php endforeach; ?></nav>
<?php endif; ?>
<section class="at-sec"><h2>هنرِ کاربرد</h2>
	<div class="at-use">
		<a class="at-u at-u--a" href="<?php echo esc_url( $shop ); ?>"><img src="<?php echo esc_url( $a . 'clock-arch.svg' ); ?>" alt=""><span>ساعت دیواری<?php echo $arr; ?></span></a>
		<a class="at-u" href="<?php echo esc_url( $shop ); ?>"><img src="<?php echo esc_url( $a . 'tealight-pomegranate.svg' ); ?>" alt=""><span>جاشمعی<?php echo $arr; ?></span></a>
		<a class="at-u" href="<?php echo esc_url( $shop ); ?>"><img src="<?php echo esc_url( $a . 'planter-hex.svg' ); ?>" alt=""><span>گلدان<?php echo $arr; ?></span></a>
		<a class="at-u" href="<?php echo esc_url( $shop ); ?>"><img src="<?php echo esc_url( $a . 'plaque-swirl.svg' ); ?>" alt=""><span>تابلو و پنل<?php echo $arr; ?></span></a>
	</div></section>
<ul class="at-feat"><li><?php echo decorchi_icon( 'lasercut', 28 ); ?>برش دقیق لیزر</li><li><?php echo decorchi_icon( 'engrave', 28 ); ?>حکاکی با نام و لوگو</li><li><?php echo decorchi_icon( 'truck', 28 ); ?>ارسال سراسری</li><li><?php echo decorchi_icon( 'shield', 28 ); ?>بسته‌بندی ایمن</li></ul>
<?php if ( $woo ) : ?><section class="at-sec"><h2>تازه از کارگاه</h2><?php echo do_shortcode( '[products limit="8" columns="4" orderby="date"]' ); ?></section><?php endif; ?>
<section class="at-sec"><h2>از طرح تا ارسال</h2>
	<div class="at-fan">
		<article><?php echo decorchi_icon( 'sheet', 36 ); ?><h3>طرح</h3><p>طرح یا لوگوی خود را بفرستید.</p></article>
		<article><?php echo decorchi_icon( 'lasercut', 36 ); ?><h3>برش</h3><p>برش لیزر و CNC در کارگاه.</p></article>
		<article><?php echo decorchi_icon( 'carton', 36 ); ?><h3>ارسال</h3><p>بسته‌بندی و ارسال به سراسر ایران.</p></article>
	</div></section>
<section class="at-trade">
	<div><h2>فروشنده‌اید یا معرف؟</h2><p>خرید عمده، قیمت همکار و پورسانت فروش، همه از یک پنل.</p><a class="at-btn at-btn--light" href="<?php echo esc_url( $coop ); ?>">شروع همکاری<?php echo $arr; ?></a></div>
	<div class="at-dash" aria-label="نمونهٔ پنل همکار"><small>نمونهٔ پنل همکار</small><b>پورسانت این ماه</b><div class="at-bar"><i style="width:62%"></i></div>
		<div class="at-dots"><?php for ( $i = 0; $i < 7; $i++ ) { echo '<span' . ( $i < 5 ? ' class="on"' : '' ) . '></span>'; } ?></div></div>
</section>
<blockquote class="at-quote">هر برش، یک نقش؛ هر نقش، گوشه‌ای از خانه.</blockquote>
</main>
<?php get_footer();
