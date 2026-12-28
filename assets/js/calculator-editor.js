( function ( blocks, element, ServerSideRender, blockEditor, components ) {
	var el = element.createElement;
	blocks.registerBlockType( 'xpertmark/calculator', {
		apiVersion: 3,
		title: 'Free tool calculator',
		category: 'widgets',
		icon: 'calculator',
		description: 'XpertMark calculators: break-even ROAS, ad budget, max CPC, A/B test, UTM builder, app CAC, network quality, creative testing.',
		attributes: { tool: { type: 'string', default: 'break-even-roas' } },
		edit: function ( props ) {
			return el( 'div', blockEditor.useBlockProps(),
				el( blockEditor.InspectorControls, null,
					el( components.PanelBody, { title: 'Calculator' },
						el( components.SelectControl, {
							label: 'Which tool',
							value: props.attributes.tool,
							options: [
								{ label: 'Break-even ROAS', value: 'break-even-roas' },
								{ label: 'Ad budget', value: 'ad-budget' },
								{ label: 'Max CPC and target CPA', value: 'max-cpc' },
								{ label: 'A/B test significance', value: 'ab-test' },
								{ label: 'UTM builder', value: 'utm-builder' },
								{ label: 'App CAC and payback', value: 'app-cac' },
								{ label: 'Ad network quality', value: 'network-quality' },
								{ label: 'Creative testing budget', value: 'creative-test' },
								{ label: 'Google Ads ROI', value: 'ads-roi' },
								{ label: 'POAS', value: 'poas' },
								{ label: 'Amazon promotion fees', value: 'amazon-promo-fee' },
								{ label: 'Shipping cost per unit', value: 'freight-cost' },
								{ label: 'Landed cost', value: 'landed-cost' },
								{ label: 'GA4 data layer generator', value: 'datalayer' },
								{ label: 'Bundle pricing', value: 'bundle-price' },
								{ label: 'Amazon ACoS and TACoS', value: 'amazon-acos' },
								{ label: 'Meta ROAS lag', value: 'roas-lag' },
								{ label: 'Reorder point', value: 'reorder-point' }
							],
							onChange: function ( v ) { props.setAttributes( { tool: v } ); }
						} ) ) ),
				el( ServerSideRender, { block: 'xpertmark/calculator', attributes: { tool: props.attributes.tool } } ) );
		},
		save: function () { return null; }
	} );
} )( window.wp.blocks, window.wp.element, window.wp.serverSideRender, window.wp.blockEditor, window.wp.components );
