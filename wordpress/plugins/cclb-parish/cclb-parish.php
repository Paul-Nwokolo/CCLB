<?php
/**
 * Plugin Name: CCLB Parish
 * Description: Parish Details screen for the Catholic Church of the Lord's Baptism: Mass times, contacts, monthly rites, giving accounts, website photos and videos, plus the Join and Harvest forms with their saved entries. Works with the CCLB Waterline theme.
 * Version: 0.4.0
 * Requires at least: 6.4
 * Requires PHP: 8.1
 * Author: Paul Nwokolo
 * License: GPL-2.0-or-later
 * Text Domain: cclb-parish
 *
 * Everything is saved in one option, `cclb_parish`, which the theme reads (see the theme's
 * inc/parish.php for the defaults and the exact shape). The last 10 versions are kept in
 * `cclb_parish_history` so a wrong save can be undone from the screen.
 */
defined( 'ABSPATH' ) || exit;

const CCLB_PARISH_CAP = 'edit_pages'; // Editors and Administrators.
define( 'CCLB_PARISH_FILE', __FILE__ );

require_once __DIR__ . '/includes/forms.php';
require_once __DIR__ . '/includes/entries.php';
require_once __DIR__ . '/includes/hardening.php';
require_once __DIR__ . '/includes/photos.php';

add_action( 'admin_menu', function () {
	add_menu_page( 'Parish Details', 'Parish Details', CCLB_PARISH_CAP, 'cclb-parish', 'cclb_parish_screen', 'dashicons-admin-home', 3 );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_cclb-parish' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'cclb-parish-admin', plugins_url( 'assets/admin.css', __FILE__ ), array(), '0.4.0' );
	wp_enqueue_script( 'cclb-parish-admin', plugins_url( 'assets/admin.js', __FILE__ ), array(), '0.4.0', true );
} );

/* ---------------------------------------------------------------- helpers */

function cclb_p_defaults() {
	return function_exists( 'cclb_defaults' ) ? cclb_defaults() : array();
}

function cclb_p_current() {
	$saved = get_option( 'cclb_parish', array() );
	return array_merge( cclb_p_defaults(), is_array( $saved ) ? $saved : array() );
}

function cclb_p_field( $name, $label, $value, $opts = array() ) {
	$type = $opts['type'] ?? 'text';
	$id   = 'f-' . sanitize_html_class( $name );
	echo '<div class="cclb-field' . ( ! empty( $opts['wide'] ) ? ' cclb-field--wide' : '' ) . '"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
	echo '<input id="' . esc_attr( $id ) . '" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . ( ! empty( $opts['placeholder'] ) ? ' placeholder="' . esc_attr( $opts['placeholder'] ) . '"' : '' ) . '>';
	if ( ! empty( $opts['help'] ) ) {
		echo '<p class="description">' . esc_html( $opts['help'] ) . '</p>';
	}
	echo '</div>';
}

