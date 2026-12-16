<?php
defined( 'ABSPATH' ) || exit;

$customer = wp_get_current_user();
$initials = '';
$name_parts = preg_split( '/\s+/', trim( $customer->display_name ) );
foreach ( array_slice( $name_parts, 0, 2 ) as $part ) $initials .= function_exists( 'mb_substr' ) ? mb_substr( $part, 0, 1 ) : substr( $part, 0, 1 );
?>
<nav class="woocommerce-MyAccount-navigation hpr-account-navigation" aria-label="<?php esc_attr_e( 'Account pages', 'woocommerce' ); ?>">
	<div class="hpr-account-signed-in"><span class="hpr-account-avatar"><?php echo esc_html( strtoupper( $initials ) ); ?></span><span><small><?php esc_html_e( 'Signed in as', 'hpr-theme' ); ?></small><strong><?php echo esc_html( $customer->display_name ); ?></strong></span></div>
	<ul>
		<?php foreach ( wc_get_account_menu_items() as $endpoint => $label ) :
			$icon_key = 'customer-logout' === $endpoint ? 'logout' : $endpoint;
			$aliases = array( 'dashboard' => 'dashboard', 'orders' => 'orders', 'downloads' => 'downloads', 'edit-address' => 'addresses', 'edit-account' => 'account-details', 'customer-logout' => 'logout', 'gift-cards' => 'gift-cards', 'stock-notifications' => 'stock-notifications', 'hpr-referrals' => 'referrals', 'referrals' => 'referrals' );
			$icon_key = $aliases[ $endpoint ] ?? $icon_key;
			$classes = wc_get_account_menu_item_classes( $endpoint );
		?>
			<li class="<?php echo esc_attr( is_array( $classes ) ? implode( ' ', $classes ) : $classes ); ?>">
				<a href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>" <?php echo wc_is_current_account_menu_item( $endpoint ) ? 'aria-current="page"' : ''; ?>>
					<span class="hpr-account-menu-icon"><?php echo hpr_account_icon_svg( $icon_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<span><?php echo esc_html( $label ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
