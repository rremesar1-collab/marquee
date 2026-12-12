<?php
/**
 * Marquee settings: one option array, plus the show schedule/feature switches that
 * the festive theme keeps as theme settings (so there is only one place for each).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function marquee_defaults() {
	return array(
		'show_name'  => get_bloginfo( 'name' ),
		'short_name' => '',
		'address'    => '',
		'city'       => '',
		'region'     => '',
		'zip'        => '',
		'country'    => 'US',
		'lat'        => '',
		'lon'        => '',
		'tz'         => wp_timezone_string(),
		'nws_office' => '',   // National Weather Service office (e.g. HUN), from the address lookup
		'units'      => 'us',   // us = °F / mph, metric = °C / km/h
		'rf_token'   => '',
		'rf_secret'  => '',
		'names_key'  => '',
		'art_house'  => 0,        // the show's own house coloring page (attachment ID)
		'art_pages'  => array(),  // extra coloring pages (attachment IDs)
		'art_hide'   => array(),  // standard coloring pages turned off (slugs)
		'art_removed' => array(), // standard coloring pages removed from the Settings list (slugs; also in art_hide)
		'art_doors'  => array(),  // Kids' Corner door pictures: names / show / coloring / games => attachment ID
		'lab_songs'  => array(),  // Light Lab songs (audio attachment IDs)
		'vote_hide'  => array(),  // song keys left out of voting (intros, announcements)
		'langs'      => array(),  // languages visitors can switch between (2+ = a language button on the website)
		'covers_on'  => 1,        // cover pictures in Tonight's Playlist and song voting
		'covers_auto' => 1,       // find album covers automatically for songs without artwork
		'covers'     => array(),  // song key => attachment ID (your picture) or -1 (no cover)
		'names_mode'   => 'break',           // 'break' = a short names break between songs; 'live' = during songs on a spare screen
		'live_show_for' => 6,                // live mode: seconds each name stays up
		'fpp_playlist' => 'Names in Lights', // FPP playlist holding the names break
		'names_playlists' => array(),        // names go up only while one of these FPP playlists plays (empty = any playlist)
		'fpp_screens'  => array(),           // [ name, fpp address, overlay model ] for the names script
		'names_end'    => 1,
		'cancel_stop'  => 1,                 // canceling a night (Show Control, the Show Manager) stops the show on the FPP                 // the show stops with names still waiting: one last names break for them
		'promo_seq'    => '',                // a "send your name" sequence in the show: skipped when names are going up (script 3.18.11+)
		'names_repeat' => 1,                 // fewer names than spots in a names break: go round them again (0 = each name once)
		'names_simple' => 1,                 // no names break playlist on the FPP: the script (3.10+) makes a simple one, no sequence needed
		'break_own'    => 0,                 // the show uses its own names break audio: Marquee doesn't put its break audio in the playlists
		'own_start'    => 0,                 // own break audio: seconds in when the intro talking ends (first name); 0 = not set
		'own_end'      => 0,                 // ... and when the announcer starts talking again (names are said only in between)
		'voice_on'     => 0,                 // say each name out loud (ElevenLabs)
		'voice_key'    => '',
		'voice_id'     => '',
		'voice_name'   => '',
		'voice_model'  => 'eleven_multilingual_v2',
		'voice_effect' => '',                // FPP effect (.eseq) that moves the singing faces while a name is spoken
		'voice_speed'  => 0.9,               // ElevenLabs speaking speed (0.7–1.2)
		'voice_santa'  => 0,                 // the voice is Santa: "Hi Santa! Love, Mia" is answered "Hi Mia, Santa loves you too!"
		'voice_mix'    => 0,                 // FPP plugin 3.18+: mix the names into the break's music a song ahead (PulseMesh and other phone audio)
		'voice_volume' => 0,                 // FPP plugin 3.18.2+: the spoken names louder or quieter than the music (-60..+30)
		'names_start'  => 4,                 // seconds into the names break when the first name goes up
		'names_slot'   => 3.75,              // seconds from one name to the next
		'names_per_break' => 6,              // names in one break (fewer = each is up longer, so scrolling can be slower)
		'names_every'  => 1,                 // a names break after every this many songs (names collect in between)
		'names_per_phone' => 3,              // names one phone can send, then it waits names_wait hours
		'names_wait'   => 1,                 // hours a phone waits after sending its names (1, 2, 3, 4, 6, 8, 12 or 24)
		'break_intro'  => '',                // names break builder: announcer lines (empty = example)
		'break_outro'  => '',
		'break_seq'    => 29.6,              // length of the names sequence (seconds)
		'break_music'  => 0,                 // instrumental MP3 (attachment ID), 0 = the one that comes with Marquee
		'themes_on'    => 0,                 // kids pick a themed sequence for their name
		'classic_img'  => 0,                 // picture on the "Classic" card kids pick from (0 = the animated house)
		'themes'       => array(),           // [ name, playlist, img (attachment ID), start, slot, look ] up to 6
		'name_msgs'    => array(),           // your own messages kids pick from ('Merry Christmas, NAME!'), up to 6; empty = the standard ones
		'photos'       => 'off',             // kids' pictures: off, cartoon, photo or both (inc/photos.php)
		'photos_ack'   => 0,                 // the owner accepted the notice about kids' pictures
		'photos_auto'  => 0,                 // check pictures automatically (Google Cloud Vision) and skip approving the clean ones
		'vision_key'   => '',                // the owner's own Google Cloud Vision API key
	);
}

/** All Marquee settings, or one of them. */
function marquee_get( $key = null ) {
	$memo = wp_parse_args( (array) get_option( 'marquee', array() ), marquee_defaults() );
	if ( null === $key ) {
		return $memo;
	}
	return isset( $memo[ $key ] ) ? $memo[ $key ] : '';
}

/** Settings the theme stores as theme mods; Marquee edits them in the same place. */
function marquee_theme_keys() {
	return array(
		'radio', 'listen_url', 'season_start', 'season_end', 'use_sunset', 'weeknight_start', 'weekend_start', 'weeknight_close', 'weekend_close', 'weekend_days',
		'radar_station', 'cashapp_url', 'gb_show', 'names_on', 'names_pick_color', 'names_pick_pic', 'names_geo', 'names_geo_miles', 'kids_show', 'lab_on', 'coloring_on', 'games_on', 'songs_show', 'contest_on', 'app_auto_on', 'snow_amount',
		'sp_show', 'sp_title', 'sp_intro', 'sp_ask', 'sp_color', 'sp_size', 'sponsors', 'facts_show', 'facts_style', 'facts_title', 'facts_tagline', 'facts_line', 'facts_photo', 'facts_hero', 'facts_did', 'facts_fav', 'facts', 'fav_past', 'gb_ts_site', 'gb_ts_secret', 'names_geo_unit', 'count_to', 'count_name', 'count_date', 'rf_viewer_url', 'rf_off_mode', 'rf_off_msg', 'facebook_url', 'instagram_url', 'youtube_url', 'tiktok_url', 'facebook_show', 'instagram_show', 'youtube_show', 'tiktok_show',
	);
}
function marquee_theme_get( $k ) {
	if ( function_exists( 'ridgeroad_mod' ) ) {
		return ridgeroad_mod( $k );
	}
	return get_theme_mod( $k, '' );
}

