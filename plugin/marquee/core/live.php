<?php
/**
 * Live data: show schedule, Now Playing (via the plugin) and weather.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * Schedule (sunset → close). Remote Falcon's playingNow is NOT used for the
 * running badge, as the plugin notes it can't reliably tell running/stopped.
 * ---------------------------------------------------------------------- */
/** The show's time zone: Marquee's setting, else Central (Lights On Ridge Road). */
function ridgeroad_tz() {
	static $tz = null;
	if ( null === $tz ) {
		$name = function_exists( 'marquee_get' ) ? marquee_get( 'tz' ) : '';
		try {
			$tz = new DateTimeZone( $name && false === strpos( $name, 'UTC' ) ? $name : 'America/Chicago' );
		} catch ( \Exception $e ) {
			$tz = new DateTimeZone( 'America/Chicago' );
		}
	}
	return $tz;
}

function ridgeroad_metric() {
	return function_exists( 'marquee_get' ) && 'metric' === marquee_get( 'units' );
}
function ridgeroad_units() {
	return ridgeroad_metric() ? array( 't' => '°C', 'w' => 'km/h' ) : array( 't' => '°F', 'w' => 'mph' );
}
/** Remote Falcon show data: Marquee's own connection when set up, else the Lights on Ridge Road Live plugin. */
function ridgeroad_rf_data() {
	if ( function_exists( 'marquee_rf_configured' ) && marquee_rf_configured() ) {
		return marquee_rf_show_data();
	}
	return function_exists( 'lor_show_data' ) ? lor_show_data() : null;
}
function ridgeroad_rf_on() {
	return ( function_exists( 'marquee_rf_configured' ) && marquee_rf_configured() ) || function_exists( 'lor_show_data' );
}

function ridgeroad_plugin_options() {
	return function_exists( 'lor_options' ) ? (array) lor_options() : array();
}

function ridgeroad_is_canceled() {
	$o = ridgeroad_plugin_options();
	return ! empty( $o['canceled'] ) || ( function_exists( 'ridgeroad_cancel_tonight_on' ) && ridgeroad_cancel_tonight_on() );
}

/** The nights that use the weekend hours (0 = Sunday … 6 = Saturday). Friday and Saturday unless the show picked others. */
function ridgeroad_weekend_days() {
	$v = trim( (string) ridgeroad_mod( 'weekend_days' ) );
	if ( 'none' === $v ) {
		return array();
	}
	$d = array_values( array_unique( array_intersect( array_map( 'intval', array_filter( explode( ',', $v ), 'strlen' ) ), range( 0, 6 ) ) ) );
	return $d ? $d : array( 5, 6 );
}

/** "Fri – Sun", "Sat" or "Fri, Sun" for a set of nights. */
function ridgeroad_days_label( $days ) {
	global $wp_locale;
	$days = array_values( array_unique( array_map( 'intval', (array) $days ) ) );
	sort( $days );
	$n = count( $days );
	if ( ! $n || 7 === $n ) {
		return 7 === $n ? __( 'Every night', 'ridgeroad' ) : '';
	}
	$ab = function ( $i ) use ( $wp_locale ) {
		return $wp_locale ? $wp_locale->get_weekday_abbrev( $wp_locale->get_weekday( $i ) ) : gmdate( 'D', strtotime( 'Sunday +' . $i . ' days' ) );
	};
	// one run of nights in a row (it may wrap past Saturday, like Fri – Sun)
	for ( $st = 0; $st < 7; $st++ ) {
		if ( in_array( $st, $days, true ) && ! in_array( ( $st + 6 ) % 7, $days, true ) ) {
			$run = 0;
			while ( $run < 7 && in_array( ( $st + $run ) % 7, $days, true ) ) {
				$run++;
			}
			if ( $run === $n ) {
				return 1 === $n ? $ab( $st ) : $ab( $st ) . ' – ' . $ab( ( $st + $n - 1 ) % 7 );
			}
			break;
		}
	}
	usort( $days, function ( $a, $b ) { return ( $a + 6 ) % 7 - ( $b + 6 ) % 7; } ); // Monday first
	return implode( ', ', array_map( $ab, $days ) );
}

/** Start/end of the show night that begins on the given local date. */
function ridgeroad_night( DateTimeImmutable $day ) {
	$tz   = ridgeroad_tz();
	$weekend = in_array( (int) $day->format( 'w' ), ridgeroad_weekend_days(), true ); // Fri, Sat unless the show picked other nights
	if ( ridgeroad_mod( 'use_sunset' ) ) {
		$noon = $day->setTime( 12, 0 );
		$sun  = date_sun_info( $noon->getTimestamp(), RIDGEROAD_LAT, RIDGEROAD_LON );
		$set  = ( new DateTimeImmutable( '@' . (int) $sun['sunset'] ) )->setTimezone( $tz );
		$set  = $set->modify( ( (int) ridgeroad_mod( 'start_offset' ) ) . ' minutes' );
	} else {
		list( $sh, $sm ) = array_map( 'intval', explode( ':', ridgeroad_mod( $weekend ? 'weekend_start' : 'weeknight_start' ) ) );
		$set = $day->setTime( $sh, $sm );
	}

	$close   = ridgeroad_mod( $weekend ? 'weekend_close' : 'weeknight_close' );
	list( $h, $m ) = array_map( 'intval', explode( ':', $close ) );
	$end = $day->setTime( $h, $m );
	if ( $h < 6 ) { // A close time after midnight belongs to the next calendar day.
		$end = $end->modify( '+1 day' );
	}
	return array( 'start' => $set, 'end' => $end, 'date' => $day->format( 'Y-m-d' ) );
}

function ridgeroad_in_season( $ymd ) {
	$s = ridgeroad_mod( 'season_start' );
	$e = ridgeroad_mod( 'season_end' );
	if ( $s && $ymd < $s ) {
		return false;
	}
	if ( $e && $ymd > $e ) {
		return false;
	}
	return true;
}

function ridgeroad_time( DateTimeImmutable $t ) {
	return wp_date( __( 'g:i A', 'ridgeroad' ), $t->getTimestamp(), ridgeroad_tz() );
}

