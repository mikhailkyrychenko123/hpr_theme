<?php
defined( 'ABSPATH' ) || exit;

/** Account page hero content, editable per WooCommerce endpoint. */
function hpr_account_sections() {
	return array(
		'dashboard' => array( 'label' => 'Dashboard', 'title' => 'Dashboard', 'description' => 'View your account overview and recent activity.', 'image' => 'dashboard.webp' ),
		'orders' => array( 'label' => 'Orders', 'title' => 'Orders', 'description' => 'View and manage your order history.', 'image' => 'orders.webp' ),
		'order-details' => array( 'label' => 'Order details', 'title' => 'Order details', 'description' => 'Review items, payment, and delivery information for this order.', 'image' => 'orders.webp' ),
		'downloads' => array( 'label' => 'Downloads', 'title' => 'Downloads', 'description' => 'Access files and documents available with your orders.', 'image' => 'downloads.webp' ),
		'gift-cards' => array( 'label' => 'Gift Cards', 'title' => 'Gift Cards', 'description' => 'Review your available gift cards and balances.', 'image' => 'gift-cards.webp' ),
		'stock-notifications' => array( 'label' => 'Stock Notifications', 'title' => 'Stock Notifications', 'description' => 'Manage updates about research materials returning to stock.', 'image' => 'stock-notifications.webp' ),
		'addresses' => array( 'label' => 'Addresses', 'title' => 'Addresses', 'description' => 'Manage your billing and shipping information.', 'image' => 'addresses.webp' ),
		'account-details' => array( 'label' => 'Account details', 'title' => 'Account details', 'description' => 'Update your account information and password.', 'image' => 'account-details.webp' ),
		'referrals' => array( 'label' => 'Referrals & Rewards', 'title' => 'Referrals & Rewards', 'description' => 'Share your referral link and review your rewards.', 'image' => 'referrals-rewards.webp' ),
		'logout' => array( 'label' => 'Log out', 'title' => 'Log out', 'description' => 'You are leaving your account.', 'image' => 'logout.webp' ),
	);
}

function hpr_account_current_section() {
	if ( function_exists( 'is_wc_endpoint_url' ) ) {
		$map = array(
			'orders' => 'orders', 'view-order' => 'order-details', 'downloads' => 'downloads',
			'edit-address' => 'addresses', 'edit-account' => 'account-details', 'customer-logout' => 'logout',
			'gift-cards' => 'gift-cards', 'giftcards' => 'gift-cards', 'stock-notifications' => 'stock-notifications', 'backinstock' => 'stock-notifications', 'hpr-referrals' => 'referrals',
		);
		foreach ( $map as $endpoint => $section ) {
			if ( is_wc_endpoint_url( $endpoint ) ) return $section;
		}
		if ( function_exists( 'is_account_page' ) && is_account_page() ) return 'dashboard';
	}
	return 'dashboard';
}

function hpr_account_icon_svg( $key ) {
	$paths = array(
		'dashboard' => '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7H10v7H4a1 1 0 0 1-1-1z"/>',
		'orders' => '<path d="M3 4h2l2.2 11.2a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.4L22 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/>',
		'downloads' => '<path d="M12 3v12m0 0 5-5m-5 5-5-5M4 17v3h16v-3"/>',
		'gift-cards' => '<rect x="3" y="8" width="18" height="13" rx="2"/><path d="M12 8v13M3 12h18M12 8H7.5a2.5 2.5 0 1 1 2.5-2.5V8Zm0 0h4.5A2.5 2.5 0 1 0 14 5.5V8Z"/>',
		'stock-notifications' => '<path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0"/>',
		'addresses' => '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
		'account-details' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'referrals' => '<path d="M10 13a5 5 0 0 0 7.1 0l3-3A5 5 0 0 0 13 2.9l-1.7 1.7M14 11a5 5 0 0 0-7.1 0l-3 3A5 5 0 0 0 11 22.1l1.7-1.7"/>',
		'logout' => '<path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>',
	);
	$svg = $paths[ $key ] ?? $paths['dashboard'];
	return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $svg . '</svg>';
}

add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_panel( 'hpr_account_pages', array(
		'title' => __( 'HPR Account Pages', 'hpr-theme' ),
		'description' => __( 'Customize the heading and illustration shown for each WooCommerce account section.', 'hpr-theme' ),
		'priority' => 42,
	) );
	foreach ( hpr_account_sections() as $key => $section ) {
		$wp_customize->add_section( 'hpr_account_' . $key, array(
			'title' => $section['label'], 'panel' => 'hpr_account_pages',
		) );
		foreach ( array( 'title', 'description' ) as $field ) {
			$id = 'hpr_account_' . $key . '_' . $field;
			$wp_customize->add_setting( $id, array(
				'default' => $section[ $field ], 'sanitize_callback' => 'sanitize_text_field', 'transport' => 'refresh',
			) );
			$wp_customize->add_control( $id, array(
				'label' => 'description' === $field ? __( 'Subtitle', 'hpr-theme' ) : __( 'Title accent', 'hpr-theme' ),
				'section' => 'hpr_account_' . $key, 'type' => 'text',
			) );
		}
		$image_id = 'hpr_account_' . $key . '_image';
		$wp_customize->add_setting( $image_id, array(
			'default' => get_theme_file_uri( 'assets/images/account/' . $section['image'] ),
			'sanitize_callback' => 'esc_url_raw', 'transport' => 'refresh',
		) );
		$wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, $image_id, array(
			'label' => __( 'Heading illustration', 'hpr-theme' ), 'section' => 'hpr_account_' . $key,
		) ) );
	}
} );

add_shortcode( 'hpr_account_heading', function () {
	$key = hpr_account_current_section();
	$sections = hpr_account_sections();
	$section = $sections[ $key ] ?? $sections['dashboard'];
	$title = get_theme_mod( 'hpr_account_' . $key . '_title', $section['title'] );
	$description = get_theme_mod( 'hpr_account_' . $key . '_description', $section['description'] );
	$image = get_theme_mod( 'hpr_account_' . $key . '_image', get_theme_file_uri( 'assets/images/account/' . $section['image'] ) );
	$title = $title ?: $section['title'];
	$alt = sprintf( __( '%s account illustration', 'hpr-theme' ), $section['label'] );
	return '<div class="hpr-container hpr-account-hero-inner"><div class="hpr-account-hero-copy"><p class="hpr-account-kicker">' . esc_html__( 'HOT PEPPERS RESEARCH', 'hpr-theme' ) . '</p><h1><span>' . esc_html__( 'My Account', 'hpr-theme' ) . '</span><em>' . esc_html( $title ) . '</em></h1><p>' . esc_html( $description ) . '</p></div><div class="hpr-account-hero-art"><img src="' . esc_url( $image ) . '" alt="' . esc_attr( $alt ) . '"></div></div>';
} );
