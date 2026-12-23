<?php
/**
 * Hardening: do not give away who has an account on this site, and close XML-RPC.
 */
defined( 'ABSPATH' ) || exit;

/*
 * XML-RPC off. The `xmlrpc_enabled` filter alone only blocks the methods that need a login,
 * so the request is also refused outright (this covers pingbacks and system.multicall).
 */
add_filter( 'xmlrpc_enabled', '__return_false' );
if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
	status_header( 403 );
	exit;
}
add_filter( 'wp_headers', function ( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
} );

/*
 * No /wp/v2/users routes for anyone who cannot list users. A logged-in user keeps
 * /wp/v2/users/me (their own account only): the block editor saves its preferences there.
 */
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( current_user_can( 'list_users' ) ) {
		return $endpoints;
	}
	foreach ( array_keys( $endpoints ) as $route ) {
		if ( ! str_starts_with( $route, '/wp/v2/users' ) ) {
			continue;
		}
		if ( '/wp/v2/users/me' === $route && is_user_logged_in() ) {
			continue;
		}
		unset( $endpoints[ $route ] );
	}
	return $endpoints;
} );

/* No users sitemap (wp-sitemap-users-1.xml). */
add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}, 10, 2 );

/*
 * ?author=N goes to the home page for logged-out visitors. Priority 1: WordPress itself
 * redirects to /author/<login>/ at priority 10, which would reveal the name.
 */
add_action( 'template_redirect', function () {
	if ( isset( $_REQUEST['author'] ) && ! is_user_logged_in() ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( home_url( '/' ), 302 );
		exit;
	}
}, 1 );