/** Clean and save everything posted from the wizard or the settings page. */
function marquee_save( $in ) {
	$cur = marquee_get();
	$in  = marquee_save_locate( $in, $cur );
	$txt = function ( $k, $max = 120 ) use ( $in, $cur ) {
		return isset( $in[ $k ] ) ? mb_substr( sanitize_text_field( wp_unslash( $in[ $k ] ) ), 0, $max ) : $cur[ $k ];
	};
	$num = function ( $k, $lo, $hi ) use ( $in, $cur ) {
		if ( ! isset( $in[ $k ] ) || '' === trim( (string) $in[ $k ] ) ) {
			return isset( $in[ $k ] ) ? '' : $cur[ $k ];
		}
		$v = (float) $in[ $k ];
		return ( $v >= $lo && $v <= $hi ) ? round( $v, 5 ) : $cur[ $k ];
	};
	$new = array(
		'show_name'  => $txt( 'show_name', 80 ),
		'short_name' => $txt( 'short_name', 12 ),
		'address'    => isset( $in['address'] ) ? mb_substr( trim( sanitize_text_field( wp_unslash( $in['address'] ) ) ), 0, 400 ) : $cur['address'],
		'city'       => $txt( 'city', 60 ),
		'region'     => $txt( 'region', 40 ),
		'zip'        => $txt( 'zip', 12 ),
		'country'    => strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', $txt( 'country', 2 ) ), 0, 2 ) ),
		'lat'        => $num( 'lat', -90, 90 ),
		'lon'        => $num( 'lon', -180, 180 ),
		'tz'         => in_array( $txt( 'tz', 60 ), timezone_identifiers_list(), true ) ? $txt( 'tz', 60 ) : $cur['tz'],
		'nws_office' => isset( $in['nws_office'] ) ? strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', wp_unslash( $in['nws_office'] ) ), 0, 3 ) ) : $cur['nws_office'],
		'units'      => ( isset( $in['units'] ) && 'metric' === $in['units'] ) ? 'metric' : ( isset( $in['units'] ) ? 'us' : $cur['units'] ),
		'rf_token'   => ( isset( $in['rf_token'] ) && '••••••••' === $in['rf_token'] ) ? $cur['rf_token'] : $txt( 'rf_token', 200 ),
		'rf_secret'  => ( isset( $in['rf_secret'] ) && '' !== $in['rf_secret'] && '••••••••' !== $in['rf_secret'] ) ? $txt( 'rf_secret', 200 ) : $cur['rf_secret'],
		'names_key'  => $cur['names_key'],
		'art_house'  => $cur['art_house'],
		'art_pages'  => $cur['art_pages'],
		'art_hide'   => $cur['art_hide'],
		'art_removed' => $cur['art_removed'],
		'art_doors'  => $cur['art_doors'],
		'lab_songs'  => $cur['lab_songs'],
		'names_mode'   => isset( $in['names_mode'] ) && in_array( $in['names_mode'], array( 'break', 'live' ), true ) ? $in['names_mode'] : $cur['names_mode'],
		'live_show_for' => isset( $in['live_show_for'] ) && '' !== trim( (string) $in['live_show_for'] ) ? max( 3, min( 20, round( (float) $in['live_show_for'], 1 ) ) ) : $cur['live_show_for'],
		'fpp_playlist' => isset( $in['fpp_playlist'] ) && '' !== trim( (string) $in['fpp_playlist'] ) ? mb_substr( sanitize_text_field( wp_unslash( $in['fpp_playlist'] ) ), 0, 80 ) : $cur['fpp_playlist'],
		'names_playlists' => isset( $in['fpp_sent'] ) ? marquee_clean_playlist_list( isset( $in['names_playlists'] ) ? (array) wp_unslash( $in['names_playlists'] ) : array(), isset( $in['names_playlists_more'] ) ? (string) wp_unslash( $in['names_playlists_more'] ) : '' ) : $cur['names_playlists'],
		'fpp_screens'  => isset( $in['fpp_sent'] ) ? marquee_clean_screens( isset( $in['fpp_screens'] ) ? (array) wp_unslash( $in['fpp_screens'] ) : array() ) : $cur['fpp_screens'],
		'names_simple' => isset( $in['fpp_sent'] ) ? (int) ! empty( $in['names_simple'] ) : $cur['names_simple'],
		'names_repeat' => isset( $in['fpp_sent'] ) ? (int) ! empty( $in['names_repeat'] ) : ( $cur['names_repeat'] ?? 1 ),
		'names_end'    => isset( $in['fpp_sent'] ) ? (int) ! empty( $in['names_end'] ) : ( $cur['names_end'] ?? 1 ),
		'cancel_stop'  => isset( $in['fpp_sent'] ) ? (int) ! empty( $in['cancel_stop'] ) : ( $cur['cancel_stop'] ?? 1 ),
		'promo_seq'    => isset( $in['fpp_sent'] ) ? sanitize_text_field( mb_substr( (string) wp_unslash( $in['promo_seq'] ?? '' ), 0, 100 ) ) : ( $cur['promo_seq'] ?? '' ),
		'break_own'    => isset( $in['break_own_sent'] ) ? (int) ! empty( $in['break_own'] ) : $cur['break_own'],
		'own_start'    => isset( $in['own_start'] ) ? max( 0, min( 120, round( (float) $in['own_start'], 2 ) ) ) : (float) ( $cur['own_start'] ?? 0 ),
		'own_end'      => isset( $in['own_end'] ) ? max( 0, min( 180, round( (float) $in['own_end'], 2 ) ) ) : (float) ( $cur['own_end'] ?? 0 ),
		'voice_on'     => isset( $in['voice_sent'] ) ? (int) ! empty( $in['voice_on'] ) : $cur['voice_on'],
		'voice_key'    => ( isset( $in['voice_key'] ) && '' !== trim( (string) $in['voice_key'] ) && '••••••••' !== $in['voice_key'] ) ? $txt( 'voice_key', 200 ) : $cur['voice_key'],
		'voice_id'     => isset( $in['voice_id'] ) ? substr( preg_replace( '/[^A-Za-z0-9]/', '', wp_unslash( $in['voice_id'] ) ), 0, 40 ) : $cur['voice_id'],
		'voice_name'   => $txt( 'voice_name', 80 ),
		'voice_model'  => ( isset( $in['voice_model'] ) && function_exists( 'marquee_voice_models' ) && isset( marquee_voice_models()[ $in['voice_model'] ] ) ) ? $in['voice_model'] : $cur['voice_model'],
		'voice_effect' => isset( $in['voice_effect'] ) ? $txt( 'voice_effect', 200 ) : $cur['voice_effect'],
		'voice_speed'  => isset( $in['voice_speed'] ) ? max( 0.7, min( 1.2, round( (float) $in['voice_speed'], 2 ) ) ) : $cur['voice_speed'],
		'voice_santa'  => isset( $in['voice_sent'] ) ? (int) ! empty( $in['voice_santa'] ) : $cur['voice_santa'],
		'voice_mix'    => isset( $in['voice_sent'] ) ? (int) ! empty( $in['voice_mix'] ) : (int) ( $cur['voice_mix'] ?? 0 ),
		'voice_volume' => isset( $in['voice_volume'] ) ? max( -60, min( 30, (int) $in['voice_volume'] ) ) : (int) ( $cur['voice_volume'] ?? 0 ),
		'break_intro'  => $txt( 'break_intro', 160 ),
		'break_outro'  => $txt( 'break_outro', 160 ),
		'break_seq'    => isset( $in['break_seq'] ) && '' !== trim( (string) $in['break_seq'] ) ? max( 15, min( 120, round( (float) $in['break_seq'], 2 ) ) ) : $cur['break_seq'],
		'break_music'  => isset( $in['break_music'] ) ? ( ( absint( $in['break_music'] ) && 0 === strpos( (string) get_post_mime_type( absint( $in['break_music'] ) ), 'audio/' ) ) ? absint( $in['break_music'] ) : 0 ) : $cur['break_music'],
		'themes_on'    => isset( $in['themes_sent'] ) ? (int) ! empty( $in['themes_on'] ) : $cur['themes_on'],
		'classic_img'  => isset( $in['themes_sent'] ) ? ( ( absint( $in['classic_img'] ?? 0 ) && wp_attachment_is_image( absint( $in['classic_img'] ) ) ) ? absint( $in['classic_img'] ) : 0 ) : $cur['classic_img'],
		'themes'       => isset( $in['themes_sent'] ) ? marquee_clean_themes( isset( $in['themes'] ) ? (array) wp_unslash( $in['themes'] ) : array() ) : $cur['themes'],
		'name_msgs'    => isset( $in['msgs_sent'] ) ? marquee_clean_msgs( isset( $in['name_msgs'] ) ? (array) wp_unslash( $in['name_msgs'] ) : array() ) : $cur['name_msgs'],
		'names_slot'   => isset( $in['names_slot'] ) && '' !== trim( (string) $in['names_slot'] ) ? max( 2.5, min( 10, round( (float) $in['names_slot'], 2 ) ) ) : $cur['names_slot'],
		'names_per_break' => isset( $in['names_per_break'] ) ? max( 1, min( 6, (int) $in['names_per_break'] ) ) : $cur['names_per_break'],
		'names_every'  => isset( $in['names_every'] ) ? max( 1, min( 6, (int) $in['names_every'] ) ) : $cur['names_every'],
		'names_per_phone' => isset( $in['names_per_phone'] ) ? max( 1, min( 5, (int) $in['names_per_phone'] ) ) : (int) ( $cur['names_per_phone'] ?? 3 ),
		'names_wait'   => isset( $in['names_wait'] ) ? marquee_wait_hours( $in['names_wait'] ) : marquee_wait_hours( $cur['names_wait'] ?? 1 ),
		'names_start'  => isset( $in['names_start'] ) && '' !== trim( (string) $in['names_start'] ) ? max( 0, min( 120, round( (float) $in['names_start'], 2 ) ) ) : $cur['names_start'],
		'covers_on'  => isset( $in['covers_sent'] ) ? (int) ! empty( $in['covers_on'] ) : $cur['covers_on'],
		'covers_auto' => isset( $in['covers_sent'] ) ? (int) ! empty( $in['covers_auto'] ) : $cur['covers_auto'],
		'covers'     => isset( $in['covers_sent'] ) ? marquee_clean_covers( isset( $in['covers'] ) ? (array) wp_unslash( $in['covers'] ) : array() ) : $cur['covers'],
		'langs'      => isset( $in['langs_sent'] ) ? array_values( array_intersect( array_keys( marquee_langs_all() ), array_map( 'sanitize_key', isset( $in['langs'] ) ? (array) wp_unslash( $in['langs'] ) : array() ) ) ) : $cur['langs'],
		'vote_hide'  => isset( $in['vote_hide_sent'] ) ? array_values( array_slice( array_unique( array_filter( array_map( 'sanitize_title', isset( $in['vote_hide'] ) ? (array) wp_unslash( $in['vote_hide'] ) : array() ) ) ), 0, 200 ) ) : $cur['vote_hide'],
	);
	if ( isset( $in['art_sent'] ) ) {
		$img = function ( $v ) {
			$id = absint( $v );
			return ( $id && wp_attachment_is_image( $id ) ) ? $id : 0;
		};
		$new['art_house'] = $img( isset( $in['art_house'] ) ? $in['art_house'] : 0 );
		$pages = isset( $in['art_pages'] ) ? explode( ',', (string) $in['art_pages'] ) : array();
		$new['art_pages'] = array_values( array_slice( array_filter( array_unique( array_map( $img, $pages ) ) ), 0, 12 ) );
		if ( function_exists( 'ridgeroad_std_coloring' ) ) {
			$std                = array_diff( array_keys( ridgeroad_std_coloring() ), array( 'house' ) );
			$new['art_removed'] = array_values( array_intersect( $std, isset( $in['art_removed'] ) ? array_map( 'sanitize_key', (array) $in['art_removed'] ) : array() ) );
			$keep               = array_diff( isset( $in['art_std'] ) ? array_map( 'sanitize_key', (array) $in['art_std'] ) : array(), $new['art_removed'] );
			$new['art_hide']    = array_values( array_diff( $std, $keep ) );
		}
		$aud = function ( $v ) {
			$id = absint( $v );
			return ( $id && 0 === strpos( (string) get_post_mime_type( $id ), 'audio/' ) ) ? $id : 0;
		};
		$songs = isset( $in['lab_songs'] ) ? explode( ',', (string) $in['lab_songs'] ) : array();
		$new['lab_songs'] = array_values( array_slice( array_filter( array_unique( array_map( $aud, $songs ) ) ), 0, 12 ) );
		$new['art_doors'] = array();
		foreach ( array( 'names', 'show', 'coloring', 'games' ) as $k ) {
			$id = $img( isset( $in[ 'art_door_' . $k ] ) ? $in[ 'art_door_' . $k ] : 0 );
			if ( $id ) {
				$new['art_doors'][ $k ] = $id;
			}
		}
	}
	if ( isset( $in['voice_clear'] ) ) {
		$new['voice_key'] = '';
		$new['voice_on']  = 0;
	}
	if ( isset( $in['rf_clear'] ) ) {
		$new['rf_token']  = '';
		$new['rf_secret'] = '';
	}
	$new = apply_filters( 'marquee_settings_saved', $new, $in );
	update_option( 'marquee', $new, false );
	// Turning the language button on or off changes every page: clear the page cache so cached
	// pages don't keep showing (or keep missing) the button.
	if ( $new['langs'] !== $cur['langs'] && function_exists( 'ridgeroad_purge_page_cache' ) ) {
		ridgeroad_purge_page_cache();
	}
	if ( $new['show_name'] && $new['show_name'] !== get_bloginfo( 'name' ) ) {
		update_option( 'blogname', $new['show_name'] );
	}
	if ( $new['tz'] && $new['tz'] !== get_option( 'timezone_string' ) ) {
		update_option( 'timezone_string', $new['tz'] ); // WordPress's own clock follows the show
	}

	// theme-side settings
	$t = array(
		'radio'           => array( 'text', 20 ),
		'listen_url'      => array( 'url' ),
		'season_start'    => array( 'date' ),
		'season_end'      => array( 'date' ),
		'weeknight_start' => array( 'time' ),
		'weekend_start'   => array( 'time' ),
		'weeknight_close' => array( 'time' ),
		'weekend_close'   => array( 'time' ),
		'radar_station'   => array( 'radar' ),
		'cashapp_url'     => array( 'url' ),
		'facebook_url'    => array( 'url' ),
		'instagram_url'   => array( 'url' ),
		'youtube_url'     => array( 'url' ),
		'tiktok_url'      => array( 'url' ),
		'count_to'        => array( 'pick', array( 'auto', 'christmas', 'halloween', 'custom' ) ),
		'count_name'      => array( 'text', 40 ),
		'count_date'      => array( 'date' ),
		'rf_viewer_url'   => array( 'url' ),
		'rf_off_mode'     => array( 'pick', array( 'hide', 'message' ) ),
		'rf_off_msg'      => array( 'text', 160 ),
	);
	foreach ( $t as $k => $rule ) {
		if ( ! isset( $in[ $k ] ) ) {
			continue;
		}
		$v = trim( (string) wp_unslash( $in[ $k ] ) );
		switch ( $rule[0] ) {
			case 'date':
				$v = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
				break;
			case 'time':
				if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $v ) ) {
					continue 2;
				}
				break;
			case 'radar':
				$v = strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', $v ), 0, 4 ) );
				break;
			case 'url':
				$v = esc_url_raw( $v );
				break;
			case 'pick':
				$v = in_array( $v, $rule[1], true ) ? $v : $rule[1][0];
				break;
			default:
				$v = mb_substr( sanitize_text_field( $v ), 0, $rule[1] );
		}
		set_theme_mod( $k, $v );
	}
	if ( isset( $in['address'] ) ) {
		$a = $new['address'];
		set_theme_mod( 'address', $a );
		set_theme_mod( 'city', trim( $new['city'] . ( $new['region'] ? ', ' . $new['region'] : '' ) ) );
		set_theme_mod( 'zip', $new['zip'] );
	}
	if ( isset( $in['start_mode'] ) ) {
		set_theme_mod( 'use_sunset', 'sunset' === $in['start_mode'] ? 1 : 0 );
	}
	if ( isset( $in['social_links_sent'] ) && function_exists( 'ridgeroad_social_networks' ) ) {
		$on = isset( $in['social_on'] ) ? (array) $in['social_on'] : array();
		foreach ( array_keys( ridgeroad_social_networks() ) as $net ) {
			set_theme_mod( $net . '_show', in_array( $net, $on, true ) ? 1 : 0 );
		}
	}
	if ( isset( $in['sp_sent'] ) ) {
		marquee_save_sponsors( $in );
	}
	if ( isset( $in['facts_sent'] ) ) {
		marquee_save_facts( $in );
	}
	if ( isset( $in['frame_sent'] ) ) {
		$ids = array_filter( array_map( 'absint', explode( ',', (string) ( $in['frame_pics'] ?? '' ) ) ), 'wp_attachment_is_image' );
		set_theme_mod( 'frame_pics', implode( ',', array_slice( array_values( array_unique( $ids ) ), 0, 6 ) ) );
		$logo = absint( $in['frame_logo'] ?? 0 );
		set_theme_mod( 'frame_logo', $logo && wp_attachment_is_image( $logo ) ? $logo : 0 );
		if ( function_exists( 'ridgeroad_frame_builtins' ) ) {
			$on = array_values( array_intersect( array_keys( ridgeroad_frame_builtins() ), array_map( 'sanitize_key', (array) ( $in['frame_builtin'] ?? array() ) ) ) );
			set_theme_mod( 'frame_builtin', $on ? implode( ',', $on ) : 'none' );
		}
	}
	if ( isset( $in['tm'] ) || isset( $in['tm_img'] ) ) {
		marquee_save_fields( $in );
	}
	if ( isset( $in['weekend_days_sent'] ) && function_exists( 'ridgeroad_weekend_days' ) ) {
		$was = ridgeroad_weekend_days();
		$d   = array_values( array_unique( array_intersect( array_map( 'intval', (array) ( $in['weekend_days'] ?? array() ) ), range( 0, 6 ) ) ) );
		sort( $d );
		set_theme_mod( 'weekend_days', $d ? implode( ',', $d ) : 'none' );
		// labels that still match the old nights follow the new ones ("Fri – Sat" becomes "Fri – Sun")
		$rest = function ( $days ) {
			return array_values( array_diff( range( 0, 6 ), $days ) );
		};
		$pairs = array( 'weekend_label' => array( $was, $d ), 'weeknight_label' => array( $rest( $was ), $rest( $d ) ) );
		foreach ( $pairs as $k => $p ) {
			$now = trim( (string) get_theme_mod( $k, '' ) );
			$std = function_exists( 'ridgeroad_defaults' ) ? (string) ( ridgeroad_defaults()[ $k ] ?? '' ) : '';
			if ( '' === $now || $now === $std || $now === ridgeroad_days_label( $p[0] ) ) {
				set_theme_mod( $k, ridgeroad_days_label( $p[1] ) );
			}
		}
	}
	if ( isset( $in['features_sent'] ) || isset( $in['feat_keys'] ) ) {
		$f     = isset( $in['feat'] ) ? (array) $in['feat'] : array();
		$shown = isset( $in['feat_keys'] ) ? (array) $in['feat_keys'] : null; // the switches on the page (all of them on older forms)
		foreach ( array( 'gb_show', 'names_on', 'names_geo', 'kids_show', 'lab_on', 'coloring_on', 'games_on', 'songs_show', 'contest_on', 'app_auto_on', 'sp_show', 'facts_show' ) as $k ) {
			if ( null === $shown || in_array( $k, $shown, true ) ) {
				set_theme_mod( $k, in_array( $k, $f, true ) ? 1 : 0 );
			}
		}
		if ( isset( $in['names_geo_miles'] ) ) {
			$mi = (float) str_replace( ',', '.', (string) $in['names_geo_miles'] );
			if ( isset( $in['names_geo_unit'] ) && in_array( $in['names_geo_unit'], array( 'km', 'mi' ), true ) ) {
				set_theme_mod( 'names_geo_unit', $in['names_geo_unit'] );
				if ( 'km' === $in['names_geo_unit'] ) {
					$mi = $mi / 1.609344; // entered in kilometres, stored in miles
				}
			}
			set_theme_mod( 'names_geo_miles', (string) round( max( 0.1, min( 50.0, $mi > 0 ? $mi : 0.5 ) ), 2 ) );
		}
		if ( null === $shown || in_array( 'snow', $shown, true ) ) {
			set_theme_mod( 'snow_amount', in_array( 'snow', $f, true ) ? ( 'off' === marquee_theme_get( 'snow_amount' ) ? 'medium' : marquee_theme_get( 'snow_amount' ) ) : 'off' );
		}
	}
	if ( isset( $in['block_sent'] ) ) {   // Blocked names and words (Names & FPP)
		$words = array();
		foreach ( preg_split( '/[,\n]+/', (string) wp_unslash( $in['names_block'] ?? '' ) ) as $w ) {
			$w = mb_strtolower( trim( preg_replace( "/[^\\p{L}\\p{N}'\\- ]/u", '', sanitize_text_field( $w ) ) ), 'UTF-8' );
			if ( '' !== $w && mb_strlen( $w ) <= 30 ) {
				$words[ $w ] = $w;
			}
		}
		set_theme_mod( 'names_block', implode( ', ', array_slice( array_values( $words ), 0, 500 ) ) );
	}
	if ( function_exists( 'ridgeroad_flush_cache' ) ) {
		ridgeroad_flush_cache();
	}
	delete_transient( 'ridgeroad_wx_v1' );
	delete_transient( 'marquee_rf_show' );
	return $new;
}

