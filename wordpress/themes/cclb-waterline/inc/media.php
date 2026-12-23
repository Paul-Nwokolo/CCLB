<?php
/**
 * The media layer: photo slots, the gallery ("the reach") and the video facade.
 * Markup contracts are in MEDIA.md; the CSS is assets/css/media.css, the behaviour assets/js/media.js.
 *
 * Every slot is optional. An empty slot prints nothing, so the page looks as it did without photos.
 */
defined( 'ABSPATH' ) || exit;

/** Slot data from the saved option, with safe defaults. */
function cclb_slot( $key ) {
	$m = cclb_parish( 'media' );
	return ( is_array( $m ) && isset( $m[ $key ] ) && is_array( $m[ $key ] ) ) ? $m[ $key ] : array();
}

/** "50% 40%" only; anything else becomes ''. */
function cclb_focus( $f ) {
	$f = trim( (string) $f );
	return preg_match( '/^\d{1,3}% \d{1,3}%$/', $f ) ? $f : '';
}

/** The 11-character YouTube ID from an embed, watch or youtu.be address, or ''. */
function cclb_yt_id( $url ) {
	return preg_match( '#(?:youtube(?:-nocookie)?\.com/(?:embed/|watch\?(?:[^\#]*&)?v=)|youtu\.be/)([\w-]{6,20})#', (string) $url, $m ) ? $m[1] : '';
}

/**
 * Image data for one attachment: src, srcset and sizes of the requested cclb-* sizes.
 * Sizes the library has not generated yet are skipped. If none exist, the original is used.
 *
 * @return array|null { src, srcset, w, h (of the src), ow, oh (original) }
 */
function cclb_img_data( $id, $names, $src_name ) {
	$id = (int) $id;
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		return null;
	}
	$meta = wp_get_attachment_metadata( $id );
	$ow   = (int) ( $meta['width'] ?? 0 );
	$oh   = (int) ( $meta['height'] ?? 0 );
	$full = wp_get_attachment_image_src( $id, 'full' );
	if ( ! $full ) {
		return null;
	}
	if ( ! $ow || ! $oh ) {
		$ow = (int) $full[1];
		$oh = (int) $full[2];
	}
	$set = array();
	$src = null;
	foreach ( $names as $n ) {
		$s = wp_get_attachment_image_src( $id, $n );
		if ( $s && $s[3] ) { // an intermediate size that really exists
			$set[ (int) $s[1] ] = array( $s[0], (int) $s[2] );
			if ( $n === $src_name ) {
				$src = (int) $s[1];
			}
		}
	}
	if ( ! $set ) {
		return array( 'src' => $full[0], 'srcset' => '', 'w' => (int) $full[1], 'h' => (int) $full[2], 'ow' => $ow, 'oh' => $oh );
	}
	ksort( $set );
	if ( null === $src ) {
		$src = max( array_keys( $set ) );
	}
	$parts = array();
	foreach ( $set as $w => $v ) {
		$parts[] = $v[0] . ' ' . $w . 'w';
	}
	return array( 'src' => $set[ $src ][0], 'srcset' => implode( ', ', $parts ), 'w' => $src, 'h' => $set[ $src ][1], 'ow' => $ow, 'oh' => $oh );
}

function cclb_img_tag( $d, $sizes, $alt, $lazy ) {
	return '<img src="' . esc_url( $d['src'] ) . '"'
		. ( $d['srcset'] ? ' srcset="' . esc_attr( $d['srcset'] ) . '" sizes="' . esc_attr( $sizes ) . '"' : '' )
		. ' alt="' . esc_attr( $alt ) . '" width="' . (int) $d['w'] . '" height="' . (int) $d['h'] . '"'
		. ( $lazy ? ' loading="lazy"' : ' fetchpriority="high"' ) . ' decoding="async">';
}

function cclb_water_span() {
	return '<div class="wl-frame__water" aria-hidden="true"><div class="wl-frame__tide">' . cclb_wave() . '</div></div>';
}

function cclb_play_svg() {
	return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 5.5v13l10.5-6.5z"/></svg>';
}

/**
 * A still photo in its water frame (week, visit). The image carries the alt text.
 * $o: class, sizes, names, src, credit.
 */
function cclb_still_frame( $slot, $o ) {
	$d = cclb_slot( $slot );
	$a = cclb_img_data( $d['id'] ?? 0, $o['names'], $o['src'] );
	$alt = cclb_plain( trim( (string) ( $d['alt'] ?? '' ) ) );
	if ( ! $a || '' === $alt ) { // informative photos must have alt text; without it, show nothing
		return '';
	}
	$f    = cclb_focus( $d['focus'] ?? '' );
	$style = '--ar:' . $a['ow'] . '/' . $a['oh'] . ( $f ? ';--focus:' . $f : '' );
	return '<figure class="wl-frame ' . esc_attr( $o['class'] ) . '" style="' . esc_attr( $style ) . '"><div class="wl-frame__photo">'
		. cclb_img_tag( $a, $o['sizes'], $alt, true ) . '</div>' . cclb_water_span()
		. '<figcaption class="wl-frame__cap" aria-hidden="true">' . esc_html( $alt ) . '</figcaption></figure>';
}

