<?php
/**
 * Cards that open the Songs page, the Kids' Corner and the Guestbook page.
 * Shared section: drawn by the festive theme and by the Marquee block/shortcode.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
extract( ridgeroad_home_ctx(), EXTR_SKIP ); // $status, $np, $wx, $opts, $b_title, $b_text, $b_mod, $np_text, $station, $forecast

$rr_kids  = ridgeroad_mod( 'kids_show' ) && ridgeroad_kids_url();
$rr_songs = ridgeroad_songs_page_on() && ridgeroad_songs_url() && ridgeroad_mod( 'songs_card' );
$rr_vids  = ridgeroad_mod( 'seq_show' ) && ridgeroad_sequence_videos();
$rr_votes = ridgeroad_mod( 'songs_show' ) && ridgeroad_song_list();
$rr_gb = function_exists( 'ridgeroad_gb_own_page' ) && ridgeroad_gb_own_page() && ridgeroad_gb_view_url();
$rr_cards = array();
if ( $rr_songs ) {
	$rr_cards[] = array(
		'color' => 'red',
		'icon'  => 'music',
		'url'   => ridgeroad_songs_url(),
		'title' => $rr_vids && $rr_votes ? __( 'Videos & Voting', 'ridgeroad' ) : ( $rr_vids ? __( 'Show Videos', 'ridgeroad' ) : __( 'Vote for a Song', 'ridgeroad' ) ),
		'text'  => $rr_vids && $rr_votes ? __( 'Watch this year’s songs and vote for Fan Favorite Friday', 'ridgeroad' ) : ( $rr_vids ? __( 'Watch videos of this year’s songs', 'ridgeroad' ) : __( 'Pick your favorite song for Fan Favorite Friday', 'ridgeroad' ) ),
		'go'    => $rr_vids ? __( 'Watch', 'ridgeroad' ) : __( 'Vote', 'ridgeroad' ),
	);
}
if ( $rr_kids ) {
	// what's on in the Kids' Corner (each part can be switched off)
	$rr_parts = array();
	if ( ridgeroad_mod( 'names_on' ) ) {
		$rr_parts[] = __( 'your name in lights', 'ridgeroad' );
	}
	if ( ridgeroad_mod( 'lab_on' ) ) {
		$rr_parts[] = __( 'make a light show', 'ridgeroad' );
	}
	if ( ridgeroad_mod( 'coloring_on' ) && ridgeroad_coloring_pages() ) {
		$rr_parts[] = __( 'coloring pages', 'ridgeroad' );
	}
	if ( ridgeroad_mod( 'games_on' ) ) {
		$rr_parts[] = __( 'games', 'ridgeroad' );
	}
	$rr_text = $rr_parts ? wp_sprintf( '%l', $rr_parts ) : __( 'Fun things to do for kids', 'ridgeroad' );
	$rr_cards[] = array(
		'color' => 'green',
		'icon'  => 'gift',
		'url'   => ridgeroad_kids_url(),
		'title' => ridgeroad_mod( 'kids_title' ),
		'text'  => function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $rr_text, 0, 1 ) ) . mb_substr( $rr_text, 1 ) : ucfirst( $rr_text ),
		'go'    => __( 'Let’s Play', 'ridgeroad' ),
	);
}
if ( $rr_gb ) {
	$rr_cards[] = array(
		'color' => 'blue',
		'icon'  => 'mail',
		'url'   => ridgeroad_gb_view_url(),
		'title' => __( 'Guestbook', 'ridgeroad' ),
		'text'  => __( 'Read the messages from visitors and leave one of your own', 'ridgeroad' ),
		'go'    => __( 'Sign It', 'ridgeroad' ),
	);
}
if ( $rr_cards ) : ?>
<div class="rr-explore rr-explore--n<?php echo count( $rr_cards ); ?>">
	<?php foreach ( $rr_cards as $rr_c ) : ?>
	<a class="rr-panel rr-panel--<?php echo esc_attr( $rr_c['color'] ); ?> rr-tip rr-xcard" href="<?php echo esc_url( $rr_c['url'] ); ?>">
		<span class="rr-xcard__icon" aria-hidden="true"><?php echo ridgeroad_cicon( $rr_c['icon'] ); ?></span>
		<h3><?php echo esc_html( $rr_c['title'] ); ?></h3>
		<p><?php echo esc_html( $rr_c['text'] ); ?></p>
		<span class="rr-xcard__go"><?php echo esc_html( $rr_c['go'] ); ?></span>
	</a>
	<?php endforeach; ?>
</div>
<?php endif; ?>
