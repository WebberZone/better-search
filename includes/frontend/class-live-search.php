<?php
/**
 * Functions dealing with live search.
 *
 * @package   Better_Search
 */

namespace WebberZone\Better_Search\Frontend;

use WebberZone\Better_Search\Feature_Manager;
use WebberZone\Better_Search\Util\Hook_Registry;

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class Live_Search
 *
 * @since 4.0.0
 */
class Live_Search {

	/**
	 * Constructor to initialize the class.
	 */
	public function __construct() {
		if ( ! Feature_Manager::is_enabled( 'live_search' ) ) {
			return;
		}

		Hook_Registry::add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		Hook_Registry::add_action( 'wp_ajax_bsearch_live_search', array( $this, 'live_search' ) );
		Hook_Registry::add_action( 'wp_ajax_nopriv_bsearch_live_search', array( $this, 'live_search' ) );
	}

	/**
	 * Enqueue the live search script.
	 */
	public function enqueue_scripts() {
		$minimize  = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';
		$min_chars = self::get_min_chars();

		wp_enqueue_script(
			'bsearch-live-search',
			plugins_url( 'includes/js/better-search-live-search' . $minimize . '.js', BETTER_SEARCH_PLUGIN_FILE ),
			array(),
			BETTER_SEARCH_VERSION,
			true
		);
		wp_localize_script(
			'bsearch-live-search',
			'bsearch_live_search',
			array(
				'ajax_url'   => admin_url( 'admin-ajax.php' ),
				'language'   => Language_Handler::get_trp_current_language(),
				'min_length' => $min_chars,
				'strings'    => array(
					'no_results'         => __( 'No results found', 'better-search' ),
					'searching'          => __( 'Searching...', 'better-search' ),
					'min_chars'          => sprintf(
						/* translators: %d is the minimum number of characters required to search */
						_n( 'Please enter at least %d character to search', 'Please enter at least %d characters to search', $min_chars, 'better-search' ),
						$min_chars
					),
					'suggestions_closed' => __( 'Search suggestions closed', 'better-search' ),
					'back_to_search'     => __( 'Back to search', 'better-search' ),
					'back_to_input'      => __( 'Back to search input', 'better-search' ),
					'error_loading'      => __( 'Error loading search results', 'better-search' ),
					'no_suggestions'     => __( 'No search suggestions found', 'better-search' ),
					/* translators: %d is the number of suggestions found */
					'suggestions_found'  => __( '%d search suggestions found. Use up and down arrow keys to navigate.', 'better-search' ),
					/* translators: %s is the destination being navigated to */
					'navigating_to'      => __( 'Navigating to %s', 'better-search' ),
					'submitting_search'  => __( 'Submitting search', 'better-search' ),
					/* translators: %1$d is the current result number, %2$d is the total number of results */
					'result_position'    => __( 'Result %1$d of %2$d', 'better-search' ),
					/* translators: %s is the post title */
					'view_post'          => __( 'View post: %s', 'better-search' ),
				),
			)
		);

		wp_enqueue_style(
			'bsearch-live-search-style',
			plugins_url( 'includes/frontend/css/bsearch-live-search' . $minimize . '.css', BETTER_SEARCH_PLUGIN_FILE ),
			array(),
			BETTER_SEARCH_VERSION
		);
	}

	/**
	 * Get the minimum query length for live search.
	 *
	 * @since 4.6.2
	 *
	 * @return int Minimum number of characters.
	 */
	public static function get_min_chars() {
		$min_chars = (int) \bsearch_get_option( 'min_char' );

		return $min_chars > 0 ? $min_chars : (int) \bsearch_get_default_option( 'min_char' );
	}

