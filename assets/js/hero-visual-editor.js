( function ( blocks, element, ServerSideRender, blockEditor, components ) {
	var el = element.createElement;
	blocks.registerBlockType( 'xpertmark/hero-visual', {
		apiVersion: 3,
		title: 'Animated hero visual',
		category: 'media',
		icon: 'chart-area',
		description: 'XpertMark animated graphic for landing page heroes.',
		attributes: { variant: { type: 'string', default: 'audit' } },
		edit: function ( props ) {
			var blockProps = blockEditor.useBlockProps();
			return el(
				'div',
				blockProps,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: 'Visual' },
						el( components.SelectControl, {
							label: 'Which animation',
							value: props.attributes.variant,
							options: [
								{ label: 'Free audit scan', value: 'audit' },
								{ label: 'Google Ads ROAS', value: 'google' },
								{ label: 'Meta creative testing', value: 'meta' },
								{ label: 'London map', value: 'london' }
							],
							onChange: function ( v ) { props.setAttributes( { variant: v } ); }
						} )
					)
				),
				el( ServerSideRender, { block: 'xpertmark/hero-visual', attributes: { variant: props.attributes.variant } } )
			);
		},
		save: function () { return null; }
	} );
} )( window.wp.blocks, window.wp.element, window.wp.serverSideRender, window.wp.blockEditor, window.wp.components );
