<?php
/**
 * Better_Search: Main search class.
 *
 * @package Better_Search
 * @subpackage Better_Search
 * @since 4.0.0
 */

use WebberZone\Better_Search\Feature_Manager;
use WebberZone\Better_Search\Hosted_Mode;
use WebberZone\Better_Search\Util\Cache;
use WebberZone\Better_Search\Util\Helpers;
use WebberZone\Better_Search\Util\Hook_Registry;

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Better_Search: Main search class.
 *
 * @since 4.0.0
 */
class Better_Search_Core_Query extends \WP_Query {

	/**
	 * Whether this core belongs to an authorized hosted query.
	 *
	 * @var bool
	 */
	private bool $hosted_kb = false;

	/**
	 * Blog ID.
	 *
	 * @since 3.0.0
	 * @var int[]
	 */
	public $blog_id;

	/**
	 * Flag to indicate if multiple blogs are being queried.
	 *
	 * @since 4.0.0
	 * @var bool
	 */
	public $multiple_blogs = false;

	/**
	 * Cache set flag.
	 *
	 * @since 3.0.0
	 * @var bool
	 */
	public $in_cache = false;

	/**
	 * Seamless mode flag.
	 *
	 * @since 3.0.0
	 * @var bool
	 */
	public $is_seamless_mode = false;

	/**
	 * Boolean mode flag.
	 *
	 * @since 3.0.0
	 * @var bool
	 */
	public $is_boolean_mode = false;

	/**
	 * Fulltext mode flag.
	 *
	 * @since 3.0.0
	 * @var bool
	 */
	public $use_fulltext = true;

	/**
	 * Property to track if custom tables should be used.
	 *
	 * @since 4.2.0
	 * @var bool
	 */
	public $use_custom_table = false;

	/**
	 * Whether post_excerpt/ct.excerpt was folded into the FULLTEXT MATCH clause.
	 *
	 * Set by Query_Modifier::query_posts_where_match() so the LIKE-based excerpt
	 * check can be skipped when it's redundant.
	 *
	 * @since 4.3.1
	 * @var bool
	 */
	public $excerpt_in_fulltext_match = false;

	/**
	 * Holds the search terms.
	 *
	 * @since 3.0.0
	 * @var array
	 */
	public $search_terms = array();

	/**
	 * Holds the terms matched against the non-FULLTEXT fields, once the search clause is built.
	 *
	 * @since 4.5.0
	 * @var string[]|null
	 */
	public $field_search_terms = null;

	/**
	 * Holds the search query.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public $search_query;

	/**
	 * Query vars, before parsing.
	 *
	 * @since 3.0.0
	 * @var array
	 */
	public $input_query_args = array();

	/**
	 * Query vars, after parsing.
	 *
	 * @since 3.0.0
	 * @var array
	 */
	public $query_args = array();

	/**
	 * Holds the array of stopwords.
	 *
	 * @since 3.0.0
	 * @var array
	 */
	public $stopwords = array();

	/**
	 * Holds the Top score.
	 *
	 * @since 3.0.0
	 * @var float
	 */
	public $topscore = 0;

	/**
	 * Holds the match SQL.
	 *
	 * @since 4.0.0
	 * @var string
	 */
	public $match_sql = '';

	/**
	 * Holds the array of post scores.
	 *
	 * @since 4.1.2
	 * @var array
	 */
	public $post_scores = array();

	/**
	 * The WP_Query instance these hooks belong to.
	 *
	 * Hooks are global, so a nested Better Search query fires every registered instance's callbacks,
	 * not only its own. Knowing the owner lets one-shot callbacks ignore other instances' queries.
	 *
	 * @since 4.5.0
	 *
	 * @var \WP_Query|null
	 */
	protected ?\WP_Query $owner = null;

	/**
	 * Declare which WP_Query instance this object's hooks serve.
	 *
	 * @since 4.5.0
	 *
	 * @param \WP_Query $query Owning query.
	 */
	public function set_owner( \WP_Query $query ): void {
		$this->owner = $query;
	}

	/**
	 * Whether a query reaching a callback is the one this instance was created for.
	 *
	 * Returns true when no owner was declared, so seamless mode and any direct use of this class
	 * keep behaving exactly as before.
	 *
	 * @since 4.5.0
	 *
	 * @param \WP_Query $query Query passed to the callback.
	 * @return bool True when the callback should act on this query.
	 */
	protected function owns_query( $query ): bool {
		return ! $this->owner instanceof \WP_Query || $query === $this->owner;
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
		$this->hosted_kb = Hosted_Mode::enabled() && Better_Search_Query::owns_hosted_token( $token );
		if ( Hosted_Mode::enabled() && ! $this->hosted_kb ) {
			return;
		}
		$this->prepare_query_args( $args );

		if ( ( $this->is_seamless_mode && is_main_query() && ! wp_is_serving_rest_request() ) ||
			! empty( $args['better_search_query'] ) ||
			! empty( $this->query_args['better_search_query'] )
		) {
			$this->hooks();
		}
	}

	/**
	 * Initialise search hooks.
	 *
	 * @since 3.0.0
	 */
	public function hooks() {

		if ( isset( $this->query_args['is_better_search_loaded'] ) && $this->query_args['is_better_search_loaded'] ) {
			return;
		}

		Hook_Registry::add_filter( 'pre_get_posts', array( $this, 'pre_get_posts' ), 10 );
		Hook_Registry::add_filter( 'posts_fields', array( $this, 'posts_fields' ), 10, 2 );
		Hook_Registry::add_filter( 'posts_join', array( $this, 'posts_join' ), 10, 2 );
		Hook_Registry::add_filter( 'posts_search', array( $this, 'posts_search' ), 10, 2 );
		Hook_Registry::add_filter( 'posts_where', array( $this, 'posts_where' ), 10, 2 );
		Hook_Registry::add_filter( 'posts_distinct', array( $this, 'posts_distinct' ), 10, 2 );
		Hook_Registry::add_filter( 'posts_orderby', array( $this, 'posts_orderby' ), 10, 2 );
		Hook_Registry::add_filter( 'posts_groupby', array( $this, 'posts_groupby' ), 10, 2 );
		Hook_Registry::add_filter( 'posts_clauses', array( $this, 'posts_clauses' ), 10, 2 );
		Hook_Registry::add_filter( 'posts_request', array( $this, 'posts_request' ), 10, 2 );
		Hook_Registry::add_filter( 'better_search_query_posts_request', array( $this, 'set_topscore' ), 99999, 3 );
		Hook_Registry::add_filter( 'posts_pre_query', array( $this, 'posts_pre_query' ), 10, 2 );
		Hook_Registry::add_filter( 'the_posts', array( $this, 'the_posts' ), 10, 2 );
	}

