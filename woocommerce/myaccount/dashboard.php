<?php
/** HPR customer dashboard, using native WooCommerce order objects and endpoints. */
defined( 'ABSPATH' ) || exit;

$current_user = wp_get_current_user();
$customer_name = trim( $current_user->first_name . ' ' . $current_user->last_name );
if ( '' === $customer_name ) $customer_name = $current_user->display_name;
$orders = wc_get_orders( array(
	'customer' => get_current_user_id(),
	'limit'    => 3,
	'orderby'  => 'date',
	'order'    => 'DESC',
	'return'   => 'objects',
) );
$um_account_url = home_url( '/account/general/' );
?>
<section class="hpr-wc-dashboard">
	<div class="hpr-account-welcome">
		<div>
			<p class="hpr-account-eyebrow"><?php esc_html_e( 'ACCOUNT OVERVIEW', 'hpr-theme' ); ?></p>
			<h2><?php printf( esc_html__( 'Welcome back, %s.', 'hpr-theme' ), esc_html( $customer_name ) ); ?></h2>
			<p><?php esc_html_e( 'Your recent activity and account shortcuts are here.', 'hpr-theme' ); ?></p>
		</div>
		<a class="hpr-account-profile-link" href="<?php echo esc_url( $um_account_url ); ?>">
			<span class="hpr-account-profile-icon" aria-hidden="true">◎</span>
			<span><strong><?php esc_html_e( 'Profile settings', 'hpr-theme' ); ?></strong><small><?php esc_html_e( 'Update your personal details', 'hpr-theme' ); ?></small></span>
			<span aria-hidden="true">→</span>
		</a>
	</div>

	<nav class="hpr-account-shortcuts" aria-label="<?php esc_attr_e( 'Account shortcuts', 'hpr-theme' ); ?>">
		<a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><span class="hpr-shortcut-icon" aria-hidden="true">↗</span><strong><?php esc_html_e( 'Orders', 'hpr-theme' ); ?></strong><small><?php esc_html_e( 'Track your recent orders.', 'hpr-theme' ); ?></small></a>
		<a href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-address' ) ); ?>"><span class="hpr-shortcut-icon" aria-hidden="true">⌖</span><strong><?php esc_html_e( 'Addresses', 'hpr-theme' ); ?></strong><small><?php esc_html_e( 'Manage delivery and billing.', 'hpr-theme' ); ?></small></a>
		<a href="<?php echo esc_url( wc_get_account_endpoint_url( 'hpr-referrals' ) ); ?>"><span class="hpr-shortcut-icon" aria-hidden="true">♧</span><strong><?php esc_html_e( 'Referrals & Rewards', 'hpr-theme' ); ?></strong><small><?php esc_html_e( 'Share your link and view rewards.', 'hpr-theme' ); ?></small></a>
	</nav>

	<section class="hpr-account-recent-orders" aria-labelledby="hpr-recent-orders-heading">
		<div class="hpr-account-section-heading">
			<h3 id="hpr-recent-orders-heading"><?php esc_html_e( 'Recent orders', 'hpr-theme' ); ?></h3>
			<a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php esc_html_e( 'View all orders', 'hpr-theme' ); ?> →</a>
		</div>
		<?php if ( $orders ) : ?>
			<div class="hpr-account-table-wrap">
				<table class="hpr-account-orders-table">
					<thead><tr><th><?php esc_html_e( 'Order #', 'hpr-theme' ); ?></th><th><?php esc_html_e( 'Date', 'hpr-theme' ); ?></th><th><?php esc_html_e( 'Items', 'hpr-theme' ); ?></th><th><?php esc_html_e( 'Total', 'hpr-theme' ); ?></th><th><?php esc_html_e( 'Status', 'hpr-theme' ); ?></th><th><?php esc_html_e( 'Actions', 'hpr-theme' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $orders as $order ) : ?>
							<?php
							$order_url = wc_get_endpoint_url( 'view-order', $order->get_id(), wc_get_page_permalink( 'myaccount' ) );
							$status    = $order->get_status();
							?>
							<tr>
								<td data-title="<?php esc_attr_e( 'Order #', 'hpr-theme' ); ?>"><a class="hpr-order-number" href="<?php echo esc_url( $order_url ); ?>">#<?php echo esc_html( $order->get_order_number() ); ?></a></td>
								<td data-title="<?php esc_attr_e( 'Date', 'hpr-theme' ); ?>"><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></td>
								<td data-title="<?php esc_attr_e( 'Items', 'hpr-theme' ); ?>"><?php echo esc_html( $order->get_item_count() ); ?></td>
								<td data-title="<?php esc_attr_e( 'Total', 'hpr-theme' ); ?>"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></td>
								<td data-title="<?php esc_attr_e( 'Status', 'hpr-theme' ); ?>"><span class="hpr-order-status hpr-order-status--<?php echo esc_attr( sanitize_html_class( $status ) ); ?>"><?php echo esc_html( wc_get_order_status_name( $status ) ); ?></span></td>
								<td data-title="<?php esc_attr_e( 'Actions', 'hpr-theme' ); ?>"><a class="hpr-order-view" href="<?php echo esc_url( $order_url ); ?>"><?php esc_html_e( 'View', 'hpr-theme' ); ?> →</a></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php else : ?>
			<div class="hpr-account-empty"><p><?php esc_html_e( 'No orders yet. Your orders will appear here after checkout.', 'hpr-theme' ); ?></p><a class="hpr-account-button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Browse the shop', 'hpr-theme' ); ?> →</a></div>
		<?php endif; ?>
	</section>
</section>
