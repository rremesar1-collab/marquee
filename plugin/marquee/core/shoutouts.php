<?php
/**
 * "Your Name in Lights": kids send their first name from the Kids' Corner and
 * FPP shows it on the garage-door projector and the TV in a short break between songs.
 *
 * - Names are accepted only while the show is running.
 * - First name only, letters only, plus a message picked from a short list (Marquee: your own messages).
 * - Bad-word filter (with l33t-speak folding), your own block list, per-phone limits.
 * - Names go live automatically if they pass the filter; block any of them in
 *   WP Admin -> Kids' Names.
 * - FPP pulls the queue with a secret key (the site never connects into your
 *   home network) and reports back what it showed.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The standard messages kids pick from (NAME is where the name goes). */
function ridgeroad_name_greetings_std() {
	return array(
		'merry'    => 'Merry Christmas, NAME!',
		'holidays' => 'Happy Holidays, NAME!',
		'santa'    => 'Hi Santa! Love, NAME',
		'shine'    => 'NAME, you shine bright!',
	);
}

/** Messages kids pick from: key => 'Merry Christmas, NAME!'. Marquee lets the show owner write their own. */
function ridgeroad_name_greetings() {
	$g = apply_filters( 'ridgeroad_name_greetings', ridgeroad_name_greetings_std() );
	return is_array( $g ) && $g ? $g : ridgeroad_name_greetings_std();
}

/** The message as it goes on the screens: "MERRY CHRISTMAS, Emma!" */
function ridgeroad_name_message( $tpl, $name ) {
	$tpl = false === strpos( $tpl, 'NAME' ) ? $tpl . ' NAME' : $tpl;
	$k   = strpos( $tpl, 'NAME' );                        // only this one is the name ("Your name in lights, NAME!")
	return mb_strtoupper( substr( $tpl, 0, $k ), 'UTF-8' ) . $name . mb_strtoupper( substr( $tpl, $k + 4 ), 'UTF-8' );
}

add_action( 'init', function () {
	register_post_type( 'rr_shoutout', array(
		'labels'          => array(
			'name'          => __( 'Kids’ Names', 'ridgeroad' ),
			'singular_name' => __( 'Kid’s Name', 'ridgeroad' ),
			'menu_name'     => __( 'Kids’ Names', 'ridgeroad' ),
			'all_items'     => __( 'Names in Lights', 'ridgeroad' ),
			'not_found'     => __( 'No names yet.', 'ridgeroad' ),
		),
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => function_exists( 'marquee_get' ) ? 'marquee' : true, // under the Marquee menu on Marquee sites
		'menu_icon'       => 'dashicons-megaphone',
		'menu_position'   => 27,
		'supports'        => array( 'title' ),
		'capability_type' => 'post',
		'map_meta_cap'    => true,
		'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
	) );
} );

/**
 * The key an FPP sent with its request. FPP plugin 3.19+ sends it in a header and the request body, never in
 * the web address (so it doesn't end up in the web server's logs); older ones put it in the address.
 */
function ridgeroad_names_req_key() {
	$k = isset( $_SERVER['HTTP_X_MARQUEE_KEY'] ) ? wp_unslash( $_SERVER['HTTP_X_MARQUEE_KEY'] ) : ''; // phpcs:ignore
	if ( '' === $k && isset( $_POST['key'] ) ) { // phpcs:ignore
		$k = wp_unslash( $_POST['key'] ); // phpcs:ignore
	}
	if ( '' === $k && isset( $_GET['key'] ) ) { // phpcs:ignore
		$k = wp_unslash( $_GET['key'] ); // phpcs:ignore
	}
	return sanitize_text_field( (string) $k );
}

/** The FPP key (created once, shown in the Customizer). */
function ridgeroad_names_key() {
	$k = get_option( 'ridgeroad_names_key' );
	if ( ! $k ) {
		$k = wp_generate_password( 32, false );
		update_option( 'ridgeroad_names_key', $k, false );
	}
	return $k;
}

function ridgeroad_names_open() {
	if ( ! ridgeroad_mod( 'names_on' ) ) {
		return false;
	}
	$s = ridgeroad_status();
	return 'running' === $s['state'] || ridgeroad_mod( 'names_always' );
}

/**
 * "Only at the show": the distance (miles) a phone must be within to send a name,
 * or null when names can be sent from anywhere (or the show's location isn't set).
 */
function ridgeroad_names_geo() {
	if ( ! ridgeroad_mod( 'names_geo' ) || ( ! (float) RIDGEROAD_LAT && ! (float) RIDGEROAD_LON ) ) {
		return null;
	}
	$mi = (float) ridgeroad_mod( 'names_geo_miles' );
	return max( 0.1, min( 50.0, $mi > 0 ? $mi : 0.5 ) );
}
/** Miles between two points (great-circle). */
function ridgeroad_miles_between( $lat1, $lon1, $lat2, $lon2 ) {
	$r = 3958.8;
	$a = sin( deg2rad( $lat2 - $lat1 ) / 2 ) ** 2 + cos( deg2rad( $lat1 ) ) * cos( deg2rad( $lat2 ) ) * sin( deg2rad( $lon2 - $lon1 ) / 2 ) ** 2;
	return 2 * $r * asin( min( 1, sqrt( $a ) ) );
}

/* -------------------------------------------------------------------------
 * Filter
 * ---------------------------------------------------------------------- */
function ridgeroad_name_fold( $s ) {
	$s = strtolower( remove_accents( $s ) );
	$s = strtr( $s, array( '0' => 'o', '1' => 'i', '!' => 'i', '3' => 'e', '4' => 'a', '@' => 'a', '5' => 's', '$' => 's', '7' => 't', '8' => 'b', '+' => 't', '|' => 'l' ) );
	$s = preg_replace( '/[^a-z]/', '', $s );
	return preg_replace( '/(.)\1+/', '$1', $s ); // "fuuuun" -> "fun"
}

