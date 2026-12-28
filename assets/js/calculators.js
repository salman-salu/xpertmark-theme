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
		'app-cac': function ( f, cur ) {
			var cpi = num( f, 'cpi' ), s1 = num( f, 'signup' ) / 100, s2 = num( f, 'pay' ) / 100, arpu = num( f, 'arpu' ), gm = num( f, 'margin' ) / 100;
			var keep = num( f, 'active' ) / 100, churn = num( f, 'churn' ) / 100;
			if ( ! ( cpi > 0 && s1 > 0 && s2 > 0 ) ) { return incomplete(); }
			s1 = Math.min( s1, 1 ); s2 = Math.min( s2, 1 );
			var cac = cpi / ( s1 * s2 );
			var rows = [
				[ 'Cost per signup', money( cur, cpi / s1 ) ],
				[ 'Paying users per 1,000 installs', fmt( 1000 * s1 * s2, 1 ) ],
			];
			if ( ! ( arpu > 0 && gm > 0 ) ) { return view( money( cur, cac ), 'Cost per paying user (CAC)', rows, 'Add monthly revenue and margin to see payback and lifetime value.', '' ); }
			if ( ! ( keep >= 0 ) ) { keep = 1; }
			if ( ! ( churn >= 0 ) ) { churn = 0; }
			keep = Math.min( keep, 1 ); churn = Math.min( churn, 1 );
			var gp = arpu * gm, cum = 0, payback = 0;
			for ( var m = 1; m <= 36; m++ ) {
				cum += gp * ( m === 1 ? 1 : keep * Math.pow( 1 - churn, m - 2 ) );
				if ( ! payback && cum >= cac ) { payback = m; }
			}
			var ratio = cum / cac, maxCpi = ( cum / 3 ) * s1 * s2;
			rows.push( [ 'Gross profit per paying user, month 1', money( cur, gp ) ] );
			rows.push( [ 'Payback', payback ? payback + ( payback === 1 ? ' month' : ' months' ) : 'Not within 3 years' ] );
			rows.push( [ '3-year gross profit per paying user (LTV)', money( cur, cum ) ] );
			rows.push( [ 'LTV to CAC', fmt( ratio, 1 ) + ' : 1' ] );
			rows.push( [ 'Highest CPI for a 3 : 1 LTV to CAC', money( cur, maxCpi ) ] );
			var note, tone = '';
			if ( ratio < 1 ) {
				note = 'Each paying user costs more than they bring in over three years. Fix the funnel or the price before adding budget.' + auditLink; tone = 'bad';
			} else if ( ratio >= 3 && payback && payback <= 12 ) {
				note = 'Healthy: the cost comes back inside a year, with plenty left over. Room to scale, as long as the funnel holds when spend goes up.' + auditLink; tone = 'good';
			} else {
				note = 'Profitable on paper, but thin or slow to pay back. The biggest lever is usually the install-to-paying rate, not a cheaper install.' + auditLink;
			}
			return view( money( cur, cac ), 'Cost per paying user (CAC)', rows, note, tone );
		},
		'network-quality': function ( f, cur ) {
			var spend = num( f, 'spend' ), ins = num( f, 'installs' ), loy = num( f, 'loyal' ), act = num( f, 'actions' );
			var oi = num( f, 'oinstalls' ), ol = num( f, 'oloyal' ), oa = num( f, 'oactions' );
			if ( ! ( ins > 0 ) ) { return incomplete( 'Add the network\'s installs, and its loyal users or key actions.' ); }
			var lr = loy >= 0 ? loy / ins : NaN, ar = act >= 0 ? act / ins : NaN;
			var olr = oi > 0 && ol >= 0 ? ol / oi : NaN, oar = oi > 0 && oa >= 0 ? oa / oi : NaN;
			var rows = [];
			if ( spend > 0 ) { rows.push( [ 'Cost per install', money( cur, spend / ins ) ] ); }
			if ( isFinite( lr ) ) { rows.push( [ 'Loyal-user rate', fmt( lr * 100, 1 ) + '%' + ( isFinite( olr ) ? ' (organic ' + fmt( olr * 100, 1 ) + '%)' : '' ) ] ); }
			if ( isFinite( ar ) ) { rows.push( [ 'Key action rate', fmt( ar * 100, 1 ) + '%' + ( isFinite( oar ) ? ' (organic ' + fmt( oar * 100, 1 ) + '%)' : '' ) ] ); }
			if ( spend > 0 && loy > 0 && act >= 0 ) { rows.push( [ 'Cost per loyal user', money( cur, spend / loy ) ] ); }
			var big = '–', label = 'Cost per key action';
			if ( spend > 0 && act > 0 ) { big = money( cur, spend / act ); }
			else if ( spend > 0 && act === 0 ) { big = 'No key actions'; }
			else if ( spend > 0 && loy > 0 ) { label = 'Cost per loyal user'; big = money( cur, spend / loy ); }
			else if ( isFinite( ar ) ) { label = 'Key action rate'; big = fmt( ar * 100, 1 ) + '%'; }
			else { label = 'Loyal-user rate'; big = isFinite( lr ) ? fmt( lr * 100, 1 ) + '%' : '–'; }
			var idx = isFinite( ar ) && oar > 0 ? ar / oar : ( isFinite( lr ) && olr > 0 ? lr / olr : NaN );
			if ( isFinite( idx ) ) { rows.push( [ 'Quality vs organic', fmt( idx * 100, 0 ) + '% of organic' ] ); }
			var note = '', tone = '';
			if ( ! isFinite( idx ) ) {
				note = 'Add your organic numbers for the same period to compare the network with users who found you on their own.';
			} else if ( idx < 0.25 ) {
				note = 'Users from this network do the key action at less than a quarter of the organic rate. That usually means low-intent or incentivised traffic, or fraud. Check click-to-install times and placements before spending more.' + auditLink; tone = 'bad';
			} else if ( idx < 0.6 ) {
				note = 'Weaker than organic, which is normal for paid traffic, but worth judging on cost per key action rather than cost per install.';
			} else {
				note = 'Users from this network behave close to organic users. If the cost per key action works for you, it\'s a candidate for more budget.'; tone = 'good';
			}
			return view( big, label, rows, note, tone );
		},
		'creative-test': function ( f, cur ) {
			var cpa = num( f, 'cpa' ), c = num( f, 'concepts' ), v = num( f, 'variants' ), m = num( f, 'mult' ), d = num( f, 'days' ), b = num( f, 'budget' );
			if ( ! ( cpa > 0 && c > 0 ) ) { return incomplete(); }
			if ( ! ( v > 0 ) ) { v = 1; }
			if ( ! ( m > 0 ) ) { m = 1.5; }
			var ads = Math.round( c * v ), per = cpa * m, total = ads * per;
			var rows = [
				[ 'Ads in the test', fmt( ads, 0 ) ],
				[ 'Spend per ad before judging it', money( cur, per ) ],
				[ 'Spend to see about 3 results per ad', money( cur, ads * cpa * 3, 0 ) ],
			];
			if ( d > 0 ) { rows.push( [ 'Daily test budget', money( cur, total / d, 0 ) ] ); }
			var share = b > 0 ? total / b : NaN;
			if ( isFinite( share ) ) { rows.push( [ 'Share of monthly budget', fmt( share * 100, 0 ) + '%' ] ); }
			var note = 'An ad that spends ' + fmt( m, 1 ) + 'x your target cost with no result gets switched off. Winners need more spend than this to prove themselves, so plan for the "3 results per ad" figure before you scale one.', tone = '';
			if ( isFinite( share ) && share > 0.3 ) {
				note = 'This test would take more than 30% of your monthly budget. Test fewer concepts or fewer versions, so each ad gets a fair chance and the rest of the budget can keep running what works.' + auditLink; tone = 'bad';
			} else if ( isFinite( share ) && share <= 0.2 ) {
				tone = 'good';
			}
			return view( money( cur, total, 0 ), 'Test budget', rows, note, tone );
		},
		'ads-roi': function ( f, cur ) {
			var spend = num( f, 'spend' ), cpc = num( f, 'cpc' ), cr = num( f, 'cr' ) / 100, qual = num( f, 'qual' ) / 100, close = num( f, 'close' ) / 100;
			var value = num( f, 'value' ), margin = num( f, 'margin' ) / 100, fee = num( f, 'fee' ) || 0;
			if ( ! ( spend > 0 && cpc > 0 && cr > 0 && qual > 0 && close > 0 && value > 0 && margin > 0 ) ) { return incomplete(); }
			function run( sp, c, r ) {
				var clicks = sp / c, leads = clicks * r, sales = leads * qual * close, rev = sales * value;
				return { clicks: clicks, leads: leads, sales: sales, rev: rev, profit: rev * margin - sp - fee };
			}
			var a = run( spend, cpc, cr ), b = run( spend * 2, cpc * 1.15, cr * 0.9 );
			var cps = a.sales > 0 ? ( spend + fee ) / a.sales : NaN, be = value * margin;
			var rows = [
				[ 'Clicks', fmt( a.clicks, 0 ) ],
				[ 'Leads', fmt( a.leads, 0 ) + ' at ' + money( cur, spend / a.leads ) + ' each' ],
				[ 'New customers', fmt( a.sales, 1 ) ],
				[ 'Revenue', money( cur, a.rev, 0 ) ],
				[ 'Return on ad spend (ROAS)', fmt( a.rev / spend, 2 ) + 'x' ],
				[ 'Cost per customer, incl. management', money( cur, cps, 0 ) ],
				[ 'Break-even cost per customer', money( cur, be, 0 ) ],
				[ 'Return on total cost (ROI)', fmt( a.profit / ( spend + fee ) * 100, 0 ) + '%' ],
				[ 'At double the budget*', money( cur, b.profit, 0 ) + ' profit' ],
			];
			var note, tone;
			if ( a.profit < 0 ) {
				note = 'At these numbers the ads <strong>lose money</strong>: each customer costs ' + money( cur, cps, 0 ) + ' and you can afford ' + money( cur, be, 0 ) + '. A better lead-to-customer rate often fixes this faster than cheaper clicks.' + auditLink; tone = 'bad';
			} else {
				note = 'Profitable at this budget. *The double-budget line assumes clicks cost 15% more and convert 10% less, which is typical as you buy less relevant traffic: profit rarely doubles when spend does.'; tone = 'good';
			}
			return view( money( cur, a.profit, 0 ), 'Monthly profit after ads and management', rows, note, tone );
		},
		'bundle-price': function ( f, cur ) {
			var p = num( f, 'price' ), c = num( f, 'cost' ) || 0, s = num( f, 'ship' ) || 0, x = num( f, 'extra' ) || 0;
			var fee = ( num( f, 'fees' ) || 0 ) / 100, n = Math.round( num( f, 'size' ) ), d = ( num( f, 'disc' ) || 0 ) / 100;
			if ( ! ( p > 0 && n >= 2 ) ) { return incomplete( 'Add a unit price and a bundle of at least 2 units.' ); }
			var single = p - c - s - p * fee;
			var bp = n * p * ( 1 - d ), bfee = bp * fee, bship = s + ( n - 1 ) * x;
			var bundle = bp - n * c - bship - bfee;
			var perUnit = bundle / n;
			var dFree = 1 - ( n * single + n * c + s + ( n - 1 ) * x ) / ( n * p * ( 1 - fee ) );
			var dMax = 1 - ( n * c + s + ( n - 1 ) * x ) / ( n * p * ( 1 - fee ) );
			var rows = [
				[ 'Bundle price', money( cur, bp ) + ' (' + money( cur, bp / n ) + ' a unit)' ],
				[ 'Customer saves', money( cur, n * p - bp ) ],
				[ 'Profit before ads, one-unit order', money( cur, single ) ],
				[ 'Profit before ads, bundle order', money( cur, bundle ) ],
				[ 'Profit per unit in the bundle', money( cur, perUnit ) + ' vs ' + money( cur, single ) + ' sold singly' ],
				[ 'Discount paid for by shared fulfilment', fmt( Math.max( 0, dFree ) * 100, 1 ) + '%' ],
				[ 'Discount at which the bundle makes nothing', fmt( dMax * 100, 1 ) + '%' ]
			];
			if ( bundle > 0 ) {
				rows.push( [ 'Break-even ROAS on bundle orders', fmt( bp / bundle, 2 ) + 'x' ] );
				rows.push( [ 'Most you can pay to win a bundle order', money( cur, bundle ) ] );
			}
			var note, tone;
			if ( bundle <= 0 ) {
				note = 'At this discount the bundle <strong>loses money</strong> before any ad spend. Cut the discount or add a cheaper item to the bundle.'; tone = 'bad';
			} else if ( d > Math.max( 0, dFree ) ) {
				note = 'The bundle makes ' + money( cur, bundle ) + ' an order, more than a single order (' + money( cur, single ) + '), but less per unit. That only pays if the bundle wins customers or order value you would not otherwise get, so test it against the single offer.'; tone = '';
			} else {
				note = 'Shared delivery and handling cover this discount, so each unit in the bundle earns at least as much as a single sale. A safe offer to lead with in ads.'; tone = 'good';
			}
			return view( money( cur, bundle ), 'Profit per bundle order, before ads', rows, note, tone );
		},
		'amazon-acos': function ( f, cur ) {
			var p = num( f, 'price' ), c = num( f, 'cost' ) || 0, ref = ( num( f, 'ref' ) || 0 ) / 100, fba = num( f, 'fba' ) || 0, o = num( f, 'other' ) || 0;
			var m = ( num( f, 'margin' ) || 0 ) / 100, spend = num( f, 'spend' ), ads = num( f, 'adsales' ), tot = num( f, 'total' );
			if ( ! ( p > 0 ) ) { return incomplete( 'Add a selling price and your costs.' ); }
			var profit = p - c - p * ref - fba - o, be = profit / p, tgt = be - m;
			var rows = [
				[ 'Profit per unit before ads', money( cur, profit ) ],
				[ 'Margin before ads', fmt( be * 100, 1 ) + '%' ],
				[ 'Target ACoS (keeps ' + fmt( m * 100, 0 ) + '% margin)', tgt > 0 ? fmt( tgt * 100, 1 ) + '%' : 'not possible at this margin' ]
			];
			if ( be > 0 ) { rows.push( [ 'Break-even ROAS on Amazon', fmt( 1 / be, 2 ) + 'x' ] ); }
			var acos = NaN, tacos = NaN, net = NaN;
			if ( spend > 0 && ads > 0 ) { acos = spend / ads; rows.push( [ 'Your ACoS', fmt( acos * 100, 1 ) + '%' ] ); }
			if ( spend > 0 && tot > 0 ) {
				tacos = spend / tot; net = tot * be - spend;
				rows.push( [ 'Your TACoS', fmt( tacos * 100, 1 ) + '%' ] );
				if ( ads > 0 ) { rows.push( [ 'Share of sales credited to ads', fmt( ads / tot * 100, 0 ) + '%' ] ); }
				rows.push( [ 'Profit after ads (estimate, all sales)', money( cur, net, 0 ) + ' (' + fmt( net / tot * 100, 1 ) + '%)' ] );
			}
			var note, tone;
			if ( profit <= 0 ) {
				note = 'The product <strong>loses money before advertising</strong>. Fix price, cost or fees before running ads.'; tone = 'bad';
			} else if ( isFinite( acos ) && acos > be ) {
				note = 'Ads lose money on the sales they are credited with (ACoS above ' + fmt( be * 100, 1 ) + '%). That can be right during a launch, but only if TACoS is falling as organic sales grow. If it is not, cut bids on the search terms that spend without converting.' + auditLink; tone = 'bad';
			} else if ( isFinite( tacos ) && net < 0 ) {
				note = 'Ad-credited sales cover their cost, but ad spend is too high for the whole business to make money. Bring TACoS below your margin before ads.'; tone = 'bad';
			} else if ( isFinite( acos ) && tgt > 0 && acos > tgt ) {
				note = 'Profitable, but above your target ACoS of ' + fmt( tgt * 100, 1 ) + '%. Move budget towards exact-match terms and placements that convert best.'; tone = '';
			} else {
				note = 'Your break-even ACoS is ' + fmt( be * 100, 1 ) + '%. Bid towards a target ACoS of ' + ( tgt > 0 ? fmt( tgt * 100, 1 ) + '%' : 'below break-even' ) + ' and judge growth on TACoS.'; tone = 'good';
			}
			return view( fmt( be * 100, 1 ) + '%', 'Break-even ACoS', rows, note, tone );
		},
		'roas-lag': function ( f, cur ) {
			var t = num( f, 'target' ), r1 = num( f, 'r1' ), r7 = num( f, 'r7' ), rec = num( f, 'recent' ), spend = num( f, 'spend' );
			if ( ! ( r1 > 0 && r7 > 0 ) ) { return incomplete( 'Add the 1-day click and 7-day click ROAS for a period that ended at least 8 days ago.' ); }
			var mult = r7 / r1;
			var rows = [ [ 'Lag multiplier (7-day ÷ 1-day click)', fmt( mult, 2 ) + 'x' ] ];
			if ( t > 0 ) { rows.push( [ 'Early-read target on 1-day click', fmt( t / mult, 2 ) + 'x' ] ); }
			var proj = NaN;
			if ( rec > 0 ) {
				proj = rec * mult;
				rows.push( [ 'Expected 7-day click ROAS once late sales arrive', fmt( proj, 2 ) + 'x' ] );
				if ( spend > 0 ) { rows.push( [ 'Expected revenue from this spend', money( cur, spend * proj, 0 ) ] ); }
			}
			var note, tone;
			if ( mult < 1 ) {
				note = 'The 7-day click figure is lower than the 1-day click figure, which should not happen. Check that both cover exactly the same dates and campaigns.'; tone = 'bad';
			} else if ( ! ( rec > 0 ) || ! ( t > 0 ) ) {
				note = 'Purchases from people who clicked in the last week are still on their way, so a new ad or a budget increase looks worse at first than it will end up. In the first few days, judge it on 1-day click ROAS against the early-read target.'; tone = '';
			} else if ( proj >= t ) {
				note = 'On track. Once the late purchases come in, this should reach your target. Leave it running.'; tone = 'good';
			} else if ( proj >= t * 0.8 ) {
				note = 'Slightly under target once the lag is allowed for. Give it another two or three days before changing budget.'; tone = '';
			} else {
				note = 'Even allowing for late sales, this period is well under target. Check creative, offer and landing page before adding budget.' + auditLink; tone = 'bad';
			}
			return view( fmt( mult, 2 ) + 'x', 'Lag multiplier', rows, note, tone );
		},
		'reorder-point': function ( f, cur ) {
			var d = num( f, 'daily' ), lead = num( f, 'lead' ) || 0, safe = num( f, 'safety' ) || 0, stock = num( f, 'stock' );
			var az = num( f, 'amazon' ), cover = num( f, 'cover' ) || 0, cost = num( f, 'cost' );
			if ( ! ( d > 0 ) || ! ( lead > 0 ) ) { return incomplete( 'Add your daily sales and lead time.' ); }
			var rop = d * ( lead + safe ), safety = d * safe, qty = d * cover;
			var rows = [ [ 'Safety stock', fmt( safety, 0 ) + ' units' ] ];
			var doc = NaN, until = NaN;
			if ( stock >= 0 ) {
				doc = stock / d; until = ( stock - rop ) / d;
				rows.push( [ 'Days of cover now', fmt( doc, 0 ) + ' days' ] );
				rows.push( [ 'Reorder in', until > 0 ? 'about ' + fmt( Math.floor( until ), 0 ) + ' days' : 'now (' + fmt( rop - stock, 0 ) + ' units below the reorder point)' ] );
			}
			if ( qty > 0 ) {
				rows.push( [ 'Order size to cover ' + fmt( cover, 0 ) + ' days', fmt( qty, 0 ) + ' units' ] );
				if ( cost > 0 ) { rows.push( [ 'Cash needed for that order', money( cur, qty * cost, 0 ) ] ); }
			}
			var azDays = NaN;
			if ( az >= 0 && f.elements.amazon && String( f.elements.amazon.value ).trim() !== '' ) {
				azDays = az / d;
				rows.push( [ 'Days of supply at Amazon', fmt( azDays, 0 ) + ' days' ] );
			}
			var note, tone;
			if ( ! ( stock >= 0 ) ) {
				note = 'Add the units you have now to see when to reorder.'; tone = '';
			} else if ( stock < d * lead ) {
				note = 'You are likely to <strong>run out before a new order arrives</strong>: current stock covers ' + fmt( doc, 0 ) + ' days against a ' + fmt( lead, 0 ) + '-day lead time. Order now, consider sending part by air, and avoid pushing ads hard on this product until stock is secure.'; tone = 'bad';
			} else if ( until <= 0 ) {
				note = 'Stock is at or below the reorder point. <strong>Place the next order now</strong> so it arrives before your safety stock runs out.'; tone = 'bad';
			} else if ( until <= 14 ) {
				note = 'Reorder within about ' + fmt( Math.floor( until ), 0 ) + ' days. Get quotes and confirm production slots now.'; tone = '';
			} else {
				note = 'No order needed yet. Check again weekly: if sales speed up, the reorder date comes forward.'; tone = 'good';
			}
			if ( isFinite( azDays ) && azDays < 28 ) {
				note += ' Stock at Amazon covers under 28 days, the level below which Amazon can charge the low-inventory-level fee. Send more in from inbound or upstream stock.';
				if ( tone === 'good' ) { tone = ''; }
			}
			if ( isFinite( doc ) && doc > 180 ) {
				note += ' You hold more than six months of stock. From February 2027, Amazon\'s storage rate rises with the age of stock, so plan to sell it through.';
			}
			return view( fmt( rop, 0 ) + ' units', 'Reorder point', rows, note, tone );
		},
		'poas': function ( f, cur ) {
			var spend = num( f, 'spend' ), rev = num( f, 'revenue' ), orders = num( f, 'orders' ) || 0, cogs = ( num( f, 'cogs' ) || 0 ) / 100;
			var ship = num( f, 'ship' ) || 0, fees = ( num( f, 'fees' ) || 0 ) / 100, ret = ( num( f, 'returns' ) || 0 ) / 100, target = num( f, 'target' );
			if ( ! ( spend > 0 && rev > 0 ) ) { return incomplete(); }
			var kept = rev * ( 1 - ret ), gp = kept - kept * cogs - ship * orders - rev * fees;
			var poas = gp / spend, after = gp - spend, rate = gp / rev;
			var rows = [
				[ 'Return on ad spend (ROAS)', fmt( rev / spend, 2 ) + 'x' ],
				[ 'Gross profit before ads', money( cur, gp, 0 ) ],
				[ 'Profit after ad spend', money( cur, after, 0 ) ],
			];
			if ( orders > 0 ) { rows.push( [ 'Gross profit per order', money( cur, gp / orders ) ] ); }
			if ( rate > 0 ) {
				rows.push( [ 'Break-even ROAS (POAS 1.0)', fmt( 1 / rate, 2 ) + 'x' ] );
				if ( target > 0 ) {
					rows.push( [ 'Target ROAS for POAS ' + fmt( target, 2 ), fmt( target / rate, 2 ) + 'x' ] );
					rows.push( [ 'Most you could spend at this revenue', money( cur, gp / target, 0 ) ] );
				}
			}
			var note, tone;
			if ( gp <= 0 ) {
				note = 'These orders make <strong>no gross profit</strong> even before ads. Look at product costs, shipping, fees and discounting before spending more.' + auditLink; tone = 'bad';
			} else if ( poas < 1 ) {
				note = 'The ads cost more than the gross profit they bring in, so these orders <strong>lose money</strong>. Check which products or campaigns drag the average down before cutting everything.' + auditLink; tone = 'bad';
			} else if ( target > 0 && poas < target ) {
				note = 'Profitable, but below the POAS you want. Raising your ROAS target to ' + fmt( target / rate, 2 ) + 'x, or moving budget to higher-margin products, would close the gap.'; tone = '';
			} else {
				note = 'Healthy. Each ' + cur + '1 of ads returns ' + money( cur, poas ) + ' of gross profit. Set ROAS targets by margin band rather than one target for the whole account.'; tone = 'good';
			}
			return view( fmt( poas, 2 ), 'POAS (gross profit ÷ ad spend)', rows, note, tone );
		},
		'amazon-promo-fee': function ( f, cur ) {
			var price = num( f, 'price' ), disc = ( num( f, 'disc' ) || 0 ) / 100, units = num( f, 'units' ), cost = num( f, 'cost' ) || 0;
			var days = Math.max( 1, num( f, 'days' ) || 1 ), cfee = num( f, 'cfee' ) || 0, cpct = ( num( f, 'cpct' ) || 0 ) / 100;
			var dfee = num( f, 'dfee' ) || 0, dpct = ( num( f, 'dpct' ) || 0 ) / 100, dcap = num( f, 'dcap' ), ped = num( f, 'ped' ) || 0;
			if ( ! ( price > 0 && disc > 0 && disc < 1 && units > 0 ) ) { return incomplete( 'Add your price, discount and the units you expect to sell.' ); }
			var promo = price * ( 1 - disc ), sales = promo * units, discCost = price * disc * units;
			var dvar = sales * dpct, capped = dcap > 0 && dvar > dcap;
			if ( capped ) { dvar = dcap; }
			var opts = [
				[ 'Coupon', cfee + sales * cpct, 'coupon' ],
				[ days === 1 ? 'Deal (1 day)' : 'Deal (' + fmt( days, 0 ) + ' days)', dfee * days + dvar, 'deal' ],
				[ 'Prime Exclusive Discount', ped, 'Prime Exclusive Discount' ],
			];
			var best = opts.slice().sort( function ( a, b ) { return a[ 1 ] - b[ 1 ]; } )[ 0 ];
			var rows = [
				[ 'Promo price', money( cur, promo ) ],
				[ 'Sales at promo price', money( cur, sales, 0 ) ],
				[ 'Cost of the discount', money( cur, discCost, 0 ) ],
			];
			opts.forEach( function ( o ) {
				rows.push( [ o[ 0 ] + ' fee', money( cur, o[ 1 ], 0 ) + ' (' + money( cur, ( discCost + o[ 1 ] ) / units ) + ' per unit, discount included)' ] );
			} );
			var full = price - cost, perUnit = promo - cost - best[ 1 ] / units;
			rows.push( [ 'Profit per unit at full price', money( cur, full ) ] );
			rows.push( [ 'Profit per unit on promotion (' + best[ 2 ] + ')', money( cur, perUnit ) ] );
			if ( cpct > dpct && ! capped ) {
				var be = ( dfee * days - cfee ) / ( cpct - dpct );
				if ( be > 0 ) { rows.push( [ 'Coupon sales where the deal becomes cheaper', money( cur, be, 0 ) ] ); }
			}
			var note, tone;
			if ( perUnit <= 0 ) {
				note = 'Each promotion sale <strong>loses money</strong> after the discount and fee. Only run it on purpose, for example to get a new product seen at launch, with a set budget. Otherwise, lower the discount.'; tone = 'bad';
			} else if ( perUnit < full * 0.5 ) {
				note = 'Still profitable, but the promotion takes more than half your normal profit per unit. Make sure it brings extra sales, not just cheaper sales to people who would have bought anyway.'; tone = '';
			} else {
				note = 'The promotion keeps most of your profit per unit. The ' + best[ 2 ] + ' is the cheapest way to run it at these numbers.'; tone = 'good';
			}
			if ( capped ) { note += ' The share part of the deal fee has hit its cap.'; }
			note += ' Fees are only half the story: deals usually get more visibility, so try a higher unit count for the deal before you choose. Deals also need Amazon\'s eligibility checks. Default fees are Amazon US outside peak events (December 2026): check Seller Central for your store and dates.';
			return view( best[ 0 ], 'Cheapest promotion at these numbers', rows, note, tone );
		},
		'freight-cost': function ( f, cur ) {
			var units = num( f, 'units' ), per = num( f, 'per' ), l = num( f, 'len' ), w = num( f, 'wid' ), h = num( f, 'hei' ), kg = num( f, 'kg' );
			var value = num( f, 'value' ) || 0, duty = ( num( f, 'duty' ) || 0 ) / 100, fixed = num( f, 'fixed' ) || 0;
			var sea = num( f, 'sea' ), air = num( f, 'air' ), exp = num( f, 'exp' );
			if ( ! ( units > 0 && per > 0 && l > 0 && w > 0 && h > 0 && kg > 0 ) ) { return incomplete( 'Add the units, units per carton, carton size and carton weight.' ); }
			var cartons = Math.ceil( units / per ), cbm = cartons * l * w * h / 1000000, actual = cartons * kg;
			var airKg = cartons * Math.max( kg, l * w * h / 6000 ), expKg = cartons * Math.max( kg, l * w * h / 5000 );
			var dutyCost = units * value * duty, extra = fixed + dutyCost;
			var modes = [];
			if ( sea > 0 ) { modes.push( [ 'Sea', Math.max( cbm, 1 ) * sea ] ); }
			if ( air > 0 ) { modes.push( [ 'Air', airKg * air ] ); }
			if ( exp > 0 ) { modes.push( [ 'Express', expKg * exp ] ); }
			if ( ! modes.length ) { return incomplete( 'Add at least one freight rate: sea, air or express.' ); }
			var rows = [
				[ 'Cartons', fmt( cartons, 0 ) ],
				[ 'Total volume', fmt( cbm, 2 ) + ' m³' ],
				[ 'Actual weight', fmt( actual, 0 ) + ' kg' ],
				[ 'Air chargeable weight (÷ 6,000)', fmt( airKg, 0 ) + ' kg' ],
				[ 'Express chargeable weight (÷ 5,000)', fmt( expKg, 0 ) + ' kg' ],
				[ 'Duty on the goods', money( cur, dutyCost, 0 ) ],
			];
			modes.forEach( function ( m ) {
				rows.push( [ m[ 0 ] + ' per unit (freight ' + money( cur, m[ 1 ], 0 ) + ')', money( cur, ( m[ 1 ] + extra ) / units ) ] );
			} );
			var best = modes.slice().sort( function ( a, b ) { return a[ 1 ] - b[ 1 ]; } )[ 0 ];
			var note = 'Per-unit costs include duty and your clearance and delivery costs.';
			if ( cbm < 1 && sea > 0 ) { note += ' Sea freight is charged on at least 1 m³, so small shipments pay the minimum.'; }
			if ( airKg > actual * 1.05 ) { note += ' Your cartons are light for their size, so air is charged on volume, not weight. A smaller carton or more units per carton would cut the cost.'; }
			if ( kg > 23 ) { note += ' Cartons over about 23 kg (50 lb) need team-lift labels at Amazon, and many warehouses limit carton weight.'; }
			note += ' Example rates are illustrative: use your forwarder\'s quotes. In the UK, duty is charged on the goods plus freight, so it will be slightly higher than shown.';
			return view( best[ 0 ] + ': ' + money( cur, ( best[ 1 ] + extra ) / units ), 'Cheapest shipping cost per unit, with duty', rows, note, '' );
		},
		'landed-cost': function ( f, cur ) {
			var units = num( f, 'units' ), price = num( f, 'price' );
			var origin = num( f, 'origin' ) || 0, freight = num( f, 'freight' ) || 0, ins = ( num( f, 'ins' ) || 0 ) / 100;
			var duty = ( num( f, 'duty' ) || 0 ) / 100, cif = num( f, 'cif' ), dest = num( f, 'dest' ) || 0, vat = ( num( f, 'vat' ) || 0 ) / 100, sell = num( f, 'sell' ) || 0;
			if ( ! ( units > 0 && price > 0 ) ) { return incomplete( 'Add the number of units and the supplier price per unit.' ); }
			var goods = units * price, transport = origin + freight, insurance = ( goods + transport ) * ins;
			var onFreight = ( cif === null || isNaN( cif ) ) ? true : cif >= 1;
			var dutyBase = onFreight ? goods + transport + insurance : goods;
			var dutyCost = dutyBase * duty;
			var landed = goods + transport + insurance + dutyCost + dest, perUnit = landed / units;
			var vatBase = goods + transport + insurance + dutyCost + dest;
			var vatCost = vatBase * vat;
			var rows = [
				[ 'Goods', money( cur, goods, 0 ) ],
				[ 'Origin charges and main freight', money( cur, transport, 0 ) ],
				[ 'Insurance', money( cur, insurance, 2 ) ],
				[ 'Duty (' + ( onFreight ? 'on goods, freight and insurance' : 'on goods value' ) + ')', money( cur, dutyCost, 2 ) ],
				[ 'Destination charges', money( cur, dest, 0 ) ],
				[ 'Total landed cost', money( cur, landed, 2 ) ],
				[ 'Landed cost vs supplier price', '+' + fmt( ( perUnit / price - 1 ) * 100, 0 ) + '%' ],
			];
			if ( vat > 0 ) { rows.push( [ 'Import VAT or GST to fund', money( cur, vatCost, 2 ) ] ); }
			if ( sell > 0 ) {
				var gm = sell - perUnit;
				rows.push( [ 'Gross profit per unit before fees and ads', money( cur, gm ) ] );
				rows.push( [ 'Gross margin before fees and ads', fmt( gm / sell * 100, 1 ) + '%' ] );
			}
			var note = 'Landed cost includes freight, insurance, duty and destination charges, but not import VAT, which VAT-registered importers can usually reclaim.';
			if ( vat > 0 ) { note += ' Import VAT is worked out on the customs value plus duty and destination costs, and you need the cash until you reclaim it (or use postponed VAT accounting in the UK).'; }
			if ( onFreight ) { note += ' UK and EU customs value includes freight and insurance to the border. For US imports, set the duty option to 0.'; }
			else { note += ' US duty is generally based on the goods value, with international freight and insurance excluded if shown separately.'; }
			note += ' Check your commodity code for the right duty rate. Example figures are illustrative.';
			if ( sell > 0 && ( sell - perUnit ) / sell < 0.5 ) { note += ' Your gross margin is under 50% before marketplace fees and advertising, which leaves little room for ad costs.'; }
			return view( money( cur, perUnit ), 'Landed cost per unit', rows, note, '' );
		},
		'datalayer': function ( f, cur ) {
			var ev = str( f, 'event' ) || 'purchase', txn = str( f, 'txn' ), coupon = str( f, 'coupon' ), eid = str( f, 'eid' ) !== 'no';
			var ship = num( f, 'shipping' ), tax = num( f, 'tax' );
			var code3 = { '£': 'GBP', '$': 'USD', '€': 'EUR' }[ cur ] || 'GBP';
			var lines = String( ( f.elements.items || {} ).value || '' ).split( /\n/ );
			var items = [], bad = [], value = 0;
			lines.forEach( function ( l, i ) {
				if ( ! l.trim() ) { return; }
				var p = l.split( '|' ).map( function ( x ) { return x.trim(); } );
				var price = parseFloat( ( p[ 2 ] || '' ).replace( /[^0-9.\-]/g, '' ) ), qty = parseInt( p[ 3 ], 10 );
				if ( ! p[ 0 ] && ! p[ 1 ] ) { bad.push( i + 1 ); return; }
				if ( ! isFinite( price ) ) { bad.push( i + 1 ); return; }
				if ( ! ( qty > 0 ) ) { qty = 1; }
				var it = [];
				if ( p[ 0 ] ) { it.push( [ 'item_id', JSON.stringify( p[ 0 ] ) ] ); }
				if ( p[ 1 ] ) { it.push( [ 'item_name', JSON.stringify( p[ 1 ] ) ] ); }
				if ( p[ 5 ] ) { it.push( [ 'item_brand', JSON.stringify( p[ 5 ] ) ] ); }
				if ( p[ 4 ] ) { it.push( [ 'item_category', JSON.stringify( p[ 4 ] ) ] ); }
				it.push( [ 'price', ( Math.round( price * 100 ) / 100 ).toFixed( 2 ) ] );
				it.push( [ 'quantity', String( qty ) ] );
				items.push( it );
				value += price * qty;
			} );
			if ( ! items.length ) { return incomplete( 'Add at least one product: ID | name | price | quantity.' ); }
			value = Math.round( value * 100 ) / 100;
			var needsTxn = ev === 'purchase' || ev === 'refund';
			var top = [];
			if ( needsTxn ) { top.push( [ 'transaction_id', JSON.stringify( txn || 'ORDER_ID' ) ] ); }
			top.push( [ 'value', value.toFixed( 2 ) ] );
			if ( ev === 'purchase' ) {
				if ( isFinite( tax ) && tax > 0 ) { top.push( [ 'tax', ( Math.round( tax * 100 ) / 100 ).toFixed( 2 ) ] ); }
				if ( isFinite( ship ) && ship > 0 ) { top.push( [ 'shipping', ( Math.round( ship * 100 ) / 100 ).toFixed( 2 ) ] ); }
			}
			top.push( [ 'currency', JSON.stringify( code3 ) ] );
			if ( coupon && ( ev === 'purchase' || ev === 'begin_checkout' || ev === 'add_payment_info' ) ) { top.push( [ 'coupon', JSON.stringify( coupon ) ] ); }
			var ind = '    ', out = 'window.dataLayer = window.dataLayer || [];\ndataLayer.push({ ecommerce: null });\ndataLayer.push({\n  event: "' + ev + '",\n';
			if ( eid ) {
				out += '  event_id: ' + ( needsTxn ? JSON.stringify( ( txn || 'ORDER_ID' ) + ( ev === 'refund' ? '-refund' : '' ) ) : 'crypto.randomUUID()' ) + ',\n';
			}
			out += '  ecommerce: {\n';
			top.forEach( function ( kv ) { out += ind + kv[ 0 ] + ': ' + kv[ 1 ] + ',\n'; } );
			out += ind + 'items: [\n';
			items.forEach( function ( it, n ) {
				out += ind + '  {\n';
				it.forEach( function ( kv, k ) { out += ind + '    ' + kv[ 0 ] + ': ' + kv[ 1 ] + ( k < it.length - 1 ? ',' : '' ) + '\n'; } );
				out += ind + '  }' + ( n < items.length - 1 ? ',' : '' ) + '\n';
			} );
			out += ind + ']\n  }\n});';
			var names = { view_item: [ 'ViewContent', 'ViewContent' ], add_to_cart: [ 'AddToCart', 'AddToCart' ], begin_checkout: [ 'InitiateCheckout', 'InitiateCheckout' ], add_payment_info: [ 'AddPaymentInfo', 'AddPaymentInfo' ], purchase: [ 'Purchase', 'Purchase' ] }[ ev ];
			var rows = [ [ 'Event', ev ], [ 'Products', String( items.length ) ], [ 'Value (price × quantity)', money( cur, value ) ], [ 'Currency', code3 ] ];
			if ( names ) { rows.push( [ 'Meta and TikTok event names', names[ 0 ] + ' / ' + names[ 1 ] ] ); }
			var note = 'The first push clears the previous e-commerce data so products don\'t leak between events. Value is price × quantity without tax or shipping, as Google recommends.';
			if ( ev === 'purchase' ) { note += ' Fire it once per order: GA4 removes repeats with the same transaction ID on web streams, but other platforms may not.'; }
			if ( needsTxn && ! txn ) { note += ' <strong>Add the order ID</strong>: an empty transaction ID makes GA4 treat every purchase as the same one.'; }
			if ( eid ) { note += needsTxn ? ' The event ID uses the order ID, so the pixel and server events for this order match.' : ' The event ID is created when the event fires. Pass the same ID to your Meta and TikTok pixel and server tags.'; }
			if ( bad.length ) { note += ' Skipped line ' + bad.join( ', ' ) + ': each line needs an ID or name and a price.'; }
			note += ' Your developer should replace the example values with the real ones from the page or order.';
			var h = '<div class="xm-calc__result"><p class="xm-calc__big-label">Your data layer code</p><pre class="xm-calc__code"><code>' + esc( out ) + '</code></pre>';
			h += '<button type="button" class="xm-calc__copy" data-copy="' + esc( out ) + '">Copy code</button>';
			h += '<dl class="xm-calc__rows" style="margin-top:18px">';
			rows.forEach( function ( r ) { h += '<div><dt>' + esc( r[ 0 ] ) + '</dt><dd>' + esc( r[ 1 ] ) + '</dd></div>'; } );
			return h + '</dl><p class="xm-calc__note">' + note + '</p></div>';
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
		form.addEventListener( 'change', run );
		if ( cur ) { cur.addEventListener( 'change', run ); }
		out.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '.xm-calc__copy' );
			if ( ! b ) { return; }
			var text = b.getAttribute( 'data-copy' );
			var label = b.getAttribute( 'data-label' ) || b.textContent;
			b.setAttribute( 'data-label', label );
			( navigator.clipboard ? navigator.clipboard.writeText( text ) : Promise.reject() ).then( function () { b.textContent = 'Copied'; }, function () { b.textContent = 'Select and copy the text above'; } );
			setTimeout( function () { b.textContent = label; }, 2000 );
		} );
		run();
	}
	function boot() { document.querySelectorAll( '.xm-calc[data-tool]' ).forEach( init ); }
	if ( document.readyState === 'loading' ) { document.addEventListener( 'DOMContentLoaded', boot ); } else { boot(); }
} )();
