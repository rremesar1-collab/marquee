<?php
/**
 * Become a Sponsor: why sponsor, real numbers, what sponsors get, levels, and a request form.
 * Drawn on the sponsor page (Festive theme template, or the Marquee section in other themes).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! ridgeroad_sp_page_on() ) {
	return;
}
$spu_nums   = ridgeroad_sp_numbers();
$spu_perks  = array_filter( array_map( 'trim', preg_split( '/\R/', (string) ridgeroad_mod( 'sp_perks' ) ) ) );
$spu_levels = ridgeroad_sp_levels();
$spu_color  = in_array( ridgeroad_mod( 'sp_color' ), array( 'red', 'blue' ), true ) ? ridgeroad_mod( 'sp_color' ) : 'green';
?>
<section id="become-a-sponsor" class="rr-spu" aria-labelledby="rr-spu-h">
	<h2 id="rr-spu-h" class="rr-ribbon"><span><?php echo esc_html( ridgeroad_mod( 'sp_page_title' ) ); ?></span></h2>
	<div class="rr-panel rr-panel--<?php echo esc_attr( $spu_color ); ?> rr-spu__why">
		<?php if ( '' !== trim( (string) ridgeroad_mod( 'sp_page_intro' ) ) ) : ?>
			<p class="rr-spu__intro"><?php echo esc_html( ridgeroad_mod( 'sp_page_intro' ) ); ?></p>
		<?php endif; ?>
		<?php if ( $spu_nums ) : ?>
			<ul class="rr-spu__nums">
				<?php foreach ( $spu_nums as $spu_n ) : ?>
					<li><b><?php echo esc_html( $spu_n[0] ); ?></b><span><?php echo esc_html( $spu_n[1] ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php if ( $spu_perks ) : ?>
			<h3 class="rr-spu__h"><?php esc_html_e( 'What sponsors get', 'ridgeroad' ); ?></h3>
			<ul class="rr-spu__perks">
				<?php foreach ( $spu_perks as $spu_p ) : ?>
					<li><span class="rr-spu__tick" aria-hidden="true">✓</span><?php echo esc_html( $spu_p ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>

	<?php if ( $spu_levels ) : ?>
		<ul class="rr-spu__levels" style="--n:<?php echo (int) count( $spu_levels ); ?>">
			<?php foreach ( $spu_levels as $spu_i => $spu_l ) : ?>
				<li class="rr-spu__level<?php echo count( $spu_levels ) > 1 && count( $spu_levels ) - 1 === $spu_i ? ' is-top' : ''; ?>">
					<h3><?php echo esc_html( $spu_l['name'] ); ?></h3>
					<?php if ( '' !== $spu_l['price'] ) : ?><p class="rr-spu__price"><?php echo esc_html( $spu_l['price'] ); ?></p><?php endif; ?>
					<?php if ( '' !== $spu_l['what'] ) : ?><p class="rr-spu__what"><?php echo esc_html( $spu_l['what'] ); ?></p><?php endif; ?>
					<a class="rr-btn rr-btn--red" href="#rr-spu-form" data-rr-spu-pick="<?php echo esc_attr( $spu_l['name'] ); ?>"><?php esc_html_e( 'Choose this', 'ridgeroad' ); ?></a>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<div class="rr-panel rr-panel--night rr-spu__form" id="rr-spu-form">
		<h3 class="rr-spu__h"><?php esc_html_e( 'Ask about sponsoring', 'ridgeroad' ); ?></h3>
		<p class="rr-spu__sub"><?php esc_html_e( 'Send us a note and we’ll get back to you.', 'ridgeroad' ); ?></p>
		<form data-rr-spu novalidate>
			<div class="rr-spu__row">
				<label><?php esc_html_e( 'Business name', 'ridgeroad' ); ?> <input name="biz" type="text" maxlength="80" required autocomplete="organization"></label>
				<label><?php esc_html_e( 'Your name', 'ridgeroad' ); ?> <input name="who" type="text" maxlength="60" autocomplete="name"></label>
			</div>
			<div class="rr-spu__row">
				<label><?php esc_html_e( 'Email', 'ridgeroad' ); ?> <input name="email" type="email" maxlength="100" autocomplete="email"></label>
				<label><?php esc_html_e( 'Phone', 'ridgeroad' ); ?> <input name="phone" type="tel" maxlength="30" autocomplete="tel"></label>
			</div>
			<?php if ( $spu_levels ) : ?>
				<label><?php esc_html_e( 'Level', 'ridgeroad' ); ?>
					<select name="level">
						<option value=""><?php esc_html_e( 'Not sure yet', 'ridgeroad' ); ?></option>
						<?php foreach ( $spu_levels as $spu_l ) : ?>
							<option value="<?php echo esc_attr( $spu_l['name'] ); ?>"><?php echo esc_html( $spu_l['name'] . ( '' !== $spu_l['price'] ? ' (' . $spu_l['price'] . ')' : '' ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endif; ?>
			<label><?php esc_html_e( 'Message (optional)', 'ridgeroad' ); ?> <textarea name="msg" rows="3" maxlength="800"></textarea></label>
			<label class="rr-spu__hp" aria-hidden="true">Website <input name="website" type="text" tabindex="-1" autocomplete="off"></label>
			<p class="rr-spu__msg" data-rr-spu-msg role="status" aria-live="polite"></p>
			<button type="submit" class="rr-btn rr-btn--red"><?php esc_html_e( 'Send', 'ridgeroad' ); ?></button>
		</form>
	</div>
</section>
<?php
ridgeroad_part( 'sponsors' ); // the businesses they'd be joining
