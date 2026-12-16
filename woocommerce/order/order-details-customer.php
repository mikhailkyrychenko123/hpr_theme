<?php
/** HPR order addresses; retain native WooCommerce markup and show delivery for account preview orders. */
defined( 'ABSPATH' ) || exit;

// Staging preview products are virtual in the catalog, but their demo orders carry a sample shipping address.
$is_account_preview = 'hpr-account-demo' === $order->get_created_via() && $order->get_shipping_address_1();
$show_shipping      = ( ! wc_ship_to_billing_address_only() && $order->needs_shipping_address() ) || $is_account_preview;
?>
<section class="woocommerce-customer-details">
	<?php if ( $show_shipping ) : ?>
		<section class="woocommerce-columns woocommerce-columns--2 woocommerce-columns--addresses col2-set addresses">
		<div class="woocommerce-column woocommerce-column--1 woocommerce-column--billing-address col-1">
	<?php endif; ?>
	<h2 class="woocommerce-column__title"><?php esc_html_e( 'Billing address', 'woocommerce' ); ?></h2>
	<address>
		<?php echo wp_kses_post( $order->get_formatted_billing_address( esc_html__( 'N/A', 'woocommerce' ) ) ); ?>
		<?php if ( $order->get_billing_phone() ) : ?><p class="woocommerce-customer-details--phone"><?php echo esc_html( $order->get_billing_phone() ); ?></p><?php endif; ?>
		<?php if ( $order->get_billing_email() ) : ?><p class="woocommerce-customer-details--email"><?php echo esc_html( $order->get_billing_email() ); ?></p><?php endif; ?>
		<?php do_action( 'woocommerce_order_details_after_customer_address', 'billing', $order ); ?>
	</address>
	<?php if ( $show_shipping ) : ?>
		</div>
		<div class="woocommerce-column woocommerce-column--2 woocommerce-column--shipping-address col-2">
			<h2 class="woocommerce-column__title"><?php esc_html_e( 'Shipping address', 'woocommerce' ); ?></h2>
			<address>
				<?php echo wp_kses_post( $order->get_formatted_shipping_address( esc_html__( 'N/A', 'woocommerce' ) ) ); ?>
				<?php if ( $order->get_shipping_phone() ) : ?><p class="woocommerce-customer-details--phone"><?php echo esc_html( $order->get_shipping_phone() ); ?></p><?php endif; ?>
				<?php do_action( 'woocommerce_order_details_after_customer_address', 'shipping', $order ); ?>
			</address>
		</div>
		</section>
	<?php endif; ?>
	<?php do_action( 'woocommerce_order_details_after_customer_details', $order ); ?>
</section>