/*
 * Show settings (hours, radio, tips, switches… everything under Appearance → Customize →
 * the show section) live in one Marquee option instead of per-theme "theme mods", so
 * they stay put when a show switches themes. The first time, they are copied from the
 * festive theme (or the active theme).
 */
add_action( 'after_setup_theme', function () {
	if ( ! function_exists( 'ridgeroad_defaults' ) ) {
		return;
	}
	$keys = array_merge( array_keys( ridgeroad_defaults() ), marquee_theme_keys(), array( 'address', 'city', 'zip', 'custom_logo' ) );
	$keys = array_unique( $keys );
	if ( false === get_option( 'marquee_mods' ) ) {
		$src  = get_option( 'theme_mods_ridgeroad' );
		$src  = is_array( $src ) ? $src : (array) get_theme_mods();
		$seed = array();
		foreach ( $keys as $k ) {
			if ( array_key_exists( $k, $src ) ) {
				$seed[ $k ] = $src[ $k ];
			}
		}
		add_option( 'marquee_mods', $seed, '', true );
	}
	foreach ( $keys as $k ) {
		add_filter( 'theme_mod_' . $k, function ( $v ) use ( $k ) {
			$m = get_option( 'marquee_mods', array() );
			return ( is_array( $m ) && array_key_exists( $k, $m ) ) ? $m[ $k ] : $v;
		}, 5 );
		add_filter( 'pre_set_theme_mod_' . $k, function ( $v ) use ( $k ) {
			$m       = (array) get_option( 'marquee_mods', array() );
			$m[ $k ] = $v;
			update_option( 'marquee_mods', $m, true );
			return $v;
		}, 5 );
	}
}, 20 );

