<?php
defined( 'ABSPATH' ) || exit;

function hpr_block_config() {
    static $config;
    if ( ! isset( $config ) ) $config = json_decode( file_get_contents( get_theme_file_path( 'demo/blocks.json' ) ), true );
    return is_array( $config ) ? $config : array();
}

function hpr_url( $value ) {
    $value = trim( (string) $value );
    if ( '' === $value ) return home_url( '/' );
    if ( '@' !== $value[0] ) {
        if ( 0 === strpos( $value, '#' ) ) return $value;
        return preg_match( '#^https?://|^mailto:|^tel:|^sms:#i', $value ) ? $value : home_url( '/' . ltrim( $value, '/' ) );
    }
    $key = substr( $value, 1 );
    if ( 'home' === $key || 'index' === $key ) return home_url( '/' );
    if ( 'shop' === $key && function_exists( 'wc_get_page_permalink' ) ) return wc_get_page_permalink( 'shop' );
    if ( 'cart' === $key && function_exists( 'wc_get_cart_url' ) ) return wc_get_cart_url();
    if ( 'account' === $key ) {
        // Keep the customer-facing account centered on WooCommerce orders and addresses.
        // Ultimate Member stays available as the profile management screen.
        if ( function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'myaccount' ) > 0 ) return wc_get_page_permalink( 'myaccount' );
        if ( function_exists( 'um_get_core_page' ) ) {
            $url = um_get_core_page( 'account' );
            if ( $url && untrailingslashit( $url ) !== untrailingslashit( home_url( '/' ) ) ) return $url;
        }
    }
    $paths = array(
        'shop'=>'shop', 'cart'=>'cart', 'account'=>'my-account', 'my-account'=>'my-account',
        'coa'=>'coa', 'fda'=>'fda-disclaimer', 'faq'=>'faq', 'contact'=>'contact-us',
        'privacy'=>'privacy', 'terms'=>'terms-and-conditions-2', 'refunds'=>'refunds-returns-policy',
        'shipping'=>'shipping-policy', 'knowledge'=>'scientific-educational-knowledge-base',
        'legal-notice'=>'legal-notice',
    );
    $path = isset( $paths[$key] ) ? $paths[$key] : $key;
    if ( 0 === strpos( $key, 'knowledge-' ) ) $path = 'scientific-educational-knowledge-base/' . substr( $key, 10 );
    $page = get_page_by_path( $path );
    return $page ? get_permalink( $page ) : home_url( '/' . trim( $path, '/' ) . '/' );
}

function hpr_image_url( $image ) {
    if ( ! is_array( $image ) ) return '';
    if ( ! empty( $image['id'] ) ) {
        $url = wp_get_attachment_image_url( (int) $image['id'], 'large' );
        if ( $url ) return $url;
    }
    if ( ! empty( $image['url'] ) ) return esc_url_raw( $image['url'] );
    $file = isset( $image['file'] ) ? $image['file'] : '';
    if ( ! preg_match( '#^[a-zA-Z0-9_/-]+\.(webp|png|jpe?g|svg)$#i', $file ) || false !== strpos( $file, '..' ) ) return '';
    $media = get_option( 'hpr_demo_media', array() );
    if ( ! empty( $media[$file] ) ) {
        $url = wp_get_attachment_image_url( (int) $media[$file], 'large' );
        if ( $url ) return $url;
    }
    return get_theme_file_uri( 'assets/images/' . $file );
}

function hpr_img( $image, $alt = '', $eager = false ) {
    $url = hpr_image_url( $image );
    if ( ! $url ) return '';
    return '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="' . ( $eager ? 'eager' : 'lazy' ) . '" decoding="async">';
}

function hpr_logo() {
    if ( has_custom_logo() ) {
        $id = (int) get_theme_mod( 'custom_logo' );
        return wp_get_attachment_image( $id, 'full', false, array( 'alt' => get_bloginfo( 'name' ) ) );
    }
    return hpr_img( array( 'file' => 'logo.webp' ), 'Hot Peppers Research', true );
}

function hpr_icon( $name ) {
    $paths = array(
        'document'=>'<path d="M6 3h8l5 5v13H6zM14 3v6h5M9 13h7m-7 4h7"/>',
        'flask'=>'<path d="M9 3h6m-5 0v7l-6 9q-1 2 2 2h12q3 0 2-2l-6-9V3M7 16h10"/>',
        'shield'=>'<path d="m12 3 8 3v6q0 6-8 9-8-3-8-9V6zM8 12l3 3 5-6"/>',
        'truck'=>'<path d="M3 7h11v10H3zM14 10h4l3 4v3h-7M6 19a2 2 0 1 0 4 0 2 2 0 1 0-4 0m10 0a2 2 0 1 0 4 0 2 2 0 1 0-4 0"/>',
        'book'=>'<path d="M12 6q-4-4-10-2v15q6-2 10 2 4-4 10-2V4q-6-2-10 2Zm0 0v15"/>',
        'support'=>'<path d="M3 14v-3a9 9 0 0 1 18 0v3M3 13h3v6H4q-2 0-2-2v-2q0-2 1-2Zm18 0h-3v6h2q2 0 2-2v-2q0-2-1-2ZM19 19q-1 3-6 3"/>',
        'account'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
        'cart'=>'<path d="M2 4h3l3 12h11l3-9H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/>',
        'mail'=>'<rect x="2" y="5" width="20" height="14" rx="2"/><path d="m3 7 9 7 9-7"/>',
        'phone'=>'<path d="m7 3-4 3q-1 1 0 4 3 8 12 12 3 1 4-1l2-4-6-3-2 3q-4-2-6-6l3-2z"/>',
        'pin'=>'<path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
        'search'=>'<circle cx="10.8" cy="10.8" r="6.7"/><path d="m16 16 5 5"/>',
    );
    $path = isset( $paths[$name] ) ? $paths[$name] : $paths['document'];
    return '<svg class="hpr-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}
function hpr_home_icon( $name ) {
    $paths = array(
        'resource-coa' => '<path d="M22 73 33 22q2-7 10-8l42-5-13 54q-2 7-10 8L22 75q-13 1-15 8t11 2q7-3 10-10M85 18l10-1-15 50q-2 6-8 7l-37 4M94 26l8-1-15 45q-2 7-9 8l-38 3"/><path d="m43 28 30-4m-33 13 31-4m-33 13 30-4m-33 13 29-4m-31 13 28-4M5 87c23-16 39-5 60 1s34-7 51-4"/>',
        'resource-research' => '<path d="m56 17 12-12 7 6-12 13m-9-6 8 6-15 22-8-6zM39 41l-5 7 8 6 5-8m29-31c22 18 18 42-2 54l-15 4m12-50c15 15 12 31-2 41l-12 4M23 56h36v6H23zM43 62v12m-13 4q0-5 8-5h32q7 0 9 6l2 5H24z"/><path d="M8 89c20-10 35-10 56-4s36 6 51 1"/>',
        'resource-shipping' => '<path d="M20 57h8l7-29q2-8 10-8h35q8 0 6 9l-6 28h9m-60 0-2 8h12m17 0h20m8-37h12l12 17 4 18H98m-10-29h9l8 12H85z"/><circle cx="47" cy="65" r="8"/><circle cx="90" cy="65" r="8"/><path d="M5 31h24M2 40h23M8 49h15M4 87c23-12 40-10 62-3s34 5 49 0"/>',
    );
    $path = $paths[$name] ?? '';
    return $path ? '<svg class="hpr-home-icon" viewBox="0 0 120 95" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>' : hpr_icon( $name );
}

function hpr_material_icon_cards( $index ) {
    $sets = array(
        array( array('box','Product information'), array('documents','Documentation'), array('support','Support') ),
        array( array('documents','COAs'), array('book','Research guides'), array('support','Support') ),
        array( array('shield','Research use'), array('book','Guidance'), array('documents','Disclaimer') ),
        array( array('truck','Shipping'), array('box','Order handling'), array('support','Support') ),
        array( array('book','Knowledge Base'), array('documents','Documentation'), array('support','Support') ),
    );
    $paths = array(
        'box' => '<path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10"/><path class="accent" d="m8 5 9 4v3"/>',
        'documents' => '<path d="M7 6V4q0-2 2-2h8l5 5v11q0 2-2 2h-2M17 2v5h5M4 8q0-2 2-2h8l5 5v10q0 2-2 2H6q-2 0-2-2zM14 6v5h5"/><path class="accent" d="M8 14h7m-7 4h7"/>',
        'support' => '<path d="M3 14v-3a9 9 0 0 1 18 0v3M3 13h3v6H4q-2 0-2-2v-2q0-2 1-2Zm18 0h-3v6h2q2 0 2-2v-2q0-2-1-2ZM19 19q-1 3-6 3"/><path class="accent" d="M11 22h3"/>',
        'book' => '<path d="M12 6q-4-4-10-2v15q6-2 10 2 4-4 10-2V4q-6-2-10 2Zm0 0v15"/><path class="accent" d="m5 8 4 1m6 0 4-1"/>',
        'shield' => '<path d="m12 2 9 4v6q0 6-9 10-9-4-9-10V6z"/><path class="accent" d="m8 12 3 3 5-6"/>',
        'truck' => '<path d="M2 6h13v12H2zM15 10h4l3 4v4h-7M5 9h7"/><circle cx="7" cy="18" r="2"/><circle cx="19" cy="18" r="2"/>',
    );
    $cards = $sets[(int) $index] ?? $sets[0];
    $html = '<div class="hpr-material-card-row" aria-label="Section highlights">';
    foreach ( $cards as $card ) $html .= '<div class="hpr-material-icon-card"><svg viewBox="0 0 24 24" aria-hidden="true">' . $paths[$card[0]] . '</svg><span>' . esc_html( $card[1] ) . '</span></div>';
    return $html . '</div>';
}

function hpr_resolve_content_urls( $content ) {
    return preg_replace_callback( '/\{\{url:([a-z0-9-]+)\}\}/', function ( $m ) {
        $key = array( 'index'=>'home', 'fda'=>'fda', 'contact'=>'contact' );
        return esc_url( hpr_url( '@' . ( $key[$m[1]] ?? $m[1] ) ) );
    }, $content );
}

add_action( 'init', function () {
    $uri = trailingslashit( get_theme_file_uri( 'assets/js' ) );
    wp_register_script( 'hpr-editor', $uri . 'editor.js', array( 'wp-blocks','wp-element','wp-components','wp-block-editor','wp-i18n' ), '1.0.0', true );
    wp_add_inline_script( 'hpr-editor', 'window.HPRBlockConfig = ' . wp_json_encode( hpr_block_config() ) . ';', 'before' );
    wp_add_inline_script( 'hpr-editor', 'window.HPRThemeImages = ' . wp_json_encode( trailingslashit( get_theme_file_uri( 'assets/images' ) ) ) . ';', 'before' );
    // Version the frontend behavior by file content so browsers refresh it when
    // interactive blocks (search, sliders, lightboxes) change between deploys.
    wp_register_script( 'hpr-view', $uri . 'view.js', array(), (string) filemtime( get_theme_file_path( 'assets/js/view.js' ) ), true );
    foreach ( hpr_block_config() as $name => $spec ) {
        $attributes = array();
        foreach ( $spec['fields'] as $key => $field ) {
            $attributes[$key] = array( 'type' => $field['type'], 'default' => $field['default'] );
        }
        register_block_type( 'hpr/' . $name, array(
            'api_version' => 3, 'attributes' => $attributes, 'editor_script' => 'hpr-editor',
            'render_callback' => 'hpr_render_block',
            'supports' => array( 'html' => false, 'multiple' => true ),
        ) );
    }
} );

function hpr_render_block( $a, $content, $block ) {
    $name = substr( $block->name, 4 );
    $bg = isset( $a['background'] ) ? sanitize_hex_color( $a['background'] ) : '';
    $fg = isset( $a['foreground'] ) ? sanitize_hex_color( $a['foreground'] ) : '';
    $style = ( $bg ? '--hpr-bg:' . $bg . ';' : '' ) . ( $fg ? '--hpr-fg:' . $fg . ';' : '' );
    if ( isset( $a['headingSize'] ) ) $style .= '--hpr-heading-size:' . max( 26, min( 110, (int) $a['headingSize'] ) ) . 'px;';
    if ( ! empty( $a['accentColor'] ) && sanitize_hex_color( $a['accentColor'] ) ) $style .= '--hpr-accent:' . sanitize_hex_color( $a['accentColor'] ) . ';';
    $wrap = get_block_wrapper_attributes( array( 'class' => 'hpr-block hpr-' . $name, 'style' => $style ) );
    ob_start();
    if ( 'ticker' === $name && function_exists( 'hpr_ticker_is_visible' ) && ! hpr_ticker_is_visible() ) {
        ob_end_clean();
        return '';
    }
    if ( 'notice' === $name ) {
        $variant = in_array( $a['variant'] ?? '', array( 'warning', 'note' ), true ) ? $a['variant'] : 'warning';
        $notice_wrap = get_block_wrapper_attributes( array( 'class' => 'hpr-block hpr-notice hpr-notice--' . $variant, 'style' => $style ) );
        echo '<aside ' . $notice_wrap . ' role="note">';
        if ( ! empty( $a['title'] ) ) echo '<h2>' . esc_html( $a['title'] ) . '</h2>';
        echo '<div class="hpr-notice-text">' . wp_kses_post( wpautop( (string) ( $a['text'] ?? '' ) ) ) . '</div></aside>';
    } elseif ( 'info-card' === $name ) {
        $rows = array_values( array_filter( is_array( $a['rows'] ?? null ) ? $a['rows'] : array(), function ( $row ) { return is_array( $row ) && ! empty( $row['label'] ); } ) );
        $has_values = (bool) array_filter( $rows, function ( $row ) { return ! empty( $row['value'] ); } );
        $preview_url = hpr_image_url( $a['image'] ?? array() );
        $card_wrap = get_block_wrapper_attributes( array(
            'class' => 'hpr-block hpr-info-card' . ( $preview_url ? ' hpr-info-card--has-preview' : '' ),
            'style' => $style,
        ) );
        echo '<section ' . $card_wrap . '><div class="hpr-info-card-heading"><h2>' . esc_html( $a['title'] ?? '' ) . '</h2>';
        if ( ! empty( $a['description'] ) ) echo '<p class="hpr-info-card-intro">' . esc_html( $a['description'] ) . '</p>';
        echo '</div>';
        if ( $preview_url ) {
            wp_enqueue_script( 'hpr-view' );
            echo '<button type="button" class="hpr-info-card-preview" data-hpr-lightbox-src="' . esc_url( $preview_url ) . '" data-hpr-lightbox-alt="' . esc_attr( $a['title'] ?? 'Certificate preview' ) . '" aria-label="View document: ' . esc_attr( $a['title'] ?? 'certificate' ) . '">';
            echo hpr_icon( 'document' ) . '<span class="hpr-info-card-preview-label">View document</span></button>';
        }
        if ( $has_values ) {
            echo '<dl class="hpr-info-card-rows">';
            foreach ( $rows as $row ) echo '<div><dt>' . esc_html( $row['label'] ) . '</dt><dd>' . esc_html( $row['value'] ?? '' ) . '</dd></div>';
            echo '</dl>';
        } else {
            echo '<ul class="hpr-info-card-rows">';
            foreach ( $rows as $row ) echo '<li>' . esc_html( $row['label'] ) . '</li>';
            echo '</ul>';
        }
        echo '</section>';
    } elseif ( 'section-nav' === $name ) {
        $items = is_array( $a['items'] ?? null ) ? $a['items'] : array();
        $nav_wrap = get_block_wrapper_attributes( array( 'class' => 'hpr-block hpr-section-nav', 'style' => $style ) );
        echo '<nav ' . $nav_wrap . ' aria-label="' . esc_attr( $a['title'] ?: 'On this page' ) . '">';
        echo '<h2>' . esc_html( $a['title'] ?: 'On this page' ) . '</h2><div class="hpr-section-nav-links">';
        foreach ( $items as $item ) {
            if ( ! is_array( $item ) || empty( $item['title'] ) || empty( $item['anchor'] ) ) continue;
            $anchor = sanitize_title( ltrim( (string) $item['anchor'], '#' ) );
            if ( '' === $anchor ) continue;
            echo '<a href="#' . esc_attr( $anchor ) . '">' . esc_html( $item['title'] ) . '</a>';
        }
        echo '</div></nav>';
    } elseif ( 'knowledge-search' === $name ) {
        wp_enqueue_script( 'hpr-view' );
        echo '<form class="hpr-knowledge-search" role="search" data-hpr-knowledge-search><label>' . esc_html( $a['label'] ?: 'Search topics' ) . '<input type="search" placeholder="' . esc_attr( $a['placeholder'] ?: 'Search topics...' ) . '" autocomplete="off" data-hpr-knowledge-query></label><button type="submit" class="hpr-button">Search</button><p class="hpr-knowledge-search-empty" data-hpr-knowledge-empty hidden>No matching topics.</p></form>';
    } elseif ( 'faq' === $name ) {
        wp_enqueue_script( 'hpr-view' );
        echo '<section ' . $wrap . ' data-hpr-faq><h2>' . esc_html( $a['title'] ) . '</h2>';
        echo '<label>Search questions<input type="search" placeholder="Search FAQ…" data-faq-search></label><div class="hpr-faq-list">';
        foreach ( $a['items'] as $item ) {
            echo '<details><summary>' . esc_html( $item['title'] ?? '' ) . '</summary>' . wp_kses_post( hpr_resolve_content_urls( $item['body'] ?? '' ) ) . '</details>';
        }
        echo '</div><p data-faq-empty hidden>No matching questions.</p><a class="hpr-button" href="' . esc_url( hpr_url( $a['contactUrl'] ) ) . '">Contact us →</a></section>';
    } elseif ( 'contact-info' === $name ) {
        echo '<aside ' . $wrap . '>';
        echo '<div>' . hpr_icon( 'mail' ) . '<span><strong>Email</strong><a href="mailto:' . esc_attr( sanitize_email( $a['email'] ) ) . '">' . esc_html( $a['email'] ) . '</a></span></div>';
        $phone = preg_replace( '/[^0-9+]/', '', $a['phone'] );
        echo '<div>' . hpr_icon( 'phone' ) . '<span><strong>Phone</strong><a href="tel:' . esc_attr( $phone ) . '">' . esc_html( $a['phone'] ) . '</a></span></div>';
        if ( $a['address'] ) echo '<div>' . hpr_icon( 'pin' ) . '<span><strong>Address</strong>' . nl2br( esc_html( $a['address'] ) ) . '</span></div>';
        echo '</aside>';
    } elseif ( 'product-referral' === $name ) {
        if ( class_exists( 'HPR_Referral' ) && is_callable( array( 'HPR_Referral', 'render_for_product' ) ) && function_exists( 'is_product' ) && is_product() ) {
            HPR_Referral::render_for_product();
        }
    } elseif ( 'page-heading' === $name ) {
        $slug = (string) get_post_field( 'post_name', get_queried_object_id() );
        $art = array(
            'contact-us'=>'contact-title.webp', 'faq'=>'faq-title.webp', 'coa'=>'coa-researchers.webp',
            'fda-disclaimer'=>'fda-researchers.webp', 'scientific-educational-knowledge-base'=>'knowledge-banner.webp',
            'my-account'=>'account/dashboard.webp', 'account'=>'account/dashboard.webp',
        );
        $policy_icons = array( 'privacy'=>'shield', 'terms-and-conditions-2'=>'document', 'refunds-returns-policy'=>'document',
            'shipping-policy'=>'truck', 'legal-notice'=>'shield' );
        $page_id = get_queried_object_id();
        $custom_title = trim( (string) ( $a['title'] ?: get_post_meta( $page_id, '_hpr_heading_title', true ) ) );
        $has_custom_title = '' !== $custom_title;
        $title = $has_custom_title ? $custom_title : get_the_title( $page_id );
        $heading_defaults = array(
            'contact-us' => array( 'title' => 'Contact', 'accent' => 'us' ),
            'faq' => array( 'title' => 'Frequently Asked', 'accent' => 'Questions' ),
            'coa' => array( 'title' => 'Certificate of Analysis', 'accent' => '(COA)' ),
            'fda-disclaimer' => array( 'title' => 'FDA & Regulatory', 'accent' => 'Disclaimer' ),
            'scientific-educational-knowledge-base' => array( 'title' => 'Knowledge', 'accent' => 'Base' ),
        );
        $accent_text = trim( (string) get_post_meta( $page_id, '_hpr_heading_accent', true ) );
        if ( '' === $accent_text ) $accent_text = trim( (string) ( $a['accent'] ?? '' ) );
        if ( isset( $heading_defaults[$slug] ) ) {
            if ( ! $has_custom_title ) $title = $heading_defaults[$slug]['title'];
            if ( '' === $accent_text ) $accent_text = $heading_defaults[$slug]['accent'];
        }
        $descriptions = array( 'contact-us'=>'Get help with documentation, orders or your account.',
            'coa'=>'Hot Peppers – Peptide Research', 'faq'=>'Find answers about research materials, documentation and orders.',
            'fda-disclaimer'=>'Hot Peppers Research',
            'terms-and-conditions-2'=>'Terms of service for Hot Peppers – Peptide Research.',
            'privacy'=>'How we collect, use and protect your information.',
            'refunds-returns-policy'=>'Order cancellations, returns and refund information.',
            'shipping-policy'=>'Shipping & Delivery Policy · Hot Peppers Research (HPR)',
            'scientific-educational-knowledge-base'=>'RESEARCH · DISCOVER · ADVANCE  Access guides, documentation, and key information for our research materials.',
            'peptide-science-fundamentals'=>'Explore amino acids, peptide bonds, molecular structures, and the foundational chemistry of peptides.',
            'research-compounds'=>'Learn about the chemical characteristics, molecular properties, and analytical considerations of individual research compounds.',
            'analytical-testing-quality'=>'Understand chromatography, mass spectrometry, purity evaluation, identity testing, and Certificates of Analysis.',
            'laboratory-methods'=>'Explore lyophilization, laboratory storage, sample stability, and general laboratory handling principles.',
            'research-integrity'=>'Learn about scientific documentation, reproducibility, experimental controls, and responsible research practices.',
            'scientific-terminology'=>'A reference library explaining commonly used terms in peptide chemistry, analytical testing, and laboratory science.' );
        $description = $a['description'] ?: ( get_post_meta( $page_id, '_hpr_heading_description', true ) ?: ( $descriptions[$slug] ?? '' ) );
        $heading_modifier = array( 'contact-us'=>'contact', 'faq'=>'faq', 'fda-disclaimer'=>'fda', 'coa'=>'coa',
            'terms-and-conditions-2'=>'legal', 'privacy'=>'legal', 'refunds-returns-policy'=>'legal',
            'shipping-policy'=>'legal', 'scientific-educational-knowledge-base'=>'knowledge',
            'peptide-science-fundamentals'=>'knowledge', 'research-compounds'=>'knowledge',
            'analytical-testing-quality'=>'knowledge', 'laboratory-methods'=>'knowledge',
            'research-integrity'=>'knowledge', 'scientific-terminology'=>'knowledge' );
        $heading_class = 'hpr-block hpr-page-heading' . ( isset( $heading_modifier[$slug] ) ? ' hpr-page-heading--' . $heading_modifier[$slug] : '' );
        $heading_wrap = get_block_wrapper_attributes( array( 'class' => $heading_class, 'style' => $style ) );
        if ( '' !== $accent_text ) {
            $heading_break = 'contact-us' === $slug ? ' ' : '<br>';
            $heading_markup = esc_html( $title ) . $heading_break . '<span class="hpr-heading-accent">' . esc_html( $accent_text ) . '</span>';
        } else {
            $heading_markup = esc_html( $title );
        }
        echo '<section ' . $heading_wrap . '><div class="hpr-container hpr-page-heading-inner"><div><h1>' . $heading_markup . '</h1>';
        if ( $description ) echo '<p>' . esc_html( $description ) . '</p>';
        echo '</div>';
        if ( $a['showArt'] && '1' !== get_post_meta( $page_id, '_hpr_heading_hide_art', true ) ) {
            $custom = $a['image'];
            if ( empty( $custom['id'] ) && empty( $custom['url'] ) ) $custom['id'] = (int) get_post_meta( $page_id, '_hpr_heading_image', true );
            if ( ! empty( $custom['id'] ) || ! empty( $custom['url'] ) ) echo hpr_img( $custom, '' );
            elseif ( isset( $art[$slug] ) ) echo hpr_img( array( 'file'=>$art[$slug] ), '' );
            elseif ( isset( $policy_icons[$slug] ) ) echo '<span class="hpr-policy-icon">' . hpr_icon( $policy_icons[$slug] ) . '</span>';
        }
        echo '</div></section>';
    } elseif ( 'announcement' === $name ) {
        $size = max( 10, min( 40, (int) $a['fontSize'] ) );
        echo '<div ' . $wrap . '><div class="hpr-top-line hpr-container" style="font-size:' . $size . 'px"><span>' . esc_html( $a['text'] ) . '</span></div></div>';
    } elseif ( 'brand' === $name ) {
        $width = max( 60, min( 350, (int) $a['width'] ) );
        $image = $a['image'];
        $logo = ( ! empty( $image['id'] ) || ! empty( $image['url'] ) ) ? hpr_img( $image, get_bloginfo( 'name' ), true ) : hpr_logo();
        echo '<div ' . $wrap . '><a style="--hpr-logo-width:' . $width . 'px" href="' . esc_url( hpr_url( $a['url'] ) ) . '">' . $logo . '</a></div>';
    } elseif ( 'actions' === $name ) {
        echo '<div ' . $wrap . '>';
        if ( ! empty( $a['showAccount'] ) ) {
            $url = hpr_url( $a['accountUrl'] ? $a['accountUrl'] : '@account' );
            echo '<a class="hpr-icon-button" aria-label="' . esc_attr__( 'Account', 'hpr-theme' ) . '" href="' . esc_url( $url ) . '">' . hpr_icon( 'account' ) . '</a>';
        }
        if ( ! empty( $a['showCart'] ) ) {
            if ( empty( $a['cartUrl'] ) && class_exists( 'WooCommerce' ) ) {
                echo do_blocks( '<!-- wp:woocommerce/mini-cart /-->' );
            } else {
                $url = hpr_url( $a['cartUrl'] ? $a['cartUrl'] : '@cart' );
                echo '<a class="hpr-icon-button" aria-label="' . esc_attr__( 'Cart', 'hpr-theme' ) . '" href="' . esc_url( $url ) . '">' . hpr_icon( 'cart' ) . '</a>';
            }
        }
        echo '</div>';
    } elseif ( 'ticker' === $name ) {
        $speed = max( 5, min( 120, (int) $a['speed'] ) );
        $size = max( 10, min( 32, (int) $a['fontSize'] ) );
        if ( $a['animate'] ) wp_enqueue_script( 'hpr-view' );
        echo '<div ' . $wrap . '><div class="hpr-container"><div class="hpr-ticker-track' . ( $a['animate'] ? ' is-animated' : '' ) . '" style="--hpr-duration:' . $speed . 's;font-size:' . $size . 'px">';
        for ( $i = 0; $i < ( $a['animate'] ? 2 : 1 ); $i++ ) {
            echo '<div class="hpr-ticker-set"' . ( $i ? ' aria-hidden="true"' : '' ) . '>';
            foreach ( $a['lines'] as $line ) echo '<span><i aria-hidden="true"></i>' . esc_html( $line ) . '</span>';
            echo '</div>';
        }
        echo '</div>';
        if ( $a['animate'] ) echo '<button type="button" class="hpr-ticker-pause" aria-label="Pause scrolling text" aria-pressed="false">Ⅱ</button>';
        echo '</div></div>';
    } elseif ( 'shop-heading' === $name ) {
        $title = $a['title'] ?? 'Shop';
        if ( function_exists( 'is_product_category' ) && is_product_category() ) {
            $category = get_queried_object();
            if ( $category instanceof WP_Term ) $title = $category->name;
        }
        echo '<header ' . $wrap . '><h1>' . esc_html( $title ) . '</h1><p>' . esc_html( $a['subtitle'] ?? 'Research compounds' ) . '</p></header>';
    } elseif ( 'product-meta' === $name ) {
        $product = function_exists( 'wc_get_product' ) ? wc_get_product( get_the_ID() ) : false;
        if ( $product ) {
            $taxonomy = taxonomy_exists( 'pa_vial-weight' ) ? 'pa_vial-weight' : ( taxonomy_exists( 'pa_weight' ) ? 'pa_weight' : '' );
            $weights = $taxonomy ? wp_get_post_terms( $product->get_id(), $taxonomy, array( 'fields'=>'names' ) ) : array();
            if ( is_array( $weights ) && ! is_wp_error( $weights ) ) {
                usort( $weights, function ( $left, $right ) {
                    preg_match( '/[0-9]+(?:[.,][0-9]+)?/', $left, $l );
                    preg_match( '/[0-9]+(?:[.,][0-9]+)?/', $right, $r );
                    return (float) str_replace( ',', '.', $l[0] ?? '0' ) <=> (float) str_replace( ',', '.', $r[0] ?? '0' );
                } );
            }
            $weight = is_array( $weights ) && ! is_wp_error( $weights ) && $weights ? reset( $weights ) : '';
            echo '<p ' . $wrap . '>' . esc_html( $weight ? $weight . ' · Lyophilized powder' : 'Lyophilized powder' ) . '</p>';
        }
    } elseif ( 'hero' === $name ) {
        wp_enqueue_script( 'hpr-view' );
        $slides = array_values( array_filter( $a['slides'], 'is_array' ) );
        $interval = max( 3, min( 60, (int) $a['interval'] ) );
        echo '<section ' . $wrap . ' data-hpr-slider data-interval="' . $interval . '" data-autoplay="' . ( $a['autoplay'] ? '1' : '0' ) . '"><div class="hpr-container">';
        foreach ( $slides as $i => $slide ) {
            echo '<div class="hpr-slide' . ( ! empty( $slide['reverse'] ) ? ' is-reversed' : '' ) . '" data-hpr-slide' . ( $i ? ' hidden' : '' ) . '>';
            echo '<div class="hpr-slide-copy"><h1>' . esc_html( $slide['title'] ?? '' ) . ' <em>' . esc_html( $slide['accent'] ?? '' ) . '</em>';
            if ( ! empty( $slide['suffix'] ) ) echo '<br>' . esc_html( $slide['suffix'] );
            echo '</h1><p class="hpr-motto">';
            foreach ( explode( '|', $slide['motto'] ?? '' ) as $word ) if ( trim( $word ) ) echo '<span>' . esc_html( trim( $word ) ) . '</span>';
            echo '</p><p>' . esc_html( $slide['description'] ?? '' ) . '</p>';
            if ( ! empty( $slide['label'] ) ) echo '<a class="hpr-button" href="' . esc_url( hpr_url( $slide['url'] ?? '@shop' ) ) . '">' . esc_html( $slide['label'] ) . ' <span aria-hidden="true">→</span></a>';
            echo '</div><div class="hpr-slide-art">' . hpr_img( $slide['image'] ?? array(), '', 0 === $i ) . '</div></div>';
        }
        if ( count( $slides ) > 1 ) {
            echo '<div class="hpr-slider-controls"><button type="button" data-step="-1" aria-label="Previous slide">←</button>';
            foreach ( $slides as $i => $slide ) echo '<button type="button" class="hpr-dot' . ( 0 === $i ? ' is-active' : '' ) . '" data-index="' . $i . '" aria-label="Slide ' . ( $i + 1 ) . '"' . ( 0 === $i ? ' aria-current="true"' : '' ) . '></button>';
            echo '<button type="button" data-step="1" aria-label="Next slide">→</button><button type="button" class="hpr-pause" data-pause aria-label="Pause slideshow">Ⅱ</button></div>';
        }
        echo '</div></section>';
    } elseif ( 'divider' === $name ) {
        $color = sanitize_hex_color( $a['color'] ) ?: '#c90020';
        echo '<div ' . $wrap . ' aria-hidden="true"><svg viewBox="0 0 1200 56" preserveAspectRatio="none"><path d="M-5 43 C290 -36 710 110 1205 9" stroke="' . esc_attr( $color ) . '" fill="none" stroke-width="2" vector-effect="non-scaling-stroke"/></svg></div>';
    } elseif ( 'featured' === $name ) {
        $anchor = sanitize_title( $a['anchor'] );
        $card_bg = sanitize_hex_color( $a['cardBackground'] ) ?: '#e8e8e8';
        $columns = max( 1, min( 4, (int) $a['columns'] ) );
        echo '<section ' . $wrap . ' id="' . esc_attr( $anchor ) . '"><div class="hpr-container"><h2>' . esc_html( $a['title'] ) . '</h2>';
        if ( $a['showDescription'] ) echo '<p class="hpr-intro">' . esc_html( $a['description'] ) . '</p>';
        echo '<div class="hpr-feature-grid" style="--hpr-columns:' . $columns . ';--hpr-card-bg:' . esc_attr( $card_bg ) . '">';
        $limit = max( 1, min( 8, (int) $a['limit'] ) );
        $products = array();
        if ( function_exists( 'wc_get_products' ) ) {
            $ids = array_filter( array_map( 'absint', explode( ',', $a['productIds'] ) ) );
            $args = array( 'status'=>'publish', 'limit'=>$limit );
            if ( $ids ) { $args['include'] = $ids; $args['orderby'] = 'include'; }
            else $args['featured'] = true;
            $products = wc_get_products( $args );
            if ( ! $products && ! $ids ) $products = wc_get_products( array( 'status'=>'publish', 'limit'=>$limit, 'orderby'=>'date', 'order'=>'DESC' ) );
        }
        foreach ( $products as $product ) {
            echo '<a class="hpr-feature-card" href="' . esc_url( $product->get_permalink() ) . '">' . $product->get_image( 'hpr-card', array( 'loading'=>'lazy' ) );
            echo '<span><strong>' . esc_html( $product->get_name() ) . '</strong>';
            if ( $a['showPrice'] ) echo '<small>' . wp_kses_post( $product->get_price_html() ) . '</small>';
            echo '<span class="hpr-view-link">View product →</span></span></a>';
        }
        if ( ! $products ) {
            foreach ( array_slice( array( array( '5-Amino','shop/5-amino.webp' ), array( 'Adamax','shop/adamax.webp' ) ), 0, $limit ) as $sample ) {
                echo '<a class="hpr-feature-card" href="' . esc_url( hpr_url( '@shop' ) ) . '">' . hpr_img( array( 'file'=>$sample[1] ), '' );
                echo '<span><strong>' . esc_html( $sample[0] ) . '</strong><small>Demo preview</small><span class="hpr-view-link">Browse shop →</span></span></a>';
            }
        }
        echo '</div></div></section>';
    } elseif ( 'catalog-filters' === $name ) {
        $action = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : hpr_url( '@shop' );
        wp_enqueue_script( 'hpr-catalog-filters' );
        $filters_id = wp_unique_id( 'hpr-catalog-filters-' );
        echo '<aside ' . $wrap . '><h2 class="hpr-catalog-filters-heading"><button type="button" class="hpr-catalog-filters-toggle" aria-expanded="true" aria-controls="' . esc_attr( $filters_id ) . '"><span>' . esc_html( $a['title'] ) . '</span><span class="hpr-catalog-filters-icon" aria-hidden="true">−</span></button></h2><div id="' . esc_attr( $filters_id ) . '" class="hpr-catalog-filters-content"><form method="get" action="' . esc_url( $action ) . '">';
        if ( ! empty( $a['showSearch'] ) ) {
            $search = isset( $_GET['hpr_search'] ) && is_scalar( $_GET['hpr_search'] ) ? sanitize_text_field( wp_unslash( $_GET['hpr_search'] ) ) : '';
            echo '<label>Search products<input type="search" name="hpr_search" value="' . esc_attr( $search ) . '" placeholder="Search compounds"></label>';
        }
        if ( $a['showCategory'] && taxonomy_exists( 'product_cat' ) ) {
            $terms = get_terms( array( 'taxonomy'=>'product_cat', 'hide_empty'=>true ) );
            $selected = isset( $_GET['hpr_category'] ) ? sanitize_title( wp_unslash( $_GET['hpr_category'] ) ) : '';
            echo '<label>Category<select name="hpr_category"><option value="">All categories</option>';
            if ( ! is_wp_error( $terms ) ) foreach ( $terms as $term ) echo '<option value="' . esc_attr( $term->slug ) . '"' . selected( $selected, $term->slug, false ) . '>' . esc_html( 'uncategorized' === $term->slug ? 'Other compounds' : $term->name ) . '</option>';
            echo '</select></label>';
        }
        if ( ! empty( $a['showVialWeight'] ) ) {
            $taxonomy = taxonomy_exists( 'pa_vial-weight' ) ? 'pa_vial-weight' : ( taxonomy_exists( 'pa_weight' ) ? 'pa_weight' : '' );
            $terms = $taxonomy ? get_terms( array( 'taxonomy'=>$taxonomy, 'hide_empty'=>true ) ) : array();
            $selected = isset( $_GET['hpr_vial_weight'] ) ? sanitize_title( wp_unslash( $_GET['hpr_vial_weight'] ) ) : '';
            echo '<label>Vial weight<select name="hpr_vial_weight"><option value="">Any weight</option>';
            if ( $taxonomy && ! is_wp_error( $terms ) && $terms ) foreach ( $terms as $term ) echo '<option value="' . esc_attr( $term->slug ) . '"' . selected( $selected, $term->slug, false ) . '>' . esc_html( $term->name ) . '</option>';
            else foreach ( array( '5-mg'=>'5 mg', '10-mg'=>'10 mg', '20-mg'=>'20 mg', '50-mg'=>'50 mg' ) as $slug=>$label ) echo '<option value="' . esc_attr( $slug ) . '"' . selected( $selected, $slug, false ) . '>' . esc_html( $label ) . '</option>';
            echo '</select></label>';
        }
        if ( $a['showPrice'] ) {
            foreach ( array( 'min_price'=>'Minimum price', 'max_price'=>'Maximum price' ) as $key=>$label ) {
                $raw = isset( $_GET[$key] ) && is_scalar( $_GET[$key] ) ? wp_unslash( $_GET[$key] ) : '';
                $value = is_numeric( $raw ) ? (string) max( 0, (float) $raw ) : '';
                echo '<label>' . esc_html( $label ) . '<input type="number" min="0" step="0.01" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '"></label>';
            }
        }
        if ( $a['showStock'] ) echo '<label class="hpr-filter-check"><input type="checkbox" name="hpr_stock" value="1"' . checked( isset( $_GET['hpr_stock'] ) && '1' === $_GET['hpr_stock'], true, false ) . '> In stock only</label>';
        echo '<button type="submit" class="hpr-button">Apply filters →</button><a class="hpr-catalog-clear" href="' . esc_url( $action ) . '">Clear filters</a></form></div></aside>';
    } elseif ( 'materials' === $name ) {
        wp_enqueue_script( 'hpr-view' );
        $uid = wp_unique_id( 'hpr-tabs-' );
        echo '<section ' . $wrap . ' data-hpr-tabs><div class="hpr-container"><h2>' . esc_html( $a['title'] ) . '</h2><div class="hpr-tabs-layout"><div role="tablist" aria-label="' . esc_attr( $a['title'] ) . '" aria-orientation="vertical">';
        foreach ( $a['items'] as $i => $item ) {
            echo '<button type="button" role="tab" id="' . esc_attr( $uid . '-tab-' . $i ) . '" aria-controls="' . esc_attr( $uid . '-panel-' . $i ) . '" aria-selected="' . ( 0 === $i ? 'true' : 'false' ) . '" tabindex="' . ( 0 === $i ? '0' : '-1' ) . '">' . hpr_icon( $item['icon'] ?? 'document' ) . esc_html( $item['title'] ?? '' ) . '</button>';
        }
        echo '</div><div class="hpr-tab-panels">';
        foreach ( $a['items'] as $i => $item ) {
            echo '<div role="tabpanel" id="' . esc_attr( $uid . '-panel-' . $i ) . '" aria-labelledby="' . esc_attr( $uid . '-tab-' . $i ) . '" tabindex="0"' . ( $i ? ' hidden' : '' ) . '>';
            echo wp_kses_post( $item['body'] ?? '' ) . hpr_material_icon_cards( $i ) . '</div>';
        }
        echo '</div></div></div></section>';
    } elseif ( 'resources' === $name ) {
        echo '<section ' . $wrap . ' id="' . esc_attr( sanitize_title( $a['anchor'] ) ) . '"><div class="hpr-container"><h2>' . esc_html( $a['title'] ) . '</h2><p class="hpr-intro">' . esc_html( $a['description'] ) . '</p><div class="hpr-resource-grid">';
        foreach ( $a['items'] as $index => $item ) {
            $icon = $item['icon'] ?? 'document';
            $legacy_home_icons = array( 0=>'resource-coa', 1=>'resource-research', 2=>'resource-shipping' );
            if ( isset( $legacy_home_icons[$index] ) && in_array( $icon, array( 'document', 'flask', 'truck' ), true ) ) $icon = $legacy_home_icons[$index];
            echo '<a href="' . esc_url( hpr_url( $item['url'] ?? '@contact' ) ) . '">' . hpr_home_icon( $icon ) . '<span><strong>' . esc_html( $item['title'] ?? '' ) . '</strong><small>' . esc_html( $item['description'] ?? '' ) . '</small></span></a>';
        }
        echo '</div></div></section>';
    } elseif ( 'knowledge' === $name ) {
        echo '<section ' . $wrap . '><div class="hpr-container"><div class="hpr-knowledge-inner"><div><h2>' . esc_html( $a['title'] ) . '</h2><p>' . esc_html( $a['description'] ) . '</p><a class="hpr-button" href="' . esc_url( hpr_url( $a['url'] ) ) . '">' . esc_html( $a['label'] ) . ' →</a></div>' . hpr_img( $a['image'], '' ) . '</div></div></section>';
    } elseif ( 'footer' === $name ) {
        echo '<div ' . $wrap . '><div class="hpr-container hpr-footer-grid"><a class="hpr-footer-logo" href="' . esc_url( home_url( '/' ) ) . '">' . hpr_logo() . '</a>';
        echo '<section><h2>' . esc_html( $a['helpTitle'] ) . '</h2><nav aria-label="Help and policies">';
        foreach ( $a['links'] as $link ) echo '<a href="' . esc_url( hpr_url( $link['url'] ?? '' ) ) . '">' . esc_html( $link['title'] ?? '' ) . '</a>';
        echo '</nav></section><section><h2>' . esc_html( $a['contactTitle'] ) . '</h2><a href="mailto:' . esc_attr( sanitize_email( $a['email'] ) ) . '">' . esc_html( $a['email'] ) . '</a>';
        $phone = preg_replace( '/[^0-9+]/', '', $a['phone'] );
        echo '<p><a href="tel:' . esc_attr( $phone ) . '">Call</a> or <a href="sms:' . esc_attr( $phone ) . '">Text: ' . esc_html( $a['phone'] ) . '</a></p><a href="' . esc_url( hpr_url( $a['contactUrl'] ) ) . '">Contact us →</a></section>';
        echo '<section><h2>' . esc_html( $a['newsletterTitle'] ) . '</h2>';
        if ( $a['newsletterShortcode'] ) echo do_shortcode( $a['newsletterShortcode'] );
        elseif ( shortcode_exists( 'jetpack_subscription_form' ) ) echo do_shortcode( '[jetpack_subscription_form show_only_email_and_button="true" submit_button_text="Subscribe"]' );
        else echo '<p><a href="' . esc_url( hpr_url( $a['contactUrl'] ) ) . '">Contact us about subscriptions →</a></p>';
        echo '</section></div><div class="hpr-footer-bottom"><div class="hpr-container"><p>' . esc_html( $a['brandLine'] ) . '</p><p>' . esc_html( $a['copyright'] ) . '</p></div></div></div>';
    }
    return ob_get_clean();
}