/** Offensive pieces blocked anywhere inside a name (folded). */
function ridgeroad_name_block_contains() {
	return array_map( 'ridgeroad_name_fold', array(
		'fuck', 'fuk', 'fck', 'shit', 'shyt', 'bitch', 'btch', 'cunt', 'cock', 'pussy', 'pusy', 'asshole', 'bastard',
		'slut', 'whore', 'nigg', 'niga', 'nigr', 'kike', 'retard', 'rapist', 'penis', 'vagina', 'porn', 'nazi', 'hitler', 'dick',
	) );
}
/** Words blocked when they ARE the whole name (folded). Your own block list is added here. */
function ridgeroad_name_block_exact() {
	$base  = array( 'ass', 'arse', 'hoe', 'hoes', 'fag', 'spic', 'chink', 'rape', 'sex', 'sexy', 'tits', 'boob', 'boobs', 'butt',
		'poop', 'pee', 'fart', 'damn', 'hell', 'crap', 'kill', 'killer', 'die', 'dead', 'death', 'gun', 'guns', 'drug', 'drugs',
		'weed', 'stupid', 'idiot', 'dumb', 'loser', 'hate', 'ugly', 'kkk', 'gay', 'satan', 'devil', 'trump', 'biden', 'balls',
		'anal', 'anus', 'milf', 'diaper', 'nobody', 'anonymous', 'test', 'santa', 'grinch', 'mom', 'dad', 'yourmom', 'none', 'name' );
	$extra = preg_split( '/[\s,]+/', strtolower( (string) ridgeroad_mod( 'names_block' ) ) );
	return array_values( array_filter( array_unique( array_map( 'ridgeroad_name_fold', array_merge( $base, $extra ) ) ) ) );
}

/** Real names that contain a blocked piece, so they still work. */
function ridgeroad_name_allow() {
	return array( 'dickson', 'dickens', 'dickinson', 'benedick', 'hancock', 'peacock', 'cockburn', 'scunthorpe', 'dickie' );
}

/** Returns a clean upper-case first name, or '' if it can't be shown. */
function ridgeroad_clean_kid_name( $raw ) {
	$raw = trim( wp_strip_all_tags( (string) $raw ) );
	$raw = preg_split( '/\s+/', $raw )[0];
	if ( ! preg_match( "/^[A-Za-zÀ-ÿ][A-Za-zÀ-ÿ'\-]{1,13}$/u", $raw ) ) {
		return '';
	}
	$fold = ridgeroad_name_fold( $raw );
	if ( strlen( $fold ) < 2 ) {
		return '';
	}
	if ( in_array( $fold, ridgeroad_name_block_exact(), true ) ) {
		return '';
	}
	if ( ! in_array( $fold, array_map( 'ridgeroad_name_fold', ridgeroad_name_allow() ), true ) ) {
		foreach ( ridgeroad_name_block_contains() as $w ) {
			if ( $w && false !== strpos( $fold, $w ) ) {
				return '';
			}
		}
		// keyboard mash / no vowels ("xkcd", "zzzz")
		if ( ! preg_match( '/[aeiouy]/', $fold ) ) {
			return '';
		}
	}
	return mb_strtoupper( remove_accents( $raw ) );
}

/* -------------------------------------------------------------------------
 * Kids send a name
 * ---------------------------------------------------------------------- */