/** Screens for the names script: up to 4 rows of name / FPP address / overlay model. */
/** Themed sequences from the settings form: only rows with a name and an FPP playlist. */
function marquee_clean_themes( $rows ) {
	$out  = array();
	$seen = array();
	foreach ( array_slice( $rows, 0, 6 ) as $r ) {
		if ( ! is_array( $r ) ) {
			continue;
		}
		$name = mb_substr( trim( sanitize_text_field( (string) ( $r['name'] ?? '' ) ) ), 0, 30 );
		$pl   = mb_substr( trim( sanitize_text_field( (string) ( $r['playlist'] ?? '' ) ) ), 0, 80 );
		$slug = sanitize_title( $name );
		if ( '' === $name || '' === $pl || '' === $slug || isset( $seen[ $slug ] ) ) {
			continue;
		}
		$seen[ $slug ] = 1;
		$img           = absint( $r['img'] ?? 0 );
		$start         = (float) ( $r['start'] ?? 0 );
		$slot          = (float) ( $r['slot'] ?? 0 );
		$out[]         = array(
			'name'     => $name,
			'playlist' => $pl,
			'img'      => ( $img && wp_attachment_is_image( $img ) ) ? $img : 0,
			'start'    => $start > 0 ? min( 60, round( $start, 2 ) ) : 4,
			'slot'     => $slot >= 2.5 ? min( 10, round( $slot, 2 ) ) : 3.75,
			'look'     => ( function_exists( 'marquee_theme_looks' ) && isset( marquee_theme_looks()[ (string) ( $r['look'] ?? '' ) ] ) ) ? (string) $r['look'] : '',
		);
	}
	return $out;
}

function marquee_clean_screens( $rows ) {
	$out = array();
	foreach ( array_slice( $rows, 0, 4 ) as $r ) {
		if ( ! is_array( $r ) ) {
			continue;
		}
		$host  = trim( preg_replace( '#[^A-Za-z0-9.:/_-]#', '', (string) ( $r['fpp'] ?? '' ) ) );
		$model = mb_substr( sanitize_text_field( (string) ( $r['model'] ?? '' ) ), 0, 60 );
		if ( '' === $host && '' !== $model ) {
			$host = '127.0.0.1'; // a screen picked with no address: the FPP running the script (it used to be dropped without a word)
		}
		if ( '' === $host || '' === $model ) {
			continue;
		}
		$pick  = function ( $k, $ok ) use ( $r ) {
			$v = sanitize_key( (string) ( $r[ $k ] ?? '' ) );
			return in_array( $v, $ok, true ) ? $v : $ok[0];
		};
		$out[] = array(
			'name'  => mb_substr( sanitize_text_field( (string) ( $r['name'] ?? '' ) ), 0, 30 ),
			'fpp'   => mb_substr( $host, 0, 80 ),
			'model' => $model,
			'style' => $pick( 'style', array( 'auto', 'still', 'scroll' ) ),
			'size'  => $pick( 'size', array( 'auto', 's', 'm', 'l', 'xl', 'custom' ) ),
			'px'    => max( 0, min( 400, (int) ( $r['px'] ?? 0 ) ) ),
			'scale' => in_array( (int) ( $r['scale'] ?? 100 ), array( 60, 80, 100, 125, 150, 200 ), true ) ? (int) $r['scale'] : 100,
			'speed' => $pick( 'speed', array( 'normal', 'slow', 'fast' ) ),
			'bg'    => $pick( 'bg', array( 'show', 'black' ) ),
			'pics'  => $pick( 'pics', array( 'on', 'off' ) ),
		);
	}
	return $out;
}


/* How names go up: in a names break between songs, or during songs on a spare screen.
   The FPP script reads this on every check-in, so switching needs no new settings file. */
function marquee_names_live() {
	return 'live' === marquee_get()['names_mode'];
}
add_filter( 'ridgeroad_names_live', 'marquee_names_live' );
add_filter( 'ridgeroad_names_pull_data', function ( $data ) {
	$s                     = marquee_get();
	$data['mode']          = 'live' === $s['names_mode'] ? 'live' : 'break';
	$data['live_show_for'] = (float) $s['live_show_for'];
	$data['config']        = marquee_fpp_config();   // script 3.7+: screens and timing come from here, not the settings file
	return $data;
}, 5 );

/**
 * The playlists names may go up during: the ticked ones plus any typed (comma separated). Empty = any playlist.
 */
function marquee_clean_playlist_list( $ticked, $typed ) {
	$out = array();
	foreach ( array_merge( (array) $ticked, explode( ',', (string) $typed ) ) as $p ) {
		$p = trim( mb_substr( sanitize_text_field( (string) $p ), 0, 80 ) );
		if ( '' !== $p && ! in_array( mb_strtolower( $p ), array_map( 'mb_strtolower', $out ), true ) ) {
			$out[] = $p;
		}
	}
	return array_slice( $out, 0, 20 );
}

/** What the FPP names script needs from Settings (the screens and the names break timing). No keys. */
function marquee_fpp_config() {
	$s       = marquee_get();
	$screens = array();
	foreach ( (array) $s['fpp_screens'] as $r ) {
		if ( ! empty( $r['fpp'] ) && ! empty( $r['model'] ) ) {
			$screens[] = array(
				'name'  => $r['name'] ? $r['name'] : 'screen ' . ( count( $screens ) + 1 ),
				'fpp'   => ( 0 === strpos( $r['fpp'], 'http' ) ? $r['fpp'] : 'http://' . $r['fpp'] ),
				'model' => $r['model'],
				'style' => $r['style'] ?? 'auto',   // how the text goes up: auto, still, scroll (script 3.8+)
				'size'  => $r['size'] ?? 'auto',    // auto, s, m, l, xl, custom
				'px'    => (int) ( $r['px'] ?? 0 ),  // custom: the font size (about how many pixels tall the letters are)
				'scale' => (int) ( $r['scale'] ?? 100 ), // Bigger or smaller: percent of the size picked (script 3.17+)
				'speed' => $r['speed'] ?? 'normal', // scrolling speed: slow, normal, fast
				'bg'    => $r['bg'] ?? 'show',      // behind the name: show (the sequence shows around it) or black (script 3.18.10+)
				'pics'  => $r['pics'] ?? 'on',      // the kids' little pictures with their names on this screen (script 3.18.14+)
			);
		}
	}
	return array(
		'break_playlist' => $s['fpp_playlist'] ? $s['fpp_playlist'] : 'Names in Lights',
		'screens'        => $screens,
		'talk_effect'    => (string) $s['voice_effect'],
		'names_start'    => (float) $s['names_start'],
		'slot'           => (float) $s['names_slot'],
		'show_for'       => max( 2.0, round( (float) $s['names_slot'] - 0.6, 2 ) ),
		'only_playlists' => array_values( (array) $s['names_playlists'] ), // script 3.9+: empty = any playlist
		// script 3.10+: make a simple names break when there's none (only once names are switched on)
		'simple_break'   => ! empty( $s['names_simple'] ) && ( ! function_exists( 'marquee_theme_get' ) || marquee_theme_get( 'names_on' ) ),
		'break_own'      => ! empty( $s['break_own'] ), // script 3.10+: leave the playlists' audio alone, use these timings
		'per_break'      => max( 1, min( 6, (int) $s['names_per_break'] ) ), // script 3.11+: fewer names, each up longer
		'every'          => max( 1, min( 6, (int) $s['names_every'] ) ),     // script 3.12+: a names break after every this many songs
		'repeat_names'   => ! isset( $s['names_repeat'] ) || ! empty( $s['names_repeat'] ), // script 3.17.3+: false = each name goes up once
		'mix_names'      => ! empty( $s['voice_mix'] ), // script 3.18+: the names mixed into the break's music file (phone audio apps play it)
		'voice_volume'   => max( -60, min( 30, (int) ( $s['voice_volume'] ?? 0 ) ) ), // script 3.18.2+: the spoken names louder or quieter
		// script 3.18.4+: the show stops for the night with names waiting: one last names break for them
		'end_break'      => ! isset( $s['names_end'] ) || ! empty( $s['names_end'] ),
		'show_end'       => marquee_show_end(),
		// script 3.18.7+: tonight is canceled (Show Control / the Show Manager): stop the show on the FPP
		'cancel_stop'    => ! isset( $s['cancel_stop'] ) || ! empty( $s['cancel_stop'] ),
		'canceled'       => function_exists( 'ridgeroad_is_canceled' ) && ridgeroad_is_canceled(),
		// script 3.18.11+: skip this sequence (a "send your name" ad) when names are waiting or just went up
		'promo'          => (string) ( $s['promo_seq'] ?? '' ),
	) + marquee_own_window();
}

/** When tonight's show closes (Show Hours), as a timestamp: the closing nearest now (a night that ran past midnight counts). 0 = not known. */
function marquee_show_end() {
	if ( ! function_exists( 'ridgeroad_night' ) || ! function_exists( 'ridgeroad_tz' ) ) {
		return 0;
	}
	$now   = time();
	$today = new DateTimeImmutable( 'today', ridgeroad_tz() );
	$best  = 0;
	foreach ( array( '-1 day', 'today', '+1 day' ) as $d ) {
		$n = ridgeroad_night( 'today' === $d ? $today : $today->modify( $d ) );
		$e = $n['end']->getTimestamp();
		if ( ! $best || abs( $e - $now ) < abs( $best - $now ) ) {
			$best = $e;
		}
	}
	return $best;
}

/**
 * Own names break audio: when the intro talking ends and when the announcer starts again (script 3.15+).
 * Sent only when both are set here, so times typed on the FPP's Marquee page (older setups) still count.
 */
function marquee_own_window() {
	$s = marquee_get();
	$a = (float) ( $s['own_start'] ?? 0 );
	$b = (float) ( $s['own_end'] ?? 0 );
	return ( ! empty( $s['break_own'] ) && $a > 0 && $b >= $a + 2.5 ) ? array( 'own_start' => $a, 'own_end' => $b ) : array();
}

/** Song covers from Settings: key => attachment ID (an image) or -1 (no cover); 0 = automatic, not stored. */
function marquee_clean_covers( $in ) {
	$out = array();
	foreach ( array_slice( $in, 0, 300, true ) as $k => $v ) {
		$k = sanitize_title( (string) $k );
		$v = (int) $v;
		if ( '' === $k || 0 === $v ) {
			continue;
		}
		if ( $v > 0 && ! wp_attachment_is_image( $v ) ) {
			continue;
		}
		$out[ $k ] = $v > 0 ? $v : -1;
	}
	return $out;
}

/** The connection code for the Marquee FPP plugin: your website address and private key in one line. */
function marquee_fpp_code() {
	$key = function_exists( 'ridgeroad_names_key' ) ? ridgeroad_names_key() : '';
	return 'MQ1-' . rtrim( strtr( base64_encode( wp_json_encode( array( 'site' => home_url( '/' ), 'key' => $key ) ) ), '+/', '-_' ), '=' );
}

/**
 * The messages kids pick from, as typed in Settings: up to 6, each with NAME where the name goes.
 * Empty (or exactly the standard four) = the standard messages.
 */
