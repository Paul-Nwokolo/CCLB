<?php
/**
 * Parish photos come from the Media Library. Each image has three extra fields: "Show on the parish website",
 * "Album" and "Credit". The caption is the image's Alt text, so a photo cannot be shown without it.
 * Videos (YouTube addresses) are in Parish Details, key `videos`.
 *
 * Order is "newest first" by the moment a photo was switched on (_cclb_sort), then by upload date.
 */
defined( 'ABSPATH' ) || exit;

const CCLB_PHOTO_NO_ALT = 'Not shown on the website yet: write the Alternative Text first (what the photo shows; it is also the caption), then tick this again.';

function cclb_photo_alt( $id ) {
	return trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
}

function cclb_photo_shown( $id ) {
	return '1' === get_post_meta( $id, '_cclb_show', true );
}

/** Show or hide one photo. Returns '' or the reason it was refused. */
function cclb_photo_set( $id, $on, $sort = null ) {
	if ( ! $on ) {
		delete_post_meta( $id, '_cclb_show' );
		delete_post_meta( $id, '_cclb_sort' );
		return '';
	}
	if ( ! wp_attachment_is_image( $id ) ) {
		return 'Only images can be shown.';
	}
	if ( '' === cclb_photo_alt( $id ) ) {
		return CCLB_PHOTO_NO_ALT;
	}
	cclb_p_ensure_sizes( $id );
	if ( ! cclb_photo_shown( $id ) || null !== $sort ) {
		update_post_meta( $id, '_cclb_sort', $sort ?? time() );
	}
	update_post_meta( $id, '_cclb_show', '1' );
	return '';
}

/** Album names in use, newest first. */
function cclb_photo_albums() {
	return array_values( array_unique( array_filter( array_column( cclb_photos_pool(), 'album' ) ) ) );
}

/**
 * Everything the website may show, newest first.
 * Items: id (0 for a video), video (address), alt, credit, album, focus.
 */
function cclb_photos_pool() {
	$ids = get_posts( array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'post_mime_type' => 'image',
		'posts_per_page' => -1,
		'meta_key'       => '_cclb_show', // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
		'no_found_rows'  => true,
	) );
	$out = array();
	foreach ( $ids as $post ) {
		$id  = $post->ID;
		$alt = cclb_photo_alt( $id );
		if ( '' === $alt ) { // the text was removed after the photo was switched on
			continue;
		}
		$out[] = array(
			'id'     => $id,
			'video'  => '',
			'alt'    => $alt,
			'credit' => (string) get_post_meta( $id, '_cclb_credit', true ),
			'album'  => (string) get_post_meta( $id, '_cclb_album', true ),
			'focus'  => (string) get_post_meta( $id, '_cclb_focus', true ),
			'sort'   => array( (int) get_post_meta( $id, '_cclb_sort', true ), (int) strtotime( $post->post_date_gmt ), $id ),
		);
	}
	foreach ( (array) ( cclb_p_current()['videos'] ?? array() ) as $v ) {
		$out[] = array(
			'id'     => 0,
			'video'  => $v['video'] ?? '',
			'alt'    => $v['alt'] ?? '',
			'credit' => $v['credit'] ?? '',
			'album'  => $v['album'] ?? '',
			'focus'  => '',
			'sort'   => array( (int) ( $v['added'] ?? 0 ), 0, 0 ),
		);
	}
	usort( $out, fn( $a, $b ) => $b['sort'] <=> $a['sort'] );
	return $out;
}

/* ------------------------------------------------- fields on each image */

function cclb_photo_error_key( $id ) {
	return 'cclb_photo_err_' . get_current_user_id() . '_' . (int) $id;
}

