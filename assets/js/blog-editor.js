( function ( blocks, element, ServerSideRender, blockEditor, components ) {
	var el = element.createElement;

	function preview( name, controls ) {
		return function ( props ) {
			var blockProps = blockEditor.useBlockProps();
			return el(
				'div',
				blockProps,
				controls ? el( blockEditor.InspectorControls, null, controls( props ) ) : null,
				el( ServerSideRender, { block: name, attributes: props.attributes } )
			);
		};
	}

	function number( props, key, label, min, max ) {
		return el( components.RangeControl, {
			label: label,
			value: props.attributes[ key ],
			min: min,
			max: max,
			onChange: function ( v ) {
				var next = {};
				next[ key ] = v;
				props.setAttributes( next );
			}
		} );
	}

	blocks.registerBlockType( 'xpertmark/blog-nav', {
		apiVersion: 3,
		title: 'Blog category bar',
		category: 'theme',
		icon: 'tag',
		description: 'Links to every blog category that has articles.',
		edit: preview( 'xpertmark/blog-nav' ),
		save: function () { return null; }
	} );

	blocks.registerBlockType( 'xpertmark/blog-featured', {
		apiVersion: 3,
		title: 'Blog featured and most popular',
		category: 'theme',
		icon: 'star-filled',
		description: 'Newest article as a large card, beside a Most popular list. Make a post sticky to add it to Most popular.',
		attributes: { popular: { type: 'number', default: 4 } },
		edit: preview( 'xpertmark/blog-featured', function ( props ) {
			return el( components.PanelBody, { title: 'Most popular' }, number( props, 'popular', 'Articles in the list', 2, 6 ) );
		} ),
		save: function () { return null; }
	} );

	blocks.registerBlockType( 'xpertmark/blog-sections', {
		apiVersion: 3,
		title: 'Blog category sections',
		category: 'theme',
		icon: 'grid-view',
		description: 'A row of article cards for each category, largest category first.',
		attributes: {
			categories: { type: 'number', default: 6 },
			perCategory: { type: 'number', default: 4 }
		},
		edit: preview( 'xpertmark/blog-sections', function ( props ) {
			return el(
				components.PanelBody,
				{ title: 'Sections' },
				number( props, 'categories', 'Number of categories', 1, 12 ),
				number( props, 'perCategory', 'Articles per category', 2, 8 )
			);
		} ),
		save: function () { return null; }
	} );

	blocks.registerBlockType( 'xpertmark/post-card', {
		apiVersion: 3,
		title: 'Article card',
		category: 'theme',
		icon: 'id-alt',
		description: 'Image, category, title, takeaway and meta line. Use inside a Query Loop.',
		usesContext: [ 'postId', 'postType' ],
		edit: function () {
			var blockProps = blockEditor.useBlockProps( { className: 'xm-pc-placeholder' } );
			return el( 'div', blockProps, 'Article card: image, category, title, takeaway, author, read time, date' );
		},
		save: function () { return null; }
	} );
} )( window.wp.blocks, window.wp.element, window.wp.serverSideRender, window.wp.blockEditor, window.wp.components );