function marquee_clean_msgs( $raw ) {
	$out = array();
	foreach ( array_slice( (array) $raw, 0, 6 ) as $m ) {
		$m = trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( (string) $m ) ) );
		$m = preg_replace( '/[^\p{L}\p{N}\p{P}\p{Zs}+=~^$]/u', '', $m );        // no emoji: the screens can't draw them
		$m = preg_replace( '/\[\s*name\s*\]|\{\s*name\s*\}/iu', 'NAME', $m );            // [name] or {name} mean NAME
		if ( false === strpos( $m, 'NAME' ) ) {
			$m = preg_replace( '/\bname\b/iu', 'NAME', $m, 1 );                        // "Merry Christmas, Name!"
		}
		$k = strpos( $m, 'NAME' );
		if ( false !== $k ) {
			$m = substr( $m, 0, $k + 4 ) . str_replace( 'NAME', '', substr( $m, $k + 4 ) );  // the name goes in once
		}
		$m = trim( preg_replace( '/\s+/u', ' ', $m ) );
		if ( '' === trim( str_replace( 'NAME', '', $m ), " \t,.!?-" ) ) {
			continue;                                                             // empty, or just NAME
		}
		if ( false === strpos( $m, 'NAME' ) ) {
			$m = rtrim( mb_substr( $m, 0, 27 ), ' ,!.' ) . ', NAME!';             // forgot NAME: it goes at the end
		} elseif ( mb_strlen( $m ) > 34 ) {
			continue;                                                             // too long for the screens (the box stops at 34)
		}
		$out[] = $m;
	}
	$out = array_values( array_unique( $out ) );
	return function_exists( 'ridgeroad_name_greetings_std' ) && array_values( ridgeroad_name_greetings_std() ) === $out ? array() : $out;
}

/* Your own messages replace the standard ones on the names form. */
add_filter( 'ridgeroad_name_greetings', function ( $std ) {
	$own = (array) marquee_get( 'name_msgs' );
	if ( ! $own ) {
		return $std;
	}
	$out = array();
	foreach ( array_values( $own ) as $i => $m ) {
		$out[ 'm' . ( $i + 1 ) ] = $m;
	}
	return $out;
} );

/** The waits a show can pick, in hours, for "Then they wait" (names from one phone). */
function marquee_wait_choices() {
	return array( 1, 2, 3, 4, 6, 8, 12, 24 );
}
function marquee_wait_hours( $v ) {
	$v = (int) $v;
	return in_array( $v, marquee_wait_choices(), true ) ? $v : 1;
}

/* Names one phone can send, and how many hours it then waits (Names in Lights, and the Show Manager). */
add_filter( 'ridgeroad_names_per_phone', function () {
	return max( 1, min( 5, (int) ( marquee_get()['names_per_phone'] ?? 3 ) ) );
} );
add_filter( 'ridgeroad_names_wait_hours', function () {
	return marquee_wait_hours( marquee_get()['names_wait'] ?? 1 );
} );

/* "Names break after every", names per phone and the wait in Show Control and the Show Manager, so they can change during a busy night. */
add_filter( 'ridgeroad_ctl_switches', function ( $sw ) {
	$m                     = marquee_get();
	$sw['names_every']     = (string) max( 1, min( 6, (int) ( $m['names_every'] ?? 1 ) ) );
	$sw['names_per_phone'] = (string) max( 1, min( 5, (int) ( $m['names_per_phone'] ?? 3 ) ) );
	$sw['names_wait']      = (string) marquee_wait_hours( $m['names_wait'] ?? 1 );
	return $sw;
} );
add_filter( 'ridgeroad_ctl_set', function ( $done, $k, $on, $v = '' ) {
	if ( ! in_array( $k, array( 'names_every', 'names_per_phone', 'names_wait' ), true ) ) {
		return $done;
	}
	$s = get_option( 'marquee', array() );
	if ( 'names_every' === $k ) {
		$s['names_every'] = max( 1, min( 6, (int) $v ) );
	} elseif ( 'names_per_phone' === $k ) {
		$s['names_per_phone'] = max( 1, min( 5, (int) $v ) );
	} else {
		$s['names_wait'] = marquee_wait_hours( $v );
	}
	update_option( 'marquee', $s, false );
	return true;
}, 10, 4 );

/** Sponsors (Home page → Sponsors): the list, the title, the thank-you line and the "Get in touch" link. */
/**
 * A new show address saved before Find finished (or without clicking it): look the address up here so
 * the pin, time zone and radar follow it. Skipped when the owner typed their own pin.
 */
function marquee_save_locate( $in, $cur ) {
	if ( ! isset( $in['address'] ) || ! function_exists( 'marquee_lookup' ) ) {
		return $in;
	}
	$addr = trim( sanitize_text_field( wp_unslash( $in['address'] ) ) );
	$same = function ( $k ) use ( $in, $cur ) {
		return ! isset( $in[ $k ] ) || abs( (float) $in[ $k ] - (float) $cur[ $k ] ) < 0.000001;
	};
	$empty = '' === trim( (string) ( isset( $in['lat'] ) ? $in['lat'] : $cur['lat'] ) );
	if ( '' === $addr || ( ! $empty && ( $addr === trim( (string) $cur['address'] ) || ! $same( 'lat' ) || ! $same( 'lon' ) ) ) ) {
		return $in;
	}
	$r = marquee_lookup( $addr );
	if ( is_wp_error( $r ) || '' === $r['lat'] ) {
		return $in;
	}
	$in['lat'] = (string) $r['lat'];
	$in['lon'] = (string) $r['lon'];
	foreach ( array( 'tz' => 'tz', 'office' => 'nws_office', 'radar' => 'radar_station', 'city' => 'city', 'region' => 'region', 'zip' => 'zip', 'country' => 'country' ) as $from => $to ) {
		if ( '' !== (string) $r[ $from ] ) {
			$in[ $to ] = $r[ $from ];
		}
	}
	return $in;
}

