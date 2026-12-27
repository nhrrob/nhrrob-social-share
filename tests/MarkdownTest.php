<?php
namespace NHRRob\SocialShare\Tests;

use NHRRob\SocialShare\Hand\Markdown;
use PHPUnit\Framework\TestCase;
use WP_Mock;

/**
 * A post's HTML becomes Markdown that dev.to shows the same way.
 */
class MarkdownTest extends TestCase {

	protected function setUp(): void {
		WP_Mock::setUp();
	}

	protected function tearDown(): void {
		WP_Mock::tearDown();
	}

	public function test_headings_paragraphs_and_inline_marks() {
		$html = '<h2>Why</h2><p>A <a href="https://example.com/">link</a>, <em>some</em> <strong>bold </strong>and <code>wp_die()</code>.<br>Next line</p>';

		$this->assertSame(
			"## Why\n\nA [link](https://example.com/), _some_ **bold** and `wp_die()`.  \nNext line",
			Markdown::from_html( $html )
		);
	}

	public function test_code_blocks_keep_their_text_and_language() {
		$html = "<pre><code class=\"language-php\">if ( \$a &lt; 2 ) {\n\techo '&amp;';\n}\n</code></pre><p>After</p>";

		$this->assertSame( "```php\nif ( \$a < 2 ) {\n\techo '&';\n}\n```\n\nAfter", Markdown::from_html( $html ) );
	}

	public function test_lists_nested_lists_quotes_and_pictures() {
		$html = '<ul><li>One<ul><li>Inner</li></ul></li><li><p>Two</p></li></ul><ol><li>First</li><li>Second</li></ol>'
			. '<blockquote><p>Quoted</p><p>Twice</p></blockquote><figure><img src="https://example.com/a.png" alt="A chart"><figcaption>The chart</figcaption></figure><hr>';

		$this->assertSame(
			"- One\n   - Inner\n- Two\n\n1. First\n2. Second\n\n> Quoted\n> \n> Twice\n\n![A chart](https://example.com/a.png)\n_The chart_\n\n---",
			Markdown::from_html( $html )
		);
	}

	public function test_scripts_are_dropped_and_tables_become_pipe_tables() {
		$html = '<p>Text<script>alert(1)</script></p><table><thead><tr><th></th><th>Before</th></tr></thead><tbody><tr><td>Zip</td><td><code>a|b</code> 280 KB</td></tr></tbody></table>';

		$this->assertSame( "Text\n\n|  | Before |\n|---|---|\n| Zip | `a\\|b` 280 KB |", Markdown::from_html( $html ) );
	}

	public function test_body_is_the_markdown_without_front_matter_and_takes_the_filter() {
		$post = (object) array(
			'ID'           => 1,
			'post_content' => '<p>Hello <strong>there</strong>.</p>',
		);

		WP_Mock::userFunction( 'has_blocks' )->andReturn( false );
		WP_Mock::userFunction( 'wpautop' )->andReturnArg( 0 );
		WP_Mock::userFunction( 'do_shortcode' )->andReturnArg( 0 );
		WP_Mock::onFilter( 'nhrrob_social_share_markdown' )->with( 'Hello **there**.', $post )->reply( 'Custom body' );

		$this->assertSame( 'Custom body', Markdown::body( $post ) );
	}

	public function test_tags_are_lower_case_letters_and_digits_at_most_four() {
		WP_Mock::userFunction( 'get_the_tags' )->andReturn(
			array_map(
				function ( $name ) {
					return (object) array( 'name' => $name );
				},
				array( 'Claude Code', 'PHP 8', 'claude-code', 'WordPress', 'Laravel', 'Git' )
			)
		);

		$this->assertSame( array( 'claudecode', 'php8', 'wordpress', 'laravel' ), Markdown::tags( 1 ) );
	}
}
