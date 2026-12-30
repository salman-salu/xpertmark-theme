<?php
/**
 * XpertMark theme functions.
 *
 * @package XpertMark
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Google Fonts used by the theme (Inter for body text, Space Grotesk for headings).
 */
function xpertmark_fonts_url() {
	return 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap';
}

/**
 * Front-end styles.
 */
function xpertmark_enqueue_styles() {
	wp_enqueue_style( 'xpertmark-fonts', xpertmark_fonts_url(), array(), null );
	wp_enqueue_style(
		'xpertmark-style',
		get_stylesheet_uri(),
		array(),
		wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'xpertmark_enqueue_styles' );

/**
 * Editor styles, so the Site Editor looks like the live site.
 */
function xpertmark_editor_styles() {
	add_theme_support( 'editor-styles' );
	add_editor_style( array( xpertmark_fonts_url(), 'style.css' ) );
}
add_action( 'after_setup_theme', 'xpertmark_editor_styles' );

/**
 * Connect early to Google Fonts.
 */
function xpertmark_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type ) {
		$urls[] = array( 'href' => 'https://fonts.googleapis.com' );
		$urls[] = array(
			'href'        => 'https://fonts.gstatic.com',
			'crossorigin' => 'anonymous',
		);
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'xpertmark_resource_hints', 10, 2 );

/**
 * Pattern category for the homepage sections.
 */
function xpertmark_pattern_categories() {
	register_block_pattern_category(
		'xpertmark',
		array( 'label' => __( 'XpertMark sections', 'xpertmark' ) )
	);
}
add_action( 'init', 'xpertmark_pattern_categories' );

/* -------------------------------------------------------------------------
 * Blog posts: meta line, share links, author box, table of contents,
 * reading progress bar. Used by templates/single.html.
 * ---------------------------------------------------------------------- */

/**
 * Author shown on posts. Filter 'xpertmark_author_details' to change it.
 */
function xpertmark_author_details() {
	return apply_filters(
		'xpertmark_author_details',
		array(
			'name'     => 'Salman Saleem',
			'role'     => 'Founder, XpertMark',
			'initials' => 'SS',
			'bio'      => 'Salman Saleem is the founder of XpertMark, a London-based performance marketing agency. He has 8+ years in performance marketing, in-house at Cloudways and Rapyd Cloud and at agencies including GroupM, Famous Wolf and FAIR Consulting Group, and has managed $30M+ in ad spend for 30+ brands.',
			'linkedin' => 'https://www.linkedin.com/in/salmanlashkari/',
		)
	);
}

/**
 * Estimated reading time in minutes.
 */
function xpertmark_reading_minutes( $post_id ) {
	$text  = wp_strip_all_tags( strip_shortcodes( (string) get_post_field( 'post_content', $post_id ) ) );
	$words = str_word_count( $text );
	return max( 1, (int) ceil( $words / 230 ) );
}

/**
 * Small inline icons for the share links.
 */
function xpertmark_icon( $name ) {
	$icons = array(
		'linkedin' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM3 9.75h4V21H3zM9.5 9.75h3.8v1.6h.05c.53-1 1.83-1.95 3.77-1.95 4.03 0 4.78 2.6 4.78 6V21h-4v-5c0-1.2-.02-2.75-1.7-2.75-1.7 0-1.95 1.3-1.95 2.65V21h-4z"/></svg>',
		'x'        => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>',
		'facebook' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M14 8.5V6.8c0-.8.5-1.3 1.4-1.3H17V2.2C16.6 2.1 15.4 2 14.2 2 11.4 2 10 3.7 10 6.4v2.1H7.2V12H10v10h4V12h2.8l.5-3.5z"/></svg>',
		'email'    => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/></svg>',
		'link'     => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 14a4.5 4.5 0 0 0 6.4 0l3-3a4.5 4.5 0 0 0-6.4-6.4l-1 1"/><path d="M14 10a4.5 4.5 0 0 0-6.4 0l-3 3a4.5 4.5 0 0 0 6.4 6.4l1-1"/></svg>',
	);
	return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
}

/**
 * Post ID for a server-rendered block.
 */
function xpertmark_block_post_id( $block ) {
	if ( $block instanceof WP_Block && ! empty( $block->context['postId'] ) ) {
		return (int) $block->context['postId'];
	}
	return (int) get_the_ID();
}

/**
 * Author, date and reading time under the post title.
 */