/**
 * state: running | upcoming | ended | offseason | canceled
 */
function ridgeroad_status() {
	$tz    = ridgeroad_tz();
	$now   = new DateTimeImmutable( 'now', $tz );
	$today = $now->setTime( 0, 0 );

	// A night that started yesterday may still be going (close after midnight).
	$candidates = array( ridgeroad_night( $today->modify( '-1 day' ) ), ridgeroad_night( $today ) );
	$night      = $candidates[1];
	foreach ( $candidates as $n ) {
		if ( $now >= $n['start'] && $now < $n['end'] ) {
			$night = $n;
		}
	}

	$out = array(
		'state' => 'upcoming',
		'badge' => '',
		'start' => ridgeroad_time( $night['start'] ),
		'end'   => ridgeroad_time( $night['end'] ),
		'note'  => '',
	);

	// Countdown targets (Unix time).
	$out['now_ts']   = $now->getTimestamp();
	$out['start_ts'] = $night['start']->getTimestamp();
	$out['end_ts']   = $night['end']->getTimestamp();
	if ( $now >= $night['end'] ) {
		$tom              = ridgeroad_night( $today->modify( '+1 day' ) );
		$out['start_ts']  = $tom['start']->getTimestamp();
	}
	$season = ridgeroad_mod( 'season_start' );
	$out['opening_ts'] = 0;
	if ( $season && $night['date'] < $season ) {
		$open              = ridgeroad_night( new DateTimeImmutable( $season . ' 00:00', $tz ) );
		$out['opening_ts'] = $open['start']->getTimestamp();
	}

	if ( ridgeroad_is_canceled() ) {
		$out['state'] = 'canceled';
		$out['badge'] = __( 'Canceled Tonight', 'ridgeroad' );
		return $out;
	}

	if ( ! ridgeroad_in_season( $night['date'] ) ) {
		$out['state'] = 'offseason';
		$out['badge'] = __( 'Off Season', 'ridgeroad' );
		$s            = ridgeroad_mod( 'season_start' );
		if ( $s && $night['date'] < $s ) {
			/* translators: %s: opening date */
			$out['note'] = sprintf( __( 'Opening night: %s', 'ridgeroad' ), wp_date( __( 'l, F j', 'ridgeroad' ), strtotime( $s . ' 12:00' ), ridgeroad_tz() ) );
		} else {
			$out['note'] = __( 'Thanks for a wonderful season!', 'ridgeroad' );
		}
		return $out;
	}


	if ( $now >= $night['start'] && $now < $night['end'] ) {
		$out['state'] = 'running';
		$out['badge'] = __( 'Show Running', 'ridgeroad' );
		/* translators: %s: end time */
		$out['note'] = sprintf( __( 'Running until %s tonight', 'ridgeroad' ), $out['end'] );
	} elseif ( $now < $night['start'] ) {
		$out['state'] = 'upcoming';
		/* translators: %s: start time */
		$out['badge'] = sprintf( __( 'Starts %s', 'ridgeroad' ), $out['start'] );
		/* translators: %s: start time */
		$out['note'] = ( ridgeroad_mod( 'use_sunset' ) ? sprintf( __( 'Lights on at sunset — about %s tonight', 'ridgeroad' ), $out['start'] ) : sprintf( __( 'Lights on at %s tonight', 'ridgeroad' ), $out['start'] ) );
	} else {
		$next         = ridgeroad_night( $today->modify( '+1 day' ) );
		$out['state'] = 'ended';
		$out['badge'] = __( 'Show Ended', 'ridgeroad' );
		$out['note']  = ridgeroad_in_season( $next['date'] )
			/* translators: %s: start time */
			? ( ridgeroad_mod( 'use_sunset' ) ? sprintf( __( 'See you tomorrow at sunset — about %s', 'ridgeroad' ), ridgeroad_time( $next['start'] ) ) : sprintf( __( 'See you tomorrow at %s', 'ridgeroad' ), ridgeroad_time( $next['start'] ) ) )
			: __( 'That was our last night — thank you!', 'ridgeroad' );
	}
	return $out;
}

/* -------------------------------------------------------------------------
 * Now Playing — read through the plugin so the token stays server side.
 * ---------------------------------------------------------------------- */
function ridgeroad_now_playing() {
	if ( ! ridgeroad_rf_on() ) {
		return array( 'title' => '', 'next' => '', 'connected' => false );
	}
	$data = ridgeroad_rf_data();
	if ( ! is_array( $data ) ) {
		return array( 'title' => '', 'next' => '', 'connected' => false );
	}
	$names = array();
	if ( ! empty( $data['sequences'] ) && is_array( $data['sequences'] ) ) {
		foreach ( $data['sequences'] as $s ) {
			if ( isset( $s['name'] ) ) {
				$names[ $s['name'] ] = ! empty( $s['displayName'] ) ? $s['displayName'] : $s['name'];
			}
		}
	}
	$pretty = function ( $raw ) use ( $names ) {
		$raw = is_string( $raw ) ? trim( $raw ) : '';
		if ( '' === $raw ) {
			return '';
		}
		if ( isset( $names[ $raw ] ) ) {
			return $names[ $raw ];
		}
		return trim( str_replace( '_', ' ', preg_replace( '/\.(fseq|xsq|mp3)$/i', '', $raw ) ) );
	};
	$next = isset( $data['playingNext'] ) ? $data['playingNext'] : ( isset( $data['playingNextFromSchedule'] ) ? $data['playingNextFromSchedule'] : '' );

	// Full playlist (in Remote Falcon's order), hidden sequences left out, and the songs ticked
	// under "Leave out of song voting" too (the Pick the Next Song list leaves them out already)
	$list    = array();
	$pl_hide = function_exists( 'marquee_get' ) ? (array) marquee_get( 'vote_hide' ) : array();
	if ( ! empty( $data['sequences'] ) && is_array( $data['sequences'] ) ) {
		$seqs = $data['sequences'];
		usort( $seqs, function ( $a, $b ) {
			return (int) ( $a['order'] ?? 0 ) <=> (int) ( $b['order'] ?? 0 );
		} );
		foreach ( $seqs as $q ) {
			if ( ! ridgeroad_rf_seq_shown( $q ) ) {
				continue;
			}
			if ( isset( $q['name'] ) ) {
				$pl_t = ! empty( $q['displayName'] ) ? $q['displayName'] : $pretty( $q['name'] );
				// the same key the Songs list gives the song
				$pl_k = sanitize_title( ! empty( $q['displayName'] ) ? $q['displayName'] : trim( str_replace( '_', ' ', preg_replace( '/\.(fseq|xsq|mp3)$/i', '', $q['name'] ) ) ) );
				if ( $pl_hide && in_array( $pl_k, $pl_hide, true ) ) {
					continue;
				}
				$list[] = $pl_t;
			}
		}
	}
	$title = $pretty( isset( $data['playingNow'] ) ? $data['playingNow'] : '' );

	// Recently played: remember the last 5 songs as they change.
	$recent = get_option( 'ridgeroad_recent', array() );
	if ( ! is_array( $recent ) ) {
		$recent = array();
	}
	if ( $title && ( empty( $recent ) || $recent[0]['t'] !== $title ) ) {
		array_unshift( $recent, array( 't' => $title, 'at' => time() ) );
		$recent = array_slice( $recent, 0, 6 );
		update_option( 'ridgeroad_recent', $recent, false );
	}
	$played = array();
	foreach ( $recent as $r ) {
		if ( $r['t'] !== $title && time() - $r['at'] < 6 * HOUR_IN_SECONDS ) {
			$played[] = $r['t'];
		}
	}

	return array(
		'title'     => $title,
		'next'      => $pretty( $next ),
		'playlist'  => $list,
		'recent'    => array_slice( $played, 0, 5 ),
		'connected' => true,
	);
}

