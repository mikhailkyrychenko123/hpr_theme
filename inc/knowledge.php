<?php
defined( 'ABSPATH' ) || exit;

/** A focused editor entry point for the Knowledge Base home and its child articles. */
add_action( 'admin_menu', function () {
	add_menu_page(
		__( 'Knowledge Base', 'hpr-theme' ),
		__( 'Knowledge Base', 'hpr-theme' ),
		'edit_pages',
		'hpr-knowledge',
		'hpr_knowledge_admin_screen',
		'dashicons-welcome-learn-more',
		26
	);
} );

function hpr_knowledge_admin_screen() {
	if ( ! current_user_can( 'edit_pages' ) ) return;
	$home = get_page_by_path( 'scientific-educational-knowledge-base' );
	$children = $home ? get_pages( array(
		'parent' => $home->ID,
		'sort_column' => 'menu_order,post_title',
		'sort_order' => 'ASC',
		'post_status' => array( 'publish', 'draft', 'private', 'pending' ),
	) ) : array();
	?>
	<div class="wrap hpr-knowledge-admin">
		<h1><?php esc_html_e( 'Knowledge Base', 'hpr-theme' ); ?></h1>
		<p><?php esc_html_e( 'Edit the topic index and its articles. Article pages stay nested under the existing Knowledge Base URL.', 'hpr-theme' ); ?></p>
		<?php if ( $home ) : ?>
			<p><a class="button button-primary" href="<?php echo esc_url( get_edit_post_link( $home->ID, 'url' ) ); ?>"><?php esc_html_e( 'Edit Knowledge Base home', 'hpr-theme' ); ?></a>
			<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=page&post_parent=' . $home->ID ) ); ?>"><?php esc_html_e( 'Add topic article', 'hpr-theme' ); ?></a></p>
		<?php else : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'The Knowledge Base home page was not found. Create or restore the page with the scientific-educational-knowledge-base slug first.', 'hpr-theme' ); ?></p></div>
		<?php endif; ?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Topic article', 'hpr-theme' ); ?></th><th><?php esc_html_e( 'Status', 'hpr-theme' ); ?></th><th><?php esc_html_e( 'Actions', 'hpr-theme' ); ?></th></tr></thead>
			<tbody>
			<?php if ( $children ) : foreach ( $children as $article ) : ?>
				<tr>
					<td><strong><?php echo esc_html( $article->post_title ); ?></strong><br><code><?php echo esc_html( get_page_uri( $article ) ); ?></code></td>
					<td><?php echo esc_html( get_post_status_object( $article->post_status )->label ); ?></td>
					<td><a href="<?php echo esc_url( get_edit_post_link( $article->ID, 'url' ) ); ?>"><?php esc_html_e( 'Edit', 'hpr-theme' ); ?></a><?php if ( 'publish' === $article->post_status ) : ?> · <a href="<?php echo esc_url( get_permalink( $article ) ); ?>"><?php esc_html_e( 'View', 'hpr-theme' ); ?></a><?php endif; ?></td>
				</tr>
			<?php endforeach; else : ?>
				<tr><td colspan="3"><?php esc_html_e( 'No topic articles found yet.', 'hpr-theme' ); ?></td></tr>
			<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}

add_filter( 'body_class', function ( $classes ) {
	$slug = (string) get_post_field( 'post_name', get_queried_object_id() );
	$knowledge_pages = array( 'scientific-educational-knowledge-base', 'peptide-science-fundamentals', 'research-compounds', 'analytical-testing-quality', 'laboratory-methods', 'research-integrity', 'scientific-terminology' );
	if ( in_array( $slug, $knowledge_pages, true ) ) $classes[] = 'hpr-knowledge-page';
	if ( 'scientific-educational-knowledge-base' === $slug ) $classes[] = 'hpr-knowledge-home-page';
	return $classes;
} );
