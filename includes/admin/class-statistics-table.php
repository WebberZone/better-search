<?php
/**
 * Better Search Display statistics table.
 *
 * @package   Better_Search
 */

namespace WebberZone\Better_Search\Admin;

use WebberZone\Better_Search\Util\Helpers;
use WebberZone\Better_Search\Db;

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Better_Search_Statistics_Table class.
 *
 * Display the popular search terms in a tabular format.
 *
 * @since 3.3.0
 */
class Statistics_Table extends \WP_List_Table {

	/**
	 * Network wide flag.
	 *
	 * @since 4.3.0
	 *
	 * @var bool
	 */
	public $network_wide;

	/**
	 * Deletion outcomes for the current request.
	 *
	 * @var array
	 */
	private $delete_results = array();

	/**
	 * In-request cache of network UNION fragments.
	 *
	 * @since 4.4.3
	 * @var array
	 */
	private static $network_table_unions_cache = array();

	/**
	 * Class constructor.
	 *
	 * @param bool $network_wide Whether to show network-wide data.
	 */
	public function __construct( $network_wide = false ) {
		parent::__construct(
			array(
				'singular' => __( 'popular_search', 'better-search' ), // Singular name of the listed records.
				'plural'   => __( 'popular_searches', 'better-search' ), // plural name of the listed records.
			)
		);
		$this->network_wide = $network_wide;
	}

	/**
	 * Run a network statistics query with one safe recovery attempt.
	 *
	 * If a table was removed outside WordPress after the network table cache was built, the
	 * first query can fail. Clear the stale registry, rediscover tables live, rebuild the
	 * UNION fragments, and retry once. A second failure returns the supplied fallback so an
	 * admin dashboard request remains usable.
	 *
	 * @since 4.4.3
	 *
	 * @param callable $query_callback Query callback that rebuilds SQL on every invocation.
	 * @param mixed    $fallback       Value returned after an unsuccessful recovery attempt.
	 * @return mixed Query result or fallback value.
	 */
	public static function get_network_query_results( $query_callback, $fallback = array() ) {
		global $wpdb;

		$result = call_user_func( $query_callback );
		if ( empty( $wpdb->last_error ) && false !== $result && null !== $result ) {
			return $result;
		}

		if ( empty( $wpdb->last_error ) ) {
			return $fallback;
		}

		Db::clear_network_table_status_cache();
		self::clear_network_table_unions_cache();
		Db::get_network_table_status( true );

		$result = call_user_func( $query_callback );
		if ( ! empty( $wpdb->last_error ) || false === $result || null === $result ) {
			Db::clear_network_table_status_cache();
			self::clear_network_table_unions_cache();

			return $fallback;
		}

		return $result;
	}

	/**
	 * Clear the in-request network UNION cache.
	 *
	 * @since 4.4.3
	 */
	public static function clear_network_table_unions_cache() {
		self::$network_table_unions_cache = array();
	}

	/**
	 * Retrieve the Better Search search terms
	 *
	 * @param int   $per_page Posts per page.
	 * @param int   $page_number Page number.
	 * @param array $args Array of arguments.
	 *
	 * @return  array   Array of popular search terms
	 */
	public function get_popular_searches( $per_page = 20, $page_number = 1, $args = null ) {

		global $wpdb;

		$from_date = isset( $args['search-date-filter-from'] ) ? $args['search-date-filter-from'] : gmdate( 'd M Y', strtotime( '-1 month' ) );
		$from_date = gmdate( 'Y-m-d', strtotime( $from_date ) );
		$to_date   = isset( $args['search-date-filter-to'] ) ? $args['search-date-filter-to'] : current_time( 'd M Y' );
		$to_date   = gmdate( 'Y-m-d', strtotime( $to_date ) );

		if ( $this->network_wide ) {
			return $this->get_network_popular_searches( $per_page, $page_number, $args, $from_date, $to_date );
		}

		/* Start creating the SQL */
		$table_name_daily = $wpdb->prefix . 'bsearch_daily AS bsd';
		$table_name       = $wpdb->prefix . 'bsearch AS bst';

		// Fields to return.
		$fields[] = 'bst.searchvar as title';
		$fields[] = 'bst.cntaccess as total_count';
		$fields[] = 'SUM(bsd.cntaccess) as daily_count';

		$fields = implode( ', ', $fields );

		// Create the JOIN clause.
		$join = $wpdb->prepare(
			" LEFT JOIN (
			SELECT * FROM {$table_name_daily} " . // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'WHERE bsd.dp_date >= %s AND bsd.dp_date <= %s
			) AS bsd
			ON bst.searchvar=bsd.searchvar
			',
			$from_date,
			$to_date
		);

