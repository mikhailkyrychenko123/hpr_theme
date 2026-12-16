<?php
/** HPR orders table, retaining WooCommerce's query, pagination and order actions. */
defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_account_orders', $has_orders );
?>
<section class="hpr-wc-orders">
	<div class="hpr-account-section-heading hpr-orders-title">
		<div><p class="hpr-account-eyebrow"><?php esc_html_e( 'ORDER HISTORY', 'hpr-theme' ); ?></p><h2><?php esc_html_e( 'Your Orders', 'hpr-theme' ); ?></h2></div>
		<a class="hpr-account-button hpr-account-button--outline" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Browse shop', 'hpr-theme' ); ?> →</a>
	</div>
	<?php if ( $has_orders ) : ?>
		<div class="hpr-account-table-wrap">
			<table class="hpr-account-orders-table">
				<thead><tr><th><?php esc_html_e( 'Order #', 'hpr-theme' ); ?></th><th><?php esc_html_e( 'Date', 'hpr-theme' ); ?></th><th><?php esc_html_e( 'Items', 'hpr-theme' ); ?></th><th><?php esc_html_e( 'Total', 'hpr-theme' ); ?></th><th><?php esc_html_e( 'Status', 'hpr-theme' ); ?></th><th><?php esc_html_e( 'Actions', 'hpr-theme' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $customer_orders->orders as $order ) : ?>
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
		<?php do_action( 'woocommerce_before_account_orders_pagination' ); ?>
		<?php if ( 1 < $customer_orders->max_num_pages ) : ?>
			<nav class="hpr-orders-pagination" aria-label="<?php esc_attr_e( 'Orders pagination', 'hpr-theme' ); ?>">
				<?php if ( 1 !== $current_page ) : ?><a href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page - 1 ) ); ?>">← <?php esc_html_e( 'Previous', 'hpr-theme' ); ?></a><?php endif; ?>
				<span><?php printf( esc_html__( 'Page %1$s of %2$s', 'hpr-theme' ), esc_html( $current_page ), esc_html( $customer_orders->max_num_pages ) ); ?></span>
				<?php if ( intval( $customer_orders->max_num_pages ) !== $current_page ) : ?><a href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page + 1 ) ); ?>"><?php esc_html_e( 'Next', 'hpr-theme' ); ?> →</a><?php endif; ?>
			</nav>
		<?php endif; ?>
	<?php else : ?>
		<div class="hpr-account-empty"><p><?php esc_html_e( 'You have not placed any orders yet.', 'hpr-theme' ); ?></p><a class="hpr-account-button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Explore compounds', 'hpr-theme' ); ?> →</a></div>
	<?php endif; ?>
</section>
<?php do_action( 'woocommerce_after_account_orders', $has_orders ); ?>
