<?php

namespace PedalCMS\Tests;

class BreadcrumbsYoastTest extends FeatureTestCase {

	/**
	 * Original has_archive value of the course post type.
	 *
	 * @var mixed
	 */
	private $original_has_archive;

	/**
	 * Original rewrite value of the course post type.
	 *
	 * @var mixed
	 */
	private $original_rewrite;

	public function set_up(): void {
		parent::set_up();
		$this->set_permalink_structure( '/%postname%/' );

		// Same as the issue: the course archive slug is overridden to "training".
		$post_type                  = get_post_type_object( 'pedalcms_course' );
		$this->original_has_archive = $post_type->has_archive;
		$this->original_rewrite     = $post_type->rewrite;
		$post_type->has_archive     = 'training';
		// The test suite registers post types with plain permalinks, so WordPress never filled in the rewrite defaults.
		$post_type->rewrite = wp_parse_args(
			(array) $post_type->rewrite,
			[
				'with_front' => true,
				'pages'      => true,
				'feeds'      => true,
			]
		);
	}

	public function tear_down(): void {
		$post_type              = get_post_type_object( 'pedalcms_course' );
		$post_type->has_archive = $this->original_has_archive;
		$post_type->rewrite     = $this->original_rewrite;
		parent::tear_down();
	}

	/**
	 * A trail like the one Yoast builds for a course, with the archive URL from stale indexables.
	 *
	 * @return array
	 */
	private function yoast_trail(): array {
		return [
			[
				'url'  => home_url( '/' ),
				'text' => 'Home',
			],
			[
				'url'       => home_url( '/courses/' ),
				'text'      => 'Courses',
				'ptarchive' => 'pedalcms_course',
			],
			[
				'url'       => home_url( '/shop/' ),
				'text'      => 'Products',
				'ptarchive' => 'product',
			],
			[
				'url'  => home_url( '/course/intro/' ),
				'text' => 'Intro',
				'id'   => 123,
			],
		];
	}

	public function test_stale_archive_crumb_points_at_the_overridden_archive(): void {
		$course = self::factory()->post->create( [ 'post_type' => 'pedalcms_course' ] );
		$this->go_to( get_permalink( $course ) );

		$crumbs = apply_filters( 'wpseo_breadcrumb_links', $this->yoast_trail() );

		$this->assertSame( home_url( '/training/' ), $crumbs[1]['url'] );
	}

	public function test_other_crumbs_are_left_alone(): void {
		$trail  = $this->yoast_trail();
		$crumbs = \PedalCMS\Core\yoast_refresh_archive_urls( $trail );

		$this->assertSame( $trail[0], $crumbs[0] );
		$this->assertSame( $trail[2], $crumbs[2] ); // Not a PedalCMS post type.
		$this->assertSame( $trail[3], $crumbs[3] );
	}

	public function test_non_array_crumbs_do_not_fatal(): void {
		$trail = [ 'not-a-crumb', [ 'ptarchive' => 'pedalcms_course' ] ];

		$crumbs = \PedalCMS\Core\yoast_refresh_archive_urls( $trail );

		$this->assertSame( 'not-a-crumb', $crumbs[0] );
		$this->assertSame( home_url( '/training/' ), $crumbs[1]['url'] );
	}
}
