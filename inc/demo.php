<?php
defined( 'ABSPATH' ) || exit;

function hpr_demo_token() {
    $token = get_option( 'hpr_demo_token' );
    if ( ! $token ) { $token = wp_generate_uuid4(); update_option( 'hpr_demo_token', $token, false ); }
    return $token;
}
function hpr_demo_ids() { return get_option( 'hpr_demo_pages', array() ); }
function hpr_demo_guard() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Permission denied.', 'hpr-theme' ) );
    check_admin_referer( 'hpr_demo' );
}
function hpr_demo_redirect( $message ) {
    wp_safe_redirect( add_query_arg( array( 'page'=>'hpr-demo', 'hpr_message'=>$message ), admin_url( 'themes.php' ) ) );
    exit;
}
add_action( 'admin_menu', function () {
    add_theme_page( 'HPR Demo', 'HPR Demo', 'manage_options', 'hpr-demo', 'hpr_demo_screen' );
} );
function hpr_demo_screen() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    $message = isset( $_GET['hpr_message'] ) ? sanitize_text_field( wp_unslash( $_GET['hpr_message'] ) ) : '';
    ?>
    <div class="wrap"><h1>HPR Demo</h1>
    <?php if ( $message ) : ?><div class="notice notice-info"><p><?php echo esc_html( $message ); ?></p></div><?php endif; ?>
    <p>Import creates new pages only. Existing pages, products, orders and accounts are left untouched.</p>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
    <input type="hidden" name="action" value="hpr_demo_import"><?php wp_nonce_field( 'hpr_demo' ); ?>
    <p><label><input type="checkbox" name="publish" value="1"> Publish new demo pages</label></p>
    <p><label><input type="checkbox" name="front" value="1"> Set the new published demo homepage as the front page</label></p>
    <?php submit_button( 'Import demo pages' ); ?></form>
    <hr><h2>Demo images</h2><p>Images remain available in the theme without importing. Import copies to the Media Library in small batches.</p>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
    <input type="hidden" name="action" value="hpr_demo_media"><?php wp_nonce_field( 'hpr_demo' ); ?>
    <?php submit_button( 'Import next image batch', 'secondary' ); ?></form>
    <hr><h2>Demo products</h2>
    <?php if ( class_exists( 'WooCommerce' ) ) : ?>
    <p>Import the catalog from the HTML demo in batches of three. Products are marked as demo content. Existing products are left untouched.</p>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
    <input type="hidden" name="action" value="hpr_demo_products"><?php wp_nonce_field( 'hpr_demo' ); ?>
    <p><label><input type="checkbox" name="publish" value="1"> Publish sample products instead of saving as drafts</label></p>
    <?php submit_button( 'Import next product batch', 'secondary' ); ?></form>
    <?php else : ?><p>Activate WooCommerce to create sample products.</p><?php endif; ?>
    <hr><h2>Remove demo content</h2>
    <p>Only items created and marked by this importer are eligible. Pages are moved to Trash. Check whether imported images are used elsewhere before deleting them.</p>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
    <input type="hidden" name="action" value="hpr_demo_remove"><?php wp_nonce_field( 'hpr_demo' ); ?>
    <p><label><input type="checkbox" name="confirm" value="1" required> Confirm removal of imported pages</label></p>
    <p><label><input type="checkbox" name="products" value="1"> Also move imported demo products to Trash</label></p>
    <p><label><input type="checkbox" name="media" value="1"> Also permanently delete imported demo images</label></p>
    <?php submit_button( 'Remove demo content', 'delete' ); ?></form></div>
    <?php
}
add_action( 'admin_post_hpr_demo_import', function () {
    hpr_demo_guard();
    $token = hpr_demo_token();
    $pages = json_decode( file_get_contents( get_theme_file_path( 'demo/pages.json' ) ), true );
    $ids = hpr_demo_ids();
    $status = ! empty( $_POST['publish'] ) ? 'publish' : 'draft';
    $created = array();
    $home = array( 'slug'=>'hpr-demo-home', 'title'=>'HPR Demo Home', 'content'=>file_get_contents( get_theme_file_path( 'demo/home.html' ) ) );
    array_unshift( $pages, $home );
    foreach ( $pages as $page ) {
        $parent = ! empty( $page['parent'] ) ? (int) ( $ids[$page['parent']] ?? 0 ) : 0;
        if ( ! empty( $page['parent'] ) && ! $parent ) {
            $existing_parent = get_page_by_path( $page['parent'] );
            if ( $existing_parent ) $parent = $existing_parent->ID;
        }
        $path = ( ! empty( $page['parent'] ) ? $page['parent'] . '/' : '' ) . $page['slug'];
        $existing = get_page_by_path( $path );
        if ( $existing ) continue;
        $id = wp_insert_post( wp_slash( array(
            'post_type'=>'page', 'post_status'=>$status, 'post_title'=>$page['title'],
            'post_name'=>$page['slug'], 'post_parent'=>$parent, 'post_content'=>'',
        ) ), true );
        if ( is_wp_error( $id ) || ! $id ) continue;
        update_post_meta( $id, '_hpr_demo_owner', $token );
        $ids[$page['slug']] = $id;
        $created[$page['slug']] = array( $id, $page['content'] );
        update_option( 'hpr_demo_pages', $ids, false );
    }
    foreach ( $created as $item ) {
        list( $id, $content ) = $item;
        $content = preg_replace_callback( '/\{\{url:([a-z0-9-]+)\}\}/', function ( $m ) {
            $map = array( 'index'=>'@home', 'coa'=>'@coa', 'fda'=>'@fda', 'contact'=>'@contact',
                'privacy'=>'@privacy', 'terms'=>'@terms', 'refunds'=>'@refunds', 'shipping'=>'@shipping',
                'knowledge'=>'@knowledge', 'faq'=>'@faq', 'shop'=>'@shop', 'account'=>'@account' );
            return esc_url( hpr_url( $map[$m[1]] ?? '@' . $m[1] ) );
        }, $content );
        wp_update_post( wp_slash( array( 'ID'=>$id, 'post_content'=>$content ) ) );
    }
    if ( ! empty( $_POST['front'] ) && 'publish' === $status && ! empty( $created['hpr-demo-home'] ) ) {
        update_option( 'hpr_demo_previous_front', array( 'show_on_front'=>get_option( 'show_on_front' ), 'page_on_front'=>get_option( 'page_on_front' ) ), false );
        update_option( 'show_on_front', 'page' );
        update_option( 'page_on_front', $created['hpr-demo-home'][0] );
    }
    hpr_demo_redirect( sprintf( 'Created %d pages. Existing pages were skipped.', count( $created ) ) );
} );
function hpr_demo_import_image( $key ) {
    if ( ! preg_match( '#^[a-zA-Z0-9_/-]+\\.(webp|png|jpe?g)$#i', $key ) || false !== strpos( $key, '..' ) ) return 0;
    $media = get_option( 'hpr_demo_media', array() );
    if ( ! empty( $media[$key] ) && get_post( $media[$key] ) ) return (int) $media[$key];
    $file = get_theme_file_path( 'assets/images/' . $key );
    if ( ! is_file( $file ) ) return 0;
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $tmp = wp_tempnam( basename( $file ) );
    if ( ! $tmp || ! copy( $file, $tmp ) ) return 0;
    $id = media_handle_sideload( array( 'name'=>basename( $file ), 'tmp_name'=>$tmp ), 0 );
    if ( is_wp_error( $id ) ) { wp_delete_file( $tmp ); return 0; }
    update_post_meta( $id, '_hpr_demo_owner', hpr_demo_token() );
    $media[$key] = $id;
    update_option( 'hpr_demo_media', $media, false );
    return (int) $id;
}
add_action( 'admin_post_hpr_demo_products', function () {
    hpr_demo_guard();
    if ( ! class_exists( 'WC_Product_Simple' ) ) hpr_demo_redirect( 'WooCommerce is required.' );
    $ids = get_option( 'hpr_demo_products', array() );
    $samples = json_decode( file_get_contents( get_theme_file_path( 'demo/products.json' ) ), true );
    $count = 0;
    foreach ( $samples as $sample ) {
        $slug = $sample['slug'];
        if ( ! empty( $ids[$slug] ) && get_post( $ids[$slug] ) ) continue;
        $product = new WC_Product_Simple();
        $product->set_name( '[Demo] ' . $sample['title'] );
        $product->set_status( ! empty( $_POST['publish'] ) ? 'publish' : 'draft' );
        $product->set_regular_price( $sample['regular'] );
        if ( $sample['sale'] ) $product->set_sale_price( $sample['sale'] );
        $product->set_stock_status( $sample['stock'] );
        $product->set_description( wp_kses_post( $sample['description'] ) );
        $product->set_short_description( 'For laboratory research use only.' );
        $weight = new WC_Product_Attribute();
        $weight->set_name( 'Vial weight' );
        $weight->set_options( array( $sample['weight'] ) );
        $weight->set_visible( true );
        $product->set_attributes( array( $weight ) );
        $image = hpr_demo_import_image( $sample['image'] );
        if ( $image ) $product->set_image_id( $image );
        $gallery = array_filter( array_map( 'hpr_demo_import_image', $sample['gallery'] ) );
        if ( $gallery ) $product->set_gallery_image_ids( array_values( $gallery ) );
        $product->update_meta_data( '_hpr_demo_owner', hpr_demo_token() );
        $id = $product->save();
        if ( $id ) {
            $ids[$slug] = $id;
            update_option( 'hpr_demo_products', $ids, false );
            if ( ++$count >= 3 ) break;
        }
    }
    update_option( 'hpr_demo_products', $ids, false );
    hpr_demo_redirect( sprintf( 'Created %d demo products.', $count ) );
} );
add_action( 'admin_post_hpr_demo_media', function () {
    hpr_demo_guard();
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $root = get_theme_file_path( 'assets/images' );
    $files = array();
    $iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
    foreach ( $iterator as $file ) {
        if ( $file->isFile() && preg_match( '/\.(webp|png|jpe?g)$/i', $file->getFilename() ) ) $files[] = $file->getPathname();
    }
    sort( $files );
    $media = get_option( 'hpr_demo_media', array() );
    $token = hpr_demo_token();
    $count = 0;
    foreach ( $files as $file ) {
        $key = str_replace( '\\', '/', substr( $file, strlen( $root ) + 1 ) );
        if ( ! empty( $media[$key] ) && get_post( $media[$key] ) ) continue;
        $tmp = wp_tempnam( basename( $file ) );
        if ( ! $tmp || ! copy( $file, $tmp ) ) continue;
        $id = media_handle_sideload( array( 'name'=>basename( $file ), 'tmp_name'=>$tmp ), 0 );
        if ( is_wp_error( $id ) ) { wp_delete_file( $tmp ); continue; }
        update_post_meta( $id, '_hpr_demo_owner', $token );
        $media[$key] = $id;
        update_option( 'hpr_demo_media', $media, false );
        if ( ++$count >= 8 ) break;
    }
    hpr_demo_redirect( sprintf( 'Imported %d images in this batch. Repeat until no images remain.', $count ) );
} );
add_action( 'admin_post_hpr_demo_remove', function () {
    hpr_demo_guard();
    if ( empty( $_POST['confirm'] ) ) hpr_demo_redirect( 'Removal canceled.' );
    if ( ! defined( 'EMPTY_TRASH_DAYS' ) || ! EMPTY_TRASH_DAYS ) hpr_demo_redirect( 'Removal stopped because WordPress Trash is disabled.' );
    $token = get_option( 'hpr_demo_token' );
    if ( ! $token ) hpr_demo_redirect( 'No imported content found.' );
    $ids = hpr_demo_ids();
    $front = (int) get_option( 'page_on_front' );
    $previous = get_option( 'hpr_demo_previous_front' );
    if ( $previous && in_array( $front, array_map( 'intval', $ids ), true ) ) {
        update_option( 'show_on_front', $previous['show_on_front'] );
        update_option( 'page_on_front', $previous['page_on_front'] );
        delete_option( 'hpr_demo_previous_front' );
    }
    foreach ( array_reverse( $ids ) as $id ) {
        if ( get_post_meta( $id, '_hpr_demo_owner', true ) === $token && 'page' === get_post_type( $id ) ) wp_trash_post( $id );
    }
    delete_option( 'hpr_demo_pages' );
    if ( ! empty( $_POST['products'] ) ) {
        foreach ( get_option( 'hpr_demo_products', array() ) as $id ) {
            if ( get_post_meta( $id, '_hpr_demo_owner', true ) === $token && 'product' === get_post_type( $id ) ) wp_trash_post( $id );
        }
        delete_option( 'hpr_demo_products' );
    }
    if ( ! empty( $_POST['media'] ) ) {
        foreach ( get_option( 'hpr_demo_media', array() ) as $id ) {
            if ( get_post_meta( $id, '_hpr_demo_owner', true ) === $token && 'attachment' === get_post_type( $id ) ) wp_delete_attachment( $id, true );
        }
        delete_option( 'hpr_demo_media' );
    }
    hpr_demo_redirect( 'Imported pages moved to Trash. Selected demo images removed.' );
} );