		// Create the base WHERE clause.
		$where = '';

		/* If search argument is set, do a search for it. */
		if ( ! empty( $args['search'] ) ) {
			$where .= $wpdb->prepare( ' AND bst.searchvar LIKE %s ', '%' . $wpdb->esc_like( $args['search'] ) . '%' );
		}

		// Create the base GROUP BY clause.
		$groupby = ' title ';

		// Create the ORDER BY clause.
		$orderby = $this->get_orderby_clause( $args );

		// Create the base LIMITS clause.
		$limits = $wpdb->prepare( ' LIMIT %d, %d ', ( $page_number - 1 ) * $per_page, $per_page );

		$groupby = " GROUP BY {$groupby} ";
		$orderby = " ORDER BY {$orderby} ";

		$sql = "SELECT $fields FROM {$table_name} $join WHERE 1=1 $where $groupby $orderby $limits";

		$result = $wpdb->get_results( $sql, 'ARRAY_A' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		if ( ! empty( $wpdb->last_error ) || false === $result || null === $result ) {
			Db::clear_table_status_cache();

			return array();
		}

		return $result;
	}

	/**
	 * Get network-wide popular searches using UNION queries across all sites.
	 *
	 * @since 4.3.0
	 *
	 * @param int    $per_page    Posts per page.
	 * @param int    $page_number Page number.
	 * @param array  $args        Array of arguments.
	 * @param string $from_date   From date in Y-m-d format.
	 * @param string $to_date     To date in Y-m-d format.
	 * @return array Array of popular search terms.
	 */
	protected function get_network_popular_searches( $per_page, $page_number, $args, $from_date, $to_date ) {
		global $wpdb;

		return self::get_network_query_results(
			function () use ( $args, $from_date, $to_date, $page_number, $per_page, $wpdb ) {
				$overall_unions = self::get_network_table_unions( 'bsearch' );
				$daily_unions   = self::get_network_table_unions( 'bsearch_daily' );

				if ( empty( $overall_unions ) ) {
					return array();
				}

				$overall_union_sql = implode( ' UNION ALL ', $overall_unions );
				$daily_union_sql   = ! empty( $daily_unions ) ? implode( ' UNION ALL ', $daily_unions ) : '';

				// Fields to return.
				$fields = 'bst.searchvar as title, SUM(bst.cntaccess) as total_count';
				if ( $daily_union_sql ) {
					$fields .= ', COALESCE(daily_agg.daily_count, 0) as daily_count';
				} else {
					$fields .= ', 0 as daily_count';
				}

				// Build daily aggregate subquery.
				$daily_join = '';
				if ( $daily_union_sql ) {
					// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $daily_union_sql is built from table names.
					$daily_join = $wpdb->prepare(
						" LEFT JOIN (
							SELECT bsd.searchvar, SUM(bsd.cntaccess) as daily_count
							FROM ( {$daily_union_sql} ) AS bsd
							WHERE bsd.dp_date >= %s AND bsd.dp_date <= %s
							GROUP BY bsd.searchvar
						) AS daily_agg ON bst.searchvar = daily_agg.searchvar ",
						$from_date,
						$to_date
					);
					// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				}

				// WHERE clause.
				$where = '';
				if ( ! empty( $args['search'] ) ) {
					$where .= $wpdb->prepare( ' AND bst.searchvar LIKE %s ', '%' . $wpdb->esc_like( $args['search'] ) . '%' );
				}

				// ORDER BY clause.
				$orderby = $this->get_orderby_clause( $args );

				// LIMITS clause.
				$limits = $wpdb->prepare( ' LIMIT %d, %d ', ( $page_number - 1 ) * $per_page, $per_page );

				$sql = "SELECT {$fields} FROM ( {$overall_union_sql} ) AS bst {$daily_join} WHERE 1=1 {$where} GROUP BY bst.searchvar ORDER BY {$orderby} {$limits}"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

				return $wpdb->get_results( $sql, 'ARRAY_A' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			},
			array()
		);
	}

	/**
	 * Get UNION SQL fragments for a table across all network sites.
	 *
	 * @since 4.3.0
	 *
	 * @param string $table_suffix Table name suffix (e.g., 'bsearch' or 'bsearch_daily').
	 * @return array Array of SELECT SQL strings for UNION.
	 */
	public static function get_network_table_unions( $table_suffix ) {
		global $wpdb;

		if ( isset( self::$network_table_unions_cache[ $table_suffix ] ) ) {
			return self::$network_table_unions_cache[ $table_suffix ];
		}

		$unions = array();
		$sites  = get_sites(
			array(
				'fields'   => 'ids',
				'archived' => 0,
				'spam'     => 0,
				'deleted'  => 0,
			)
		);
		$status = \WebberZone\Better_Search\Db::get_network_table_status();
		$tables = isset( $status['tables'][ $table_suffix ] ) ? $status['tables'][ $table_suffix ] : array();

		foreach ( $sites as $site_id ) {
			$prefix     = $wpdb->get_blog_prefix( $site_id );
			$table_name = $prefix . $table_suffix;

			if ( isset( $tables[ $table_name ] ) ) {
				$unions[] = "SELECT * FROM {$table_name}";
			}
		}

		self::$network_table_unions_cache[ $table_suffix ] = $unions;

		return $unions;
	}


	/**
	 * Delete search result.
	 *
	 * @param string $id Search result.
	 * @return string Deletion outcome.
	 */
	public static function delete_search_entry( $id ) {
		global $wpdb;

		$overall = $wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			"{$wpdb->prefix}bsearch",
			array(
				'searchvar' => $id,
			),
			array( '%s' )
		);

		$daily = $wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			"{$wpdb->prefix}bsearch_daily",
			array(
				'searchvar' => $id,
			),
			array( '%s' )
		);