/**
 * Should a Remote Falcon sequence show on the website? Remote Falcon keeps songs from
 * older playlists and marks them inactive; hidden ones are turned off on purpose.
 */
function ridgeroad_rf_seq_shown( $q ) {
	if ( ! is_array( $q ) || empty( $q['name'] ) ) {
		return false;
	}
	foreach ( array( 'visible', 'active' ) as $k ) {
		if ( isset( $q[ $k ] ) && ( false === $q[ $k ] || 0 === $q[ $k ] || 'false' === $q[ $k ] ) ) {
			return false;
		}
	}
	return true;
}

/** Status banner wording for a status (cancel message comes from the plugin). */
function ridgeroad_banner( $status ) {
	$opts = ridgeroad_plugin_options();
	if ( 'canceled' === $status['state'] ) {
		return array( 'mod' => 'canceled', 'icon' => 'cloud', 'title' => ridgeroad_mod( 'cancel_title' ), 'text' => ! empty( $opts['notice'] ) ? $opts['notice'] : ridgeroad_mod( 'cancel_text' ) );
	}
	if ( 'offseason' === $status['state'] ) {
		return array( 'mod' => 'off', 'icon' => 'star', 'title' => ridgeroad_mod( 'off_title' ), 'text' => trim( ridgeroad_mod( 'off_text' ) . ' ' . $status['note'] ) );
	}
	return array( 'mod' => 'ok', 'icon' => 'cloud', 'title' => ridgeroad_mod( 'ok_title' ), 'text' => ridgeroad_mod( 'ok_text' ) );
}

/** Now Playing: shown whenever Remote Falcon reports a song, whatever the schedule says. */
function ridgeroad_now_playing_for( $status ) {
	return ridgeroad_now_playing();
}

/* -------------------------------------------------------------------------
 * Weather — Open-Meteo (same service + coordinates as the plugin), adding
 * hourly data for tonight's show hours.
 * ---------------------------------------------------------------------- */
function ridgeroad_weather_raw() {
	$key    = 'ridgeroad_wx_v1';
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return $cached;
	}
	$url = add_query_arg( array(
		'latitude'         => RIDGEROAD_LAT,
		'longitude'        => RIDGEROAD_LON,
		'current'          => 'temperature_2m,apparent_temperature,relative_humidity_2m,weather_code,wind_speed_10m,is_day,precipitation',
		'hourly'           => 'temperature_2m,precipitation_probability,weather_code,is_day',
		'daily'            => 'weather_code,temperature_2m_max,temperature_2m_min,sunset',
		'temperature_unit' => ridgeroad_metric() ? 'celsius' : 'fahrenheit',
		'wind_speed_unit'  => ridgeroad_metric() ? 'kmh' : 'mph',
		'timezone'         => ridgeroad_tz()->getName(),
		'forecast_days'    => 2,
	), 'https://api.open-meteo.com/v1/forecast' );
	// the place and units this weather is for: a saved copy is only used for the same ones
	$sig = md5( RIDGEROAD_LAT . '|' . RIDGEROAD_LON . '|' . ( ridgeroad_metric() ? 'm' : 'us' ) );
	// a paid Open-Meteo key (Settings, Marquee): their customers' servers first, the free ones if the key fails
	$api  = trim( (string) apply_filters( 'ridgeroad_wx_key', '' ) );
	$urls = $api ? array( add_query_arg( 'apikey', rawurlencode( $api ), str_replace( 'https://api.open-meteo.com/', 'https://customer-api.open-meteo.com/', $url ) ), $url ) : array( $url, $url );
	$data = null;
	foreach ( $urls as $i => $u ) {
		$r = wp_remote_get( $u, array( 'timeout' => $i ? 6 : 9 ) );
		if ( ! is_wp_error( $r ) && 200 === wp_remote_retrieve_response_code( $r ) ) {
			$d = json_decode( wp_remote_retrieve_body( $r ), true );
			if ( is_array( $d ) && ! empty( $d['current'] ) ) {
				$data = $d;
				break;
			}
		}
	}
	if ( ! $data ) {
		$data = ridgeroad_weather_nws(); // US shows: the National Weather Service, in the same shape
	}
	if ( $data ) {
		set_transient( $key, $data, 600 );
		update_option( 'ridgeroad_wx_last', array( 't' => time(), 'sig' => $sig, 'd' => $data ), false );
		return $data;
	}
	// a hiccup: keep showing the last good weather (up to 3 hours old) and try again in a minute,
	// instead of "Weather is temporarily unavailable"
	$last = get_option( 'ridgeroad_wx_last' );
	if ( is_array( $last ) && ( $last['sig'] ?? '' ) === $sig && time() - (int) $last['t'] < 3 * HOUR_IN_SECONDS && ! empty( $last['d']['current'] ) ) {
		set_transient( $key, $last['d'], 60 );
		return $last['d'];
	}
	set_transient( $key, array(), 120 ); // Brief back-off.
	return array();
}

