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
			array( 'Server-side tracking setup', '/server-side-tracking-setup/' ),
			array( 'Cold email lead generation', '/cold-email-lead-generation-agency/' ),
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
			array( 'GA4 data layer generator', '/datalayer-generator/' ),
		),
		'Company'   => array(
			array( 'About Salman', '/about/' ),
			array( 'Salman on LinkedIn', 'https://www.linkedin.com/in/salmanlashkari/' ),
			array( 'Results', '/#results' ),
			array( 'How it works', '/#how-it-works' ),
			array( 'Pricing', '/#pricing' ),
			array( 'Book a free audit', 'https://cal.com/salmansaleem/free-ad-audit' ),
			array( 'Contact', '/contact/' ),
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


/**
 * Business details shared by the schema graph and the footer.
 */
function xpertmark_business() {
	return array(
		'email'    => 'hello@xpertmark.com',
		'street'   => '182 High Street North',
		'city'     => 'London',
		'country'  => 'GB',
		'linkedin' => 'https://www.linkedin.com/in/salmanlashkari/',
		'logo'     => 'https://xpertmark.com/wp-content/uploads/2026/12/xpertmark-logo-512.png',
	);
}

/**
 * True when a schema entity has the given type.
 *
 * @param array  $entity Schema entity.
 * @param string $type   Type to look for.
 */
function xpertmark_schema_is( $entity, $type ) {
	if ( ! is_array( $entity ) || empty( $entity['@type'] ) ) {
		return false;
	}
	return in_array( $type, (array) $entity['@type'], true );
}

/**
 * Fill in the business details on Rank Math's Organization, add the founder,
 * and give pages without a WebPage node a proper one (Service, tool, case study,
 * about or contact), so search engines and AI assistants can read what each page is.
 *
 * @param array $data Schema entities.
 */
function xpertmark_entity_schema( $data ) {
	$b       = xpertmark_business();
	$home    = home_url( '/' );
	$org_id  = $home . '#organization';
	$site_id = $home . '#website';
	$person  = $home . '#founder';
	$address = array(
		'@type'           => 'PostalAddress',
		'streetAddress'   => $b['street'],
		'addressLocality' => $b['city'],
		'addressCountry'  => $b['country'],
	);
	$org_extra = array(
		'url'          => $home,
		'email'        => $b['email'],
		'address'      => $address,
		'contactPoint' => array(
			array(
				'@type'             => 'ContactPoint',
				'contactType'       => 'sales',
				'email'             => $b['email'],
				'areaServed'        => array( 'GB', 'US' ),
				'availableLanguage' => 'English',
			),
		),
		'areaServed'   => array( 'GB', 'US' ),
		'founder'      => array( '@id' => $person ),
		'description'  => 'Performance marketing agency with a senior team led by founder Salman Saleem, running Google, Meta, TikTok and Amazon ads and server-side tracking for e-commerce and app brands in the UK and US.',
	);

	$has_org = false;
	$has_web = false;
	$has_page = false;
	foreach ( $data as $key => $entity ) {
		if ( xpertmark_schema_is( $entity, 'Organization' ) ) {
			$has_org = true;
			foreach ( $org_extra as $k => $v ) {
				if ( empty( $data[ $key ][ $k ] ) ) {
					$data[ $key ][ $k ] = $v;
				}
			}
		}
		if ( xpertmark_schema_is( $entity, 'WebSite' ) ) {
			$has_web = true;
		}
		if ( xpertmark_schema_is( $entity, 'WebPage' ) || ( is_array( $entity ) && ! empty( $entity['@type'] ) && preg_match( '/Page$/', implode( ' ', (array) $entity['@type'] ) ) && ! xpertmark_schema_is( $entity, 'FAQPage' ) ) ) {
			$has_page = true;
		}
	}

	$data['xmFounder'] = array(
		'@type'    => 'Person',
		'@id'      => $person,
		'name'     => 'Salman Saleem',
		'jobTitle' => 'Founder',
		'url'      => home_url( '/about/' ),
		'worksFor' => array( '@id' => $org_id ),
		'sameAs'   => array( $b['linkedin'] ),
	);

	if ( ! is_page() || is_front_page() || $has_page ) {
		return $data;
	}
	$post = get_post();
	if ( ! $post ) {
		return $data;
	}

	if ( ! $has_org ) {
		$data['xmOrganization'] = array_merge(
			array(
				'@type' => 'Organization',
				'@id'   => $org_id,
				'name'  => 'XpertMark',
				'logo'  => array( '@type' => 'ImageObject', 'url' => $b['logo'] ),
			),
			$org_extra
		);
	}
	if ( ! $has_web ) {
		$data['xmWebsite'] = array(
			'@type'     => 'WebSite',
			'@id'       => $site_id,
			'url'       => untrailingslashit( $home ),
			'name'      => 'XpertMark',
			'publisher' => array( '@id' => $org_id ),
		);
	}

	$url   = get_permalink( $post );
	$desc  = (string) get_post_meta( $post->ID, 'rank_math_description', true );
	$title = (string) get_post_meta( $post->ID, 'rank_math_title', true );
	$title = $title ? $title : get_the_title( $post );
	$image = get_the_post_thumbnail_url( $post, 'full' );
	$slug  = $post->post_name;
	$type  = 'WebPage';
	if ( 'about' === $slug ) {
		$type = 'AboutPage';
	} elseif ( 'contact' === $slug ) {
		$type = 'ContactPage';
	} elseif ( 'case-studies' === $slug || 'blog' === $slug ) {
		$type = 'CollectionPage';
	}

	$page = array(
		'@type'         => $type,
		'@id'           => $url . '#webpage',
		'url'           => $url,
		'name'          => wp_strip_all_tags( $title ),
		'isPartOf'      => array( '@id' => $site_id ),
		'about'         => array( '@id' => $org_id ),
		'datePublished' => get_post_time( 'c', true, $post ),
		'dateModified'  => get_post_modified_time( 'c', true, $post ),
		'inLanguage'    => 'en-GB',
	);
	if ( $desc ) {
		$page['description'] = $desc;
	}
	if ( $image ) {
		$page['primaryImageOfPage'] = array( '@type' => 'ImageObject', 'url' => $image );
	}
	foreach ( $data as $entity ) {
		if ( xpertmark_schema_is( $entity, 'BreadcrumbList' ) && ! empty( $entity['@id'] ) ) {
			$page['breadcrumb'] = array( '@id' => $entity['@id'] );
		}
	}
	$data['xmWebPage'] = $page;

	$services = array( 'free-google-ads-audit', 'google-ads-management-ecommerce', 'meta-ads-ecommerce', 'app-marketing-agency', 'mmp-setup-and-audit', 'b2b-google-linkedin-ads', 'performance-marketing-agency-london', 'performance-marketing-agency-usa', 'saas-marketing-agency', 'wordpress-website-management', 'ecommerce-marketing-agency', 'amazon-ppc-management', 'ecommerce-cro-audit', 'ecommerce-email-marketing', 'server-side-tracking-setup', 'cold-email-lead-generation-agency' );
	$parent   = $post->post_parent ? get_post( $post->post_parent ) : null;
	$keyword  = (string) get_post_meta( $post->ID, 'rank_math_focus_keyword', true );

	if ( false !== strpos( $post->post_content, 'wp:xpertmark/calculator' ) ) {
		$data['xmTool'] = array(
			'@type'               => 'WebApplication',
			'@id'                 => $url . '#tool',
			'name'                => wp_strip_all_tags( get_the_title( $post ) ),
			'url'                 => $url,
			'applicationCategory' => 'BusinessApplication',
			'operatingSystem'     => 'Any',
			'browserRequirements' => 'Requires JavaScript',
			'isAccessibleForFree' => true,
			'offers'              => array( '@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'GBP' ),
			'publisher'           => array( '@id' => $org_id ),
		);
		if ( $desc ) {
			$data['xmTool']['description'] = $desc;
		}
	} elseif ( $parent && 'case-studies' === $parent->post_name ) {
		$data['xmCase'] = array(
			'@type'            => 'Article',
			'@id'              => $url . '#article',
			'headline'         => wp_strip_all_tags( get_the_title( $post ) ),
			'url'              => $url,
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
			'author'           => array( '@id' => $person ),
			'publisher'        => array( '@id' => $org_id ),
			'datePublished'    => get_post_time( 'c', true, $post ),
			'dateModified'     => get_post_modified_time( 'c', true, $post ),
			'articleSection'   => 'Case studies',
			'inLanguage'       => 'en-GB',
		);
		if ( $desc ) {
			$data['xmCase']['description'] = $desc;
		}
		if ( $image ) {
			$data['xmCase']['image'] = $image;
		}
	} elseif ( in_array( $slug, $services, true ) ) {
		$data['xmService'] = array(
			'@type'      => 'Service',
			'@id'        => $url . '#service',
			'name'       => wp_strip_all_tags( get_the_title( $post ) ),
			'url'        => $url,
			'serviceType' => $keyword ? ucfirst( $keyword ) : wp_strip_all_tags( get_the_title( $post ) ),
			'provider'   => array( '@id' => $org_id ),
			'areaServed' => array( 'GB', 'US' ),
		);
		if ( $desc ) {
			$data['xmService']['description'] = $desc;
		}
	}
	return $data;
}
add_filter( 'rank_math/json_ld', 'xpertmark_entity_schema', 100 );

/**
 * Say how AI services may use the content (Content Signals), in robots.txt.
 *
 * @param string $output Robots.txt text.
 * @param bool   $public Whether the site is public.
 */
function xpertmark_robots_content_signal( $output, $public ) {
	if ( ! $public || false !== stripos( $output, 'Content-Signal:' ) ) {
		return $output;
	}
	$line = 'Content-Signal: search=yes, ai-input=yes, ai-train=yes';
	if ( preg_match( '/^User-agent:[ \t]*\*[ \t]*\r?$/mi', $output ) ) {
		return preg_replace( '/^(User-agent:[ \t]*\*[ \t]*)\r?$/mi', '$1' . "\n" . $line, $output, 1 );
	}
	return "User-agent: *\n" . $line . "\n\n" . $output;
}
add_filter( 'robots_txt', 'xpertmark_robots_content_signal', 999, 2 );
