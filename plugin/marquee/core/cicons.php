<?php
/**
 * Full-color illustrated icons (matching the mockup's glowing gold / red / green icons).
 * Falls back to the line icons in icons.php for names not drawn here.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ridgeroad_cicon( $name, $class = '' ) {
	static $n = 0;
	$n++;
	$g = 'rrg' . $n; // unique gradient id prefix per icon.

	$gold = '<linearGradient id="' . $g . 'go" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff4b0"/><stop offset=".45" stop-color="#ffcc33"/><stop offset="1" stop-color="#d4860f"/></linearGradient>';
	$red  = '<linearGradient id="' . $g . 're" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ff6a5a"/><stop offset=".5" stop-color="#e5121e"/><stop offset="1" stop-color="#9a0710"/></linearGradient>';
	$grn  = '<linearGradient id="' . $g . 'gr" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#5fe36d"/><stop offset=".5" stop-color="#1f9e35"/><stop offset="1" stop-color="#0d5e1e"/></linearGradient>';
	$G = 'url(#' . $g . 'go)';
	$R = 'url(#' . $g . 're)';
	$N = 'url(#' . $g . 'gr)';
	$dark = '#2a0a04';

	// LED panel: a grid of colored dots; arch: a rainbow of bulbs.
	$mx = '';
	$mc = array( '#ff3b30', '#ffd23c', '#3cff6a', '#4aa8ff', '#ff5ad1', '#ffffff' );
	for ( $r = 0; $r < 5; $r++ ) {
		for ( $c = 0; $c < 7; $c++ ) {
			$mx .= '<circle cx="' . ( 13 + $c * 6.3 ) . '" cy="' . ( 20 + $r * 6 ) . '" r="2" fill="' . $mc[ ( $r + $c ) % 6 ] . '"/>';
		}
	}
	$ar = '';
	for ( $k = 0; $k <= 10; $k++ ) {
		$a   = M_PI - $k * M_PI / 10;
		$ar .= '<circle cx="' . round( 32 + 27 * cos( $a ), 1 ) . '" cy="' . round( 56 - 27 * sin( $a ), 1 ) . '" r="4.4" fill="' . $mc[ $k % 4 ] . '"/>';
	}

	$icons = array(
		'radio'  => $gold . '<line x1="22" y1="21" x2="44" y2="7" stroke="' . $G . '" stroke-width="3.2" stroke-linecap="round"/><circle cx="44" cy="7" r="3" fill="' . $G . '"/>'
			. '<rect x="6" y="20" width="52" height="36" rx="7" fill="' . $G . '" stroke="#7a4a05" stroke-width="1.2"/>'
			. '<rect x="12" y="25" width="40" height="7" rx="2" fill="' . $dark . '"/><rect x="15" y="27" width="22" height="3" rx="1" fill="#ffcc33" opacity=".7"/>'
			. '<circle cx="21" cy="44" r="8" fill="' . $dark . '"/><circle cx="21" cy="44" r="4.5" fill="none" stroke="#ffcc33" stroke-width="1.8"/><circle cx="21" cy="44" r="1.6" fill="#ffcc33"/>'
			. '<circle cx="43" cy="44" r="8" fill="' . $dark . '"/><circle cx="43" cy="44" r="4.5" fill="none" stroke="#ffcc33" stroke-width="1.8"/><circle cx="43" cy="44" r="1.6" fill="#ffcc33"/>',
		'headphones' => $gold . '<path d="M10 38V31a22 22 0 0 1 44 0v7" fill="none" stroke="' . $G . '" stroke-width="5" stroke-linecap="round"/>'
			. '<rect x="5" y="34" width="14" height="22" rx="5" fill="' . $G . '" stroke="#7a4a05" stroke-width="1.2"/><rect x="45" y="34" width="14" height="22" rx="5" fill="' . $G . '" stroke="#7a4a05" stroke-width="1.2"/>'
			. '<rect x="9" y="39" width="6" height="12" rx="2.5" fill="' . $dark . '"/><rect x="49" y="39" width="6" height="12" rx="2.5" fill="' . $dark . '"/>',
		'clock'  => $gold . '<circle cx="32" cy="32" r="26" fill="' . $G . '"/><circle cx="32" cy="32" r="20.5" fill="' . $dark . '"/>'
			. '<path d="M32 18v15l10 6" fill="none" stroke="' . $G . '" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/><circle cx="32" cy="33" r="2.6" fill="#ffcc33"/>',
		'music'  => '<path d="M24 46V14l28-6v32" fill="none" stroke="#ff3b30" stroke-width="5" stroke-linejoin="round"/>'
			. '<path d="M24 46V14l28-6v32" fill="none" stroke="#ffe0d6" stroke-width="1.6" stroke-linejoin="round"/>'
			. '<ellipse cx="17" cy="47" rx="8.5" ry="6.5" fill="#ff3b30"/><ellipse cx="17" cy="47" rx="4" ry="2.6" fill="#ffd8cc"/>'
			. '<ellipse cx="45" cy="41" rx="8.5" ry="6.5" fill="#ff3b30"/><ellipse cx="45" cy="41" rx="4" ry="2.6" fill="#ffd8cc"/>',
		'car'    => $red . '<path d="M6 40c0-4 2-6 6-7l6-11c1-2 3-3 5-3h18c2 0 4 1 5 3l6 11c4 1 6 3 6 7v7c0 2-1 3-3 3H9c-2 0-3-1-3-3z" fill="' . $R . '"/>'
			. '<path d="M20 23h10v10H15zM34 23h10l5 10H34z" fill="#bfe6ff"/><path d="M20 23h10v4H18z" fill="#fff" opacity=".5"/>'
			. '<rect x="8" y="38" width="7" height="4" rx="2" fill="#ffe680"/><rect x="49" y="38" width="7" height="4" rx="2" fill="#ffe680"/>'
			. '<circle cx="18" cy="50" r="6" fill="#1a1a1a"/><circle cx="18" cy="50" r="2.4" fill="#aaa"/><circle cx="46" cy="50" r="6" fill="#1a1a1a"/><circle cx="46" cy="50" r="2.4" fill="#aaa"/>',
		'bulb'   => '<radialGradient id="' . $g . 'bu" cx=".45" cy=".4" r=".6"><stop offset="0" stop-color="#ffffff"/><stop offset=".35" stop-color="#fff59a"/><stop offset="1" stop-color="#ffbf1f"/></radialGradient>'
			. '<path d="M32 4C21 4 13 12 13 23c0 7 4 12 8 16 2 2 3 4 3 7h16c0-3 1-5 3-7 4-4 8-9 8-16C51 12 43 4 32 4z" fill="url(#' . $g . 'bu)"/>'
			. '<path d="M27 30l5 6 5-6M32 36v10" fill="none" stroke="#e08a00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>'
			. '<rect x="23" y="47" width="18" height="5" rx="2" fill="#c9c9c9"/><rect x="24" y="52" width="16" height="4" rx="2" fill="#a8a8a8"/><path d="M27 56h10l-2 4h-6z" fill="#8a8a8a"/>',
		'home'   => $red . '<linearGradient id="' . $g . 'wl" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff6e0"/><stop offset="1" stop-color="#d8c29a"/></linearGradient>'
			. '<rect x="12" y="28" width="40" height="28" fill="url(#' . $g . 'wl)"/>'
			. '<path d="M32 5L3 31h8L32 13l21 18h8z" fill="' . $R . '"/><path d="M32 5L3 31h4L32 9l25 22h4z" fill="#ffb3a8" opacity=".35"/>'
			. '<rect x="43" y="9" width="7" height="13" fill="' . $R . '"/><rect x="42" y="7" width="9" height="3" rx="1" fill="#fff"/>'
			. '<rect x="27" y="40" width="10" height="16" rx="1.5" fill="#1f8a3a"/><circle cx="34.5" cy="48.5" r="1.1" fill="#ffd45c"/>'
			. '<rect x="15" y="35" width="8" height="8" rx="1" fill="#ffd84a"/><rect x="41" y="35" width="8" height="8" rx="1" fill="#ffd84a"/>'
			. '<path d="M19 35v8M15 39h8M45 35v8M41 39h8" stroke="#b07a12" stroke-width="1"/>'
			. '<path d="M12 31c3 2 5 2 8 0s5-2 8 0 5 2 8 0 5-2 8 0 5 2 8 0" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/>',
		'headlight' => '<radialGradient id="' . $g . 'hl" cx=".4" cy=".4" r=".7"><stop offset="0" stop-color="#ffffff"/><stop offset=".45" stop-color="#fff59a"/><stop offset="1" stop-color="#ffbf1f"/></radialGradient>'
			. '<path d="M30 14c-12 0-20 8-20 18s8 18 20 18h4c2 0 3-1 3-3V17c0-2-1-3-3-3z" fill="url(#' . $g . 'hl)" stroke="#b07a12" stroke-width="2"/>'
			. '<g stroke="#ffd84a" stroke-width="4.2" stroke-linecap="round"><path d="M42 19h14"/><path d="M42 27h14"/><path d="M42 36h14"/><path d="M42 45h14"/></g>'
			. '<path d="M8 56L56 8" stroke="#e5121e" stroke-width="6" stroke-linecap="round"/><path d="M8 56L56 8" stroke="#ff8a80" stroke-width="2" stroke-linecap="round" opacity=".6"/>',
		'camera' => '<linearGradient id="' . $g . 'bl" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset=".5" stop-color="#c9ccd6"/><stop offset="1" stop-color="#7d8394"/></linearGradient>'
			. '<path d="M8 20h12l4-7h16l4 7h12c2 0 4 2 4 4v26c0 2-2 4-4 4H8c-2 0-4-2-4-4V24c0-2 2-4 4-4z" fill="url(#' . $g . 'bl)"/>'
			. '<path d="M24 13h16l3 5H21z" fill="#ffffff" opacity=".45"/>'
			. '<circle cx="32" cy="36" r="13" fill="#141414"/><circle cx="32" cy="36" r="10" fill="none" stroke="#ffcc33" stroke-width="2.6"/><circle cx="32" cy="36" r="6" fill="#26324a"/><circle cx="29" cy="33" r="2.6" fill="#fff" opacity=".8"/>'
			. '<rect x="47" y="24" width="7" height="4" rx="1" fill="#ffd45c"/>',
		'tree'   => $grn . $gold . '<path d="M32 8L14 32h8L10 48h44L42 32h8z" fill="' . $N . '"/><rect x="28" y="48" width="8" height="8" fill="#6b3a12"/>'
			. '<path d="M32 2l2.2 4.6 5 .7-3.6 3.5.9 5L32 13.4 27.5 15.8l.9-5-3.6-3.5 5-.7z" fill="' . $G . '"/>'
			. '<circle cx="26" cy="30" r="2.2" fill="#ff3b30"/><circle cx="37" cy="27" r="2.2" fill="#ffd23c"/><circle cx="22" cy="43" r="2.2" fill="#4aa8ff"/><circle cx="33" cy="40" r="2.2" fill="#ff3b30"/><circle cx="43" cy="44" r="2.2" fill="#ffd23c"/>',
		'heart'  => $red . '<path d="M32 56S6 41 6 22C6 13 13 7 21 7c5 0 9 3 11 7 2-4 6-7 11-7 8 0 15 6 15 15 0 19-26 34-26 34z" fill="' . $R . '"/>'
			. '<path d="M15 16c3-4 9-4 11 0" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity=".55"/>',
		'pumpkin' => '<ellipse cx="32" cy="38" rx="25" ry="20" fill="#ff8a1a" stroke="#b85200" stroke-width="1.5"/>'
			. '<path d="M22 20c-5 6-5 30 0 37M42 20c5 6 5 30 0 37M32 18v40" fill="none" stroke="#d96500" stroke-width="2"/>'
			. '<path d="M31 19c0-7 3-11 8-13" fill="none" stroke="#3d7a1a" stroke-width="4.5" stroke-linecap="round"/>'
			. '<path d="M19 33l7-5 3 7zM45 33l-7-5-3 7zM20 43c7 7 17 7 24 0l-4 1-2-3-2 3-2-3-2 3-2-3-2 3-2-3-2 3z" fill="#4a1d00"/>',
		'star'   => $gold . '<path d="M32 4l8 17 18 2.5-13 12.5 3.3 18L32 45l-16.3 9 3.3-18L6 23.5 24 21z" fill="' . $G . '" stroke="#9a5a05" stroke-width="1.2" stroke-linejoin="round"/>',
		'more'   => $gold . '<circle cx="14" cy="32" r="7" fill="' . $G . '"/><circle cx="32" cy="32" r="7" fill="' . $G . '"/><circle cx="50" cy="32" r="7" fill="' . $G . '"/>',
		'gift'   => $red . $gold . '<rect x="8" y="26" width="48" height="30" rx="2" fill="' . $R . '"/><rect x="5" y="18" width="54" height="10" rx="2" fill="' . $R . '"/><rect x="28" y="18" width="8" height="38" fill="' . $G . '"/>'
			. '<path d="M32 18c-6-10-18-10-16-2 1 3 8 3 16 2zm0 0c6-10 18-10 16-2-1 3-8 3-16 2z" fill="' . $G . '"/>',
		'cloud'  => $gold . '<circle cx="42" cy="22" r="11" fill="' . $G . '"/><g stroke="#ffcc33" stroke-width="3" stroke-linecap="round"><path d="M42 3v4M57 10l-3 3M61 22h-4"/></g>'
			. '<path d="M16 52h32a10 10 0 0 0 1-20 14 14 0 0 0-27-3 11 11 0 0 0-6 23z" fill="#fff8e6" stroke="#ffcc33" stroke-width="2.4"/>',
		'pin'    => $red . '<path d="M32 60S12 38 12 24a20 20 0 0 1 40 0c0 14-20 36-20 36z" fill="' . $R . '"/><circle cx="32" cy="24" r="8" fill="#fff4e0"/>',
		'mail'   => $gold . '<rect x="5" y="14" width="54" height="38" rx="5" fill="' . $G . '"/><path d="M7 17l25 19 25-19" fill="none" stroke="#7a4a05" stroke-width="3" stroke-linejoin="round"/>',
		// show equipment
		'projector' => $gold . '<path d="M42 28l20-12v36L42 40z" fill="#fff4b0" opacity=".35"/>'
			. '<rect x="3" y="20" width="42" height="28" rx="6" fill="' . $G . '" stroke="#7a4a05" stroke-width="1.2"/>'
			. '<circle cx="33" cy="34" r="9.5" fill="' . $dark . '"/><circle cx="33" cy="34" r="6" fill="none" stroke="#ffcc33" stroke-width="2"/><circle cx="31" cy="32" r="2" fill="#fff" opacity=".8"/>'
			. '<rect x="9" y="26" width="12" height="3" rx="1.5" fill="' . $dark . '"/><rect x="9" y="32" width="8" height="3" rx="1.5" fill="' . $dark . '"/>'
			. '<rect x="8" y="48" width="6" height="5" rx="1" fill="#7a4a05"/><rect x="34" y="48" width="6" height="5" rx="1" fill="#7a4a05"/>',
		'tv'        => $gold . '<rect x="4" y="8" width="56" height="38" rx="4" fill="' . $G . '" stroke="#7a4a05" stroke-width="1.2"/>'
			. '<rect x="8" y="12" width="48" height="30" rx="2" fill="#0b1f4a"/><path d="M8 42l14-14 9 9 7-6 18 11z" fill="#1f9e35"/><circle cx="44" cy="20" r="4" fill="#fff59a"/>'
			. '<path d="M24 56h16l-3-10H27z" fill="' . $G . '"/><rect x="18" y="55" width="28" height="4" rx="2" fill="' . $G . '"/>',
		'matrix'    => $gold . '<rect x="5" y="12" width="54" height="40" rx="4" fill="#0a0d1c" stroke="' . $G . '" stroke-width="3"/>' . $mx,
		'controller' => $gold . $grn . '<rect x="5" y="12" width="54" height="40" rx="4" fill="' . $N . '" stroke="#0d5e1e" stroke-width="1.2"/>'
			. '<rect x="10" y="6" width="9" height="10" rx="1.5" fill="' . $G . '"/><rect x="23" y="6" width="9" height="10" rx="1.5" fill="' . $G . '"/><rect x="36" y="6" width="9" height="10" rx="1.5" fill="' . $G . '"/>'
			. '<rect x="23" y="24" width="18" height="18" rx="2" fill="#1a1a1a"/><g stroke="#ffcc33" stroke-width="1.6"><path d="M20 28h3M20 33h3M20 38h3M41 28h3M41 33h3M41 38h3"/></g>'
			. '<circle cx="51" cy="20" r="2.4" fill="#ff3b30"/><circle cx="51" cy="27" r="2.4" fill="#3cff6a"/><circle cx="12" cy="45" r="2" fill="#4aa8ff"/>',
		'computer'  => $gold . '<rect x="10" y="10" width="44" height="30" rx="3" fill="' . $G . '" stroke="#7a4a05" stroke-width="1.2"/>'
			. '<rect x="14" y="14" width="36" height="22" rx="1.5" fill="#0a0d1c"/>'
			. '<rect x="17" y="18" width="14" height="3" fill="#ff3b30"/><rect x="25" y="23" width="18" height="3" fill="#3cff6a"/><rect x="18" y="28" width="10" height="3" fill="#4aa8ff"/><rect x="32" y="28" width="12" height="3" fill="#ffd23c"/>'
			. '<path d="M4 46h56l-4 7H8z" fill="' . $G . '" stroke="#7a4a05" stroke-width="1.2"/><rect x="27" y="47" width="10" height="2" rx="1" fill="#7a4a05"/>',
		'power'     => $gold . '<path d="M37 3L12 36h15l-5 25 28-35H35z" fill="' . $G . '" stroke="#9a5a05" stroke-width="1.4" stroke-linejoin="round"/>'
			. '<path d="M33 9L18 31h9" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" opacity=".5"/>',
		'speaker'   => $gold . '<rect x="13" y="4" width="38" height="56" rx="6" fill="' . $G . '" stroke="#7a4a05" stroke-width="1.2"/>'
			. '<circle cx="32" cy="17" r="7" fill="' . $dark . '"/><circle cx="32" cy="17" r="2.5" fill="#ffcc33"/>'
			. '<circle cx="32" cy="40" r="13" fill="' . $dark . '"/><circle cx="32" cy="40" r="8" fill="none" stroke="#ffcc33" stroke-width="2"/><circle cx="32" cy="40" r="3.5" fill="#ffcc33"/>',
		'antenna'   => $red . $gold . '<path d="M32 22L20 60M32 22l12 38M24 46h16M27 36h10" fill="none" stroke="' . $G . '" stroke-width="3.4" stroke-linecap="round"/>'
			. '<circle cx="32" cy="20" r="5" fill="' . $R . '"/>'
			. '<g fill="none" stroke="#ff5a4a" stroke-width="3" stroke-linecap="round"><path d="M22 11a14 14 0 0 0 0 18M42 11a14 14 0 0 1 0 18"/><path d="M15 5a23 23 0 0 0 0 30M49 5a23 23 0 0 1 0 30" opacity=".6"/></g>',
		'pixels'    => '<path d="M2 22c10 14 20 14 30 0s20-14 30 0" fill="none" stroke="#b9c2b9" stroke-width="2"/>'
			. '<g><circle cx="8" cy="30" r="5.5" fill="#ff3b30"/><circle cx="20" cy="36" r="5.5" fill="#ffd23c"/><circle cx="32" cy="22" r="5.5" fill="#3cff6a"/><circle cx="44" cy="10" r="5.5" fill="#4aa8ff"/><circle cx="56" cy="16" r="5.5" fill="#ff5ad1"/></g>'
			. '<path d="M2 44c10 14 20 14 30 0s20-14 30 0" fill="none" stroke="#b9c2b9" stroke-width="2"/>'
			. '<g><circle cx="8" cy="52" r="5.5" fill="#4aa8ff"/><circle cx="20" cy="58" r="5.5" fill="#ff3b30"/><circle cx="32" cy="44" r="5.5" fill="#ffd23c"/><circle cx="44" cy="32" r="5.5" fill="#3cff6a"/><circle cx="56" cy="38" r="5.5" fill="#ff3b30"/></g>'
			. '<g fill="#fff" opacity=".55"><circle cx="6.5" cy="28.5" r="1.6"/><circle cx="30.5" cy="20.5" r="1.6"/><circle cx="54.5" cy="14.5" r="1.6"/><circle cx="30.5" cy="42.5" r="1.6"/></g>',
		'plug'      => $gold . '<path d="M32 44v10c0 4 4 6 8 6h16" fill="none" stroke="#1a1a1a" stroke-width="5" stroke-linecap="round"/>'
			. '<rect x="22" y="4" width="5" height="14" rx="2" fill="#c9c9c9"/><rect x="37" y="4" width="5" height="14" rx="2" fill="#c9c9c9"/>'
			. '<path d="M14 16h36v12c0 10-8 18-18 18s-18-8-18-18z" fill="' . $G . '" stroke="#7a4a05" stroke-width="1.2"/>',
		'snowflake' => '<g stroke="#dff1ff" stroke-width="4" stroke-linecap="round" fill="none"><path d="M32 4v56M8 18l48 28M8 46l48-28"/><path d="M25 9l7 7 7-7M25 55l7-7 7 7M7 27l10-2-3-9M57 37l-10 2 3 9M7 37l10 2-3 9M57 27l-10-2 3-9"/></g>'
			. '<circle cx="32" cy="32" r="5" fill="#9fd6ff"/>',
		'candycane' => '<path d="M38 60V22a10 10 0 0 0-20 0v5" fill="none" stroke="#fff" stroke-width="10" stroke-linecap="round"/>'
			. '<path d="M38 60V22a10 10 0 0 0-20 0v5" fill="none" stroke="#e5121e" stroke-width="10" stroke-dasharray="6 7"/>',
		'arch'      => '<path d="M5 56a27 27 0 0 1 54 0" fill="none" stroke="#b9c2b9" stroke-width="2"/>' . $ar,
		'people'    => $gold . '<circle cx="22" cy="20" r="9" fill="' . $G . '"/><path d="M5 56c0-12 7-20 17-20s17 8 17 20z" fill="' . $G . '"/>'
			. '<circle cx="44" cy="24" r="7.5" fill="#ffd77a"/><path d="M33 56c1-10 5-16 11-16 8 0 14 6 14 16z" fill="#ffd77a"/>',
		'calendar'  => $red . '<rect x="6" y="10" width="52" height="48" rx="5" fill="#fff8e6"/><path d="M6 15a5 5 0 0 1 5-5h42a5 5 0 0 1 5 5v9H6z" fill="' . $R . '"/>'
			. '<rect x="17" y="5" width="5" height="11" rx="2" fill="#7a4a05"/><rect x="42" y="5" width="5" height="11" rx="2" fill="#7a4a05"/>'
			. '<text x="32" y="51" text-anchor="middle" font-family="Arial, sans-serif" font-weight="800" font-size="22" fill="#b3121b">25</text>',
		'wifi'      => $gold . '<g fill="none" stroke="' . $G . '" stroke-width="5.5" stroke-linecap="round"><path d="M6 24a37 37 0 0 1 52 0"/><path d="M14 33a25 25 0 0 1 36 0"/><path d="M22 42a13 13 0 0 1 20 0"/></g><circle cx="32" cy="52" r="5" fill="' . $G . '"/>',
	);

	if ( ! isset( $icons[ $name ] ) ) {
		return ridgeroad_icon( $name, $class );
	}
	$cls = 'rr-icon rr-cicon rr-icon--' . $name . ( $class ? ' ' . $class : '' );
	return '<svg class="' . esc_attr( $cls ) . '" viewBox="0 0 64 64" aria-hidden="true"><defs></defs>' . $icons[ $name ] . '</svg>';
}
