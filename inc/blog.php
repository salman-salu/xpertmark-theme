<?php
/**
 * Blog home and archives (1.0.92, 30 Dec 2026), laid out after the Cloudways blog:
 * category bar, a featured article beside a "Most popular" list, a row of cards per
 * category, then every article in a paginated grid.
 *
 * Blocks (server-rendered, previews in the Site Editor via assets/js/blog-editor.js):
 * - xpertmark/blog-nav       category chips; marks the current category
 * - xpertmark/blog-featured  newest post as a large card + "Most popular" (sticky posts,
 *                            topped up with the next newest); hidden on page 2+
 * - xpertmark/blog-sections  one row of cards per category, largest first; hidden on page 2+
 * - xpertmark/post-card      one card inside a Query Loop (used for "All articles")
 *
 * Card teaser = first bullet of the post's Key takeaways box, else the manual excerpt,
 * else the Rank Math description, else the start of the post.
 *
 * @package XpertMark
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The post's main category: Rank Math's primary category, else its first real category.
 *
 * @param int $post_id Post ID.
 * @return WP_Term|null
 */
function xpertmark_post_primary_category( $post_id ) {
	$primary = (int) get_post_meta( $post_id, 'rank_math_primary_category', true );
	if ( $primary ) {
		$term = get_term( $primary, 'category' );
		if ( $term instanceof WP_Term ) {
			return $term;
		}
	}
	$cats = get_the_category( $post_id );
	foreach ( $cats as $cat ) {
		if ( (int) get_option( 'default_category' ) !== (int) $cat->term_id ) {
			return $cat;
		}
	}
	return $cats ? $cats[0] : null;
}

/**
 * Short teaser for a card.
 *
 * @param int $post_id Post ID.
 * @param int $words   Word limit.
 */
function xpertmark_post_teaser( $post_id, $words = 24 ) {
	$content = (string) get_post_field( 'post_content', $post_id );
	$text    = '';

	$pos = strpos( $content, 'xm-takeaways' );
	if ( false !== $pos && preg_match( '#<li\b[^>]*>(.*?)</li>#is', substr( $content, $pos, 3000 ), $m ) ) {
		$text = $m[1];
	}
	if ( '' === trim( wp_strip_all_tags( $text ) ) ) {
		$text = (string) get_post_field( 'post_excerpt', $post_id );
	}
	if ( '' === trim( wp_strip_all_tags( $text ) ) ) {
		$desc = (string) get_post_meta( $post_id, 'rank_math_description', true );
		$text = false === strpos( $desc, '%' ) ? $desc : '';
	}
	if ( '' === trim( wp_strip_all_tags( $text ) ) ) {
		$text = excerpt_remove_blocks( strip_shortcodes( $content ) );
	}
	return wp_trim_words( wp_strip_all_tags( $text ), $words, '…' );
}

/**
 * Author, reading time and date line for cards.
 *
 * @param int $post_id Post ID.
 */
function xpertmark_post_card_meta( $post_id ) {
	$author  = xpertmark_author_details();
	$minutes = xpertmark_reading_minutes( $post_id );
	return sprintf(
		'<p class="xm-pc__meta"><span>%1$s</span><span aria-hidden="true">·</span><span>%2$s</span><span aria-hidden="true">·</span><time datetime="%3$s">%4$s</time></p>',
		esc_html( $author['name'] ),
		/* translators: %d: minutes */
		esc_html( sprintf( _n( '%d min read', '%d min read', $minutes, 'xpertmark' ), $minutes ) ),
		esc_attr( get_post_time( 'c', false, $post_id ) ),
		esc_html( get_the_date( 'j M Y', $post_id ) )
	);
}

/**
 * One article card.
 *
 * @param int   $post_id Post ID.
 * @param array $args    variant (card|featured|mini), heading (h2|h3), words, image, eager.
 */
