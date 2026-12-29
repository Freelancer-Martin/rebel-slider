/**
 * The "Rebel Slider" block: choose a slider and see it in the editor.
 */
( function ( blocks, blockEditor, components, element, i18n ) {
	var el   = element.createElement;
	var __   = i18n.__;
	var data = window.rebelSliderBlock || { sliders: [], transitions: [], newUrl: '', previewUrl: '' };

	function findSlider( id ) {
		return data.sliders.filter( function ( slider ) {
			return slider.id === id;
		} )[ 0 ];
	}

	function Preview( props ) {
		var state    = element.useState( { status: 'loading', html: '' } );
		var preview  = state[ 0 ];
		var setState = state[ 1 ];

		element.useEffect( function () {
			var active = true;
			var url    = data.previewUrl + '&slider=' + props.sliderId + '&transition=' + encodeURIComponent( props.transition );

			setState( { status: 'loading', html: '' } );
			window.fetch( url, { credentials: 'same-origin' } )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( response ) {
					if ( active ) {
						setState( response.success
							? { status: response.data.html ? 'ready' : 'empty', html: response.data.html }
							: { status: 'failed', html: '' } );
					}
				} )
				.catch( function () {
					if ( active ) {
						setState( { status: 'failed', html: '' } );
					}
				} );

			return function () {
				active = false;
			};
		}, [ props.sliderId, props.transition ] );

		if ( 'ready' === preview.status ) {
			// Clicks go to the block, so that it can be selected.
			return el( 'iframe', {
				title: __( 'Slider preview', 'rebel-slider' ),
				srcDoc: preview.html,
				tabIndex: -1,
				onLoad: function ( event ) {
					// Use the font of the page, as on the site.
					var frame = event.target;
					frame.contentDocument.body.style.fontFamily = frame.ownerDocument.defaultView.getComputedStyle( frame.parentNode ).fontFamily;
				},
				style: { display: 'block', width: '100%', height: 'auto', aspectRatio: '13 / 6', border: 0, pointerEvents: 'none' }
			} );
		}
		if ( 'loading' === preview.status ) {
			return el( components.Placeholder, { icon: 'slides', label: __( 'Loading slider…', 'rebel-slider' ) }, el( components.Spinner ) );
		}
		return el( components.Placeholder, {
			icon: 'slides',
			label: 'empty' === preview.status
				? __( 'This slider has no images yet.', 'rebel-slider' )
				: __( 'Preview could not be loaded.', 'rebel-slider' )
		} );
	}

	blocks.registerBlockType( 'rebel-slider/slider', {
		apiVersion: 3,
		title: __( 'Rebel Slider', 'rebel-slider' ),
		description: __( 'Show one of your sliders.', 'rebel-slider' ),
		icon: 'slides',
		category: 'media',
		keywords: [ __( 'slider', 'rebel-slider' ), __( 'slideshow', 'rebel-slider' ), __( 'carousel', 'rebel-slider' ) ],
		supports: { align: [ 'wide', 'full' ], html: false },
		attributes: {
			sliderId: { type: 'integer', default: 0 },
			transition: { type: 'string', default: '' }
		},

		edit: function ( props ) {
			var id         = props.attributes.sliderId;
			var transition = props.attributes.transition;
			var slider     = findSlider( id );
			var blockProps = blockEditor.useBlockProps();

			var options = [ { label: __( 'Select a slider', 'rebel-slider' ), value: 0 } ].concat(
				data.sliders.map( function ( item ) {
					return { label: item.public ? item.title : item.title + ' (' + __( 'not published', 'rebel-slider' ) + ')', value: item.id };
				} )
			);
			if ( id && ! slider ) {
				options.push( { label: '#' + id, value: id } );
			}

			function link( url, text ) {
				return url ? el( 'p', {}, el( 'a', { href: url, target: '_blank', rel: 'noopener noreferrer' }, text ) ) : null;
			}

			var picker = el( components.SelectControl, {
				label: __( 'Slider', 'rebel-slider' ),
				value: id,
				options: options,
				onChange: function ( value ) {
					props.setAttributes( { sliderId: parseInt( value, 10 ) || 0 } );
				},
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: true
			} );

			return el(
				'div',
				blockProps,
				el(
					blockEditor.InspectorControls,
					{},
					el(
						components.PanelBody,
						{ title: __( 'Slider', 'rebel-slider' ) },
						slider && ! slider.public
							? el(
								'div',
								{ style: { marginBottom: '16px' } },
								el( components.Notice, { status: 'warning', isDismissible: false }, __( 'This slider is not published, so visitors do not see it.', 'rebel-slider' ) )
							)
							: null,
						picker,
						el( 'div', { style: { height: '16px' } } ),
						el( components.SelectControl, {
							label: __( 'Transition', 'rebel-slider' ),
							help: __( 'Replaces the transitions of all slides, for this block only.', 'rebel-slider' ),
							value: transition,
							options: [ { label: __( 'As set in the slider', 'rebel-slider' ), value: '' } ].concat( data.transitions ),
							onChange: function ( value ) {
								props.setAttributes( { transition: value } );
							},
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true
						} ),
						slider ? link( slider.edit, __( 'Edit this slider', 'rebel-slider' ) ) : null
					)
				),
				id
					? el( Preview, { sliderId: id, transition: transition } )
					: el(
						components.Placeholder,
						{
							icon: 'slides',
							label: __( 'Rebel Slider', 'rebel-slider' ),
							instructions: data.sliders.length
								? __( 'Choose which slider to show.', 'rebel-slider' )
								: __( 'You have no sliders yet.', 'rebel-slider' )
						},
						data.sliders.length ? picker : link( data.newUrl, __( 'Create a slider', 'rebel-slider' ) )
					)
			);
		},

		save: function () {
			return null;
		}
	} );
} )( wp.blocks, wp.blockEditor, wp.components, wp.element, wp.i18n );