function marquee_save_sponsors( $in ) {
	$col = function ( $k ) use ( $in ) {
		return isset( $in[ $k ] ) ? array_values( (array) wp_unslash( $in[ $k ] ) ) : array();
	};
	$logo = $col( 'sp_logo' );
	$name = $col( 'sp_name' );
	$url  = $col( 'sp_url' );
	$line = $col( 'sp_line' );
	$rows = array();
	$n    = max( count( $logo ), count( $name ) );
	for ( $i = 0; $i < $n && count( $rows ) < 24; $i++ ) {
		$id = absint( isset( $logo[ $i ] ) ? strtok( (string) $logo[ $i ], ',' ) : 0 );
		$id = $id && wp_attachment_is_image( $id ) ? $id : 0;
		$nm = mb_substr( sanitize_text_field( (string) ( $name[ $i ] ?? '' ) ), 0, 60 );
		if ( ! $id && '' === $nm ) {
			continue; // an empty row
		}
		$u = trim( sanitize_text_field( (string) ( $url[ $i ] ?? '' ) ) );
		if ( '' !== $u && ! preg_match( '#^https?://#i', $u ) ) {
			$u = 'https://' . ltrim( $u, '/' );
		}
		$rows[] = array(
			'logo' => $id,
			'name' => $nm,
			'url'  => '' !== $u ? esc_url_raw( $u ) : '',
			'line' => mb_substr( sanitize_text_field( (string) ( $line[ $i ] ?? '' ) ), 0, 90 ),
		);
	}
	set_theme_mod( 'sponsors', $rows );
	if ( isset( $in['sp_title'] ) ) {
		$t = mb_substr( sanitize_text_field( wp_unslash( $in['sp_title'] ) ), 0, 60 );
		if ( '' === $t || marquee_is_std_words( 'sp_title', $t ) ) {
			marquee_unset_mod( 'sp_title' ); // back to the standard title (in the visitor's language)
		} else {
			set_theme_mod( 'sp_title', $t );
		}
	}
	if ( isset( $in['sp_intro'] ) ) {
		set_theme_mod( 'sp_intro', mb_substr( sanitize_text_field( wp_unslash( $in['sp_intro'] ) ), 0, 160 ) );
	}
	if ( ! empty( $in['sp_sent'] ) && ! empty( $in['sp_req_clear'] ) ) {
		delete_option( 'marquee_sp_requests' );
	}
	if ( isset( $in['sp_size'] ) ) {
		set_theme_mod( 'sp_size', 'large' === $in['sp_size'] ? 'large' : 'normal' );
	}
	if ( isset( $in['sp_color'] ) ) {
		set_theme_mod( 'sp_color', in_array( $in['sp_color'], array( 'green', 'red', 'blue' ), true ) ? $in['sp_color'] : 'green' );
	}
	if ( isset( $in['sp_ask'] ) ) {
		set_theme_mod( 'sp_ask', mb_substr( sanitize_text_field( wp_unslash( $in['sp_ask'] ) ), 0, 200 ) );
	}
}

/** Show Facts: the photo, words, part switches, fact cards and past fan favorites. */
/** Are these the standard words for this setting (in English or the admin's language)? Those aren't saved, so they follow each visitor's language. */
function marquee_is_std_words( $key, $v ) {
	$d  = function_exists( 'ridgeroad_defaults' ) ? ridgeroad_defaults() : array();
	$en = function_exists( 'ridgeroad_defaults_en' ) ? ridgeroad_defaults_en() : array();
	return ( isset( $d[ $key ] ) && $v === $d[ $key ] ) || ( isset( $en[ $key ] ) && $v === $en[ $key ] );
}

function marquee_save_facts( $in ) {
	$col = function ( $k ) use ( $in ) {
		return isset( $in[ $k ] ) ? array_values( (array) wp_unslash( $in[ $k ] ) ) : array();
	};
	$t = isset( $in['facts_title'] ) ? mb_substr( sanitize_text_field( wp_unslash( $in['facts_title'] ) ), 0, 40 ) : '';
	if ( '' === $t || marquee_is_std_words( 'facts_title', $t ) ) {
		marquee_unset_mod( 'facts_title' ); // back to the standard title (in the visitor's language)
	} else {
		set_theme_mod( 'facts_title', $t );
	}
	set_theme_mod( 'facts_tagline', mb_substr( sanitize_text_field( wp_unslash( $in['facts_tagline'] ?? '' ) ), 0, 70 ) );
	set_theme_mod( 'facts_line', mb_substr( sanitize_text_field( wp_unslash( $in['facts_line'] ?? '' ) ), 0, 120 ) );
	$photo = absint( strtok( (string) ( $in['facts_photo'] ?? '' ), ',' ) );
	set_theme_mod( 'facts_photo', $photo && wp_attachment_is_image( $photo ) ? $photo : 0 );
	set_theme_mod( 'facts_style', isset( $in['facts_style'] ) && 'boxes' === $in['facts_style'] ? 'boxes' : 'photo' );
	foreach ( array( 'facts_hero', 'facts_did', 'facts_fav' ) as $k ) {
		set_theme_mod( $k, empty( $in[ $k ] ) ? 0 : 1 );
	}
	$icons = function_exists( 'ridgeroad_fact_icons' ) ? ridgeroad_fact_icons() : array( 'star' => '' );
	$ic    = $col( 'fc_icon' );
	$big   = $col( 'fc_big' );
	$txt   = $col( 'fc_text' );
	$langs = array();
	foreach ( function_exists( 'ridgeroad_lang_extra' ) ? ridgeroad_lang_extra() : array() as $c ) {
		$langs[ $c ] = array( $col( 'fc_big_' . $c ), $col( 'fc_text_' . $c ) );
	}
	$rows  = array();
	for ( $i = 0, $n = max( count( $big ), count( $txt ) ); $i < $n && count( $rows ) < 16; $i++ ) {
		$b = mb_substr( sanitize_text_field( (string) ( $big[ $i ] ?? '' ) ), 0, 24 );
		$x = mb_substr( sanitize_text_field( (string) ( $txt[ $i ] ?? '' ) ), 0, 140 );
		if ( '' === $b && '' === $x ) {
			continue;
		}
		$row = array( 'icon' => isset( $icons[ $ic[ $i ] ?? '' ] ) ? $ic[ $i ] : 'star', 'big' => $b, 'text' => $x );
		foreach ( $langs as $c => $cols ) { // the same card in the other languages
			$lb = mb_substr( sanitize_text_field( (string) ( $cols[0][ $i ] ?? '' ) ), 0, 24 );
			$lt = mb_substr( sanitize_text_field( (string) ( $cols[1][ $i ] ?? '' ) ), 0, 140 );
			if ( '' !== $lb || '' !== $lt ) {
				$row[ 'big_' . $c ]  = $lb;
				$row[ 'text_' . $c ] = $lt;
			}
		}
		$rows[] = $row;
	}
	set_theme_mod( 'facts', $rows );
	$yrs  = $col( 'fp_year' );
	$sngs = $col( 'fp_songs' );
	$past = array();
	foreach ( $yrs as $i => $y ) {
		$y = (int) $y;
		$l = array_slice( array_values( array_filter( array_map( function ( $s ) {
			return mb_substr( sanitize_text_field( $s ), 0, 80 );
		}, preg_split( '/\R/', (string) ( $sngs[ $i ] ?? '' ) ) ) ) ), 0, 5 );
		if ( $y >= 1990 && $y <= 2100 && $l ) {
			$past[ $y ] = array( 'year' => $y, 'songs' => $l );
		}
	}
	krsort( $past );
	set_theme_mod( 'fav_past', array_values( $past ) );
}


/* One time: a "Headlights" tip still using the light bulb gets the new headlights-off icon. */
add_action( 'admin_init', function () {
	if ( get_option( 'marquee_mig_headlight' ) || ! function_exists( 'ridgeroad_mod' ) ) {
		return;
	}
	update_option( 'marquee_mig_headlight', 1, false );
	for ( $i = 1; $i <= 4; $i++ ) {
		if ( 'bulb' === get_theme_mod( "tip{$i}_icon" ) && false !== stripos( (string) ridgeroad_mod( "tip{$i}_title" ), 'headlight' ) ) {
			set_theme_mod( "tip{$i}_icon", 'headlight' );
		}
	}
} );