/**
 * Backup weather for US shows: the National Weather Service's hourly forecast (free, no key), turned into
 * the same shape as Open-Meteo's answer so the page looks the same. "Now" is the current hour's forecast.
 * Returns null outside the US or when it can't be reached.
 */
function ridgeroad_weather_nws() {
	if ( get_transient( 'ridgeroad_wx_nws_no' ) ) {
		return null;
	}
	$ua  = array( 'User-Agent' => 'Marquee (' . home_url() . ')', 'Accept' => 'application/geo+json' );
	$sig = sprintf( '%.4f,%.4f', RIDGEROAD_LAT, RIDGEROAD_LON );
	$pt  = get_option( 'ridgeroad_wx_nws_pt' );
	if ( ! is_array( $pt ) || ( $pt['sig'] ?? '' ) !== $sig || empty( $pt['url'] ) ) {
		$r = wp_remote_get( 'https://api.weather.gov/points/' . $sig, array( 'timeout' => 6, 'headers' => $ua ) );
		$j = is_wp_error( $r ) ? null : json_decode( wp_remote_retrieve_body( $r ), true );
		if ( 404 === (int) wp_remote_retrieve_response_code( $r ) ) {
			set_transient( 'ridgeroad_wx_nws_no', 1, DAY_IN_SECONDS ); // not a US location
			return null;
		}
		if ( empty( $j['properties']['forecastHourly'] ) ) {
			return null;
		}
		$pt = array( 'sig' => $sig, 'url' => esc_url_raw( $j['properties']['forecastHourly'] ) );
		update_option( 'ridgeroad_wx_nws_pt', $pt, false );
	}
	$metric = ridgeroad_metric();
	$r      = wp_remote_get( add_query_arg( 'units', $metric ? 'si' : 'us', $pt['url'] ), array( 'timeout' => 8, 'headers' => $ua ) );
	$j      = is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ? null : json_decode( wp_remote_retrieve_body( $r ), true );
	$ps     = isset( $j['properties']['periods'] ) && is_array( $j['properties']['periods'] ) ? $j['properties']['periods'] : array();
	if ( ! $ps ) {
		return null;
	}
	$tz = ridgeroad_tz();
	$h  = array( 'time' => array(), 'temperature_2m' => array(), 'precipitation_probability' => array(), 'weather_code' => array(), 'is_day' => array() );
	$cur = null;
	foreach ( array_slice( $ps, 0, 36 ) as $p ) {
		$start = strtotime( (string) ( $p['startTime'] ?? '' ) );
		if ( ! $start ) {
			continue;
		}
		$code = ridgeroad_wx_nws_code( (string) ( $p['shortForecast'] ?? '' ) );
		$h['time'][]                      = wp_date( 'Y-m-d\TH:i', $start, $tz );
		$h['temperature_2m'][]            = (float) $p['temperature'];
		$h['precipitation_probability'][] = (int) ( $p['probabilityOfPrecipitation']['value'] ?? 0 );
		$h['weather_code'][]              = $code;
		$h['is_day'][]                    = ! empty( $p['isDaytime'] ) ? 1 : 0;
		if ( null === $cur && $start + HOUR_IN_SECONDS > time() ) {
			$temp = (float) $p['temperature'];
			preg_match_all( '/\d+(?:\.\d+)?/', (string) ( $p['windSpeed'] ?? '0' ), $mq_w );   // "5 to 10 mph": the higher one
			$wind = $mq_w[0] ? (float) max( array_map( 'floatval', $mq_w[0] ) ) : 0.0;
			$cur  = array(
				'temperature_2m'       => $temp,
				'apparent_temperature' => ridgeroad_wx_feels( $temp, $wind, $metric ),
				'relative_humidity_2m' => (float) ( $p['relativeHumidity']['value'] ?? 0 ),
				'wind_speed_10m'       => $wind,
				'weather_code'         => $code,
				'is_day'               => ! empty( $p['isDaytime'] ) ? 1 : 0,
				'precipitation'        => 0,
			);
		}
	}
	return $cur ? array( 'current' => $cur, 'hourly' => $h, 'source' => 'nws' ) : null;
}

/** The NWS forecast words ("Chance Rain Showers") as the weather codes the page uses. */
function ridgeroad_wx_nws_code( $t ) {
	$t = strtolower( $t );
	foreach ( array( 'thunder' => 95, 'snow' => 71, 'flurr' => 71, 'sleet' => 66, 'freezing' => 66, 'ice' => 66, 'drizzle' => 51, 'rain' => 61, 'shower' => 61, 'fog' => 45, 'haze' => 45, 'smoke' => 45, 'partly' => 2, 'mostly sunny' => 1, 'mostly clear' => 1, 'cloudy' => 3, 'overcast' => 3, 'sunny' => 0, 'clear' => 0, 'fair' => 0 ) as $w => $c ) {
		if ( false !== strpos( $t, $w ) ) {
			return $c;
		}
	}
	return 2;
}

/** "Feels like": the wind chill when it's cold and windy, otherwise the temperature. */
function ridgeroad_wx_feels( $temp, $wind, $metric ) {
	$f   = $metric ? $temp * 9 / 5 + 32 : $temp;
	$mph = $metric ? $wind / 1.609 : $wind;
	if ( $f <= 50 && $mph >= 3 ) {
		$f = 35.74 + 0.6215 * $f - 35.75 * pow( $mph, 0.16 ) + 0.4275 * $f * pow( $mph, 0.16 );
	}
	return $metric ? ( $f - 32 ) * 5 / 9 : $f;
}

