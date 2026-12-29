<?php
/**
 * "Getting Started" page (Sliders > Getting Started).
 *
 * Shown once after activation, and always reachable from the menu.
 *
 * @package Rebel_Slider
 */
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Redirect to the page once, right after activation (single-site only).
 */
function rebel_slider_safe_welcome_redirect() {
	if ( ! get_transient( '_welcome_redirect_rebel_slider' ) ) {
		return;
	}
	delete_transient( '_welcome_redirect_rebel_slider' );

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check of WP's own bulk-activation flag.
	if ( is_network_admin() || isset( $_GET['activate-multi'] ) || ! current_user_can( 'edit_pages' ) ) {
		return;
	}

	wp_safe_redirect( admin_url( 'edit.php?post_type=slider&page=rebel-slider-getting-started' ) );
	exit;
}
add_action( 'admin_init', 'rebel_slider_safe_welcome_redirect' );

function rebel_slider_welcome_menu() {
	$hook = add_submenu_page(
		'edit.php?post_type=slider',
		__( 'Getting Started', 'rebel-slider' ),
		__( 'Getting Started', 'rebel-slider' ),
		'edit_pages',
		'rebel-slider-getting-started',
		'rebel_slider_welcome_page_content'
	);

	// Load the styles on this page only.
	add_action(
		'admin_enqueue_scripts',
		function ( $current ) use ( $hook ) {
			if ( $current === $hook ) {
				wp_enqueue_style( 'rebel-slider-welcome', plugins_url( 'admin/css/rebel-slider-welcome.css', REBEL_SLIDER_FILE ), array(), REBEL_SLIDER_VERSION );
			}
		}
	);
}
add_action( 'admin_menu', 'rebel_slider_welcome_menu' );

/**
 * Page markup.
 */
