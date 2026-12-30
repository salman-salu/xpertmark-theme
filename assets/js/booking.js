/* XpertMark free audit booking: inline Cal.com calendar (1.0.90). */
( function () {
	var frame = document.getElementById( 'xm-cal-inline' );
	if ( ! frame ) {
		return;
	}
	var ns = 'xm-audit';

	/* Cal.com embed loader (from Cal.com's embed snippet). */
	( function ( C, A, L ) {
		var p = function ( a, ar ) {
			a.q.push( ar );
		};
		var d = C.document;
		C.Cal = C.Cal || function () {
			var cal = C.Cal;
			var ar = arguments;
			if ( ! cal.loaded ) {
				cal.ns = {};
				cal.q = cal.q || [];
				d.head.appendChild( d.createElement( 'script' ) ).src = A;
				cal.loaded = true;
			}
			if ( ar[ 0 ] === L ) {
				var api = function () {
					p( api, arguments );
				};
				var namespace = ar[ 1 ];
				api.q = api.q || [];
				if ( typeof namespace === 'string' ) {
					cal.ns[ namespace ] = cal.ns[ namespace ] || api;
					p( cal.ns[ namespace ], ar );
					p( cal, [ 'initNamespace', namespace ] );
				} else {
					p( cal, ar );
				}
				return;
			}
			p( cal, ar );
		};
	} )( window, 'https://app.cal.com/embed/embed.js', 'init' );

	window.Cal( 'init', ns, { origin: 'https://app.cal.com' } );
	window.Cal.ns[ ns ]( 'inline', {
		elementOrSelector: frame,
		calLink: frame.getAttribute( 'data-cal-link' ),
		config: { layout: 'month_view', theme: 'light' }
	} );
	window.Cal.ns[ ns ]( 'ui', {
		theme: 'light',
		layout: 'month_view',
		hideEventTypeDetails: false,
		cssVarsPerTheme: { light: { 'cal-brand': '#0E0F0C' } }
	} );
	window.Cal.ns[ ns ]( 'on', {
		action: 'linkReady',
		callback: function () {
			frame.classList.add( 'is-ready' );
		}
	} );
} )();