/** A YouTube video behind a Play button. Nothing from YouTube loads until it is pressed. */
function cclb_video_frame( $id, $title, $caption, $credit, $capid, $sizes, $class = '' ) {
	$id = cclb_yt_id( 'https://youtu.be/' . $id );
	if ( ! $id ) {
		return '';
	}
	$t = $title ? $title : 'Parish video';
	$base = 'https://i.ytimg.com/vi/' . rawurlencode( $id ) . '/';
	return '<figure class="wl-frame wl-frame--video ' . esc_attr( $class ) . '"><div class="wl-frame__photo">'
		. '<img src="' . esc_url( $base . 'hqdefault.jpg' ) . '" srcset="' . esc_attr( $base . 'mqdefault.jpg 320w, ' . $base . 'hqdefault.jpg 480w, ' . $base . 'sddefault.jpg 640w' ) . '" sizes="' . esc_attr( $sizes ) . '" alt="" width="480" height="360" loading="lazy" decoding="async">'
		. '<button class="wl-frame__btn" type="button" data-yt="' . esc_attr( $id ) . '" data-yt-title="' . esc_attr( $t ) . '" aria-describedby="' . esc_attr( $capid ) . '"><span class="wl-play">' . cclb_play_svg() . 'Play<span class="sr-only"> video: ' . esc_html( $t ) . '. Loads YouTube.</span></span></button></div>'
		. cclb_water_span()
		. '<figcaption class="wl-frame__cap" id="' . esc_attr( $capid ) . '">' . esc_html( $caption ? $caption : $t ) . ( $credit ? '<small>Video: ' . esc_html( $credit ) . '</small>' : '' ) . '</figcaption></figure>';
}

/** The video under "Visit", if the office set one. */
function cclb_visit_video() {
	$d  = cclb_slot( 'visit_video' );
	$id = cclb_yt_id( $d['url'] ?? '' );
	if ( ! $id ) {
		return '';
	}
	return cclb_video_frame( $id, cclb_plain( (string) ( $d['title'] ?? '' ) ), cclb_plain( (string) ( $d['caption'] ?? '' ) ), cclb_plain( (string) ( $d['credit'] ?? '' ) ), 'visit-video-cap', '(max-width: 960px) 100vw, 30vw', 'visit__video' );
}

/** A door photo (decorative, laptops only). */
function cclb_door_media( $slot ) {
	$d = cclb_slot( $slot );
	$a = cclb_img_data( $d['id'] ?? 0, array( 'cclb-480', 'cclb-800' ), 'cclb-480' );
	if ( ! $a ) {
		return '';
	}
	$f = cclb_focus( $d['focus'] ?? '' );
	return '<span class="door__media" aria-hidden="true"' . ( $f ? ' style="--focus:' . esc_attr( $f ) . '"' : '' ) . '>' . cclb_img_tag( $a, '15rem', '', true ) . '</span>';
}

/** Photo for the hero: array( id, focus ) or null. Used by the preload and by cclb_surface(). */
function cclb_hero_photo() {
	$d = cclb_slot( 'hero' );
	$a = cclb_img_data( $d['id'] ?? 0, array( 'cclb-800', 'cclb-1280' ), 'cclb-1280' );
	if ( ! $a ) {
		return null;
	}
	$tall = wp_get_attachment_image_src( (int) $d['id'], 'cclb-hero-tall' );
	return array(
		'data'  => $a,
		'tall'  => ( $tall && $tall[3] && $tall[2] >= 1.3 * $tall[1] ) ? $tall[0] : '', // only a real portrait crop
		'focus' => cclb_focus( $d['focus'] ?? '' ),
	);
}

/** The hero photo markup, printed inside .surface__water after the wave. */
function cclb_hero_picture( $h ) {
	$a = $h['data'];
	return '<picture class="surface__photo" aria-hidden="true"' . ( $h['focus'] ? ' style="--focus:' . esc_attr( $h['focus'] ) . '"' : '' ) . '>'
		. ( $h['tall'] ? '<source media="(orientation: portrait)" srcset="' . esc_url( $h['tall'] ) . ' 900w" sizes="100vw">' : '' )
		. cclb_img_tag( $a, '100vw', '', false ) . '</picture>';
}

