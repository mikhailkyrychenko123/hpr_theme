<?php
defined( 'ABSPATH' ) || exit;

function hpr_sanitize_product_shared_tabs( $value ) {
    if ( is_string( $value ) ) {
        $decoded = json_decode( wp_unslash( $value ), true );
        $value = is_array( $decoded ) ? $decoded : array();
    }
    if ( ! is_array( $value ) ) return array();

    $tabs = array();
    foreach ( array_slice( $value, 0, 20 ) as $tab ) {
        if ( ! is_array( $tab ) ) continue;
        $title = sanitize_text_field( $tab['title'] ?? '' );
        $content = wp_kses_post( $tab['content'] ?? '' );
        if ( '' === $title ) continue;
        $tabs[] = array( 'enabled' => ! empty( $tab['enabled'] ), 'title' => $title, 'content' => $content );
    }
    return $tabs;
}
add_action( 'customize_register', function () {
    if ( ! class_exists( 'WP_Customize_Control' ) ) require_once ABSPATH . WPINC . '/class-wp-customize-control.php';
    require_once get_theme_file_path( 'inc/product-customizer-controls.php' );
}, 1 );

require_once get_theme_file_path( 'inc/blocks.php' );
require_once get_theme_file_path( 'inc/instructions.php' );
require_once get_theme_file_path( 'inc/knowledge.php' );
require_once get_theme_file_path( 'inc/demo.php' );
require_once get_theme_file_path( 'inc/contact.php' );
require_once get_theme_file_path( 'inc/account.php' );
require_once get_theme_file_path( 'inc/auth.php' );
require_once get_theme_file_path( 'inc/checkout.php' );
require_once get_theme_file_path( 'inc/email.php' );

// Keep WooCommerce's standard account and mini-cart blocks in the theme header only.
add_filter( 'hooked_block_types', function ( $types, $position, $anchor ) {
    return array_values( array_diff( $types, array( 'woocommerce/customer-account', 'woocommerce/mini-cart' ) ) );
}, 20, 3 );

// Keep the header cart available only after a customer has signed in.
add_filter( 'render_block_woocommerce/mini-cart', function ( $html ) {
    return is_user_logged_in() ? $html : '';
}, 20 );

// The account block normally outputs a profile photo when a customer is signed in.
// Remove only that avatar so WooCommerce renders its standard account line icon instead.
add_filter( 'get_avatar', function ( $avatar, $id_or_email, $size, $default, $alt, $args ) {
    $classes = $args['class'] ?? array();
    $classes = is_array( $classes ) ? $classes : preg_split( '/\\s+/', (string) $classes );
    return in_array( 'wc-block-customer-account__avatar', $classes, true ) ? '' : $avatar;
}, 20, 6 );

// The site's customer account is managed by Ultimate Member at /account/.
add_filter( 'render_block_woocommerce/customer-account', function ( $html, $block ) {
    if ( empty( $block['attrs']['className'] ) || false === strpos( $block['attrs']['className'], 'hpr-header-account' ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
        return $html;
    }
    $tags = new WP_HTML_Tag_Processor( $html );
    if ( $tags->next_tag( 'A' ) ) {
        $tags->set_attribute( 'href', hpr_url( '@account' ) );
        return $tags->get_updated_html();
    }
    return $html;
}, 20, 2 );

add_filter( 'render_block_core/navigation-link', function ( $html, $block ) {
    if ( is_admin() || ! class_exists( 'WP_HTML_Tag_Processor' ) ) return $html;
    $link = new WP_HTML_Tag_Processor( $html );
    if ( ! $link->next_tag( 'A' ) ) return $html;
    $href = $link->get_attribute( 'href' );
    if ( ! is_string( $href ) ) return $html;
    $host = wp_parse_url( $href, PHP_URL_HOST );
    if ( $host && $host !== wp_parse_url( home_url(), PHP_URL_HOST ) ) return $html;
    $base_path = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );
    if ( $base_path && ! $host && substr( $href, 0, 1 ) === '/' && strpos( $href, '//' ) !== 0 && $href !== $base_path && strpos( $href, $base_path . '/' ) !== 0 ) {
        $href = home_url( $href );
        $link->set_attribute( 'href', $href );
        $html = $link->get_updated_html();
    }
    $path = untrailingslashit( (string) wp_parse_url( $href, PHP_URL_PATH ) );
    if ( $base_path . '/my-account' === $path ) return '';
    $current = is_front_page() ? home_url( '/' ) : get_permalink( get_queried_object_id() );
    if ( function_exists( 'is_account_page' ) && is_account_page() ) {
        $account = hpr_url( '@account' );
        if ( $path === untrailingslashit( (string) wp_parse_url( $account, PHP_URL_PATH ) ) ) $current = $account;
    }
    if ( function_exists( 'is_product' ) && ( is_product() || is_shop() || is_product_taxonomy() ) ) {
        $current = wc_get_page_permalink( 'shop' );
    }
    if ( ! $current ) return $html;
    $current_path = untrailingslashit( (string) wp_parse_url( $current, PHP_URL_PATH ) );
    if ( $path !== $current_path ) return $html;
    $tags = new WP_HTML_Tag_Processor( $html );
    if ( $tags->next_tag( 'LI' ) ) $tags->add_class( 'current-menu-item' );
    if ( $tags->next_tag( 'A' ) ) $tags->set_attribute( 'aria-current', 'page' );
    return $tags->get_updated_html();
}, 20, 2 );

