( function ( blocks, element, blockEditor ) {
	var el = element.createElement;
	blocks.registerBlockType( 'xpertmark/booking', {
		apiVersion: 3,
		title: 'Booking calendar (Cal.com)',
		category: 'widgets',
		icon: 'calendar-alt',
		description: 'Inline Cal.com calendar for the free ad account audit.',
		supports: { html: false },
		edit: function () {
			return el(
				'div',
				blockEditor.useBlockProps( { className: 'xm-booking__frame' } ),
				el( 'p', { className: 'xm-booking__loading' }, 'Cal.com booking calendar. It shows on the live page.' )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor );
