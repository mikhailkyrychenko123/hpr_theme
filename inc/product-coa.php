<?php
defined( 'ABSPATH' ) || exit;

function hpr_coa_fields() {
    return array(
        'sample' => 'Sample / dosage', 'laboratory' => 'Laboratory', 'lot' => 'Lot / batch',
        'accession' => 'Accession number', 'search_code' => 'Search code',
        'received' => 'Received date', 'reported' => 'Reported date', 'purity' => 'Purity',
        'identity' => 'Identity', 'net_content' => 'Net content', 'appearance' => 'Appearance',
        'method' => 'Analytical method', 'document' => 'Original certificate URL (image or PDF)',
    );
}

function hpr_coa_layouts() {
    return array( 'table' => 'Laboratory table', 'cards' => 'Key result cards', 'document' => 'Certificate preview' );
}

function hpr_coa_records( $id ) {
    $rows = get_post_meta( $id, '_hpr_coa_records', true );
    if ( ! is_array( $rows ) ) return array();
    return array_values( array_filter( $rows, function ( $row ) {
        return is_array( $row ) && ! empty( $row['sample'] ) && ! empty( $row['document'] ) && ! empty( $row['verified'] );
    } ) );
}

add_filter( 'woocommerce_product_data_tabs', function ( $tabs ) {
    $tabs['hpr_coa'] = array( 'label' => 'Certificate of Analysis', 'target' => 'hpr_coa_panel', 'priority' => 86 );
    return $tabs;
} );

function hpr_coa_admin_row( $row, $index ) {
    ?>
    <fieldset class="hpr-coa-admin-row" style="margin:16px;padding:12px;border:1px solid #ddd">
        <legend>Certificate</legend>
        <?php foreach ( hpr_coa_fields() as $key => $label ) : ?>
        <p class="form-field"><label><?php echo esc_html( $label ); ?></label>
            <input type="<?php echo 'document' === $key ? 'url' : 'text'; ?>" data-coa-field="<?php echo esc_attr( $key ); ?>" name="hpr_coa_records[<?php echo esc_attr( $index ); ?>][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $row[$key] ?? '' ); ?>" class="short">
            <?php if ( 'document' === $key ) : ?><button type="button" class="button hpr-coa-media">Select / upload file</button><?php endif; ?>
        </p>
        <?php endforeach; ?>
        <p class="form-field"><label><input type="checkbox" data-coa-field="verified" name="hpr_coa_records[<?php echo esc_attr( $index ); ?>][verified]" value="1" <?php checked( ! empty( $row['verified'] ) ); ?>> Confirmed match</label> I have checked the original document against this product and dosage.</p>
        <p class="form-field"><button type="button" class="button hpr-coa-remove">Remove certificate</button></p>
    </fieldset>
    <?php
}

add_action( 'woocommerce_product_data_panels', function () {
    global $post;
    $id = $post->ID;
    $rows = get_post_meta( $id, '_hpr_coa_records', true );
    $rows = is_array( $rows ) ? array_values( $rows ) : array();
    $layout = get_post_meta( $id, '_hpr_coa_layout', true ) ?: 'table';
    ?>
    <div id="hpr_coa_panel" class="panel woocommerce_options_panel hidden">
        <?php wp_nonce_field( 'hpr_coa_save', 'hpr_coa_nonce' ); ?>
        <p class="form-field"><label for="hpr_coa_enabled">Show COA for this product</label><input id="hpr_coa_enabled" name="hpr_coa_enabled" type="checkbox" value="1" <?php checked( 'yes' === get_post_meta( $id, '_hpr_coa_enabled', true ) ); ?>> The global COA switch must also be enabled. Only confirmed certificates appear publicly.</p>
        <p class="form-field"><label for="hpr_coa_layout">Layout</label><select id="hpr_coa_layout" name="hpr_coa_layout"><?php foreach ( hpr_coa_layouts() as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>" <?php selected( $layout, $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></p>
        <div id="hpr-coa-rows"><?php foreach ( $rows as $index => $row ) hpr_coa_admin_row( $row, $index ); ?></div>
        <p class="form-field"><button type="button" class="button" id="hpr-coa-add">Add certificate</button></p>
        <template id="hpr-coa-template"><?php hpr_coa_admin_row( array(), '__INDEX__' ); ?></template>
    </div>
    <?php
} );

add_action( 'woocommerce_admin_process_product_object', function ( $product ) {
    if ( empty( $_POST['hpr_coa_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['hpr_coa_nonce'] ) ), 'hpr_coa_save' ) || ! current_user_can( 'edit_post', $product->get_id() ) ) return;
    $layout = sanitize_key( wp_unslash( $_POST['hpr_coa_layout'] ?? '' ) );
    $product->update_meta_data( '_hpr_coa_enabled', isset( $_POST['hpr_coa_enabled'] ) ? 'yes' : 'no' );
    $product->update_meta_data( '_hpr_coa_layout', isset( hpr_coa_layouts()[$layout] ) ? $layout : 'table' );
    $submitted = isset( $_POST['hpr_coa_records'] ) && is_array( $_POST['hpr_coa_records'] ) ? wp_unslash( $_POST['hpr_coa_records'] ) : array();
    $rows = array();
    foreach ( array_slice( $submitted, 0, 25 ) as $row ) {
        if ( ! is_array( $row ) ) continue;
        $clean = array();
        foreach ( hpr_coa_fields() as $key => $label ) {
            $value = isset( $row[$key] ) && is_scalar( $row[$key] ) ? (string) $row[$key] : '';
            $clean[$key] = 'document' === $key ? esc_url_raw( $value, array( 'http', 'https' ) ) : sanitize_text_field( $value );
        }
        if ( ! array_filter( $clean ) ) continue;
        $clean['verified'] = ! empty( $row['verified'] ) ? 1 : 0;
        $rows[] = $clean;
    }
    $product->update_meta_data( '_hpr_coa_records', $rows );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
    if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || 'product' !== ( get_current_screen()->post_type ?? '' ) ) return;
    wp_enqueue_media();
    wp_enqueue_script( 'hpr-coa-admin', get_theme_file_uri( 'assets/js/product-coa-admin.js' ), array(), filemtime( get_theme_file_path( 'assets/js/product-coa-admin.js' ) ), true );
} );

function hpr_coa_preview_allowed( $id ) {
    return isset( $_GET['hpr_coa_preview'] ) && current_user_can( 'edit_post', $id );
}

add_filter( 'woocommerce_product_tabs', function ( $tabs ) {
    $id = get_queried_object_id();
    if ( ! is_product() || ! get_theme_mod( 'hpr_product_tab_coa', true ) ) return $tabs;
    $enabled = 'yes' === get_post_meta( $id, '_hpr_coa_enabled', true );
    if ( ( $enabled && hpr_coa_records( $id ) ) || hpr_coa_preview_allowed( $id ) ) {
        $tabs['hpr_coa'] = array( 'title' => 'COA', 'priority' => 15, 'callback' => 'hpr_render_product_coa' );
    }
    return $tabs;
}, 30 );

function hpr_render_product_coa() {
    $id = get_queried_object_id();
    $rows = hpr_coa_records( $id );
    $layout = get_post_meta( $id, '_hpr_coa_layout', true ) ?: 'table';
    if ( ! isset( hpr_coa_layouts()[$layout] ) ) $layout = 'table';
    if ( ! $rows && ! hpr_coa_preview_allowed( $id ) ) return;
    if ( ! $rows ) {
        $drafts = get_post_meta( $id, '_hpr_coa_records', true );
        $rows = is_array( $drafts ) && $drafts ? $drafts : array( array( 'sample' => get_the_title( $id ) ) );
        echo '<p class="hpr-coa-empty"><strong>Admin preview only.</strong> Draft example fields — no verified COA has been published.</p>';
    }
    echo '<div class="hpr-coa hpr-coa--' . esc_attr( $layout ) . '"><h2>Certificate of Analysis</h2>';
    foreach ( $rows as $index => $row ) {
        $url = ! empty( $row['verified'] ) ? ( $row['document'] ?? '' ) : '';
        $image = $url && preg_match( '/\.(png|jpe?g|webp|gif)(?:\?|$)/i', $url );
        $dialog = 'hpr-coa-document-' . $id . '-' . $index;
        echo '<article class="hpr-coa-report"><header><div><h3>' . esc_html( $row['sample'] ) . '</h3><p>' . esc_html( $row['laboratory'] ?? 'Certificate unavailable — design preview only' ) . '</p></div>';
        if ( ! empty( $row['lot'] ) ) echo '<span class="hpr-coa-lot">Lot ' . esc_html( $row['lot'] ) . '</span>';
        echo '</header><div class="hpr-coa-body">';
        if ( 'document' === $layout && $image ) echo '<button type="button" class="hpr-coa-thumbnail" data-coa-open="' . esc_attr( $dialog ) . '"><img src="' . esc_url( $url ) . '" alt="Open original certificate" loading="lazy"></button>';
        echo '<div class="hpr-coa-results">';
        if ( 'cards' === $layout ) {
            echo '<div class="hpr-coa-cards">';
            foreach ( array( 'purity' => 'Purity', 'identity' => 'Identity', 'net_content' => 'Net content' ) as $key => $label ) echo '<div><span>' . esc_html( $label ) . '</span><strong>' . esc_html( $row[$key] ?? '—' ) . '</strong></div>';
            echo '</div>';
        }
        echo '<dl class="hpr-coa-details">';
        foreach ( hpr_coa_fields() as $key => $label ) {
            if ( in_array( $key, array( 'sample', 'laboratory', 'lot', 'document' ), true ) || ( 'cards' === $layout && in_array( $key, array( 'purity', 'identity', 'net_content' ), true ) ) || empty( $row[$key] ) ) continue;
            echo '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $row[$key] ) . '</dd></div>';
        }
        echo '</dl>';
        if ( $url ) {
            echo '<button type="button" class="hpr-coa-open" data-coa-open="' . esc_attr( $dialog ) . '">View full certificate ↗</button><dialog id="' . esc_attr( $dialog ) . '" class="hpr-coa-dialog"><div class="hpr-coa-dialog-bar"><strong>Original certificate</strong><form method="dialog"><button aria-label="Close certificate">×</button></form></div>';
            if ( $image ) echo '<img src="' . esc_url( $url ) . '" alt="Original laboratory certificate" loading="lazy">';
            else echo '<iframe title="Original laboratory certificate" src="' . esc_url( $url ) . '" loading="lazy"></iframe>';
            echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">Open original file ↗</a></dialog>';
        } else echo '<p class="hpr-coa-empty">No verified certificate has been provided for this product.</p>';
        echo '</div></div></article>';
    }
    echo '</div>';
}

add_action( 'wp_enqueue_scripts', function () {
    if ( ! function_exists( 'is_product' ) || ! is_product() ) return;
    wp_enqueue_style( 'hpr-product-coa', get_theme_file_uri( 'assets/css/product-coa.css' ), array(), filemtime( get_theme_file_path( 'assets/css/product-coa.css' ) ) );
    wp_enqueue_script( 'hpr-product-coa', get_theme_file_uri( 'assets/js/product-coa.js' ), array(), filemtime( get_theme_file_path( 'assets/js/product-coa.js' ) ), true );
} );
