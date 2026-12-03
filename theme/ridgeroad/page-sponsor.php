<?php
/**
 * Become a Sponsor page (slug "sponsor").
 */
get_header();
if ( ridgeroad_sp_page_on() ) {
	ridgeroad_part( 'sponsor-us' );
} else {
	echo '<article class="rr-panel rr-panel--night rr-content"><p>' . esc_html__( 'Thanks for your interest! Please get in touch with us to talk about sponsoring the show.', 'ridgeroad' ) . '</p></article>';
}
?>
<p class="rr-kids__back"><a class="rr-btn rr-btn--red" href="<?php echo esc_url( home_url( '/' ) ); ?>">&larr; <?php esc_html_e( 'Back to the Show', 'ridgeroad' ); ?></a></p>
<?php
get_footer();
