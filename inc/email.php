<?php
defined( 'ABSPATH' ) || exit;

function hpr_email_logo_url() {
    $logo_id = (int) get_theme_mod( 'custom_logo' );
    $logo = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';
    return $logo ?: get_theme_file_uri( 'assets/images/logo.webp' );
}

function hpr_email_header_markup( $heading = '' ) {
    $heading = $heading ? '<h1 style="margin:28px 0 0;font:700 28px/1.2 Arial,sans-serif;color:#111;">' . esc_html( $heading ) . '</h1>' : '';
    return '<!doctype html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>body{margin:0;background:#f3f1f1;font-family:Arial,sans-serif;color:#111}#wrapper{padding:24px 10px;background:#f3f1f1}#template_container{width:100%;max-width:600px;background:#fff;border:1px solid #ddd;border-radius:12px;overflow:hidden}#body_content{font:16px/1.45 Arial,sans-serif;color:#111}#body_content_inner p{margin:0 0 9px!important;line-height:1.4!important}#body_content_inner p:last-child{margin-bottom:0!important}#body_content_inner{padding-bottom:26px}#body_content_inner h2{font-size:22px;line-height:1.2;margin:14px 0 8px}table.td,table#order_details{border:1px solid #dedbdb;border-radius:12px;border-collapse:separate!important;background:#f6f5f5;padding:10px}table.td td,table.td th,table#order_details td,table#order_details th{padding:7px;border-color:#dedbdb}table#order_details img{max-width:72px;height:auto;border-radius:6px}a{color:#c90020}a.button,.button{display:inline-block;background:#c90020!important;color:#fff!important;border-radius:999px;padding:12px 20px;text-decoration:none;font-weight:bold}</style></head><body style="margin:0;background:#f3f1f1;font-family:Arial,sans-serif;color:#111;"><div id="wrapper" style="padding:24px 10px;background:#f3f1f1;"><table role="presentation" id="outer_wrapper" width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td align="center"><table role="presentation" id="template_container" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;background:#fff;border:1px solid #ddd;border-radius:12px;overflow:hidden;"><tr><td><div style="background:#c90020;padding:10px 18px;text-align:center;color:#fff;font:700 15px Arial,sans-serif;">For laboratory research use only</div><div id="template_header" style="padding:28px 30px 22px;background:#fff;"><img src="' . esc_url( hpr_email_logo_url() ) . '" alt="Hot Peppers Research" width="145" style="display:block;width:145px;max-width:100%;height:auto;border:0;"><div aria-hidden="true" style="height:32px;margin-top:12px;border-top:2px solid #c90020;border-radius:50%;"></div>' . $heading . '</div></td></tr><tr><td id="template_body" style="padding:0 30px;background:#fff;"><div id="body_content" style="font:16px/1.45 Arial,sans-serif;color:#111;"><div id="body_content_inner" style="padding-bottom:26px;">';
}

function hpr_email_footer_markup() {
    $help = home_url( '/contact/' );
    $privacy = get_privacy_policy_url() ?: home_url( '/privacy-policy/' );
    return '</div></div></td></tr><tr><td><div style="padding:13px 22px;background:#111;color:#fff;font:14px Arial,sans-serif;"><span>Hot Peppers Research</span><span style="float:right;"><a href="' . esc_url( $help ) . '" style="color:#fff;text-decoration:none;font-weight:bold;">Help</a>&nbsp;&nbsp;&nbsp;<a href="' . esc_url( $privacy ) . '" style="color:#fff;text-decoration:none;font-weight:bold;">Privacy</a></span></div></td></tr></table></td></tr></table></div></body></html>';
}