function xpertmark_post_card( $post_id, $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'variant' => 'card',
			'heading' => 'h3',
			'words'   => 22,
			'image'   => true,
			'eager'   => false,
		)
	);
	$tag   = in_array( $args['heading'], array( 'h2', 'h3', 'h4' ), true ) ? $args['heading'] : 'h3';
	$url   = get_permalink( $post_id );
	$title = get_the_title( $post_id );
	$cat   = xpertmark_post_primary_category( $post_id );

	$media = '';
	if ( $args['image'] && has_post_thumbnail( $post_id ) ) {
		$img_attrs = array(
			'class'   => 'xm-pc__img',
			'alt'     => '',
			'loading' => $args['eager'] ? 'eager' : 'lazy',
			'sizes'   => 'featured' === $args['variant'] ? '(max-width: 900px) 100vw, 760px' : '(max-width: 600px) 100vw, 380px',
		);
		if ( $args['eager'] ) {
			$img_attrs['fetchpriority'] = 'high';
		}
		$media = sprintf(
			'<a class="xm-pc__media" href="%1$s" tabindex="-1" aria-hidden="true">%2$s</a>',
			esc_url( $url ),
			get_the_post_thumbnail( $post_id, 'featured' === $args['variant'] ? 'large' : 'medium_large', $img_attrs )
		);
	}

	$label = $cat ? sprintf( '<a class="xm-pc__cat" href="%1$s">%2$s</a>', esc_url( get_category_link( $cat ) ), esc_html( $cat->name ) ) : '';
	$teaser = $args['words'] > 0 ? '<p class="xm-pc__excerpt">' . esc_html( xpertmark_post_teaser( $post_id, $args['words'] ) ) . '</p>' : '';

	return sprintf(
		'<article class="xm-pc xm-pc--%1$s">%2$s<div class="xm-pc__body">%3$s<%4$s class="xm-pc__title"><a href="%5$s">%6$s</a></%4$s>%7$s%8$s</div></article>',
		esc_attr( $args['variant'] ),
		$media,
		$label,
		$tag,
		esc_url( $url ),
		esc_html( wp_strip_all_tags( $title ) ),
		$teaser,
		xpertmark_post_card_meta( $post_id )
	);
}

/**
 * Categories that have published posts, largest first, without "Uncategorized".
 */
function xpertmark_blog_categories() {
	return get_categories(
		array(
			'orderby'    => 'count',
			'order'      => 'DESC',
			'hide_empty' => true,
			'exclude'    => array( (int) get_option( 'default_category' ) ),
		)
	);
}

/**
 * URL of the blog page.
 */
function xpertmark_blog_url() {
	$page = (int) get_option( 'page_for_posts' );
	return $page ? get_permalink( $page ) : home_url( '/blog/' );
}

/**
 * Category chips.
 */
function xpertmark_render_blog_nav() {
	$current = is_category() ? (int) get_queried_object_id() : 0;
	$items   = sprintf(
		'<li><a href="%1$s"%2$s>%3$s</a></li>',
		esc_url( xpertmark_blog_url() ),
		is_home() ? ' aria-current="page"' : '',
		esc_html__( 'All articles', 'xpertmark' )
	);
	foreach ( xpertmark_blog_categories() as $cat ) {
		$items .= sprintf(
			'<li><a href="%1$s"%2$s>%3$s</a></li>',
			esc_url( get_category_link( $cat ) ),
			$current === (int) $cat->term_id ? ' aria-current="page"' : '',
			esc_html( $cat->name )
		);
	}
	return '<nav class="xm-bnav" aria-label="' . esc_attr__( 'Blog categories', 'xpertmark' ) . '"><ul>' . $items . '</ul></nav>';
}

/**
 * Newest post beside the "Most popular" list. Sticky posts are the popular ones;
 * the list is topped up with the next newest posts.
 *
 * @param array $attributes Block attributes (popular = how many).
 */
function xpertmark_render_blog_featured( $attributes ) {
	if ( is_paged() ) {
		return '';
	}
	$count  = isset( $attributes['popular'] ) ? max( 2, min( 6, (int) $attributes['popular'] ) ) : 4;
	$latest = get_posts(
		array(
			'numberposts'         => 1,
			'post_status'         => 'publish',
			'ignore_sticky_posts' => true,
		)
	);
	if ( ! $latest ) {
		return '';
	}
	$featured = (int) $latest[0]->ID;
	$popular  = array();
	$sticky   = array_map( 'intval', (array) get_option( 'sticky_posts', array() ) );
	if ( $sticky ) {
		$popular = get_posts(
			array(
				'post__in'       => $sticky,
				'post__not_in'   => array( $featured ),
				'post_status'    => 'publish',
				'numberposts'    => $count,
				'orderby'        => 'post__in',
				'fields'         => 'ids',
			)
		);
	}
	if ( count( $popular ) < $count ) {
		$more    = get_posts(
			array(
				'post__not_in'        => array_merge( array( $featured ), $popular ),
				'post_status'         => 'publish',
				'numberposts'         => $count - count( $popular ),
				'ignore_sticky_posts' => true,
				'fields'              => 'ids',
			)
		);
		$popular = array_merge( $popular, $more );
	}

	$list = '';
	$n    = 0;
	foreach ( $popular as $id ) {
		$n++;
		$list .= sprintf(
			'<li><span class="xm-pop__n" aria-hidden="true">%1$02d</span>%2$s</li>',
			$n,
			xpertmark_post_card(
				$id,
				array(
					'variant' => 'mini',
					'heading' => 'h3',
					'words'   => 0,
					'image'   => false,
				)
			)
		);
	}

	return sprintf(
		'<div class="xm-bfeat"><div class="xm-bfeat__main">%1$s</div><aside class="xm-bfeat__popular" aria-labelledby="xm-popular-title"><h2 id="xm-popular-title" class="xm-blabel">%2$s</h2><ol class="xm-pop">%3$s</ol></aside></div>',
		xpertmark_post_card(
			$featured,
			array(
				'variant' => 'featured',
				'heading' => 'h2',
				'words'   => 40,
				'eager'   => true,
			)
		),
		esc_html__( 'Most popular', 'xpertmark' ),
		$list
	);
}

