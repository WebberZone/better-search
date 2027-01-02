<?php

declare( strict_types=1 );

class StatisticsDeleteTest extends WP_UnitTestCase {
	public function test_row_delete_preserves_term_and_other_rows(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$term  = "phpunit O'Reilly+👴+100%+&amp;";
		$other = $term . '+';
		foreach ( array( $term, $other ) as $value ) {
			$wpdb->insert( $wpdb->prefix . 'bsearch', array( 'searchvar' => $value, 'cntaccess' => 1 ) );
			$wpdb->insert( $wpdb->prefix . 'bsearch_daily', array( 'searchvar' => $value, 'cntaccess' => 1, 'dp_date' => '2026-12-01' ) );
		}

		$table  = new \WebberZone\Better_Search\Admin\Statistics_Table();
		$markup = new DOMDocument();
		$markup->loadHTML( '<?xml encoding="UTF-8">' . $table->column_title( array( 'title' => $term ) ) );
		$this->assertSame( $term, $markup->getElementsByTagName( 'button' )->item( 0 )->getAttribute( 'value' ) );
		$nonce  = wp_create_nonce( 'bsearch_delete_entry' );
		$seen   = array();
		$record = static function ( $value ) use ( &$seen ) { $seen[] = $value; };
		add_action( 'bsearch_delete_search_entry', $record );
		$_GET     = array( 'action' => 'delete', 'id' => $term, '_wpnonce' => $nonce );
		$_POST    = array();
		$_REQUEST = $_GET;
		$table->process_bulk_action();
		$this->assertSame( array(), $seen );

		$_GET     = array();
		$_POST    = array( 'bsearch_delete_term' => wp_slash( $term ), '_wpnonce' => $nonce );
		$_REQUEST = $_POST;
		$table->process_bulk_action();
		$this->assertSame( array( $term ), $seen );
		ob_start();
		$table->display_delete_notices();
		$this->assertStringContainsString( '1 search term removed from Popular Searches.', ob_get_clean() );
		foreach ( array( 'bsearch', 'bsearch_daily' ) as $suffix ) {
			$rows = $wpdb->get_col( "SELECT searchvar FROM {$wpdb->prefix}{$suffix}" );
			$this->assertNotContains( $term, $rows );
			$this->assertContains( $other, $rows );
		}
		remove_action( 'bsearch_delete_search_entry', $record );
		$_GET = $_POST = $_REQUEST = array();
	}

	public function test_bulk_delete_preserves_terms_and_reports_outcomes(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$terms = array( 'phpunit A&B', 'phpunit &amp; literal', 'phpunit missing' );
		foreach ( array_slice( $terms, 0, 2 ) as $term ) {
			$wpdb->insert( $wpdb->prefix . 'bsearch', array( 'searchvar' => $term, 'cntaccess' => 1 ) );
			$wpdb->insert( $wpdb->prefix . 'bsearch_daily', array( 'searchvar' => $term, 'cntaccess' => 1, 'dp_date' => '2026-12-01' ) );
		}
		$table = new \WebberZone\Better_Search\Admin\Statistics_Table();
		foreach ( array_slice( $terms, 0, 2 ) as $term ) {
			$markup = new DOMDocument();
			$markup->loadHTML( $table->column_cb( array( 'title' => $term ) ) );
			$this->assertSame( $term, $markup->getElementsByTagName( 'input' )->item( 0 )->getAttribute( 'value' ) );
		}
		$_GET     = array();
		$_POST    = array( 'action' => 'bulk-delete', 'search' => wp_slash( $terms ), '_wpnonce' => wp_create_nonce( 'bulk-popular_searches' ) );
		$_REQUEST = $_POST;
		$table->process_bulk_action();
		ob_start();
		$table->display_delete_notices();
		$notices = ob_get_clean();
		$this->assertStringContainsString( '2 search terms removed from Popular Searches.', $notices );
		$this->assertStringContainsString( '1 search term was not found.', $notices );
		foreach ( array( 'bsearch', 'bsearch_daily' ) as $suffix ) {
			$rows = $wpdb->get_col( "SELECT searchvar FROM {$wpdb->prefix}{$suffix}" );
			foreach ( $terms as $term ) {
				$this->assertNotContains( $term, $rows );
			}
		}
		$_GET = $_POST = $_REQUEST = array();
	}

