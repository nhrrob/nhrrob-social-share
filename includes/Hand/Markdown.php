<?php
/**
 * A post as Markdown with front matter, for dev.to's editor (`Links`).
 *
 * @package NHRRob\SocialShare
 */

namespace NHRRob\SocialShare\Hand;

use NHRRob\SocialShare\Linkedin\Image;

defined( 'ABSPATH' ) || exit;

/**
 * Markdown Class
 *
 * Turns the post's HTML into Markdown: headings, paragraphs, links, bold and
 * italic, inline code, code blocks with their language, lists, quotes,
 * pictures, tables and rules. Anything else keeps its text.
 */
class Markdown {

	/**
	 * Elements whose content is dropped.
	 */
	const SKIP = array( 'script', 'style', 'noscript', 'iframe', 'form', 'button', 'svg' );

	/**
	 * The post with front matter: its title, unpublished, the canonical URL
	 * pointing back to the post, up to four of its tags and its picture.
	 * dev.to's editor takes only the title and tags from a prefilled post;
	 * the rest counts in its basic Markdown editor and in a pasted post.
	 *
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	public static function post( $post ) {
		$front = array(
			'title'         => self::title( $post ),
			'published'     => 'false',
			'canonical_url' => get_permalink( $post ),
			'tags'          => implode( ', ', self::tags( $post->ID ) ),
			'cover_image'   => Image::url( $post ),
		);

		$lines = array( '---' );

		foreach ( array_filter( $front, 'strlen' ) as $key => $value ) {
			// Unquoted: dev.to's editor keeps quotes as part of the title.
			$lines[] = $key . ': ' . $value;
		}

		$lines[] = '---';

		return implode( "\n", $lines ) . "\n\n" . self::body( $post ) . "\n";
	}

	/**
	 * The post's title on one line, as dev.to takes it.
	 *
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	public static function title( $post ) {
		return str_replace( array( "\r", "\n" ), ' ', html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * The post as Markdown without front matter, for dev.to's API. The
	 * `nhrrob_social_share_markdown` filter can give its own body.
	 *
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	public static function body( $post ) {
		$html = has_blocks( $post->post_content ) ? do_blocks( $post->post_content ) : wpautop( $post->post_content );

		/**
		 * The Markdown body of a post on dev.to. A site that keeps its posts
		 * as Markdown can give its own instead of the one made from the HTML.
		 *
		 * @param string   $markdown The body made from the post's HTML.
		 * @param \WP_Post $post     Post.
		 */
		$body = (string) apply_filters( 'nhrrob_social_share_markdown', self::from_html( do_shortcode( $html ) ), $post );

