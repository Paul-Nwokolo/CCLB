<?php
/** Photos: every photo and video from the parish, by album. Slug "photos". Items come from cclb_pool() (inc/media.php). */
defined( 'ABSPATH' ) || exit;
$p     = cclb_parish();
$paged = max( 1, (int) get_query_var( 'paged' ) );
if ( $paged > cclb_photos_pages() ) {
	wp_safe_redirect( get_permalink(), 302 );
	exit;
}
cclb_page(
	'Photos' . ( $paged > 1 ? ", page $paged" : '' ) . ' | ' . $p['name'],
	"Photos and videos from parish life at the Catholic Church of the Lord\u{2019}s Baptism, Osapa, Lekki.",
	array( 'current' => 'Photos' )
);
get_header();
echo cclb_surface( 'inner', 'Parish life', 'Photos from', 'the parish', '<p class="lede">Masses, feasts and the people of the parish, newest first.</p>' ); // phpcs:ignore
echo cclb_photos_list( $paged ); // phpcs:ignore
get_footer();