	public function test_partial_failure_is_reported(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$term = 'phpunit failed daily deletion';
		$wpdb->insert( $wpdb->prefix . 'bsearch', array( 'searchvar' => $term, 'cntaccess' => 1 ) );
		$wpdb->insert( $wpdb->prefix . 'bsearch_daily', array( 'searchvar' => $term, 'cntaccess' => 1, 'dp_date' => '2026-12-01' ) );
		$filter = static function ( $query ) use ( $wpdb ) {
			return 0 === strpos( $query, "DELETE FROM `{$wpdb->prefix}bsearch_daily`" ) ? 'DELETE FROM nonexistent_bsearch_test_table' : $query;
		};
		add_filter( 'query', $filter );
		$previous = $wpdb->suppress_errors( true );
		$table    = new \WebberZone\Better_Search\Admin\Statistics_Table();
		$_POST    = array( 'bsearch_delete_term' => $term, '_wpnonce' => wp_create_nonce( 'bsearch_delete_entry' ) );
		$_GET     = array();
		$_REQUEST = $_POST;
		$table->process_bulk_action();
		$wpdb->suppress_errors( $previous );
		remove_filter( 'query', $filter );
		ob_start();
		$table->display_delete_notices();
		$notice = ob_get_clean();
		$this->assertStringContainsString( 'could not be fully deleted', $notice );
		$this->assertStringNotContainsString( '1 search term removed from Popular Searches.', $notice );
		$this->assertSame( '1', $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}bsearch_daily WHERE searchvar = %s", $term ) ) );
		$_GET = $_POST = $_REQUEST = array();
	}

	public function test_bulk_reports_partial_failure_and_success(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$terms = array( 'phpunit bulk success', 'phpunit bulk failure' );
		foreach ( $terms as $term ) {
			$wpdb->insert( $wpdb->prefix . 'bsearch', array( 'searchvar' => $term, 'cntaccess' => 1 ) );
			$wpdb->insert( $wpdb->prefix . 'bsearch_daily', array( 'searchvar' => $term, 'cntaccess' => 1, 'dp_date' => '2026-12-01' ) );
		}
		$filter = static function ( $query ) use ( $wpdb ) {
			if ( 0 === strpos( $query, "DELETE FROM `{$wpdb->prefix}bsearch_daily`" ) && false !== strpos( $query, 'phpunit bulk failure' ) ) {
				return 'DELETE FROM nonexistent_bsearch_test_table';
			}
			return $query;
		};
		add_filter( 'query', $filter );
		$previous = $wpdb->suppress_errors( true );
		$table    = new \WebberZone\Better_Search\Admin\Statistics_Table();
		$_GET     = array();
		$_POST    = array( 'action' => 'bulk-delete', 'search' => $terms, '_wpnonce' => wp_create_nonce( 'bulk-popular_searches' ) );
		$_REQUEST = $_POST;
		$table->process_bulk_action();
		$wpdb->suppress_errors( $previous );
		remove_filter( 'query', $filter );
		ob_start();
		$table->display_delete_notices();
		$notice = ob_get_clean();
		$this->assertStringContainsString( '1 search term removed from Popular Searches.', $notice );
		$this->assertStringContainsString( '1 search term could not be fully deleted.', $notice );
		$this->assertSame( '1', $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}bsearch_daily WHERE searchvar = %s", $terms[1] ) ) );
		$_GET = $_POST = $_REQUEST = array();
	}
}
