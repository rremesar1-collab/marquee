<?php
/**
 * Guestbook page (slug "guestbook"), when the guestbook has its own page.
 */
get_header();
ridgeroad_part( 'guestbook' );
if ( ! ridgeroad_mod( 'gb_show' ) ) {
	echo '<article class="rr-panel rr-panel--night rr-content"><p>' . esc_html__( 'The guestbook is resting right now. Check back soon!', 'ridgeroad' ) . '</p></article>';
}
?>
<p class="rr-kids__back"><a class="rr-btn rr-btn--red" href="<?php echo esc_url( home_url( '/' ) ); ?>">&larr; <?php esc_html_e( 'Back to the Show', 'ridgeroad' ); ?></a></p>
<?php
get_footer();
