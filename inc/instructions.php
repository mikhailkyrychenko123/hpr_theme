<?php
defined( 'ABSPATH' ) || exit;

/** Central HPR theme tools and the illustrated setup guide. */
add_action( 'admin_menu', function () {
	add_menu_page( 'HPR THEME', 'HPR THEME', 'manage_options', 'hpr-theme', 'hpr_theme_instruction_screen', 'dashicons-admin-customizer', 26 );
	add_submenu_page( 'hpr-theme', 'Instructions', 'Instructions', 'manage_options', 'hpr-theme', 'hpr_theme_instruction_screen' );
}, 5 );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, array( 'toplevel_page_hpr-theme', 'hpr-theme_page_hpr-demo', 'hpr-theme_page_hpr-knowledge' ), true ) ) return;
	$path = get_theme_file_path( 'assets/css/hpr-demo-admin.css' );
	wp_enqueue_style( 'hpr-demo-admin', get_theme_file_uri( 'assets/css/hpr-demo-admin.css' ), array(), (string) filemtime( $path ) );
	$guide_path = get_theme_file_path( 'assets/css/hpr-theme-admin.css' );
	wp_enqueue_style( 'hpr-theme-admin', get_theme_file_uri( 'assets/css/hpr-theme-admin.css' ), array( 'hpr-demo-admin' ), (string) filemtime( $guide_path ) );
} );

