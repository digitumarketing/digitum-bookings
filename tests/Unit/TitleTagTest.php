<?php
/**
 * Widget title tags (0.9.9): labels by default, headings only on purpose.
 *
 * @package Digitum\Bookings
 */

namespace Digitum\Bookings\Tests\Unit;

use Brain\Monkey\Filters;
use Digitum\Bookings\Frontend\Template;

final class TitleTagTest extends TestCase {

	public function test_default_is_a_paragraph(): void {
		$this->assertSame( 'p', Template::title_tag( '', 'widget' ) );
		$this->assertSame( 'p', Template::title_tag( '', 'card' ) );
	}

	public function test_allowed_tags_pass(): void {
		foreach ( array( 'p', 'div', 'span', 'h2', 'h3', 'h4', 'h5', 'h6' ) as $tag ) {
			$this->assertSame( $tag, Template::title_tag( $tag, 'widget' ) );
		}
		$this->assertSame( 'h3', Template::title_tag( ' H3 ', 'card' ), 'Case and spaces do not matter.' );
	}

	public function test_anything_else_falls_back_to_p(): void {
		foreach ( array( 'h1', 'script', 'marquee', 'h2 onclick=x', 'section' ) as $tag ) {
			$this->assertSame( 'p', Template::title_tag( $tag, 'widget' ), $tag );
		}
	}

	public function test_filter_gets_tag_context_and_view(): void {
		$view = array( 'id' => 'dgb-7' );
		Filters\expectApplied( 'dgb_title_tag' )->once()->with( 'p', 'card', $view )->andReturn( 'h4' );
		$this->assertSame( 'h4', Template::title_tag( '', 'card', $view ) );
	}

	public function test_filtered_tag_is_checked_too(): void {
		Filters\expectApplied( 'dgb_title_tag' )->once()->andReturn( 'iframe' );
		$this->assertSame( 'p', Template::title_tag( 'h3', 'widget' ) );
	}

	public function test_invalid_setting_reaches_the_filter_as_p(): void {
		Filters\expectApplied( 'dgb_title_tag' )->once()->with( 'p', 'widget', array() )->andReturn( 'p' );
		$this->assertSame( 'p', Template::title_tag( 'blink', 'widget' ) );
	}
}
