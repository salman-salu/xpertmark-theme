/* XpertMark: reading progress bar and copy-link button on blog posts. */
( function () {
	var bar = document.querySelector( '.xm-progress' );
	var article = document.querySelector( '.xm-prose' );
	if ( bar && article ) {
		var ticking = false;
		var update = function () {
			var rect = article.getBoundingClientRect();
			var total = rect.height - window.innerHeight;
			var done = total > 0 ? -rect.top / total : 1;
			bar.style.transform = 'scaleX(' + Math.min( 1, Math.max( 0, done ) ) + ')';
			ticking = false;
		};
		var onScroll = function () {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( update );
			}
		};
		window.addEventListener( 'scroll', onScroll, { passive: true } );
		window.addEventListener( 'resize', onScroll );
		update();
	}

	Array.prototype.forEach.call( document.querySelectorAll( '[data-xm-copy]' ), function ( btn ) {
		btn.addEventListener( 'click', function () {
			var url = btn.getAttribute( 'data-xm-copy' );
			var done = function () {
				btn.classList.add( 'is-copied' );
				btn.setAttribute( 'aria-label', 'Link copied' );
				btn.setAttribute( 'title', 'Link copied' );
				window.setTimeout( function () {
					btn.classList.remove( 'is-copied' );
					btn.setAttribute( 'aria-label', 'Copy link' );
					btn.setAttribute( 'title', 'Copy link' );
				}, 2000 );
			};
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( url ).then( done, function () {} );
			}
		} );
	} );
} )();