add_action( 'wp_ajax_rr_name_send', 'ridgeroad_name_send' );
add_action( 'wp_ajax_nopriv_rr_name_send', 'ridgeroad_name_send' );
function ridgeroad_name_send() {
	nocache_headers();
	$fail = function ( $m, $code = 400 ) {
		wp_send_json_error( array( 'message' => $m ), $code );
	};
	if ( ! check_ajax_referer( 'rr_names', 'nonce', false ) ) {
		$fail( __( 'Please refresh the page and try again.', 'ridgeroad' ) );
	}
	if ( ! empty( $_POST['website'] ) ) {
		wp_send_json_success( array( 'place' => 1 ) );
	}
	if ( ! ridgeroad_names_open() ) {
		$fail( __( 'Names can only be sent while the show is on. Come back during show time!', 'ridgeroad' ) );
	}
	// "Only at the show": the phone's location is compared with the show's and never stored.
	// The show owner and Show helpers can send test names from anywhere.
	$geo = ridgeroad_names_geo();
	if ( $geo && ! ( function_exists( 'ridgeroad_ctl_can' ) && ridgeroad_ctl_can() ) ) {
		$lat = isset( $_POST['lat'] ) ? (float) $_POST['lat'] : 0.0;
		$lon = isset( $_POST['lon'] ) ? (float) $_POST['lon'] : 0.0;
		if ( ! isset( $_POST['lat'], $_POST['lon'] ) || abs( $lat ) > 90 || abs( $lon ) > 180 || ( ! $lat && ! $lon ) ) {
			$fail( __( 'To send your name, let this page see your location when your phone asks. It’s only used to check you’re at the show.', 'ridgeroad' ), 403 );
		}
		$acc   = isset( $_POST['acc'] ) ? max( 0.0, (float) $_POST['acc'] ) : 0.0; // meters
		$slack = min( $acc / 1609.344, 0.25 ); // allow for a fuzzy phone fix, up to a quarter mile
		if ( ridgeroad_miles_between( $lat, $lon, (float) RIDGEROAD_LAT, (float) RIDGEROAD_LON ) - $slack > $geo ) {
			$fail( __( 'Your name can only go up in lights when you’re at the show. Come see us!', 'ridgeroad' ), 403 );
		}
	}
	$name = ridgeroad_clean_kid_name( isset( $_POST['kid'] ) ? wp_unslash( $_POST['kid'] ) : '' );
	if ( '' === $name ) {
		$fail( __( 'Hmm, Santa’s elves can’t put that one in lights. Please type just your first name.', 'ridgeroad' ) );
	}
	$msgs = ridgeroad_name_greetings();
	$g    = isset( $_POST['greet'] ) ? sanitize_key( $_POST['greet'] ) : '';
	$g    = isset( $msgs[ $g ] ) ? $g : array_keys( $msgs )[0];

	// limits: a few names from one phone/network (3 unless the show picked another number), then a wait
	// (1 hour unless the show picked longer), and no repeats of the same name for 20 minutes.
	// A logged-in site admin (you, testing) skips both limits.
	$admin = current_user_can( 'manage_options' );
	$ip    = ridgeroad_ip_hash();
	$k     = 'rr_nm_' . $ip;
	$got   = get_transient( $k );
	$n     = is_array( $got ) ? (int) $got['n'] : (int) $got;
	$until = is_array( $got ) ? (int) $got['until'] : 0;
	$most  = max( 1, min( 10, (int) apply_filters( 'ridgeroad_names_per_phone', 3 ) ) );
	$wait  = max( 1, min( 24, (int) apply_filters( 'ridgeroad_names_wait_hours', 1 ) ) );
	if ( ! $admin && $n >= $most ) {
		if ( $wait > 1 && $until > time() ) {
			// a longer wait: say when they can send again ("9:30 PM", or the day for tomorrow)
			$tz   = function_exists( 'ridgeroad_tz' ) ? ridgeroad_tz() : wp_timezone();
			$same = wp_date( 'Ymd', $until, $tz ) === wp_date( 'Ymd', time(), $tz );
			$when = wp_date( $same ? __( 'g:i A', 'ridgeroad' ) : __( 'l g:i A', 'ridgeroad' ), $until, $tz );
			$fail( 1 === $most
				/* translators: %s: when they can send again, e.g. 9:30 PM or Saturday 6:00 PM */
				? sprintf( __( 'You already sent your name! Watch for it in the show. You can send another after %s.', 'ridgeroad' ), $when )
				/* translators: 1: how many names one phone can send, 2: when they can send again, e.g. 9:30 PM */
				: sprintf( __( 'You already sent %1$d names! Watch for them in the show. You can send more after %2$s.', 'ridgeroad' ), $most, $when ), 429 );
		}
		$fail( 1 === $most
			? __( 'You already sent your name! Watch for it in the show. You can send another in a little while.', 'ridgeroad' )
			/* translators: %d: how many names one phone can send in an hour */
			: sprintf( _n( 'You already sent %d name! Watch for it in the show. You can send more in a little while.', 'You already sent %d names! Watch for them in the show. You can send more in a little while.', $most, 'ridgeroad' ), $most ), 429 );
	}
	$dup = get_posts( array(
		'post_type'   => 'rr_shoutout',
		'post_status' => 'publish',
		'title'       => $name,
		'date_query'  => array( array( 'after' => '20 minutes ago' ) ),
		'fields'      => 'ids',
		'numberposts' => 1,
	) );
	if ( $dup && ! $admin ) {
		wp_send_json_success( array( 'place' => ridgeroad_name_place( $dup[0] ), 'text' => get_post_meta( $dup[0], '_rr_text', true ), 'again' => true, 'live' => (bool) apply_filters( 'ridgeroad_names_live', false ), 'songs' => ridgeroad_names_songs_left(), 'id' => (int) $dup[0], 'st' => ridgeroad_name_status_token( $dup[0] ) ) );
	}
	if ( count( ridgeroad_name_queue( 40 ) ) >= 40 ) {
		$fail( __( 'Lots of names right now! Please try again in a few minutes.', 'ridgeroad' ), 429 );
	}
	$err = (string) apply_filters( 'ridgeroad_name_send_error', '' ); // Marquee: a picture sent with the name is checked here
	if ( '' !== $err ) {
		$fail( $err );
	}
	$id = wp_insert_post( array( 'post_type' => 'rr_shoutout', 'post_status' => 'publish', 'post_title' => $name ), true );
	if ( is_wp_error( $id ) ) {
		$fail( __( 'Something went wrong. Please try again.', 'ridgeroad' ) );
	}
	$text = ridgeroad_name_message( $msgs[ $g ], $name );
	update_post_meta( $id, '_rr_text', $text );
	// the color the kid picked for their name ('' = the show's own color)
	$pick = isset( $_POST['color'] ) ? sanitize_key( wp_unslash( $_POST['color'] ) ) : '';
	if ( ridgeroad_mod( 'names_pick_color' ) && isset( ridgeroad_name_colors()[ $pick ] ) ) {
		update_post_meta( $id, '_rr_color', ridgeroad_name_colors()[ $pick ][1] );
		ridgeroad_stat_add( 'name_color' );
	}
	// the little picture the kid picked to go with their name
	$pk = isset( $_POST['pic'] ) ? sanitize_key( wp_unslash( $_POST['pic'] ) ) : '';
	if ( ridgeroad_mod( 'names_pick_pic' ) && isset( ridgeroad_name_pics()[ $pk ] ) ) {
		update_post_meta( $id, '_rr_pic', $pk );
	}
	// themed sequences (Marquee): the theme the kid picked, '' = the classic break
	$theme = apply_filters( 'ridgeroad_name_theme', '', isset( $_POST['theme'] ) ? sanitize_title( wp_unslash( $_POST['theme'] ) ) : '' );
	if ( $theme ) {
		update_post_meta( $id, '_rr_theme', $theme );
		ridgeroad_stat_add( 'name_theme' );
	}
	update_post_meta( $id, '_rr_shown', 0 );
	ridgeroad_stat_add( 'name_sent' );
	if ( ! $admin ) {
		// the wait counts from this phone's first name, so a 2-hour wait means 2 hours after it started
		$until = $until > time() ? $until : time() + $wait * HOUR_IN_SECONDS;
		set_transient( $k, array( 'n' => $n + 1, 'until' => $until ), max( 60, $until - time() ) );
	}
	do_action( 'ridgeroad_name_added', $id, $text ); // Marquee: make the spoken version
	$theme_name = ( $theme && function_exists( 'marquee_themes' ) && isset( marquee_themes()[ $theme ] ) ) ? marquee_themes()[ $theme ]['name'] : '';
	wp_send_json_success( array( 'place' => ridgeroad_name_place( $id ), 'text' => $text, 'id' => $id, 'buzz' => ridgeroad_buzz_token( $id ), 'theme' => $theme_name, 'live' => (bool) apply_filters( 'ridgeroad_names_live', false ), 'songs' => ridgeroad_names_songs_left(), 'st' => ridgeroad_name_status_token( $id ) ) );
}

/* -------------------------------------------------------------------------
 * Where a sent name is now, for the phone that sent it (the "you're #3 in line" line keeps itself up to date)
 * ---------------------------------------------------------------------- */