/** The weather words in the visitor's language. */
function ridgeroad_wx_label( $code ) {
	$en    = ridgeroad_wx_label_en( $code );
	$words = array(
		'Clear Skies'            => __( 'Clear Skies', 'ridgeroad' ),
		'Mostly Clear'           => __( 'Mostly Clear', 'ridgeroad' ),
		'Partly Cloudy'          => __( 'Partly Cloudy', 'ridgeroad' ),
		'Cloudy'                 => __( 'Cloudy', 'ridgeroad' ),
		'Fog'                    => __( 'Fog', 'ridgeroad' ),
		'Drizzle'                => __( 'Drizzle', 'ridgeroad' ),
		'Rain'                   => __( 'Rain', 'ridgeroad' ),
		'Snow'                   => __( 'Snow', 'ridgeroad' ),
		'Thunderstorms'          => __( 'Thunderstorms', 'ridgeroad' ),
		'Conditions Unavailable' => __( 'Conditions Unavailable', 'ridgeroad' ),
	);
	return isset( $words[ $en ] ) ? $words[ $en ] : $en;
}

function ridgeroad_wx_label_en( $code ) {
	$code = (int) $code;
	if ( function_exists( 'lor_weather_label' ) ) {
		$l = lor_weather_label( $code );
		if ( 'Mostly clear' === $l && 2 === $code ) {
			return 'Partly Cloudy';
		}
		return ucwords( $l );
	}
	$map = array(
		0 => 'Clear Skies', 1 => 'Mostly Clear', 2 => 'Partly Cloudy', 3 => 'Cloudy', 45 => 'Fog', 48 => 'Fog',
	);
	if ( isset( $map[ $code ] ) ) {
		return $map[ $code ];
	}
	if ( $code >= 51 && $code <= 57 ) {
		return 'Drizzle';
	}
	if ( ( $code >= 61 && $code <= 67 ) || ( $code >= 80 && $code <= 82 ) ) {
		return 'Rain';
	}
	if ( ( $code >= 71 && $code <= 77 ) || 85 === $code || 86 === $code ) {
		return 'Snow';
	}
	if ( $code >= 95 ) {
		return 'Thunderstorms';
	}
	return 'Conditions Unavailable';
}

function ridgeroad_weather() {
	$raw = ridgeroad_weather_raw();
	$out = array( 'ok' => false, 'hours' => array() );

	if ( ! empty( $raw['current'] ) ) {
		$c   = $raw['current'];
		$out = array_merge( $out, array(
			'ok'       => true,
			'temp'     => round( $c['temperature_2m'] ),
			'feels'    => round( $c['apparent_temperature'] ),
			'humidity' => round( $c['relative_humidity_2m'] ),
			'wind'     => round( $c['wind_speed_10m'] ),
			'code'     => (int) $c['weather_code'],
			'is_day'   => (int) $c['is_day'],
			'label'    => ridgeroad_wx_label( $c['weather_code'] ),
			'precip'   => null,
		) );
	} elseif ( function_exists( 'lor_weather_data' ) ) {
		$p = lor_weather_data(); // Plugin fallback (no hourly data).
		if ( is_array( $p ) && ! empty( $p['current'] ) ) {
			$c   = $p['current'];
			$h   = (int) wp_date( 'G', null, ridgeroad_tz() );
			$out = array_merge( $out, array(
				'ok'       => true,
				'temp'     => round( $c['temperature_2m'] ),
				'feels'    => null,
				'humidity' => round( $c['relative_humidity_2m'] ),
				'wind'     => round( $c['wind_speed_10m'] ),
				'code'     => (int) $c['weather_code'],
				'is_day'   => ( $h >= 7 && $h < 17 ) ? 1 : 0,
				'label'    => ridgeroad_wx_label( $c['weather_code'] ),
				'precip'   => null,
			) );
		}
	}

	if ( empty( $raw['hourly']['time'] ) ) {
		return $out;
	}

	// Pick 5 hours: ending at tonight's close, or from now if later than that.
	$tz      = ridgeroad_tz();
	$now     = new DateTimeImmutable( 'now', $tz );
	$night   = ridgeroad_night( $now->setTime( 0, 0 ) );
	$closeH  = (int) $night['end']->format( 'G' );
	$closeH  = $closeH < 6 ? 23 : $closeH;
	$startTs = $now->setTime( max( (int) $now->format( 'G' ), $closeH - 4 ), 0 )->getTimestamp();
	$curHour = $now->setTime( (int) $now->format( 'G' ), 0 )->format( 'Y-m-d\TH:i' );

	$h = $raw['hourly'];
	foreach ( $h['time'] as $i => $t ) {
		if ( $t === $curHour && isset( $h['precipitation_probability'][ $i ] ) ) {
			$out['precip'] = (int) $h['precipitation_probability'][ $i ];
		}
		$ts = ( new DateTimeImmutable( $t, ridgeroad_tz() ) )->getTimestamp();
		if ( $ts < $startTs || count( $out['hours'] ) >= 5 ) {
			continue;
		}
		$out['hours'][] = array(
			'label'  => wp_date( __( 'g A', 'ridgeroad' ), $ts, ridgeroad_tz() ),
			'temp'   => round( $h['temperature_2m'][ $i ] ),
			'code'   => (int) $h['weather_code'][ $i ],
			'is_day' => (int) $h['is_day'][ $i ],
			'pop'    => isset( $h['precipitation_probability'][ $i ] ) ? (int) $h['precipitation_probability'][ $i ] : null,
		);
	}
	return $out;
}

/**
 * Is the show playlist actually playing? Only the Marquee FPP plugin knows: when it has checked in lately
 * and says the FPP is idle (show not started yet, or stopped early), this is false. No word from an FPP = true,
 * so shows without the FPP plugin work as before.
 */
function ridgeroad_show_playing() {
	$f = get_option( 'ridgeroad_fpp' );
	if ( ! is_array( $f ) || empty( $f['status'] ) ) {
		return true;
	}
	$seen = (int) ( $f['seen'] ?? get_option( 'ridgeroad_names_seen' ) );
	if ( ! $seen || time() - $seen > 180 ) {
		return true;    // the FPP hasn't checked in for a while: don't guess
	}
	return 'playing' === $f['status'];
}