		/**
		 * Fires after a search term is deleted from the statistics.
		 *
		 * @since 4.6.0
		 *
		 * @param string $id Search term.
		 */
		do_action( 'bsearch_delete_search_entry', (string) $id );

		if ( false === $overall || false === $daily || ( 0 === $overall && 0 < $daily ) ) {
			return 'error';
		}

		return 0 < $overall ? 'deleted' : 'not_found';
	}

	/**
	 * Returns the count of records in the database.
	 *
	 * @param  array $args Array of arguments.
	 * @return int   Number of records.
	 */
	public function record_count( $args = null ) {

		global $wpdb;

		if ( $this->network_wide ) {
			return intval(
				self::get_network_query_results(
					function () use ( $args, $wpdb ) {
						$unions = self::get_network_table_unions( 'bsearch' );
						if ( empty( $unions ) ) {
							return 0;
						}

						$union_sql = implode( ' UNION ALL ', $unions );
						$sql       = "SELECT COUNT(DISTINCT searchvar) FROM ( {$union_sql} ) AS bst"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

						if ( isset( $args['search'] ) ) {
							$sql .= $wpdb->prepare( ' WHERE bst.searchvar LIKE %s ', '%' . $wpdb->esc_like( $args['search'] ) . '%' );
						}

						return $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
					},
					0
				)
			);
		} else {
			$sql = "SELECT COUNT(*) FROM {$wpdb->prefix}bsearch as bst";

			if ( isset( $args['search'] ) ) {
				$sql .= $wpdb->prepare( ' WHERE bst.searchvar LIKE %s ', '%' . $wpdb->esc_like( $args['search'] ) . '%' );
			}
		}

		$result = $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		if ( ! empty( $wpdb->last_error ) || false === $result || null === $result ) {
			Db::clear_table_status_cache();

			return 0;
		}

		return intval( $result );
	}

	/**
	 * Text displayed when no post data is available
	 */
	public function no_items() {
		esc_html_e( 'No popular searches available.', 'better-search' );
	}


	/**
	 * Render a column when no column specific method exist.
	 *
	 * @param array  $item Current item.
	 * @param string $column_name Column name.
	 *
	 * @return mixed
	 */
	public function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'total_count':
			case 'daily_count':
				return Helpers::number_format_i18n( absint( $item[ $column_name ] ) );
			default:
				// Show the whole array for troubleshooting purposes.
				return print_r( $item, true );  //phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}
	}

	/**
	 * Render the checkbox column.
	 *
	 * @param array $item Current item.
	 * @return string
	 */
	public function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="%1$s[]" value="%2$s" />',
			'search',
			esc_attr( str_replace( '&', '&amp;', $item['title'] ) )
		);
	}

	/**
	 * Render the title column.
	 *
	 * @param array $item Current item.
	 * @return string
	 */
	public function column_title( $item ) {

		if ( $this->network_wide ) {
			return esc_html( $item['title'] );
		}

		$actions = array(
			'view'   => sprintf(
				'<a href="%s" target="_blank">' . __( 'View', 'better-search' ) . '</a>',
				esc_url( add_query_arg( 's', rawurlencode( $item['title'] ), home_url( '/' ) ) )
			),
			'delete' => sprintf(
				'<button type="submit" class="button-link button-link-delete" form="bsearch-delete-entry" name="bsearch_delete_term" value="%s">%s</button>',
				esc_attr( str_replace( '&', '&amp;', $item['title'] ) ),
				esc_html__( 'Delete', 'better-search' )
			),
		);

		// Return the title contents.
		return sprintf(
			'<a href="%2$s">%1$s</a>%3$s',
			esc_attr( $item['title'] ),
			esc_url( add_query_arg( 's', rawurlencode( $item['title'] ), home_url( '/' ) ) ),
			$this->row_actions( $actions )
		);
	}


	/**
	 * Associative array of columns
	 *
	 * @return array
	 */
	public function get_columns() {
		$columns = array(
			'cb'          => '<input type="checkbox" />',
			'title'       => __( 'Search term', 'better-search' ),
			'total_count' => __( 'Total searches', 'better-search' ),
			'daily_count' => __( 'Searches in period', 'better-search' ),
		);

		/**
		 * Filter the columns displayed in the Posts list table.
		 *
		 * @since 2.4.0
		 *
		 * @param   array   $columns    An array of column names.
		 */
		return apply_filters( 'manage_pop_searches_columns', $columns );
	}

	/**
	 * Columns to make sortable.
	 *
	 * @return array
	 */
	public function get_sortable_columns() {
		$sortable_columns = array(
			'title'       => array( 'title', false ),
			'total_count' => array( 'total_count', false ),
			'daily_count' => array( 'daily_count', false ),
		);
		return $sortable_columns;
	}

	/**
	 * Returns an associative array containing the bulk action
	 *
	 * @return array
	 */
	public function get_bulk_actions() {
		if ( $this->network_wide ) {
			return array();
		}
		$actions = array(
			'bulk-delete' => __( 'Delete search term', 'better-search' ),
		);
		return $actions;
	}

	/**
	 * Handles data query and filter, sorting, and pagination.
	 */
	public function prepare_items() {
		$args = array();

		$this->_column_headers = $this->get_column_info();

		/** Process bulk action */
		$this->process_bulk_action();
		if ( ! $this->network_wide && ! empty( $this->delete_results ) && isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) ) {
			$this->redirect_after_post();
		}

		$per_page = $this->get_items_per_page( 'pop_searches_per_page', 20 );

		$current_page = $this->get_pagenum();

		// If this is a search?
		if ( isset( $_REQUEST['s'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$args['search'] = sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		// If this is a post date filter?
		if ( isset( $_REQUEST['search-date-filter-to'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$args['search-date-filter-to'] = sanitize_text_field( wp_unslash( $_REQUEST['search-date-filter-to'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		if ( isset( $_REQUEST['search-date-filter-from'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$args['search-date-filter-from'] = sanitize_text_field( wp_unslash( $_REQUEST['search-date-filter-from'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		$this->items = self::get_popular_searches( $per_page, $current_page, $args );
		$total_items = (int) self::record_count( $args );

		$this->set_pagination_args(
			array(
				'total_items' => $total_items, // WE have to calculate the total number of items.
				'per_page'    => $per_page, // WE have to determine how many items to show on a page.
				'total_pages' => intval( ceil( $total_items / $per_page ) ), // WE have to calculate the total number of pages.
			)
		);
	}

	/**
	 * Handles any bulk actions
	 */
	public function process_bulk_action() {

		if ( isset( $_POST['bsearch_delete_term'] ) && is_string( $_POST['bsearch_delete_term'] ) ) {
			if ( ! current_user_can( 'manage_options' ) || $this->network_wide ) {
				wp_die( esc_html__( 'Sorry, you are not allowed to delete search terms.', 'better-search' ), '', array( 'response' => 403 ) );
			}

			check_admin_referer( 'bsearch_delete_entry' );
			$this->delete_results[] = self::delete_search_entry( wp_unslash( $_POST['bsearch_delete_term'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}

		// If the delete bulk action is triggered.
		if ( ( isset( $_POST['action'] ) && is_string( $_POST['action'] ) && 'bulk-delete' === sanitize_key( wp_unslash( $_POST['action'] ) ) )
			|| ( isset( $_POST['action2'] ) && is_string( $_POST['action2'] ) && 'bulk-delete' === sanitize_key( wp_unslash( $_POST['action2'] ) ) )
		) {
			if ( ! current_user_can( 'manage_options' ) || $this->network_wide ) {
				wp_die( esc_html__( 'Sorry, you are not allowed to delete search terms.', 'better-search' ), '', array( 'response' => 403 ) );
			}
			check_admin_referer( 'bulk-' . $this->_args['plural'] );

			$delete_ids = isset( $_POST['search'] ) && is_array( $_POST['search'] ) ? wp_unslash( $_POST['search'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

			// Loop over the array of record IDs and delete them.
			foreach ( $delete_ids as $id ) {
				if ( is_string( $id ) ) {
					$this->delete_results[] = self::delete_search_entry( $id );
				}
			}
			if ( empty( $this->delete_results ) ) {
				$this->delete_results[] = 'not_selected';
			}
		}
	}

	/**
	 * Redirect a completed deletion POST to a clean GET request with a one-time notice.
	 *
	 * @since 4.7.3
	 *
	 * @return void
	 */
	private function redirect_after_post() {
		$redirect_url = $this->get_action_url();

		if ( ! empty( $this->delete_results ) ) {
			$token = wp_generate_uuid4();
			if ( set_transient( $this->get_delete_notice_key( $token ), $this->delete_results, MINUTE_IN_SECONDS ) ) {
				$redirect_url = add_query_arg( 'bsearch_notice', $token, $redirect_url );
			}
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Build the statistics page URL while preserving its display state.
	 *
	 * @since 4.7.3
	 *
	 * @return string Statistics page URL.
	 */
	public function get_action_url() {
		$args = array( 'page' => 'bsearch_popular_searches' );

		foreach ( array( 's', 'orderby', 'order', 'search-date-filter-from', 'search-date-filter-to', 'paged' ) as $key ) {
			$value = isset( $_POST[ $key ] ) ? $_POST[ $key ] : ( isset( $_GET[ $key ] ) ? $_GET[ $key ] : null ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
			if ( is_scalar( $value ) ) {
				$value = sanitize_text_field( wp_unslash( $value ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				if ( '' !== $value ) {
					$args[ $key ] = $value;
				}
			}
		}

		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Get the transient key for a deletion notice.
	 *
	 * @since 4.7.3
	 *
	 * @param string $token Notice token.
	 * @return string Transient key.
	 */
	private function get_delete_notice_key( $token ) {
		return 'bsearch_delete_notice_' . get_current_user_id() . '_' . sanitize_key( $token );
	}

	/**
	 * Display deletion outcomes for the current request.
	 *
	 * @since 4.7.3
	 *
	 * @return void
	 */
	public function display_delete_notices() {
		if ( empty( $this->delete_results ) && isset( $_GET['bsearch_notice'] ) && is_string( $_GET['bsearch_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$token  = sanitize_key( wp_unslash( $_GET['bsearch_notice'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$notice = get_transient( $this->get_delete_notice_key( $token ) );
			if ( is_array( $notice ) ) {
				$this->delete_results = $notice;
				delete_transient( $this->get_delete_notice_key( $token ) );
			}
		}

		$counts = array_count_values( $this->delete_results );
		if ( ! empty( $counts['deleted'] ) ) {
			wp_admin_notice( esc_html( sprintf( /* translators: %d: Number of search terms. */ _n( '%d search term removed from Popular Searches.', '%d search terms removed from Popular Searches.', $counts['deleted'], 'better-search' ), $counts['deleted'] ) ), array( 'type' => 'success' ) );
		}
		if ( ! empty( $counts['not_found'] ) ) {
			wp_admin_notice( esc_html( sprintf( /* translators: %d: Number of search terms. */ _n( '%d search term was not found.', '%d search terms were not found.', $counts['not_found'], 'better-search' ), $counts['not_found'] ) ), array( 'type' => 'warning' ) );
		}
		if ( ! empty( $counts['error'] ) ) {
			wp_admin_notice( esc_html( sprintf( /* translators: %d: Number of search terms. */ _n( '%d search term could not be fully deleted. Some records may have been removed.', '%d search terms could not be fully deleted. Some records may have been removed.', $counts['error'], 'better-search' ), $counts['error'] ) ), array( 'type' => 'error' ) );
		}
		if ( ! empty( $counts['not_selected'] ) ) {
			wp_admin_notice( esc_html__( 'Select at least one search term to delete.', 'better-search' ), array( 'type' => 'warning' ) );
		}
	}

	/**
	 * Get the ORDER BY clause.
	 *
	 * @since 4.3.0
	 *
	 * @param array $args Array of arguments.
	 * @return string ORDER BY clause without the ORDER BY keyword.
	 */
	protected function get_orderby_clause( $args = null ) {
		$orderby = '';
		if ( ! empty( $_REQUEST['orderby'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$orderby = sanitize_text_field( wp_unslash( $_REQUEST['orderby'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		} elseif ( ! empty( $args['orderby'] ) ) {
			$orderby = $args['orderby'];
		}

		if ( $orderby ) {
			if ( ! in_array( $orderby, array( 'title', 'daily_count', 'total_count' ), true ) ) {
				$orderby = ' total_count ';
			}

			$order = '';
			if ( ! empty( $_REQUEST['order'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$order = sanitize_text_field( wp_unslash( $_REQUEST['order'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			} elseif ( ! empty( $args['order'] ) ) {
				$order = $args['order'];
			}

			if ( $order && in_array( $order, array( 'asc', 'ASC', 'desc', 'DESC' ), true ) ) {
				$orderby .= " {$order}";
			} else {
				$orderby .= ' DESC';
			}
		} else {
			$orderby = ' total_count DESC ';
		}

		return $orderby;
	}

	/**
	 * Adds extra navigation elements to the table.
	 *
	 * @param string $which Which part of the table are we.
	 */
	public function extra_tablenav( $which ) {
		?>
		<div class="alignleft actions">
		<?php
		if ( 'top' === $which ) {
			ob_start();

			// Add date selector.
			$to_date   = current_time( 'd M Y' );
			$from_date = gmdate( 'd M Y', strtotime( '-1 month' ) );

			$post_date_from = isset( $_REQUEST['search-date-filter-from'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['search-date-filter-from'] ) ) : $from_date; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<input type="text" id="datepicker-from" name="search-date-filter-from" value="' . esc_attr( $post_date_from ) . '" size="11" form="bsearch-date-filter" />';

			$post_date_to = isset( $_REQUEST['search-date-filter-to'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['search-date-filter-to'] ) ) : $to_date; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<input type="text" id="datepicker-to" name="search-date-filter-to" value="' . esc_attr( $post_date_to ) . '" size="11" form="bsearch-date-filter" />';

			$output = ob_get_clean();

			if ( ! empty( $output ) ) {
				echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				submit_button(
					__( 'Filter', 'better-search' ),
					'',
					'filter_action',
					false,
					array(
						'id'   => 'better-search-query-submit',
						'form' => 'bsearch-date-filter',
					)
				);
			}
		}
		?>
		</div>
		<?php
	}
}