add_filter( 'attachment_fields_to_edit', function ( $fields, $post ) {
	if ( ! wp_attachment_is_image( $post->ID ) ) {
		return $fields;
	}
	$id    = $post->ID;
	$n     = "attachments[$id]";
	$error = get_transient( cclb_photo_error_key( $id ) );
	if ( $error ) {
		delete_transient( cclb_photo_error_key( $id ) );
	} elseif ( cclb_photo_shown( $id ) && '' === cclb_photo_alt( $id ) ) {
		$error = CCLB_PHOTO_NO_ALT;
	}
	// The hidden field tells an unticked box apart from a form that did not have these fields.
	$fields['cclb_show'] = array(
		'label' => 'Parish website',
		'input' => 'html',
		'html'  => '<input type="hidden" name="' . esc_attr( "{$n}[cclb_fields]" ) . '" value="1">'
			. '<label><input type="checkbox" id="' . esc_attr( "attachments-$id-cclb_show" ) . '" name="' . esc_attr( "{$n}[cclb_show]" ) . '" value="1"' . checked( cclb_photo_shown( $id ), true, false ) . '> Show on the parish website</label>'
			. ( $error ? '<p role="alert" style="color:#b32d2e;font-weight:600;margin:6px 0">' . esc_html( $error ) . '</p>' : '' ),
		'helps' => 'Only with the permission of everyone who can be recognised. Children need a parent\'s or guardian\'s written consent.',
	);
	$list = '';
	foreach ( cclb_photo_albums() as $a ) {
		$list .= '<option value="' . esc_attr( $a ) . '"></option>';
	}
	$fields['cclb_album']  = array(
		'label' => 'Album',
		'input' => 'html',
		'html'  => '<input type="text" class="text" id="' . esc_attr( "attachments-$id-cclb_album" ) . '" name="' . esc_attr( "{$n}[cclb_album]" ) . '" value="' . esc_attr( get_post_meta( $id, '_cclb_album', true ) ) . '" maxlength="60" list="' . esc_attr( "cclb-albums-$id" ) . '"><datalist id="' . esc_attr( "cclb-albums-$id" ) . '">' . $list . '</datalist>',
		'helps' => 'Groups photos on the Photos page, e.g. Harvest 2026.',
	);
	$fields['cclb_credit'] = array(
		'label' => 'Credit',
		'value' => get_post_meta( $id, '_cclb_credit', true ),
		'helps' => 'Optional, e.g. Photo: Name',
	);
	return $fields;
}, 10, 2 );

add_filter( 'attachment_fields_to_save', function ( $post, $data ) {
	$id = (int) ( $post['ID'] ?? 0 );
	if ( ! $id || empty( $data['cclb_fields'] ) || ! current_user_can( 'edit_post', $id ) ) {
		return $post;
	}
	$album = trim( preg_replace( '/\s+/u', ' ', cclb_p_text( $data['cclb_album'] ?? '', 60 ) ) );
	update_post_meta( $id, '_cclb_album', wp_slash( $album ) );
	update_post_meta( $id, '_cclb_credit', wp_slash( cclb_p_text( $data['cclb_credit'] ?? '', 80 ) ) );
	$on = ! empty( $data['cclb_show'] );
	// In the media window the Alt text is saved by its own request, sent a moment before this one. Give it time to land.
	for ( $i = 0; $on && wp_doing_ajax() && $i < 4 && '' === cclb_photo_alt( $id ); $i++ ) {
		usleep( 400000 );
		wp_cache_delete( $id, 'post_meta' );
	}
	$error = cclb_photo_set( $id, $on );
	if ( $error ) {
		cclb_photo_set( $id, false );
		// WordPress drops errors returned from this filter, so the field shows this one itself.
		set_transient( cclb_photo_error_key( $id ), $error, 60 );
	}
	return $post;
}, 10, 2 );

/* Wherever the media window opens. */
add_action( 'wp_enqueue_media', function () {
	wp_enqueue_script( 'cclb-parish-media', plugins_url( 'assets/media.js', dirname( __DIR__ ) . '/cclb-parish.php' ), array( 'jquery' ), '0.4.0', true );
} );

/* -------------------------------------------------- Media Library list */

add_filter( 'bulk_actions-upload', function ( $actions ) {
	return $actions + array( 'cclb_show' => 'Show on parish website', 'cclb_hide' => 'Hide from parish website' );
} );

add_filter( 'handle_bulk_actions-upload', function ( $url, $action, $ids ) {
	if ( ! in_array( $action, array( 'cclb_show', 'cclb_hide' ), true ) ) {
		return $url;
	}
	$on    = 'cclb_show' === $action;
	$start = time();
	$done  = 0;
	$left  = 0;
	$no    = array();
	foreach ( array_map( 'intval', (array) $ids ) as $id ) {
		if ( ! current_user_can( 'edit_post', $id ) ) {
			$no[] = get_the_title( $id ) . ' (not allowed)';
		} elseif ( time() - $start > 20 ) { // building sizes for old photos is slow: stop before the server does
			$left++;
		} elseif ( $on && ! wp_attachment_is_image( $id ) ) {
			$no[] = get_the_title( $id ) . ' (not an image)';
		} elseif ( $on && '' === cclb_photo_alt( $id ) ) {
			$no[] = get_the_title( $id ) . ' (no alt text)';
		} else {
			// One shared time for the whole batch, so its photos stay in upload order.
			cclb_photo_set( $id, $on, $on && ! cclb_photo_shown( $id ) ? $start : null );
			$done++;
		}
	}
	$msgs = array( array( 'success', sprintf( '%d %s %s the parish website.', $done, 1 === $done ? 'photo' : 'photos', $on ? 'shown on' : 'hidden from' ) ) );
	if ( $no ) {
		$msgs[] = array( 'warning', 'Not changed: ' . implode( ', ', $no ) . '. A photo needs Alternative Text (its caption) before it can be shown.' );
	}
	if ( $left ) {
		$msgs[] = array( 'warning', $left . ' not reached in time. Select them again and repeat.' );
	}
	set_transient( 'cclb_photo_notice_' . get_current_user_id(), $msgs, 60 );
	return $url;
}, 10, 3 );