	/**
	 * Live search function.
	 */
	public function live_search() {
		$language     = Language_Handler::get_trp_ajax_language();
		$search_query = isset( $_POST['s'] ) ? sanitize_text_field( wp_unslash( $_POST['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$search_query = trim( mb_substr( $search_query, 0, 128 ), " \t\n\r\0\x0B" );

		// The minimum length was previously enforced only in the browser, so a crafted
		// one-character request still ran a full search on every keystroke.
		if ( '' === $search_query || mb_strlen( $search_query ) < self::get_min_chars() ) {
			wp_send_json( array() );
		}

		// Public live search is read-only and uses no session state, so it intentionally does not require a nonce.
		$product_requested = isset( $_POST['bsearch_woocommerce_search'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['bsearch_woocommerce_search'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		/**
		 * Supplies a cache revision when WooCommerce live search is available.
		 *
		 * @since 4.7.0
		 *
		 * @param string $product_version Cache revision. Empty disables product-only mode.
		 */
		$product_version = $product_requested ? (string) apply_filters( 'bsearch_woocommerce_live_search_version', '' ) : '';
		$product_search  = '' !== $product_version;
		$cache_suffix    = $product_search ? '|product|' . $product_version : '';

		$blog_id   = get_current_blog_id();
		$revisions = array( $blog_id => (string) get_option( 'bsearch_empty_results_version', '' ) );
		if ( is_multisite() && Feature_Manager::is_enabled( 'multisite_search' ) ) {
			$sites = wp_parse_id_list( get_site_option( 'better_search_selected_sites', array() ) );
			if ( in_array( $blog_id, $sites, true ) ) {
				foreach ( $sites as $site_id ) {
					if ( ! isset( $revisions[ $site_id ] ) ) {
						$revisions[ $site_id ] = (string) get_blog_option( $site_id, 'bsearch_empty_results_version', '' );
					}
				}
			}
		}

		// WordPress post cache cleanup also advances the per-site search revision.
		$cache_key = 'bsearch_ls_' . md5( $search_query . '|' . $language . '|' . get_locale() . '|' . wp_json_encode( $revisions ) . $cache_suffix );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			wp_send_json( $cached );
		}

		/**
		 * Filter the number of posts to show in the live search.
		 *
		 * @since 4.0.0
		 *
		 * @param int $posts_per_page Number of posts to show in the live search.
		 */
		$posts_per_page = (int) apply_filters( 'bsearch_live_search_posts_per_page', 5 );

		$query = new \Better_Search_Query(
			array(
				'better_search_query'        => true,
				'bsearch_woocommerce_search' => $product_search ? 1 : 0,
				's'                          => $search_query,
				'posts_per_page'             => $posts_per_page,
				'post_type'                  => $product_search ? 'product' : wp_parse_list( \bsearch_get_option( 'post_types' ) ),
				'post_status'                => 'publish',
				'no_found_rows'              => ! $product_search,
			)
		);

		$results = array();
		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$title = html_entity_decode( get_the_title(), ENT_QUOTES, 'UTF-8' );
				$link  = (string) get_permalink();
				if ( $product_search ) {
					/**
					 * Filters a WooCommerce live search result's link.
					 *
					 * @since 4.7.0
					 *
					 * @param string        $link Product permalink.
					 * @param \WP_Post|null $post Product post.
					 */
					$link = (string) apply_filters( 'bsearch_woocommerce_live_search_result_url', $link, get_post() );
				}
				if ( '' !== $language ) {
					$title = Language_Handler::trp_translate_content( $title, $language );
					$link  = Language_Handler::trp_translate_url( $link, $language );
				}
				$results[] = array(
					'title' => $title,
					'link'  => $link,
				);
			}
		}
		wp_reset_postdata();

		$response = array(
			'results' => $results,
			'total'   => count( $results ),
			'query'   => $search_query,
		);

		/**
		 * Filters how long a live search response is cached, in seconds. 0 disables caching.
		 *
		 * @since 4.4.3
		 *
		 * @param int    $cache_time   Cache time in seconds.
		 * @param string $search_query The search query.
		 */
		$cache_time = (int) apply_filters( 'bsearch_live_search_cache_time', 5 * MINUTE_IN_SECONDS, $search_query );

		if ( $cache_time > 0 ) {
			set_transient( $cache_key, $response, $cache_time );
		}

		wp_send_json( $response );
	}
}
