<?php
/**
 * Better Search statistics provider for WordPress AI.
 *
 * @package WebberZone\Better_Search
 */

namespace WebberZone\Better_Search\Integrations;

use WebberZone\Better_Search\Feature_Manager;
use WebberZone\Better_Search\Main;
use WebberZone\Better_Search\Pro\No_Result_Terms;
use WebberZone\Better_Search\Util\Helpers;
use WordPress\AI\Stats\Stats_Provider_Interface;

defined( 'ABSPATH' ) || exit;

/**
 * Supplies aggregate, site-local search terms to WordPress AI.
 *
 * @since 4.7.0
 */
final class WordPress_AI_Stats_Provider implements Stats_Provider_Interface {

	/**
	 * Gets the provider identifier.
	 *
	 * @return non-empty-string
	 */
	public function get_id(): string {
		return 'better-search';
	}

	/**
	 * Checks whether sharing and search tracking are enabled.
	 *
	 * @return bool
	 */
	public function is_available(): bool {
		return Feature_Manager::is_enabled( 'content_gaps' ) && \bsearch_get_option( 'wpai_content_gap_stats' ) && \bsearch_get_option( 'track_popular' );
	}

	/**
	 * Gets the most frequent terms in the requested trailing calendar days.
	 *
	 * @param array{limit?: int, days?: int} $args Query arguments.
	 * @return array<int, array{term: string, count: int}>|\WP_Error
	 */
	public function get_search_queries( array $args = array() ) {
		global $wpdb;

		if ( ! current_user_can( 'manage_options' ) ) {
			return new \WP_Error( 'bsearch_stats_forbidden', __( 'You do not have permission to read Better Search statistics.', 'better-search' ) );
		}

		if ( ! $this->is_available() ) {
			return array();
		}

		$limit = max( 0, $args['limit'] ?? 50 );
		$days  = max( 0, $args['days'] ?? 30 );
		if ( 0 === $limit || 0 === $days ) {
			return array();
		}

		$today      = current_datetime();
		$query_args = array(
			'from_date' => $today->modify( '-' . ( $days - 1 ) . ' days' )->format( 'Y-m-d' ),
			'to_date'   => $today->format( 'Y-m-d' ),
			'number'    => $limit,
		);

		$rows = array();
		if ( null !== Main::get_instance()->pro && class_exists( No_Result_Terms::class ) ) {
			$rows = No_Result_Terms::get_searches( $query_args );
		}

		if ( empty( $rows ) ) {
			$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->prepare(
					"SELECT searchvar AS name, SUM(cntaccess) AS searches FROM %i
					WHERE dp_date BETWEEN %s AND %s AND searchvar <> ''
					GROUP BY searchvar ORDER BY searches DESC, name ASC LIMIT %d",
					Helpers::get_bsearch_table( true ),
					$query_args['from_date'],
					$query_args['to_date'],
					$limit
				)
			);

			if ( '' !== $wpdb->last_error ) {
				return new \WP_Error( 'bsearch_stats_query_failed', __( 'Could not read Better Search statistics.', 'better-search' ) );
			}
		}

		$queries = array();
		foreach ( $rows as $row ) {
			$term = (string) $row->name;
			if ( ! Helpers::has_banned_words( $term ) ) {
				$queries[] = array(
					'term'  => $term,
					'count' => (int) $row->searches,
				);
			}
		}

		return $queries;
	}
}