function xpertmark_render_post_meta( $attributes, $content, $block ) {
	$post_id = xpertmark_block_post_id( $block );
	if ( ! $post_id ) {
		return '';
	}
	$author  = xpertmark_author_details();
	$updated = ( get_post_modified_time( 'U', true, $post_id ) - get_post_time( 'U', true, $post_id ) ) > DAY_IN_SECONDS;
	$label   = $updated ? __( 'Updated', 'xpertmark' ) : __( 'Published', 'xpertmark' );
	$iso     = $updated ? get_post_modified_time( 'c', false, $post_id ) : get_post_time( 'c', false, $post_id );
	$date    = $updated ? get_the_modified_date( 'j M Y', $post_id ) : get_the_date( 'j M Y', $post_id );
	$minutes = xpertmark_reading_minutes( $post_id );

	return sprintf(
		'<div class="xm-meta"><span class="xm-initials" aria-hidden="true">%1$s</span><span class="xm-meta__author">%2$s</span><span class="xm-meta__sep" aria-hidden="true">·</span><span>%3$s <time datetime="%4$s">%5$s</time></span><span class="xm-meta__sep" aria-hidden="true">·</span><span>%6$s</span></div>',
		esc_html( $author['initials'] ),
		esc_html( $author['name'] ),
		esc_html( $label ),
		esc_attr( $iso ),
		esc_html( $date ),
		/* translators: %d: minutes */
		esc_html( sprintf( _n( '%d min read', '%d min read', $minutes, 'xpertmark' ), $minutes ) )
	);
}

/**
 * Share links. variant "rail" = sticky column beside the article, "row" = centred row after it.
 */
