<?php
defined( 'ABSPATH' ) || exit;

add_filter( 'body_class', function ( $classes ) {
    if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) $classes[] = 'hpr-thankyou-page';
    return $classes;
} );

add_action( 'wp_enqueue_scripts', function () {
    if ( ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() ) return;
    $style_path = get_theme_file_path( 'assets/css/thankyou.css' );
    wp_enqueue_style( 'hpr-thankyou', get_theme_file_uri( 'assets/css/thankyou.css' ), array( 'hpr-theme' ), (string) filemtime( $style_path ) );
}, 20 );

function hpr_thankyou_hero_markup( $order_or_id ) {
    $order = $order_or_id instanceof WC_Order ? $order_or_id : wc_get_order( $order_or_id );
    if ( ! $order || $order->has_status( 'failed' ) ) return '';
    return '<section class="hpr-thankyou-hero" aria-labelledby="hpr-thankyou-title"><div class="hpr-thankyou-hero__inner"><div class="hpr-thankyou-hero__copy"><h1 id="hpr-thankyou-title">Order received</h1><p>Thank you. Your order has been received.</p></div><div class="hpr-thankyou-hero__art"><img src="' . esc_url( get_theme_file_uri( 'assets/images/thankyou-header-illustration.png' ) ) . '" alt="A researcher packing a research order" loading="eager"></div></div><div class="hpr-thankyou-wave" aria-hidden="true"></div></section>';
}
function hpr_render_thankyou_hero( $order_or_id ) {
    static $rendered = false;
    if ( $rendered ) return;
    $markup = hpr_thankyou_hero_markup( $order_or_id );
    if ( '' === $markup ) return;
    $rendered = true;
    echo $markup;
}
add_action( 'woocommerce_before_thankyou', 'hpr_render_thankyou_hero', 1 );
// The checkout block's confirmation view can skip the classic before-thankyou hook.
add_action( 'woocommerce_order_details_before_order_table', 'hpr_render_thankyou_hero', 1 );

// Inject the hero from the footer as a fallback for custom order-confirmation renderers.
add_action( 'wp_footer', function () {
    if ( ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() ) return;
    $order_id = absint( get_query_var( 'order-received' ) );
    if ( ! $order_id && ! empty( $_GET['key'] ) ) {
        $order_key = sanitize_text_field( wp_unslash( $_GET['key'] ) );
        $order_id = function_exists( 'wc_get_order_id_by_order_key' ) ? absint( wc_get_order_id_by_order_key( $order_key ) ) : 0;
    }
    if ( ! $order_id ) return;
    $markup = hpr_thankyou_hero_markup( $order_id );
    if ( '' === $markup ) return;
    echo '<template id="hpr-thankyou-hero-template">' . $markup . '</template>';
    echo '<script>(function(){var t=document.getElementById("hpr-thankyou-hero-template");if(!t)return;var heroes=document.querySelectorAll(".hpr-thankyou-hero");var hero=heroes.length?heroes[0]:t.content.firstElementChild;for(var i=1;i<heroes.length;i++){heroes[i].remove()}if(!hero)return;var target=document.querySelector(".woocommerce-order-overview")||document.querySelector(".woocommerce-order-details")||document.querySelector(".woocommerce-order");if(target){if(hero.parentNode){hero.parentNode.removeChild(hero)}target.parentNode.insertBefore(hero,target)}else if(!heroes.length){document.body.appendChild(hero)}})();</script>';
}, 99 );

add_filter( 'woocommerce_order_item_name', function ( $name, $item, $is_visible ) {
    if ( is_admin() || ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() || ! ( $item instanceof WC_Order_Item_Product ) ) return $name;
    $product = $item->get_product();
    if ( ! $product ) return $name;
    $image = $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'hpr-thankyou-product-image', 'loading' => 'lazy' ) );
    $quantity = '<strong class="hpr-thankyou-item__quantity">&times;&nbsp;' . esc_html( $item->get_quantity() ) . '</strong>';
    return '<span class="hpr-thankyou-item">' . $image . '<span class="hpr-thankyou-item__name">' . $name . '</span>' . $quantity . '</span>';
}, 20, 3 );

add_filter( 'woocommerce_order_item_quantity_html', function ( $quantity_html ) {
    return ! is_admin() && function_exists( 'is_order_received_page' ) && is_order_received_page() ? '' : $quantity_html;
}, 20 );

function hpr_checkout_expectations_line_height( $value ) {
    $value = is_numeric( $value ) ? (float) $value : 1.45;
    return (string) max( 1.2, min( 1.7, $value ) );
}