add_action( 'after_setup_theme', function () {
    add_theme_support( 'woocommerce' );
    add_theme_support( 'wc-product-gallery-zoom' );
    add_theme_support( 'wc-product-gallery-lightbox' );
    add_theme_support( 'wc-product-gallery-slider' );
    add_theme_support( 'custom-logo', array( 'height' => 180, 'width' => 300, 'flex-width' => true, 'flex-height' => true ) );
    add_theme_support( 'editor-styles' );
    add_editor_style( 'assets/css/theme.css' );
    add_image_size( 'hpr-card', 640, 640, true );
} );
add_action( 'wp_enqueue_scripts', function () {
    wp_enqueue_style( 'hpr-theme', get_theme_file_uri( 'assets/css/theme.css' ), array(), (string) filemtime( get_theme_file_path( 'assets/css/theme.css' ) ) );
    if ( function_exists( 'hpr_checkout_expectations_line_height' ) ) {
        $line_height = hpr_checkout_expectations_line_height( get_theme_mod( 'hpr_checkout_expectations_line_height', '1.45' ) );
        wp_add_inline_style( 'hpr-theme', '.hpr-checkout-expectations li{line-height:' . esc_attr( $line_height ) . '}' );
    }
    wp_register_script( 'hpr-catalog-filters', get_theme_file_uri( 'assets/js/catalog-filters.js' ), array(), (string) filemtime( get_theme_file_path( 'assets/js/catalog-filters.js' ) ), true );
    wp_enqueue_script( 'hpr-mini-cart-title', get_theme_file_uri( 'assets/js/mini-cart-title.js' ), array(), (string) filemtime( get_theme_file_path( 'assets/js/mini-cart-title.js' ) ), true );
    if ( function_exists( 'is_product' ) && is_product() ) {
        wp_enqueue_script( 'hpr-single-product', get_theme_file_uri( 'assets/js/single-product.js' ), array( 'jquery', 'wc-single-product' ), (string) filemtime( get_theme_file_path( 'assets/js/single-product.js' ) ), true );
        $product = wc_get_product( get_queried_object_id() );
        wp_localize_script( 'hpr-single-product', 'hprSingleProductSettings', array(
            'outOfStock' => $product ? ! $product->is_in_stock() : false,
            'isVariable' => $product ? $product->is_type( 'variable' ) : false,
            'stockMessage' => __( 'Out of stock', 'hpr-theme' ),
        ) );
    }
    wp_add_inline_script( 'hpr-mini-cart-title', 'window.hprMiniCartSettings = ' . wp_json_encode( array(
        'couponEnabled' => (bool) get_theme_mod( 'hpr_mini_cart_coupon_enabled', true ),
        'shippingEnabled' => (bool) get_theme_mod( 'hpr_mini_cart_shipping_enabled', true ),
        'shippingMessage' => (string) get_theme_mod( 'hpr_mini_cart_shipping_message', 'Shipping calculated at checkout' ),
        'applyCouponUrl' => rest_url( 'wc/store/v1/cart/apply-coupon' ),
        'restNonce' => wp_create_nonce( 'wc_store_api' ),
        'couponPlaceholder' => 'Enter coupon code',
        'applyLabel' => 'Apply',
    ) ) . ';', 'before' );
} );
function hpr_ticker_is_visible() {
    if ( is_singular( array( 'page', 'product' ) ) ) {
        $visibility = get_post_meta( get_queried_object_id(), '_hpr_ticker_visibility', true );
        if ( 'show' === $visibility ) return true;
        if ( 'hide' === $visibility ) return false;
    }
    if ( is_shop() && ! get_theme_mod( 'hpr_ticker_shop', false ) ) return false;
    if ( function_exists( 'is_product' ) && is_product() && ! get_theme_mod( 'hpr_ticker_product', false ) ) return false;
    return true;
}
add_action( 'customize_register', function ( $customize ) {
    $customize->add_section( 'hpr_ticker_visibility', array(
        'title'=>'Announcement ticker visibility', 'priority'=>36,
        'description'=>'Choose whether the scrolling announcement appears on WooCommerce catalog pages.',
    ) );
    foreach ( array( 'shop'=>'Shop page', 'product'=>'Single product pages' ) as $key=>$label ) {
        $setting = 'hpr_ticker_' . $key;
        $customize->add_setting( $setting, array( 'default'=>false, 'sanitize_callback'=>'wp_validate_boolean', 'transport'=>'refresh' ) );
        $customize->add_control( $setting, array( 'section'=>'hpr_ticker_visibility', 'label'=>$label, 'type'=>'checkbox' ) );
    }
} );
function hpr_get_product_preview_choices() {
    $choices = array();
    if ( ! function_exists( 'wc_get_products' ) ) return $choices;
    foreach ( wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'orderby' => 'title', 'order' => 'ASC', 'return' => 'objects' ) ) as $product ) {
        $choices[ $product->get_id() ] = array( 'title' => $product->get_name(), 'url' => get_permalink( $product->get_id() ) );
    }
    return $choices;
}
add_action( 'customize_register', function ( $customize ) {
    $customize->add_section( 'hpr_mini_cart', array(
        'title' => 'Mini-cart drawer',
        'priority' => 38,
        'description' => 'Choose which helpful controls appear in the slide-out cart.',
    ) );
    foreach ( array(
        'hpr_mini_cart_coupon_enabled' => array( 'Show coupon field', true ),
        'hpr_mini_cart_shipping_enabled' => array( 'Show shipping note and icon', true ),
    ) as $setting => $option ) {
        $customize->add_setting( $setting, array( 'default' => $option[1], 'sanitize_callback' => 'wp_validate_boolean', 'transport' => 'refresh' ) );
        $customize->add_control( $setting, array( 'section' => 'hpr_mini_cart', 'label' => $option[0], 'type' => 'checkbox' ) );
    }
    $customize->add_setting( 'hpr_mini_cart_shipping_message', array( 'default' => 'Shipping calculated at checkout', 'sanitize_callback' => 'sanitize_text_field', 'transport' => 'refresh' ) );
    $customize->add_control( 'hpr_mini_cart_shipping_message', array( 'section' => 'hpr_mini_cart', 'label' => 'Shipping note text', 'type' => 'text' ) );
} );
add_action( 'customize_register', function ( $customize ) {
    $customize->add_section( 'hpr_product_page', array(
        'title'       => 'Product page',
        'priority'    => 37,
        'description' => 'Set shared tabs for every product here. Each product also has a Product tabs panel for its own extra tabs and disclaimer overrides.',
    ) );
    $customize->add_setting( 'hpr_product_gallery_thumbnails', array(
        'default'           => 'left',
        'sanitize_callback' => function ( $value ) { return in_array( $value, array( 'left', 'below' ), true ) ? $value : 'left'; },
        'transport'         => 'refresh',
    ) );
    $customize->add_control( 'hpr_product_gallery_thumbnails', array(
        'section' => 'hpr_product_page',
        'label'   => 'Product gallery thumbnails',
        'type'    => 'radio',
        'choices' => array( 'left' => 'To the left of the main image', 'below' => 'Below the main image' ),
    ) );

    $preview_products = hpr_get_product_preview_choices();
    $first_product_id = $preview_products ? (int) array_key_first( $preview_products ) : 0;
    $preview_choices = array( 0 => 'Choose a product' );
    foreach ( $preview_products as $product_id => $product ) $preview_choices[ $product_id ] = $product['title'];
    $customize->add_setting( 'hpr_product_preview_product_id', array( 'default' => $first_product_id, 'sanitize_callback' => 'absint', 'transport' => 'postMessage' ) );
    $customize->add_control( 'hpr_product_preview_product_id', array(
        'section' => 'hpr_product_page', 'label' => 'Preview product page', 'type' => 'select', 'choices' => $preview_choices,
        'description' => 'Choose a product to preview. Opening this section switches the preview to the selected product page.',
    ) );

    $tabs = array(
        'description'            => array( 'Description', true ),
        'coa'                    => array( 'COA', true ),
        'additional_information' => array( 'Additional information', false ),
        'fda_disclaimer'         => array( 'FDA Disclaimer', true ),
        'reviews'                => array( 'Reviews', false ),
    );
    foreach ( $tabs as $slug => $tab ) {
        $setting = 'hpr_product_tab_' . $slug;
        $customize->add_setting( $setting, array( 'default' => $tab[1], 'sanitize_callback' => 'wp_validate_boolean', 'transport' => 'refresh' ) );
        $customize->add_control( $setting, array( 'section' => 'hpr_product_page', 'label' => 'Show ' . $tab[0] . ' tab', 'type' => 'checkbox' ) );
        $title_setting = 'hpr_product_tab_title_' . $slug;
        $customize->add_setting( $title_setting, array( 'default' => $tab[0], 'sanitize_callback' => 'sanitize_text_field', 'transport' => 'refresh' ) );
        $customize->add_control( $title_setting, array( 'section' => 'hpr_product_page', 'label' => $tab[0] . ' tab title', 'type' => 'text' ) );
    }

    $customize->add_setting( 'hpr_product_fda_disclaimer_content', array(
        'default' => 'This product is intended solely for laboratory research purposes by qualified professionals. It is <strong>not</strong> intended for human consumption, medical use, therapeutic use, diagnostic use, or veterinary use. This product has <strong>not</strong> been evaluated or approved by the U.S. Food and Drug Administration (FDA) for any use. Hot Peppers® makes no claims regarding the safety, effectiveness, or suitability of this product for any application outside of legitimate laboratory research. By purchasing this product, the purchaser acknowledges responsibility for complying with all applicable federal, state, and local laws governing the handling and use of research materials.',
        'sanitize_callback' => 'wp_kses_post', 'transport' => 'refresh',
    ) );
    $customize->add_control( new HPR_Product_Rich_Text_Customize_Control( $customize, 'hpr_product_fda_disclaimer_content', array(
        'section' => 'hpr_product_page', 'label' => 'Shared FDA Disclaimer content',
        'description' => 'Format the shared disclaimer and add images if needed. A product can use this shared content or override it in its own Product tabs panel.',
    ) ) );
    $customize->add_setting( 'hpr_product_coa_content', array(
        'default' => '<h2>Certificate of Analysis</h2><p>Review available batch documentation or contact support for a copy.</p>',
        'sanitize_callback' => 'wp_kses_post', 'transport' => 'refresh',
    ) );
    $customize->add_control( new HPR_Product_Rich_Text_Customize_Control( $customize, 'hpr_product_coa_content', array(
        'section' => 'hpr_product_page', 'label' => 'Shared COA tab content',
        'description' => 'Shown when a product has no product-specific COA content. Add batch-specific details in that product’s Product tabs panel.',
    ) ) );

    $customize->add_setting( 'hpr_product_read_more_enabled', array( 'default' => true, 'sanitize_callback' => 'wp_validate_boolean', 'transport' => 'refresh' ) );
    $customize->add_control( 'hpr_product_read_more_enabled', array( 'section' => 'hpr_product_page', 'label' => 'Show Read more for long descriptions', 'type' => 'checkbox' ) );
    $customize->add_setting( 'hpr_product_read_more_chars', array( 'default' => 1200, 'sanitize_callback' => 'absint', 'transport' => 'refresh' ) );
    $customize->add_control( 'hpr_product_read_more_chars', array( 'section' => 'hpr_product_page', 'label' => 'Read more threshold (characters)', 'type' => 'number', 'input_attrs' => array( 'min' => 100, 'step' => 100 ) ) );

    $customize->add_setting( 'hpr_product_shared_tabs', array( 'default' => hpr_get_legacy_shared_product_tabs(), 'sanitize_callback' => 'hpr_sanitize_product_shared_tabs', 'transport' => 'refresh' ) );
    $customize->add_control( new HPR_Product_Shared_Tabs_Customize_Control( $customize, 'hpr_product_shared_tabs', array(
        'section' => 'hpr_product_page', 'label' => 'Shared custom tabs',
        'description' => 'Add reusable tabs for all product pages. Each tab has its own title, visibility checkbox and rich text editor.',
    ) ) );

    $customize->add_setting( 'hpr_product_description_feature_enabled', array( 'default' => true, 'sanitize_callback' => 'wp_validate_boolean', 'transport' => 'refresh' ) );
    $customize->add_control( 'hpr_product_description_feature_enabled', array( 'section' => 'hpr_product_page', 'label' => 'Show shared research banner in product descriptions', 'type' => 'checkbox' ) );
    $customize->add_setting( 'hpr_product_description_feature_image', array( 'default' => get_theme_file_uri( 'assets/images/knowledge-banner.webp' ), 'sanitize_callback' => 'esc_url_raw', 'transport' => 'refresh' ) );
    $customize->add_control( new WP_Customize_Image_Control( $customize, 'hpr_product_description_feature_image', array( 'section' => 'hpr_product_page', 'label' => 'Research banner image' ) ) );
    foreach ( array(
        'hpr_product_description_feature_heading' => array( 'Research banner heading', 'Lyophilized compound supplied for laboratory research.' ),
        'hpr_product_description_feature_text' => array( 'Research banner text', 'For laboratory research use only. Not for human consumption.' ),
    ) as $setting => $field ) {
        $customize->add_setting( $setting, array( 'default' => $field[1], 'sanitize_callback' => 'sanitize_textarea_field', 'transport' => 'refresh' ) );
        $customize->add_control( $setting, array( 'section' => 'hpr_product_page', 'label' => $field[0], 'type' => 'textarea' ) );
    }
} );
function hpr_get_legacy_shared_product_tabs() {
    $tabs = array();
    foreach ( range( 1, 5 ) as $number ) {
        $title = trim( (string) get_theme_mod( 'hpr_product_custom_tab_' . $number . '_title', '' ) );
        $content = (string) get_theme_mod( 'hpr_product_custom_tab_' . $number . '_content', '' );
        if ( '' !== $title ) $tabs[] = array( 'enabled' => true, 'title' => $title, 'content' => $content );
    }
    return $tabs;
}
add_action( 'customize_controls_enqueue_scripts', function () {
    wp_enqueue_editor();
    wp_enqueue_media();
    // customize.php prints customize_controls_print_footer_scripts rather than
    // admin_print_footer_scripts, where wp_enqueue_editor normally initializes TinyMCE.
    if ( class_exists( '_WP_Editors' ) ) {
        add_action( 'customize_controls_print_footer_scripts', array( '_WP_Editors', 'force_uncompressed_tinymce' ), 1 );
        add_action( 'customize_controls_print_footer_scripts', array( '_WP_Editors', 'print_default_editor_scripts' ), 45 );
    }
    wp_enqueue_script( 'hpr-product-shared-tabs-customizer', get_theme_file_uri( 'assets/js/product-tabs-customizer.js' ), array( 'customize-controls', 'jquery', 'wp-editor' ), (string) filemtime( get_theme_file_path( 'assets/js/product-tabs-customizer.js' ) ), true );
    wp_localize_script( 'hpr-product-shared-tabs-customizer', 'hprProductPreviewUrls', hpr_get_product_preview_choices() );
} );
add_action( 'customize_controls_print_styles', function () {
    echo '<style id="hpr-customizer-rich-editor-style">.hpr-customizer-rich-text-control .wp-editor-area,.hpr-shared-tab-row .wp-editor-area{color:#222!important;background:#fff!important;font:14px/1.5 Arial,sans-serif!important;spellcheck:false}.hpr-customizer-rich-text-control .mce-content-body,.hpr-shared-tab-row .mce-content-body{color:#222!important;background:#fff!important}</style>';
} );
add_filter( 'body_class', function ( $classes ) {
    if ( function_exists( 'is_product' ) && is_product() ) {
        $position = get_theme_mod( 'hpr_product_gallery_thumbnails', 'left' );
        $classes[] = 'hpr-gallery-thumbnails-' . ( 'below' === $position ? 'below' : 'left' );
    }
    return $classes;
} );
add_filter( 'render_block_core/paragraph', function ( $html, $block ) {
    if ( is_admin() || ! function_exists( 'is_product' ) || ! is_product() ) return $html;
    $class_name = (string) ( $block['attrs']['className'] ?? '' );
    if ( false === strpos( ' ' . $class_name . ' ', ' hpr-product-research-note ' ) ) return $html;
    $product = wc_get_product( get_queried_object_id() );
    $short_description = $product ? trim( (string) $product->get_short_description() ) : '';
    if ( '' === $short_description ) return $html;
    return '<div class="hpr-product-research-note wp-block-paragraph">' . apply_filters( 'woocommerce_short_description', $short_description ) . '</div>';
}, 20, 2 );
add_filter( 'woocommerce_product_get_default_attributes', function ( $attributes, $product ) {
    if ( $product instanceof WC_Product_Variable && '5-amino' === $product->get_slug() && empty( $attributes['pa_vial-weight'] ) ) {
        $attributes['pa_vial-weight'] = '5mg';
    }
    return $attributes;
}, 20, 2 );
add_filter( 'render_block', function ( $content, $block ) {
    if ( is_admin() || 'woocommerce/mini-cart-items-block' !== ( $block['blockName'] ?? '' ) || false === strpos( $content, 'wc-block-mini-cart__items' ) ) return $content;
    $settings = '<div class="hpr-mini-cart-extras">';
    if ( get_theme_mod( 'hpr_mini_cart_coupon_enabled', true ) ) {
        $settings .= '<button type="button" class="hpr-mini-cart-coupon-toggle" aria-expanded="false" aria-controls="hpr-mini-cart-coupon">Apply coupon code</button><form id="hpr-mini-cart-coupon" class="hpr-mini-cart-coupon" hidden novalidate><label class="screen-reader-text" for="hpr-mini-cart-coupon-code">Coupon code</label><input id="hpr-mini-cart-coupon-code" name="coupon_code" type="text" placeholder="Enter coupon code" autocomplete="off"><button type="submit">Apply</button><p class="hpr-mini-cart-coupon-message" aria-live="polite"></p></form>';
    }
    if ( get_theme_mod( 'hpr_mini_cart_shipping_enabled', true ) ) {
        $message = get_theme_mod( 'hpr_mini_cart_shipping_message', 'Shipping calculated at checkout' );
        $settings .= '<div class="hpr-mini-cart-shipping-note"><svg aria-hidden="true" viewBox="0 0 60 36" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 6h27l-4 19H15l3-12M45 12h8l6 9v4H43M47 15h5l4 6H45M4 10h13M1 16h13M6 22h7"/><circle cx="22" cy="27" r="4"/><circle cx="50" cy="27" r="4"/></svg><span>' . esc_html( $message ) . '</span></div>';
    }
    $settings .= '</div>';
    return $content . $settings;
}, 20, 2 );
add_action( 'add_meta_boxes', function () {
    foreach ( array( 'page', 'product' ) as $type ) add_meta_box( 'hpr-ticker-visibility', 'Announcement ticker', 'hpr_ticker_visibility_box', $type, 'side' );
} );
function hpr_ticker_visibility_box( $post ) {
    wp_nonce_field( 'hpr_ticker_visibility', 'hpr_ticker_visibility_nonce' );
    $value = get_post_meta( $post->ID, '_hpr_ticker_visibility', true );
    echo '<p><label for="hpr-ticker-visibility-select">Show the scrolling announcement on this page</label></p><select class="widefat" id="hpr-ticker-visibility-select" name="hpr_ticker_visibility">';
    foreach ( array( ''=>'Use default', 'show'=>'Show', 'hide'=>'Hide' ) as $key=>$label ) echo '<option value="' . esc_attr( $key ) . '"' . selected( $value, $key, false ) . '>' . esc_html( $label ) . '</option>';
    echo '</select><p class="description">Default is on for pages and off for the shop and product pages.</p>';
}
add_action( 'save_post', function ( $post_id ) {
    if ( ! in_array( get_post_type( $post_id ), array( 'page', 'product' ), true ) || wp_is_post_revision( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) return;
    if ( ! isset( $_POST['hpr_ticker_visibility_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['hpr_ticker_visibility_nonce'] ) ), 'hpr_ticker_visibility' ) || ! current_user_can( 'edit_post', $post_id ) ) return;
    $value = isset( $_POST['hpr_ticker_visibility'] ) ? sanitize_key( wp_unslash( $_POST['hpr_ticker_visibility'] ) ) : '';
    if ( in_array( $value, array( 'show', 'hide' ), true ) ) update_post_meta( $post_id, '_hpr_ticker_visibility', $value );
    else delete_post_meta( $post_id, '_hpr_ticker_visibility' );
} );
add_filter( 'render_block_data', function ( $block ) {
    if ( 'core/navigation-link' !== $block['blockName'] ) return $block;
    $url = $block['attrs']['url'] ?? '';
    $defaults = array( '/'=>'@home', '/shop/'=>'@shop', '/coa/'=>'@coa', '/fda-disclaimer/'=>'@fda',
        '/faq/'=>'@faq', '/contact-us/'=>'@contact', '/my-account/'=>'@account' );
    if ( isset( $defaults[$url] ) ) $block['attrs']['url'] = hpr_url( $defaults[$url] );
    return $block;
} );
add_action( 'wp_head', function () {
    if ( ! has_site_icon() ) echo '<link rel="icon" href="' . esc_url( get_theme_file_uri( 'assets/images/favicon.png' ) ) . '" sizes="192x192">' . "\n";
} );
add_action( 'add_meta_boxes_page', function () {
    add_meta_box( 'hpr-page-display', 'HPR page heading', 'hpr_page_heading_box', 'page', 'side' );
} );
function hpr_page_heading_box( $post ) {
    wp_nonce_field( 'hpr_page_heading', 'hpr_page_heading_nonce' );
    foreach ( array( 'title'=>'Heading override', 'accent'=>'Red heading text (optional)', 'description'=>'Description' ) as $key=>$label ) {
        echo '<p><label>' . esc_html( $label ) . '<input class="widefat" name="hpr_heading_' . esc_attr( $key ) . '" value="' . esc_attr( get_post_meta( $post->ID, '_hpr_heading_' . $key, true ) ) . '"></label></p>';
    }
    $id = (int) get_post_meta( $post->ID, '_hpr_heading_image', true );
    echo '<input type="hidden" name="hpr_heading_image" id="hpr-heading-image" value="' . $id . '">';
    echo '<div id="hpr-heading-preview">' . ( $id ? wp_get_attachment_image( $id, 'thumbnail' ) : '' ) . '</div>';
    echo '<p><button type="button" class="button" id="hpr-heading-select">Choose image</button> <button type="button" class="button" id="hpr-heading-clear">Clear</button></p>';
    echo '<label><input type="checkbox" name="hpr_heading_hide_art" value="1" ' . checked( get_post_meta( $post->ID, '_hpr_heading_hide_art', true ), '1', false ) . '> Hide illustration</label>';
}
add_action( 'save_post_page', function ( $id ) {
    if ( ! isset( $_POST['hpr_page_heading_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['hpr_page_heading_nonce'] ) ), 'hpr_page_heading' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_revision( $id ) ) return;
    foreach ( array( 'title', 'accent', 'description' ) as $key ) {
        $value = isset( $_POST['hpr_heading_' . $key] ) ? sanitize_text_field( wp_unslash( $_POST['hpr_heading_' . $key] ) ) : '';
        update_post_meta( $id, '_hpr_heading_' . $key, $value );
    }
    update_post_meta( $id, '_hpr_heading_image', isset( $_POST['hpr_heading_image'] ) ? absint( $_POST['hpr_heading_image'] ) : 0 );
    update_post_meta( $id, '_hpr_heading_hide_art', empty( $_POST['hpr_heading_hide_art'] ) ? '0' : '1' );
} );
add_action( 'admin_enqueue_scripts', function ( $hook ) {
    $screen = get_current_screen();
    if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || 'page' !== $screen->post_type ) return;
    wp_enqueue_media();
    wp_enqueue_script( 'hpr-page-meta', get_theme_file_uri( 'assets/js/page-meta.js' ), array( 'jquery', 'media-editor' ), '1.0.0', true );
} );
add_action( 'pre_get_posts', function ( $query ) {
    if ( is_admin() || ! $query->is_main_query() || ! function_exists( 'wc_get_products' ) ) return;
    if ( ! $query->is_post_type_archive( 'product' ) && ! $query->is_tax( array( 'product_cat', 'product_tag' ) ) ) return;
    $query->set( 'posts_per_page', 12 );
    if ( ! empty( $_GET['hpr_category'] ) && is_scalar( $_GET['hpr_category'] ) ) {
        $tax = (array) $query->get( 'tax_query' );
        $tax[] = array( 'taxonomy'=>'product_cat', 'field'=>'slug', 'terms'=>sanitize_title( wp_unslash( $_GET['hpr_category'] ) ) );
        $query->set( 'tax_query', $tax );
    }
    if ( ! empty( $_GET['hpr_vial_weight'] ) && is_scalar( $_GET['hpr_vial_weight'] ) ) {
        $taxonomy = taxonomy_exists( 'pa_vial-weight' ) ? 'pa_vial-weight' : ( taxonomy_exists( 'pa_weight' ) ? 'pa_weight' : '' );
        if ( $taxonomy ) {
            $tax = (array) $query->get( 'tax_query' );
            $tax[] = array( 'taxonomy'=>$taxonomy, 'field'=>'slug', 'terms'=>sanitize_title( wp_unslash( $_GET['hpr_vial_weight'] ) ) );
            $query->set( 'tax_query', $tax );
        } else {
            $weight = sanitize_title( wp_unslash( $_GET['hpr_vial_weight'] ) );
            if ( $weight ) {
                $meta = (array) $query->get( 'meta_query' );
                $meta[] = array( 'key'=>'_hpr_vial_weight', 'value'=>$weight, 'compare'=>'=' );
                $query->set( 'meta_query', $meta );
            }
        }
    }
    if ( ! empty( $_GET['hpr_search'] ) && is_scalar( $_GET['hpr_search'] ) ) $query->set( 's', sanitize_text_field( wp_unslash( $_GET['hpr_search'] ) ) );
    if ( isset( $_GET['hpr_stock'] ) && '1' === $_GET['hpr_stock'] ) {
        $meta = (array) $query->get( 'meta_query' );
        $meta[] = array( 'key'=>'_stock_status', 'value'=>'instock', 'compare'=>'=' );
        $query->set( 'meta_query', $meta );
    }
}, 20 );
add_action( 'woocommerce_product_options_general_product_data', function () {
    if ( function_exists( 'woocommerce_wp_select' ) ) woocommerce_wp_select( array(
        'id'=>'_hpr_catalog_badge', 'label'=>'Shop badge', 'desc_tip'=>true,
        'description'=>'Optional label shown on the product image in the shop catalog.',
        'options'=>array( ''=>'No badge', 'out-of-stock'=>'Out of stock', 'sale'=>'Sale', 'backorder'=>'Backorder' ),
    ) );
} );
add_action( 'woocommerce_admin_process_product_object', function ( $product ) {
    if ( isset( $_POST['_hpr_catalog_badge'] ) ) {
        $badge = sanitize_key( wp_unslash( $_POST['_hpr_catalog_badge'] ) );
        $product->update_meta_data( '_hpr_catalog_badge', in_array( $badge, array( '', 'out-of-stock', 'sale', 'backorder' ), true ) ? $badge : '' );
    }
} );
if ( ! function_exists( 'hpr_product_or_variation_on_backorder' ) ) {
    function hpr_product_or_variation_on_backorder( $product ) {
        if ( ! $product || ! is_a( $product, 'WC_Product' ) ) return false;
        if ( $product->is_type( 'variable' ) ) {
            foreach ( $product->get_children() as $variation_id ) {
                $variation = wc_get_product( $variation_id );
                if ( $variation && $variation->is_on_backorder( 1 ) ) return true;
            }
            return false;
        }
        return $product->is_on_backorder( 1 );
    }
}
add_filter( 'render_block_woocommerce/product-image', function ( $html, $block ) {
    if ( ! function_exists( 'wc_get_product' ) || ! is_shop() && ! is_product_taxonomy() ) return $html;
    $product = wc_get_product( get_the_ID() );
    if ( ! $product ) return $html;
    $badge = (string) $product->get_meta( '_hpr_catalog_badge' );
    if ( hpr_product_or_variation_on_backorder( $product ) ) $badge = 'backorder';
    if ( '' === $badge ) {
        $slug = $product->get_slug();
        if ( 'adamax' === $slug ) $badge = 'out-of-stock';
        elseif ( 'ahk-cu' === $slug ) $badge = 'sale';
    }
    // Use the native WooCommerce sale badge when the price is discounted.
    if ( 'sale' === $badge && $product->is_on_sale() ) return $html;
    $labels = array( 'out-of-stock'=>'Out of stock', 'sale'=>'Sale', 'backorder'=>'Backorder' );
    if ( ! isset( $labels[$badge] ) ) return $html;
    $markup = '<span class="hpr-product-badge hpr-product-badge--' . esc_attr( $badge ) . '">' . esc_html( $labels[$badge] ) . '</span>';
    $pos = strrpos( $html, '</' );
    return false === $pos ? $html . $markup : substr( $html, 0, $pos ) . $markup . substr( $html, $pos );
}, 20, 2 );
add_filter( 'render_block_woocommerce/product-button', function ( $html, $block ) {
    if ( ! function_exists( 'wc_get_product' ) || ( ! is_shop() && ! is_product_taxonomy() ) ) return $html;
    $product = wc_get_product( get_the_ID() );
    if ( ! $product || $product->is_in_stock() ) return $html;

    return '<div class="wp-block-woocommerce-product-button hpr-outofstock-cta"><p class="hpr-outofstock-waitlist"><a href="' . esc_url( $product->get_permalink() ) . '">Join the waitlist</a> to be notified when this product becomes available.</p></div>';
}, 20, 2 );
add_action( 'woocommerce_product_options_general_product_data', function () {
    if ( function_exists( 'woocommerce_wp_text_input' ) ) {
        woocommerce_wp_text_input( array( 'id'=>'_hpr_coa_url', 'label'=>'Batch COA URL',
            'type'=>'url', 'description'=>'Link to the available certificate for this product.', 'desc_tip'=>true ) );
    }
} );
add_action( 'woocommerce_admin_process_product_object', function ( $product ) {
    if ( isset( $_POST['_hpr_coa_url'] ) && is_scalar( $_POST['_hpr_coa_url'] ) ) {
        $product->update_meta_data( '_hpr_coa_url', esc_url_raw( wp_unslash( $_POST['_hpr_coa_url'] ) ) );
    }
} );

add_filter( 'woocommerce_product_data_tabs', function ( $tabs ) {
    $tabs['hpr_product_tabs'] = array(
        'label'    => 'Product tabs',
        'target'   => 'hpr_product_tabs_data',
        'class'    => array(),
        'priority' => 85,
    );
    return $tabs;
} );
add_action( 'woocommerce_product_data_panels', function () {
    global $post;
    $mode    = get_post_meta( $post->ID, '_hpr_fda_disclaimer_mode', true ) ?: 'shared';
    $title   = get_post_meta( $post->ID, '_hpr_fda_disclaimer_title', true );
    $content = get_post_meta( $post->ID, '_hpr_fda_disclaimer_content', true );
    $coa_content = get_post_meta( $post->ID, '_hpr_coa_content', true );
    $rows    = get_post_meta( $post->ID, '_hpr_product_custom_tabs', true );
    $rows    = is_array( $rows ) ? array_values( $rows ) : array();
    wp_nonce_field( 'hpr_save_product_tabs', 'hpr_product_tabs_nonce' );
    ?>
    <div id="hpr_product_tabs_data" class="panel woocommerce_options_panel hidden hpr-product-tabs-admin">
        <div class="options_group">
            <p class="form-field"><strong>Shared tabs</strong><br>Shared tab titles and content are managed in Appearance → Customize → Product page.</p>
            <p class="form-field">
                <label for="_hpr_fda_disclaimer_mode">FDA Disclaimer on this product</label>
                <select id="_hpr_fda_disclaimer_mode" name="_hpr_fda_disclaimer_mode">
                    <option value="shared" <?php selected( $mode, 'shared' ); ?>>Use shared template content</option>
                    <option value="custom" <?php selected( $mode, 'custom' ); ?>>Use custom content for this product</option>
                    <option value="hidden" <?php selected( $mode, 'hidden' ); ?>>Hide this tab on this product</option>
                </select>
            </p>
            <p class="form-field hpr-fda-custom-field"><label for="_hpr_fda_disclaimer_title">Product-specific tab title</label><input type="text" id="_hpr_fda_disclaimer_title" name="_hpr_fda_disclaimer_title" value="<?php echo esc_attr( $title ); ?>" class="short"><span class="description">Used only when the custom option is selected above.</span></p>
            <div class="form-field hpr-fda-custom-field"><label for="_hpr_fda_disclaimer_content">Product-specific disclaimer content</label><?php wp_editor( $content, '_hpr_fda_disclaimer_content', array( 'textarea_name' => '_hpr_fda_disclaimer_content', 'textarea_rows' => 7, 'media_buttons' => true, 'teeny' => false, 'quicktags' => true ) ); ?><span class="description">Leave empty to use the shared copy.</span></div>
        </div>
        <div class="options_group hpr-product-coa-content">
            <p class="form-field"><strong>COA tab content for this product</strong><br>Paste or format this product’s certificate details here. The Batch COA URL is in Product data → General. If the content below is empty, the COA tab shows a standard message and the link.</p>
            <div class="form-field"><?php wp_editor( $coa_content, '_hpr_coa_content', array( 'textarea_name' => '_hpr_coa_content', 'textarea_rows' => 8, 'media_buttons' => true, 'teeny' => false, 'quicktags' => true ) ); ?></div>
        </div>
        <div class="options_group hpr-product-custom-tabs">
            <p class="form-field"><strong>Tabs only for this product</strong><br>Add product-specific information without changing shared tabs on other products.</p>
            <div class="hpr-product-custom-tab-list">
                <?php foreach ( $rows as $index => $row ) : ?>
                    <div class="hpr-product-custom-tab-row">
                        <p class="form-field"><label>Tab title</label><input type="text" name="hpr_product_custom_tabs[<?php echo esc_attr( $index ); ?>][title]" value="<?php echo esc_attr( $row['title'] ?? '' ); ?>" class="short"></p>
                        <div class="form-field"><label>Tab content</label><?php wp_editor( $row['content'] ?? '', 'hpr-product-tab-content-' . $index, array( 'textarea_name' => 'hpr_product_custom_tabs[' . $index . '][content]', 'textarea_rows' => 6, 'media_buttons' => true, 'teeny' => false, 'quicktags' => true ) ); ?></div>
                        <p class="form-field"><button type="button" class="button hpr-remove-product-tab">Remove this tab</button></p>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="form-field"><button type="button" class="button button-secondary hpr-add-product-tab">Add a product tab</button></p>
            <template id="hpr-product-tab-template">
                <div class="hpr-product-custom-tab-row">
                    <p class="form-field"><label>Tab title</label><input type="text" name="hpr_product_custom_tabs[__INDEX__][title]" value="" class="short"></p>
                    <div class="form-field"><label>Tab content</label><?php wp_editor( '', 'hpr-product-tab-content-__INDEX__', array( 'textarea_name' => 'hpr_product_custom_tabs[__INDEX__][content]', 'textarea_rows' => 6, 'media_buttons' => true, 'teeny' => false, 'quicktags' => true ) ); ?></div>
                    <p class="form-field"><button type="button" class="button hpr-remove-product-tab">Remove this tab</button></p>
                </div>
            </template>
        </div>
    </div>
    <?php
} );
add_action( 'woocommerce_admin_process_product_object', function ( $product ) {
    if ( empty( $_POST['hpr_product_tabs_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['hpr_product_tabs_nonce'] ) ), 'hpr_save_product_tabs' ) ) return;

    $mode = isset( $_POST['_hpr_fda_disclaimer_mode'] ) ? sanitize_key( wp_unslash( $_POST['_hpr_fda_disclaimer_mode'] ) ) : 'shared';
    if ( ! in_array( $mode, array( 'shared', 'custom', 'hidden' ), true ) ) $mode = 'shared';
    $product->update_meta_data( '_hpr_fda_disclaimer_mode', $mode );
    $product->update_meta_data( '_hpr_fda_disclaimer_title', isset( $_POST['_hpr_fda_disclaimer_title'] ) ? sanitize_text_field( wp_unslash( $_POST['_hpr_fda_disclaimer_title'] ) ) : '' );
    $product->update_meta_data( '_hpr_fda_disclaimer_content', isset( $_POST['_hpr_fda_disclaimer_content'] ) ? wp_kses_post( wp_unslash( $_POST['_hpr_fda_disclaimer_content'] ) ) : '' );
    $product->update_meta_data( '_hpr_coa_content', isset( $_POST['_hpr_coa_content'] ) ? wp_kses_post( wp_unslash( $_POST['_hpr_coa_content'] ) ) : '' );

    $submitted = isset( $_POST['hpr_product_custom_tabs'] ) && is_array( $_POST['hpr_product_custom_tabs'] ) ? wp_unslash( $_POST['hpr_product_custom_tabs'] ) : array();
    $clean     = array();
    foreach ( array_slice( $submitted, 0, 10 ) as $row ) {
        if ( ! is_array( $row ) ) continue;
        $row_title   = sanitize_text_field( $row['title'] ?? '' );
        $row_content = wp_kses_post( $row['content'] ?? '' );
        if ( '' === $row_title || '' === trim( wp_strip_all_tags( $row_content ) ) ) continue;
        $clean[] = array( 'title' => $row_title, 'content' => $row_content );
    }
    $product->update_meta_data( '_hpr_product_custom_tabs', $clean );
} );
add_action( 'admin_enqueue_scripts', function ( $hook ) {
    if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) return;
    $screen = get_current_screen();
    if ( ! $screen || 'product' !== $screen->post_type ) return;
    wp_enqueue_editor();
    wp_enqueue_media();
    wp_enqueue_script( 'hpr-product-tab-admin', get_theme_file_uri( 'assets/js/product-tab-admin.js' ), array( 'jquery', 'wp-editor' ), (string) filemtime( get_theme_file_path( 'assets/js/product-tab-admin.js' ) ), true );
} );
function hpr_render_product_description_tab() {
    $product_id = get_queried_object_id();
    $content = (string) get_post_field( 'post_content', $product_id );
    $content = preg_replace( '~<h[1-6]\b[^>]*>\s*(?:<[^>]+>\s*)*Description(?:\s*</[^>]+>)*\s*</h[1-6]>~i', '', $content, 1 );
    $content = preg_replace( '~<h[1-6]\b[^>]*>\s*(?:<[^>]+>\s*)*FDA Disclaimer(?:\s*</[^>]+>)*\s*</h[1-6]>\s*<h[1-6]\b[^>]*>.*?FOR RESEARCH USE ONLY.*?</h[1-6]>\s*<p\b[^>]*>.*?laboratory research purposes by qualified professionals.*?</p>~is', '', $content, 1 );
    $content = apply_filters( 'the_content', $content );
    $plain   = trim( wp_strip_all_tags( $content ) );
    $enabled = get_theme_mod( 'hpr_product_read_more_enabled', true );
    $limit   = max( 100, absint( get_theme_mod( 'hpr_product_read_more_chars', 1200 ) ) );
    $length  = function_exists( 'mb_strlen' ) ? mb_strlen( $plain ) : strlen( $plain );

    if ( get_theme_mod( 'hpr_product_description_feature_enabled', true ) ) {
        $feature_image = (string) get_theme_mod( 'hpr_product_description_feature_image', get_theme_file_uri( 'assets/images/knowledge-banner.webp' ) );
        $feature_heading = (string) get_theme_mod( 'hpr_product_description_feature_heading', 'Lyophilized compound supplied for laboratory research.' );
        $feature_text = (string) get_theme_mod( 'hpr_product_description_feature_text', 'For laboratory research use only. Not for human consumption.' );
        echo '<div class="hpr-product-description-feature">';
        if ( $feature_image ) echo '<img src="' . esc_url( $feature_image ) . '" alt="" loading="lazy">';
        echo '<div class="hpr-product-description-feature-copy"><strong>' . esc_html( $feature_heading ) . '</strong><div class="hpr-description-rule" aria-hidden="true"><span>◆</span></div><p>' . nl2br( esc_html( $feature_text ) ) . '</p></div></div>';
    }
    echo '<div class="hpr-product-description-copy"' . ( $enabled && $length > $limit ? ' data-hpr-read-more="1" data-character-limit="' . esc_attr( $limit ) . '"' : '' ) . '>' . $content . '</div>';
    if ( $enabled && $length > $limit ) echo '<button type="button" class="hpr-read-more-button" hidden>' . esc_html__( 'Read more', 'hpr-theme' ) . '</button>';
}

add_filter( 'woocommerce_product_tabs', function ( $tabs ) {
    if ( ! function_exists( 'is_product' ) || ! is_product() ) return $tabs;

    $visible = array(
        'description'            => get_theme_mod( 'hpr_product_tab_description', true ),
        'hpr_coa'                => get_theme_mod( 'hpr_product_tab_coa', true ),
        'additional_information' => get_theme_mod( 'hpr_product_tab_additional_information', false ),
        'hpr_disclaimer'         => get_theme_mod( 'hpr_product_tab_fda_disclaimer', true ),
        'reviews'                => get_theme_mod( 'hpr_product_tab_reviews', false ),
    );
    foreach ( $visible as $key => $show ) if ( ! $show ) unset( $tabs[ $key ] );
    $tab_titles = array(
        'description' => 'description',
        'additional_information' => 'additional_information',
        'reviews' => 'reviews',
    );
    foreach ( $tab_titles as $tab_key => $title_key ) {
        $configured_title = trim( (string) get_theme_mod( 'hpr_product_tab_title_' . $title_key, '' ) );
        if ( isset( $tabs[ $tab_key ] ) && '' !== $configured_title ) $tabs[ $tab_key ]['title'] = $configured_title;
    }
    if ( isset( $tabs['description'] ) ) $tabs['description']['callback'] = 'hpr_render_product_description_tab';

    if ( get_theme_mod( 'hpr_product_tab_coa', true ) ) $tabs['hpr_coa'] = array(
        'title' => ( trim( (string) get_theme_mod( 'hpr_product_tab_title_coa', 'COA' ) ) ?: 'COA' ), 'priority' => 15, 'callback' => function () {
            $url = get_post_meta( get_the_ID(), '_hpr_coa_url', true );
            $product_content = get_post_meta( get_the_ID(), '_hpr_coa_content', true );
            $shared_content = get_theme_mod( 'hpr_product_coa_content', '<h2>Certificate of Analysis</h2><p>Review available batch documentation or contact support for a copy.</p>' );
            $content = $product_content ?: $shared_content;
            if ( $content ) echo apply_filters( 'the_content', $content );
            else echo '<h2>Certificate of Analysis</h2><p>Review available batch documentation or contact support for a copy.</p>';
            if ( $url ) echo '<p><a href="' . esc_url( $url ) . '">View certificate →</a></p>';
            elseif ( ! $product_content ) echo '<p><a href="' . esc_url( hpr_url( '@coa' ) ) . '">COA information →</a></p>';
        },
    );
    $shared_fda_content = get_theme_mod( 'hpr_product_fda_disclaimer_content', 'This product is intended solely for laboratory research purposes by qualified professionals. It is <strong>not</strong> intended for human consumption, medical use, therapeutic use, diagnostic use, or veterinary use. This product has <strong>not</strong> been evaluated or approved by the U.S. Food and Drug Administration (FDA) for any use. Hot Peppers® makes no claims regarding the safety, effectiveness, or suitability of this product for any application outside of legitimate laboratory research. By purchasing this product, the purchaser acknowledges responsibility for complying with all applicable federal, state, and local laws governing the handling and use of research materials.' );
    $fda_tab_title = trim( (string) get_theme_mod( 'hpr_product_tab_title_fda_disclaimer', 'FDA Disclaimer' ) ) ?: 'FDA Disclaimer';
    $fda_mode = get_post_meta( get_queried_object_id(), '_hpr_fda_disclaimer_mode', true ) ?: 'shared';
    if ( 'hidden' === $fda_mode ) {
        unset( $tabs['hpr_disclaimer'] );
    } elseif ( 'custom' === $fda_mode ) {
        $local_title = get_post_meta( get_queried_object_id(), '_hpr_fda_disclaimer_title', true );
        $local_content = get_post_meta( get_queried_object_id(), '_hpr_fda_disclaimer_content', true );
        $tabs['hpr_disclaimer'] = array(
            'title' => $local_title ?: $fda_tab_title, 'priority' => 20,
            'callback' => function () use ( $local_content, $shared_fda_content ) {
                echo wpautop( wp_kses_post( $local_content ?: $shared_fda_content ) );
            },
        );
    } elseif ( get_theme_mod( 'hpr_product_tab_fda_disclaimer', true ) ) {
        $tabs['hpr_disclaimer'] = array(
            'title' => $fda_tab_title, 'priority' => 20,
            'callback' => function () use ( $shared_fda_content ) {
                echo wpautop( wp_kses_post( $shared_fda_content ) );
            },
        );
    } else {
        unset( $tabs['hpr_disclaimer'] );
    }

    $shared_tabs = get_theme_mod( 'hpr_product_shared_tabs', null );
    if ( ! is_array( $shared_tabs ) ) $shared_tabs = hpr_get_legacy_shared_product_tabs();
    foreach ( array_slice( array_values( $shared_tabs ), 0, 20 ) as $index => $tab ) {
        $title = trim( (string) ( $tab['title'] ?? '' ) );
        $content = (string) ( $tab['content'] ?? '' );
        if ( empty( $tab['enabled'] ) || '' === $title || '' === trim( wp_strip_all_tags( $content ) ) ) continue;
        $tabs[ 'hpr_shared_' . ( $index + 1 ) ] = array(
            'title' => $title, 'priority' => 25 + $index,
            'callback' => function () use ( $content ) { echo apply_filters( 'the_content', $content ); },
        );
    }
    $product_custom_tabs = get_post_meta( get_queried_object_id(), '_hpr_product_custom_tabs', true );
    if ( is_array( $product_custom_tabs ) ) {
        foreach ( array_slice( array_values( $product_custom_tabs ), 0, 10 ) as $index => $tab ) {
            $title = trim( (string) ( $tab['title'] ?? '' ) );
            $content = (string) ( $tab['content'] ?? '' );
            if ( '' === $title || '' === trim( wp_strip_all_tags( $content ) ) ) continue;
            $tabs[ 'hpr_product_custom_' . ( $index + 1 ) ] = array(
                'title' => $title, 'priority' => 40 + $index,
                'callback' => function () use ( $content ) { echo wpautop( wp_kses_post( $content ) ); },
            );
        }
    }
    return $tabs;
}, 30 );

add_action( 'cwg_instock_before_heading', function ( $product_id, $variation_id ) {
    if ( ! function_exists( 'is_product' ) || ! is_product() ) return;
    echo '<p class="hpr-waitlist-intro">Join the waitlist to be notified.</p>';
}, 10, 2 );
add_action( 'init', function () {
    $pattern = file_get_contents( get_theme_file_path( 'demo/home.html' ) );
    register_block_pattern_category( 'hpr', array( 'label' => __( 'HPR Theme', 'hpr-theme' ) ) );
    register_block_pattern( 'hpr/homepage', array(
        'title' => __( 'HPR homepage sections', 'hpr-theme' ),
        'categories' => array( 'hpr' ), 'content' => $pattern,
        'description' => __( 'Hero, featured products, research tabs and resources.', 'hpr-theme' ),
    ) );
    add_shortcode( 'hpr_contact_form', 'hpr_contact_form' );
} );

function hpr_contact_form() {
    if ( shortcode_exists( 'contact-form' ) ) {
        return do_shortcode( '[contact-form][contact-field label="Name" type="name" required="1" /][contact-field label="Email" type="email" required="1" /][contact-field label="Phone" type="text" /][contact-field label="Message" type="textarea" required="1" /][/contact-form]' );
    }
    return hpr_native_contact_form();
}

add_action( 'admin_notices', function () {
    if ( ! current_user_can( 'manage_options' ) ) return;
    $missing = array();
    if ( ! class_exists( 'WooCommerce' ) ) $missing[] = 'WooCommerce';
    if ( ! function_exists( 'um_get_core_page' ) ) $missing[] = 'Ultimate Member';
    if ( ! class_exists( 'HPR_Referral' ) ) $missing[] = 'HPR Refer a Friend';
    if ( $missing ) {
        echo '<div class="notice notice-info"><p>' . esc_html( 'HPR Theme integrations available when activated: ' . implode( ', ', $missing ) . '.' ) . '</p></div>';
    }
} );
