<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();


$year     = absint( get_query_var( 'yowm_cohort_year' ) );

include YOWM_STUDIO_DIR . 'templates/cohort-nav.php';
$cohort   = YOWM_Studio::get_cohort_by_year( $year );
$resource = $GLOBALS['yowm_virtual_post'] ?? null;

if ( ! $resource instanceof WP_Post ) {
	echo '<main id="main"><div class="wide-container yowm-empty" style="padding:40px 0"><p>This item isn’t available in the ' . esc_html( (string) $year ) . ' classroom.</p><p><a href="' . esc_url( home_url( '/' . $year . '/' ) ) . '">← Back to classroom home</a></p></div></main>';
	get_footer();
	return;
}
$is_schedule = 'schedule' === YOWM_Studio::resource_type( $resource->ID );
?>
<main id="main" class="yowm-resource-page">
	<article>
		<header class="yowm-reading-header">
			<div class="yowm-reading-container">
				<p class="eyebrow">Class Info</p>
				<h1><?php echo esc_html( YOWM_Studio::resource_display_title( $resource->ID, $year ) ); ?></h1>
			</div>
		</header>

		<div class="yowm-reading-layout">
			<aside class="page-outline" data-page-outline aria-label="On this page">
				<p class="outline-title">On this page</p>
				<a class="yowm-outline-back" href="<?php echo esc_url( home_url( '/' . $year . '/#library' ) ); ?>">Class Info home</a>
				<nav data-page-outline-nav></nav>
			</aside>
			<div class="entry-content yowm-reading-container" data-outline-content>
				<?php if ( '' !== trim( (string) $resource->post_content ) ) : ?>
					<?php echo wp_kses_post( apply_filters( 'the_content', $resource->post_content ) ); ?>
				<?php endif; ?>
				<?php if ( $is_schedule && $cohort instanceof WP_Post && class_exists( 'YOWM_Schedule' ) ) : ?>
					<?php YOWM_Schedule::render_front( $cohort ); ?>
				<?php endif; ?>
			</div>
		</div>

		<div class="yowm-reading-container yowm-back-link">
			<a href="<?php echo esc_url( home_url( '/' . $year . '/' ) ); ?>">← Back to the <?php echo esc_html( $year ); ?> classroom</a>
		</div>
	</article>
</main>
<?php get_footer(); ?>