add_action( 'admin_notices', function () {
	$key = 'cclb_photo_notice_' . get_current_user_id();
	if ( 'upload' !== ( get_current_screen()->id ?? '' ) || ! ( $msgs = get_transient( $key ) ) ) {
		return;
	}
	delete_transient( $key );
	foreach ( (array) $msgs as $m ) {
		echo '<div class="notice notice-' . esc_attr( $m[0] ) . ' is-dismissible"><p>' . esc_html( $m[1] ) . '</p></div>';
	}
} );

/* A column, so the office can see what is on the website. */
add_filter( 'manage_media_columns', fn( $c ) => $c + array( 'cclb' => 'Parish website' ) );
add_action( 'manage_media_custom_column', function ( $col, $id ) {
	if ( 'cclb' === $col && cclb_photo_shown( $id ) ) {
		echo '' === cclb_photo_alt( $id ) ? 'Needs alt text' : 'Shown';
		$album = get_post_meta( $id, '_cclb_album', true );
		echo $album ? '<br>' . esc_html( $album ) : '';
	}
}, 10, 2 );

/* ------------------------------------------------------------ page cache */

/** Purge once, at the end of a request that changed what the website shows. */
function cclb_photo_changed( $meta_id, $id, $key ) {
	static $queued = false;
	if ( $queued || ! ( str_starts_with( $key, '_cclb_' ) || ( '_wp_attachment_image_alt' === $key && cclb_photo_shown( $id ) ) ) ) {
		return;
	}
	$queued = true;
	add_action( 'shutdown', 'cclb_p_purge_cache', 1 );
}
foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
	add_action( $hook, 'cclb_photo_changed', 10, 3 );
}

/* ---------------------------------------------------- upgrade from 0.3.x */

/**
 * Once: move the Parish Details gallery into the Media Library fields, and its videos to `videos`.
 * The old `gallery` value is left in the option, unused, so going back to 0.3.x still works.
 */
function cclb_photos_migrate() {
	// add_option() fails if the row exists, so only one request can ever run this.
	if ( get_option( 'cclb_photos_version' ) || ! add_option( 'cclb_photos_version', '1' ) ) {
		return;
	}
	$saved = get_option( 'cclb_parish', array() );
	if ( ! is_array( $saved ) || empty( $saved['gallery'] ) ) {
		return;
	}
	$now    = time();
	$videos = array();
	$seen   = array();
	$moved  = 0;
	$no     = array();
	foreach ( array_values( (array) $saved['gallery'] ) as $i => $g ) {
		$alt  = trim( (string) ( $g['alt'] ?? '' ) );
		$sort = $now - $i - 1; // first in the old list = newest
		if ( ! empty( $g['video'] ) ) {
			$videos[] = array( 'video' => $g['video'], 'alt' => $alt, 'credit' => (string) ( $g['credit'] ?? '' ), 'album' => '', 'added' => $sort );
			$moved++;
			continue;
		}
		$id = (int) ( $g['id'] ?? 0 );
		if ( ! $id && ! empty( $g['image'] ) ) {
			$id = (int) attachment_url_to_postid( $g['image'] );
		}
		if ( isset( $seen[ $id ] ) && $id ) {
			continue;
		}
		$seen[ $id ] = true;
		if ( $id && '' !== $alt ) {
			update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $alt ) );
		}
		if ( ! $id || cclb_photo_set( $id, true, $sort ) ) {
			$no[] = $alt ? $alt : 'item ' . ( $i + 1 );
			continue;
		}
		update_post_meta( $id, '_cclb_credit', wp_slash( (string) ( $g['credit'] ?? '' ) ) );
		if ( ! empty( $g['focus'] ) ) {
			update_post_meta( $id, '_cclb_focus', $g['focus'] );
		}
		$moved++;
	}
	$saved['videos'] = $videos;
	update_option( 'cclb_parish', $saved, false );
	update_option( 'cclb_photos_report', array( 'moved' => $moved, 'no' => $no ), false );
	cclb_p_purge_cache();
}
add_action( 'init', 'cclb_photos_migrate', 20 );