add_action( 'customize_register', function ( $customize ) {
    $customize->add_section( 'hpr_checkout_design', array(
        'title'       => 'Checkout design',
        'priority'    => 38,
        'description' => 'Adjust line spacing in the order information box displayed on checkout.',
    ) );
    $customize->add_setting( 'hpr_checkout_expectations_line_height', array(
        'default'           => '1.45',
        'sanitize_callback' => 'hpr_checkout_expectations_line_height',
        'transport'         => 'refresh',
    ) );
    $customize->add_control( 'hpr_checkout_expectations_line_height', array(
        'section'     => 'hpr_checkout_design',
        'label'       => 'Order information line spacing',
        'type'        => 'range',
        'input_attrs' => array( 'min' => 1.2, 'max' => 1.7, 'step' => 0.05 ),
    ) );
} );

/** Link the checkout's terms notice to the store's configured legal pages. */
add_filter( 'render_block_woocommerce/checkout', function ( $html ) {
    if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
        $order_id = absint( get_query_var( 'order-received' ) );
        if ( $order_id ) $html = hpr_thankyou_hero_markup( $order_id ) . $html;
        return $html;
    }
    if ( false === stripos( $html, 'By proceeding with your purchase' ) ) return $html;

    $terms_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'terms' ) : '';
    if ( ! $terms_url ) {
        $terms_page = get_page_by_path( 'terms-and-conditions' );
        if ( ! $terms_page ) $terms_page = get_page_by_path( 'terms' );
        $terms_url = $terms_page ? get_permalink( $terms_page ) : ( function_exists( 'hpr_url' ) ? hpr_url( '@terms' ) : home_url( '/terms-and-conditions-2/' ) );
    }
    $privacy_url = get_privacy_policy_url();
    if ( ! $privacy_url ) {
        $privacy_page = get_page_by_path( 'privacy-policy' );
        $privacy_url = $privacy_page ? get_permalink( $privacy_page ) : home_url( '/privacy-policy/' );
    }

    return preg_replace_callback( '/<p\\b([^>]*)>(.*?)<\\/p>/is', function ( $match ) use ( $terms_url, $privacy_url ) {
        if ( false === stripos( wp_strip_all_tags( $match[2] ), 'By proceeding with your purchase' ) ) return $match[0];
        $content = $match[2];
        if ( ! preg_match( '/<a\\b[^>]*>\\s*Terms and Conditions\\s*<\\/a>/i', $content ) ) {
            $content = str_ireplace( 'Terms and Conditions', '<a href="' . esc_url( $terms_url ) . '">Terms and Conditions</a>', $content );
        }
        if ( ! preg_match( '/<a\\b[^>]*>\\s*Privacy Policy\\s*<\\/a>/i', $content ) ) {
            $content = str_ireplace( 'Privacy Policy', '<a href="' . esc_url( $privacy_url ) . '">Privacy Policy</a>', $content );
        }
        return '<p' . $match[1] . '>' . $content . '</p>';
    }, $html );
}, 20 );

/** Add the research age confirmation as a native, required WooCommerce checkout field. */
add_action( 'woocommerce_init', function () {
    if ( function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
        woocommerce_register_additional_checkout_field( array(
            'id'       => 'hpr/age-confirmation',
            'label'    => 'I confirm that I am 21 years of age or older and am purchasing for in vitro / laboratory research only, not for human or veterinary use.',
            'location' => 'order',
            'type'     => 'checkbox',
            'required' => true,
        ) );
    }
} );

function hpr_checkout_expectations_card() {
    static $rendered = false;
    if ( $rendered ) return '';
    $rendered = true;
    return '<section class="hpr-checkout-expectations" aria-labelledby="hpr-checkout-expectations-title"><h3 id="hpr-checkout-expectations-title">What to Expect After Placing Your Order</h3><ul><li><span aria-hidden="true">➜</span><span>You will be securely redirected to complete payment through a trusted third-party provider.</span></li><li><span aria-hidden="true">♙</span><span>First-time purchases may require a quick identity check by the payment provider. Your identification is not shared with our store.</span></li><li><span aria-hidden="true">▣</span><span>A standard debit card typically works best. If a credit card is declined, try a debit card instead.</span></li><li><span aria-hidden="true">♙</span><span>Your payment details are handled by the payment provider; we do not see or store your card information.</span></li><li><span aria-hidden="true">✓</span><span>After payment is complete, you will receive an order confirmation email. Some providers will not redirect you back to this store.</span></li></ul></section>';
}

add_filter( 'render_block_woocommerce/checkout-payment-block', function ( $content, $block ) {
    if ( is_admin() ) return $content;
    return $content . hpr_checkout_expectations_card();
}, 20, 2 );

add_action( 'woocommerce_before_checkout_form', function () {
    if ( ! has_block( 'woocommerce/checkout' ) ) echo hpr_checkout_expectations_card();
}, 20 );
