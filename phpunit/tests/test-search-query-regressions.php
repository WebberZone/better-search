<?php

declare( strict_types=1 );

class SearchQueryRegressionsTest extends WP_UnitTestCase {

	public function test_like_taxonomy_search_matches_term_descriptions(): void {
		$id   = self::factory()->post->create( array( 'post_title' => 'anchor', 'post_status' => 'publish' ) );
		$term = wp_insert_term( 'label', 'category', array( 'description' => 'needle description' ) );
		$this->assertIsArray( $term );
		wp_set_post_terms( $id, array( $term['term_id'] ), 'category' );

		$query = new Better_Search_Query(
			array(
				's'                  => 'needle',
				'post_type'          => 'post',
				'post_status'        => 'publish',
				'posts_per_page'     => 10,
				'use_custom_tables'   => false,
				'use_fulltext'       => false,
				'search_taxonomies'   => true,
				'search_excerpt'      => false,
				'search_meta'        => false,
				'search_authors'     => false,
				'search_comments'    => false,
				'fuzzy_search_level' => 'off',
			)
		);

		$this->assertSame( array( $id ), wp_list_pluck( $query->posts, 'ID' ) );
	}

	public function test_native_query_field_weights_boost_meta_matches(): void {
		$boosted = self::factory()->post->create( array( 'post_title' => 'anchor one', 'post_status' => 'publish' ) );
		$plain   = self::factory()->post->create( array( 'post_title' => 'anchor two', 'post_status' => 'publish' ) );
		add_post_meta( $boosted, 'allowed', 'anchor' );

		$args = array(
			's'                  => 'anchor',
			'post_type'          => 'post',
			'post_status'        => 'publish',
			'posts_per_page'     => 10,
			'use_custom_tables'  => false,
			'use_fulltext'       => false,
			'search_taxonomies'  => false,
			'search_excerpt'     => false,
			'search_meta'        => true,
			'search_authors'     => false,
			'search_comments'    => false,
			'fuzzy_search_level' => 'off',
			'weight_meta'        => 500,
		);

		$query = new Better_Search_Query( $args );
		$this->assertSame( $boosted, (int) $query->posts[0]->ID );

		$args['weight_meta'] = 0;
		$unweighted          = new Better_Search_Query( $args );
		$this->assertContains( $plain, wp_list_pluck( $unweighted->posts, 'ID' ) );
	}

	public function test_date_ordered_search_displays_relevance_without_changing_result_order(): void {
		$previous_settings = get_option( 'bsearch_settings', array() );
		$search_term      = 'scoretest' . wp_rand();
		$newer             = self::factory()->post->create(
			array(
				'post_title'  => 'anchor newer',
				'post_status' => 'publish',
				'post_date'   => '2026-12-01 12:00:00',
			)
		);
		$older             = self::factory()->post->create(
			array(
				'post_title'  => 'anchor anchor older',
				'post_status' => 'publish',
				'post_date'   => '2025-12-01 12:00:00',
			)
		);
		$args              = array(
			's'                  => $search_term,
			'post_type'          => 'post',
			'post_status'        => 'publish',
			'posts_per_page'     => 1,
			'orderby'            => 'date',
			'order'              => 'DESC',
			'use_custom_tables'  => false,
			'use_fulltext'       => true,
			'min_relevance'      => 0,
			'cache'              => true,
			'fuzzy_search_level' => 'off',
		);
		global $wpdb;
		$score_field = static function ( $field_score ) use ( $wpdb, $older ) {
			return "CASE WHEN {$wpdb->posts}.ID = {$older} THEN 20 ELSE 10 END";
		};
		$where_match = static function () use ( $wpdb, $newer, $older ) {
			return "{$wpdb->posts}.ID IN ({$newer}, {$older})";
		};
		add_filter( 'bsearch_posts_match_field', $score_field );
		add_filter( 'better_search_query_posts_where_match', $where_match );

		try {
			update_option( 'bsearch_settings', array_merge( bsearch_settings_defaults(), (array) $previous_settings, array( 'display_relevance' => 1 ) ) );
			$with_relevance = new Better_Search_Query( $args );

			$this->assertSame( array( $newer ), wp_list_pluck( $with_relevance->posts, 'ID' ), $with_relevance->request );
			$this->assertSame( 20.0, (float) $with_relevance->topscore );
			$this->assertStringContainsString( '50%', get_bsearch_score( array( 'score' => $with_relevance->post_scores[ $newer ], 'topscore' => $with_relevance->topscore ) ) );
			$warm = new Better_Search_Query( $args );
			$this->assertSame( array( $newer ), wp_list_pluck( $warm->posts, 'ID' ) );
			$this->assertSame( 20.0, (float) $warm->topscore );

			$args['paged'] = 2;
			$paged = new Better_Search_Query( $args );
			$this->assertSame( array( $older ), wp_list_pluck( $paged->posts, 'ID' ) );
			$this->assertSame( 20.0, (float) $paged->topscore );
			unset( $args['paged'] );

			update_option( 'bsearch_settings', array_merge( bsearch_settings_defaults(), (array) $previous_settings, array( 'display_relevance' => 0 ) ) );
			$without_relevance = new Better_Search_Query( $args );

			$this->assertSame( array( $newer ), wp_list_pluck( $without_relevance->posts, 'ID' ) );
			$this->assertSame( 0.0, (float) $without_relevance->topscore );
		} finally {
			remove_filter( 'bsearch_posts_match_field', $score_field );
			remove_filter( 'better_search_query_posts_where_match', $where_match );
			update_option( 'bsearch_settings', $previous_settings );
		}
	}

	public function test_posts_from_different_sites_with_the_same_id_are_kept(): void {
		$here  = get_post( self::factory()->post->create() );
		$other = clone $here;

		$other->blog_id = get_current_blog_id() + 1;

		$this->assertCount( 2, WebberZone\Better_Search\Frontend\Language_Handler::translate_ids( array( $here, $other ) ) );
		$this->assertCount( 1, WebberZone\Better_Search\Frontend\Language_Handler::translate_ids( array( $here, $here ) ) );
	}
}