function ridgeroad_name_status_token( $id ) {
	return substr( wp_hash( 'rr_name_status|' . (int) $id ), 0, 20 );
}
add_action( 'wp_ajax_rr_name_status', 'ridgeroad_name_status_ajax' );
add_action( 'wp_ajax_nopriv_rr_name_status', 'ridgeroad_name_status_ajax' );
function ridgeroad_name_status_ajax() {
	nocache_headers();
	header( 'X-Cache-Enabled: False' );
	$id  = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0; // phpcs:ignore
	$tok = isset( $_GET['st'] ) ? sanitize_text_field( wp_unslash( $_GET['st'] ) ) : ''; // phpcs:ignore
	if ( ! $id || 'rr_shoutout' !== get_post_type( $id ) || ! hash_equals( ridgeroad_name_status_token( $id ), $tok ) ) {
		wp_send_json_success( array( 'state' => 'gone' ) ); // blocked or removed: the phone just stops asking
	}
	if ( 'publish' !== get_post_status( $id ) ) {
		wp_send_json_success( array( 'state' => 'gone' ) );
	}
	$shown = (int) get_post_meta( $id, '_rr_shown', true );
	if ( $shown ) {
		wp_send_json_success( array( 'state' => 'shown', 'at' => wp_date( get_option( 'time_format' ) ?: 'g:i a', $shown ) ) );
	}
	$place = ridgeroad_name_place( $id );
	$live  = (bool) apply_filters( 'ridgeroad_names_live', false );
	$f     = get_option( 'ridgeroad_fpp' );
	$f     = is_array( $f ) ? $f : array();
	$play  = 'playing' === ( $f['status'] ?? '' );
	$per   = ridgeroad_names_per_break();
	$state = 'wait';
	if ( ! ridgeroad_mod( 'names_on' ) || ridgeroad_names_paused() || ! $play ) {
		$state = 'off';                                    // the show isn't playing (or names are paused) right now
	} elseif ( ! $live && ! empty( $f['in_break'] ) && $place <= $per && (int) get_post_time( 'U', true, $id ) <= (int) ( $f['break_at'] ?? 0 ) ) {
		$state = 'now';                                    // in the names break playing right now
	} elseif ( ! $live && empty( $f['in_break'] ) && $place <= $per && ridgeroad_names_songs_left() <= 1 ) {
		$state = 'next';                                   // in the next names break, after this song
	}
	$songs = $live ? 0 : ridgeroad_name_songs_ahead( $id );
	wp_send_json_success( array( 'state' => $state, 'place' => $place, 'songs' => $songs, 'live' => $live ) );
}

/** Waiting names, oldest first (names older than 2 hours are skipped). */
function ridgeroad_name_queue( $limit = 50 ) {
	return get_posts( array(
		'post_type'   => 'rr_shoutout',
		'post_status' => 'publish',
		'numberposts' => $limit,
		'orderby'     => 'date',
		'order'       => 'ASC',
		'meta_query'  => array( array( 'key' => '_rr_shown', 'value' => '0' ) ), // phpcs:ignore
		'date_query'  => array( array( 'after' => '45 minutes ago' ) ),
	) );
}
/* The colors kids can pick for their name: slug => array( label, screen color ). */
function ridgeroad_name_colors() {
	return array(
		'red'    => array( __( 'Red', 'ridgeroad' ), '#FF2A2A' ),
		'green'  => array( __( 'Green', 'ridgeroad' ), '#22DD44' ),
		'blue'   => array( __( 'Blue', 'ridgeroad' ), '#2E8BFF' ),
		'purple' => array( __( 'Purple', 'ridgeroad' ), '#B04CFF' ),
		'pink'   => array( __( 'Pink', 'ridgeroad' ), '#FF4FB8' ),
		'gold'   => array( __( 'Gold', 'ridgeroad' ), '#FFC21A' ),
	);
}

function ridgeroad_name_place( $id ) {
	$ids = wp_list_pluck( ridgeroad_name_queue( 200 ), 'ID' );
	$i   = array_search( (int) $id, array_map( 'intval', $ids ), true );
	return false === $i ? 1 : $i + 1;
}

/* -------------------------------------------------------------------------
 * FPP pulls the queue / reports what it showed (secret key)
 * ---------------------------------------------------------------------- */