/** One week slot row. $n is the field name prefix up to the index. */
function cclb_p_slot_row( $prefix, $i, $s ) {
	$types = array( 'mass' => 'Mass (counts for "Next Mass")', 'prep' => 'Preparation', 'other' => 'Other line', 'quiet' => 'Quiet note (e.g. office hours)' );
	echo '<div class="cclb-row" data-row>';
	echo '<input type="text" name="' . esc_attr( "{$prefix}[$i][time]" ) . '" value="' . esc_attr( $s[0] ) . '" placeholder="6:30 AM" aria-label="Time as shown">';
	echo '<input type="text" name="' . esc_attr( "{$prefix}[$i][label]" ) . '" value="' . esc_attr( $s[1] ) . '" placeholder="Mass" aria-label="What happens">';
	echo '<select name="' . esc_attr( "{$prefix}[$i][type]" ) . '" aria-label="Kind">';
	foreach ( $types as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $s[2], $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select>';
	echo '<input type="time" name="' . esc_attr( "{$prefix}[$i][at]" ) . '" value="' . esc_attr( $s[3] ) . '" aria-label="Start time (Masses only)">';
	echo '<button type="button" class="button-link-delete" data-remove>Remove</button></div>';
}

function cclb_p_pair_row( $prefix, $i, $r ) {
	echo '<div class="cclb-row cclb-row--pair" data-row>';
	echo '<input type="text" name="' . esc_attr( "{$prefix}[$i][a]" ) . '" value="' . esc_attr( $r[0] ) . '" aria-label="Name">';
	echo '<input type="text" name="' . esc_attr( "{$prefix}[$i][b]" ) . '" value="' . esc_attr( $r[1] ) . '" aria-label="When">';
	echo '<button type="button" class="button-link-delete" data-remove>Remove</button></div>';
}

/** Where a photo is kept in view when its shape trims it. */
function cclb_p_focus_options() {
	return array(
		''          => 'Centre',
		'50% 20%'   => 'Keep the top',
		'50% 80%'   => 'Keep the bottom',
		'25% 50%'   => 'Keep the left',
		'75% 50%'   => 'Keep the right',
	);
}

function cclb_p_focus_select( $name, $value ) {
	$opts = cclb_p_focus_options();
	$out  = '<select name="' . esc_attr( $name ) . '" aria-label="Keep in view">';
	if ( '' !== $value && ! isset( $opts[ $value ] ) ) {
		$opts[ $value ] = 'Custom (' . $value . ')';
	}
	foreach ( $opts as $k => $l ) {
		$out .= '<option value="' . esc_attr( $k ) . '"' . selected( $value, $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	return $out . '</select>';
}

function cclb_p_thumb_html( $id ) {
	$u = $id ? wp_get_attachment_image_url( (int) $id, 'thumbnail' ) : '';
	return '<div class="cclb-thumb" data-thumb>' . ( $u ? '<img src="' . esc_url( $u ) . '" alt="">' : '<span>No photo</span>' ) . '</div>';
}

/** One photo slot: a card with a picker, an optional description and a focus choice. */
function cclb_p_media_card( $slot, $label, $help, $d, $alt = false ) {
	$n = "media[$slot]";
	echo '<div class="cclb-slot">';
	echo cclb_p_thumb_html( $d['id'] ?? 0 ); // phpcs:ignore
	echo '<div class="cclb-slot__body"><strong>' . esc_html( $label ) . '</strong><p class="description">' . esc_html( $help ) . '</p>';
	echo '<input type="hidden" name="' . esc_attr( "{$n}[id]" ) . '" value="' . (int) ( $d['id'] ?? 0 ) . '" data-id>';
	echo '<p><button type="button" class="button" data-pick-id>Choose photo</button> <button type="button" class="button-link-delete" data-clear-id>Remove</button></p>';
	if ( $alt ) {
		echo '<input type="text" name="' . esc_attr( "{$n}[alt]" ) . '" value="' . esc_attr( $d['alt'] ?? '' ) . '" placeholder="Describe what it shows (required)" aria-label="Description of ' . esc_attr( $label ) . '" maxlength="160">';
	}
	echo '<p class="cclb-focus"><label>If the photo has to be trimmed: ' . cclb_p_focus_select( "{$n}[focus]", $d['focus'] ?? '' ) . '</label></p>'; // phpcs:ignore
	echo '</div></div>';
}

function cclb_p_video_row( $prefix, $i, $v ) {
	$n = "{$prefix}[$i]";
	echo '<div class="cclb-row cclb-row--video" data-row><div>';
	echo '<input type="hidden" name="' . esc_attr( "{$n}[added]" ) . '" value="' . (int) ( $v['added'] ?? 0 ) . '">';
	echo '<p><input type="url" name="' . esc_attr( "{$n}[video]" ) . '" value="' . esc_attr( $v['video'] ?? '' ) . '" placeholder="YouTube address" aria-label="YouTube address"></p>';
	echo '<p><input type="text" name="' . esc_attr( "{$n}[alt]" ) . '" value="' . esc_attr( $v['alt'] ?? '' ) . '" placeholder="Describe what it shows. This is the caption (required)" aria-label="Description" maxlength="160"></p>';
	echo '<p class="cclb-pair"><input type="text" name="' . esc_attr( "{$n}[album]" ) . '" value="' . esc_attr( $v['album'] ?? '' ) . '" placeholder="Album (optional), e.g. Harvest 2026" aria-label="Album" maxlength="60" list="cclb-albums"> ';
	echo '<input type="text" name="' . esc_attr( "{$n}[credit]" ) . '" value="' . esc_attr( $v['credit'] ?? '' ) . '" placeholder="Credit (optional)" aria-label="Credit" maxlength="80"></p></div>';
	echo '<button type="button" class="button-link-delete" data-remove>Remove</button></div>';
}

/** Lines for the account / society text boxes. */
function cclb_p_lines( $rows ) {
	return implode( "\n", array_map( function ( $r ) { return implode( ' | ', $r ); }, (array) $rows ) );
}

function cclb_p_fund_block( $i, $f ) {
	$societies = ! empty( $f['societies'] );
	$lines     = $societies ? cclb_p_lines( $f['societies'] ) : cclb_p_lines( $f['accounts'] ?? array() );
	echo '<div class="cclb-fund" data-row>';
	echo '<div class="cclb-grid">';
	cclb_p_field( "giving_funds[$i][name]", 'Fund name', $f['name'] ?? '' );
	cclb_p_field( "giving_funds[$i][id]", 'Short code', $f['id'] ?? '', array( 'help' => 'Lower case letters, no spaces. Do not change for existing funds.' ) );
	cclb_p_field( "giving_funds[$i][tag]", 'Small label (optional)', $f['tag'] ?? '', array( 'placeholder' => 'This season' ) );
	cclb_p_field( "giving_funds[$i][blurb]", 'One-line description', $f['blurb'] ?? '', array( 'wide' => true ) );
	echo '</div>';
	echo '<div class="cclb-field cclb-field--wide"><label>This fund has</label><select name="' . esc_attr( "giving_funds[$i][mode]" ) . '"><option value="accounts"' . selected( ! $societies, true, false ) . '>One or more bank accounts</option><option value="societies"' . selected( $societies, true, false ) . '>A list of societies, each with its own account</option></select></div>';
	echo '<div class="cclb-field cclb-field--wide"><label for="' . esc_attr( "fl-$i" ) . '">Accounts, one per line</label><textarea id="' . esc_attr( "fl-$i" ) . '" rows="' . ( $societies ? 8 : 3 ) . '" name="' . esc_attr( "giving_funds[$i][lines]" ) . '">' . esc_textarea( $lines ) . '</textarea>';
	echo '<p class="description">Accounts: <code>Account name | Bank | Account number</code>. Societies: <code>Society | Account name | Bank | Account number</code>. Account numbers are 10 digits.</p></div>';
	echo '<button type="button" class="button-link-delete" data-remove>Remove this fund</button></div>';
}

/* ----------------------------------------------------------------- screen */

function cclb_parish_screen() {
	if ( ! current_user_can( CCLB_PARISH_CAP ) ) {
		wp_die( 'Not allowed.' );
	}
	if ( ! function_exists( 'cclb_defaults' ) ) {
		echo '<div class="wrap"><h1>Parish Details</h1><div class="notice notice-error"><p>The CCLB Waterline theme must be active to use this screen.</p></div></div>';
		return;
	}
	$d    = cclb_p_current();
	$meta = (array) get_option( 'cclb_parish_meta', array() );
	$hist = get_option( 'cclb_parish_history', array() );
	$msgs = get_transient( 'cclb_parish_notice_' . get_current_user_id() );
	delete_transient( 'cclb_parish_notice_' . get_current_user_id() );
	?>
<div class="wrap cclb-admin">
  <h1>Parish Details</h1>
  <p class="description">Change Mass times, contact details, giving accounts and more here. The website updates when you press Save. <?php
	if ( ! empty( $meta['at'] ) ) {
		echo 'Last saved by ' . esc_html( $meta['by'] ) . ' on ' . esc_html( wp_date( 'j F Y, g:i a', (int) $meta['at'] ) ) . '.';
	}
	?></p>
	<?php
	foreach ( $msgs ? (array) $msgs : array() as $m ) {
		echo '<div class="notice notice-' . esc_attr( $m[0] ) . '"><p>' . esc_html( $m[1] ) . '</p></div>';
	}
	?>
  <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
    <input type="hidden" name="action" value="cclb_parish_save">
	<?php wp_nonce_field( 'cclb_parish_save' ); ?>

    <h2>Contact and social</h2>
    <div class="cclb-grid">
	<?php
	cclb_p_field( 'phone', 'Phone', $d['phone'] );
	cclb_p_field( 'email', 'Email', $d['email'], array( 'type' => 'email' ) );
	cclb_p_field( 'address', 'Full address', $d['address'], array( 'wide' => true ) );
	cclb_p_field( 'address_h', 'Address as the big heading on the home page', $d['address_h'], array( 'wide' => true ) );
	cclb_p_field( 'office', "Priest's office hours (sentence)", $d['office'], array( 'wide' => true ) );
	cclb_p_field( 'maps_url', 'Google Maps link', $d['maps_url'], array( 'type' => 'url', 'wide' => true ) );
	cclb_p_field( 'instagram', 'Instagram address', $d['instagram'], array( 'type' => 'url' ) );
	cclb_p_field( 'youtube', 'YouTube address', $d['youtube'], array( 'type' => 'url' ) );
	cclb_p_field( 'holiday', 'Note under the week', $d['holiday'], array( 'wide' => true ) );
	?>
    </div>

    <h2>The parish week</h2>
    <p class="description">Add a line for anything that happens that day. Tuesday and Thursday have no Mass at present; to add one, press "Add a line" under that day, choose <em>Mass</em> and set the start time. Times are Lagos time. "Next Mass" on the home page is worked out from the lines marked Mass.</p>
	<?php foreach ( $d['week'] as $di => $day ) : ?>
    <fieldset class="cclb-day" data-repeater>
      <legend><?php echo esc_html( $day[0] ); ?></legend>
      <div class="cclb-rows" data-rows>
		<?php foreach ( $day[1] as $si => $s ) { cclb_p_slot_row( "week[$di]", $si, $s ); } ?>
      </div>
      <template data-template><?php cclb_p_slot_row( "week[$di]", '__i__', array( '', '', 'mass', '' ) ); ?></template>
      <button type="button" class="button" data-add>Add a line</button>
    </fieldset>
	<?php endforeach; ?>

    <h2>Through the month</h2>
    <div data-repeater>
      <div class="cclb-rows" data-rows><?php foreach ( $d['month'] as $i => $r ) { cclb_p_pair_row( 'month', $i, $r ); } ?></div>
      <template data-template><?php cclb_p_pair_row( 'month', '__i__', array( '', '' ) ); ?></template>
      <button type="button" class="button" data-add>Add a line</button>
    </div>

    <h2>Giving</h2>
    <p class="description">These are the bank accounts shown on the Give page and the Harvest page. Check every digit after saving: open the Give page and compare with the bank.</p>
    <div class="cclb-grid">
	<?php
	cclb_p_field( 'giving_whatsapp', 'WhatsApp number for confirmations', $d['giving']['whatsapp'], array( 'help' => 'Digits only with country code, no plus. Example: 2349132222286' ) );
	cclb_p_field( 'giving_default', 'Fund shown first (its short code)', $d['giving']['default_fund'], array( 'help' => 'During harvest: harvest. After harvest: offertory.' ) );
	?>
    </div>
    <p><label><input type="checkbox" name="harvest_on" value="1" aria-describedby="harvest-on-help"<?php checked( ! empty( $d['harvest_on'] ) ); ?>> <strong>Harvest season is on</strong></label></p>
    <p class="description" id="harvest-on-help">On: Harvest shows in the menu and on the home page, and the Harvest page takes commitments. Off: the Harvest page still works by its link (QR codes, pledges) but takes no new commitments.</p>
    <div data-repeater>
      <div data-rows><?php foreach ( $d['giving']['funds'] as $i => $f ) { cclb_p_fund_block( $i, $f ); } ?></div>
      <template data-template><?php cclb_p_fund_block( '__i__', array( 'accounts' => array() ) ); ?></template>
      <button type="button" class="button" data-add>Add a fund</button>
    </div>

    <h2>Photos on the home page</h2>
    <p class="description">Every photo is optional. An empty slot leaves that part of the page as plain type. Use real parish photos only, and only with the permission of everyone who can be recognised (children need a parent's or guardian's written consent). Photos should be at least the size shown; the website builds the smaller versions and the page loads those, not the original. If a photo is trimmed, "Keep" chooses which part stays.</p>
    <div class="cclb-slots">
	<?php
	$m = (array) $d['media'];
	cclb_p_media_card( 'hero', 'Top of the home page', 'Wide landscape, at least 1920 × 1280. Keep the subject in the middle third. No close-ups of faces and no crowds. Shown under the water, tinted blue.', $m['hero'] ?? array() );
	cclb_p_media_card( 'week', 'Beside the parish week', 'Upright (4:5), at least 960 × 1200. The altar or the sanctuary works well.', $m['week'] ?? array(), true );
	cclb_p_media_card( 'door_give', '"Give" row', 'Landscape (3:2), at least 720 × 480. Shown only on laptops, on hover.', $m['door_give'] ?? array() );
	cclb_p_media_card( 'door_harvest', '"Harvest" row', 'Landscape (3:2), at least 720 × 480. Shown only while Harvest season is on.', $m['door_harvest'] ?? array() );
	cclb_p_media_card( 'visit', 'Under "Visit"', 'Landscape (3:2), at least 1600 × 1067. What a first-time visitor will see, such as the gate or the building.', $m['visit'] ?? array(), true );
	$v = $m['visit_video'] ?? array();
	?>
    </div>

    <h3>Video under "Visit" (optional)</h3>
    <div class="cclb-grid">
	<?php
	cclb_p_field( 'media[visit_video][url]', 'YouTube address', $v['url'] ?? '', array( 'type' => 'url', 'wide' => true, 'help' => 'Any YouTube address works (watch, share or embed). Nothing from YouTube loads until a visitor presses Play.' ) );
	cclb_p_field( 'media[visit_video][title]', 'Title', $v['title'] ?? '' );
	cclb_p_field( 'media[visit_video][credit]', 'Credit', $v['credit'] ?? '', array( 'help' => 'Required if the video is not the parish\'s own, e.g. Ascension Presents.' ) );
	cclb_p_field( 'media[visit_video][caption]', 'One-line caption', $v['caption'] ?? '', array( 'wide' => true ) );
	?>
    </div>

    <h2>From the parish: photos and videos</h2>
	<?php
	if ( $report = get_option( 'cclb_photos_report' ) ) {
		delete_option( 'cclb_photos_report' );
		echo '<div class="notice notice-info inline"><p>' . (int) $report['moved'] . ' gallery items were moved to the new system. Photos are now chosen in the Media Library.' . ( $report['no'] ? ' Could not be moved (no longer in the Media Library, or no description): ' . esc_html( implode( ', ', $report['no'] ) ) . '.' : '' ) . '</p></div>';
	}
	$shown = count( array_filter( cclb_photos_pool(), fn( $i ) => $i['id'] > 0 ) );
	?>
    <p><strong>Photos</strong> are chosen in the <a href="<?php echo esc_url( admin_url( 'upload.php?mode=list' ) ); ?>">Media Library</a>: open a photo, write its Alternative Text (the caption), then tick "Show on the parish website". <?php echo (int) $shown; ?> shown now. All of them are on the <a href="<?php echo esc_url( home_url( '/photos/' ) ); ?>">Photos page</a>; the home page shows six.</p>
    <p><label for="f-gallery_rotate"><strong>Change the six on the home page</strong></label>
      <select id="f-gallery_rotate" name="gallery_rotate"><?php
	foreach ( cclb_p_rotate_options() as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $d['gallery_rotate'] ?? 'hour', $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
		?></select></p>
    <p class="description">They are picked from the newest 24. Everyone sees the same six at the same time.</p>
    <h3>Videos</h3>
    <datalist id="cclb-albums"><?php foreach ( cclb_photo_albums() as $a ) { echo '<option value="' . esc_attr( $a ) . '"></option>'; } ?></datalist>
    <div data-repeater>
      <div class="cclb-rows" data-rows><?php foreach ( (array) ( $d['videos'] ?? array() ) as $i => $v ) { cclb_p_video_row( 'videos', $i, $v ); } ?></div>
      <template data-template><?php cclb_p_video_row( 'videos', '__i__', array() ); ?></template>
      <button type="button" class="button" data-add>Add a video</button>
    </div>

	<?php submit_button( 'Save' ); ?>
  </form>

	<?php if ( ! empty( $hist ) ) : ?>
  <hr>
  <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('Go back to the version before the last save? The version on the website will change immediately.');">
    <input type="hidden" name="action" value="cclb_parish_restore">
	<?php wp_nonce_field( 'cclb_parish_restore' ); ?>
    <p>Saved something wrong? <button class="button">Undo the last save</button></p>
  </form>
	<?php endif; ?>
</div>
	<?php
}

/* ------------------------------------------------------------------- save */

function cclb_p_text( $v, $max = 300 ) {
	return mb_substr( trim( sanitize_text_field( wp_unslash( (string) $v ) ) ), 0, $max );
}

function cclb_p_save_history( $old ) {
	$h   = get_option( 'cclb_parish_history', array() );
	$h[] = array( 'at' => time(), 'by' => wp_get_current_user()->user_login, 'data' => $old );
	update_option( 'cclb_parish_history', array_slice( $h, -10 ), false );
}

function cclb_p_parse_lines( $raw, $cols, &$errors, $fund ) {
	$rows = array();
	foreach ( preg_split( '/\R/', (string) wp_unslash( $raw ) ) as $n => $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		$c = array_map( 'trim', explode( '|', $line ) );
		if ( count( $c ) !== $cols ) {
			$errors[] = "$fund, line " . ( $n + 1 ) . ": expected $cols parts separated by |, not saved: $line";
			continue;
		}
		$c = array_map( 'sanitize_text_field', $c );
		$num = preg_replace( '/\D/', '', $c[ $cols - 1 ] );
		if ( 10 !== strlen( $num ) ) {
			$errors[] = "$fund, line " . ( $n + 1 ) . ": the account number must be 10 digits, not saved: $line";
			continue;
		}
		$c[ $cols - 1 ] = $num;
		$rows[]         = $c;
	}
	return $rows;
}

/** A page cache would keep showing the old details after a save. LiteSpeed Cache listens for this action; other caches ignore it. */
function cclb_p_purge_cache() {
	do_action( 'litespeed_purge_all' );
}

/** The YouTube address as a plain embed address, or '' (with a message) if it is not a YouTube address. */
function cclb_p_youtube( $raw, &$errors ) {
	$raw = trim( esc_url_raw( wp_unslash( (string) $raw ) ) );
	if ( '' === $raw ) {
		return '';
	}
	$id = function_exists( 'cclb_yt_id' ) ? cclb_yt_id( $raw ) : '';
	if ( '' === $id ) {
		$errors[] = 'Video address not saved (use a YouTube address, e.g. https://www.youtube.com/watch?v=ID): ' . $raw;
		return '';
	}
	return 'https://www.youtube.com/embed/' . $id;
}

function cclb_p_focus_clean( $v ) {
	$v = trim( wp_unslash( (string) $v ) );
	return preg_match( '/^\d{1,3}% \d{1,3}%$/', $v ) ? ( '50% 50%' === $v ? '' : $v ) : '';
}

function cclb_p_image_id( $v ) {
	$id = (int) $v;
	return ( $id > 0 && wp_attachment_is_image( $id ) ) ? $id : 0;
}

/**
 * Photos chosen before the theme existed have no cclb-* sizes. Build them for this one photo,
 * so the page never has to send the original. Cheap when the sizes already exist.
 */
function cclb_p_ensure_sizes( $id, $hero = false ) {
	$meta = wp_get_attachment_metadata( $id );
	if ( ! is_array( $meta ) || empty( $meta['width'] ) ) {
		return;
	}
	$missing = ( (int) $meta['width'] > 800 && empty( $meta['sizes']['cclb-800'] ) )
		|| ( $hero && (int) $meta['width'] >= 900 && (int) ( $meta['height'] ?? 0 ) >= 1350 && empty( $meta['sizes']['cclb-hero-tall'] ) );
	if ( ! $missing ) {
		return;
	}
	$file = get_attached_file( $id );
	if ( ! $file || ! file_exists( $file ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore
	}
	$new = wp_generate_attachment_metadata( $id, $file );
	if ( is_array( $new ) && ! empty( $new ) ) {
		wp_update_attachment_metadata( $id, $new );
	}
}

/** Warn when the file a visitor will download is heavier than the budget. */
function cclb_p_weight_check( $id, $size, $limit_kb, $label, &$errors ) {
	$meta = wp_get_attachment_metadata( $id );
	$kb   = isset( $meta['sizes'][ $size ]['filesize'] ) ? round( $meta['sizes'][ $size ]['filesize'] / 1024 ) : 0;
	if ( $kb > $limit_kb ) {
		$errors[] = $label . ' is saved, but its file is ' . $kb . ' KB and visitors on mobile data will wait for it. Aim for under ' . $limit_kb . ' KB: pick a simpler photo, or a tighter crop.';
	}
}

function cclb_p_save_media( $r, $old, &$errors ) {
	$prev  = (array) ( $old['media'] ?? array() );
	$in    = (array) ( $r['media'] ?? array() );
	$out   = array();
	$slots = array(
		'hero'         => array( 'Top of the home page', false, 120, 'cclb-1280' ),
		'week'         => array( 'Photo beside the parish week', true, 80, 'cclb-800' ),
		'door_give'    => array( '"Give" row photo', false, 40, 'cclb-480' ),
		'door_harvest' => array( '"Harvest" row photo', false, 40, 'cclb-480' ),
		'visit'        => array( 'Photo under Visit', true, 80, 'cclb-800' ),
	);
	foreach ( $slots as $key => $def ) {
		$row = (array) ( $in[ $key ] ?? array() );
		$id  = cclb_p_image_id( $row['id'] ?? 0 );
		$alt = $def[1] ? cclb_p_text( $row['alt'] ?? '', 160 ) : '';
		if ( $id && $def[1] && '' === $alt ) {
			$errors[] = $def[0] . ' was not saved: describe what it shows first (people who cannot see the photo hear this).';
			$out[ $key ] = (array) ( $prev[ $key ] ?? array( 'id' => 0 ) );
			continue;
		}
		$item = array( 'id' => $id, 'focus' => cclb_p_focus_clean( $row['focus'] ?? '' ) );
		if ( $def[1] ) {
			$item['alt'] = $id ? $alt : '';
		}
		if ( $id ) {
			cclb_p_ensure_sizes( $id, 'hero' === $key );
			cclb_p_weight_check( $id, $def[3], $def[2], $def[0], $errors );
		}
		$out[ $key ] = $item;
	}
	$v   = (array) ( $in['visit_video'] ?? array() );
	$url = cclb_p_youtube( $v['url'] ?? '', $errors );
	$out['visit_video'] = array(
		'url'     => $url,
		'title'   => $url ? cclb_p_text( $v['title'] ?? '', 120 ) : '',
		'caption' => $url ? cclb_p_text( $v['caption'] ?? '', 160 ) : '',
		'credit'  => $url ? cclb_p_text( $v['credit'] ?? '', 80 ) : '',
	);
	return $out;
}

function cclb_p_rotate_options() {
	return array( 'hour' => 'Every hour', 'day' => 'Every day', 'off' => 'Off (newest 6)' );
}

function cclb_p_save_videos( $r, &$errors ) {
	$videos = array();
	foreach ( (array) ( $r['videos'] ?? array() ) as $v ) {
		$url = cclb_p_youtube( $v['video'] ?? '', $errors );
		if ( ! $url ) {
			continue;
		}
		$alt = cclb_p_text( $v['alt'] ?? '', 160 );
		if ( '' === $alt ) {
			$errors[] = 'A video was not saved because it has no description. Add one (it is also the caption) and save again.';
			continue;
		}
		$videos[] = array(
			'video'  => $url,
			'alt'    => $alt,
			'credit' => cclb_p_text( $v['credit'] ?? '', 80 ),
			'album'  => trim( preg_replace( '/\s+/u', ' ', cclb_p_text( $v['album'] ?? '', 60 ) ) ),
			'added'  => (int) ( $v['added'] ?? 0 ) ?: time(),
		);
	}
	usort( $videos, fn( $a, $b ) => $b['added'] <=> $a['added'] );
	return $videos;
}

add_action( 'admin_post_cclb_parish_save', function () {
	if ( ! current_user_can( CCLB_PARISH_CAP ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'cclb_parish_save' );
	$old    = cclb_p_current();
	$r      = $_POST; // phpcs:ignore WordPress.Security.NonceVerification -- checked above.
	$errors = array();
	$new    = $old;

	foreach ( array( 'phone', 'address', 'address_h', 'office', 'holiday' ) as $k ) {
		$new[ $k ] = cclb_p_text( $r[ $k ] ?? '' );
	}
	$new['email']     = sanitize_email( wp_unslash( $r['email'] ?? '' ) ) ?: $old['email'];
	$new['maps_url']  = esc_url_raw( wp_unslash( $r['maps_url'] ?? '' ) );
	$new['instagram'] = esc_url_raw( wp_unslash( $r['instagram'] ?? '' ) );
	$new['youtube']   = esc_url_raw( wp_unslash( $r['youtube'] ?? '' ) );

	// Week: keep the seven fixed day names, replace the lines.
	$week = array();
	foreach ( $old['week'] as $di => $day ) {
		$slots = array();
		foreach ( (array) ( $r['week'][ $di ] ?? array() ) as $s ) {
			$time = cclb_p_text( $s['time'] ?? '', 40 );
			$type = in_array( $s['type'] ?? '', array( 'mass', 'prep', 'other', 'quiet' ), true ) ? $s['type'] : 'other';
			$at   = preg_match( '/^\d{2}:\d{2}$/', (string) ( $s['at'] ?? '' ) ) ? $s['at'] : '';
			if ( '' === $time && '' === cclb_p_text( $s['label'] ?? '' ) ) {
				continue;
			}
			if ( 'mass' === $type && '' === $at ) {
				$errors[] = $day[0] . ': the Mass at "' . $time . '" has no start time, so it is not counted for "Next Mass". Set the start time and save again.';
			}
			$slots[] = array( $time, cclb_p_text( $s['label'] ?? '', 80 ), $type, $at );
		}
		$week[ $di ] = array( $day[0], $slots );
	}
	$new['week'] = $week;

	$month = array();
	foreach ( (array) ( $r['month'] ?? array() ) as $m ) {
		$a = cclb_p_text( $m['a'] ?? '', 120 );
		if ( '' !== $a ) {
			$month[] = array( $a, cclb_p_text( $m['b'] ?? '', 160 ) );
		}
	}
	$new['month'] = $month;

	// Giving.
	$funds = array();
	foreach ( (array) ( $r['giving_funds'] ?? array() ) as $f ) {
		$name = cclb_p_text( $f['name'] ?? '', 120 );
		if ( '' === $name ) {
			continue;
		}
		$id  = sanitize_key( $f['id'] ?? '' ) ?: sanitize_key( $name );
		$fnd = array( 'id' => $id, 'name' => $name, 'tag' => cclb_p_text( $f['tag'] ?? '', 40 ), 'blurb' => cclb_p_text( $f['blurb'] ?? '', 200 ) );
		if ( 'societies' === ( $f['mode'] ?? '' ) ) {
			$fnd['societies'] = cclb_p_parse_lines( $f['lines'] ?? '', 4, $errors, $name );
		} else {
			$fnd['accounts'] = cclb_p_parse_lines( $f['lines'] ?? '', 3, $errors, $name );
		}
		if ( empty( $fnd['accounts'] ) && empty( $fnd['societies'] ) ) {
			$errors[] = $name . ': no valid account, so this fund was not saved.';
			continue;
		}
		$funds[] = $fnd;
	}
	if ( $funds ) {
		$ids = wp_list_pluck( $funds, 'id' );
		$def = sanitize_key( $r['giving_default'] ?? '' );
		$new['giving'] = array(
			'default_fund' => in_array( $def, $ids, true ) ? $def : $ids[0],
			'whatsapp'     => preg_replace( '/\D/', '', (string) ( $r['giving_whatsapp'] ?? '' ) ) ?: $old['giving']['whatsapp'],
			'funds'        => $funds,
		);
	} else {
		$errors[] = 'No valid funds were found, so the Giving section was left as it was.';
	}

	$new['harvest_on'] = ! empty( $r['harvest_on'] );

	$new['media']   = cclb_p_save_media( $r, $old, $errors );
	$new['videos']  = cclb_p_save_videos( $r, $errors );
	$rotate         = (string) ( $r['gallery_rotate'] ?? '' );
	$new['gallery_rotate'] = isset( cclb_p_rotate_options()[ $rotate ] ) ? $rotate : 'hour';

	cclb_p_save_history( get_option( 'cclb_parish', array() ) );
	update_option( 'cclb_parish', $new, false );
	cclb_p_purge_cache();
	update_option( 'cclb_parish_meta', array( 'by' => wp_get_current_user()->display_name, 'at' => time() ), false );

	$msgs = array( array( 'success', 'Saved. The website now shows these details.' ) );
	foreach ( $errors as $e ) {
		$msgs[] = array( 'warning', $e );
	}
	set_transient( 'cclb_parish_notice_' . get_current_user_id(), $msgs, 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=cclb-parish' ) );
	exit;
} );

add_action( 'admin_post_cclb_parish_restore', function () {
	if ( ! current_user_can( CCLB_PARISH_CAP ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'cclb_parish_restore' );
	$h = get_option( 'cclb_parish_history', array() );
	if ( $h ) {
		$last = array_pop( $h );
		// Versions saved before 0.4.0 know nothing of these: keep the current ones.
		$last['data'] = (array) $last['data'] + array_intersect_key( (array) get_option( 'cclb_parish', array() ), array( 'videos' => 1, 'gallery_rotate' => 1 ) );
		update_option( 'cclb_parish', $last['data'], false );
		cclb_p_purge_cache();
		update_option( 'cclb_parish_history', $h, false );
		update_option( 'cclb_parish_meta', array( 'by' => wp_get_current_user()->display_name . ' (undo)', 'at' => time() ), false );
		set_transient( 'cclb_parish_notice_' . get_current_user_id(), array( array( 'success', 'Went back to the version before the last save.' ) ), 60 );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=cclb-parish' ) );
	exit;
} );