function xpertmark_render_share( $attributes, $content, $block ) {
	$post_id = xpertmark_block_post_id( $block );
	if ( ! $post_id ) {
		return '';
	}
	$variant = ( isset( $attributes['variant'] ) && 'row' === $attributes['variant'] ) ? 'row' : 'rail';
	$url     = get_permalink( $post_id );
	$title   = wp_strip_all_tags( get_the_title( $post_id ) );
	$u       = rawurlencode( $url );
	$t       = rawurlencode( $title );

	$links = array(
		'linkedin' => array( 'Share on LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' . $u ),
		'x'        => array( 'Share on X', 'https://x.com/intent/post?url=' . $u . '&text=' . $t ),
		'facebook' => array( 'Share on Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . $u ),
		'email'    => array( 'Share by email', 'mailto:?subject=' . $t . '&body=' . $u ),
	);

	$items = '';
	foreach ( $links as $key => $link ) {
		$items .= sprintf(
			'<a href="%1$s" aria-label="%2$s" title="%2$s"%3$s>%4$s</a>',
			esc_url( $link[1], array( 'https', 'mailto' ) ),
			esc_attr( $link[0] ),
			'email' === $key ? '' : ' target="_blank" rel="noopener noreferrer"',
			xpertmark_icon( $key )
		);
	}
	$items .= sprintf(
		'<button type="button" data-xm-copy="%1$s" aria-label="Copy link" title="Copy link">%2$s</button>',
		esc_attr( $url ),
		xpertmark_icon( 'link' )
	);

	if ( 'row' === $variant ) {
		return '<div class="xm-share-row"><p>' . esc_html__( 'Share this article', 'xpertmark' ) . '</p><div class="xm-share">' . $items . '</div></div>';
	}
	return '<div class="xm-share xm-share--rail" aria-label="' . esc_attr__( 'Share this article', 'xpertmark' ) . '">' . $items . '</div>';
}

/**
 * Author box at the end of a post.
 */
function xpertmark_render_author_box() {
	$author = xpertmark_author_details();
	return sprintf(
		'<section class="xm-author" aria-label="%1$s"><span class="xm-initials xm-initials--lg" aria-hidden="true">%2$s</span><p class="xm-author__name">%3$s</p><p class="xm-author__role">%4$s</p><p class="xm-author__bio">%5$s</p><p class="xm-links xm-author__links"><a href="%6$s">%7$s</a>%8$s</p></section>',
		esc_attr__( 'About the author', 'xpertmark' ),
		esc_html( $author['initials'] ),
		esc_html( $author['name'] ),
		esc_html( $author['role'] ),
		esc_html( $author['bio'] ),
		esc_url( home_url( '/about/' ) ),
		esc_html__( 'More about Salman', 'xpertmark' ),
		empty( $author['linkedin'] ) ? '' : ' <span aria-hidden="true">·</span> <a href="' . esc_url( $author['linkedin'] ) . '" target="_blank" rel="me noopener">' . esc_html__( 'LinkedIn', 'xpertmark' ) . '</a>'
	);
}

/**
 * Register the three server-rendered blocks used in single.html.
 */
function xpertmark_register_article_blocks() {
	$context = array( 'postId', 'postType' );
	register_block_type(
		'xpertmark/post-meta',
		array(
			'render_callback' => 'xpertmark_render_post_meta',
			'uses_context'    => $context,
		)
	);
	register_block_type(
		'xpertmark/share',
		array(
			'render_callback' => 'xpertmark_render_share',
			'uses_context'    => $context,
			'attributes'      => array(
				'variant' => array(
					'type'    => 'string',
					'default' => 'rail',
				),
			),
		)
	);
	register_block_type(
		'xpertmark/author-box',
		array(
			'render_callback' => 'xpertmark_render_author_box',
			'uses_context'    => $context,
		)
	);
}
add_action( 'init', 'xpertmark_register_article_blocks' );

/**
 * Table of contents: built from the post's H2 headings and placed before the first one.
 */
function xpertmark_table_of_contents( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( false !== strpos( $content, 'class="xm-toc' ) ) {
		return $content;
	}
	if ( ! preg_match_all( '/<h2\b([^>]*)>(.*?)<\/h2>/is', $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) || count( $matches ) < 3 ) {
		return $content;
	}

	$items  = '';
	$used   = array();
	$shift  = 0;
	$first  = null;
	foreach ( $matches as $match ) {
		$whole  = $match[0][0];
		$offset = $match[0][1] + $shift;
		$attrs  = $match[1][0];
		$label  = trim( wp_strip_all_tags( $match[2][0] ) );
		if ( '' === $label ) {
			continue;
		}
		if ( null === $first ) {
			$first = $offset;
		}
		if ( preg_match( '/\sid=(["\'])([^"\']+)\1/', $attrs, $id_match ) ) {
			$id = $id_match[2];
		} else {
			$base = sanitize_title( $label );
			$base = '' !== $base ? $base : 'section';
			$id   = $base;
			$n    = 2;
			while ( isset( $used[ $id ] ) ) {
				$id = $base . '-' . $n++;
			}
			$new     = '<h2' . $attrs . ' id="' . esc_attr( $id ) . '">' . $match[2][0] . '</h2>';
			$content = substr_replace( $content, $new, $offset, strlen( $whole ) );
			$shift  += strlen( $new ) - strlen( $whole );
		}
		$used[ $id ] = true;
		$items      .= '<li><a href="#' . esc_attr( $id ) . '">' . esc_html( html_entity_decode( $label, ENT_QUOTES, 'UTF-8' ) ) . '</a></li>';
	}

	if ( null === $first || '' === $items ) {
		return $content;
	}
	$toc = '<details class="xm-toc" open><summary>' . esc_html__( 'Table of contents', 'xpertmark' ) . '</summary><ul>' . $items . '</ul></details>';
	return substr_replace( $content, $toc, $first, 0 );
}
add_filter( 'the_content', 'xpertmark_table_of_contents', 20 );

/**
 * Reading progress bar and copy-link script on single posts.
 */
function xpertmark_article_assets() {
	if ( ! is_singular( 'post' ) ) {
		return;
	}
	wp_enqueue_script(
		'xpertmark-article',
		get_theme_file_uri( 'assets/js/article.js' ),
		array(),
		wp_get_theme()->get( 'Version' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'xpertmark_article_assets' );

function xpertmark_progress_bar() {
	if ( is_singular( 'post' ) ) {
		echo '<div class="xm-progress" aria-hidden="true"></div>';
	}
}
add_action( 'wp_body_open', 'xpertmark_progress_bar' );

/**
 * Animated hero visuals for landing pages.
 * Block: xpertmark/hero-visual, attribute "variant" (audit | google | meta | london).
 * The SVG lives in assets/visuals/<variant>.svg; the motion is plain CSS in style.css.
 */
function xpertmark_hero_visual_variants() {
	return array(
		'audit'  => __( 'Animated example of a free ad account audit: each area is checked in turn, leaks are counted and a fix list is built', 'xpertmark' ),
		'google' => __( 'Animated example of a Google Ads account moving above break-even ROAS as wasted search terms are added as negatives', 'xpertmark' ),
		'meta'   => __( 'Animated creative testing map for Meta ads: creatives sorted by hook rate and ROAS, with the winner moving into the scale corner', 'xpertmark' ),
		'london' => __( 'Animated map with XpertMark in London connected to campaigns in the UK, Europe, the Middle East and Asia', 'xpertmark' ),
	);
}

function xpertmark_render_hero_visual( $attributes ) {
	$variants = xpertmark_hero_visual_variants();
	$variant  = isset( $attributes['variant'], $variants[ $attributes['variant'] ] ) ? $attributes['variant'] : 'audit';
	$file     = get_theme_file_path( 'assets/visuals/' . $variant . '.svg' );
	if ( ! file_exists( $file ) ) {
		return '';
	}
	$svg     = file_get_contents( $file ); // Theme-owned static file.
	$wrapper = get_block_wrapper_attributes(
		array(
			'class'      => 'xm-visual xm-visual--' . $variant,
			'role'       => 'img',
			'aria-label' => $variants[ $variant ],
		)
	);
	return sprintf( '<figure %1$s><div class="xm-visual__glow" aria-hidden="true"></div>%2$s</figure>', $wrapper, $svg );
}

function xpertmark_register_hero_visual() {
	wp_register_script(
		'xpertmark-hero-visual-editor',
		get_theme_file_uri( 'assets/js/hero-visual-editor.js' ),
		array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor', 'wp-components' ),
		wp_get_theme()->get( 'Version' ),
		true
	);
	register_block_type(
		'xpertmark/hero-visual',
		array(
			'api_version'     => 3,
			'editor_script'   => 'xpertmark-hero-visual-editor',
			'render_callback' => 'xpertmark_render_hero_visual',
			'attributes'      => array(
				'variant'   => array(
					'type'    => 'string',
					'default' => 'audit',
				),
				'className' => array( 'type' => 'string' ),
			),
		)
	);
}
add_action( 'init', 'xpertmark_register_hero_visual' );

/**
 * Free tools: block xpertmark/calculator, attribute "tool"
 * (break-even-roas | ad-budget | max-cpc | ab-test | utm-builder | app-cac | network-quality | creative-test).
 * Fields are rendered server-side; assets/js/calculators.js does the maths in the browser.
 */
function xpertmark_calculator_tools() {
	return array(
		'break-even-roas' => array(
			'title'  => __( 'Break-even ROAS calculator', 'xpertmark' ),
			'fields' => array(
				array( 'aov', __( 'Average order value', 'xpertmark' ), 'money', 80 ),
				array( 'cogs', __( 'Product cost per order', 'xpertmark' ), 'money', 32 ),
				array( 'ship', __( 'Shipping and packing per order', 'xpertmark' ), 'money', 6 ),
				array( 'fees', __( 'Payment and platform fees', 'xpertmark' ), 'pct', 3 ),
				array( 'profit', __( 'Profit you want to keep per order (optional)', 'xpertmark' ), 'pct', 10 ),
				array( 'roas', __( 'Your current ROAS (optional)', 'xpertmark' ), 'x', '' ),
			),
		),
		'ad-budget'       => array(
			'title'  => __( 'Ad budget calculator', 'xpertmark' ),
			'fields' => array(
				array( 'goal', __( 'Monthly revenue you want from ads', 'xpertmark' ), 'money', 20000 ),
				array( 'aov', __( 'Average order value', 'xpertmark' ), 'money', 80 ),
				array( 'cr', __( 'Website conversion rate', 'xpertmark' ), 'pct', 2.5 ),
				array( 'cpc', __( 'Expected cost per click', 'xpertmark' ), 'money', 0.7 ),
				array( 'margin', __( 'Profit margin before ads', 'xpertmark' ), 'pct', 50 ),
			),
		),
		'max-cpc'         => array(
			'title'  => __( 'Max CPC and target CPA calculator', 'xpertmark' ),
			'fields' => array(
				array( 'aov', __( 'Average order value (or value of a lead)', 'xpertmark' ), 'money', 80 ),
				array( 'margin', __( 'Profit margin before ads', 'xpertmark' ), 'pct', 40 ),
				array( 'cr', __( 'Conversion rate from click to sale', 'xpertmark' ), 'pct', 2.5 ),
				array( 'keep', __( 'Profit you want to keep per sale', 'xpertmark' ), 'money', 8 ),
			),
		),
		'ab-test'         => array(
			'title'  => __( 'A/B test significance calculator', 'xpertmark' ),
			'fields' => array(
				array( 'va', __( 'Version A: visitors', 'xpertmark' ), 'num', 4000 ),
				array( 'ca', __( 'Version A: conversions', 'xpertmark' ), 'num', 80 ),
				array( 'vb', __( 'Version B: visitors', 'xpertmark' ), 'num', 4000 ),
				array( 'cb', __( 'Version B: conversions', 'xpertmark' ), 'num', 104 ),
			),
		),
		'app-cac'         => array(
			'title'  => __( 'App CAC and payback calculator', 'xpertmark' ),
			'fields' => array(
				array( 'cpi', __( 'Cost per install (CPI)', 'xpertmark' ), 'money', 1.5 ),
				array( 'signup', __( 'Install to signup', 'xpertmark' ), 'pct', 30 ),
				array( 'pay', __( 'Signup to paying (or funded) user', 'xpertmark' ), 'pct', 15 ),
				array( 'arpu', __( 'Monthly revenue per paying user', 'xpertmark' ), 'money', 10 ),
				array( 'margin', __( 'Gross margin on that revenue', 'xpertmark' ), 'pct', 70 ),
				array( 'active', __( 'Paying users still active after month 1', 'xpertmark' ), 'pct', 60 ),
				array( 'churn', __( 'Monthly churn after that', 'xpertmark' ), 'pct', 8 ),
			),
		),
		'network-quality' => array(
			'title'  => __( 'Ad network quality calculator', 'xpertmark' ),
			'fields' => array(
				array( 'spend', __( 'Spend on the network', 'xpertmark' ), 'money', 5000 ),
				array( 'installs', __( 'Installs from the network', 'xpertmark' ), 'num', 4000 ),
				array( 'loyal', __( 'Loyal users from the network (as your MMP counts them)', 'xpertmark' ), 'num', 1200 ),
				array( 'actions', __( 'Users from the network who completed your key action', 'xpertmark' ), 'num', 120 ),
				array( 'oinstalls', __( 'Organic installs, same period', 'xpertmark' ), 'num', 20000 ),
				array( 'oloyal', __( 'Organic loyal users', 'xpertmark' ), 'num', 13000 ),
				array( 'oactions', __( 'Organic users who completed the key action', 'xpertmark' ), 'num', 8000 ),
			),
		),
		'creative-test'   => array(
			'title'  => __( 'Creative testing budget calculator', 'xpertmark' ),
			'fields' => array(
				array( 'cpa', __( 'Target cost per result (purchase, lead or sign-up)', 'xpertmark' ), 'money', 30 ),
				array( 'concepts', __( 'New concepts to test', 'xpertmark' ), 'num', 6 ),
				array( 'variants', __( 'Versions of each concept (hooks or formats)', 'xpertmark' ), 'num', 2 ),
				array( 'mult', __( 'Spend per ad before you judge it, as a multiple of target cost', 'xpertmark' ), 'x', 1.5 ),
				array( 'days', __( 'Days to run the test', 'xpertmark' ), 'num', 7 ),
				array( 'budget', __( 'Monthly ad budget (optional)', 'xpertmark' ), 'money', 6000 ),
			),
		),
		'ads-roi'         => array(
			'title'  => __( 'Google Ads ROI calculator', 'xpertmark' ),
			'fields' => array(
				array( 'spend', __( 'Monthly Google Ads spend', 'xpertmark' ), 'money', 5000 ),
				array( 'cpc', __( 'Average cost per click', 'xpertmark' ), 'money', 3 ),
				array( 'cr', __( 'Clicks that become leads (forms or calls)', 'xpertmark' ), 'pct', 5 ),
				array( 'qual', __( 'Leads that are qualified', 'xpertmark' ), 'pct', 50 ),
				array( 'close', __( 'Qualified leads that become customers', 'xpertmark' ), 'pct', 25 ),
				array( 'value', __( 'Revenue per new customer', 'xpertmark' ), 'money', 2500 ),
				array( 'margin', __( 'Gross margin on that revenue', 'xpertmark' ), 'pct', 50 ),
				array( 'fee', __( 'Monthly management cost (agency fee or in-house time)', 'xpertmark' ), 'money', 1000 ),
			),
		),
		'bundle-price'    => array(
			'title'  => __( 'Bundle pricing calculator', 'xpertmark' ),
			'fields' => array(
				array( 'price', __( 'Price of one unit', 'xpertmark' ), 'money', 30 ),
				array( 'cost', __( 'Product cost per unit (landed)', 'xpertmark' ), 'money', 9 ),
				array( 'ship', __( 'Pick, pack and delivery for a one-unit order', 'xpertmark' ), 'money', 5 ),
				array( 'extra', __( 'Extra fulfilment cost per additional unit', 'xpertmark' ), 'money', 1 ),
				array( 'fees', __( 'Payment fees, as a share of the order', 'xpertmark' ), 'pct', 2 ),
				array( 'size', __( 'Units in the bundle', 'xpertmark' ), 'num', 3 ),
				array( 'disc', __( 'Bundle discount', 'xpertmark' ), 'pct', 15 ),
			),
		),
		'amazon-acos'     => array(
			'title'  => __( 'Amazon ACoS and TACoS calculator', 'xpertmark' ),
			'fields' => array(
				array( 'price', __( 'Selling price', 'xpertmark' ), 'money', 25 ),
				array( 'cost', __( 'Product cost per unit (landed)', 'xpertmark' ), 'money', 6 ),
				array( 'ref', __( 'Referral fee', 'xpertmark' ), 'pct', 15 ),
				array( 'fba', __( 'FBA fulfilment fee per unit', 'xpertmark' ), 'money', 3.6 ),
				array( 'other', __( 'Other costs per unit (storage, returns, prep)', 'xpertmark' ), 'money', 0.8 ),
				array( 'margin', __( 'Profit margin you want after ads', 'xpertmark' ), 'pct', 10 ),
				array( 'spend', __( 'Ad spend (last 30 days)', 'xpertmark' ), 'money', 2400 ),
				array( 'adsales', __( 'Sales credited to ads (last 30 days)', 'xpertmark' ), 'money', 8000 ),
				array( 'total', __( 'Total sales, ads and organic (last 30 days)', 'xpertmark' ), 'money', 30000 ),
			),
		),
		'roas-lag'        => array(
			'title'  => __( 'Meta ROAS lag calculator', 'xpertmark' ),
			'fields' => array(
				array( 'target', __( 'Target ROAS (7-day click)', 'xpertmark' ), 'x', 2.5 ),
				array( 'r1', __( 'Last month (or another finished period): ROAS on 1-day click', 'xpertmark' ), 'x', 1.6 ),
				array( 'r7', __( 'The same period: ROAS on 7-day click', 'xpertmark' ), 'x', 2.2 ),
				array( 'recent', __( 'New ad, test or budget change so far: ROAS on 1-day click', 'xpertmark' ), 'x', 1.7 ),
				array( 'spend', __( 'Spend on it so far (optional)', 'xpertmark' ), 'money', 1000 ),
			),
		),
		'reorder-point'   => array(
			'title'  => __( 'Reorder point calculator', 'xpertmark' ),
			'fields' => array(
				array( 'daily', __( 'Average units sold per day (last 30 in-stock days)', 'xpertmark' ), 'num', 12 ),
				array( 'lead', __( 'Lead time in days: from placing the order to units available to buy', 'xpertmark' ), 'num', 45 ),
				array( 'safety', __( 'Safety stock, in days of sales', 'xpertmark' ), 'num', 14 ),
				array( 'stock', __( 'Units you have now, including inbound', 'xpertmark' ), 'num', 900 ),
				array( 'amazon', __( 'Of which available at Amazon (optional)', 'xpertmark' ), 'num', 400 ),
				array( 'cover', __( 'Days each order should cover', 'xpertmark' ), 'num', 60 ),
				array( 'cost', __( 'Landed cost per unit (optional)', 'xpertmark' ), 'money', 6.5 ),
			),
		),
		'poas'            => array(
			'title'  => __( 'POAS calculator', 'xpertmark' ),
			'fields' => array(
				array( 'spend', __( 'Ad spend', 'xpertmark' ), 'money', 4000 ),
				array( 'revenue', __( 'Revenue from ad-driven orders', 'xpertmark' ), 'money', 16000 ),
				array( 'orders', __( 'Number of orders', 'xpertmark' ), 'num', 200 ),
				array( 'cogs', __( 'Product costs, as a share of revenue', 'xpertmark' ), 'pct', 45 ),
				array( 'ship', __( 'Shipping and fulfilment cost per order', 'xpertmark' ), 'money', 6 ),
				array( 'fees', __( 'Payment and marketplace fees', 'xpertmark' ), 'pct', 3 ),
				array( 'returns', __( 'Share of revenue refunded (returns)', 'xpertmark' ), 'pct', 5 ),
				array( 'target', __( 'POAS you want (1.0 = break-even)', 'xpertmark' ), 'x', 1.3 ),
			),
		),
		'amazon-promo-fee' => array(
			'title'  => __( 'Amazon promotion fee calculator', 'xpertmark' ),
			'fields' => array(
				array( 'price', __( 'Normal selling price', 'xpertmark' ), 'money', 30 ),
				array( 'disc', __( 'Discount', 'xpertmark' ), 'pct', 20 ),
				array( 'units', __( 'Units you expect to sell on promotion', 'xpertmark' ), 'num', 200 ),
				array( 'cost', __( 'Product, shipping and Amazon fees per unit', 'xpertmark' ), 'money', 15 ),
				array( 'days', __( 'Deal length, in days', 'xpertmark' ), 'num', 1 ),
				array( 'cfee', __( 'Coupon fee per coupon', 'xpertmark' ), 'money', 5 ),
				array( 'cpct', __( 'Coupon fee, share of coupon sales', 'xpertmark' ), 'pct', 2.5 ),
				array( 'dfee', __( 'Deal fee per day', 'xpertmark' ), 'money', 70 ),
				array( 'dpct', __( 'Deal fee, share of deal sales', 'xpertmark' ), 'pct', 1 ),
				array( 'dcap', __( 'Cap on the share part of the deal fee (optional)', 'xpertmark' ), 'money', 2000 ),
				array( 'ped', __( 'Prime Exclusive Discount fee per campaign', 'xpertmark' ), 'money', 100 ),
			),
		),
		'freight-cost'    => array(
			'title'  => __( 'Shipping cost per unit calculator', 'xpertmark' ),
			'fields' => array(
				array( 'units', __( 'Units in the shipment', 'xpertmark' ), 'num', 1000 ),
				array( 'per', __( 'Units per carton', 'xpertmark' ), 'num', 40 ),
				array( 'len', __( 'Carton length (cm)', 'xpertmark' ), 'num', 50 ),
				array( 'wid', __( 'Carton width (cm)', 'xpertmark' ), 'num', 40 ),
				array( 'hei', __( 'Carton height (cm)', 'xpertmark' ), 'num', 35 ),
				array( 'kg', __( 'Carton weight (kg)', 'xpertmark' ), 'num', 12 ),
				array( 'value', __( 'Product cost per unit (for duty)', 'xpertmark' ), 'money', 6 ),
				array( 'duty', __( 'Duty rate', 'xpertmark' ), 'pct', 10 ),
				array( 'fixed', __( 'Clearance, handling and delivery per shipment', 'xpertmark' ), 'money', 450 ),
				array( 'sea', __( 'Sea rate per cubic metre', 'xpertmark' ), 'money', 120 ),
				array( 'air', __( 'Air rate per kg', 'xpertmark' ), 'money', 7 ),
				array( 'exp', __( 'Express courier rate per kg (optional)', 'xpertmark' ), 'money', 9 ),
			),
		),
		'landed-cost'     => array(
			'title'  => __( 'Landed cost calculator', 'xpertmark' ),
			'fields' => array(
				array( 'units', __( 'Units in the order', 'xpertmark' ), 'num', 1000 ),
				array( 'price', __( 'Supplier price per unit', 'xpertmark' ), 'money', 6 ),
				array( 'origin', __( 'Origin charges (EXW only: collection, export clearance)', 'xpertmark' ), 'money', 0 ),
				array( 'freight', __( 'Main freight for the order', 'xpertmark' ), 'money', 900 ),
				array( 'ins', __( 'Insurance (% of goods and freight)', 'xpertmark' ), 'pct', 0.5 ),
				array( 'duty', __( 'Duty rate', 'xpertmark' ), 'pct', 10 ),
				array( 'cif', __( 'Charge duty on freight and insurance too? 1 = yes (UK, EU), 0 = no (US)', 'xpertmark' ), 'num', 1 ),
				array( 'dest', __( 'Destination charges (port, clearance, broker, delivery)', 'xpertmark' ), 'money', 350 ),
				array( 'vat', __( 'Import VAT or GST rate (0 if none)', 'xpertmark' ), 'pct', 20 ),
				array( 'sell', __( 'Selling price per unit, excluding VAT (optional)', 'xpertmark' ), 'money', 25 ),
			),
		),
		'datalayer'       => array(
			'title'  => __( 'GA4 data layer generator', 'xpertmark' ),
			'fields' => array(
				array( 'event', __( 'Event', 'xpertmark' ), 'select', 'purchase:purchase|add_to_cart:add_to_cart|view_item:view_item|begin_checkout:begin_checkout|add_payment_info:add_payment_info|view_cart:view_cart|remove_from_cart:remove_from_cart|refund:refund' ),
				array( 'items', __( 'Products, one per line: ID | name | price | quantity | category | brand', 'xpertmark' ), 'area', "SKU-PL-40 | Large ceramic planter | 39.99 | 2 | Planters | Your Brand\nSKU-KIT-02 | Plant care kit | 12.50 | 1 | Accessories | Your Brand" ),
				array( 'txn', __( 'Order ID (purchase and refund)', 'xpertmark' ), 'text', 'T-10482' ),
				array( 'coupon', __( 'Coupon code (optional)', 'xpertmark' ), 'text', '' ),
				array( 'shipping', __( 'Shipping charged (purchase)', 'xpertmark' ), 'money', 4.99 ),
				array( 'tax', __( 'Tax or VAT (purchase)', 'xpertmark' ), 'money', 6.40 ),
				array( 'eid', __( 'Add an event ID for Meta and TikTok deduplication?', 'xpertmark' ), 'select', 'yes:Yes|no:No' ),
			),
		),
		'utm-builder'     => array(
			'title'  => __( 'UTM builder', 'xpertmark' ),
			'fields' => array(
				array( 'url', __( 'Page URL', 'xpertmark' ), 'text', 'https://example.com/products/large-planter' ),
				array( 'source', __( 'Source (utm_source)', 'xpertmark' ), 'text', 'meta' ),
				array( 'medium', __( 'Medium (utm_medium)', 'xpertmark' ), 'text', 'paid-social' ),
				array( 'campaign', __( 'Campaign (utm_campaign)', 'xpertmark' ), 'text', 'uk_prospecting_spring-sale' ),
				array( 'content', __( 'Content (utm_content, optional)', 'xpertmark' ), 'text', 'video_founder-story_v2' ),
				array( 'term', __( 'Term (utm_term, optional)', 'xpertmark' ), 'text', '' ),
			),
		),
	);
}

function xpertmark_render_calculator( $attributes ) {
	$tools = xpertmark_calculator_tools();
	$tool  = isset( $attributes['tool'], $tools[ $attributes['tool'] ] ) ? $attributes['tool'] : 'break-even-roas';
	$cfg   = $tools[ $tool ];
	wp_enqueue_script( 'xpertmark-calculators', get_theme_file_uri( 'assets/js/calculators.js' ), array(), wp_get_theme()->get( 'Version' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	$uid    = wp_unique_id( 'xmc-' );
	$money  = 'utm-builder' !== $tool && 'ab-test' !== $tool;
	$fields = '';
	foreach ( $cfg['fields'] as $f ) {
		list( $key, $label, $type, $default ) = $f;
		$id    = $uid . '-' . $key;
		if ( 'select' === $type || 'area' === $type ) {
			if ( 'select' === $type ) {
				$opts = '';
				foreach ( explode( '|', $default ) as $o ) {
					list( $ov, $ol ) = array_pad( explode( ':', $o, 2 ), 2, $o );
					$opts .= '<option value="' . esc_attr( $ov ) . '">' . esc_html( $ol ) . '</option>';
				}
				$control = '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $key ) . '">' . $opts . '</select>';
			} else {
				$control = '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $key ) . '" rows="4" spellcheck="false">' . esc_textarea( str_replace( '\\n', "\n", $default ) ) . '</textarea>';
			}
			$fields .= sprintf( '<div class="xm-calc__field xm-calc__field--%1$s%2$s"><label for="%3$s">%4$s</label><div class="xm-calc__input">%5$s</div></div>', esc_attr( $type ), 'area' === $type ? ' xm-calc__field--wide' : '', esc_attr( $id ), esc_html( $label ), $control );
			continue;
		}
		$attrs = 'text' === $type ? 'type="text" inputmode="url" spellcheck="false"' : 'type="number" inputmode="decimal" min="0" step="any"';
		$affix = '';
		if ( 'money' === $type ) { $affix = '<span class="xm-calc__affix xm-calc__cur" aria-hidden="true">£</span>'; }
		if ( 'pct' === $type ) { $affix = '<span class="xm-calc__affix xm-calc__affix--end" aria-hidden="true">%</span>'; }
		if ( 'x' === $type ) { $affix = '<span class="xm-calc__affix xm-calc__affix--end" aria-hidden="true">x</span>'; }
		$fields .= sprintf(
			'<div class="xm-calc__field xm-calc__field--%5$s%6$s"><label for="%1$s">%2$s</label><div class="xm-calc__input">%3$s<input id="%1$s" name="%4$s" %7$s value="%8$s"></div></div>',
			esc_attr( $id ), esc_html( $label ), $affix, esc_attr( $key ), esc_attr( $type ), 'text' === $type ? ' xm-calc__field--wide' : '', $attrs, esc_attr( $default )
		);
	}
	$currency = $money ? '<div class="xm-calc__currency"><label for="' . esc_attr( $uid ) . '-cur">' . esc_html__( 'Currency', 'xpertmark' ) . '</label><select id="' . esc_attr( $uid ) . '-cur" name="currency"><option value="£">£ GBP</option><option value="$">$ USD</option><option value="€">€ EUR</option></select></div>' : '';
	$wrapper  = get_block_wrapper_attributes( array( 'class' => 'xm-calc xm-calc--' . $tool, 'data-tool' => $tool ) );
	return sprintf(
		'<div %1$s><div class="xm-calc__head"><p class="xm-calc__title">%2$s</p>%3$s</div><form class="xm-calc__form" onsubmit="return false" novalidate>%4$s</form><div class="xm-calc__out" aria-live="polite"><noscript>%5$s</noscript></div></div>',
		$wrapper, esc_html( $cfg['title'] ), $currency, $fields, esc_html__( 'Turn on JavaScript to use this calculator.', 'xpertmark' )
	);
}

function xpertmark_register_calculator() {
	wp_register_script( 'xpertmark-calculator-editor', get_theme_file_uri( 'assets/js/calculator-editor.js' ), array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor', 'wp-components' ), wp_get_theme()->get( 'Version' ), true );
	register_block_type(
		'xpertmark/calculator',
		array(
			'api_version'     => 3,
			'editor_script'   => 'xpertmark-calculator-editor',
			'render_callback' => 'xpertmark_render_calculator',
			'attributes'      => array(
				'tool'      => array( 'type' => 'string', 'default' => 'break-even-roas' ),
				'className' => array( 'type' => 'string' ),
			),
		)
	);
}
add_action( 'init', 'xpertmark_register_calculator' );

require_once get_theme_file_path( 'inc/seo.php' );
require_once get_theme_file_path( 'inc/booking.php' );
require_once get_theme_file_path( 'inc/security.php' );
require_once get_theme_file_path( 'inc/blog.php' );
