<?php
/**
 * SEO helpers: link guard for unpublished pages, footer navigation,
 * FAQPage schema for Rank Math, and small head tweaks.
 *
 * @package XpertMark
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * True when an internal link points at something visitors can open.
 * Unknown routes, anchors, files and external links count as live.
 *
 * @param string $href Link target.
 */
function xpertmark_link_is_live( $href ) {
	static $cache = array();

	$href = html_entity_decode( (string) $href );
	$home = untrailingslashit( home_url() );
	foreach ( array( $home, str_replace( 'https://', 'http://', $home ), str_replace( '://', '://www.', $home ) ) as $prefix ) {
		if ( 0 === strpos( $href, $prefix ) ) {
			$href = substr( $href, strlen( $prefix ) );
			break;
		}
	}
	if ( '' === $href || '/' !== $href[0] || 0 === strpos( $href, '//' ) ) {
		return true;
	}
	$path = (string) wp_parse_url( $href, PHP_URL_PATH );
	$path = trim( $path, '/' );
	if ( '' === $path || preg_match( '#^(wp-|feed|xmlrpc|sitemap|llms)#', $path ) ) {
		return true;
	}
	if ( isset( $cache[ $path ] ) ) {
		return $cache[ $path ];
	}

	$live = true;
	$post = get_page_by_path( $path, OBJECT, array( 'page', 'post' ) );
	if ( ! $post && false === strpos( $path, '/' ) ) {
		$found = get_posts(
			array(
				'name'           => $path,
				'post_type'      => array( 'post', 'page' ),
				'post_status'    => 'any',
				'posts_per_page' => 1,
			)
		);
		$post  = $found ? $found[0] : null;
	}
	if ( $post ) {
		$live = ( 'publish' === $post->post_status );
	} elseif ( preg_match( '#^category/([^/]+)$#', $path, $m ) ) {
		$term = get_term_by( 'slug', $m[1], 'category' );
		$live = $term && $term->count > 0;
	}

	$cache[ $path ] = $live;
	return $live;
}

/**
 * Should the link guard run on this request?
 * Editors see every link so they can click through drafts while reviewing.
 */
function xpertmark_guard_active() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return false;
	}
	return ! current_user_can( 'edit_posts' );
}

/**
 * Remove links to unpublished pages from rendered blocks, keeping the words.
 * Buttons and menu items pointing at an unpublished page are hidden.
 *
 * @param string $html  Rendered block.
 * @param array  $block Block data.
 */
function xpertmark_guard_block_links( $html, $block ) {
	if ( false === strpos( $html, 'href' ) || ! xpertmark_guard_active() ) {
		return $html;
	}
	$name = isset( $block['blockName'] ) ? $block['blockName'] : '';

	if ( 'core/navigation-link' === $name ) {
		$url = isset( $block['attrs']['url'] ) ? $block['attrs']['url'] : '';
		return xpertmark_link_is_live( $url ) ? $html : '';
	}
	if ( 'core/button' === $name ) {
		if ( preg_match( '#href=(["\'])([^"\']+)\1#', $html, $m ) && ! xpertmark_link_is_live( $m[2] ) ) {
			return '';
		}
		return $html;
	}

	return preg_replace_callback(
		'#<a\s[^>]*?href=(["\'])([^"\']*)\1[^>]*>(.*?)</a>#is',
		function ( $m ) {
			return xpertmark_link_is_live( $m[2] ) ? $m[0] : $m[3];
		},
		$html
	);
}
add_filter( 'render_block', 'xpertmark_guard_block_links', 20, 2 );

/**
 * Footer navigation, as a shortcode so it renders on the server: [xm_footer_nav]
 * Each link shows only once its page is published.
 */
