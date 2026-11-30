<?php
/**
 * Donate.
 * Shared section: drawn by the festive theme and by the Marquee block/shortcode.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
extract( ridgeroad_home_ctx(), EXTR_SKIP ); // $status, $np, $wx, $opts, $b_title, $b_text, $b_mod, $np_text, $station, $forecast
?>
<?php
$rr_don    = ridgeroad_mod( 'cashapp_url' );
$rr_banner = ridgeroad_mod( 'donate_banner' );
$rr_cash   = (bool) preg_match( '~cash\.app|cash\.me~i', (string) $rr_don );
?>
<?php if ( $rr_don && $rr_banner ) : ?>
	<section class="rr-panel rr-panel--red rr-donate rr-donate--banner">
		<div class="rr-donate__copy">
			<h2 class="rr-h"><span class="rr-h__heart"><?php echo ridgeroad_cicon( 'heart' ); ?></span><?php echo esc_html( ridgeroad_mod( 'donate_title' ) ); ?></h2>
			<?php if ( ridgeroad_mod( 'donate_text' ) ) : ?><p><?php echo esc_html( ridgeroad_mod( 'donate_text' ) ); ?></p><?php endif; ?>
		</div>
		<a class="rr-donate__banner" href="<?php echo esc_url( $rr_don ); ?>" target="_blank" rel="noopener">
			<img src="<?php echo esc_url( $rr_banner ); ?>" alt="<?php echo esc_attr( ridgeroad_mod( 'cashapp_label' ) ); ?>" loading="lazy">
		</a>
	</section>
<?php elseif ( $rr_don ) : ?>
	<section class="rr-panel rr-panel--red rr-donate">
		<span class="rr-donate__art" aria-hidden="true"></span>
		<div class="rr-donate__copy">
			<h2 class="rr-h"><span class="rr-h__heart"><?php echo ridgeroad_cicon( 'heart' ); ?></span><?php echo esc_html( ridgeroad_mod( 'donate_title' ) ); ?></h2>
			<p><?php echo esc_html( ridgeroad_mod( 'donate_text' ) ); ?></p>
			<a class="rr-btn rr-btn--red" href="<?php echo esc_url( $rr_don ); ?>" target="_blank" rel="noopener"><?php echo esc_html( ridgeroad_mod( 'cashapp_label' ) ); ?><?php echo ridgeroad_cicon( 'external' ); ?></a>
		</div>
		<div class="rr-qr">
			<?php if ( ridgeroad_mod( 'cashapp_qr' ) ) : ?>
				<img src="<?php echo esc_url( ridgeroad_mod( 'cashapp_qr' ) ); ?>" alt="<?php echo $rr_cash ? esc_attr__( 'Cash App QR code', 'ridgeroad' ) : esc_attr__( 'Donation QR code', 'ridgeroad' ); ?>" width="150" height="150">
			<?php else : ?>
				<div class="rr-qr__gen" data-qr="<?php echo esc_url( $rr_don ); ?>" role="img" aria-label="<?php echo $rr_cash ? esc_attr__( 'Cash App QR code', 'ridgeroad' ) : esc_attr__( 'Donation QR code', 'ridgeroad' ); ?>"></div>
			<?php endif; ?>
			<?php if ( $rr_cash ) : ?><span class="rr-qr__badge">$</span><?php endif; ?>
		</div>
	</section>
<?php endif; ?>