add_action( 'wp_ajax_rr_names_pull', 'ridgeroad_names_pull' );
add_action( 'wp_ajax_nopriv_rr_names_pull', 'ridgeroad_names_pull' );
function ridgeroad_names_pull() {
	nocache_headers();
	header( 'X-Cache-Enabled: False' );
	$key = ridgeroad_names_req_key();
	if ( ! hash_equals( ridgeroad_names_key(), $key ) ) {
		wp_send_json_error( array( 'message' => 'bad key' ), 403 );
	}
	update_option( 'ridgeroad_names_seen', time(), false ); // "FPP last checked in" for the admin screen
	if ( ! empty( $_POST['done'] ) ) {
		foreach ( array_map( 'intval', explode( ',', sanitize_text_field( wp_unslash( $_POST['done'] ) ) ) ) as $id ) {
			if ( $id && 'rr_shoutout' === get_post_type( $id ) && ! (int) get_post_meta( $id, '_rr_shown', true ) ) {
				update_post_meta( $id, '_rr_shown', time() );
				ridgeroad_stat_add( 'name_shown' );
				do_action( 'ridgeroad_name_shown', $id ); // Marquee: delete the kid's picture once it's been shown
			}
		}
	}
	// what FPP-Master is doing right now (for Show Control)
	if ( ! empty( $_POST['fpp'] ) ) {
		$f = json_decode( wp_unslash( $_POST['fpp'] ), true ); // phpcs:ignore
		if ( is_array( $f ) ) {
			$prev0 = get_option( 'ridgeroad_fpp' );
			$prev0 = is_array( $prev0 ) ? $prev0 : array();
			update_option( 'ridgeroad_fpp', array(
				'status'   => isset( $f['status'] ) ? sanitize_text_field( mb_substr( (string) $f['status'], 0, 30 ) ) : '',
				'playlist' => isset( $f['playlist'] ) ? sanitize_text_field( mb_substr( (string) $f['playlist'], 0, 80 ) ) : '',
				'sequence' => isset( $f['sequence'] ) ? sanitize_text_field( mb_substr( preg_replace( '/\.fseq$/i', '', (string) $f['sequence'] ), 0, 80 ) ) : '',
				// the FPP's playlists (script 3.9+), for "Only during these playlists" in Settings; kept when a ping leaves them out
				// names script 3.13+: songs played since the last names break, the "every N songs" setting, a break lined up
				'played'   => isset( $f['played'] ) ? max( 0, (int) $f['played'] ) : null,
				'every'    => isset( $f['every'] ) ? max( 1, (int) $f['every'] ) : null,
				'queued'   => ! empty( $f['queued'] ),
				// names script 3.17.3+: true while the names break is playing (it checks in the moment the break starts)
				'in_break' => $ib = ( array_key_exists( 'in_break', $f ) ? ! empty( $f['in_break'] ) : null ),
				// when this break started and when the last one ended (for which phones to buzz, and when)
				'break_at' => $ib && empty( $prev0['in_break'] ) ? time() : (int) ( $prev0['break_at'] ?? 0 ),
				'break_end' => ! $ib && ! empty( $prev0['in_break'] ) ? time() : (int) ( $prev0['break_end'] ?? 0 ),
				// names script 3.17.6+: names that fit in one break (the last break's count)
				'spots'    => isset( $f['spots'] ) && (int) $f['spots'] > 0 ? min( 12, (int) $f['spots'] ) : (int) ( $prev0['spots'] ?? 0 ),
				'playlists' => isset( $f['playlists'] ) && is_array( $f['playlists'] )
					? array_slice( array_values( array_filter( array_map( function ( $p ) { return sanitize_text_field( mb_substr( (string) $p, 0, 80 ) ); }, $f['playlists'] ) ) ), 0, 60 )
					: ( is_array( $prev = get_option( 'ridgeroad_fpp' ) ) && isset( $prev['playlists'] ) ? (array) $prev['playlists'] : array() ),
			), false );
			if ( function_exists( 'ridgeroad_app_fpp_checkin' ) ) {
				ridgeroad_app_fpp_checkin( isset( $f['status'] ) ? (string) $f['status'] : '', isset( $f['playlist'] ) ? (string) $f['playlist'] : '' );
			}
		}
	}
	// the names script's setup check (shown in Marquee → Settings → Connections)
	if ( ! empty( $_POST['report'] ) ) {
		$r = json_decode( wp_unslash( $_POST['report'] ), true ); // phpcs:ignore
		if ( is_array( $r ) && ! empty( $r['checks'] ) && is_array( $r['checks'] ) ) {
			$checks = array();
			foreach ( array_slice( $r['checks'], 0, 20 ) as $c ) {
				if ( is_array( $c ) ) {
					$checks[] = array( 'ok' => ! empty( $c['ok'] ), 'msg' => sanitize_text_field( mb_substr( (string) ( $c['msg'] ?? '' ), 0, 240 ) ) );
				}
			}
			update_option( 'ridgeroad_names_report', array( 't' => time(), 'v' => sanitize_text_field( mb_substr( (string) ( $r['v'] ?? '' ), 0, 10 ) ), 'checks' => $checks ), false );
		}
	}
	$out = array();
	if ( ridgeroad_mod( 'names_on' ) && ! ridgeroad_names_paused() ) {
		foreach ( ridgeroad_name_queue( 12 ) as $i => $p ) {
			// Marquee adds the spoken clip here ('audio', 'say_for') when spoken names are on
			// Marquee also adds the kid's picture ('photo'), or returns false to hold a name whose picture isn't approved yet
			$item = array( 'id' => $p->ID, 'text' => get_post_meta( $p->ID, '_rr_text', true ) );
			$pc   = (string) get_post_meta( $p->ID, '_rr_color', true );
			if ( preg_match( '/^#[0-9A-F]{6}$/i', $pc ) ) {
				$item['color'] = strtoupper( $pc );  // names script 3.18.13+ shows the name in the kid's color
			}
			$pp = (string) get_post_meta( $p->ID, '_rr_pic', true );
			if ( $pp && isset( ridgeroad_name_pics()[ $pp ] ) && function_exists( 'imagettftext' ) ) {
				$item['pic'] = $pp;                    // names script 3.18.14+ shows the name card (picture + name)
			}
			$item = apply_filters( 'ridgeroad_names_pull_item', $item, $p, $i );
			if ( $item ) {
				$out[] = $item;
			}
		}
		// buzz the phones that asked, for the names going up next: only once the show is actually playing
		$buzz = function_exists( 'ridgeroad_app_buzz_names' ) ? ridgeroad_names_buzz_due() : '';
		if ( $out && $buzz ) {
			$ids = wp_list_pluck( array_slice( $out, 0, ridgeroad_names_per_break() ), 'id' );
			if ( 'now' === $buzz && ! apply_filters( 'ridgeroad_names_live', false ) ) {
				// a name sent after this break started waits for the next one: no "look now" for it
				$f   = get_option( 'ridgeroad_fpp' );
				$at  = is_array( $f ) ? (int) ( $f['break_at'] ?? 0 ) : 0;
				$ids = array_values( array_filter( $ids, function ( $id ) use ( $at ) {
					return ! $at || (int) get_post_time( 'U', true, $id ) <= $at;
				} ) );
			}
			if ( $ids ) {
				ridgeroad_app_buzz_names( $ids, $buzz );
			}
		}
	}
	wp_send_json_success( apply_filters( 'ridgeroad_names_pull_data', array( 'names' => $out, 'color' => ridgeroad_mod( 'names_color' ) ) ) );
}

/**
 * When to buzz the phones of the names going up next: 'now' (the names break has started, or names go up
 * during the songs and the show is playing), 'soon' (the last song before the names break is playing),
 * 'old' (an older names script that can't say when its break starts: the break is after the current song,
 * one buzz only), or '' (not yet; never while nothing is playing).
 */
function ridgeroad_names_buzz_due() {
	$f = get_option( 'ridgeroad_fpp' );
	if ( ! is_array( $f ) || 'playing' !== ( $f['status'] ?? '' ) ) {
		return '';
	}
	if ( apply_filters( 'ridgeroad_names_live', false ) ) {
		return 'now';
	}
	if ( isset( $f['in_break'] ) && null !== $f['in_break'] ) {
		if ( $f['in_break'] ) {
			return 'now';
		}
		return ridgeroad_names_songs_left() <= 1 ? 'soon' : '';
	}
	return ridgeroad_names_songs_left() <= 1 ? 'old' : '';
}

/** Names that go up in one break: "Most names per break" (Marquee), or fewer if the FPP said fewer fit. */
function ridgeroad_names_per_break() {
	$most = function_exists( 'marquee_get' ) ? max( 1, min( 6, (int) marquee_get( 'names_per_break' ) ) ) : 6;
	$f    = get_option( 'ridgeroad_fpp' );
	$fit  = is_array( $f ) ? (int) ( $f['spots'] ?? 0 ) : 0;
	return $fit > 0 ? min( $most, $fit ) : $most;
}

/**
 * About how many songs until this name goes up: the songs left before the next names break, plus a full
 * "every N songs" for each break it has to wait through when more names are ahead of it than fit in one.
 * 0 = can't tell (the show isn't playing, or an older names script).
 */