/* -------------------------------------------------------------------------
 * REST endpoint for the live refresh: /wp-json/ridgeroad/v1/live
 * ---------------------------------------------------------------------- */
function ridgeroad_live_payload() {
	$status = ridgeroad_status();
	$np     = ridgeroad_now_playing_for( $status );
	$wx     = ridgeroad_weather();
	return array(
		'status'     => $status,
		'playing'    => ridgeroad_show_playing(),   // false: the show playlist isn't on (the FPP says it's idle)
		'banner'     => ridgeroad_banner( $status ),
		'nowPlaying' => $np,
		'weather'    => $wx['ok'] ? array(
			'temp'     => $wx['temp'],
			'label'    => $wx['label'],
			'feels'    => $wx['feels'],
			'humidity' => $wx['humidity'],
			'wind'     => $wx['wind'],
			'precip'   => $wx['precip'],
			'code'     => $wx['code'],
		) : null,
		'votes'      => function_exists( 'ridgeroad_votes_public' ) ? ridgeroad_votes_public() : null,
		'advisory'   => function_exists( 'ridgeroad_advisory_public' ) ? ridgeroad_advisory_public() : null,
		'time'       => time(),
	);
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'ridgeroad/v1', '/live', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			$res = new WP_REST_Response( ridgeroad_live_payload() );
			$res->header( 'Cache-Control', 'no-store, max-age=0' );
			return $res;
		},
	) );
} );

/* Same data through admin-ajax.php, which page caches (SiteGround, etc.) never cache. */
function ridgeroad_ajax_live() {
	nocache_headers();
	header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
	header( 'X-Cache-Enabled: False' );
	wp_send_json( ridgeroad_live_payload() );
}
add_action( 'wp_ajax_ridgeroad_live', 'ridgeroad_ajax_live' );
add_action( 'wp_ajax_nopriv_ridgeroad_live', 'ridgeroad_ajax_live' );

/* -------------------------------------------------------------------------
 * Guestbook messages image, served from this site (RF Page Builder blocks
 * its images from loading on other websites). Cached for 60 seconds.
 * ---------------------------------------------------------------------- */
function ridgeroad_gb_site_key() {
	$k = trim( sanitize_text_field( ridgeroad_mod( 'gb_site_key' ) ) );
	if ( ! preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $k ) ) {
		$k = ridgeroad_defaults()['gb_site_key'];
	}
	return $k;
}
function ridgeroad_gb_remote_url() {
	return 'https://rfpagebuilder.com/api/guestbook/img/' . rawurlencode( ridgeroad_gb_site_key() ) . '?' . http_build_query( array(
		'bg'     => '#0b1a3a',
		'fg'     => '#fff6e6',
		'accent' => '#f7c95a',
		'font'   => 'Georgia',
		'count'  => max( 1, min( 20, (int) ridgeroad_mod( 'gb_count' ) ) ),
		'order'  => 'newest',
		'width'  => 900,
	), '', '&', PHP_QUERY_RFC3986 );
}
function ridgeroad_ajax_gb_img() {
	$url = ridgeroad_gb_remote_url();
	$key = 'ridgeroad_gbimg_' . md5( $url );
	$img = get_transient( $key );
	if ( false === $img ) {
		$r = wp_remote_get( $url, array(
			'timeout'    => 10,
			'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0 Safari/537.36',
			'headers'    => array( 'Accept' => 'image/avif,image/webp,image/png,image/*;q=0.8,*/*;q=0.5' ),
		) );
		$type = is_wp_error( $r ) ? '' : (string) wp_remote_retrieve_header( $r, 'content-type' );
		if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) || 0 !== strpos( $type, 'image/' ) ) {
			if ( current_user_can( 'manage_options' ) && isset( $_GET['debug'] ) ) { // Admin-only diagnostics.
				wp_die( esc_html( is_wp_error( $r ) ? $r->get_error_message() : 'HTTP ' . wp_remote_retrieve_response_code( $r ) . ' / ' . $type ) );
			}
			status_header( 502 );
			nocache_headers();
			exit;
		}
		$img = array( 'type' => $type, 'data' => base64_encode( wp_remote_retrieve_body( $r ) ) );
		set_transient( $key, $img, 60 );
	}
	status_header( 200 );
	header( 'Content-Type: ' . $img['type'] );
	header( 'Cache-Control: public, max-age=60' );
	header( 'X-Content-Type-Options: nosniff' );
	echo base64_decode( $img['data'] ); // phpcs:ignore -- binary image data.
	exit;
}
add_action( 'wp_ajax_ridgeroad_gb_img', 'ridgeroad_ajax_gb_img' );
add_action( 'wp_ajax_nopriv_ridgeroad_gb_img', 'ridgeroad_ajax_gb_img' );

/**
 * YouTube embed URL from a channel link/ID or a video link. '' when not usable.
 */
function ridgeroad_youtube_embed( $in ) {
	$in = trim( (string) $in );
	if ( '' === $in ) {
		return '';
	}
	if ( preg_match( '~(UC[0-9A-Za-z_-]{22})~', $in, $m ) ) {
		return 'https://www.youtube-nocookie.com/embed/live_stream?channel=' . $m[1] . '&autoplay=1&rel=0';
	}
	if ( preg_match( '~(?:youtu\.be/|v=|/live/|/embed/|/shorts/)([0-9A-Za-z_-]{11})~', $in, $m ) && preg_match( '~youtu~i', $in ) ) {
		return 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0';
	}
	return '';
}

/**
 * The live camera's player: YouTube, or another camera service's embed link (RTSP.me, ipcamlive, Castr…).
 * The whole <iframe> code pasted works too: its link is used.
 */