function hpr_theme_instruction_screen() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	$customize = admin_url( 'customize.php' );
	$pages = admin_url( 'edit.php?post_type=page' );
	$products = admin_url( 'edit.php?post_type=product' );
	$editor = admin_url( 'site-editor.php' );
	$knowledge = admin_url( 'admin.php?page=hpr-knowledge' );
	$demo = admin_url( 'admin.php?page=hpr-demo' );
	$front_id = (int) get_option( 'page_on_front' );
	$front_edit = $front_id ? get_edit_post_link( $front_id, 'url' ) : $pages;
	?>
	<div class="wrap hpr-demo-admin hpr-theme-guide">
		<header class="hpr-demo-hero hpr-theme-guide-hero">
			<div class="hpr-demo-hero-icon" aria-hidden="true">HPR</div>
			<div class="hpr-demo-hero-copy"><p class="hpr-demo-eyebrow">HOT PEPPERS RESEARCH · THEME HANDBOOK</p><h1>Website management guide</h1><p>A visual map of the site and where to edit content, appearance, and store settings.</p></div>
			<a class="hpr-demo-customize" href="<?php echo esc_url( $customize ); ?>">Open design settings <span aria-hidden="true">→</span></a>
		</header>
		<nav class="hpr-guide-shortcuts" aria-label="Quick links">
			<a href="<?php echo esc_url( $front_edit ); ?>"><span class="hpr-guide-shortcut-icon">⌂</span><span><strong>Homepage</strong><small>Edit the page content and sections</small></span><b aria-hidden="true">↗</b></a>
			<a href="<?php echo esc_url( $products ); ?>"><span class="hpr-guide-shortcut-icon">▣</span><span><strong>Products</strong><small>Images, variations, prices, and stock</small></span><b aria-hidden="true">↗</b></a>
			<a href="<?php echo esc_url( $customize ); ?>"><span class="hpr-guide-shortcut-icon">⚙</span><span><strong>Theme design</strong><small>Shared appearance settings</small></span><b aria-hidden="true">↗</b></a>
		</nav>

		<section class="hpr-guide-map" aria-labelledby="hpr-guide-map-title">
			<div class="hpr-guide-section-heading"><span class="hpr-guide-kicker">VISUAL SITE MAP</span><h2 id="hpr-guide-map-title">Homepage, from top to bottom</h2><p>These sections appear in this order. Open the homepage editor to change text, images, links, or block order.</p></div>
			<div class="hpr-guide-flow" role="list">
				<div class="hpr-guide-node" role="listitem"><span>01</span><div><strong>Header</strong><small>Logo and navigation</small></div><i>Site-wide template part</i></div><div class="hpr-guide-connector" aria-hidden="true">↓</div>
				<div class="hpr-guide-node hpr-guide-node--hero" role="listitem"><span>02</span><div><strong>Hero</strong><small>Main headline, copy, buttons, and image</small></div><i>Homepage content</i></div><div class="hpr-guide-connector" aria-hidden="true">↓</div>
				<div class="hpr-guide-node" role="listitem"><span>03</span><div><strong>Featured products</strong><small>Highlighted products and product cards</small></div><i>Theme block</i></div><div class="hpr-guide-connector" aria-hidden="true">↓</div>
				<div class="hpr-guide-node" role="listitem"><span>04</span><div><strong>Research materials</strong><small>Information about the research materials</small></div><i>Theme block</i></div><div class="hpr-guide-connector" aria-hidden="true">↓</div>
				<div class="hpr-guide-node" role="listitem"><span>05</span><div><strong>Resources and Knowledge Base</strong><small>Links to documents, FAQ, and educational articles</small></div><i>Theme blocks</i></div><div class="hpr-guide-connector" aria-hidden="true">↓</div>
				<div class="hpr-guide-node hpr-guide-node--global" role="listitem"><span>06</span><div><strong>Footer</strong><small>Contact details, policies, and newsletter</small></div><i>Site-wide template part</i></div>
			</div>
			<div class="hpr-guide-actions"><a class="button button-primary hpr-guide-button" href="<?php echo esc_url( $front_edit ); ?>">Edit the homepage →</a><a class="button hpr-guide-button-secondary" href="<?php echo esc_url( $editor ); ?>">Open the Site Editor</a></div>
		</section>

		<div class="hpr-guide-section-heading hpr-guide-details-heading"><span class="hpr-guide-kicker">REFERENCE</span><h2>Where to make each change</h2><p>Expand a section for the exact WordPress location and editing instructions.</p></div>
		<div class="hpr-demo-sections hpr-guide-details">
			<details class="hpr-demo-card" open><summary><span class="hpr-demo-number">01</span><span class="hpr-demo-card-title"><strong>Homepage and regular pages</strong><small>Text, images, links, and content section order</small></span><span class="hpr-demo-chevron" aria-hidden="true"></span></summary><div class="hpr-demo-card-body"><p><b>Go to:</b> Pages → All Pages → Home → Edit. The homepage uses editor blocks: Hero, Featured products, Research materials, Resources, and Knowledge. Select a block in the content area to edit its settings in the sidebar. Drag blocks in List View to change their order.</p><p><b>For shared header or footer content:</b> edit the template part, not the page. Open Appearance → Editor → Patterns → Template Parts, then choose Header or Footer.</p><a href="<?php echo esc_url( $front_edit ); ?>">Edit the homepage →</a>　<a href="<?php echo esc_url( $editor ); ?>">Open the Site Editor →</a></div></details>
			<details class="hpr-demo-card"><summary><span class="hpr-demo-number">02</span><span class="hpr-demo-card-title"><strong>Header, navigation, logo, and announcement ticker</strong><small>Shared elements shown across the site</small></span><span class="hpr-demo-chevron" aria-hidden="true"></span></summary><div class="hpr-demo-card-body"><p><b>Navigation, logo, and layout:</b> Appearance → Editor → Patterns → Template Parts → Header. The navigation block contains the header menu links.</p><p><b>Announcement text:</b> edit the announcement block in the Header template part. <b>Show or hide it on shop and product pages:</b> Appearance → Customize → Announcement ticker visibility.</p><a href="<?php echo esc_url( $editor ); ?>">Open the Site Editor →</a>　<a href="<?php echo esc_url( $customize ); ?>">Open the Customizer →</a></div></details>
			<details class="hpr-demo-card"><summary><span class="hpr-demo-number">03</span><span class="hpr-demo-card-title"><strong>Catalog and product pages</strong><small>Product data is edited separately from shared page design</small></span><span class="hpr-demo-chevron" aria-hidden="true"></span></summary><div class="hpr-demo-card-body"><p><b>Individual product data:</b> Products → All Products → select a product. Edit its title, description, image gallery, price, stock status, backorders, and attributes. For variable products, open Variations to edit each option, its price, stock, and image.</p><p><b>Shared product page design:</b> Appearance → Customize → Product page. Configure gallery thumbnails, tab visibility and titles, shared COA/FDA content, shared custom tabs, and long-description behavior. Product-specific extra tabs are edited in the Product tabs panel on that product.</p><p><b>Shop, category archives, and search results:</b> use Appearance → Editor → Templates and select the Shop / Product Catalog or Product Category template. Blog archives and search layouts are also managed there.</p><a href="<?php echo esc_url( $products ); ?>">Open products →</a>　<a href="<?php echo esc_url( $customize ); ?>">Open product page settings →</a></div></details>
			<details class="hpr-demo-card"><summary><span class="hpr-demo-number">04</span><span class="hpr-demo-card-title"><strong>Cart and checkout</strong><small>Appearance, policies, delivery details, and payment methods</small></span><span class="hpr-demo-chevron" aria-hidden="true"></span></summary><div class="hpr-demo-card-body"><p><b>Header mini-cart drawer:</b> Appearance → Customize → Mini-cart drawer. Toggle the coupon and shipping note, and change the shipping note text.</p><p><b>“What to Expect After Placing Your Order” card:</b> included by the theme on checkout. Adjust its line spacing under Appearance → Customize → Checkout design → Order information line spacing.</p><p><b>Terms and Privacy links:</b> the Terms and Conditions page is assigned under WooCommerce → Settings → Advanced → Terms and Conditions page. Set the Privacy Policy page under Settings → Privacy. Checkout fields and payment methods are managed by WooCommerce and the enabled payment extensions.</p><a href="<?php echo esc_url( $customize ); ?>">Open theme settings →</a></div></details>
			<details class="hpr-demo-card"><summary><span class="hpr-demo-number">05</span><span class="hpr-demo-card-title"><strong>Sign-in, registration, emails, and customer account</strong><small>Where to change content and where to adjust appearance</small></span><span class="hpr-demo-chevron" aria-hidden="true"></span></summary><div class="hpr-demo-card-body"><p><b>Registration and sign-in:</b> /register/ and /login/ use theme forms. Their fields and validation are built into the theme; the pages can be found under Pages → All Pages. They use the site-wide header and logo.</p><p><b>Account section headings:</b> Appearance → Customize → HPR Account Pages. Change the title, subtitle, and illustration for each account section. Orders and customer details are managed in WooCommerce → Orders and Users.</p><p><b>Order emails:</b> the theme supplies the branded email wrapper and styles. Manage individual notification settings under WooCommerce → Settings → Emails. Delivery also depends on the site's mail configuration.</p><a href="<?php echo esc_url( $customize ); ?>">Open account page settings →</a></div></details>
			<details class="hpr-demo-card"><summary><span class="hpr-demo-number">06</span><span class="hpr-demo-card-title"><strong>Knowledge Base and demo content</strong><small>Edit educational articles or manage sample content</small></span><span class="hpr-demo-chevron" aria-hidden="true"></span></summary><div class="hpr-demo-card-body"><p><b>Knowledge Base articles:</b> HPR THEME → Knowledge Base. Use the page and article list to open the main index or a child article for editing.</p><p><b>Demo content:</b> HPR THEME → Demo Content. Import sample pages, images, and products. Pages and products are created as drafts by default. Deleting imported images is permanent; first make sure they are not used elsewhere on the site.</p><a href="<?php echo esc_url( $knowledge ); ?>">Open Knowledge Base →</a>　<a href="<?php echo esc_url( $demo ); ?>">Open Demo Content →</a></div></details>
		</div>
		<footer class="hpr-guide-footer"><span class="hpr-guide-footer-mark">HPR</span><span><strong>Tip:</strong> save your changes, then review the page in a separate tab and at a mobile width.</span><a href="<?php echo esc_url( $knowledge ); ?>">Need help? Knowledge Base →</a></footer>
	</div>
	<?php
}