/** Gallery items as they will be shown (at most 12), each with what the frame needs. */
function cclb_reach_items() {
	$out = array();
	foreach ( array_values( (array) cclb_parish( 'gallery' ) ) as $g ) {
		if ( count( $out ) >= 12 ) {
			break;
		}
		$alt = cclb_plain( trim( (string) ( $g['alt'] ?? '' ) ) );
		$yt  = cclb_yt_id( $g['video'] ?? '' );
		if ( $yt ) {
			$out[] = array( 'type' => 'video', 'yt' => $yt, 'alt' => $alt, 'credit' => cclb_plain( (string) ( $g['credit'] ?? '' ) ) );
			continue;
		}
		$id = (int) ( $g['id'] ?? 0 );
		if ( ! $id && ! empty( $g['image'] ) ) {
			$id = (int) attachment_url_to_postid( $g['image'] );
		}
		if ( $id && wp_attachment_is_image( $id ) && '' !== $alt ) {
			$out[] = array( 'type' => 'photo', 'id' => $id, 'alt' => $alt, 'credit' => cclb_plain( (string) ( $g['credit'] ?? '' ) ), 'focus' => cclb_focus( $g['focus'] ?? '' ) );
		}
	}
	return $out;
}

/** The `sizes` attribute for the gallery item at 1-based position $n of $count. */
function cclb_reach_sizes( $n, $count ) {
	if ( 1 === $count ) {
		return '(max-width: 767px) 100vw, 75vw';
	}
	switch ( ( ( $n - 1 ) % 6 ) + 1 ) {
		case 1:
			return '(max-width: 767px) 100vw, 58vw';
		case 2:
			return '(max-width: 767px) 75vw, 33vw';
		case 4:
			return '(max-width: 767px) 100vw, 33vw';
		case 5:
			return '(max-width: 767px) 75vw, 66vw';
		default:
			return '(max-width: 767px) 84vw, 50vw';
	}
}

/** One gallery item as a list entry. $n is 1-based. */
function cclb_reach_item( $it, $n, $count ) {
	$hidden = $n > 6 ? ' hidden' : '';
	$sizes  = cclb_reach_sizes( $n, $count );
	$capid  = 'reach-cap-' . $n;
	if ( 'video' === $it['type'] ) {
		$f = cclb_video_frame( $it['yt'], $it['alt'], $it['alt'], $it['credit'], $capid, $sizes );
		return $f ? '<li' . $hidden . '>' . $f . '</li>' : '';
	}
	$a = cclb_img_data( $it['id'], array( 'cclb-480', 'cclb-800', 'cclb-1024' ), ( 0 === ( $n - 1 ) % 6 || 4 === ( $n - 1 ) % 6 ) ? 'cclb-1024' : 'cclb-800' );
	if ( ! $a ) {
		return '';
	}
	$big   = wp_get_attachment_image_src( $it['id'], 'cclb-1280' );
	$large = ( $big && $big[3] ) ? $big[0] : $a['src'];
	$style = '--ar:' . $a['ow'] . '/' . $a['oh'] . ( $it['focus'] ? ';--focus:' . $it['focus'] : '' );
	return '<li' . $hidden . '><figure class="wl-frame" style="' . esc_attr( $style ) . '"><div class="wl-frame__photo">'
		. cclb_img_tag( $a, $sizes, '', true )
		. '<button class="wl-frame__btn" type="button" data-lightbox="' . esc_url( $large ) . '" data-alt="' . esc_attr( $it['alt'] ) . '" aria-describedby="' . esc_attr( $capid ) . '"><span class="wl-frame__hint">Open larger<span class="sr-only"> photo</span></span></button></div>'
		. cclb_water_span()
		. '<figcaption class="wl-frame__cap" id="' . esc_attr( $capid ) . '">' . esc_html( $it['alt'] ) . ( $it['credit'] ? '<small>' . esc_html( $it['credit'] ) . '</small>' : '' ) . '</figcaption></figure></li>';
}

/** The whole "From the parish" section, or '' when there is nothing to show. */
function cclb_reach() {
	$items = cclb_reach_items();
	$rows  = array();
	foreach ( $items as $i => $it ) {
		$html = cclb_reach_item( $it, count( $rows ) + 1, count( $items ) );
		if ( $html ) {
			$rows[] = $html;
		}
	}
	if ( ! $rows ) {
		return '';
	}
	$n    = count( $rows );
	$more = $n - 6;
	ob_start();
	?>
<section class="band band--normal reach" id="gallery" data-tone="water" aria-labelledby="gallery-title">
  <?php echo cclb_edge(); // phpcs:ignore ?>
  <div class="wrap grid reach__head"><div><h2 class="h-xl" id="gallery-title" data-split>From the parish</h2><p>Photos and recordings from parish life, posted by the parish office.</p></div></div>
  <ol class="wrap grid wl-reach" id="reach-list" role="list" data-count="<?php echo (int) $n; ?>"><?php echo implode( '', $rows ); // phpcs:ignore ?></ol>
	<?php if ( $more > 0 ) : ?>
  <div class="wrap reach__more"><button class="btn" type="button" data-reach-more aria-controls="reach-list">Show <?php echo (int) $more; ?> more <?php echo cclb_icon( 'arrow' ); // phpcs:ignore ?></button></div>
	<?php endif; ?>
</section>
	<?php
	return ob_get_clean();
}
