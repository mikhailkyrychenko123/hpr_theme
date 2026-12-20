<?php
defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/demo-snapshot.php';

function hpr_demo_token() {
    $token = get_option( 'hpr_demo_token' );
    if ( ! $token ) { $token = wp_generate_uuid4(); update_option( 'hpr_demo_token', $token, false ); }
    return $token;
}
function hpr_demo_ids() { return get_option( 'hpr_demo_pages', array() ); }
function hpr_demo_guard() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Permission denied.', 'hpr-theme' ) );
    check_admin_referer( 'hpr_demo' );
    if (function_exists('hpr_recovery_journal')) { $j=hpr_recovery_journal(); if (in_array($j['status']??'',array('importing','rolling_back'),true)) wp_die('Finish or roll back the protected import first.'); }
}
function hpr_demo_redirect( $message ) {
	wp_safe_redirect( add_query_arg( array( 'page'=>'hpr-demo', 'hpr_message'=>$message ), admin_url( 'admin.php' ) ) );
    exit;
}
add_action( 'admin_menu', function () {
	add_submenu_page( 'hpr-theme', 'Demo Content', 'Demo Content', 'manage_options', 'hpr-demo', 'hpr_demo_screen' );
} );
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'hpr-theme_page_hpr-demo' !== $hook ) return;
    wp_enqueue_style( 'hpr-demo-admin', get_theme_file_uri( 'assets/css/hpr-demo-admin.css' ), array(), (string) filemtime( get_theme_file_path( 'assets/css/hpr-demo-admin.css' ) ) );
} );
function hpr_demo_screen() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    $message = isset( $_GET['hpr_message'] ) ? sanitize_text_field( wp_unslash( $_GET['hpr_message'] ) ) : '';
    $pages = array_filter( hpr_demo_ids(), 'get_post' );
    $products = array_filter( get_option( 'hpr_demo_products', array() ), 'get_post' );
    $media = array_filter( get_option( 'hpr_demo_media', array() ), 'get_post' );
    ?>
    <div class="wrap hpr-demo-admin">
      <header class="hpr-demo-hero">
        <div class="hpr-demo-hero-icon" aria-hidden="true">HPR</div>
        <div class="hpr-demo-hero-copy">
          <p class="hpr-demo-eyebrow">HOT PEPPERS RESEARCH · THEME TOOLS</p>
          <h1>Demo content manager</h1>
          <p>Import and manage sample pages, images and products for the HPR theme.</p>
        </div>
        <a class="hpr-demo-customize" href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>">Open theme settings <span aria-hidden="true">→</span></a>
      </header>
      <?php if ( $message ) : ?><div class="notice notice-info hpr-demo-notice"><p><?php echo esc_html( $message ); ?></p></div><?php endif; ?>
      <div class="hpr-demo-summary" aria-label="Imported demo content status">
        <div><span class="hpr-demo-summary-icon" aria-hidden="true">▤</span><span><strong><?php echo esc_html( count( $pages ) ); ?></strong><small>Demo pages</small></span></div>
        <div><span class="hpr-demo-summary-icon" aria-hidden="true">▣</span><span><strong><?php echo esc_html( count( $products ) ); ?></strong><small>Demo products</small></span></div>
        <div><span class="hpr-demo-summary-icon" aria-hidden="true">▧</span><span><strong><?php echo esc_html( count( $media ) ); ?></strong><small>Imported images</small></span></div>
      </div>
      <div class="hpr-demo-intro"><strong>How this works</strong><span>Protected full import analyzes conflicts and saves changes for recovery. Individual sample imports skip existing content.</span></div>

      <div class="hpr-demo-sections">
        <details class="hpr-demo-card" open>
          <summary><span class="hpr-demo-number">★</span><span class="hpr-demo-card-title"><strong>Full HPR site demo</strong><small>Restore the current HPR catalog, pages, media, navigation and theme settings.</small></span><span class="hpr-demo-chevron" aria-hidden="true"></span></summary>
          <div class="hpr-demo-card-body">
            <p>Analyze existing URLs and SKUs before importing. A mandatory backup of every original page is completed before any content changes. Update keeps the existing page ID and URL; a copy is created as a draft with its own slug.</p>
            <p><a class="button" href="<?php echo esc_url(get_theme_file_uri('integrations/hpr-recovery.zip')); ?>" download>Download HPR Recovery plugin</a> <a class="button" href="<?php echo esc_url(admin_url('tools.php?page=hpr-recovery')); ?>">Open HPR Recovery</a> <button type="button" class="button" id="hpr-snapshot-analyze">Analyze conflicts</button></p>
            <p><label>Import mode <select id="hpr-snapshot-mode"><option value="store">Existing Store Migration (preserve store data)</option><option value="full">Full Demo Restore</option></select></label></p>
            <div id="hpr-snapshot-plan" hidden>
              <p id="hpr-snapshot-summary"></p>
              <div style="max-height:420px;overflow:auto"><table class="widefat striped"><thead><tr><th>Existing content</th><th>Slug / type</th><th>Action</th></tr></thead><tbody id="hpr-snapshot-conflicts"></tbody></table></div>
              <p><button type="button" id="hpr-snapshot-keep" class="button">Keep all existing</button> <button type="button" id="hpr-snapshot-update-pages" class="button">Update matched pages</button></p>
              <fieldset><legend><strong>Settings to import</strong></legend>
              <label><input type="checkbox" name="snapshot-settings" value="site"> Site identity, homepage, permalinks and privacy page</label><br>
              <label><input type="checkbox" name="snapshot-settings" value="woocommerce"> WooCommerce storefront and page assignments</label><br>
              <label><input type="checkbox" name="snapshot-settings" value="member"> Ultimate Member forms and page settings</label><br>
              <label><input type="checkbox" name="snapshot-settings" value="theme"> Theme Customizer settings</label></fieldset>
              <p><label><input id="hpr-snapshot-accept" type="checkbox"> I have reviewed the plan and want to start a protected import.</label></p>
              <button type="button" class="button button-primary hpr-demo-primary" id="hpr-snapshot-start">Start protected import</button>
            </div>
            <?php $snapshot_state=get_option('hpr_snapshot_state',array()); $snapshot_journal=function_exists('hpr_recovery_journal')?hpr_recovery_journal():array(); ?>
            <?php if(!empty($snapshot_state['run']) && ($snapshot_journal['status']??'')==='importing'): ?><p><button type="button" class="button button-primary" id="hpr-snapshot-resume">Resume interrupted import</button></p><?php endif; ?>
            <?php if($snapshot_journal && in_array($snapshot_journal['status'],array('importing','imported','rolling_back'),true)): ?><p><a class="button" href="<?php echo esc_url(admin_url('tools.php?page=hpr-recovery')); ?>">Rollback saved import</a></p><?php endif; ?>
            <p id="hpr-snapshot-progress" role="status" aria-live="polite"></p>
            <script>
            (() => {
                const analyze=document.getElementById('hpr-snapshot-analyze'), start=document.getElementById('hpr-snapshot-start'), resume=document.getElementById('hpr-snapshot-resume');
                const progress=document.getElementById('hpr-snapshot-progress'), panel=document.getElementById('hpr-snapshot-plan'), table=document.getElementById('hpr-snapshot-conflicts');
                let fingerprint='';
                const mode=document.getElementById('hpr-snapshot-mode');
                mode.addEventListener('change',()=>{panel.hidden=true;fingerprint='';});
                async function request(action, extra={}) {
                    const response=await fetch(ajaxurl,{method:'POST',credentials:'same-origin',body:new URLSearchParams({action,nonce:<?php echo wp_json_encode(wp_create_nonce('hpr_snapshot_import')); ?>,...extra})});
                    const result=await response.json(); if(!result.success)throw Error(result.data||'Import request failed.'); return result.data;
                }
                analyze.addEventListener('click',async()=>{
                    analyze.disabled=true; panel.hidden=true; progress.textContent='Analyzing site...';
                    try {
                        const result=await request('hpr_snapshot_analyze',{mode:mode.value});
                        if(result.errors.length){progress.textContent=result.errors.join(' ');return;}
                        fingerprint=result.fingerprint; table.replaceChildren();
                        for(const item of result.conflicts){
                            const row=table.insertRow();const title=row.insertCell();const link=document.createElement('a');link.textContent=item.title||'(Untitled)';link.href=item.url;link.target='_blank';link.rel='noopener';title.append(link);
                            row.insertCell().textContent=item.slug+' / '+item.type;
                            const select=document.createElement('select');select.dataset.source=item.source;select.dataset.type=item.type;
                            for(const [value,label] of [['keep','Keep existing'],['update','Update existing'],['copy','Create draft copy'],['images','Update images only'],['coa','Update COA only'],['images_coa','Update images and COA'],['create','Create new page']].filter(([value])=>item.actions.includes(value))){const opt=document.createElement('option');opt.value=value;opt.textContent=label;select.append(opt);}
                            row.insertCell().append(select);
                        }
                        document.getElementById('hpr-snapshot-summary').textContent=result.total+' content records, '+result.media+' media records, '+result.conflicts.length+' existing conflicts.';
                        document.querySelectorAll('input[name="snapshot-settings"]').forEach(x=>{x.disabled=mode.value==='store'&&x.value!=='theme';if(x.disabled)x.checked=false;});
                        progress.textContent=result.warnings.join(' ')||'Analysis complete. Review the actions and select the settings to apply.';panel.hidden=false;
                    }catch(error){progress.textContent=error.message;}finally{analyze.disabled=false;}
                });
                document.getElementById('hpr-snapshot-keep').addEventListener('click',()=>table.querySelectorAll('select').forEach(x=>x.value='keep'));
                document.getElementById('hpr-snapshot-update-pages').addEventListener('click',()=>table.querySelectorAll('select[data-type="page"]').forEach(x=>{if([...x.options].some(o=>o.value==='update'))x.value='update';}));
                async function run(first){
                    mode.disabled=analyze.disabled=start.disabled=true;if(resume)resume.disabled=true;
                    try{
                        if(first){const choices={};table.querySelectorAll('select').forEach(x=>choices[x.dataset.source]=x.value);const settings=[...document.querySelectorAll('input[name="snapshot-settings"]:checked')].map(x=>x.value);const began=await request('hpr_snapshot_import',{start:'1',mode:mode.value,fingerprint,choices:JSON.stringify(choices),settings:JSON.stringify(settings)});progress.textContent=began.message;}
                        let done=false;while(!done){const result=await request('hpr_snapshot_import');progress.textContent=result.message;done=result.done;}
                        panel.hidden=true;
                    }catch(error){progress.textContent=error.message+' Reload this page to resume or open HPR Recovery to rollback.';}
                    finally{analyze.disabled=start.disabled=false;if(resume)resume.disabled=false;}
                }
                start.addEventListener('click',()=>{if(!document.getElementById('hpr-snapshot-accept').checked){progress.textContent='Confirm the reviewed plan first.';return;}run(true);});
                if(resume)resume.addEventListener('click',()=>run(false));
            })();
            </script>
          </div>
        </details>
        <details class="hpr-demo-card" open>
          <summary><span class="hpr-demo-number">01</span><span class="hpr-demo-card-title"><strong>Demo pages</strong><small>Create the reference pages from the included HTML layouts.</small></span><span class="hpr-demo-chevron" aria-hidden="true"></span></summary>
          <div class="hpr-demo-card-body">
            <p>New pages are created as drafts by default. Pages that already exist are skipped.</p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
              <input type="hidden" name="action" value="hpr_demo_import"><?php wp_nonce_field( 'hpr_demo' ); ?>
              <label class="hpr-demo-check"><input type="checkbox" name="publish" value="1"><span><strong>Publish imported pages</strong><small>Leave unchecked to review them as drafts first.</small></span></label>
              <label class="hpr-demo-check"><input type="checkbox" name="front" value="1"><span><strong>Use the imported demo homepage</strong><small>Only applies when pages are published. The previous homepage is saved for restoration.</small></span></label>
              <?php submit_button( 'Import demo pages', 'primary hpr-demo-primary' ); ?>
            </form>
          </div>
        </details>

        <details class="hpr-demo-card">
          <summary><span class="hpr-demo-number">02</span><span class="hpr-demo-card-title"><strong>Demo images</strong><small>Copy the theme illustrations to the Media Library in small batches.</small></span><span class="hpr-demo-chevron" aria-hidden="true"></span></summary>
          <div class="hpr-demo-card-body">
            <p>Images remain available in the theme whether or not you import them. Each batch adds up to eight images.</p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
              <input type="hidden" name="action" value="hpr_demo_media"><?php wp_nonce_field( 'hpr_demo' ); ?>
              <?php submit_button( 'Import next image batch', 'secondary hpr-demo-secondary' ); ?>
            </form>
          </div>
        </details>

        <details class="hpr-demo-card">
          <summary><span class="hpr-demo-number">03</span><span class="hpr-demo-card-title"><strong>Demo products</strong><small>Create sample WooCommerce products for the catalog layout.</small></span><span class="hpr-demo-chevron" aria-hidden="true"></span></summary>
          <div class="hpr-demo-card-body">
            <?php if ( class_exists( 'WooCommerce' ) ) : ?>
              <p>Products are created in batches of three and marked as demo content. Existing products are skipped.</p>
              <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="hpr_demo_products"><?php wp_nonce_field( 'hpr_demo' ); ?>
                <label class="hpr-demo-check"><input type="checkbox" name="publish" value="1"><span><strong>Publish sample products</strong><small>Leave unchecked to save them as drafts.</small></span></label>
                <?php submit_button( 'Import next product batch', 'secondary hpr-demo-secondary' ); ?>
              </form>
            <?php else : ?><p class="hpr-demo-requirement">WooCommerce is required to import demo products.</p><?php endif; ?>
          </div>
        </details>

        <details class="hpr-demo-card hpr-demo-card--danger">
          <summary><span class="hpr-demo-number">04</span><span class="hpr-demo-card-title"><strong>Remove demo content</strong><small>Move imported pages and products to Trash or delete demo images.</small></span><span class="hpr-demo-chevron" aria-hidden="true"></span></summary>
          <div class="hpr-demo-card-body">
            <p>Only content created by this importer is eligible. Pages and products go to Trash. Imported images are permanently deleted, so check first that they are not used elsewhere.</p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
              <input type="hidden" name="action" value="hpr_demo_remove"><?php wp_nonce_field( 'hpr_demo' ); ?>
              <label class="hpr-demo-check"><input type="checkbox" name="confirm" value="1" required><span><strong>I understand this removes imported demo pages</strong><small>This confirmation is required to continue.</small></span></label>
              <label class="hpr-demo-check"><input type="checkbox" name="products" value="1"><span><strong>Also move imported demo products to Trash</strong></span></label>
              <label class="hpr-demo-check"><input type="checkbox" name="media" value="1"><span><strong>Also permanently delete imported demo images</strong></span></label>
              <?php submit_button( 'Remove selected demo content', 'delete hpr-demo-delete' ); ?>
            </form>
          </div>
        </details>
      </div>
    </div>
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
