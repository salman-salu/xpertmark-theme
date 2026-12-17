/* XpertMark free tools. Each .xm-calc[data-tool] gets live results from its inputs. */
( function () {
	'use strict';
	var AUDIT = '/free-google-ads-audit/';

	function num( form, name ) {
		var el = form.elements[ name ];
		if ( ! el ) { return NaN; }
		var v = parseFloat( String( el.value ).replace( /,/g, '' ) );
		return isFinite( v ) ? v : NaN;
	}
	function str( form, name ) {
		var el = form.elements[ name ];
		return el ? String( el.value ).trim() : '';
	}
	function fmt( v, d ) {
		if ( ! isFinite( v ) ) { return '–'; }
		return v.toLocaleString( 'en-GB', { minimumFractionDigits: d, maximumFractionDigits: d } );
	}
	function money( cur, v, d ) {
		if ( ! isFinite( v ) ) { return '–'; }
		return ( v < 0 ? '−' : '' ) + cur + fmt( Math.abs( v ), d === undefined ? 2 : d );
	}
	function esc( s ) {
		return String( s ).replace( /[&<>"]/g, function ( c ) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ c ]; } );
	}
	function view( big, bigLabel, rows, note, tone ) {
		var h = '<div class="xm-calc__result' + ( tone ? ' is-' + tone : '' ) + '">';
		h += '<p class="xm-calc__big-label">' + esc( bigLabel ) + '</p><p class="xm-calc__big">' + esc( big ) + '</p>';
		h += '<dl class="xm-calc__rows">';
		rows.forEach( function ( r ) { h += '<div><dt>' + esc( r[ 0 ] ) + '</dt><dd>' + esc( r[ 1 ] ) + '</dd></div>'; } );
		h += '</dl>';
		if ( note ) { h += '<p class="xm-calc__note">' + note + '</p>'; }
		return h + '</div>';
	}
	function incomplete( msg ) {
		return '<div class="xm-calc__result is-empty"><p class="xm-calc__note">' + esc( msg || 'Fill in the fields above to see your numbers.' ) + '</p></div>';
	}
	var auditLink = ' <a href="' + AUDIT + '">Get a free audit</a> and I\'ll show you where the money is going.';

	var tools = {
		'break-even-roas': function ( f, cur ) {
			var aov = num( f, 'aov' ), cogs = num( f, 'cogs' ) || 0, ship = num( f, 'ship' ) || 0, fees = ( num( f, 'fees' ) || 0 ) / 100;
			var profit = ( num( f, 'profit' ) || 0 ) / 100, roas = num( f, 'roas' );
			if ( ! ( aov > 0 ) ) { return incomplete(); }
			var contrib = aov - cogs - ship - aov * fees;
			var margin = contrib / aov;
			if ( margin <= 0 ) { return view( 'No profit', 'Break-even ROAS', [ [ 'Profit per order before ads', money( cur, contrib ) ] ], 'Each order loses money before any ad spend. Look at pricing, product costs or shipping before running ads.', 'bad' ); }
			var be = 1 / margin;
			var rows = [
				[ 'Profit per order before ads', money( cur, contrib ) ],
				[ 'Margin before ads', fmt( margin * 100, 1 ) + '%' ],
				[ 'Break-even cost per order (CPA)', money( cur, contrib ) ],
			];
			if ( profit > 0 && profit < margin ) {
				rows.push( [ 'Target ROAS to keep ' + fmt( profit * 100, 0 ) + '% profit', fmt( 1 / ( margin - profit ), 2 ) + 'x' ] );
			} else if ( profit >= margin ) {
				rows.push( [ 'Target ROAS for ' + fmt( profit * 100, 0 ) + '% profit', 'Not possible at this margin' ] );
			}
			var note = 'Below ' + fmt( be, 2 ) + 'x, every sale from ads loses money on the first order.', tone = '';
			if ( roas > 0 ) {
				rows.push( [ 'Your current ROAS', fmt( roas, 2 ) + 'x' ] );
				if ( roas < be ) { note = 'Your ROAS is <strong>below break-even</strong>, so ads are costing more than they make on the first order.' + auditLink; tone = 'bad'; }
				else { note = 'Your ROAS is <strong>above break-even</strong>, so ads are profitable on the first order. Room to scale?' + auditLink; tone = 'good'; }
			}
			return view( fmt( be, 2 ) + 'x', 'Break-even ROAS', rows, note, tone );
		},
		'ad-budget': function ( f, cur ) {
			var goal = num( f, 'goal' ), aov = num( f, 'aov' ), cr = num( f, 'cr' ) / 100, cpc = num( f, 'cpc' ), margin = num( f, 'margin' ) / 100;
			if ( ! ( goal > 0 && aov > 0 && cr > 0 && cpc > 0 ) ) { return incomplete(); }
			var orders = goal / aov, clicks = orders / cr, budget = clicks * cpc, roas = goal / budget, cpa = cpc / cr;
			var rows = [
				[ 'Orders needed', fmt( Math.ceil( orders ), 0 ) ],
				[ 'Clicks needed', fmt( Math.ceil( clicks ), 0 ) ],
				[ 'Cost per order (CPA)', money( cur, cpa ) ],
				[ 'ROAS at this budget', fmt( roas, 2 ) + 'x' ],
				[ 'Daily budget', money( cur, budget / 30.4, 0 ) ],
			];
			var note = 'Smart bidding settles best with roughly 30–50 conversions a month per campaign. At this CPA that is about ' + money( cur, cpa * 30, 0 ) + ' to ' + money( cur, cpa * 50, 0 ) + ' a month per campaign.';
			var tone = '';
			if ( margin > 0 ) {
				var profit = goal * margin - budget;
				rows.push( [ 'Profit after ad spend', money( cur, profit, 0 ) ] );
				if ( roas < 1 / margin ) { note = 'At these numbers you would <strong>lose money</strong> on first orders (break-even ROAS is ' + fmt( 1 / margin, 2 ) + 'x). Lower CPCs, a higher conversion rate or bigger orders would change that.' + auditLink; tone = 'bad'; }
			}
			return view( money( cur, budget, 0 ), 'Monthly ad budget', rows, note, tone );
		},
		'max-cpc': function ( f, cur ) {
			var aov = num( f, 'aov' ), margin = num( f, 'margin' ) / 100, cr = num( f, 'cr' ) / 100, keep = num( f, 'keep' ) || 0;
			if ( ! ( aov > 0 && margin > 0 && cr > 0 ) ) { return incomplete(); }
			var beCpa = aov * margin, tCpa = beCpa - keep;
			var rows = [
				[ 'Break-even CPA', money( cur, beCpa ) ],
				[ 'Target CPA (keeping ' + money( cur, keep ) + ')', tCpa > 0 ? money( cur, tCpa ) : 'Not possible' ],
				[ 'Break-even max CPC', money( cur, beCpa * cr ) ],
				[ 'Equivalent target ROAS', tCpa > 0 ? fmt( aov / tCpa, 2 ) + 'x' : '–' ],
			];
			return view( tCpa > 0 ? money( cur, tCpa * cr ) : 'No room', 'Max CPC at your target', rows, 'Pay more than this per click on average and you miss your profit target. Pay more than ' + money( cur, beCpa * cr ) + ' and you lose money on the first sale.', tCpa > 0 ? '' : 'bad' );
		},
		'ab-test': function ( f ) {
			var va = num( f, 'va' ), ca = num( f, 'ca' ), vb = num( f, 'vb' ), cb = num( f, 'cb' );
			if ( ! ( va > 0 && vb > 0 && ca >= 0 && cb >= 0 ) || ca > va || cb > vb ) { return incomplete( 'Add visitors and conversions for both versions (conversions can\'t be more than visitors).' ); }
			var pa = ca / va, pb = cb / vb, p = ( ca + cb ) / ( va + vb );
			var se = Math.sqrt( p * ( 1 - p ) * ( 1 / va + 1 / vb ) );
			var z = se > 0 ? ( pb - pa ) / se : 0;
			var pval = 2 * ( 1 - normCdf( Math.abs( z ) ) );
			var conf = ( 1 - pval ) * 100, lift = pa > 0 ? ( pb - pa ) / pa * 100 : NaN;
			var sig = pval < 0.05;
			var rows = [
				[ 'Version A conversion rate', fmt( pa * 100, 2 ) + '%' ],
				[ 'Version B conversion rate', fmt( pb * 100, 2 ) + '%' ],
				[ 'Difference (B vs A)', ( lift > 0 ? '+' : '' ) + fmt( lift, 1 ) + '%' ],
				[ 'p-value', fmt( pval, 4 ) ],
			];
			var winner = pb > pa ? 'B' : 'A';
			var note = sig ? 'Version ' + winner + ' wins with at least 95% confidence. Check the test ran for at least one full week before you call it.' :
				'Not significant yet. Keep the test running, and avoid calling it on fewer than about 100 conversions per version.';
			return view( fmt( conf, 1 ) + '%', 'Confidence', rows, note, sig ? 'good' : '' );
		},
		'utm-builder': function ( f ) {
			var url = str( f, 'url' );
			if ( ! url ) { return incomplete( 'Add the page URL and at least source, medium and campaign.' ); }
			var clean = function ( s ) { return s.toLowerCase().replace( /\s+/g, '-' ); };
			var parts = [], missing = [];
			[ 'source', 'medium', 'campaign', 'content', 'term' ].forEach( function ( k ) {
				var v = str( f, k );
				if ( v ) { parts.push( 'utm_' + k + '=' + encodeURIComponent( clean( v ) ) ); }
				else if ( k === 'source' || k === 'medium' || k === 'campaign' ) { missing.push( 'utm_' + k ); }
			} );
			var hash = '', base = url, i = url.indexOf( '#' );
			if ( i > -1 ) { hash = url.slice( i ); base = url.slice( 0, i ); }
			var full = base + ( parts.length ? ( base.indexOf( '?' ) > -1 ? '&' : '?' ) + parts.join( '&' ) : '' ) + hash;
			var h = '<div class="xm-calc__result"><p class="xm-calc__big-label">Your tagged URL</p><p class="xm-calc__url"><code>' + esc( full ) + '</code></p>';
			h += '<button type="button" class="xm-calc__copy" data-copy="' + esc( full ) + '">Copy URL</button>';
			h += '<p class="xm-calc__note">' + ( missing.length ? 'Missing: ' + missing.join( ', ' ) + '. GA4 needs source, medium and campaign to report it properly.' : 'Values are lower-cased and spaces turned into hyphens, so reports don\'t split one campaign into several.' ) + '</p></div>';
			return h;
		},
	};

	function normCdf( x ) {
		// Abramowitz-Stegun approximation of the standard normal CDF.
		var t = 1 / ( 1 + 0.2316419 * x );
		var d = 0.3989423 * Math.exp( -x * x / 2 );
		var pr = d * t * ( 0.3193815 + t * ( -0.3565638 + t * ( 1.781478 + t * ( -1.821256 + t * 1.330274 ) ) ) );
		return 1 - pr;
	}

	function init( box ) {
		var form = box.querySelector( 'form' ), out = box.querySelector( '.xm-calc__out' ), cur = box.querySelector( 'select[name="currency"]' );
		var fn = tools[ box.getAttribute( 'data-tool' ) ];
		if ( ! fn || ! form || ! out ) { return; }
		function run() {
			var c = cur ? cur.value : '£';
			box.querySelectorAll( '.xm-calc__cur' ).forEach( function ( s ) { s.textContent = c; } );
			out.innerHTML = fn( form, c );
		}
		form.addEventListener( 'input', run );
		if ( cur ) { cur.addEventListener( 'change', run ); }
		out.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '.xm-calc__copy' );
			if ( ! b ) { return; }
			var text = b.getAttribute( 'data-copy' );
			( navigator.clipboard ? navigator.clipboard.writeText( text ) : Promise.reject() ).then( function () { b.textContent = 'Copied'; }, function () { b.textContent = 'Select and copy the URL above'; } );
			setTimeout( function () { b.textContent = 'Copy URL'; }, 2000 );
		} );
		run();
	}
	function boot() { document.querySelectorAll( '.xm-calc[data-tool]' ).forEach( init ); }
	if ( document.readyState === 'loading' ) { document.addEventListener( 'DOMContentLoaded', boot ); } else { boot(); }
} )();