		return trim( $body );
	}

	/**
	 * Up to four of the post's tags, as dev.to takes them: lower case letters and digits only.
	 *
	 * @param int $post_id Post ID.
	 * @return string[]
	 */
	public static function tags( $post_id ) {
		$tags = array();

		foreach ( (array) get_the_tags( $post_id ) as $tag ) {
			$name = is_object( $tag ) ? strtolower( preg_replace( '/[^A-Za-z0-9]/', '', $tag->name ) ) : '';

			if ( '' !== $name && ! in_array( $name, $tags, true ) ) {
				$tags[] = $name;
			}
		}

		return array_slice( $tags, 0, 4 );
	}

	/**
	 * HTML to Markdown.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public static function from_html( $html ) {
		if ( ! class_exists( 'DOMDocument' ) ) {
			return trim( wp_strip_all_tags( $html ) );
		}

		$dom      = new \DOMDocument();
		$previous = libxml_use_internal_errors( true );

		$dom->loadHTML( '<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		$body = $dom->getElementsByTagName( 'body' )->item( 0 );
		$text = $body ? self::blocks( $body ) : '';

		return trim( preg_replace( "/\n{3,}/", "\n\n", $text ) );
	}

	/**
	 * The children of a node, each block apart from the next by a blank line.
	 *
	 * @param \DOMNode $node Node.
	 * @return string
	 */
	private static function blocks( $node ) {
		$out    = '';
		$inline = '';

		foreach ( $node->childNodes as $child ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			if ( self::is_block( $child ) ) {
				$out   .= self::paragraph( $inline ) . self::block( $child );
				$inline = '';
			} else {
				$inline .= self::inline( $child );
			}
		}

		return $out . self::paragraph( $inline );
	}

	/**
	 * Text between blocks, as a paragraph of its own.
	 *
	 * @param string $text Inline Markdown.
	 * @return string
	 */
	private static function paragraph( $text ) {
		$text = trim( preg_replace( '/\n[ \t]+/', "\n", $text ) );

		return '' === $text ? '' : $text . "\n\n";
	}

	/**
	 * Whether a node is a block, such as a heading or a list.
	 *
	 * @param \DOMNode $node Node.
	 * @return bool
	 */
	private static function is_block( $node ) {
		return $node instanceof \DOMElement && in_array( strtolower( $node->nodeName ), array( 'p', 'div', 'section', 'article', 'figure', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'pre', 'blockquote', 'hr', 'table' ), true ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	}

	/**
	 * One block.
	 *
	 * @param \DOMElement $node Element.
	 * @return string
	 */
	private static function block( $node ) {
		$tag = strtolower( $node->nodeName ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

		if ( preg_match( '/^h([1-6])$/', $tag, $level ) ) {
			return str_repeat( '#', (int) $level[1] ) . ' ' . trim( self::inline_children( $node ) ) . "\n\n";
		}

		switch ( $tag ) {
			case 'p':
				return self::paragraph( self::inline_children( $node ) );
			case 'pre':
				return self::code_block( $node );
			case 'ul':
			case 'ol':
				return self::items( $node, 'ol' === $tag, 0 ) . "\n";
			case 'blockquote':
				return preg_replace( '/^/m', '> ', trim( self::blocks( $node ) ) ) . "\n\n";
			case 'hr':
				return "---\n\n";
			case 'table':
				return self::table( $node );
			default:
				return self::blocks( $node );
		}
	}

	/**
	 * A table, its first row the header. A cell's text is kept on one line.
	 *
	 * @param \DOMElement $node The `table` element.
	 * @return string
	 */
	private static function table( $node ) {
		$rows = array();

		foreach ( $node->getElementsByTagName( 'tr' ) as $row ) {
			$cells = array();

			foreach ( $row->childNodes as $cell ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				if ( $cell instanceof \DOMElement && in_array( strtolower( $cell->nodeName ), array( 'td', 'th' ), true ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
					$cells[] = str_replace( '|', '\\|', trim( preg_replace( '/\s+/', ' ', self::inline_children( $cell ) ) ) );
				}
			}

			$rows[] = '| ' . implode( ' | ', $cells ) . ' |';

			if ( 1 === count( $rows ) ) {
				$rows[] = '|' . str_repeat( '---|', count( $cells ) );
			}
		}

		return $rows ? implode( "\n", $rows ) . "\n\n" : '';
	}

	/**
	 * A code block, fenced, with its language when its class names one.
	 *
	 * @param \DOMElement $node The `pre` element.
	 * @return string
	 */
	private static function code_block( $node ) {
		$code     = $node->getElementsByTagName( 'code' )->item( 0 );
		$classes  = ( $code ? $code->getAttribute( 'class' ) : '' ) . ' ' . $node->getAttribute( 'class' );
		$language = preg_match( '/(?:language|lang)-([A-Za-z0-9_+-]+)/', $classes, $match ) ? $match[1] : '';
		$text     = rtrim( ( $code ? $code : $node )->textContent, "\n" ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$fence    = false !== strpos( $text, '```' ) ? '````' : '```';

		return $fence . $language . "\n" . $text . "\n" . $fence . "\n\n";
	}

	/**
	 * A list, nested lists indented under their item.
	 *
	 * @param \DOMElement $node    The `ul` or `ol` element.
	 * @param bool        $ordered Numbered.
	 * @param int         $depth   How deep it is nested.
	 * @return string
	 */
	private static function items( $node, $ordered, $depth ) {
		$out    = '';
		$number = 0;

		foreach ( $node->childNodes as $item ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			if ( ! $item instanceof \DOMElement || 'li' !== strtolower( $item->nodeName ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				continue;
			}

			++$number;
			$text   = '';
			$nested = '';

			foreach ( $item->childNodes as $child ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				$tag = $child instanceof \DOMElement ? strtolower( $child->nodeName ) : ''; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

				if ( 'ul' === $tag || 'ol' === $tag ) {
					$nested .= self::items( $child, 'ol' === $tag, $depth + 1 );
				} elseif ( 'p' === $tag ) {
					$text .= ' ' . self::inline_children( $child );
				} else {
					$text .= self::inline( $child );
				}
			}

			$out .= str_repeat( '   ', $depth ) . ( $ordered ? $number . '. ' : '- ' ) . trim( preg_replace( '/\s+/', ' ', $text ) ) . "\n" . $nested;
		}

		return $out;
	}

	/**
	 * The inline Markdown of an element's children.
	 *
	 * @param \DOMNode $node Node.
	 * @return string
	 */
	private static function inline_children( $node ) {
		$out = '';

		foreach ( $node->childNodes as $child ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$out .= self::inline( $child );
		}

		return $out;
	}

	/**
	 * One inline node: text, a link, emphasis, code, a picture or a line break.
	 *
	 * @param \DOMNode $node Node.
	 * @return string
	 */
	private static function inline( $node ) {
		if ( $node instanceof \DOMText ) {
			return preg_replace( '/\s+/', ' ', $node->textContent ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}

		if ( ! $node instanceof \DOMElement ) {
			return '';
		}

		$tag = strtolower( $node->nodeName ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

		if ( in_array( $tag, self::SKIP, true ) ) {
			return '';
		}

		if ( self::is_block( $node ) ) {
			return "\n\n" . trim( self::block( $node ) ) . "\n\n";
		}

		$text = self::inline_children( $node );

		switch ( $tag ) {
			case 'br':
				return "  \n";
			case 'strong':
			case 'b':
				return self::wrap( $text, '**' );
			case 'em':
			case 'i':
				return self::wrap( $text, '_' );
			case 'code':
				$code = $node->textContent; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				return false !== strpos( $code, '`' ) ? '`` ' . $code . ' ``' : '`' . $code . '`';
			case 'a':
				$href = $node->getAttribute( 'href' );
				return '' === $href || '' === trim( $text ) ? $text : '[' . trim( $text ) . '](' . $href . ')';
			case 'img':
				return '![' . $node->getAttribute( 'alt' ) . '](' . $node->getAttribute( 'src' ) . ')';
			case 'figcaption':
				return "\n" . self::wrap( $text, '_' ) . "\n";
			default:
				return $text;
		}
	}

	/**
	 * Emphasis around text, with the spaces at its ends kept outside.
	 *
	 * @param string $text Text.
	 * @param string $mark `**` or `_`.
	 * @return string
	 */
	private static function wrap( $text, $mark ) {
		if ( '' === trim( $text ) ) {
			return $text;
		}

		preg_match( '/^(\s*)(.*?)(\s*)$/s', $text, $parts );

		return $parts[1] . $mark . $parts[2] . $mark . $parts[3];
	}
}