/**
 * A row of cards for each category, largest category first.
 *
 * @param array $attributes Block attributes (categories, perCategory).
 */
function xpertmark_render_blog_sections( $attributes ) {
	if ( is_paged() ) {
		return '';
	}
	$max_cats = isset( $attributes['categories'] ) ? max( 1, min( 12, (int) $attributes['categories'] ) ) : 6;
	$per_cat  = isset( $attributes['perCategory'] ) ? max( 2, min( 8, (int) $attributes['perCategory'] ) ) : 4;

	$out  = '';
	$done = 0;
	foreach ( xpertmark_blog_categories() as $cat ) {
		if ( $done >= $max_cats ) {
			break;
		}
		$ids = get_posts(
			array(
				'category'            => $cat->term_id,
				'post_status'         => 'publish',
				'numberposts'         => $per_cat,
				'ignore_sticky_posts' => true,
				'fields'              => 'ids',
			)
		);
		if ( count( $ids ) < 2 ) {
			continue;
		}
		$done++;
		$cards = '';
		foreach ( $ids as $id ) {
			$cards .= xpertmark_post_card( $id );
		}
		$out .= sprintf(
			'<section class="xm-bcat" aria-labelledby="xm-bcat-%1$d"><div class="xm-bcat__head"><h2 id="xm-bcat-%1$d" class="xm-bcat__title">%2$s</h2><a class="xm-bcat__more" href="%3$s">%4$s <span aria-hidden="true">→</span></a></div><div class="xm-pgrid xm-pgrid--4">%5$s</div></section>',
			(int) $cat->term_id,
			esc_html( $cat->name ),
			esc_url( get_category_link( $cat ) ),
			/* translators: %d: number of articles */
			esc_html( sprintf( _n( 'See all %d article', 'See all %d articles', (int) $cat->count, 'xpertmark' ), (int) $cat->count ) ),
			$cards
		);
	}
	return $out ? '<div class="xm-bcats">' . $out . '</div>' : '';
}

/**
 * Card inside a Query Loop.
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block content.
 * @param WP_Block $block      Block instance.
 */
function xpertmark_render_post_card_block( $attributes, $content, $block ) {
	$post_id = xpertmark_block_post_id( $block );
	return $post_id ? xpertmark_post_card( $post_id ) : '';
}

/**
 * Register the blog blocks and their editor previews.
 */
function xpertmark_register_blog_blocks() {
	wp_register_script(
		'xpertmark-blog-editor',
		get_theme_file_uri( 'assets/js/blog-editor.js' ),
		array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor', 'wp-components' ),
		wp_get_theme()->get( 'Version' ),
		true
	);
	register_block_type(
		'xpertmark/blog-nav',
		array(
			'api_version'     => 3,
			'editor_script'   => 'xpertmark-blog-editor',
			'render_callback' => 'xpertmark_render_blog_nav',
		)
	);
	register_block_type(
		'xpertmark/blog-featured',
		array(
			'api_version'     => 3,
			'editor_script'   => 'xpertmark-blog-editor',
			'render_callback' => 'xpertmark_render_blog_featured',
			'attributes'      => array(
				'popular' => array(
					'type'    => 'number',
					'default' => 4,
				),
			),
		)
	);
	register_block_type(
		'xpertmark/blog-sections',
		array(
			'api_version'     => 3,
			'editor_script'   => 'xpertmark-blog-editor',
			'render_callback' => 'xpertmark_render_blog_sections',
			'attributes'      => array(
				'categories'  => array(
					'type'    => 'number',
					'default' => 6,
				),
				'perCategory' => array(
					'type'    => 'number',
					'default' => 4,
				),
			),
		)
	);
	register_block_type(
		'xpertmark/post-card',
		array(
			'api_version'     => 3,
			'editor_script'   => 'xpertmark-blog-editor',
			'render_callback' => 'xpertmark_render_post_card_block',
			'uses_context'    => array( 'postId', 'postType' ),
		)
	);
}
add_action( 'init', 'xpertmark_register_blog_blocks' );

/**
 * 12 articles per page on the blog and archives, so the grid fills 3 or 4 columns evenly.
 *
 * @param WP_Query $query Query.
 */
function xpertmark_blog_posts_per_page( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}
	if ( $query->is_home() || $query->is_category() || $query->is_tag() || $query->is_author() ) {
		$query->set( 'posts_per_page', 12 );
	}
}
add_action( 'pre_get_posts', 'xpertmark_blog_posts_per_page' );
