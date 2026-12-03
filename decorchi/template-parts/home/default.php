<?php
/**
 * Default home page (used when the front page has no content). Every section hides itself when it has nothing to show.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

$shop   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$req    = decorchi_page_url( 'request', $shop );
$coop   = decorchi_page_url( 'partners', function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url() );
$wa     = decorchi_whatsapp_url();
$phone  = decorchi_opt( 'phone', '' );
$is_partner = class_exists( '\Decorchi\Core\Helpers' ) && \Decorchi\Core\Helpers::is_partner();
$mq     = array( 'ارسال به سراسر ایران · Nationwide delivery', 'هدیه سازمانی با لوگوی شما · Corporate gifts', 'قیمت همکار پس از ثبت‌نام · Partner prices', 'تولید با برش لیزر و CNC · Laser-cut in Malard' );
?>
<div class="dch-an dch-mq" aria-hidden="true"><div><?php for ( $i = 0; $i < 4; $i++ ) { foreach ( $mq as $m ) { echo '<span>' . esc_html( $m ) . '</span>'; } } ?></div></div>

<section class="dc-container dch-heroWrap">
	<div class="dch-hero">
		<div class="dch-slides">
			<div class="dch-slide" style="--bg:#DDE9E3">
				<div class="dch-txt"><p class="dch-k">COLLECTION 01 · TIME</p><h1><i>Shaped by laser. Set on your desk.</i><b>ساعت‌های رومیزی چوبی با طرح‌های هندسی</b></h1><p>ساعت‌هایی که با برش لیزر ساخته می‌شوند؛ موتور آرام‌گرد، باتری قلمی و امکان شخصی‌سازی با متن و پلاک.</p><div class="dch-cta"><a class="dc-btn dc-btn--neon" href="<?php echo esc_url( decorchi_cat_url( 'clocks' ) ); ?>">مشاهده ساعت‌ها · Shop clocks</a><a class="dc-btn dc-btn--ghost" href="<?php echo esc_url( $coop ); ?>">قیمت عمده · Wholesale</a></div></div>
				<div class="dch-pic"><?php echo decorchi_home_img( 'hero1', 'large', 'ساعت‌های رومیزی دکورچی' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			</div>
			<div class="dch-slide dch-dark" style="--bg:#072A1E">
				<div class="dch-txt"><p class="dch-k">COLLECTION 02 · LIGHT</p><h1><i>Warm light through the cut.</i><b>نور و سایه از میان برش‌ها</b></h1><p>چراغ‌ها و جاشمعی‌های مشبک؛ هر گوشه یک نور کوچک.</p><div class="dch-cta"><a class="dc-btn dc-btn--neon" href="<?php echo esc_url( decorchi_cat_url( 'light-candles' ) ); ?>">مشاهده · Explore</a></div></div>
				<div class="dch-pic"><?php echo decorchi_home_img( 'hero2', 'large', 'چراغ و جاشمعی مشبک' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			</div>
			<div class="dch-slide" style="--bg:#E1E8E4">
				<div class="dch-txt"><p class="dch-k">GIFTS · CORPORATE</p><h1><i>Gifts that carry your name.</i><b>هدیه سازمانی با نام و لوگوی شما</b></h1><p>جعبه، پلاک و ساعت با متن و لوگوی دلخواه؛ مناسب هدیه شرکتی، سازمانی و تبلیغاتی.</p><div class="dch-cta"><a class="dc-btn dc-btn--neon" href="<?php echo esc_url( $req ); ?>">درخواست سفارش · Request a quote</a></div></div>
				<div class="dch-pic"><?php echo decorchi_home_img( 'hero3', 'large', 'جعبه پذیرایی چوبی' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			</div>
		</div>
		<div class="dch-dots" aria-hidden="true"><i></i><i></i><i></i></div>
	</div>
</section>

<div class="dch-words dch-mq" aria-hidden="true"><div><?php for ( $i = 0; $i < 2; $i++ ) { echo '<span>Laser-cut</span><u>لیزر</u><span>Layered</span><u>لایه‌لایه</u><span>Handmade</span><u>دست‌ساز</u>'; } ?></div></div>

<?php
decorchi_home_cats( 6 );
decorchi_carousel( array( 'tax_query' => array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => array( 'clocks' ) ) ) ), 'Desk & wall clocks', 'ساعت‌ها', decorchi_cat_url( 'clocks' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
decorchi_carousel( array( 'tax_query' => array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => array( 'light-candles' ) ) ) ), 'Light & candles', 'جاشمعی و نور', decorchi_cat_url( 'light-candles' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
?>

<section class="dch-gifts">
	<div class="dc-container dch-gifts__in">
		<div class="dch-gifts__txt dc-reveal">
			<p class="dch-k">FOR BUSINESS · هدیه سازمانی</p>
			<?php decorchi_heading( 'Corporate & personal gifts', 'هدیه سازمانی و شخصی‌سازی' ); ?>
			<ul><li>افزودن متن، پلاک و لوگوی شما روی محصولات</li><li>سفارش عمده با قیمت پلکانی برای همکاران</li><li>ارسال به سراسر ایران</li></ul>
			<div class="dch-cta"><a class="dc-btn dc-btn--neon" href="<?php echo esc_url( $req ); ?>">درخواست سفارش · Request a quote</a><?php if ( $phone ) : ?><a class="dc-btn dc-btn--ghost" href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', explode( '|', $phone )[0] ) ); ?>"><?php echo esc_html( trim( explode( '|', $phone )[0] ) ); ?></a><?php endif; ?></div>
		</div>
		<div class="dch-gifts__pics dc-reveal">
			<div class="dch-pic1"><?php echo decorchi_home_img( 'gift1', 'large', 'جعبه هدیه' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<div class="dch-pic2"><?php echo decorchi_home_img( 'gift2', 'medium', 'پلاک نام' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<div class="dch-pic3"><?php echo decorchi_home_img( 'gift3', 'medium', 'ست هدیه سازمانی' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		</div>
	</div>
</section>

<section class="dch-sec dc-container dc-reveal">
	<?php decorchi_heading( 'From sheet to shelf', 'از ورق تا قفسه' ); ?>
	<div class="dch-process">
		<div class="dch-process__img"><?php echo decorchi_home_img( 'process', 'large', 'کارگاه تولید دکورچی' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<ol>
			<li><b>۰۱ طرح · Design</b><span>ایده یا لوگوی شما به نقشه برش تبدیل می‌شود.</span></li>
			<li><b>۰۲ برش · Cut</b><span>برش لیزر و CNC روی چوب و MDF.</span></li>
			<li><b>۰۳ لایه و پرداخت · Finish</b><span>لایه‌ها مونتاژ و پرداخت می‌شوند.</span></li>
			<li><b>۰۴ ارسال · Ship</b><span>بسته‌بندی و ارسال به سراسر ایران.</span></li>
		</ol>
	</div>
</section>

<section class="dch-sec dc-container dc-reveal">
	<?php decorchi_heading( 'Made to order', 'سفارش‌های ویژه' ); ?>
	<div class="dch-mosaic">
		<figure><?php echo decorchi_home_img( 'calligraphy', 'medium', 'پلاک خوشنویسی' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><figcaption>پلاک و مجسمه خوشنویسی</figcaption></figure>
		<figure><?php echo decorchi_home_img( 'bear', 'medium', 'مجسمه خرس' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><figcaption>مجسمه لایه‌ای</figcaption></figure>
		<figure><?php echo decorchi_home_img( 'lamp', 'medium', 'چراغ مشبک با گیاه' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><figcaption>چراغ مشبک با گیاه</figcaption></figure>
	</div>
</section>

<section class="dc-container dch-sec dc-reveal">
	<div class="dch-band">
		<div><p class="dch-k">PARTNERS · همکاران</p><h2><?php echo $is_partner ? 'پنل همکار شما آماده است' : 'قیمت همکار و تخفیف پلکانی'; ?></h2><p><?php echo $is_partner ? 'سفارش سریع، سابقه خرید و آمار را در حساب خود ببینید.' : 'فروشگاه، کافه یا شرکت دارید؟ ثبت‌نام همکار، قیمت عمده را پس از بررسی فعال می‌کند.'; ?></p></div>
		<a class="dc-btn dc-btn--ghost" href="<?php echo esc_url( $is_partner && function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : $coop ); ?>"><?php echo $is_partner ? 'حساب من · My account' : 'ثبت‌نام همکار · Become a partner'; ?></a>
	</div>
</section>

<?php
$reviews = get_comments( array( 'type' => 'review', 'status' => 'approve', 'number' => 6, 'meta_query' => array( array( 'key' => 'rating', 'value' => 4, 'compare' => '>=', 'type' => 'NUMERIC' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
if ( $reviews ) :
	?>
<section class="dch-sec dc-container dc-reveal">
	<?php decorchi_heading( 'What buyers say', 'نظر خریداران' ); ?>
	<div class="dch-reviews">
		<?php foreach ( $reviews as $c ) : $r = (int) get_comment_meta( $c->comment_ID, 'rating', true ); ?>
			<figure><div class="dch-stars"><?php echo esc_html( str_repeat( '★', $r ) . str_repeat( '☆', max( 0, 5 - $r ) ) ); ?></div><blockquote><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $c->comment_content ), 30 ) ); ?></blockquote><figcaption><b><?php echo esc_html( $c->comment_author ); ?></b> · <a href="<?php echo esc_url( get_permalink( $c->comment_post_ID ) ); ?>"><?php echo esc_html( get_the_title( $c->comment_post_ID ) ); ?></a></figcaption></figure>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<?php $ch = decorchi_channels(); ?>
<section class="dch-sec dc-container dc-reveal" id="contact">
	<?php decorchi_heading( 'Talk to us', 'راه‌های ارتباط' ); ?>
	<?php if ( $ch ) : ?>
	<div class="dch-channels">
		<?php foreach ( $ch as $c ) : ?>
			<<?php echo $c[3] ? 'a href="' . esc_url( $c[3] ) . '" target="_blank" rel="noopener"' : 'div'; ?> class="dch-channel"><small><?php echo esc_html( $c[0] ); ?></small><b><?php echo esc_html( $c[1] ); ?></b><span dir="auto"><?php echo esc_html( $c[2] ); ?></span></<?php echo $c[3] ? 'a' : 'div'; ?>>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
	<div class="dch-faq">
		<details><summary>حداقل سفارش عمده چقدر است؟ <i>Minimum order?</i></summary><p>حداقل سفارش هر محصول روی صفحه محصول نوشته می‌شود؛ برای سفارش‌های ویژه با ما تماس بگیرید.</p></details>
		<details><summary>می‌توانم لوگو یا متن خودم را روی محصول بزنم؟ <i>Custom logo?</i></summary><p>بله؛ اضافه کردن متن، پلاک و شخصی‌سازی روی بیشتر محصولات ممکن است. از «درخواست استعلام» استفاده کنید.</p></details>
		<details><summary>به کجاها ارسال می‌کنید؟ <i>Delivery?</i></summary><p>ارسال به سراسر ایران انجام می‌شود.</p></details>
		<details><summary>قیمت همکار را چطور ببینم؟ <i>Partner prices?</i></summary><p>در سایت به‌عنوان «همکار» ثبت‌نام کنید؛ پس از بررسی، قیمت همکار نمایش داده می‌شود.</p></details>
	</div>
</section>