/** HTML email shell for HPR account messages that do not pass through WooCommerce. */
function hpr_send_branded_email( $to, $subject, $heading, $body, $button_label = '', $button_url = '' ) {
    $body_html = wp_kses_post( $body );
    if ( $button_label && $button_url ) {
        $body_html .= '<p style="margin:24px 0;"><a href="' . esc_url( $button_url ) . '" style="display:inline-block;padding:13px 22px;border-radius:24px;background:#c90020;color:#fff;text-decoration:none;font:bold 15px Arial,sans-serif;">' . esc_html( $button_label ) . ' →</a></p>';
    }
    $html = hpr_email_header_markup( $heading ) . '<div style="padding:0 30px 30px;font:16px/1.45 Arial,sans-serif;">' . $body_html . '</div>' . hpr_email_footer_markup();
    return wp_mail( sanitize_email( $to ), sanitize_text_field( $subject ), $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
}

/** Replace WooCommerce's default header/footer with the shared HPR email design. */
add_action( 'woocommerce_email', function ( $mailer ) {
    if ( !get_theme_mod('hpr_brand_emails',false) ) return;
    remove_action( 'woocommerce_email_header', array( $mailer, 'email_header' ), 10 );
    remove_action( 'woocommerce_email_footer', array( $mailer, 'email_footer' ), 10 );
    add_action( 'woocommerce_email_header', function ( $heading ) { echo hpr_email_header_markup( $heading ); }, 10, 1 );
    add_action( 'woocommerce_email_footer', function () { echo hpr_email_footer_markup(); }, 10 );
}, 20 );

add_filter( 'woocommerce_email_styles', function ( $css ) {
    if ( !get_theme_mod('hpr_brand_emails',false) ) return $css;
    $css .= 'body{background:#f3f1f1!important}#wrapper{background:#f3f1f1!important;padding:24px 10px!important}#template_container{border:1px solid #ddd!important;border-radius:12px!important;overflow:hidden!important;background:#fff!important}#body_content{background:#fff!important}#body_content_inner{font-family:Arial,sans-serif!important;line-height:1.45!important}#body_content_inner p{margin:0 0 9px!important;line-height:1.4!important}#body_content_inner p:last-child{margin-bottom:0!important}h2,h3{color:#111!important}table.td,table#addresses,table#order_details{border-radius:8px!important}a{color:#c90020}';
    return $css;
} );

/** Ultimate Member provides a separate HTML wrapper; style its body when the plugin is active. */
add_filter( 'um_email_template_html_formatting', function ( $html, $slug, $args ) {
    if ( !get_theme_mod('hpr_brand_emails',false) ) return $html;
    return '<html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>body{margin:0;background:#f3f1f1!important;font-family:Arial,sans-serif;color:#111}p{margin:0 0 9px!important;line-height:1.4!important}a{color:#c90020}</style></head>';
}, 20, 3 );
add_filter( 'um_email_template_body_attrs', function ( $attrs, $slug, $args ) {
    if ( !get_theme_mod('hpr_brand_emails',false) ) return $attrs;
    return 'style="margin:0;padding:24px 10px;background:#f3f1f1;font-family:Arial,sans-serif;color:#111;"';
}, 20, 3 );
add_filter( 'um_email_send_message_content', function ( $message, $slug, $args ) {
    if ( !get_theme_mod('hpr_brand_emails',false) ) return $message;
    if ( ! function_exists( 'UM' ) || ! UM()->options()->get( 'email_html' ) ) return $message;
    $logo = esc_url( hpr_email_logo_url() );
    $message = '<table role="presentation" width="600" align="center" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;background:#fff;border:1px solid #ddd;border-radius:12px;overflow:hidden;"><tr><td style="padding:10px 18px;background:#c90020;text-align:center;color:#fff;font:bold 15px Arial,sans-serif;">For laboratory research use only</td></tr><tr><td style="padding:28px 30px 18px;background:#fff;"><img src="' . $logo . '" alt="Hot Peppers Research" width="145" style="display:block;width:145px;max-width:100%;height:auto;border:0;"><div aria-hidden="true" style="height:28px;margin-top:14px;border-top:2px solid #c90020;border-radius:50%;"></div></td></tr><tr><td style="padding:0 30px 28px;background:#fff;font:15px/1.45 Arial,sans-serif;color:#111;">' . $message . '</td></tr><tr><td style="padding:13px 22px;background:#111;color:#fff;font:14px Arial,sans-serif;">Hot Peppers Research <span style="float:right;"><a href="' . esc_url( home_url( '/contact/' ) ) . '" style="color:#fff;text-decoration:none;font-weight:bold;">Help</a>&nbsp;&nbsp;&nbsp;<a href="' . esc_url( get_privacy_policy_url() ?: home_url( '/privacy-policy/' ) ) . '" style="color:#fff;text-decoration:none;font-weight:bold;">Privacy</a></span></td></tr></table>';
    return $message;
}, 20, 3 );