function xpertmark_footer_nav() {
	$groups = array(
		'Services'  => array(
			array( 'Free ad account audit', '/free-google-ads-audit/' ),
			array( 'Google Ads for e-commerce', '/google-ads-management-ecommerce/' ),
			array( 'Meta ads for e-commerce', '/meta-ads-ecommerce/' ),
			array( 'App marketing', '/app-marketing-agency/' ),
			array( 'AppsFlyer & Adjust (MMP) set-up', '/mmp-setup-and-audit/' ),
			array( 'B2B Google & LinkedIn ads', '/b2b-google-linkedin-ads/' ),
			array( 'Performance marketing agency London', '/performance-marketing-agency-london/' ),
			array( 'Performance marketing for US brands', '/performance-marketing-agency-usa/' ),
			array( 'SaaS marketing', '/saas-marketing-agency/' ),
			array( 'WordPress website management', '/wordpress-website-management/' ),
		),
		'Resources' => array(
			array( 'Blog', '/blog/' ),
			array( 'Case studies', '/case-studies/' ),
			array( 'Break-even ROAS calculator', '/break-even-roas-calculator/' ),
			array( 'Ad budget calculator', '/ad-budget-calculator/' ),
			array( 'Max CPC & target CPA calculator', '/max-cpc-target-cpa-calculator/' ),
			array( 'A/B test calculator', '/ab-test-significance-calculator/' ),
			array( 'UTM builder', '/utm-builder/' ),
			array( 'App CAC & payback calculator', '/app-cac-payback-calculator/' ),
			array( 'Google Ads ROI calculator', '/google-ads-roi-calculator/' ),
			array( 'Ad network quality calculator', '/ad-network-quality-calculator/' ),
			array( 'Creative testing budget calculator', '/creative-testing-budget-calculator/' ),
		),
		'Company'   => array(
			array( 'About Salman', '/about/' ),
			array( 'Salman on LinkedIn', 'https://www.linkedin.com/in/salmanlashkari/' ),
			array( 'Results', '/#results' ),
			array( 'How it works', '/#how-it-works' ),
			array( 'Pricing', '/#pricing' ),
			array( 'Book a free audit', 'https://cal.com/salmansaleem/30min' ),
			array( 'Privacy policy', '/privacy-policy/' ),
		),
	);

	$guard = xpertmark_guard_active();
	$out   = '<nav class="xm-footer__nav" aria-label="' . esc_attr__( 'Footer', 'xpertmark' ) . '">';
	foreach ( $groups as $heading => $links ) {
		$items = '';
		foreach ( $links as $link ) {
			if ( $guard && ! xpertmark_link_is_live( $link[1] ) ) {
				continue;
			}
			$items .= '<li><a href="' . esc_url( $link[1] ) . '">' . esc_html( $link[0] ) . '</a></li>';
		}
		if ( '' === $items ) {
			continue;
		}
		$out .= '<div class="xm-footer__col"><p class="xm-footer__heading">' . esc_html( $heading ) . '</p><ul>' . $items . '</ul></div>';
	}
	return $out . '</nav>';
}
add_shortcode( 'xm_footer_nav', 'xpertmark_footer_nav' );

/**
 * Collect question/answer pairs from FAQ sections (a group with class xm-faq holding Details blocks).
 *
 * @param array $blocks Parsed blocks.
 * @param bool  $inside Already inside an FAQ group.
 */
function xpertmark_collect_faqs( $blocks, $inside = false ) {
	$faqs = array();
	foreach ( $blocks as $block ) {
		$class = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
		$in    = $inside || false !== strpos( $class, 'xm-faq' );
		if ( $in && 'core/details' === $block['blockName'] ) {
			$question = isset( $block['attrs']['summary'] ) ? $block['attrs']['summary'] : '';
			if ( '' === $question && preg_match( '#<summary[^>]*>(.*?)</summary>#is', $block['innerHTML'], $m ) ) {
				$question = $m[1];
			}
			$answer = '';
			foreach ( $block['innerBlocks'] as $inner ) {
				$answer .= ' ' . render_block( $inner );
			}
			$question = trim( wp_strip_all_tags( $question ) );
			$answer   = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $answer ) ) );
			if ( $question && $answer ) {
				$faqs[] = array( $question, $answer );
			}
			continue;
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$faqs = array_merge( $faqs, xpertmark_collect_faqs( $block['innerBlocks'], $in ) );
		}
	}
	return $faqs;
}

/**
 * Add FAQPage to Rank Math's schema graph on pages and posts with an FAQ section.
 *
 * @param array $data Schema entities.
 */
function xpertmark_faq_schema( $data ) {
	if ( ! is_singular() ) {
		return $data;
	}
	$post = get_post();
	if ( ! $post || false === strpos( $post->post_content, 'xm-faq' ) ) {
		return $data;
	}
	$faqs = xpertmark_collect_faqs( parse_blocks( $post->post_content ) );
	if ( ! $faqs ) {
		return $data;
	}
	$entities = array();
	foreach ( $faqs as $faq ) {
		$entities[] = array(
			'@type'          => 'Question',
			'name'           => $faq[0],
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text'  => $faq[1],
			),
		);
	}
	$data['xmFaq'] = array(
		'@type'      => 'FAQPage',
		'@id'        => get_permalink( $post ) . '#faq',
		'url'        => get_permalink( $post ),
		'mainEntity' => $entities,
	);
	return $data;
}
add_filter( 'rank_math/json_ld', 'xpertmark_faq_schema', 99 );

/**
 * Default social image when a page has no featured image.
 */
function xpertmark_default_og_image() {
	return get_theme_file_uri( 'assets/brand/xpertmark-og-default.jpg' );
}

/**
 * Remove head links that add nothing for visitors or search engines.
 */
function xpertmark_clean_head() {
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'feed_links_extra', 3 );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
}
add_action( 'after_setup_theme', 'xpertmark_clean_head' );
