<?php
/**
 * Query API: Better_Search_Query class
 *
 * @package Better_Search
 * @subpackage Better_Search_Query
 * @since 3.0.0
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

use WebberZone\Better_Search\Hosted_Mode;
use WebberZone\Better_Search\Main;
use WebberZone\Better_Search\Util\Hook_Registry;

if ( ! class_exists( 'Better_Search_Query' ) ) :
	/**
	 * Query API: Better_Search_Query class.
	 *
	 * @since 3.0.0
	 */
	class Better_Search_Query extends WP_Query {

		/**
		 * Identity passed only to an authorized query.
		 *
		 * @var object|null
		 */
		private static ?object $hosted_token = null;

		/**
		 * Run an authorized hosted search. Null asks the caller to use native search.
		 *
		 * @since 4.7.2
		 * @param string $term       Search term.
		 * @param int    $limit      Page size, between 1 and 50.
		 * @param int    $page       Page number.
		 * @param int    $product_id Optional local product term ID.
		 * @param int    $section_id Optional local section term ID.
		 * @return self|null Nonempty result page or native fallback.
		 */
		public static function hosted_kb( string $term, int $limit = 10, int $page = 1, int $product_id = 0, int $section_id = 0 ): ?self {
			if ( ! Hosted_Mode::authorized() || '' === trim( $term, " \f\n\r\t\v\x00" ) || strlen( $term ) > 500 ) {
				return null;
			}
			$table = Main::get_instance()->pro->custom_tables->table_manager ?? null;
			if ( ! $table || ! $table->is_table_installed( $table->content_table ) ) {
				return null;
			}
			$tax = array();
			foreach ( array(
				'wzkb_product'  => $product_id,
				'wzkb_category' => $section_id,
			) as $taxonomy => $id ) {
				if ( $id > 0 ) {
					$tax[] = array(
						'taxonomy' => $taxonomy,
						'field'    => 'term_id',
						'terms'    => array( $id ),
					);
				}
			}
			self::$hosted_token = self::$hosted_token ?? new \stdClass();
			$blog_id            = get_current_blog_id();
			try {
				$query = new self(
					array(
						's'              => $term,
						'blog_id'        => $blog_id,
						'post_type'      => 'wz_knowledgebase',
						'posts_per_page' => min( 50, max( 1, $limit ) ),
						'paged'          => max( 1, $page ),
						'tax_query'      => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Preserve the caller's product and section restrictions.
					),
					self::$hosted_token
				);
			} catch ( \Throwable $error ) {
				return null;
			}
			global $wpdb;
			if ( ! $query->posts || '' !== $wpdb->last_error || get_current_blog_id() !== $blog_id || ms_is_switched() ) {
				return null;
			}
			foreach ( $query->posts as $post ) {
				if ( ! $post instanceof WP_Post || 'wz_knowledgebase' !== $post->post_type || 'publish' !== $post->post_status
					|| '' !== $post->post_password || ( isset( $post->blog_id ) && (int) $post->blog_id !== $blog_id ) ) {
					return null;
				}
			}
			return $query;
		}

		/**
		 * Check the internal object used between the query factory and ranking core.
		 *
		 * @param object|null $token Candidate token.
		 * @return bool Whether it was issued by the factory.
		 */
		public static function owns_hosted_token( ?object $token ): bool {
			return null !== $token && self::$hosted_token === $token;
		}

		/**
		 * Main constructor.
		 *
		 * @since 3.0.0
		 *
		 * @param array|string $args  The Query variables. Accepts an array or a query string.
		 * @param object|null  $token Internal hosted query token.
		 */
		public function __construct( $args = array(), ?object $token = null ) {
			if ( Hosted_Mode::enabled() && ! self::owns_hosted_token( $token ) ) {
				$this->posts = array();
				return;
			}
			$args       = wp_parse_args( $args, array( 'is_better_search_loaded' => true ) );
			$core_query = new Better_Search_Core_Query( $args, $token );
			$core_query->set_owner( $this );

			Hook_Registry::add_filter( 'pre_get_posts', array( $core_query, 'pre_get_posts' ), 10 );
			Hook_Registry::add_filter( 'posts_fields', array( $core_query, 'posts_fields' ), 10, 2 );
			Hook_Registry::add_filter( 'posts_join', array( $core_query, 'posts_join' ), 10, 2 );
			Hook_Registry::add_filter( 'posts_search', array( $core_query, 'posts_search' ), 10, 2 );
			Hook_Registry::add_filter( 'posts_where', array( $core_query, 'posts_where' ), 10, 2 );
			Hook_Registry::add_filter( 'posts_distinct', array( $core_query, 'posts_distinct' ), 10, 2 );
			Hook_Registry::add_filter( 'posts_orderby', array( $core_query, 'posts_orderby' ), 10, 2 );
			Hook_Registry::add_filter( 'posts_groupby', array( $core_query, 'posts_groupby' ), 10, 2 );
			Hook_Registry::add_filter( 'posts_clauses', array( $core_query, 'posts_clauses' ), 10, 2 );
			Hook_Registry::add_filter( 'posts_request', array( $core_query, 'posts_request' ), 10, 2 );
			Hook_Registry::add_filter( 'better_search_query_posts_request', array( $core_query, 'set_topscore' ), 99999, 3 );
			Hook_Registry::add_filter( 'posts_pre_query', array( $core_query, 'posts_pre_query' ), 10, 2 );
			Hook_Registry::add_filter( 'the_posts', array( $core_query, 'the_posts' ), 10, 2 );

			try {
				parent::__construct( $core_query->query_args );
			} finally {
				// Remove filters after use.
				Hook_Registry::remove_filter( 'pre_get_posts', array( $core_query, 'pre_get_posts' ) );
				Hook_Registry::remove_filter( 'posts_fields', array( $core_query, 'posts_fields' ) );
				Hook_Registry::remove_filter( 'posts_join', array( $core_query, 'posts_join' ) );
				Hook_Registry::remove_filter( 'posts_search', array( $core_query, 'posts_search' ) );
				Hook_Registry::remove_filter( 'posts_where', array( $core_query, 'posts_where' ) );
				Hook_Registry::remove_filter( 'posts_distinct', array( $core_query, 'posts_distinct' ) );
				Hook_Registry::remove_filter( 'posts_orderby', array( $core_query, 'posts_orderby' ) );
				Hook_Registry::remove_filter( 'posts_groupby', array( $core_query, 'posts_groupby' ) );
				Hook_Registry::remove_filter( 'posts_clauses', array( $core_query, 'posts_clauses' ) );
				Hook_Registry::remove_filter( 'posts_request', array( $core_query, 'posts_request' ) );
				Hook_Registry::remove_filter( 'better_search_query_posts_request', array( $core_query, 'set_topscore' ), 99999 );
				Hook_Registry::remove_filter( 'posts_pre_query', array( $core_query, 'posts_pre_query' ) );
				Hook_Registry::remove_filter( 'the_posts', array( $core_query, 'the_posts' ) );
			}
		}
	}
endif;
