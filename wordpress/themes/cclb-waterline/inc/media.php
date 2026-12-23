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

/**
 * Every photo and video the parish shows, newest first: from the plugin (Media Library and Parish Details),
 * or from the old gallery list while a plugin older than 0.4.0 is active.
 */
function cclb_pool() {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	$out = array();
	foreach ( function_exists( 'cclb_photos_pool' ) ? cclb_photos_pool() : array_values( (array) cclb_parish( 'gallery' ) ) as $g ) {
		$it = array(
			'alt'    => cclb_plain( trim( (string) ( $g['alt'] ?? '' ) ) ),
			'credit' => cclb_plain( (string) ( $g['credit'] ?? '' ) ),
			'album'  => cclb_plain( trim( (string) ( $g['album'] ?? '' ) ) ),
			'focus'  => cclb_focus( $g['focus'] ?? '' ),
		);
		$yt = cclb_yt_id( $g['video'] ?? '' );
		if ( $yt ) {
			$out[] = array( 'type' => 'video', 'yt' => $yt ) + $it;
			continue;
		}
		$id = (int) ( $g['id'] ?? 0 );
		if ( ! $id && ! empty( $g['image'] ) ) {
			$id = (int) attachment_url_to_postid( $g['image'] );
		}
		if ( $id && wp_attachment_is_image( $id ) && '' !== $it['alt'] ) {
			$out[] = array( 'type' => 'photo', 'id' => $id ) + $it;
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

/**
 * One gallery item as a list entry. $n is its 1-based place in the list, which sets its size and shape.
 * A hidden item is not downloaded.
 */
function cclb_reach_item( $it, $n, $count, $capid, $hide = false ) {
	$hidden = $hide ? ' hidden' : '';
	$sizes  = cclb_reach_sizes( $n, $count );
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

/**
 * "From the parish" on the home page: six items, or '' when there is nothing to show.
 *
 * The page may sit in a page cache for days, so the server cannot choose the six. It prints the newest 24
 * with the first six visible (what visitors without JavaScript see) and media.js swaps in this hour's six.
 */
function cclb_reach() {
	$mode = cclb_parish( 'gallery_rotate' );
	$pool = array_slice( cclb_pool(), 0, 'off' === $mode ? 6 : 24 );
	$rows = array();
	foreach ( $pool as $it ) {
		$n    = count( $rows ) + 1;
		$html = cclb_reach_item( $it, $n, count( $pool ), 'reach-cap-' . $n, $n > 6 );
		if ( $html ) {
			$rows[] = $html;
		}
	}
	if ( ! $rows ) {
		return '';
	}
	$sizes = array_map( fn( $n ) => cclb_reach_sizes( $n, 6 ), range( 1, 6 ) );
	ob_start();
	?>
<section class="band band--normal reach" id="gallery" data-tone="water" aria-labelledby="gallery-title">
  <?php echo cclb_edge(); // phpcs:ignore ?>
  <div class="wrap grid reach__head"><div><h2 class="h-xl" id="gallery-title" data-split>From the parish</h2><p>Photos and recordings from parish life, posted by the parish office.</p></div></div>
  <ol class="wrap grid wl-reach" id="reach-list" role="list" data-lightbox-group<?php if ( count( $rows ) > 6 ) : ?> data-rotate="<?php echo 'day' === $mode ? 'day' : 'hour'; ?>" data-sizes="<?php echo esc_attr( wp_json_encode( $sizes ) ); ?>"<?php endif; ?>><?php echo implode( '', $rows ); // phpcs:ignore ?></ol>
	<?php if ( get_page_by_path( 'photos' ) ) : ?>
  <div class="wrap reach__more"><a class="btn" href="<?php echo esc_url( home_url( '/photos/' ) ); ?>" data-dest="Photos">See all photos <?php echo cclb_icon( 'arrow' ); // phpcs:ignore ?></a></div>
	<?php endif; ?>
</section>
	<?php
	return ob_get_clean();
}

/* ------------------------------------------------------- the Photos page */

const CCLB_PHOTOS_PER_PAGE = 24;

function cclb_photos_pages() {
	return max( 1, (int) ceil( count( cclb_pool() ) / CCLB_PHOTOS_PER_PAGE ) );
}

/** The pool by album. The album with the newest item comes first; "harvest 2026" and "Harvest 2026" are one album. */
function cclb_albums() {
	$albums = array();
	foreach ( cclb_pool() as $it ) {
		$key = mb_strtolower( $it['album'] );
		if ( ! isset( $albums[ $key ] ) ) {
			$albums[ $key ] = array( 'title' => $it['album'] ? $it['album'] : 'From the parish', 'items' => array() );
		}
		$albums[ $key ]['items'][] = $it;
	}
	return array_values( $albums );
}

/**
 * Browsers fetch lazy images up to 2,500 px ahead, which on this page is eight photos before the first scroll.
 * So media.js starts them, 600 px ahead; without JavaScript the plain image in <noscript> is used.
 */
function cclb_defer_imgs( $html ) {
	return preg_replace_callback( '/<img [^>]*>/', function ( $m ) {
		return preg_replace( '/ (src|srcset)=/', ' data-$1=', $m[0] ) . '<noscript>' . $m[0] . '</noscript>';
	}, $html );
}

/**
 * One page of the Photos page: 24 items, each album a "reach". An album cut by the page break goes on in the
 * next page; media.js joins the two when "Show more" is pressed. Without JavaScript the button is a plain link.
 */
function cclb_photos_list( $paged ) {
	$from = ( $paged - 1 ) * CCLB_PHOTOS_PER_PAGE;
	$to   = $from + CCLB_PHOTOS_PER_PAGE;
	$left = count( cclb_pool() ) - $to;
	$pos  = 0; // place in the whole list
	$out  = array();
	foreach ( cclb_albums() as $ai => $album ) {
		$count  = count( $album['items'] );
		$photos = 0;
		$before = 0; // photos of this album on earlier pages
		$rows   = '';
		foreach ( $album['items'] as $i => $it ) {
			$here = $pos >= $from && $pos < $to;
			if ( 'photo' === $it['type'] ) {
				$photos++;
				$before += $pos < $from ? 1 : 0;
			}
			$rows .= $here ? cclb_defer_imgs( cclb_reach_item( $it, $i + 1, $count, 'photo-cap-' . ( $pos + 1 ) ) ) : '';
			$pos++;
		}
		if ( ! $rows ) {
			continue;
		}
		$videos = $count - $photos;
		$what   = array_filter( array( $photos ? $photos . ( 1 === $photos ? ' photo' : ' photos' ) : '', $videos ? $videos . ( 1 === $videos ? ' video' : ' videos' ) : '' ) );
		$air    = 0 === $ai % 2;
		$out[]  = '<section class="band band--normal reach" data-album="' . (int) $ai . '" data-tone="' . ( $air ? 'air' : 'water' ) . '" aria-labelledby="album-' . (int) $ai . '">' . cclb_edge( $air )
			. '<div class="wrap grid reach__head"><div><h2 class="h-l" id="album-' . (int) $ai . '">' . esc_html( $album['title'] ) . '</h2><p>' . esc_html( implode( ', ', $what ) ) . '</p></div></div>'
			. '<ol class="wrap grid wl-reach" role="list" data-lightbox-group data-photos="' . (int) $photos . '" data-before="' . (int) $before . '">' . $rows . '</ol>'
			. '%MORE%</section>';
	}
	if ( ! $out ) {
		return '<section class="band band--normal" data-tone="air">' . cclb_edge( true ) . '<div class="wrap grid"><div class="section-head"><h2 class="h-l">Photos are on their way</h2><p>The parish office has not added any yet. Please come back soon.</p></div></div></section>';
	}
	$more = '';
	if ( $left > 0 ) {
		$n    = min( $left, CCLB_PHOTOS_PER_PAGE );
		$more = '<div class="wrap reach__more" data-photos-more><a class="btn" href="' . esc_url( trailingslashit( get_permalink() ) . 'page/' . ( $paged + 1 ) . '/' ) . '" data-dest="Photos">Show ' . $n . ' more ' . cclb_icon( 'arrow' ) . '</a></div>';
	} elseif ( $paged > 1 ) {
		$more = '<div class="wrap reach__more" data-photos-first><a class="btn" href="' . esc_url( get_permalink() ) . '" data-dest="Photos">Back to the newest photos ' . cclb_icon( 'arrow' ) . '</a></div>';
	}
	$last         = count( $out ) - 1;
	$out[ $last ] = str_replace( '%MORE%', $more, $out[ $last ] );
	return str_replace( '%MORE%', '', implode( '', $out ) );
}