function ridgeroad_live_embed( $in ) {
	$in = trim( (string) $in );
	if ( preg_match( '~src=["\']([^"\']+)~i', $in, $m ) ) {
		$in = html_entity_decode( $m[1] );
	}
	$in = preg_replace( '~^http://~i', 'https://', $in ); // a secure site can't show an http:// player
	$yt = ridgeroad_youtube_embed( $in );
	if ( $yt ) {
		return $yt;
	}
	if ( preg_match( '~^https://[^\s<>"]+$~i', $in ) && false === stripos( $in, (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
		return esc_url_raw( $in );
	}
	return '';
}

/** Google Maps directions link for the show address ('' when not set). */
function ridgeroad_directions_url() {
	$a = trim( (string) ridgeroad_mod( 'address' ) );
	if ( '' === $a ) {
		return '';
	}
	$dir = 'https://www.google.com/maps/dir/?api=1&destination=';
	if ( preg_match( '#^https?://#i', $a ) ) {
		// A pasted Google Maps link: use its pin coordinates when they are in the link
		// (google.com/maps/place/...!3dLAT!4dLON or .../@LAT,LON), otherwise open the link itself
		// (maps.app.goo.gl short links open the place, with a Directions button).
		if ( preg_match( '#!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)#', $a, $m ) || preg_match( '#@(-?\d+\.\d+),(-?\d+\.\d+)#', $a, $m ) ) {
			return $dir . $m[1] . ',' . $m[2];
		}
		return $a;
	}
	// Plain coordinates like "39.7817, -89.6501".
	if ( preg_match( '#^(-?\d{1,2}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)$#', $a, $m ) ) {
		return $dir . $m[1] . ',' . $m[2];
	}
	return $dir . rawurlencode( $a );
}

/** Whether the playlist should be visible for a show state. */
function ridgeroad_playlist_visible( $state ) {
	$when = ridgeroad_mod( 'playlist_when' );
	if ( 'always' === $when ) {
		return true;
	}
	if ( 'season' === $when ) {
		return ! in_array( $state, array( 'offseason', 'canceled' ), true );
	}
	return 'running' === $state;
}

/** URL of the Kids' Corner page (created on first use, slug "kids"). */
function ridgeroad_kids_url() {
	$id = (int) get_option( 'ridgeroad_kids_page' );
	if ( ! $id || 'page' !== get_post_type( $id ) || 'trash' === get_post_status( $id ) ) {
		$found = get_page_by_path( 'kids' );
		$id    = $found ? (int) $found->ID : (int) wp_insert_post( array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_title'     => 'Kids’ Corner',
			'post_name'      => 'kids',
			'post_content'   => '',
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		) );
		if ( $id ) {
			update_option( 'ridgeroad_kids_page', $id, true );
		}
	}
	return $id ? get_permalink( $id ) : '';
}
/* Use the Kids' Corner template for that page even if its address is changed. */
add_filter( 'template_include', function ( $t ) {
	$id = (int) get_option( 'ridgeroad_kids_page' );
	if ( $id && is_page( $id ) ) {
		$k = locate_template( 'page-kids.php' );
		return $k ? $k : $t;
	}
	return $t;
} );
add_action( 'after_switch_theme', 'ridgeroad_kids_url' );

/* -------------------------------------------------------------------------
 * Become a Sponsor page: why sponsor, what sponsors get, levels, and a request form.
 * ---------------------------------------------------------------------- */

/** The Become a Sponsor page is on (and the Sponsors box links to it). */
function ridgeroad_sp_page_on() {
	return (bool) ridgeroad_mod( 'sp_page' );
}

/** The page's address (created on first use, slug "sponsor"). */
function ridgeroad_sp_page_url() {
	$id = (int) get_option( 'ridgeroad_sponsor_page' );
	if ( ! $id || 'page' !== get_post_type( $id ) || 'trash' === get_post_status( $id ) ) {
		$found = get_page_by_path( 'sponsor' );
		$id    = $found ? (int) $found->ID : (int) wp_insert_post( array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_title'     => __( 'Become a Sponsor', 'ridgeroad' ),
			'post_name'      => 'sponsor',
			'post_content'   => '',
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		) );
		if ( $id ) {
			update_option( 'ridgeroad_sponsor_page', $id, true );
		}
	}
	return $id ? get_permalink( $id ) : '';
}

/* Use the sponsor template for that page even if its address is changed. */
add_filter( 'template_include', function ( $t ) {
	$id = (int) get_option( 'ridgeroad_sponsor_page' );
	if ( $id && is_page( $id ) ) {
		$k = locate_template( 'page-sponsor.php' );
		return $k ? $k : $t;
	}
	return $t;
} );

/** The sponsor levels that have a name: array of [name, price, what]. */
function ridgeroad_sp_levels() {
	$out = array();
	if ( ! ridgeroad_mod( 'sp_levels' ) ) {
		return $out;
	}
	foreach ( array( 1, 2, 3 ) as $n ) {
		$name = trim( (string) ridgeroad_mod( "sp_l{$n}_name" ) );
		if ( '' !== $name ) {
			$out[] = array( 'name' => $name, 'price' => trim( (string) ridgeroad_mod( "sp_l{$n}_price" ) ), 'what' => trim( (string) ridgeroad_mod( "sp_l{$n}_what" ) ) );
		}
	}
	return $out;
}

/** Real numbers from this season for the sponsor page (only ones big enough to be worth showing). */
function ridgeroad_sp_numbers() {
	$out  = array();
	$cars = trim( (string) ridgeroad_mod( 'sp_cars' ) );
	if ( '' !== $cars ) {
		$out[] = array( $cars, __( 'cars on a busy night', 'ridgeroad' ) );
	}
	// this season's totals from Marquee's own counts (Show Control → Stats): since June 1
	$y     = (int) wp_date( 'Y' ) - ( (int) wp_date( 'n' ) < 6 ? 1 : 0 );
	$since = sprintf( '%d-06-01', $y );
	$sum   = array( 'visit' => 0, 'name_shown' => 0 );
	foreach ( (array) get_option( 'ridgeroad_stats', array() ) as $day => $ev ) {
		if ( is_array( $ev ) && (string) $day >= $since ) {
			foreach ( $sum as $k => $v ) {
				$sum[ $k ] += isset( $ev[ $k ] ) ? (int) $ev[ $k ] : 0;
			}
		}
	}
	if ( $sum['visit'] >= 100 ) {
		$out[] = array( number_format_i18n( $sum['visit'] ), __( 'website visits this season', 'ridgeroad' ) );
	}
	if ( $sum['name_shown'] >= 25 ) {
		$out[] = array( number_format_i18n( $sum['name_shown'] ), __( 'kids’ names in lights this season', 'ridgeroad' ) );
	}
	$vp = function_exists( 'ridgeroad_votes_public' ) ? ridgeroad_votes_public() : null;
	if ( is_array( $vp ) && ! empty( $vp['total'] ) ) {
		$v = (int) $vp['total'];
		if ( $v >= 25 ) {
			$out[] = array( number_format_i18n( $v ), __( 'votes for favorite songs', 'ridgeroad' ) );
		}
	}
	return $out;
}

