<?php
/** HPR order detail shell; WooCommerce renders its native items, totals and addresses. */
defined( 'ABSPATH' ) || exit;

$order = wc_get_order( $order_id );
if ( ! $order ) return;
$status = $order->get_status();
?>
<section class="hpr-wc-order-detail">
	<a class="hpr-order-back" href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>">← <?php esc_html_e( 'All orders', 'hpr-theme' ); ?></a>
	<header class="hpr-order-detail-heading">
		<div><p class="hpr-account-eyebrow"><?php esc_html_e( 'ORDER DETAILS', 'hpr-theme' ); ?></p><h2><?php printf( esc_html__( 'Order #%s', 'hpr-theme' ), esc_html( $order->get_order_number() ) ); ?></h2></div>
		<div class="hpr-order-detail-meta"><span class="hpr-order-status hpr-order-status--<?php echo esc_attr( sanitize_html_class( $status ) ); ?>"><?php echo esc_html( wc_get_order_status_name( $status ) ); ?></span><time datetime="<?php echo esc_attr( $order->get_date_created()->date( DATE_W3C ) ); ?>"><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></time></div>
	</header>
	<?php do_action( 'woocommerce_view_order', $order_id ); ?>
</section>
