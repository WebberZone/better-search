<?php
/**
 * Explicit search policy for managed knowledge bases.
 *
 * @package WebberZone\Better_Search
 */

namespace WebberZone\Better_Search;

defined( 'WPINC' ) || exit;

/**
 * Controls hosted query access independently of request query variables.
 */
final class Hosted_Mode {

	/**
	 * Check whether the platform requires explicit search.
	 *
	 * @return bool Whether hosted mode is active.
	 */
	public static function enabled(): bool {
		/**
		 * Disables implicit searches and public Better Search surfaces.
		 *
		 * @since 4.7.2
		 * @param bool $enabled Whether hosted mode is active.
		 */
		return (bool) apply_filters( 'bsearch_hosted_explicit_only', false );
	}

	/**
	 * Check the current site's server-side authorization for indexed KB search.
	 *
	 * @return bool Whether the current site can serve an explicit KB query.
	 */
	public static function authorized(): bool {
		if ( ! self::enabled() || ! is_multisite() || is_main_site() || ms_is_switched() || ! get_option( 'wz_posts_custom_tables_ready', false ) ) {
			return false;
		}

		/**
		 * Authorizes indexed KB search on the current site.
		 *
		 * The platform must verify this site's opt-in, eligibility and package.
		 * This is a server-side decision and must not be derived from request flags.
		 *
		 * @since 4.7.2
		 * @param bool $authorized Whether indexed search is authorized.
		 * @param int  $blog_id    Current site ID.
		 */
		return (bool) apply_filters( 'bsearch_hosted_kb_authorized', false, get_current_blog_id() );
	}
}