	/**
	 * Prepare the query variables.
	 *
	 * @since 3.0.0
	 * @see WP_Query::parse_query()
	 * @see \WebberZone\Better_Search\Admin\Settings::get_registered_settings()
	 *
	 * @param string|array $args {
	 *     Optional. Array or string of Query parameters.
	 *
	 *     @type array|int[]  $blog_id          An array or comma-separated string of blog IDs.
	 *     @type array|int[]  $include_cat_ids  An array or comma-separated string of category/custom taxonomy term_taxonomy_ids.
	 *     @type array|int[]  $include_post_ids An array or comma-separated string of post IDs.
	 *     @type int          $how_old          How old should published posts be?
	 *     @type bool         $bydate           Sort by date?
	 *     @type int          $offset           Offset for pagination.
	 *     @type bool         $is_nested_query  Whether the query is nested.
	 * }
	 */
	public function prepare_query_args( $args = array() ) {

		$bsearch_settings = bsearch_get_settings();

		$defaults = array(
			'blog_id'          => get_current_blog_id(),
			'include_cat_ids'  => 0,
			'include_post_ids' => 0,
			'how_old'          => 0,
			'bydate'           => 0,
			'offset'           => 0,
			'is_nested_query'  => false,
		);
		$defaults = array_merge( $defaults, bsearch_settings_defaults(), (array) $bsearch_settings );
		$args     = wp_parse_args( $args, $defaults );
		$args     = Helpers::parse_wp_query_arguments( $args );

		// Set necessary variables.
		$args['better_search_query'] = true;
		$args['suppress_filters']    = false;
		$args['ignore_sticky_posts'] = true;

		// Store query args before we manipulate them.
		$this->input_query_args = $args;

		/**
		 * Applies filters to the query arguments before executing the query.
		 *
		 * This function allows developers to modify the query arguments before the query is executed.
		 *
		 * @since 4.0.0
		 *
		 * @param array                                         $args           The query arguments.
		 * @param \WP_Term|\WP_Post_Type|\WP_Post|\WP_User|null $queried_object The queried object.
		 */
		$args = apply_filters( 'better_search_query_args_before', $args, get_queried_object() );

		// Set some class variables.
		$search_query = isset( $args['s'] ) ? $args['s'] : '';
		$this->set_class_variables( $search_query );

		// In seamless mode, check for post_type from the parsed request if not already in args.
		if ( empty( $args['post_type'] ) && isset( $GLOBALS['wp_query'] ) && $GLOBALS['wp_query'] instanceof \WP_Query ) {
			$post_type_param = get_query_var( 'post_type' );
			if ( ! empty( $post_type_param ) ) {
				$args['post_type'] = is_array( $post_type_param ) ? array_map( 'sanitize_key', $post_type_param ) : sanitize_key( $post_type_param );
			}
		}

		// Set the number of posts to be retrieved. Use posts_per_page if set else use limit.
		$args['posts_per_page'] = empty( $args['posts_per_page'] ) ? $args['limit'] : $args['posts_per_page'];

		// If offset is set to 0 and paged is greater then unset offset.
		if ( 0 === $args['offset'] && isset( $args['paged'] ) && $args['paged'] > 1 ) {
			unset( $args['offset'] );
		}

		// Set the post types.
		// Check if we have post_type (singular) or post_types (plural) parameters.
		$post_types = array();

		// Handle post_type (singular) - WordPress standard parameter (takes priority).
		if ( ! empty( $args['post_type'] ) ) {
			$post_types = is_array( $args['post_type'] ) ? $args['post_type'] : array( $args['post_type'] );
		} elseif ( ! empty( $args['post_types'] ) ) {
			if ( is_array( $args['post_types'] ) ) {
				$post_types = $args['post_types'];
			} elseif ( false === strpos( $args['post_types'], '=' ) ) {
				$post_types = explode( ',', $args['post_types'] );
			} else {
				parse_str( $args['post_types'], $post_types );  // Save post types in $post_types variable.
			}
		}

		// If post_types is empty or if we want all the post types.
		if ( empty( $post_types ) || in_array( 'any', $post_types, true ) ) {
			$post_types = wp_parse_list( bsearch_get_option( 'post_types' ) );
		}

		// Restrict to searchable post types so request input cannot pull in revisions or other internal types.
		$post_types = self::get_allowed_post_types( $post_types );

		/**
		 * Filter the post_types passed to the query.
		 *
		 * @since 3.0.0
		 *
		 * @param array   $post_types  Array of post types to filter by.
		 * @param array   $args        Arguments array.
		 */
		$args['post_type'] = apply_filters( 'better_search_query_post_types', $post_types, $args );

		// Parse the blog_id argument to get an array of IDs.
		$this->blog_id = wp_parse_id_list( $args['blog_id'] );
		if ( is_multisite() ) {
			if ( count( $this->blog_id ) > 1 || ( 1 === count( $this->blog_id ) && get_current_blog_id() !== (int) $this->blog_id[0] ) ) {
				$this->multiple_blogs = true;
			}
		}

		// Tax Query.
		if ( ! empty( $args['tax_query'] ) && is_array( $args['tax_query'] ) ) {
			$tax_query = $args['tax_query'];
		} else {
			$tax_query = array();
		}

		if ( ! empty( $args['include_cat_ids'] ) ) {
			$tax_query[] = array(
				'field'            => 'term_taxonomy_id',
				'terms'            => wp_parse_id_list( $args['include_cat_ids'] ),
				'include_children' => false,
			);
		}

		if ( ! empty( $args['exclude_categories'] ) ) {
			$tax_query[] = array(
				'field'            => 'term_taxonomy_id',
				'terms'            => wp_parse_id_list( $args['exclude_categories'] ),
				'operator'         => 'NOT IN',
				'include_children' => false,
			);
		}

		/**
		 * Filter the tax_query passed to the query.
		 *
		 * @since 3.0.0
		 *
		 * @param array $tax_query Array of tax_query parameters.
		 * @param array $args      Arguments array.
		 */
		$tax_query = apply_filters( 'better_search_query_tax_query', $tax_query, $args );

		// Add a relation key if more than one $tax_query.
		if ( count( $tax_query ) > 1 ) {
			$tax_query['relation'] = 'AND';
		}

		// Add a relation key if more than one $tax_query.
		if ( count( $tax_query ) > 1 && ! isset( $tax_query['relation'] ) ) {
			/**
			 * Filter the tax_query relation parameter.
			 *
			 * @since 4.0.0
			 *
			 * @param string  $relation The logical relationship between each inner taxonomy array when there is more than one. Default is 'AND'.
			 * @param array   $args     Arguments array.
			 */
			$tax_query['relation'] = apply_filters( 'better_search_query_tax_query_relation', 'AND', $args );
		}

		$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query

		// Set date_query.
		$date_query = array(
			array(
				'after'     => ( 0 === absint( $args['how_old'] ) ) ? '' : gmdate( 'Y-m-d', strtotime( current_time( 'mysql' ) ) - ( absint( $args['how_old'] ) * DAY_IN_SECONDS ) ),
				'before'    => current_time( 'mysql' ),
				'inclusive' => true,
			),
		);

		/**
		 * Filter the date_query passed to WP_Query.
		 *
		 * @since 3.2.2
		 *
		 * @param array   $date_query Array of date parameters to be passed to WP_Query.
		 * @param array   $args       Arguments array.
		 */
		$args['date_query'] = apply_filters( 'better_search_query_date_query', $date_query, $args );

		// Meta Query.
		if ( ! empty( $args['meta_query'] ) && is_array( $args['meta_query'] ) ) {
			$meta_query = $args['meta_query'];
		} else {
			$meta_query = array();
		}

		/**
		 * Filter the meta_query passed to WP_Query.
		 *
		 * @since 3.2.2
		 *
		 * @param mixed   $meta_query Array of meta_query parameters.
		 * @param array   $args       Arguments array.
		 */
		$meta_query = apply_filters( 'better_search_query_meta_query', $meta_query, $args ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query

		// Validate meta_query structure.
		if ( ! is_array( $meta_query ) ) {
			$meta_query = array();
		}

		// Add a relation key if more than one $meta_query and if 'relation' is not already set.
		if ( count( $meta_query ) > 1 && ! isset( $meta_query['relation'] ) ) {
			/**
			 * Filter the meta_query relation parameter.
			 *
			 * @since 3.2.2
			 *
			 * @param string  $relation The logical relationship between each inner meta_query array when there is more than one. Default is 'AND'.
			 * @param array   $args     Arguments array.
			 */
			$meta_query['relation'] = apply_filters( 'better_search_query_meta_query_relation', 'AND', $args );
		}

		$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query

		// Set post_status. Only attachments use inherit; revisions do too, which is why they never reach post_type.
		$default_status = in_array( 'attachment', (array) $args['post_type'], true ) ? array( 'publish', 'inherit' ) : array( 'publish' );

		// On the front end, users who cannot see others' unpublished posts get public statuses only, plus
		// inherit for attachments. Admin searches keep WordPress's own status and capability handling.
		if ( ! empty( $args['post_status'] ) && ! is_admin() && ! current_user_can( 'edit_others_posts' ) ) {
			$allowed             = array_merge( array_values( get_post_stati( array( 'public' => true ) ) ), array_diff( $default_status, array( 'publish' ) ) );
			$args['post_status'] = array_values( array_intersect( wp_parse_list( $args['post_status'] ), $allowed ) );
		}

		if ( empty( $args['post_status'] ) ) {
			$args['post_status'] = $default_status;
		}

		// Set post__not_in for WP_Query using exclude_post_ids.
		$exclude_post_ids = empty( $args['exclude_post_ids'] ) ? array() : wp_parse_id_list( $args['exclude_post_ids'] );

		/**
		 * Filters the post IDs excluded from search results.
		 *
		 * @since 3.0.0
		 *
		 * @param int[] $exclude_post_ids Array of post IDs to exclude.
		 * @param array $args             Query variables.
		 */
		$exclude_post_ids = apply_filters( 'bsearch_exclude_post_ids', $exclude_post_ids, $args );

		$args['post__not_in'] = $exclude_post_ids;

		// Unset what we don't need.
		$args = self::unset_unnecessary_args( $args );

		/**
		 * Filters the arguments of the query.
		 *
		 * @since 4.0.0
		 * @since 4.2.0 Added $instance parameter.
		 *
		 * @param array                   $args  Array of arguments.
		 * @param Better_Search_Core_Query $query The Better_Search instance (passed by reference).
		 */
		$this->query_args = apply_filters_ref_array( 'better_search_query_args', array( $args, &$this ) );
		if ( $this->hosted_kb ) {
			$this->blog_id        = array( get_current_blog_id() );
			$this->multiple_blogs = false;
			$this->query_args     = array_replace(
				$this->query_args,
				array(
					'blog_id'                 => $this->blog_id,
					'post_type'               => 'wz_knowledgebase',
					'post_status'             => 'publish',
					'has_password'            => false,
					'exclude_protected_posts' => true,
					'cache'                   => false,
					'cache_results'           => false,
				)
			);
		}
	}

	/**
	 * Restrict requested post types to those a visitor may search.
	 *
	 * Allows what WP::parse_request() allows from a URL (publicly queryable post types), post types not excluded
	 * from search, and the post types in the settings. Revisions are never allowed. If nothing is left, the post
	 * types in the settings are used. Those are not checked with post_type_exists(), because on multisite they can
	 * belong to another site.
	 *
	 * @since 4.5.3
	 *
	 * @param string|array $post_types Requested post types.
	 * @return string[] Allowed post types.
	 */
	public static function get_allowed_post_types( $post_types ): array {
		$configured = array_diff( array_map( 'sanitize_key', wp_parse_list( bsearch_get_option( 'post_types' ) ) ), array( 'revision', '' ) );
		$allowed    = array_merge( get_post_types( array( 'publicly_queryable' => true ) ), get_post_types( array( 'exclude_from_search' => false ) ), $configured );
		$post_types = array_intersect( array_map( 'sanitize_key', (array) $post_types ), array_diff( $allowed, array( 'revision' ) ) );

		return array_values( empty( $post_types ) ? $configured : $post_types );
	}

	/**
	 * Get the WHERE clause that hides attachments whose parent visitors cannot see.
	 *
	 * Attachments use the inherit status. One is shown when it is unattached, or its parent is published, of a
	 * viewable post type and, when protected posts are excluded, has no password.
	 *
	 * @since 4.5.3
	 *
	 * @param bool $exclude_protected Whether to hide attachments of password-protected parents.
	 * @return string SQL clause starting with AND.
	 */
	public static function get_attachment_parent_where( bool $exclude_protected ): string {
		global $wpdb;

		$viewable  = "'" . implode( "','", esc_sql( array_values( array_filter( get_post_types(), 'is_post_type_viewable' ) ) ) ) . "'";
		$protected = $exclude_protected ? " AND bsearch_parent.post_password = ''" : '';

		return " AND ( {$wpdb->posts}.post_status <> 'inherit' OR {$wpdb->posts}.post_parent = 0 OR {$wpdb->posts}.post_parent IN ( SELECT bsearch_parent.ID FROM {$wpdb->posts} AS bsearch_parent WHERE bsearch_parent.post_status = 'publish' AND bsearch_parent.post_type IN ({$viewable}){$protected} ) )";
	}

	/**
	 * Drop attachments whose parent visitors cannot see from a list of post IDs.
	 *
	 * For results re-fetched with get_posts(), such as cached results, which cannot apply
	 * get_attachment_parent_where() itself.
	 *
	 * @since 4.5.3
	 *
	 * @param int[] $post_ids          Post IDs on the current site.
	 * @param bool  $exclude_protected Whether to hide attachments of password-protected parents.
	 * @return int[] Remaining post IDs, in their original order.
	 */
	public static function filter_attachment_parents( array $post_ids, bool $exclude_protected ): array {
		global $wpdb;

		$post_ids = wp_parse_id_list( $post_ids );
		if ( empty( $post_ids ) ) {
			return array();
		}

		$visible = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE ID IN (" . implode( ',', $post_ids ) . ')' . self::get_attachment_parent_where( $exclude_protected ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared

		return array_values( array_intersect( $post_ids, array_map( 'intval', $visible ) ) );
	}

	/**
	 * Unset unnecessary arguments that are not needed for the WP_Query.
	 *
	 * @since 4.0.0
	 *
	 * @param array $args Array of arguments.
	 * @return array Modified array of arguments.
	 */
	public static function unset_unnecessary_args( $args ) {
		$unnecessary_args = array(
			'include_heatmap',
			'title',
			'title_daily',
			'daily_range',
			'heatmap_limit',
			'heatmap_smallest',
			'heatmap_largest',
			'heatmap_cold',
			'heatmap_hot',
			'heatmap_before',
			'heatmap_after',
			'link_new_window',
			'link_nofollow',
			'custom_css',
			'excerpt_length',
			'include_thumb',
			'highlight',
			'show_credit',
			'number_format_count',
			'meta_noindex',
		);

		foreach ( $unnecessary_args as $arg ) {
			unset( $args[ $arg ] );
		}

		return $args;
	}

	/**
	 * Check if we should use the custom tables for search.
	 *
	 * @since 4.2.0
	 *
	 * @return bool Whether to use custom tables.
	 */
	public function should_use_custom_table(): bool {
		if ( $this->hosted_kb ) {
			$this->use_custom_table = true;
			return true;
		}
		$use_custom_table = Feature_Manager::is_enabled( 'custom_tables' )
			&& \bsearch_get_option( 'use_custom_tables', false )
			&& get_option( 'wz_posts_custom_tables_ready', false );

		/**
		 * Filter whether to use custom tables.
		 *
		 * @since 4.2.0
		 *
		 * @param bool $use_custom_table Whether to use custom tables.
		 */
		$this->use_custom_table = apply_filters( 'bsearch_use_custom_table', $use_custom_table );

		return $this->use_custom_table;
	}

	/**
	 * Sets some of the variables used by the CLASS.
	 *
	 * @since 3.0.0
	 *
	 * @param string $search_query Search query.
	 */
	public function set_class_variables( $search_query = '' ) {

		$use_fulltext = $this->input_query_args['use_fulltext'] ?? bsearch_get_option( 'use_fulltext' );
		$min_char     = $this->input_query_args['min_char'] ?? bsearch_get_option( 'min_char' );
		$search_query = empty( $search_query ) ? get_bsearch_query() : Helpers::clean_terms( $search_query );
		$search_words = array();

		// Extract the search terms. We respect quotes.
		$search_query = html_entity_decode( $search_query, ENT_QUOTES ); // Decode HTML entities to preserve quotes.
		$search_query = stripslashes( $search_query ); // Added slashes screw with quote grouping when done early, so done later.
		if ( preg_match_all( '/(?<!\S)-"[^"]*"|"([^"]*)"|\'([^\']*)\'|[^\s]+/', $search_query, $matches ) ) {
			$search_words = array_filter( array_map( 'trim', $matches[0] ) );
		}

		// if search terms are less than min_char then turn fulltext off.
		if ( $use_fulltext ) {
			$use_fulltext_proxy = false;
			foreach ( $search_words as $search_word ) {
				$clean_word = preg_replace( '/[^\w\s]/u', '', $search_word );
				if ( strlen( $clean_word ) >= (int) $min_char ) {
					$use_fulltext_proxy = true;
				}
			}
			$use_fulltext = $use_fulltext_proxy;
		}

		$this->search_query    = $search_query;
		$this->search_terms    = $search_words;
		$this->use_fulltext    = $use_fulltext;
		$this->is_boolean_mode = $this->input_query_args['boolean_mode'] ?? bsearch_get_option( 'boolean_mode' );

		// If boolean mode is enabled, check if there are any terms long enough.
		if ( $this->is_boolean_mode ) {
			$boolean_proxy = false;
			foreach ( $search_words as $search_word ) {
				$clean_word = preg_replace( '/[^\w\s]/u', '', $search_word );
				if ( strlen( $clean_word ) >= (int) $min_char ) {
					$boolean_proxy = true;
				}
			}
			$this->is_boolean_mode = $boolean_proxy;
		}
		// Phrase search: if the query contains double-quoted terms, boolean mode is required.
		// MySQL NATURAL LANGUAGE FULLTEXT ignores quotes; BOOLEAN mode is needed for phrase matching.
		if ( $this->use_fulltext && ! $this->is_boolean_mode ) {
			foreach ( $search_words as $search_word ) {
				if ( preg_match( '/^"[^"]+"$/', $search_word ) ) {
					$this->is_boolean_mode = true;
					break;
				}
			}
		}
		$this->is_seamless_mode = $this->input_query_args['seamless'] ?? bsearch_get_option( 'seamless' );
		$this->should_use_custom_table();
	}

	/**
	 * Modify the pre_get_posts clause.
	 *
	 * @since 3.0.0
	 *
	 * @param WP_Query $query The WP_Query instance.
	 */
	public function pre_get_posts( $query ) {

		// Hooks are global and this callback removes itself when it finishes, so a nested Better
		// Search query must not consume the owning query's callback before it has run.
		if ( ! $this->owns_query( $query ) ) {
			return $query;
		}

		if ( $this->is_better_search( $query ) ) {
			$query_args = $this->query_args;

			$fields = array(
				'date_query',
				'tax_query',
				'meta_query',
				'post_type',
				'post__not_in',
				'post_status',
				'posts_per_page',
				'author',
				'no_found_rows',
				'suppress_filters',
				'ignore_sticky_posts',
			);

			foreach ( $fields as $field ) {
				if ( ! empty( $query_args[ $field ] ) ) {
					$query->set( $field, $query_args[ $field ] );
				}
			}

			Hook_Registry::remove_filter( 'pre_get_posts', array( $this, 'pre_get_posts' ) );
		}
	}

	/**
	 * Get the MATCH field of the query
	 *
	 * @since 3.0.0
	 *
	 * @param string $search_query Search query.
	 * @param array  $args Array of arguments.
	 * @return string MATCH field
	 */
	public function get_match_sql( $search_query, $args = array() ) {
		global $wpdb;

		/**
		 * Filter the source post before getting the match SQL.
		 *
		 * @since 3.5.0
		 * @since 4.2.0 Added $instance parameter.
		 *
		 * @param string  $match_sql   The match SQL.
		 * @param string  $search_query Source Post instance.
		 * @param array   $args  Arguments array.
		 * @param Better_Search_Core_Query $query The Better_Search instance.
		 */
		$match = apply_filters_ref_array( 'better_search_query_get_match_sql', array( '', $search_query, $args, &$this ) );

		if ( ! empty( $match ) ) {
			return $match;
		}

		// Use argument defaults with a fallback to options, avoiding multiple inline checks.
		$weight_title   = $args['weight_title'] ?? bsearch_get_option( 'weight_title' );
		$weight_content = $args['weight_content'] ?? bsearch_get_option( 'weight_content' );
		$boolean_mode   = $this->is_boolean_mode ? ' IN BOOLEAN MODE' : '';
		$search_query   = $this->get_positive_search_query();
		$search_query   = wp_specialchars_decode( $search_query, ENT_QUOTES );

		if ( '' === trim( $search_query, " \t\n\r\0\x0B" ) ) {
			$this->match_sql = '';
			return '';
		}

		if ( $this->use_fulltext && $this->is_boolean_mode ) {
			$search_query = Helpers::sanitize_boolean_query( (string) preg_replace( '/[<>]/u', ' ', $search_query ) );
		}

		$field_score = '';

		// Create the base MATCH part of the FIELDS clause.
		if ( $this->use_fulltext ) {
			$field_score = $wpdb->prepare(
				"(MATCH({$wpdb->posts}.post_title) AGAINST (%s {$boolean_mode}) * %d) + " . // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"(MATCH({$wpdb->posts}.post_content) AGAINST (%s {$boolean_mode}) * %d)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$search_query,
				$weight_title,
				$search_query,
				$weight_content
			);
		}

		/**
		 * Filter the MATCH part of the FIELDS clause of the query.
		 *
		 * @since 2.0.0
		 * @since 4.0.0 Added $query parameter.
		 *
		 * @param string $field_score    The MATCH section of the FIELDS clause of the query, i.e. score.
		 * @param string $search_query   Search query.
		 * @param int    $weight_title   Weight of title.
		 * @param int    $weight_content Weight of content.
		 * @param array  $args           Array of arguments.
		 * @param Better_Search_Core_Query $query The Better_Search instance (passed by reference).
		 */
		$field_score = apply_filters_ref_array( 'bsearch_posts_match_field', array( $field_score, $search_query, $weight_title, $weight_content, $args, &$this ) );

		$this->match_sql = $field_score;

		return $field_score;
	}

	/**
	 * Get the search query without excluded terms.
	 *
	 * Negative terms are applied separately to every enabled search field. Keeping
	 * them out of MATCH prevents a negative-only search from requiring a positive
	 * full-text match and keeps natural-language mode consistent with boolean mode.
	 *
	 * @since 4.4.3
	 *
	 * @return string Search query containing only positive terms.
	 */
	public function get_positive_search_query(): string {
		/** This filter is documented in includes/class-better-search-core-query.php */
		$exclusion_prefix = apply_filters( 'better_search_query_exclusion_prefix', '-' );
		$positive_terms   = array();

		foreach ( $this->search_terms as $term ) {
			if ( $exclusion_prefix && 0 === strpos( $term, $exclusion_prefix ) ) {
				continue;
			}

			$positive_terms[] = $term;
		}

		$positive_query = implode( ' ', $positive_terms );

		// Leftover punctuation matches nothing, which would empty an exclusion-only search.
		if ( count( $positive_terms ) < count( $this->search_terms ) && ! preg_match( '/[\p{L}\p{N}_]/u', $positive_query ) ) {
			return '';
		}

		return $positive_query;
	}

	/**
	 * Modify the SELECT clause - posts_fields.
	 *
	 * @since 3.0.0
	 *
	 * @param string   $fields  The SELECT clause of the query.
	 * @param WP_Query $query The WP_Query instance.
	 * @return string  Updated Fields
	 */
	public function posts_fields( $fields, $query ) {

		// Hooks are global and this callback removes itself when it finishes, so a nested Better
		// Search query must not consume the owning query's callback before it has run.
		if ( ! $this->owns_query( $query ) ) {
			return $fields;
		}
		global $wpdb;

		if ( ! $this->is_better_search( $query ) ) {
			return $fields;
		}

		$_fields[] = "{$wpdb->posts}.ID as ID";

		$score = $this->get_match_sql( $this->search_query, $this->query_args );

		if ( ! empty( $score ) ) {
			$_fields[] = $score . ' as score';
		}

		$_fields = implode( ', ', $_fields );

		$fields .= ',' . $_fields;

		/**
		 * Filter the SELECT clause of the query.
		 *
		 * @since 4.2.0
		 *
		 * @param string                   $fields       The SELECT clause of the query.
		 * @param \WP_Query                $query        The WP_Query instance.
		 * @param Better_Search_Core_Query $instance     The Better_Search_Core_Query instance (passed by reference).
		 */
		$fields = apply_filters_ref_array( 'better_search_query_posts_fields', array( $fields, $query, &$this ) );

		Hook_Registry::remove_filter( 'posts_fields', array( $this, 'posts_fields' ) );

		return $fields;
	}

	/**
	 * Modify the posts_join clause.
	 *
	 * @since 3.0.0
	 *
	 * @param string   $join  The JOIN clause of the query.
	 * @param WP_Query $query The WP_Query instance.
	 * @return string  Updated JOIN
	 */
	public function posts_join( $join, $query ) {

		// Hooks are global and this callback removes itself when it finishes, so a nested Better
		// Search query must not consume the owning query's callback before it has run.
		if ( ! $this->owns_query( $query ) ) {
			return $join;
		}
		global $wpdb;

		if ( $this->is_better_search( $query ) ) {

			// Taxonomies, postmeta, authors and comments are all matched with correlated EXISTS
			// subqueries. Joining them multiplies rows by every term, meta row and comment on a post,
			// which on a LIKE search over every field reached the statement time limit.

			/**
			 * Filters the JOIN clause of Better_Search.
			 *
			 * @since 3.0.0
			 * @since 4.2.0 Added $instance parameter.
			 *
			 * @param string                   $join     The JOIN clause of the query.
			 * @param \WP_Query                $query    The WP_Query instance.
			 * @param Better_Search_Core_Query $instance The Better_Search_Core_Query instance (passed by reference).
			 */
			$join = apply_filters_ref_array( 'better_search_query_posts_join', array( $join, $query, &$this ) );

			// Remove the filter after it's applied to avoid duplicates in future queries.
			Hook_Registry::remove_filter( 'posts_join', array( $this, 'posts_join' ) );
		}

		return $join;
	}


	/**
	 * Modify the posts_where clause.
	 *
	 * @since 3.0.0
	 *
	 * @param string   $where The WHERE clause of the query.
	 * @param WP_Query $query The WP_Query instance.
	 * @return string  Updated WHERE
	 */
	public function posts_where( $where, $query ) {

		// Hooks are global and this callback removes itself when it finishes, so a nested Better
		// Search query must not consume the owning query's callback before it has run.
		if ( ! $this->owns_query( $query ) ) {
			return $where;
		}
		global $bsearch_error;

		if ( ! $this->is_better_search( $query ) ) {
			return $where;
		}

		if ( '' !== $bsearch_error->get_error_message( 'bsearch_banned' ) && bsearch_get_option( 'banned_stop_search' ) ) {
			return ' AND 1=0 ';
		}

		/**
		 * Filters the WHERE clause of the Better_Search.
		 *
		 * @since 3.0.0
		 * @since 4.2.0 Added $instance parameter.
		 *
		 * @param string                   $where    The WHERE clause of the query.
		 * @param \WP_Query                $query    The WP_Query instance.
		 * @param Better_Search_Core_Query $instance The Better_Search_Core_Query instance (passed by reference).
		 */
		if ( in_array( 'inherit', (array) $query->get( 'post_status' ), true ) ) {
			$where .= self::get_attachment_parent_where( ! empty( $this->query_args['exclude_protected_posts'] ) );
		}

		$where = apply_filters_ref_array( 'better_search_query_posts_where', array( $where, $query, &$this ) );

		Hook_Registry::remove_filter( 'posts_where', array( $this, 'posts_where' ) );

		return $where;
	}

	/**
	 * Modify the posts_search clause.
	 *
	 * @since 3.0.0
	 *
	 * @param string   $where The search part of the WHERE clause of the query.
	 * @param WP_Query $query The WP_Query instance.
	 * @return string  Updated WHERE
	 */
	public function posts_search( $where, $query ) {

		// Hooks are global and this callback removes itself when it finishes, so a nested Better
		// Search query must not consume the owning query's callback before it has run.
		if ( ! $this->owns_query( $query ) ) {
			return $where;
		}
		global $wpdb;

		if ( ! $this->is_better_search( $query ) ) {
			return $where;
		}

		$n                = ! empty( $this->query_args['exact'] ) ? '' : '%';
		$searchand        = '';
		$search           = '';
		$search_clause    = '';
		$negative_clauses = array();

		/**
		 * Filters the column references used in LIKE search clauses.
		 *
		 * When custom tables are active, this lets pro code swap wp_posts
		 * columns for the custom table (ct.title, ct.content, ct.excerpt).
		 *
		 * @since 4.3.1
		 *
		 * @param array                    $like_columns Column references array.
		 * @param Better_Search_Core_Query $instance     The Better_Search_Core_Query instance.
		 */
		$like_columns = apply_filters_ref_array(
			'better_search_query_like_columns',
			array(
				array(
					'title'   => "{$wpdb->posts}.post_title",
					'content' => "{$wpdb->posts}.post_content",
					'excerpt' => "{$wpdb->posts}.post_excerpt",
				),
				&$this,
			)
		);

		/**
		 * Filters the prefix that indicates that a search term should be excluded from results.
		 *
		 * @since 3.0.0
		 *
		 * @param string $exclusion_prefix The prefix. Default '-'. Returning
		 *                                 an empty value disables exclusions.
		 */
		$exclusion_prefix = apply_filters( 'better_search_query_exclusion_prefix', '-' );

		$search_terms = $this->search_terms;

		// If this is not a fulltext search, we revert to LIKE based searching.
		if ( ! $this->use_fulltext ) {

			// Check if terms are suitable for searching.
			$search_terms = $this->parse_search_terms( $search_terms );

			// If the search string has only short terms or stopwords, or is 10+ terms long, match it as sentence.
			if ( empty( $search_terms ) || count( $search_terms ) > 9 ) {
				$search_terms = $this->search_query;
			}

			foreach ( (array) $search_terms as $term ) {
				// If there is an $exclusion_prefix, terms prefixed with it should be excluded.
				// Check BEFORE stripping operators so the prefix is still present.
				$exclude = $exclusion_prefix && ( substr( $term, 0, 1 ) === $exclusion_prefix );
				if ( $exclude ) {
					$term = substr( $term, strlen( $exclusion_prefix ) );
				}
				$term = trim( (string) preg_replace( '/[+*"~<>()@\']|(?<!\w)-|-(?!\w)/u', '', $term ), " \t\n\r\0\x0B" );

				if ( '' === $term ) {
					continue;
				}

				if ( $exclude ) {
					$like_op  = 'NOT LIKE';
					$andor_op = 'AND';
				} else {
					$like_op  = 'LIKE';
					$andor_op = 'OR';
				}

				$like = $n . $wpdb->esc_like( $term ) . $n;
				if ( $exclude ) {
					$negative_clauses[] = '(' . implode(
						' AND ',
						array(
							$wpdb->prepare( "({$like_columns['title']} NOT LIKE %s)", $like ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							$wpdb->prepare( "({$like_columns['content']} NOT LIKE %s)", $like ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						)
					) . ')';
					continue;
				}

				$search   .= $wpdb->prepare( "{$searchand}(({$like_columns['title']} $like_op %s) $andor_op ({$like_columns['content']} $like_op %s))", $like, $like ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$searchand = ' AND ';
			}
		} else {
			$match_clause = $this->get_match_sql( $this->get_positive_search_query(), $this->query_args );

			/**
			 * Filter the MATCH clause of the WHERE clause of the query.
			 *
			 * @since 4.2.0
			 *
			 * @param string               $match_clause    The MATCH section of the WHERE clause of the query.
			 * @param string               $where           The WHERE clause of the query.
			 * @param \WP_Query            $query           The WP_Query instance.
			 * @param Better_Search_Core_Query $instance        The Better_Search_Core_Query instance.
			 */
			$match_clause = apply_filters_ref_array( 'better_search_query_posts_where_match', array( $match_clause, $where, $query, &$this ) );

			$search .= $match_clause;
		}

		// Let's do a LIKE search for all other fields.
		$searchand                = '';
		$this->field_search_terms = (array) $search_terms;

		/**
		 * Filters the meta keys searched when "Search meta fields" is enabled.
		 *
		 * An empty array searches every meta key, which on sites with large postmeta
		 * tables is the dominant cost of the query. Return a list of keys to restrict it.
		 *
		 * @since 4.4.3
		 *
		 * @param string[]                 $meta_keys Meta keys to search. Empty array for all keys.
		 * @param \WP_Query                $query     The WP_Query instance.
		 * @param Better_Search_Core_Query $instance  The Better_Search_Core_Query instance.
		 */
		$meta_keys = (array) apply_filters_ref_array( 'bsearch_search_meta_keys', array( array(), $query, &$this ) );
		$meta_keys = array_filter( array_map( 'strval', $meta_keys ) );

		$meta_key_clause = '';
		if ( ! empty( $meta_keys ) ) {
			$meta_key_clause = $wpdb->prepare(
				' AND bsq_sub_meta.meta_key IN (' . implode( ', ', array_fill( 0, count( $meta_keys ), '%s' ) ) . ')', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$meta_keys
			);
		}
		foreach ( (array) $search_terms as $term ) {
			// Check exclusion BEFORE stripping operators so the prefix is still present.
			$exclude = $exclusion_prefix && ( substr( $term, 0, 1 ) === $exclusion_prefix );
			if ( $exclude ) {
				$term = substr( $term, strlen( $exclusion_prefix ) );
			}
			$term = trim( (string) preg_replace( '/[+*"~<>()@\']|(?<!\w)-|-(?!\w)/u', '', $term ), " \t\n\r\0\x0B" );

			if ( '' === $term ) {
				continue;
			}

			$clause = array();

			if ( $exclude ) {
				$like_op  = 'NOT LIKE';
				$andor_op = ' AND ';
			} else {
				$like_op  = 'LIKE';
				$andor_op = ' OR ';
			}

			$term = $n . $wpdb->esc_like( $term ) . $n;

			if ( $exclude && $this->use_fulltext ) {
				$clause[] = $wpdb->prepare( "({$like_columns['title']} NOT LIKE %s)", $term ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$clause[] = $wpdb->prepare( "({$like_columns['content']} NOT LIKE %s)", $term ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

				if ( ! empty( $this->query_args['search_excerpt'] ) ) {
					$clause[] = $wpdb->prepare( "({$like_columns['excerpt']} NOT LIKE %s)", $term ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				}
			}

			if ( ! empty( $this->query_args['search_taxonomies'] ) ) {
				// Resolve the matching terms once from the small terms tables so the post check is one indexed semi-join, not a three-table join with LIKE per post.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
				$tt_ids = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT tt.term_taxonomy_id FROM {$wpdb->terms} AS t INNER JOIN {$wpdb->term_taxonomy} AS tt ON t.term_id = tt.term_id WHERE t.name LIKE %s OR tt.description LIKE %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						$term,
						$term
					)
				);
				$tt_ids = array_map( 'intval', $tt_ids );

				if ( empty( $tt_ids ) ) {
					$clause[] = ( 'NOT LIKE' === $like_op ) ? '1=1' : '0=1';
				} else {
					$in_op    = ( 'NOT LIKE' === $like_op ) ? 'NOT IN' : 'IN';
					$clause[] = "{$wpdb->posts}.ID {$in_op} (SELECT object_id FROM {$wpdb->term_relationships} WHERE term_taxonomy_id IN (" . implode( ',', $tt_ids ) . '))';
				}
			}

			if ( ! empty( $this->query_args['search_excerpt'] ) && ! $this->excerpt_in_fulltext_match ) {
				$clause[] = $wpdb->prepare( "({$like_columns['excerpt']} $like_op %s)", $term ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}

			if ( ! empty( $this->query_args['search_meta'] ) ) {
				$exists_op       = ( 'NOT LIKE' === $like_op ) ? 'NOT EXISTS' : 'EXISTS';
				$meta_search_sql = "{$exists_op} (
						SELECT 1
						FROM {$wpdb->postmeta} AS bsq_sub_meta
						WHERE bsq_sub_meta.post_id = {$wpdb->posts}.ID"
						. $meta_key_clause . '
						AND bsq_sub_meta.meta_value LIKE %s
					)';
				$clause[]        = $wpdb->prepare( $meta_search_sql, $term ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			}

			if ( ! empty( $this->query_args['search_authors'] ) ) {
				$exists_op = ( 'NOT LIKE' === $like_op ) ? 'NOT EXISTS' : 'EXISTS';
				$clause[]  = $wpdb->prepare(
					// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					"{$exists_op} (
						SELECT 1
						FROM {$wpdb->users} AS bsq_sub_users
						WHERE bsq_sub_users.ID = {$wpdb->posts}.post_author
						AND bsq_sub_users.display_name LIKE %s
					)",
					$term
				);
			}

			if ( ! empty( $this->query_args['search_comments'] ) ) {
				$exists_op = ( 'NOT LIKE' === $like_op ) ? 'NOT EXISTS' : 'EXISTS';
				$clause[]  = $wpdb->prepare(
					// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					"{$exists_op} (
						SELECT 1
						FROM {$wpdb->comments} AS bsq_sub_comments
						WHERE bsq_sub_comments.comment_post_ID = {$wpdb->posts}.ID
						AND bsq_sub_comments.comment_content LIKE %s
					)",
					$term
				);
			}

			/**
			 * Filters the search clauses of Better_Search. This can be used to add custom search clauses.
			 *
			 * @since 4.0.0
			 * @since 4.2.0 Added $instance parameter.
			 *
			 * @param array                    $clause   The search clause of the query.
			 * @param string                   $term     The search term.
			 * @param string                   $like_op  The LIKE operator.
			 * @param string                   $andor_op The AND/OR operator.
			 * @param \WP_Query                $query    The WP_Query instance.
			 * @param Better_Search_Core_Query $instance The Better_Search_Core_Query instance (passed by reference).
			 */
			$clause = apply_filters_ref_array( 'better_search_query_posts_search_clauses', array( $clause, $term, $like_op, $andor_op, $query, &$this ) );

			if ( ! empty( $clause ) ) {
				if ( $exclude ) {
					$negative_clauses[] = '(' . implode( $andor_op, (array) $clause ) . ')';
				} else {
					$search_clause .= " {$searchand} (" . implode( $andor_op, (array) $clause ) . ') ';
					$searchand      = ' AND ';
				}
			}
		}

		if ( ! empty( $search_clause ) ) {
			$search .= " OR ({$search_clause}) ";
		}

		if ( ! empty( $negative_clauses ) ) {
			// Wrap the entire positive expression before appending negations, so that
			// SQL AND-before-OR precedence does not let the FULLTEXT branch bypass the
			// exclusion clauses (e.g. "-tiger" failing to exclude posts that pass FULLTEXT).
			// When there are no positive terms, use 1=1 as a neutral base to avoid malformed SQL.
			$search  = ! empty( $search ) ? '(' . $search . ')' : '1=1';
			$search .= ' AND ' . implode( ' AND ', $negative_clauses );
		}

		if ( ! empty( $search ) ) {
			$where = " AND ({$search}) ";

			if ( $this->query_args['exclude_protected_posts'] ) {
				$where .= " AND ({$wpdb->posts}.post_password = '') ";
			}
		}

		/**
		 * Filters the Search part of the WHERE clause of the Better_Search.
		 *
		 * @since 3.0.0
		 * @since 4.2.0 Added $instance parameter.
		 *
		 * @param string                   $where    The search part of the WHERE clause of the query.
		 * @param \WP_Query                $query    The WP_Query instance.
		 * @param Better_Search_Core_Query $instance The Better_Search_Core_Query instance (passed by reference).
		 */
		$where = apply_filters_ref_array( 'better_search_query_posts_search', array( $where, $query, &$this ) );

		Hook_Registry::remove_filter( 'posts_search', array( $this, 'posts_search' ) );

		return $where;
	}

	/**
	 * Modify the posts_distinct clause.
	 *
	 * @since 3.0.0
	 *
	 * @param string   $distinct The DISTINCT clause of the query.
	 * @param WP_Query $query    The WP_Query instance.
	 * @return string  Updated DISTNCT
	 */
	public function posts_distinct( $distinct, $query ) {

		if ( ! $this->is_better_search( $query ) ) {
			return $distinct;
		}

		// Hooks are global and this callback removes itself when it finishes, so a nested Better
		// Search query must not consume the owning query's callback before it has run.
		if ( ! $this->owns_query( $query ) ) {
			return $distinct;
		}

		$distinct = 'DISTINCT';

		/**
		 * Filters the DISTINCT clause of the Better_Search.
		 *
		 * @since 3.0.0
		 * @since 4.2.0 Added $instance parameter.
		 *
		 * @param string                   $distinct The DISTINCT clause of the query.
		 * @param \WP_Query                $query    The WP_Query instance.
		 * @param Better_Search_Core_Query $instance The Better_Search_Core_Query instance (passed by reference).
		 */
		$distinct = apply_filters_ref_array( 'better_search_query_posts_distinct', array( $distinct, $query, &$this ) );

		Hook_Registry::remove_filter( 'posts_distinct', array( $this, 'posts_distinct' ) );

		return $distinct;
	}

	/**
	 * Modify the posts_orderby clause.
	 *
	 * @since 3.0.0
	 *
	 * @param string   $orderby  The ORDER BY clause of the query.
	 * @param WP_Query $query    The WP_Query instance.
	 * @return string  Updated ORDER BY
	 */
	public function posts_orderby( $orderby, $query ) {

		// Hooks are global and this callback removes itself when it finishes, so a nested Better
		// Search query must not consume the owning query's callback before it has run.
		if ( ! $this->owns_query( $query ) ) {
			return $orderby;
		}
		global $wpdb;

		if ( ! $this->is_better_search( $query ) ) {
			return $orderby;
		}

		// If orderby is set, then this was done intentionally and we don't make any modifications.
		if ( ! empty( $query->get( 'orderby' ) ) ) {
			$orderby_clauses = array();

			// if orderby is set to relevance, then we need to set the orderby to the match clause.
			if ( ( 'relevance' === $query->get( 'orderby' ) || 'relatedness' === $query->get( 'orderby' ) ) && ! empty( $this->match_sql ) && $this->use_fulltext ) {
				$orderby = ' score DESC ';
			}

			if ( ! empty( $orderby ) ) {
				$orderby_clauses[] = $orderby;
			}

			/**
			 * Filters the posts_orderby clauses of Better_Search before combining.
			 *
			 * @since 4.0.0
			 * @since 4.2.0 Added $instance parameter.
			 *
			 * @param string[]                 $orderby_clauses The ORDER BY clauses of the query.
			 * @param \WP_Query                $query           The WP_Query instance.
			 * @param Better_Search_Core_Query $instance        The Better_Search_Core_Query instance (passed by reference).
			 */
			$orderby_clauses = apply_filters_ref_array( 'better_search_query_posts_orderby_clauses', array( $orderby_clauses, $query, &$this ) );

			if ( ! empty( $orderby_clauses ) ) {
				$orderby = implode( ', ', $orderby_clauses );
			}

			/**
			 * Filters the ORDER BY clause of the Better_Search.
			 *
			 * @since 3.0.0
			 * @since 4.2.0 Added $instance parameter.
			 *
			 * @param string                   $orderby  The ORDER BY clause of the query.
			 * @param \WP_Query                $query    The WP_Query instance.
			 * @param Better_Search_Core_Query $instance The Better_Search_Core_Query instance (passed by reference).
			 */
			$orderby = apply_filters_ref_array( 'better_search_query_posts_orderby', array( $orderby, $query, &$this ) );

			// Always remove the filter after use, even on early-return paths.
			Hook_Registry::remove_filter( 'posts_orderby', array( $this, 'posts_orderby' ) );

			return $orderby;
		}

		// Initialize an array to build the orderby clauses.
		$orderby_clauses = array();

		if ( ! empty( $this->use_fulltext ) && ! empty( $this->match_sql ) ) {
			$orderby_clauses[] = ' score DESC ';
		}

		if ( ! empty( $this->query_args['bydate'] ) || ( isset( $this->query_args['ordering'] ) && 'date' === $this->query_args['ordering'] ) ) {
			$query->query_vars['orderby'] = 'date';
			$orderby_clauses[]            = " $wpdb->posts.post_date DESC ";
		}

		/** This filter is documented in includes/class-better-search-core-query.php */
		$orderby_clauses = apply_filters_ref_array( 'better_search_query_posts_orderby_clauses', array( $orderby_clauses, $query, &$this ) );

		// Combine all the orderby clauses.
		if ( ! empty( $orderby_clauses ) ) {
			$orderby = implode( ', ', $orderby_clauses );
		}

		/** This filter is documented in includes/class-better-search-core-query.php */
		$orderby = apply_filters_ref_array( 'better_search_query_posts_orderby', array( $orderby, $query, &$this ) );

		Hook_Registry::remove_filter( 'posts_orderby', array( $this, 'posts_orderby' ) );

		return $orderby;
	}

	/**
	 * Modify the posts_groupby clause.
	 *
	 * @since 3.0.0
	 *
	 * @param string   $groupby  The GROUP BY clause of the query.
	 * @param WP_Query $query    The WP_Query instance.
	 * @return string  Updated GROUP BY
	 */
	public function posts_groupby( $groupby, $query ) {

		if ( ! $this->is_better_search( $query ) ) {
			return $groupby;
		}

		// Hooks are global and this callback removes itself when it finishes, so a nested Better
		// Search query must not consume the owning query's callback before it has run.
		if ( ! $this->owns_query( $query ) ) {
			return $groupby;
		}

		/**
		 * Filters the GROUP BY clause of the Better_Search.
		 *
		 * @since 3.0.0
		 * @since 4.2.0 Added $instance parameter.
		 *
		 * @param string                   $groupby  The GROUP BY clause of the query.
		 * @param \WP_Query                $query    The WP_Query instance.
		 * @param Better_Search_Core_Query $instance The Better_Search_Core_Query instance (passed by reference).
		 */
		$groupby = apply_filters_ref_array( 'better_search_query_posts_groupby', array( $groupby, $query, &$this ) );

		Hook_Registry::remove_filter( 'posts_groupby', array( $this, 'posts_groupby' ) );

		return $groupby;
	}

	/**
	 * Filter posts_clauses in WP_Query.
	 *
	 * @since 4.0.0
	 *
	 * @param string[]  $clauses Array of clauses.
	 * @param \WP_Query $query The WP_Query instance.
	 *
	 * @return array Updated array of clauses.
	 */
	public function posts_clauses( $clauses, $query ) {

		if ( ! $this->is_better_search( $query ) ) {
			return $clauses;
		}

		// Hooks are global and this callback removes itself when it finishes, so a nested Better
		// Search query must not consume the owning query's callback before it has run.
		if ( ! $this->owns_query( $query ) ) {
			return $clauses;
		}

		/**
		 * Filters the posts_clauses of Better_Search after processing and before returning.
		 *
		 * @since 4.0.0
		 * @since 4.2.0 Added $instance parameter.
		 *
		 * @param string[]                 $clauses  Array of clauses.
		 * @param \WP_Query                $query    The WP_Query instance.
		 * @param Better_Search_Core_Query $instance The Better_Search_Core_Query instance (passed by reference).
		 */
		$clauses = apply_filters_ref_array( 'better_search_query_posts_clauses', array( $clauses, $query, &$this ) );

		Hook_Registry::remove_filter( 'posts_clauses', array( $this, 'posts_clauses' ) );

		return $clauses;
	}

	/**
	 * Filter posts_request in WP_Query.
	 *
	 * @since 4.0.0
	 *
	 * @param string    $request The request.
	 * @param \WP_Query $query   The WP_Query instance.
	 *
	 * @return string Updated request.
	 */
	public function posts_request( $request, $query ) {

		if ( ! $this->is_better_search( $query ) ) {
			return $request;
		}

		// Hooks are global and this callback removes itself when it finishes, so a nested Better
		// Search query must not consume the owning query's callback before it has run.
		if ( ! $this->owns_query( $query ) ) {
			return $request;
		}

		/**
		 * Filters the posts_request of Better_Search after processing and before returning.
		 *
		 * @since 4.0.0
		 * @since 4.2.0 Added $instance parameter.
		 *
		 * @param string                   $request  The request.
		 * @param \WP_Query                $query    The WP_Query instance.
		 * @param Better_Search_Core_Query $instance The Better_Search_Core_Query instance (passed by reference).
		 */
		$request = apply_filters_ref_array( 'better_search_query_posts_request', array( $request, $query, &$this ) );

		Hook_Registry::remove_filter( 'posts_request', array( $this, 'posts_request' ) );

		return $request;
	}

	/**
	 * Get the arguments for a LIKE search of a phrase with this query's settings.
	 *
	 * For the Pro LIKE fallback and auto-correct, which run them through Better_Search_Query so the original
	 * search's rules apply. is_like_fallback stops either feature running again on that search.
	 *
	 * @since 4.5.3
	 *
	 * @param string $phrase Search phrase.
	 * @return array Arguments for Better_Search_Query.
	 */
	public function get_like_search_args( string $phrase ): array {
		return array_merge(
			$this->input_query_args,
			array(
				's'                       => $phrase,
				'use_fulltext'            => false,
				'is_like_fallback'        => true,
				'is_better_search_loaded' => true,
			)
		);
	}

	/**
	 * Get the get_posts() arguments that re-fetch cached post IDs.
	 *
	 * Cached IDs are re-checked against the current rules rather than trusted. The query's statuses are passed so
	 * get_posts() does not default to publish and drop every attachment.
	 *
	 * @since 4.5.3
	 *
	 * @param \WP_Query $query    The WP_Query instance.
	 * @param int[]     $post_ids Cached post IDs on the current site.
	 * @return array Arguments for get_posts().
	 */
	protected function get_cache_restore_args( $query, array $post_ids ): array {
		$exclude_protected = ! empty( $this->query_args['exclude_protected_posts'] );
		$post_ids          = self::filter_attachment_parents( $post_ids, $exclude_protected );

		$args = array(
			'post__in'       => empty( $post_ids ) ? array( 0 ) : $post_ids, // An empty post__in would match every post.
			'post_type'      => $query->get( 'post_type' ),
			'post_status'    => $query->get( 'post_status' ) ? $query->get( 'post_status' ) : 'publish',
			'orderby'        => 'post__in',
			'posts_per_page' => max( 1, count( $post_ids ) ),
		);

		if ( $exclude_protected ) {
			$args['has_password'] = false;
		}

		return $args;
	}

	/**
	 * Rebuild a cached page of results, fetching each site's posts on that site.
	 *
	 * @since 4.5.0
	 *
	 * @param array     $items Ordered cache entries with ID, blog_id and score keys.
	 * @param \WP_Query $query The WP_Query instance.
	 * @return array Posts in their cached order.
	 */
	protected function restore_cached_posts( array $items, $query ): array {
		$current_blog_id = get_current_blog_id();
		$fields          = (string) $query->get( 'fields' );
		$grouped         = array();

		foreach ( $items as $item ) {
			$grouped[ (int) ( $item['blog_id'] ?? $current_blog_id ) ][] = (int) $item['ID'];
		}

		$fetched = array();

		foreach ( $grouped as $blog_id => $post_ids ) {
			$switched = is_multisite() && $blog_id !== $current_blog_id;

			if ( $switched ) {
				switch_to_blog( $blog_id );
			}

			/**
			 * Posts, or IDs when fields is 'ids'.
			 *
			 * @var array<int, \WP_Post|int> $restored
			 */
			$restored = get_posts(
				array_merge(
					$this->get_cache_restore_args( $query, $post_ids ),
					array(
						'fields' => $fields,
						'lang'   => '',
					)
				)
			);

			foreach ( $restored as $post ) {
				$id = $post instanceof \WP_Post ? (int) $post->ID : (int) $post;

				$fetched[ $blog_id . '_' . $id ] = $post;
			}

			if ( $switched ) {
				restore_current_blog();
			}
		}

		$posts = array();

		foreach ( $items as $item ) {
			$blog_id = (int) ( $item['blog_id'] ?? $current_blog_id );
			$key     = $blog_id . '_' . (int) $item['ID'];

			if ( ! isset( $fetched[ $key ] ) ) {
				continue;
			}

			$post = $fetched[ $key ];

			if ( $post instanceof \WP_Post ) {
				$post->score   = (float) ( $item['score'] ?? 0 );
				$post->blog_id = $blog_id;
			}

			$posts[] = $post;
		}

		return $posts;
	}

	/**
	 * Filter posts_pre_query to allow caching to work.
	 *
	 * @since 3.0.0
	 *
	 * @param WP_Post[] $posts Array of post data.
	 * @param WP_Query  $query The WP_Query instance.
	 * @return WP_Post[] Updated Array of post objects.
	 */
	public function posts_pre_query( $posts, $query ) {

		if ( ! $this->is_better_search( $query ) ) {
			return $posts;
		}

		// Hooks are global and this callback removes itself when it finishes, so a nested Better
		// Search query must not consume the owning query's callback before it has run.
		if ( ! $this->owns_query( $query ) ) {
			return $posts;
		}

		// Check the cache if there are any posts saved.
		if ( ! empty( $this->query_args['cache'] ) && ! ( $query->is_preview() || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) ) {
			$cache_name  = $this->get_cache_key( $query );
			$cached_data = Cache::get( $cache_name );

			if ( is_array( $cached_data ) && isset( $cached_data['empty_results_version'] ) && get_option( 'bsearch_empty_results_version', '' ) !== $cached_data['empty_results_version'] ) {
				$cached_data = false;
			}

			if ( false !== $cached_data ) {
				if ( isset( $cached_data['items'] ) && is_array( $cached_data['items'] ) ) {
					$posts = $this->restore_cached_posts( $cached_data['items'], $query );
				} else {
					$post__in = $cached_data;
					unset( $post__in['found_posts'], $post__in['topscore'], $post__in['items'] );
					/**
					 * Posts, or IDs when fields is 'ids'.
					 *
					 * @var array<int, \WP_Post|int> $posts
					 */
					$posts = get_posts(
						array_merge(
							$this->get_cache_restore_args( $query, array_keys( $post__in ) ),
							array( 'fields' => $query->get( 'fields' ) )
						)
					);
					// Set the score and blog_id for each of the posts.
					if ( $posts ) {
						$current_blog_id = get_current_blog_id();
						foreach ( $posts as $post ) {
							if ( ! $post instanceof \WP_Post ) {
								continue;
							}
							if ( isset( $cached_data[ $post->ID ] ) ) {
								if ( is_array( $cached_data[ $post->ID ] ) ) {
									$post->score   = $cached_data[ $post->ID ]['score'] ?? 0;
									$post->blog_id = $cached_data[ $post->ID ]['blog_id'] ?? $current_blog_id;
								} else {
									$post->score   = $cached_data[ $post->ID ];
									$post->blog_id = $current_blog_id;
								}
							} else {
								$post->score   = 0;
								$post->blog_id = $current_blog_id;
							}
						}
					}
				}
				$query->found_posts   = isset( $cached_data['found_posts'] ) ? $cached_data['found_posts'] : count( $posts );
				$query->max_num_pages = intval( ceil( $query->found_posts / $query->get( 'posts_per_page' ) ) );
				$query->topscore      = isset( $cached_data['topscore'] ) ? (float) $cached_data['topscore'] : 0;
				$this->topscore       = $query->topscore;
				$this->in_cache       = true;
			}
		}

		/**
		 * Filters the posts_pre_query of Better_Search after processing and before returning.
		 *
		 * @since 3.2.0
		 * @since 4.2.0 Added $instance parameter.
		 *
		 * @param \WP_Post[]               $posts    Array of post data.
		 * @param \WP_Query                $query    The WP_Query instance.
		 * @param Better_Search_Core_Query $instance The Better_Search_Core_Query instance (passed by reference).
		 */
		$posts = apply_filters_ref_array( 'better_search_query_posts_pre_query', array( $posts, $query, &$this ) );

		Hook_Registry::remove_filter( 'posts_pre_query', array( $this, 'posts_pre_query' ) );

		return $posts;
	}

	/**
	 * Modify the array of retrieved posts.
	 *
	 * @since 3.0.0
	 *
	 * @param WP_Post[] $posts Array of post objects.
	 * @param WP_Query  $query The WP_Query instance (passed by reference).
	 * @return WP_Post[] Updated Array of post objects.
	 */
	public function the_posts( $posts, $query ) {

		if ( ! $this->is_better_search( $query ) ) {
			return $posts;
		}

		// This callback removes itself when it finishes, so it must not be consumed by a nested
		// query's the_posts: that leaves the owning query with no callback left to cache its results.
		if ( ! $this->owns_query( $query ) ) {
			return $posts;
		}

		// Store scores in the query object for template access.
		$query->post_scores = array();
		foreach ( $posts as $post ) {
			if ( isset( $post->score ) ) {
				$query->post_scores[ $post->ID ] = floatval( $post->score );
			}
		}

		// Derive topscore from page-1 scores for relevance ordering.
		$orderby              = $query->get( 'orderby' );
		$is_relevance_ordered = empty( $orderby ) || in_array( $orderby, array( 'relevance', 'relatedness' ), true );
		$paged                = max( 1, (int) $query->get( 'paged' ) );

		if ( empty( $this->topscore ) && $is_relevance_ordered && 1 === $paged && ! empty( $query->post_scores ) ) {
			$this->topscore  = $this->derive_page_one_topscore( $query, $query->post_scores );
			$query->topscore = $this->topscore;

			if ( ! empty( $this->query_args['cache'] ) ) {
				$ts_cache_key = $this->get_cache_key( $query, 'ts' );
				$cache_time   = isset( $this->query_args['cache_time'] ) ? (int) $this->query_args['cache_time'] : 3600;
				/** This filter is documented in includes/class-better-search-core-query.php */
				$cache_time = apply_filters_ref_array( 'better_search_query_cache_time', array( $cache_time, $this->query_args, $query, &$this, 'ts' ) );
				Cache::set( $ts_cache_key, $this->topscore, $cache_time );
			}
		}

		// Support caching to speed up retrieval.
		if ( ! empty( $this->query_args['cache'] ) && ! $this->in_cache && ! ( $query->is_preview() || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) ) {

			/**
			 * Filter the cache time which allows a function to override this
			 *
			 * @since 3.0.0
			 * @since 4.2.0 Added $instance parameter.
			 * @since 4.5.0 Added $context parameter.
			 *
			 * @param int                       $cache_time Cache time in seconds
			 * @param array                     $args       Array of all the arguments
			 * @param \WP_Query                 $query The WP_Query instance (passed by reference).
			 * @param Better_Search_Core_Query  $instance The Better_Search instance (passed by reference).
			 * @param string                    $context Cache being timed: 'query' for the result set, 'ts' for the topscore.
			 */
			$cache_time = apply_filters_ref_array( 'better_search_query_cache_time', array( $this->query_args['cache_time'], $this->query_args, $query, &$this, 'query' ) );
			$cache_time = $this->cap_result_cache_time( $cache_time );
			$cache_name = $this->get_cache_key( $query );

			$cached_data     = array();
			$items           = array();
			$current_blog_id = get_current_blog_id();
			foreach ( $query->posts as $post ) {
				$blog_id = isset( $post->blog_id ) ? intval( $post->blog_id ) : $current_blog_id;
				$score   = isset( $post->score ) ? floatval( $post->score ) : 0;

				// A post ID is only unique within its own blog, so the flat map loses one of any two
				// same-ID results from different sites. The ordered list is what restores the page.
				$items[] = array(
					'ID'      => (int) $post->ID,
					'blog_id' => $blog_id,
					'score'   => $score,
				);

				$cached_data[ $post->ID ] = array(
					'score'   => $score,
					'blog_id' => $blog_id,
				);
			}
			$cached_data['items']       = $items;
			$cached_data['found_posts'] = $query->found_posts;
			$cached_data['topscore']    = $this->topscore;
			if ( empty( $items ) ) {
				$cached_data['empty_results_version'] = get_option( 'bsearch_empty_results_version', '' );
			}

			Cache::set( $cache_name, $cached_data, $cache_time );
		}

		// Include post IDs.
		if ( ! empty( $this->query_args['include_post_ids'] ) ) { // phpcs:ignore WordPress.PHP.StrictComparisons.LooseComparison
			$include_post_ids = wp_parse_id_list( $this->query_args['include_post_ids'] );
		}
		if ( ! empty( $include_post_ids ) ) {
			$extra_posts = get_posts(
				array(
					'post__in'  => $include_post_ids,
					'fields'    => $query->get( 'fields' ),
					'orderby'   => 'post__in',
					'post_type' => $query->get( 'post_type' ),
				)
			);
			$posts       = array_merge( $extra_posts, $posts );
		}

		/**
		 * Filter array of WP_Post objects before it is returned to the Better_Search instance.
		 *
		 * @since 3.0.0
		 * @since 4.0.0 Added $query parameter.
		 * @since 4.2.0 Added $instance parameter. Removed $args parameter.
		 *
		 * @param WP_Post[]                $posts Array of post objects.
		 * @param \WP_Query                $query The WP_Query instance (passed by reference).
		 * @param Better_Search_Core_Query $instance The Better_Search instance (passed by reference).
		 */
		$posts = apply_filters_ref_array( 'better_search_query_the_posts', array( $posts, $query, &$this ) );

		Hook_Registry::remove_filter( 'the_posts', array( $this, 'the_posts' ) );

		return $posts;
	}

	/**
	 * Set up the top score for the query. This runs an extra query.
	 *
	 * @since 3.0.0
	 * @since 4.0.6 Changed filter to `better_search_query_posts_request`
	 *
	 * @param string                   $request The complete SQL query.
	 * @param \WP_Query                $query   The WP_Query instance (passed by reference).
	 * @param Better_Search_Core_Query $instance The Better_Search instance (passed by reference).
	 * @return string   The SQL query.
	 */
	public function set_topscore( $request, $query, $instance ) {
		if ( $this->hosted_kb || ! $this->owns_query( $query ) ) {
			return $request;
		}

		global $wpdb;

		if ( ! $this->is_better_search( $query ) || ! $this->use_fulltext || ! empty( $query->query_args['is_nested_query'] ) || ! empty( $query->query_vars['is_nested_query'] ) ) {
			$this->topscore  = 0;
			$query->topscore = 0;
			return $request;
		}

		if ( $this->should_use_custom_table() && $instance->topscore > 0 ) {
			return $request;
		}

		// If topscore was already derived from post scores (e.g. via the_posts), skip the extra query.
		if ( isset( $query->topscore ) && $query->topscore > 0 ) {
			$this->topscore = (float) $query->topscore;
			return $request;
		}

		$min_relevance        = $this->query_args['min_relevance'] ?? bsearch_get_option( 'min_relevance' );
		$display_relevance    = bsearch_get_option( 'display_relevance' );
		$orderby              = $query->get( 'orderby' );
		$is_relevance_ordered = empty( $orderby ) || in_array( $orderby, array( 'relevance', 'relatedness' ), true );
		$paged                = max( 1, (int) $query->get( 'paged' ) );

		// SQL-level topscore is required for min_relevance filtering, date-ordered relevance display, and direct paged relevance display when page-1 topscore is unavailable.
		if ( (int) $min_relevance < 1 ) {
			if ( ! $display_relevance || ( $is_relevance_ordered && $paged <= 1 ) ) {
				return $request;
			}

			// Relevance ordering can reuse the page-1 cache entry; date ordering must calculate its own topscore.
			if ( $is_relevance_ordered && ! empty( $this->query_args['cache'] ) ) {
				$ts_cache_key = $this->get_cache_key( $query, 'ts' );
				$cached_ts    = Cache::get( $ts_cache_key );
				if ( false !== $cached_ts ) {
					$this->topscore  = (float) $cached_ts;
					$query->topscore = $this->topscore;
					return $request;
				}
			}
		}

		// Initialize cache variables.
		$topscore   = false;
		$cache_name = '';
		$cache_time = 0;

		// Check cache first.
		if ( ! empty( $this->query_args['cache'] ) ) {
			/** This filter is documented in includes/class-better-search-core-query.php */
			$cache_time = apply_filters( 'better_search_query_cache_time', $this->query_args['cache_time'], $this->query_args, $query, $this, 'ts' );
			$cache_name = $this->get_cache_key( $query, 'ts' );
			$topscore   = Cache::get( $cache_name );
		}

		if ( false !== $topscore ) {
			$this->topscore  = $topscore;
			$query->topscore = $topscore;
			return $request;
		}

		$this->topscore  = $this->query_raw_topscore( $request );
		$query->topscore = $this->topscore;

		if ( ! empty( $this->query_args['cache'] ) && ! empty( $cache_name ) ) {
			Cache::set( $cache_name, $this->topscore, $cache_time );
		}

		return $request;
	}

	/**
	 * Run a request as a maximum-raw-relevance lookup.
	 *
	 * Rewrites the request to return a single row ordered by the unboosted `score`, so the value
	 * is the true maximum relevance regardless of how results are actually ranked.
	 *
	 * @since 4.5.0
	 *
	 * @param string $request The complete SQL query.
	 * @return float Highest raw relevance score, 0 when nothing matched.
	 */
	public function query_raw_topscore( $request ) {
		global $wpdb;

		$request = (string) $request;

		if ( '' === $request ) {
			return 0;
		}

		// Take $request. Check if there is a LIMIT clause. If so, make sure it's limited to a single entry only. If there is no LIMIT then add it to extract a single entry only. Also, check if there is an ORDER BY clause. If so, make sure it's ordered by the score column. If there is no ORDER BY clause then add one.
		if ( strpos( $request, 'LIMIT' ) !== false ) {
			// Only replace LIMIT if it is at the end of the SQL string.
			$score_query = preg_replace( '/LIMIT\s+(?:\d+\s*,\s*)?\d+\s*$/i', 'LIMIT 1', $request );
		} else {
			$score_query = $request . ' LIMIT 1';
		}

		if ( strpos( $request, 'ORDER BY' ) !== false ) {
			// Only replace if it's not already ordered by score DESC.
			if ( strpos( $request, 'ORDER BY score DESC' ) === false ) {
				// Extract everything after ORDER BY until LIMIT or end of string.
				if ( preg_match( '/ORDER BY\s+(.*?)(?=\s+LIMIT|\s*$)/i', $request, $matches ) ) {
					$current_order = $matches[1];
					// Replace the current ORDER BY clause with score DESC.
					$score_query = str_replace(
						'ORDER BY ' . $current_order,
						'ORDER BY score DESC',
						$score_query
					);
				}
			}
		} else {
			$score_query .= ' ORDER BY score DESC';
		}

		$topscore = $wpdb->get_results( $score_query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching

		return ! empty( $topscore ) ? (float) wp_list_pluck( $topscore, 'score' )[0] : 0;
	}

	/**
	 * Derive the page-one topscore.
	 *
	 * Without a recency boost the first page holds the highest raw score, so its maximum is the
	 * answer for free. Under a boost it does not, and the value has to come from an explicit
	 * maximum-relevance query - but only when the percentage is actually displayed.
	 *
	 * @since 4.5.0
	 *
	 * @param \WP_Query $query       The WP_Query instance.
	 * @param float[]   $post_scores Raw relevance scores for the current page.
	 * @return float Highest raw relevance score.
	 */
	protected function derive_page_one_topscore( $query, array $post_scores ) {
		if ( $this->has_recency_boost() && bsearch_get_option( 'display_relevance' ) ) {
			if ( ! empty( $this->query_args['cache'] ) ) {
				$cached_ts = Cache::get( $this->get_cache_key( $query, 'ts' ) );
				if ( false !== $cached_ts ) {
					return (float) $cached_ts;
				}
			}

			$topscore = $this->query_raw_topscore( $query->request );

			if ( $topscore > 0 ) {
				return $topscore;
			}
		}

		return (float) max( $post_scores );
	}

	/**
	 * Cap how long a result set may be cached.
	 *
	 * A recency-boosted ordering is computed against a fixed reference date, so a cached result
	 * set has to expire at least as often as that reference moves. A configured lifetime of 0
	 * means "never expire", so the cap replaces it outright rather than winning a min().
	 *
	 * @since 4.5.0
	 *
	 * @param int $cache_time Configured cache lifetime in seconds.
	 * @return int Cache lifetime in seconds.
	 */
	public function cap_result_cache_time( $cache_time ) {
		/**
		 * Filters the maximum lifetime of a cached Better Search result set.
		 *
		 * Return 0 for no cap. Topscore caches hold raw scores and are never capped here.
		 *
		 * @since 4.5.0
		 *
		 * @param int                      $cap      Maximum cache lifetime in seconds, 0 for no cap.
		 * @param array                    $args     Query arguments.
		 * @param Better_Search_Core_Query $instance The Better_Search_Core_Query instance.
		 */
		$cap = (int) apply_filters( 'better_search_query_result_cache_cap', 0, $this->query_args, $this );

		if ( $cap <= 0 ) {
			return $cache_time;
		}

		$cache_time = (int) $cache_time;

		return $cache_time <= 0 ? $cap : min( $cache_time, $cap );
	}

	/**
	 * Whether result ordering carries a recency boost.
	 *
	 * Always false on its own; Better Search Pro answers this through the filter when the
	 * recency boost is configured, supported and the query is ranked by relevance.
	 *
	 * @since 4.5.0
	 *
	 * @return bool True when ordering no longer follows the raw relevance score.
	 */
	public function has_recency_boost(): bool {
		/**
		 * Filters whether result ordering carries a recency boost.
		 *
		 * When true, topscore cannot be taken from the first page of results or from the first
		 * row of the ordered query, and must be obtained as an explicit maximum raw score.
		 *
		 * @since 4.5.0
		 *
		 * @param bool                     $has_boost Whether the ordering is recency boosted.
		 * @param array                    $args      Query arguments.
		 * @param Better_Search_Core_Query $instance  The Better_Search_Core_Query instance.
		 */
		return (bool) apply_filters( 'better_search_query_has_recency_boost', false, $this->query_args, $this );
	}

	/**
	 * Get the cache key.
	 *
	 * @param WP_Query $query The WP_Query instance.
	 * @param string   $context Context of the cache key to be set.
	 * @return string Cache meta key.
	 */
	public function get_cache_key( $query, $context = 'query' ) {
		$cache_attr      = $this->input_query_args;
		$cache_attr['s'] = $this->search_query;

		// Key on the statuses actually queried, so users whose requested statuses were narrowed never share an entry.
		$cache_attr['_effective_post_status'] = $this->query_args['post_status'] ?? null;
		$cache_attr['paged']                  = 1;
		if ( isset( $this->query_args['paged'] ) ) {
			$cache_attr['paged'] = $this->query_args['paged'];
		}
		if ( isset( $query->query_vars['paged'] ) ) {
			$cache_attr['paged'] = $query->query_vars['paged'];
		}

		if ( 'ts' === $context ) {
			$cache_attr['paged'] = 1;
			unset( $cache_attr['offset'] );

			// The topscore is the raw maximum, so it must not vary with the recency settings.
			unset( $cache_attr['weight_recency'], $cache_attr['recency_halflife'] );
		}

		/**
		 * Filters the attributes that make up the cache key.
		 *
		 * @since 4.6.3
		 *
		 * @param array                    $cache_attr Attributes hashed into the cache key.
		 * @param Better_Search_Core_Query $instance   The Better_Search_Core_Query instance.
		 * @param string                   $context    Context of the cache key: 'query' or 'ts'.
		 */
		$cache_attr = apply_filters( 'better_search_query_cache_attributes', $cache_attr, $this, $context );

		return Cache::get_key( $cache_attr, $context );
	}

	/**
	 * Check if a query is for a search.
	 *
	 * @since 4.0.0
	 *
	 * @param WP_Query $query The WP_Query instance.
	 * @return bool Whether a query is for a search.
	 */
	public function is_better_search( $query ) {
		if ( Hosted_Mode::enabled() ) {
			return $this->hosted_kb && $query === $this->owner && ! ms_is_switched() && array( get_current_blog_id() ) === $this->blog_id;
		}
		if ( ( ! is_admin() && $query->is_search() ) || true === $query->get( 'better_search_query' ) ) {
			return true;
		} else {
			return false;
		}
	}

	/**
	 * Check if the terms are suitable for searching.
	 *
	 * Uses an array of stopwords (terms) that are excluded from the separate
	 * term matching when searching for posts. The list of English stopwords is
	 * the approximate search engines list, and is translatable.
	 *
	 * @since 3.0.0
	 *
	 * @param string[] $terms Array of terms to check.
	 * @return string[] Terms that are not stopwords.
	 */
	protected function parse_search_terms( $terms ) {
		$strtolower = function_exists( 'mb_strtolower' ) ? 'mb_strtolower' : 'strtolower';
		$checked    = array();

		$stopwords = $this->get_search_stopwords();

		foreach ( $terms as $term ) {
			// Keep before/after spaces when term is for exact match.
			if ( preg_match( '/^".+"$/', $term ) ) {
				$term = trim( $term, "\"'" );
			} else {
				$term = trim( $term, "\"' " );
			}

			// Avoid single A-Z and single dashes.
			if ( ! $term || ( 1 === strlen( $term ) && preg_match( '/^[a-z\-]$/i', $term ) ) ) {
				continue;
			}

			if ( in_array( call_user_func( $strtolower, $term ), $stopwords, true ) ) {
				continue;
			}

			$checked[] = $term;
		}

		return $checked;
	}

	/**
	 * Retrieve stopwords used when parsing search terms.
	 *
	 * @since 3.0.0
	 *
	 * @return string[] Stopwords.
	 */
	protected function get_search_stopwords() {
		if ( ! empty( $this->stopwords ) ) {
			return $this->stopwords;
		}

		/*
		* translators: This is a comma-separated list of very common words that should be excluded from a search,
		* like a, an, and the. These are usually called "stopwords". You should not simply translate these individual
		* words into your language. Instead, look for and provide commonly accepted stopwords in your language.
		*/
		$words = explode(
			',',
			_x(
				'about,an,are,as,at,be,by,com,for,from,how,in,is,it,of,on,or,that,the,this,to,was,what,when,where,who,will,with,www',
				'Comma-separated list of search stopwords in your language',
				'better-search'
			)
		);

		// WordPress core's copy of the same list is translated for far more locales than the plugin's.
		$words = array_merge( $words, Helpers::get_wp_search_stopwords() );

		$stopwords = array();
		foreach ( $words as $word ) {
			$word = trim( $word, "\r\n\t " );
			if ( $word ) {
				$stopwords[] = $word;
			}
		}

		/**
		 * This filter is documented in class-wp-query.php.
		 */
		$this->stopwords = apply_filters( 'wp_search_stopwords', array_values( array_unique( $stopwords ) ) );
		return $this->stopwords;
	}
}
