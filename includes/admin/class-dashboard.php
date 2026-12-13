<?php
/**
 * Dashboard.
 *
 * @since 3.3.0
 *
 * @package Better_Search
 */

namespace WebberZone\Better_Search\Admin;

use WebberZone\Better_Search\Util\Helpers;
use WebberZone\Better_Search\Util\Hook_Registry;
use WebberZone\Better_Search\Db;
use WebberZone\Better_Search\No_Results;

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Admin Dashboard Class.
 *
 * @since 3.3.0
 */
class Dashboard {

	/**
	 * Prevent repeated recovery attempts for one network dashboard request.
	 *
	 * @since 4.4.3
	 * @var bool
	 */
	private static $network_query_retry = false;

	/**
	 * Parent Menu ID.
	 *
	 * @since 3.3.0
	 *
	 * @var string Parent Menu ID.
	 */
	public $parent_id;

	/**
	 * Constructor class.
	 *
	 * @since 3.3.0
	 */
	public function __construct() {
		Hook_Registry::add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		Hook_Registry::add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
		Hook_Registry::add_action( 'wp_ajax_bsearch_chart_data', array( $this, 'get_chart_data' ) );
	}

	/**
	 * Render the settings page.
	 *
	 * @since 3.3.0
	 */
	public function render_page() {
		ob_start();

		// Add date selector.
		$chart_to_date   = current_time( 'd M Y' );
		$chart_from_date = gmdate( 'd M Y', strtotime( '-1 month' ) );

		$post_date_from = ( isset( $_REQUEST['search-date-filter-from'] ) && check_admin_referer( 'bsearch-dashboard' ) ) ? sanitize_text_field( wp_unslash( $_REQUEST['search-date-filter-from'] ) ) : $chart_from_date;

		$post_date_to = ( isset( $_REQUEST['search-date-filter-to'] ) && check_admin_referer( 'bsearch-dashboard' ) ) ? sanitize_text_field( wp_unslash( $_REQUEST['search-date-filter-to'] ) ) : $chart_to_date;

		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Better Search Dashboard', 'better-search' ); ?></h1>

			<?php settings_errors(); ?>

			<div id="poststuff">
			<div id="post-body" class="metabox-holder columns-2">
			<div id="post-body-content">
				<form method="post" >
					<?php wp_nonce_field( 'bsearch-dashboard' ); ?>

					<div>
						<input type="text" id="datepicker-from" name="search-date-filter-from" value="<?php echo esc_attr( $post_date_from ); ?>" size="11" />
						<input type="text" id="datepicker-to" name="search-date-filter-to" value="<?php echo esc_attr( $post_date_to ); ?>" size="11" />
						<?php
						submit_button(
							__( 'Update', 'better-search' ),
							'primary',
							'filter_action',
							false,
							array(
								'id'      => 'better-search-chart-submit',
								'onclick' => 'updateChart(); return false;',
							)
						);
						?>
					</div>
					<div>
						<canvas id="searches" width="400" height="150" aria-label="<?php esc_html_e( 'Better Search Searches', 'better-search' ); ?>" role="img"></canvas>
					</div>

				</form>

				<h2><?php esc_html_e( 'Historical searches', 'better-search' ); ?></h2>
				<ul class="nav-tab-wrapper bsearch-history-tabs">
					<?php
					foreach ( $this->get_tabs() as $tab_id => $tab_name ) {
							$tab_class = 'nav-tab';
							$tab_style = '';

							// Check if this tab should be hidden initially.
						if ( isset( $tab_name['hide'] ) && $tab_name['hide'] ) {
							$tab_style = 'display:none;';
						}

							// Add custom class if specified.
						if ( isset( $tab_name['class'] ) ) {
							$tab_class .= ' ' . $tab_name['class'];
						}

						echo '<li><a href="#' . esc_attr( $tab_id ) . '" title="' . esc_attr( $tab_name['title'] ) . '" class="' . esc_attr( $tab_class ) . '" style="' . esc_attr( $tab_style ) . '">';
							echo esc_html( $tab_name['title'] );
						echo '</a></li>';

					}
					?>
				</ul>

				<?php foreach ( $this->get_tabs() as $tab_id => $tab_name ) : ?>
					<div id="<?php echo esc_attr( $tab_id ); ?>" class="bsearch-history-panel">
						<?php echo $this->get_search_period_html( $tab_name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				<?php endforeach; ?>

			</div><!-- /#post-body-content -->

			<div id="postbox-container-1" class="postbox-container">

				<div id="side-sortables" class="meta-box-sortables ui-sortable">
					<?php include_once 'sidebar.php'; ?>
				</div><!-- /#side-sortables -->

			</div><!-- /#postbox-container-1 -->
			</div><!-- /#post-body -->
			<br class="clear" />
			</div><!-- /#poststuff -->

		</div><!-- /.wrap -->

		<?php
		echo ob_get_clean(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Admin Menu.
	 *
	 * @since 3.3.0
	 */
	public function admin_menu() {
		$this->parent_id = add_menu_page(
			esc_html__( 'Better Search Dashboard', 'better-search' ),
			esc_html__( 'Better Search', 'better-search' ),
			'manage_options',
			'bsearch_dashboard',
			array( $this, 'render_page' ),
			'dashicons-search'
		);

		add_submenu_page(
			'bsearch_dashboard',
			esc_html__( 'Better Search Dashboard', 'better-search' ),
			esc_html__( 'Dashboard', 'better-search' ),
			'manage_options',
			'bsearch_dashboard',
			array( $this, 'render_page' )
		);

		Hook_Registry::add_action( 'load-' . $this->parent_id, array( $this, 'help_tabs' ) );
	}

	/**
	 * Enqueue scripts in admin area.
	 *
	 * @since 3.3.0
	 *
	 * @param string $hook The current admin page.
	 */
	public function admin_enqueue_scripts( $hook ) {

		if ( $hook === $this->parent_id ) {
			wp_enqueue_script( 'better-search-luxon' );
			wp_enqueue_script( 'better-search-chartjs' );
			wp_enqueue_script( 'better-search-chartjs-plugin-datalabels' );
			wp_enqueue_script( 'better-search-chartjs-adapter-luxon' );
			wp_enqueue_script( 'better-search-chart-data-js' );
			wp_enqueue_script( 'better-search-admin-js' );
			wp_localize_script(
				'better-search-chart-data-js',
				'bsearch_chart_data',
				array(
					'security'     => wp_create_nonce( 'bsearch-dashboard' ),
					'datasetlabel' => __( 'Searches', 'better-search' ),
					'charttitle'   => __( 'Daily Searches', 'better-search' ),
				)
			);
			wp_enqueue_style( 'better-search-admin-ui-css' );
		}
	}

	/**
	 * Function to add an action to search for tags using Ajax.
	 *
	 * @since 3.3.0
	 */
	public function get_chart_data() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die();
		}
		check_ajax_referer( 'bsearch-dashboard', 'security' );

		// Add date selector.
		$to_date   = isset( $_REQUEST['to_date'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['to_date'] ) ) : current_time( 'd M Y' );
		$from_date = isset( $_REQUEST['from_date'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['from_date'] ) ) : gmdate( 'd M Y', strtotime( '-1 month' ) );

		$post_date_from = gmdate( 'Y-m-d', strtotime( $from_date ) );
		$post_date_to   = gmdate( 'Y-m-d', strtotime( $to_date ) );

		$network_request = is_multisite() && isset( $_REQUEST['network'] ) && 1 === (int) $_REQUEST['network'];

		$data = self::fetch_searches_by_date( $post_date_from, $post_date_to, $network_request );

		echo wp_json_encode( $data );
		wp_die();
	}

	/**
	 * Fetch chart data for searches over time.
	 *
	 * @since 4.3.0
	 *
	 * @param string $from_date Start date in Y-m-d format.
	 * @param string $to_date   End date in Y-m-d format.
	 * @param bool   $network   Whether to fetch network-wide data.
	 * @return array Chart data with date and searches.
	 */
	public static function fetch_searches_by_date( $from_date, $to_date, $network = false ) {
		global $wpdb;

		if ( $network ) {
			$result = Statistics_Table::get_network_query_results(
				function () use ( $from_date, $to_date, $wpdb ) {
					$unions = Statistics_Table::get_network_table_unions( 'bsearch_daily' );
					if ( empty( $unions ) ) {
						return array();
					}

					$union_sql = implode( ' UNION ALL ', $unions );

					// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $union_sql is built from table names.
					$sql = $wpdb->prepare(
						"SELECT SUM(cntaccess) AS searches, dp_date as date
						FROM ( {$union_sql} ) AS bsd
						WHERE dp_date >= %s
						AND dp_date <= %s
						GROUP BY date
						ORDER BY date ASC",
						$from_date,
						$to_date
					);
					// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

					return $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
				},
				array()
			);
		} else {
			$sql = $wpdb->prepare(
				" SELECT SUM(cntaccess) AS searches, dp_date as date
				FROM {$wpdb->prefix}bsearch_daily
				WHERE dp_date >= %s
				AND dp_date <= %s
				GROUP BY date
				ORDER BY date ASC
				",
				$from_date,
				$to_date,
			);

			$result = $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			if ( ! empty( $wpdb->last_error ) || false === $result || null === $result ) {
				Db::clear_table_status_cache();

				return array();
			}
		}

		$data = array();
		foreach ( $result as $row ) {
			$data[] = $row;
		}

		return $data;
	}


	/**
	 * Array containing the settings' sections.
	 *
	 * @since 3.3.0
	 *
	 * @return array Settings array
	 */
	public function get_tabs() {
		$tabs = array(
			'today'         => array(
				'title'     => __( 'Today', 'better-search' ),
				'from_date' => current_time( 'd M Y' ),
				'to_date'   => current_time( 'd M Y' ),
			),
			'yesterday'     => array(
				'title'     => __( 'Yesterday', 'better-search' ),
				'from_date' => gmdate( 'd M Y', strtotime( '-1 day' ) ),
				'to_date'   => gmdate( 'd M Y', strtotime( '-1 day' ) ),
			),
			'lastweek'      => array(
				'title'     => __( 'Last 7 days', 'better-search' ),
				'from_date' => gmdate( 'd M Y', strtotime( '-6 days' ) ),
				'to_date'   => current_time( 'd M Y' ),
			),
			'lastfortnight' => array(
				'title'     => __( 'Last 14 days', 'better-search' ),
				'from_date' => gmdate( 'd M Y', strtotime( '-13 days' ) ),
				'to_date'   => current_time( 'd M Y' ),
			),
			'lastmonth'     => array(
				'title'     => __( 'Last 30 days', 'better-search' ),
				'from_date' => gmdate( 'd M Y', strtotime( '-29 days' ) ),
				'to_date'   => current_time( 'd M Y' ),
			),
			'overall'       => array(
				'title' => __( 'All time', 'better-search' ),
				'daily' => false,
			),
		);

		/**
		 * Filter the dashboard tabs.
		 *
		 * @since 4.3.0
		 *
		 * @param array $tabs Array of tabs.
		 */
		$tabs = apply_filters( 'bsearch_admin_dashboard_tabs', $tabs );

		return $tabs;
	}

	/**
	 * Renders both reports for a dashboard tab or a day selected on the chart.
	 *
	 * @since 4.7.0
	 *
	 * @param array $args Search period and scope.
	 * @return string Report markup.
	 */
	public function get_search_period_html( array $args ): string {
		$from        = empty( $args['from_date'] ) ? false : strtotime( $args['from_date'] );
		$to          = empty( $args['to_date'] ) ? false : strtotime( $args['to_date'] );
		$daily       = $args['daily'] ?? true;
		$query_args  = array(
			'page'    => empty( $args['network'] ) ? 'bsearch_popular_searches' : 'bsearch_network_popular_searches',
			'order'   => 'desc',
			'orderby' => $daily ? 'daily_count' : 'total_count',
		);
		$date_format = get_option( 'date_format' );
		$timezone    = new \DateTimeZone( 'UTC' );
		$from_label  = false === $from ? '' : wp_date( $date_format, $from, $timezone );
		$to_label    = false === $to ? '' : wp_date( $date_format, $to, $timezone );

		if ( $daily && false !== $from ) {
			$query_args['search-date-filter-from'] = gmdate( 'd+M+Y', $from );
		}
		if ( $daily && false !== $to ) {
			$query_args['search-date-filter-to'] = gmdate( 'd+M+Y', $to );
		}

		if ( $from_label && $to_label && $from_label !== $to_label ) {
			/* translators: 1: Start date. 2: End date. */
			$period = sprintf( __( '%1$s to %2$s', 'better-search' ), $from_label, $to_label );
		} elseif ( $from_label || $to_label ) {
			$period = $from_label ? $from_label : $to_label;
		} else {
			$period = __( 'All time', 'better-search' );
		}

		$admin_url = empty( $args['network'] ) ? admin_url( 'admin.php' ) : network_admin_url( 'admin.php' );

		ob_start();
		?>
		<p class="bsearch-history-period"><strong><?php echo esc_html( $period ); ?></strong></p>
		<section class="bsearch-history-summary">
			<h3><?php esc_html_e( 'Popular searches', 'better-search' ); ?></h3>
			<?php echo $this->display_popular_searches( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<p><a href="<?php echo esc_url( add_query_arg( $query_args, $admin_url ) ); ?>"><?php esc_html_e( 'View all popular searches', 'better-search' ); ?></a></p>
		</section>
		<section class="bsearch-history-summary bsearch-history-no-results">
			<?php echo $this->display_no_result_searches( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Get popular searches for a date range.
	 *
	 * @since 3.3.0
	 *
	 * @param string|array $args {
	 *     Optional. Array or string of Query parameters.
	 *
	 *     @type bool         $daily       Set to true to get the daily/custom period searches. False for overall.
	 *     @type string       $from_date   From date. A date/time string.
	 *     @type int          $number Number of searches to fetch.
	 *     @type string       $to_date     To date. A date/time string.
	 * }
	 * @return string HTML table with popular searches.
	 */
	public function display_popular_searches( $args = array() ) {
		$output = '';

		$defaults = array(
			'daily'     => true,
			'from_date' => null,
			'number'    => 20,
			'to_date'   => null,
		);
		$args     = wp_parse_args( $args, $defaults );

		$results = $this->get_popular_searches( $args );

		ob_start();
		if ( $results ) :
			?>

			<table class="widefat striped">
			<?php
			foreach ( $results as $result ) :
				$searches = Helpers::number_format_i18n( $result->searches );
				?>
				<tr>
					<td>
						<a href="<?php echo esc_url( add_query_arg( 's', $result->name, home_url( '/' ) ) ); ?>" target="_blank"><?php echo esc_html( $result->name ); ?></a>
					</td>
					<td><?php echo esc_html( $searches ); ?></td>
				</tr>

			<?php endforeach; ?>
			</table>

		<?php else : ?>

				<p><?php esc_html_e( 'No popular searches found for this period.', 'better-search' ); ?></p>

		<?php endif; ?>

		<?php

		$output = ob_get_clean();
		return $output;
	}

	/**
	 * Get the count of searches that returned no results for a date range.
	 *
	 * @since 4.6.0
	 *
	 * @param array $args {
	 *     Optional. Query parameters.
	 *
	 *     @type string $from_date From date. A date/time string.
	 *     @type string $to_date   To date. A date/time string.
	 *     @type bool   $network   Whether the network dashboard is asking.
	 * }
	 * @return string HTML for the no-result searches section.
	 */
	public function display_no_result_searches( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'from_date' => null,
				'to_date'   => null,
				'network'   => false,
			)
		);

		/**
		 * Filters the number of searches with no results shown on the dashboard.
		 *
		 * @since 4.6.0
		 *
		 * @param int   $count Number of searches with no results on this site.
		 * @param array $args  Query parameters.
		 */
		$count = (int) apply_filters( 'bsearch_dashboard_no_result_count', No_Results::get_count( $args ), $args );

		if ( $count > 0 ) {
			$summary = sprintf(
				/* translators: %s: number of searches. */
				_n( '%s search returned no results.', '%s searches returned no results.', $count, 'better-search' ),
				Helpers::number_format_i18n( $count )
			);
		} else {
			$summary = __( 'No searches without results were recorded for this period.', 'better-search' );
		}

		/**
		 * Filters the content shown under the count of searches with no results.
		 *
		 * @since 4.6.0
		 *
		 * @param string $details HTML. Default empty.
		 * @param array  $args    Query parameters.
		 * @param int    $count   Number of searches with no results.
		 */
		$details = (string) apply_filters( 'bsearch_dashboard_no_result_details', '', $args, $count );

		if ( '' === $details && $count > 0 && function_exists( '\WebberZone\Better_Search\bsearch_freemius' ) ) {
			$details = sprintf(
				'<p class="description">%1$s <a href="%2$s">%3$s</a></p>',
				esc_html__( 'Better Search Pro records which searches these were, and can help rescue them with fuzzy matching, Did You Mean and redirects.', 'better-search' ),
				esc_url( \WebberZone\Better_Search\bsearch_freemius()->get_upgrade_url() ),
				esc_html__( 'Upgrade to Pro', 'better-search' )
			);
		}

		return '<h3>' . esc_html__( 'Searches with no results', 'better-search' ) . '</h3><p>' . esc_html( $summary ) . '</p>' . $details;
	}

	/**
	 * Retrieve the popular searches.
	 *
	 * @since 3.3.0
	 *
	 * @param string|array $args {
	 *     Optional. Array or string of Query parameters.
	 *
	 *     @type bool         $daily       Set to true to get the daily/custom period searches. False for overall.
	 *     @type string       $from_date   From date. A date/time string.
	 *     @type int          $number Number of searches to fetch.
	 *     @type int          $offset      Offset.
	 *     @type string       $to_date     To date. A date/time string.
	 * }
	 * @return array Array of post objects.
	 */
	public function get_popular_searches( $args = array() ) {
		global $wpdb;

		// Initialise some variables.
		$fields  = array();
		$where   = '';
		$join    = '';
		$groupby = '';
		$orderby = '';
		$limits  = '';

		$defaults = array(
			'daily'     => true,
			'from_date' => null,
			'network'   => false,
			'number'    => 20,
			'offset'    => 0,
			'to_date'   => null,
		);
		$args     = wp_parse_args( $args, $defaults );

		$explicit_network = isset( $args['network'] ) ? (bool) $args['network'] : null;
		$is_network       = ( null !== $explicit_network ) ? $explicit_network : ( is_multisite() && is_network_admin() );

		if ( $is_network ) {
			$table_suffix = $args['daily'] ? 'bsearch_daily' : 'bsearch';
			$unions       = Statistics_Table::get_network_table_unions( $table_suffix );
			if ( empty( $unions ) ) {
				return array();
			}
			$union_sql  = implode( ' UNION ALL ', $unions );
			$table_name = "( {$union_sql} ) AS bst";

			$fields[] = 'bst.searchvar as name';
			$fields[] = 'SUM(bst.cntaccess) as searches';
			$fields   = implode( ', ', $fields );

			$where = " AND bst.searchvar != '' ";

			if ( $args['daily'] && isset( $args['from_date'] ) ) {
				$from_date = gmdate( 'Y-m-d', strtotime( $args['from_date'] ) );
				$where    .= $wpdb->prepare( ' AND bst.dp_date >= %s ', $from_date );
			}

			if ( $args['daily'] && isset( $args['to_date'] ) ) {
				$to_date = gmdate( 'Y-m-d', strtotime( $args['to_date'] ) );
				$where  .= $wpdb->prepare( ' AND bst.dp_date <= %s ', $to_date );
			}

			$groupby = ' GROUP BY bst.searchvar ';
			$orderby = ' ORDER BY searches DESC, name ASC ';
			$limits  = $wpdb->prepare( ' LIMIT %d, %d ', $args['offset'], $args['number'] );

			$sql = "SELECT {$fields} FROM {$table_name} WHERE 1=1 {$where} {$groupby} {$orderby} {$limits}"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} else {
			$table_name = Helpers::get_bsearch_table( $args['daily'] );

			// Fields to return.
			$fields[] = "{$table_name}.searchvar as name";
			$fields[] = ( $args['daily'] ) ? "SUM({$table_name}.cntaccess) as searches" : "{$table_name}.cntaccess as searches";

			$fields = implode( ', ', $fields );

			// Create the base WHERE clause.
			$where = " AND {$table_name}.searchvar != '' ";

			if ( isset( $args['from_date'] ) ) {
				$from_date = gmdate( 'Y-m-d', strtotime( $args['from_date'] ) );
				$where    .= $wpdb->prepare( " AND {$table_name}.dp_date >= %s ", $from_date ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}

			if ( isset( $args['to_date'] ) ) {
				$to_date = gmdate( 'Y-m-d', strtotime( $args['to_date'] ) );
				$where  .= $wpdb->prepare( " AND {$table_name}.dp_date <= %s ", $to_date ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}

			// Create the base GROUP BY clause.
			if ( $args['daily'] ) {
				$groupby = " {$table_name}.searchvar ";
			}

			// Create the base ORDER BY clause.
			$orderby = ' searches DESC, name ASC ';
			$orderby = " ORDER BY {$orderby} ";

			// Create the base LIMITS clause.
			$limits = $wpdb->prepare( ' LIMIT %d, %d ', $args['offset'], $args['number'] );

			if ( ! empty( $groupby ) ) {
				$groupby = " GROUP BY {$groupby} ";
			}

			$sql = "SELECT DISTINCT $fields FROM {$table_name} $join WHERE 1=1 $where $groupby $orderby $limits";
		}

		static $cache = array();

		$cache_key = md5( $sql );
		if ( isset( $cache[ $cache_key ] ) ) {
			return $cache[ $cache_key ];
		}

		$result = $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		if ( ! empty( $wpdb->last_error ) || false === $result || null === $result ) {
			if ( $is_network && ! self::$network_query_retry && ! empty( $wpdb->last_error ) ) {
				self::$network_query_retry = true;
				Db::clear_network_table_status_cache();
				Statistics_Table::clear_network_table_unions_cache();
				Db::get_network_table_status( true );
				$retry_result              = $this->get_popular_searches( $args );
				self::$network_query_retry = false;

				return $retry_result;
			}

			if ( $is_network ) {
				Db::clear_network_table_status_cache();
			} else {
				Db::clear_table_status_cache();
			}

			return array();
		}
		$cache[ $cache_key ] = $result;

		return $result;
	}

	/**
	 * Generates the help tabs.
	 *
	 * @since 3.3.0
	 */
	public function help_tabs() {

		$screen = get_current_screen();

		$screen->set_help_sidebar(
			/* translators: 1: Support link. */
			'<p>' . sprintf( __( 'For more information or how to get support visit the <a href="%1$s">WebberZone support site</a>.', 'better-search' ), esc_url( 'https://webberzone.com/support/' ) ) . '</p>' .
			/* translators: 1: Forum link. */
			'<p>' . sprintf( __( 'Support queries should be posted in the <a href="%1$s">WordPress.org support forums</a>.', 'better-search' ), esc_url( 'https://wordpress.org/support/plugin/better-search' ) ) . '</p>' .
			'<p>' . sprintf(
				/* translators: 1: Github Issues link, 2: Github page. */
				__( '<a href="%1$s">Post an issue</a> on <a href="%2$s">GitHub</a> (bug reports only).', 'better-search' ),
				esc_url( 'https://github.com/WebberZone/better-search/issues' ),
				esc_url( 'https://github.com/WebberZone/better-search' )
			) . '</p>'
		);

		$screen->add_help_tab(
			array(
				'id'      => 'bsearch-dashboard',
				'title'   => __( 'Dashboard', 'better-search' ),
				'content' =>
				'<p>' . __( "The Admin Dashboard gives you instant insights into your site's search behaviour. At a glance, you'll see the number of searches performed, along with the top searches for the day, week, month, and even all time. ", 'better-search' ) . '</p>',
			)
		);
	}
}