/** A fresh form key (pages can be cached, so the form asks for one before sending). */
function ridgeroad_sp_nonce() {
	nocache_headers();
	wp_send_json_success( array( 'nonce' => wp_create_nonce( 'rr_sp_ask' ) ) );
}
add_action( 'wp_ajax_rr_sp_nonce', 'ridgeroad_sp_nonce' );
add_action( 'wp_ajax_nopriv_rr_sp_nonce', 'ridgeroad_sp_nonce' );

/** A business asks to sponsor the show: email the owner and keep it in Marquee. */
function ridgeroad_sp_ask() {
	nocache_headers();
	$fail = function ( $m ) {
		wp_send_json_error( array( 'message' => $m ), 400 );
	};
	if ( ! check_ajax_referer( 'rr_sp_ask', 'nonce', false ) ) {
		$fail( __( 'Please refresh the page and try again.', 'ridgeroad' ) );
	}
	if ( ! empty( $_POST['website'] ) ) { // the hidden box only robots fill in
		wp_send_json_success();
	}
	$f = function ( $k, $max ) {
		return isset( $_POST[ $k ] ) ? mb_substr( trim( sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) ), 0, $max ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	};
	$r = array(
		'biz'   => $f( 'biz', 80 ),
		'who'   => $f( 'who', 60 ),
		'email' => sanitize_email( $f( 'email', 100 ) ),
		'phone' => $f( 'phone', 30 ),
		'level' => $f( 'level', 60 ),
		'msg'   => isset( $_POST['msg'] ) ? mb_substr( trim( sanitize_textarea_field( wp_unslash( $_POST['msg'] ) ) ), 0, 800 ) : '', // phpcs:ignore WordPress.Security.NonceVerification
		't'     => time(),
	);
	if ( '' === $r['biz'] ) {
		$fail( __( 'Please type your business name.', 'ridgeroad' ) );
	}
	if ( '' === $r['email'] && '' === $r['phone'] ) {
		$fail( __( 'Please give us an email or a phone number so we can get back to you.', 'ridgeroad' ) );
	}
	if ( '' !== $f( 'email', 100 ) && '' === $r['email'] ) {
		$fail( __( 'That email address doesn’t look right.', 'ridgeroad' ) );
	}
	// a few requests an hour from one network is plenty
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'rr_sp_ask_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= 3 ) {
		$fail( __( 'Thanks! We already have your request. We’ll be in touch soon.', 'ridgeroad' ) );
	}
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );

	$list = get_option( 'marquee_sp_requests', array() );
	$list = is_array( $list ) ? $list : array();
	array_unshift( $list, $r );
	update_option( 'marquee_sp_requests', array_slice( $list, 0, 100 ), false );

	$to = sanitize_email( (string) ridgeroad_mod( 'sp_email' ) );
	$to = $to ? $to : get_option( 'admin_email' );
	$lines = array(
		__( 'A business would like to sponsor your show.', 'ridgeroad' ),
		'',
		__( 'Business:', 'ridgeroad' ) . ' ' . $r['biz'],
		__( 'Contact:', 'ridgeroad' ) . ' ' . $r['who'],
		__( 'Email:', 'ridgeroad' ) . ' ' . $r['email'],
		__( 'Phone:', 'ridgeroad' ) . ' ' . $r['phone'],
		__( 'Level:', 'ridgeroad' ) . ' ' . $r['level'],
		'',
		$r['msg'],
	);
	$headers = $r['email'] ? array( 'Reply-To: ' . ( $r['who'] ? $r['who'] : $r['biz'] ) . ' <' . $r['email'] . '>' ) : array();
	wp_mail( $to, sprintf( __( 'New sponsor request: %s', 'ridgeroad' ), $r['biz'] ), implode( "\n", $lines ), $headers );

	wp_send_json_success( array( 'message' => __( 'Thank you! We got your request and we’ll be in touch soon.', 'ridgeroad' ) ) );
}
add_action( 'wp_ajax_rr_sp_ask', 'ridgeroad_sp_ask' );
add_action( 'wp_ajax_nopriv_rr_sp_ask', 'ridgeroad_sp_ask' );

/** URL of the Songs & Sequences page (created on first use, slug "songs"). */
function ridgeroad_songs_url() {
	$id = (int) get_option( 'ridgeroad_songs_page' );
	if ( ! $id || 'page' !== get_post_type( $id ) || 'trash' === get_post_status( $id ) ) {
		$found = get_page_by_path( 'songs' );
		$id    = $found ? (int) $found->ID : (int) wp_insert_post( array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_title'     => 'Songs & Videos',
			'post_name'      => 'songs',
			'post_content'   => '',
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		) );
		if ( $id ) {
			update_option( 'ridgeroad_songs_page', $id, true );
		}
	}
	return $id ? get_permalink( $id ) : '';
}
/** Whether the Songs & Sequences page has anything to show. */
function ridgeroad_songs_page_on() {
	return ( ridgeroad_mod( 'seq_show' ) && ridgeroad_sequence_videos() ) || ( ridgeroad_mod( 'songs_show' ) && ridgeroad_song_list() );
}
add_filter( 'template_include', function ( $t ) {
	$id = (int) get_option( 'ridgeroad_songs_page' );
	if ( $id && is_page( $id ) ) {
		$k = locate_template( 'page-songs.php' );
		return $k ? $k : $t;
	}
	return $t;
} );
