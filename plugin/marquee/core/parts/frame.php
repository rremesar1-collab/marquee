<?php
/**
 * Photo frame: visitors take or pick a photo and their phone puts the show's frame around it
 * (string lights, the show's name, the year and the website). The photo never leaves the phone.
 * Shared section: drawn by the festive theme and by the Marquee block/shortcode.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! ridgeroad_mod( 'show_frame' ) ) {
	return;
}
$rr_show = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
$rr_line = trim( (string) ridgeroad_mod( 'frame_line' ) );
$rr_line = '' !== $rr_line ? $rr_line : $rr_show;
// the frames visitors pick from: the owner's own first, then the built-in ones (those get a sign with the show's words)
$rr_frames = array();
foreach ( array_filter( array_map( 'absint', explode( ',', (string) ridgeroad_mod( 'frame_pics' ) ) ) ) as $rr_id ) {
	$rr_u = wp_get_attachment_image_url( $rr_id, 'full' );
	if ( $rr_u ) {
		$rr_frames[] = array(
			'u' => $rr_u,
			's' => (string) wp_get_attachment_image_url( $rr_id, 'medium' ),
			't' => wp_specialchars_decode( get_the_title( $rr_id ), ENT_QUOTES ),
		);
	}
}
$rr_built = ridgeroad_frame_builtins();
foreach ( ridgeroad_frame_builtin_on() as $rr_k ) {
	$rr_frames[] = array(
		'u'    => RR_FEAT_URL . 'assets/frames/' . $rr_k . '.webp',
		's'    => RR_FEAT_URL . 'assets/frames/' . $rr_k . '-s.webp',
		'ul'   => RR_FEAT_URL . 'assets/frames/' . $rr_k . '-l.webp',   // wide version, for wide photos
		'sl'   => RR_FEAT_URL . 'assets/frames/' . $rr_k . '-l-s.webp',
		't'    => $rr_built[ $rr_k ],
		'sign' => $rr_k,
	);
}
$rr_year = 'halloween' === ridgeroad_mod( 'count_to' )
	/* translators: %s: the year, like 2026 */
	? sprintf( __( 'Halloween %s', 'ridgeroad' ), wp_date( 'Y' ) )
	/* translators: %s: the year, like 2026 */
	: sprintf( __( 'Christmas %s', 'ridgeroad' ), wp_date( 'Y' ) );
$rr_sub  = trim( (string) ridgeroad_mod( 'frame_sub' ) );
$rr_flogo = (int) ridgeroad_mod( 'frame_logo' );
wp_enqueue_script( 'ridgeroad-frame', RR_FEAT_URL . 'assets/js/frame.js', array(), RIDGEROAD_VERSION . '.' . (int) @filemtime( RR_FEAT_DIR . 'assets/js/frame.js' ), true );
wp_localize_script( 'ridgeroad-frame', 'RRFrame', array(
	'line'  => $rr_line,
	'frames' => $rr_frames,
	'year'  => $rr_year,
	'big'   => '' !== trim( (string) ridgeroad_mod( 'frame_line' ) ) ? trim( (string) ridgeroad_mod( 'frame_line' ) ) : $rr_show,
	'sub'   => '' !== $rr_sub ? str_replace( '{year}', wp_date( 'Y' ), $rr_sub ) : $rr_year,
	'flogo' => $rr_flogo ? (string) wp_get_attachment_image_url( $rr_flogo, 'large' ) : '',
	'logo'  => get_theme_mod( 'custom_logo' ) ? (string) wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'large' ) : '',
	'own'   => '' !== trim( (string) ridgeroad_mod( 'frame_line' ) ),
	'site'  => preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( home_url() ) ),
	'file'  => sanitize_title( $rr_show ) . '-' . wp_date( 'Y' ) . '.jpg',
	'share' => $rr_line,
	't'     => array(
		'bad'    => __( 'That picture couldn’t be opened. Try another one.', 'ridgeroad' ),
		'saved'  => __( 'Saved! Look in your Photos or Downloads.', 'ridgeroad' ),
		'hold'   => __( 'Press and hold the picture to save it.', 'ridgeroad' ),
	),
) );
?>
<?php
$rr_fwhen = 'always' === ridgeroad_mod( 'frame_when' ) ? 'always' : 'running';
$rr_fctx  = ridgeroad_home_ctx();
?>
<section id="photo" class="rr-photo<?php echo ridgeroad_mod( 'frame_touch' ) ? ' rr-photo--touch' : ''; ?>" data-rr-frame-when="<?php echo esc_attr( $rr_fwhen ); ?>"<?php echo 'running' === $rr_fwhen && 'running' !== ( $rr_fctx['status']['state'] ?? '' ) ? ' hidden' : ''; ?> aria-labelledby="rr-frame-h">
	<h2 id="rr-frame-h" class="rr-ribbon"><span><?php echo esc_html( ridgeroad_mod( 'frame_title' ) ); ?></span></h2>
	<div class="rr-panel rr-panel--night rr-photo__panel" data-rr-frame>
		<div class="rr-photo__start" data-rr-frame-start>
			<p class="rr-photo__text"><?php esc_html_e( 'Snap a picture of your crew in front of the lights, and we’ll put a Christmas frame around it to share.', 'ridgeroad' ); ?></p>
			<label class="rr-btn rr-btn--gold rr-photo__pick">
				<input type="file" accept="image/*" data-rr-frame-file hidden>
				<span aria-hidden="true">📷</span> <?php esc_html_e( 'Take or pick a picture', 'ridgeroad' ); ?>
			</label>
			<small class="rr-photo__fine"><?php esc_html_e( 'Your picture stays on your phone. Nothing is uploaded.', 'ridgeroad' ); ?></small>
		</div>
		<div class="rr-photo__done" data-rr-frame-done hidden>
			<img class="rr-photo__img" data-rr-frame-img alt="<?php esc_attr_e( 'Your picture in the Christmas frame', 'ridgeroad' ); ?>">
			<?php if ( count( $rr_frames ) > 1 ) : ?>
				<div class="rr-photo__choose" role="group" aria-labelledby="rr-frame-pick">
					<p id="rr-frame-pick" class="rr-photo__choose-h"><?php esc_html_e( 'Pick a frame', 'ridgeroad' ); ?></p>
					<div class="rr-photo__frames">
						<?php foreach ( $rr_frames as $rr_i => $rr_f ) : ?>
							<button type="button" class="rr-photo__fr" data-rr-frame-pick="<?php echo (int) $rr_i; ?>" aria-pressed="<?php echo 0 === $rr_i ? 'true' : 'false'; ?>"><img src="<?php echo esc_url( $rr_f['s'] ? $rr_f['s'] : $rr_f['u'] ); ?>" alt="" loading="lazy"><span><?php echo esc_html( $rr_f['t'] ); ?></span></button>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>
			<p class="rr-photo__btns">
				<button type="button" class="rr-btn rr-btn--gold" data-rr-frame-share hidden><?php esc_html_e( 'Share', 'ridgeroad' ); ?></button>
				<a class="rr-btn rr-btn--ghost" data-rr-frame-save download><?php esc_html_e( 'Save the picture', 'ridgeroad' ); ?></a>
				<button type="button" class="rr-btn rr-btn--ghost" data-rr-frame-again><?php esc_html_e( 'Use another picture', 'ridgeroad' ); ?></button>
			</p>
			<p class="rr-photo__msg" data-rr-frame-msg role="status"></p>
		</div>
	</div>
</section>
