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
		foreach ( array( 'bsearch', 'bsearch_daily' ) as $suffix ) {
			$rows = $wpdb->get_col( "SELECT searchvar FROM {$wpdb->prefix}{$suffix}" );
			$this->assertNotContains( $term, $rows );
			$this->assertContains( $other, $rows );
		}
		remove_action( 'bsearch_delete_search_entry', $record );
		$_GET = $_POST = $_REQUEST = array();
	}
}