function ridgeroad_name_songs_ahead( $id ) {
	$f = get_option( 'ridgeroad_fpp' );
	if ( ! is_array( $f ) || 'playing' !== ( $f['status'] ?? '' ) || ! isset( $f['in_break'] ) || null === $f['in_break'] || apply_filters( 'ridgeroad_names_live', false ) ) {
		return 0;
	}
	$every  = max( 1, (int) ( $f['every'] ?? 1 ) );
	$breaks = (int) floor( ( ridgeroad_name_place( $id ) - 1 ) / ridgeroad_names_per_break() );
	// during a break, this name waits for the next one (the break playing took its names already)
	$left = $f['in_break'] ? $every : ridgeroad_names_songs_left();
	return $left + $breaks * $every;
}

/**
 * Songs until the next names break: 1 = after the current song. Uses what the FPP reported (names script 3.13+)
 * and "Names break after every N songs"; an older script or no report = after the current song.
 */
function ridgeroad_names_songs_left() {
	$f = get_option( 'ridgeroad_fpp' );
	if ( ! is_array( $f ) || empty( $f['every'] ) || ! isset( $f['played'] ) ) {
		return 1;
	}
	if ( ! empty( $f['queued'] ) || (int) $f['every'] <= 1 ) {
		return 1;
	}
	return max( 1, (int) $f['every'] - (int) $f['played'] );
}

add_action( 'wp_ajax_rr_names_nonce', 'ridgeroad_names_nonce' );
add_action( 'wp_ajax_nopriv_rr_names_nonce', 'ridgeroad_names_nonce' );
function ridgeroad_names_nonce() {
	nocache_headers();
	wp_send_json_success( array( 'nonce' => wp_create_nonce( 'rr_names' ), 'open' => ridgeroad_names_open(), 'geo' => (bool) ridgeroad_names_geo() ) );
}

/* -------------------------------------------------------------------------
 * Admin list
 * ---------------------------------------------------------------------- */
add_filter( 'manage_rr_shoutout_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox" />', 'title' => __( 'Name', 'ridgeroad' ), 'rr_text' => __( 'Shows as', 'ridgeroad' ), 'rr_shown' => __( 'On the screens', 'ridgeroad' ), 'date' => __( 'Sent', 'ridgeroad' ) );
} );
add_action( 'manage_rr_shoutout_posts_custom_column', function ( $col, $id ) {
	if ( 'rr_text' === $col ) {
		echo esc_html( get_post_meta( $id, '_rr_text', true ) );
	} elseif ( 'rr_shown' === $col ) {
		$t = (int) get_post_meta( $id, '_rr_shown', true );
		echo $t ? esc_html( sprintf( __( 'Shown at %s', 'ridgeroad' ), wp_date( __( 'g:i a', 'ridgeroad' ), $t ) ) ) : esc_html__( 'Waiting', 'ridgeroad' );
	}
}, 10, 2 );
add_filter( 'post_row_actions', function ( $a, $post ) {
	if ( 'rr_shoutout' === $post->post_type && isset( $a['trash'] ) ) {
		$a['trash'] = str_replace( '>' . __( 'Trash' ) . '<', '>' . esc_html__( 'Block', 'ridgeroad' ) . '<', $a['trash'] );
		unset( $a['edit'], $a['inline hide-if-no-js'] );
	}
	return $a;
}, 10, 2 );
add_action( 'admin_notices', function () {
	$s = get_current_screen();
	if ( ! $s || 'edit-rr_shoutout' !== $s->id ) {
		return;
	}
	$seen = (int) get_option( 'ridgeroad_names_seen' );
	printf(
		'<div class="notice notice-info"><p>%s %s</p><p>%s</p></div>',
		( function_exists( 'marquee_get' ) ? esc_html__( 'Names go up in the show automatically if they pass the word filter. Click “Block” under any name to stop it.', 'ridgeroad' ) : esc_html__( 'Names go on the garage door and TV automatically if they pass the word filter. Click “Block” under any name to stop it.', 'ridgeroad' ) ),
		$seen ? esc_html( sprintf( __( 'FPP last checked in %s ago.', 'ridgeroad' ), human_time_diff( $seen ) ) ) : esc_html__( 'FPP has not checked in yet.', 'ridgeroad' ),
		function_exists( 'marquee_get' ) ? esc_html__( 'Add words to block in Marquee → Settings → Names in Lights → Messages & pictures.', 'ridgeroad' ) : esc_html__( 'Add words to block in Appearance → Customize → Show Website → Kids’ Corner.', 'ridgeroad' )
	);
} );

/* -------------------------------------------------------------------------
 * Pictures kids can pick to go with their name (little pixel pictures, drawn in lights)
 * ---------------------------------------------------------------------- */
function ridgeroad_name_pics() {
	// 9 x 9 pixels each: Y gold, G green, R red, W white, O orange, B brown, P pink, S skin, . = off
	return array(
		'santa'   => array( __( 'Santa', 'ridgeroad' ), array( '...RRR.W.', '..RRRRRR.', '.WWWWWWW.', '.SSSSSSS.', '.S.SSS.S.', '.WSSRSSW.', 'WWWWWWWWW', '.WWWWWWW.', '..WWWWW..' ) ),
		'star'    => array( __( 'Star', 'ridgeroad' ), array( '....Y....', '...YYY...', 'YYYYYYYYY', '.YYYYYYY.', '..YYYYY..', '..YYYYY..', '.YYY.YYY.', '.YY...YY.', 'Y.......Y' ) ),
		'tree'    => array( __( 'Tree', 'ridgeroad' ), array( '....Y....', '...GGG...', '..GRGGG..', '...GGG...', '..GGGRG..', '.GRGGGGG.', 'GGGGGRGGG', '....B....', '...BBB...' ) ),
		'present' => array( __( 'Present', 'ridgeroad' ), array( '..Y...Y..', '...Y.Y...', 'RRRRYRRRR', 'RRRRYRRRR', 'YYYYYYYYY', 'RRRRYRRRR', 'RRRRYRRRR', 'RRRRYRRRR', 'RRRRYRRRR' ) ),
		'snowman' => array( __( 'Snowman', 'ridgeroad' ), array( '...WWW...', '..W.W.W..', '..WWOWW..', '...WWW...', '..RRRRR..', '.WWWWWWW.', 'WWWW.WWWW', 'WWWWWWWWW', '.WWWWWWW.' ) ),
		'bell'    => array( __( 'Bell', 'ridgeroad' ), array( '..RR.RR..', '...RRR...', '...YYY...', '..YYYYY..', '..YYYYY..', '.YYYYYYY.', 'YYYYYYYYY', 'YYYYYYYYY', '....Y....' ) ),
		'heart'   => array( __( 'Heart', 'ridgeroad' ), array( '.PP...PP.', 'PPPP.PPPP', 'PPPPPPPPP', 'PPPPPPPPP', '.PPPPPPP.', '..PPPPP..', '...PPP...', '....P....', '.........' ) ),
	);
}