function rebel_slider_welcome_page_content() {
	$new_url  = admin_url( 'post-new.php?post_type=slider' );
	$list_url = admin_url( 'edit.php?post_type=slider' );
	$effects  = Rebel_Slider_Options::effects();

	$sliders = get_posts(
		array(
			'post_type'      => 'slider',
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => 6,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		)
	);

	$steps = array(
		array( __( 'Add images', 'rebel-slider' ), __( 'Create a slider, give it a name and click "Add images". Every image becomes a slide; drag slides to change their order.', 'rebel-slider' ) ),
		array( __( 'Choose the look', 'rebel-slider' ), __( 'Click a slide to choose its text design and transition. The preview shows the result right away.', 'rebel-slider' ) ),
		array( __( 'Publish it', 'rebel-slider' ), __( 'Publish the slider and add the "Rebel Slider" block to a page. Without the block editor, paste the shortcode instead.', 'rebel-slider' ) ),
	);
	?>
	<div class="wrap rsw">
		<h1 class="screen-reader-text"><?php esc_html_e( 'Getting Started with Rebel Slider', 'rebel-slider' ); ?></h1>

		<section class="rsw-hero">
			<div>
				<p class="rsw-name" aria-hidden="true">Rebel Slider</p>
				<p class="rsw-version">
					<?php
					/* translators: %s: plugin version */
					echo esc_html( sprintf( __( 'Version %s', 'rebel-slider' ), REBEL_SLIDER_VERSION ) );
					?>
				</p>
				<p class="rsw-lead"><?php esc_html_e( 'Add your images, pick a transition and add the slider to a page. No coding needed.', 'rebel-slider' ); ?></p>
				<p class="rsw-actions">
					<a class="button button-primary button-hero" href="<?php echo esc_url( $new_url ); ?>"><?php esc_html_e( 'Create a slider', 'rebel-slider' ); ?></a>
					<a class="button button-hero" href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( 'View all sliders', 'rebel-slider' ); ?></a>
				</p>
			</div>
			<iframe class="rsw-demo" title="<?php esc_attr_e( 'Example slider', 'rebel-slider' ); ?>" srcdoc="<?php echo esc_attr( Rebel_Slider_Options::demo_html() ); ?>"></iframe>
		</section>

		<section class="rsw-section">
			<h2><?php esc_html_e( 'Three steps to your first slider', 'rebel-slider' ); ?></h2>
			<ol class="rsw-steps">
				<?php foreach ( $steps as $i => $step ) : ?>
					<li>
						<span class="rsw-step-num" aria-hidden="true"><?php echo absint( $i + 1 ); ?></span>
						<h3><?php echo esc_html( $step[0] ); ?></h3>
						<p><?php echo esc_html( $step[1] ); ?></p>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>

		<?php if ( $sliders ) : ?>
			<section class="rsw-section">
				<h2><?php esc_html_e( 'Your sliders', 'rebel-slider' ); ?></h2>
				<table class="widefat striped rsw-sliders">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Slider', 'rebel-slider' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Slides', 'rebel-slider' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Shortcode', 'rebel-slider' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php
						foreach ( $sliders as $slider ) :
							$title    = get_the_title( $slider );
							$title    = '' !== $title ? $title : __( '(no title)', 'rebel-slider' );
							$edit_url = get_edit_post_link( $slider->ID );
							?>
							<tr>
								<td>
									<?php if ( $edit_url ) : ?>
										<a class="row-title" href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( $title ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $title ); ?>
									<?php endif; ?>
									<?php if ( 'publish' !== $slider->post_status ) : ?>
										<span class="rsw-status"><?php echo esc_html( get_post_status_object( $slider->post_status )->label ); ?></span>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( number_format_i18n( count( Rebel_Slider_Settings::get_slides( $slider->ID ) ) ) ); ?></td>
								<td><code>[rebel page_id="<?php echo absint( $slider->ID ); ?>"]</code></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</section>
		<?php endif; ?>

		<section class="rsw-section rsw-columns">
			<div class="rsw-card">
				<h2><?php esc_html_e( 'Transitions', 'rebel-slider' ); ?></h2>
				<ul class="rsw-effects">
					<?php foreach ( array_keys( $effects['modern'] ) as $effect ) : ?>
						<li><?php echo esc_html( $effect ); ?></li>
					<?php endforeach; ?>
				</ul>
				<p>
					<?php
					/* translators: %s: number of classic effects */
					echo esc_html( sprintf( __( 'Another %s effects are in the same list under "Classic".', 'rebel-slider' ), number_format_i18n( count( $effects['classic'] ) ) ) );
					?>
				</p>
			</div>
			<div class="rsw-card">
				<h2><?php esc_html_e( 'Text designs', 'rebel-slider' ); ?></h2>
				<div class="rsw-designs">
					<?php
					foreach ( Rebel_Slider_Options::modern_designs() as $design ) :
						if ( '' === $design[1] ) {
							continue;
						}
						?>
						<figure>
							<?php echo $design[1]; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG from the plugin. ?>
							<figcaption><?php echo esc_html( $design[0] ); ?></figcaption>
						</figure>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<section class="rsw-section rsw-columns">
			<div class="rsw-card">
				<h2><?php esc_html_e( 'Shortcode', 'rebel-slider' ); ?></h2>
				<p><code>[rebel page_id="123"]</code></p>
				<p><?php esc_html_e( 'Replace 123 with the ID of your slider. The finished shortcode is in the slider editor. Only published sliders are shown to visitors.', 'rebel-slider' ); ?></p>
			</div>
			<div class="rsw-card">
				<h2><?php esc_html_e( 'Tips', 'rebel-slider' ); ?></h2>
				<ul class="rsw-tips">
					<li><?php esc_html_e( 'Use images of the same size, so that nothing is cropped or stretched.', 'rebel-slider' ); ?></li>
					<li><?php esc_html_e( '"Use for all slides" copies one transition to every slide.', 'rebel-slider' ); ?></li>
					<li><?php esc_html_e( 'If text is hard to read, make the text box color darker in the Text style tab.', 'rebel-slider' ); ?></li>
				</ul>
			</div>
		</section>

		<p class="rsw-footer">
			<?php esc_html_e( 'Questions or ideas?', 'rebel-slider' ); ?>
			<a href="https://freelancermartin.com/contact-me/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Write your feedback', 'rebel-slider' ); ?></a>
		</p>
	</div>
	<?php
}
