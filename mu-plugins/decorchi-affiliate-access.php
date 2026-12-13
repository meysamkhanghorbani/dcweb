<?php
/**
 * Plugin Name: Decorchi Affiliate Access
 * Description: Manage referral eligibility independently of wholesale pricing.
 * Version: 1.0.0
 */

namespace Decorchi\Local\AffiliateAccess;

use Decorchi\Core\Affiliate\Access;
use Decorchi\Core\Affiliate\Referral;

defined( 'ABSPATH' ) || exit;

/**
 * Do not expose controls if the matching Core module is unavailable.
 */
function core_ready() {
	return is_callable( array( Access::class, 'is_allowed' ) )
		&& is_callable( array( Referral::class, 'is_active_partner' ) );
}

/**
 * A new wholesale approval must not grant referral access automatically.
 * A unique insert preserves any previous explicit approval or suspension.
 */
function set_wholesale_default( $user_id, $role ) {
	if ( 'dc_partner' !== $role || ! core_ready() ) {
		return;
	}

	add_user_meta( $user_id, Access::META_KEY, Access::INACTIVE, true );
}

function on_role_replaced( $user_id, $new_role, $old_roles ) {
	if ( in_array( 'dc_partner', (array) $old_roles, true ) ) {
		return;
	}

	set_wholesale_default( $user_id, $new_role );
}

add_action( 'set_user_role', __NAMESPACE__ . '\\on_role_replaced', 10, 3 );
add_action( 'add_user_role', __NAMESPACE__ . '\\set_wholesale_default', 10, 2 );

/**
 * This is a commercial permission. Editing a profile alone is not enough.
 * Do not allow staff to approve their own accounts.
 */
function can_manage( $user_id ) {
	return core_ready()
		&& get_current_user_id() !== (int) $user_id
		&& current_user_can( 'manage_woocommerce' )
		&& current_user_can( 'promote_users' )
		&& current_user_can( 'edit_user', $user_id );
}

function render_field( $user ) {
	if ( ! can_manage( $user->ID ) ) {
		return;
	}

	$explicit = metadata_exists( 'user', $user->ID, Access::META_KEY );
	$allowed  = Referral::is_active_partner( $user->ID );

	wp_nonce_field( 'decorchi_affiliate_access_' . $user->ID, 'decorchi_affiliate_nonce' );
	?>
	<h2>دکورچی | معرفی مشتری و پورسانت</h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row">
				<label for="decorchi-affiliate-decision">مجوز معرفی مشتری</label>
			</th>
			<td>
				<p>
					وضعیت مجوز این حساب:
					<strong><?php echo $allowed ? 'مجاز' : 'غیرفعال'; ?></strong>
					<?php if ( ! $explicit ) : ?>
						<span> (بر اساس قاعده قبلی حساب)</span>
					<?php endif; ?>
				</p>
				<select id="decorchi-affiliate-decision" name="decorchi_affiliate_decision">
					<option value="">بدون تغییر</option>
					<option value="active">فعال کردن معرفی مشتری</option>
					<option value="inactive">غیرفعال کردن معرفی مشتری</option>
				</select>
				<p class="description">
					این انتخاب نقش کاربر، قیمت عمده و سوابق پورسانت را تغییر نمی‌دهد.
					برای استفاده از پنل معرفی، برنامه پورسانت سایت نیز باید روشن باشد.
				</p>
			</td>
		</tr>
	</table>
	<?php
}

add_action( 'edit_user_profile', __NAMESPACE__ . '\\render_field' );

/**
 * Save only after WordPress has successfully updated the user's profile.
 * Other profile updates, including programmatic updates, have no valid
 * account-specific form nonce and do not change affiliate eligibility.
 */
function save_field( $user_id ) {
	if ( ! can_manage( $user_id ) ) {
		return;
	}

	if (
		! isset( $_POST['decorchi_affiliate_nonce'], $_POST['decorchi_affiliate_decision'] )
		|| ! is_string( $_POST['decorchi_affiliate_nonce'] )
		|| ! is_string( $_POST['decorchi_affiliate_decision'] )
	) {
		return;
	}

	$nonce = wp_unslash( $_POST['decorchi_affiliate_nonce'] );

	if ( ! wp_verify_nonce( $nonce, 'decorchi_affiliate_access_' . $user_id ) ) {
		return;
	}

	$decision = wp_unslash( $_POST['decorchi_affiliate_decision'] );

	if ( in_array( $decision, array( Access::ACTIVE, Access::INACTIVE ), true ) ) {
		update_user_meta( $user_id, Access::META_KEY, $decision );
	}
}

add_action( 'profile_update', __NAMESPACE__ . '\\save_field', 10, 1 );