/* Whether kids' pictures can show at all: this server draws them, and the FPP is 10 or newer
   (older FPPs can't take a picture on a screen). '' when they can, else the reason. */
function ridgeroad_name_pics_why_not() {
	if ( ! function_exists( 'imagettftext' ) ) {
		return 'this server can’t draw them (PHP GD without FreeType)';
	}
	$v = function_exists( 'marquee_fpp_extra' ) ? (string) ( marquee_fpp_extra()['fpp_version'] ?? '' ) : '';
	if ( preg_match( '/^(\d+)\./', $v, $m ) && (int) $m[1] < 10 ) {
		return 'the FPP is ' . $v . ' (pictures need FPP 10 or newer)';
	}
	return '';
}

function ridgeroad_name_pic_rgb( $ch ) {
	$m = array( 'Y' => array( 255, 200, 40 ), 'G' => array( 30, 210, 70 ), 'R' => array( 255, 40, 40 ), 'W' => array( 255, 255, 255 ), 'O' => array( 255, 140, 20 ), 'B' => array( 150, 90, 40 ), 'P' => array( 255, 80, 180 ), 'S' => array( 255, 190, 150 ) );
	return $m[ $ch ] ?? null;
}

/* The picture for the form's picker: the smooth drawing (the pixel one is only for small LED screens). */
function ridgeroad_name_pic_svg( $slug ) {
	$p = ridgeroad_name_pics()[ $slug ][1] ?? null;
	if ( ! $p ) {
		return '';
	}
	if ( function_exists( 'ridgeroad_asset_url' ) && ridgeroad_name_pic_file( $slug ) ) {
		return '<img src="' . esc_url( ridgeroad_asset_url( 'img/name-pics/sm/' . $slug . '.png' ) ) . '" width="48" height="48" alt="" loading="lazy" decoding="async">';
	}
	$out = '<svg viewBox="0 0 9 9" width="36" height="36" aria-hidden="true" shape-rendering="crispEdges">';
	foreach ( $p as $y => $row ) {
		foreach ( str_split( $row ) as $x => $ch ) {
			$c = ridgeroad_name_pic_rgb( $ch );
			if ( $c ) {
				$out .= sprintf( '<rect x="%d" y="%d" width="1" height="1" fill="rgb(%d,%d,%d)"/>', $x, $y, $c[0], $c[1], $c[2] );
			}
		}
	}
	return $out . '</svg>';
}

/* The name card: the kid's message and picture, laid out for one screen's size, as a PNG.
   The FPP puts it up on that screen (names script 3.18.14+). Square and tall screens get the picture
   on top; wide ones get it on both sides of the name. */
add_action( 'wp_ajax_rr_name_card', 'ridgeroad_name_card' );
add_action( 'wp_ajax_nopriv_rr_name_card', 'ridgeroad_name_card' );
function ridgeroad_name_card() {
	nocache_headers();
	$key = ridgeroad_names_req_key();
	$id  = isset( $_REQUEST['id'] ) ? (int) $_REQUEST['id'] : 0; // phpcs:ignore
	$w   = isset( $_REQUEST['w'] ) ? (int) $_REQUEST['w'] : 0; // phpcs:ignore
	$h   = isset( $_REQUEST['h'] ) ? (int) $_REQUEST['h'] : 0; // phpcs:ignore
	if ( ! hash_equals( ridgeroad_names_key(), $key ) || ! $id || 'rr_shoutout' !== get_post_type( $id ) ) {
		status_header( 403 );
		exit;
	}
	$pic = (string) get_post_meta( $id, '_rr_pic', true );
	if ( ! function_exists( 'imagettftext' ) || ! isset( ridgeroad_name_pics()[ $pic ] ) || $w < 8 || $h < 8 ) {
		status_header( 404 );
		exit;
	}
	// drawn at the screen's own size (TVs up to 1920 x 1080), so nothing gets stretched
	$k = min( 1, 1920 / $w, 1080 / $h );
	$w = max( 8, (int) round( $w * $k ) );
	$h = max( 8, (int) round( $h * $k ) );
	$png = ridgeroad_name_card_png( (string) get_post_meta( $id, '_rr_text', true ), $pic, (string) get_post_meta( $id, '_rr_color', true ), $w, $h, get_the_title( $id ) );
	if ( ! $png ) {
		status_header( 404 );
		exit;
	}
	header( 'Content-Type: image/png' );
	header( 'Content-Length: ' . strlen( $png ) );
	echo $png; // phpcs:ignore
	exit;
}

function ridgeroad_name_card_png( $text, $pic, $color, $w, $h, $name = '' ) {
	$font = __DIR__ . '/assets/fonts/fredoka-700.ttf';
	if ( ! file_exists( $font ) ) {
		$font = dirname( __DIR__ ) . '/assets/fonts/fredoka-700.ttf';   // the theme's copy
	}
	$grid = ridgeroad_name_pics()[ $pic ][1] ?? null;
	if ( ! $grid || ! file_exists( $font ) ) {
		return '';
	}
	$color = preg_match( '/^#[0-9A-F]{6}$/i', $color ) ? $color : (string) ridgeroad_mod( 'names_color' );
	$color = preg_match( '/^#[0-9A-F]{6}$/i', $color ) ? $color : '#FFD45C';
	$im = imagecreatetruecolor( $w, $h );
	imagefill( $im, 0, 0, imagecolorallocate( $im, 0, 0, 0 ) );
	$tc   = imagecolorallocate( $im, hexdec( substr( $color, 1, 2 ) ), hexdec( substr( $color, 3, 2 ) ), hexdec( substr( $color, 5, 2 ) ) );
	$pad  = max( 1, (int) round( min( $w, $h ) * 0.04 ) );
	$wide = $w >= 1.8 * $h;
	$text = strtoupper( $text );
	$fine = $h >= 200 ? ridgeroad_name_pic_file( $pic ) : '';   // TVs and projectors: the smooth drawing, not the pixel one
	// small screens: when the whole message would come out too small to read, just the name, big
	$small = function ( $fit ) {
		return $fit[0] < 10;
	};
	if ( $wide ) {                                     // picture, name, picture
		$cell = max( 1, (int) floor( ( $h - 2 * $pad ) * 0.8 / 9 ) );
		$ps   = $cell * 9;
		$gap  = max( 1, (int) round( $ps * 0.25 ) );
		$ty   = (int) floor( ( $h - $ps ) / 2 );
		ridgeroad_name_card_pic( $im, $grid, $cell, $pad, $ty, $fine );
		ridgeroad_name_card_pic( $im, $grid, $cell, $w - $pad - $ps, $ty, $fine );
		$box = array( $pad + $ps + $gap, $pad, $w - 2 * ( $pad + $ps + $gap ), $h - 2 * $pad );
		$fit = ridgeroad_name_card_fit( $font, $text, $box[2], $box[3] );
		if ( $small( $fit ) && '' !== $name ) {
			$fit = ridgeroad_name_card_fit( $font, strtoupper( $name ), $box[2], $box[3] );
		}
		ridgeroad_name_card_draw( $im, $font, $tc, $fit, $box[0], $box[2], $box[1] + ( $box[3] - $fit[2] ) / 2, $w < 200 );
	} else {                                           // picture on top, name under it, the two centered together
		$cell = max( 1, (int) floor( min( ( $h - 2 * $pad ) * 0.4, ( $w - 2 * $pad ) * 0.6 ) / 9 ) );
		$ps   = $cell * 9;
		$gap  = max( 1, (int) round( $ps * 0.15 ) );
		$tw   = $w - 2 * $pad;
		$fit  = ridgeroad_name_card_fit( $font, $text, $tw, $h - 2 * $pad - $ps - $gap );
		if ( $small( $fit ) && '' !== $name ) {
			$fit = ridgeroad_name_card_fit( $font, strtoupper( $name ), $tw, $h - 2 * $pad - $ps - $gap );
		}
		$top = (int) max( $pad, floor( ( $h - $ps - $gap - $fit[2] ) / 2 ) );
		ridgeroad_name_card_pic( $im, $grid, $cell, (int) floor( ( $w - $ps ) / 2 ), $top, $fine );
		ridgeroad_name_card_draw( $im, $font, $tc, $fit, $pad, $tw, $top + $ps + $gap, $w < 200 );
	}
	ob_start();
	imagepng( $im );
	imagedestroy( $im );
	return ob_get_clean();
}

function ridgeroad_name_pic_file( $pic ) {
	$f = __DIR__ . '/assets/img/name-pics/' . $pic . '.png';
	if ( ! file_exists( $f ) ) {
		$f = dirname( __DIR__ ) . '/assets/img/name-pics/' . $pic . '.png';   // the theme's copy
	}
	return file_exists( $f ) ? $f : '';
}

function ridgeroad_name_card_pic( $im, $grid, $cell, $x0, $y0, $fine = '' ) {
	if ( $fine ) {
		$src = @imagecreatefrompng( $fine );
		if ( $src ) {
			imagealphablending( $im, true );
			$ps = $cell * 9;
			imagecopyresampled( $im, $src, $x0, $y0, 0, 0, $ps, $ps, imagesx( $src ), imagesy( $src ) );
			imagedestroy( $src );
			return;
		}
	}
	foreach ( $grid as $y => $row ) {
		foreach ( str_split( $row ) as $x => $ch ) {
			$c = ridgeroad_name_pic_rgb( $ch );
			if ( $c ) {
				imagefilledrectangle( $im, $x0 + $x * $cell, $y0 + $y * $cell, $x0 + ( $x + 1 ) * $cell - 1, $y0 + ( $y + 1 ) * $cell - 1, imagecolorallocate( $im, $c[0], $c[1], $c[2] ) );
			}
		}
	}
}

/* The message, as big as it fits in the box, on 1 to 3 lines: array( size, lines, block height ). */
function ridgeroad_name_card_fit( $font, $text, $bw, $bh ) {
	if ( $bw < 4 || $bh < 4 ) {
		return array( 0, array(), 0 );
	}
	$words = preg_split( '/\s+/', trim( $text ) );
	$best  = array( 0, array( $text ) );
	for ( $n = 1; $n <= min( 3, count( $words ) ); $n++ ) {
		$lines = ridgeroad_name_card_wrap( $words, $n );
		$size  = $bh / ( $n * 1.15 );                 // as tall as the lines allow...
		foreach ( $lines as $ln ) {                    // ...and as wide as the longest line allows
			$b    = imagettfbbox( 100, 0, $font, $ln );
			$size = min( $size, 100 * $bw / max( 1, abs( $b[2] - $b[0] ) ) );
		}
		if ( $size > $best[0] * 1.08 ) {               // more lines only if the letters get clearly bigger
			$best = array( $size, $lines );
		}
	}
	$size = max( 4, floor( $best[0] * 0.96 ) );
	return array( $size, $best[1], $size * 1.15 * count( $best[1] ) );
}

function ridgeroad_name_card_draw( $im, $font, $color, $fit, $bx, $bw, $y, $crisp ) {
	list( $size, $lines ) = $fit;
	if ( ! $size ) {
		return;
	}
	$lh = $size * 1.15;
	$c  = $crisp ? -$color : $color;                   // small matrices: no soft edges (dim pixels look muddy on LEDs)
	foreach ( $lines as $ln ) {
		$b  = imagettfbbox( $size, 0, $font, $ln );
		$tw = abs( $b[2] - $b[0] );
		imagettftext( $im, $size, 0, (int) round( $bx + ( $bw - $tw ) / 2 - $b[0] ), (int) round( $y + ( $lh + $size * 0.72 ) / 2 ), $c, $font, $ln );
		$y += $lh;
	}
}

/* Split the words into n lines of about the same length. */
function ridgeroad_name_card_wrap( $words, $n ) {
	if ( $n <= 1 ) {
		return array( implode( ' ', $words ) );
	}
	$total = strlen( implode( ' ', $words ) );
	$goal  = $total / $n;
	$out   = array();
	$cur   = '';
	foreach ( $words as $i => $wd ) {
		$try = '' === $cur ? $wd : $cur . ' ' . $wd;
		$left = count( $words ) - $i;
		if ( '' !== $cur && strlen( $try ) > $goal * 1.15 && count( $out ) < $n - 1 ) {
			$out[] = $cur;
			$cur   = $wd;
		} else {
			$cur = $try;
		}
	}
	$out[] = $cur;
	return $out;
}
