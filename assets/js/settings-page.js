( () => {
	'use strict';

	const {
		createElement: h,
		Fragment,
		useEffect,
		useMemo,
		useRef,
		useState,
	} = window.wp.element;
	const {
		Button,
		Card,
		CardBody,
		CardHeader,
		ComboboxControl,
		Flex,
		Notice,
		Panel,
		PanelBody,
		PanelRow,
		SelectControl,
		Snackbar,
		Spinner,
		TextControl,
		TextareaControl,
		Tooltip,
		ToggleControl,
		__experimentalGrid: Grid,
	} = window.wp.components;
	const { useViewportMatch } = window.wp.compose;
	const { __, sprintf } = window.wp.i18n;
	const apiFetch = window.wp.apiFetch;
	const runtime = window.blocksSettingsPage || {};
	const schema = Array.isArray( runtime.schema ) ? runtime.schema : [];

	const requirementCopy = {
		woo: {
			label: __( 'WooCommerce', 'blocks' ),
			message: __(
				'WooCommerce must be active before this setting can run.',
				'blocks'
			),
		},
		wcs: {
			label: __( 'WooCommerce Subscriptions', 'blocks' ),
			message: __(
				'WooCommerce and WooCommerce Subscriptions must be active before this setting can run.',
				'blocks'
			),
		},
	};

	function cleanText( value ) {
		return String( value || '' )
			.replace( /\s+—\s+/g, ': ' )
			.trim();
	}

	function descriptionParts( description ) {
		const source = cleanText( description );
		const pattern =
			/(Does|Fires on|Side effects|Requires|Why|Default|Escape hatch):\s*/g;
		const matches = Array.from( source.matchAll( pattern ) );

		if ( 0 === matches.length ) {
			return { summary: source, details: [] };
		}

		const details = [];
		let summary = '';

		matches.forEach( ( match, index ) => {
			const label = match[ 1 ];
			const start = match.index + match[ 0 ].length;
			const end =
				index + 1 < matches.length
					? matches[ index + 1 ].index
					: source.length;
			const text = source.slice( start, end ).trim();

			if ( 'Does' === label ) {
				summary = text;
			} else if ( text ) {
				details.push( { label, text } );
			}
		} );

		return { summary: summary || source, details };
	}

	function initialValues() {
		return Object.fromEntries(
			schema.flatMap( ( tab ) =>
				tab.sections.flatMap( ( section ) =>
					section.fields.flatMap( ( field ) =>
						field.settings.map( ( setting ) => [
							setting.name,
							setting.value,
						] )
					)
				)
			)
		);
	}

	function initialImages() {
		return Object.fromEntries(
			schema.flatMap( ( tab ) =>
				tab.sections.flatMap( ( section ) =>
					section.fields
						.filter( ( field ) => 'image' === field.type )
						.map( ( field ) => [
							field.settings[ 0 ].name,
							field.imageUrl || '',
						] )
				)
			)
		);
	}

	function LayoutGrid( {
		children,
		className = '',
		templateColumns,
		gap = 0,
		alignment = 'topLeft',
	} ) {
		if ( Grid ) {
			return h(
				Grid,
				{ className, templateColumns, gap, alignment },
				children
			);
		}

		return h(
			'div',
			{
				className: `${ className } blocks-settings__grid-fallback`,
				style: {
					display: 'grid',
					gridTemplateColumns: templateColumns,
					gap: `${ Number( gap ) * 4 }px`,
					alignItems: 'topLeft' === alignment ? 'start' : alignment,
				},
			},
			children
		);
	}

	function Badge( { children, kind = 'neutral' } ) {
		return h(
			'span',
			{
				className: `blocks-settings__badge blocks-settings__badge--${ kind }`,
			},
			children
		);
	}

	function ProductControl( {
		disabled,
		field,
		help,
		onChange,
		onError,
		value,
	} ) {
		const selected =
			field.productLabel && value
				? [ { label: field.productLabel, value } ]
				: [];
		const [ options, setOptions ] = useState( selected );
		const [ query, setQuery ] = useState( '' );
		const [ loading, setLoading ] = useState( false );

		useEffect( () => {
			const search = query.trim();
			if ( disabled || search.length < 2 ) {
				return undefined;
			}

			const timer = window.setTimeout( async () => {
				setLoading( true );
				try {
					const products = await apiFetch( {
						path: `/wc/v3/products?search=${ encodeURIComponent( search ) }&status=publish&per_page=50`,
					} );
					const next = Array.isArray( products )
						? products.map( ( product ) => ( {
								value: String( product.id ),
								label:
									Array.isArray( product.variations ) &&
									product.variations.length
										? sprintf(
												/* translators: 1: product name, 2: number of variations. */
												__(
													'%1$s (%2$d variations)',
													'blocks'
												),
												product.name,
												product.variations.length
											)
										: product.name,
							} ) )
						: [];
					setOptions( next );
				} catch {
					onError(
						__(
							'Products could not be loaded. Check your connection and try again.',
							'blocks'
						)
					);
				} finally {
					setLoading( false );
				}
			}, 300 );

			return () => window.clearTimeout( timer );
		}, [ disabled, query ] );

		return h(
			Fragment,
			null,
			h( 'input', {
				type: 'hidden',
				name: field.settings[ 0 ].name,
				value,
			} ),
			h( ComboboxControl, {
				label: field.label,
				hideLabelFromVision: true,
				value,
				options,
				disabled,
				help,
				onChange,
				onFilterValueChange: setQuery,
			} ),
			loading
				? h(
						'span',
						{
							className: 'blocks-settings__inline-spinner',
							'aria-live': 'polite',
						},
						h( Spinner, null ),
						__( 'Searching products…', 'blocks' )
					)
				: null
		);
	}

	function SettingsApp() {
		const currentTab =
			schema.find( ( tab ) => tab.slug === runtime.currentTab ) ||
			schema[ 0 ];
		const isMobile = useViewportMatch( 'medium', '<' );
		const hasSidebar = useViewportMatch( 'large', '>=' );
		const hasWideSidebar = useViewportMatch( 'xlarge', '>=' );
		const originalValues = useRef( initialValues() );
		const [ values, setValues ] = useState( originalValues.current );
		const [ imageUrls, setImageUrls ] = useState( initialImages );
		const [ secretModes, setSecretModes ] = useState( {} );
		const [ saving, setSaving ] = useState( false );
		const [ saveConfirmation, setSaveConfirmation ] = useState(
			Boolean( runtime.saved ) &&
				! document.querySelector( '.notice-success' )
		);
		const [ snackbar, setSnackbar ] = useState( '' );
		const submitting = useRef( false );
		const dirty = useMemo( () => {
			const changedValue = Object.entries( values ).some(
				( [ name, value ] ) =>
					! Object.is( originalValues.current[ name ], value )
			);
			const removedSecret = Object.values( secretModes ).some(
				( mode ) => 'remove' === mode
			);

			return changedValue || removedSecret;
		}, [ secretModes, values ] );

		useEffect( () => {
			const warnBeforeUnload = ( event ) => {
				if ( ! dirty || submitting.current ) {
					return;
				}

				event.preventDefault();
				event.returnValue = '';
			};

			window.addEventListener( 'beforeunload', warnBeforeUnload );
			return () =>
				window.removeEventListener( 'beforeunload', warnBeforeUnload );
		}, [ dirty ] );

		const updateValue = ( optionName, value ) => {
			setValues( ( previous ) => {
				if ( Object.is( previous[ optionName ], value ) ) {
					return previous;
				}

				return { ...previous, [ optionName ]: value };
			} );
		};

		const showMessage = ( message ) => {
			setSnackbar( '' );
			window.setTimeout( () => setSnackbar( message ), 0 );
		};

		const copyText = async ( value ) => {
			try {
				if (
					! navigator.clipboard ||
					! navigator.clipboard.writeText
				) {
					throw new Error( 'Clipboard API unavailable.' );
				}

				await navigator.clipboard.writeText( value );
				showMessage(
					sprintf(
						/* translators: %s: the text that was copied. */
						__( '%s copied.', 'blocks' ),
						value
					)
				);
			} catch {
				const helper = document.createElement( 'textarea' );
				helper.value = value;
				helper.setAttribute( 'readonly', '' );
				helper.style.position = 'fixed';
				helper.style.opacity = '0';
				document.body.appendChild( helper );
				helper.select();
				const copied = document.execCommand( 'copy' );
				helper.remove();
				showMessage(
					copied
						? sprintf(
								/* translators: %s: the text that was copied. */
								__( '%s copied.', 'blocks' ),
								value
							)
						: __(
								'Clipboard access is unavailable in this browser.',
								'blocks'
							)
				);
			}
		};

		const CopyIcon = () =>
			h(
				'svg',
				{
					xmlns: 'http://www.w3.org/2000/svg',
					'aria-hidden': true,
					focusable: false,
					width: 14,
					height: 14,
					viewBox: '0 0 24 24',
					fill: '#9ca3af',
					style: { fill: '#9ca3af' },
				},
				h( 'path', {
					d: 'M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z',
				} )
			);

		const renderVariable = ( field ) => {
			const token = field.settings.find(
				( setting ) => setting.publicToken
			)?.publicToken;
			if ( ! token ) {
				return null;
			}

			return h(
				'span',
				{ className: 'blocks-settings__variable' },
				h( 'code', null, token ),
				h(
					Tooltip,
					{ text: __( 'Copy variable', 'blocks' ), placement: 'top' },
					h(
						Button,
						{
							className: 'blocks-settings__variable-copy',
							size: 'compact',
							onClick: () => copyText( token ),
							'aria-label': sprintf(
								/* translators: %s: variable token. */
								__( 'Copy %s', 'blocks' ),
								token
							),
						},
						h( CopyIcon )
					)
				)
			);
		};

		const renderHelp = ( field ) => {
			const parts = descriptionParts( field.description );

			return h(
				'span',
				null,
				h( 'span', null, parts.summary ),
				renderVariable( field )
			);
		};

		const selectImage = ( field ) => {
			if ( ! window.wp.media ) {
				showMessage(
					__(
						'The WordPress Media Library is unavailable.',
						'blocks'
					)
				);
				return;
			}

			const setting = field.settings[ 0 ];
			const frame = window.wp.media( {
				title: __( 'Select image', 'blocks' ),
				button: { text: __( 'Use this image', 'blocks' ) },
				multiple: false,
			} );

			frame.on( 'select', () => {
				const attachment = frame
					.state()
					.get( 'selection' )
					.first()
					.toJSON();
				const url =
					attachment.sizes?.medium?.url || attachment.url || '';
				updateValue( setting.name, Number( attachment.id ) );
				setImageUrls( ( previous ) => ( {
					...previous,
					[ setting.name ]: url,
				} ) );
			} );
			frame.open();
		};

		const renderImage = ( field, disabled ) => {
			const setting = field.settings[ 0 ];
			const imageUrl = imageUrls[ setting.name ];

			return h(
				'div',
				null,
				h( 'input', {
					type: 'hidden',
					name: setting.name,
					value: values[ setting.name ] || 0,
				} ),
				h(
					'div',
					{ className: 'blocks-settings__control-row' },
					imageUrl
						? h( 'img', {
								className: 'blocks-settings__image-preview',
								src: imageUrl,
								alt: '',
							} )
						: h(
								'div',
								{
									className:
										'blocks-settings__image-placeholder',
									'aria-label': __(
										'No image selected',
										'blocks'
									),
								},
								h( 'span', {
									className:
										'dashicons dashicons-format-image',
									'aria-hidden': true,
								} )
							),
					h(
						Button,
						{
							variant: 'secondary',
							disabled,
							onClick: () => selectImage( field ),
						},
						__( 'Select image', 'blocks' )
					),
					imageUrl
						? h(
								Button,
								{
									variant: 'link',
									isDestructive: true,
									disabled,
									onClick: () => {
										updateValue( setting.name, 0 );
										setImageUrls( ( previous ) => ( {
											...previous,
											[ setting.name ]: '',
										} ) );
									},
								},
								__( 'Remove', 'blocks' )
							)
						: null
				),
				h(
					'p',
					{ className: 'components-base-control__help' },
					renderHelp( field )
				)
			);
		};

		const updateSecretMode = ( name, mode ) => {
			setSecretModes( ( previous ) => ( {
				...previous,
				[ name ]: mode,
			} ) );
		};

		const renderSecret = ( field, disabled ) => {
			const setting = field.settings[ 0 ];
			const mode =
				secretModes[ setting.name ] ||
				( setting.hasValue ? 'saved' : 'empty' );
			const inputDisabled =
				disabled || 'saved' === mode || 'remove' === mode;
			let status = setting.hasValue
				? __( 'Saved and encrypted', 'blocks' )
				: __( 'Not configured', 'blocks' );
			let badgeKind = setting.hasValue ? 'ready' : 'neutral';
			if ( 'remove' === mode ) {
				status = __(
					'Will be removed when changes are saved',
					'blocks'
				);
				badgeKind = 'warning';
			} else if ( 'replace' === mode ) {
				status = __(
					'Enter a replacement, then save changes',
					'blocks'
				);
			}

			return h(
				'div',
				null,
				h( 'input', {
					type: 'hidden',
					name: `${ setting.name }_clear`,
					value: 'remove' === mode ? '1' : '0',
				} ),
				h(
					'div',
					{ className: 'blocks-settings__control-row' },
					h( TextControl, {
						label: field.label,
						hideLabelFromVision: true,
						type: 'password',
						name: setting.name,
						value: values[ setting.name ] || '',
						placeholder: setting.hasValue
							? __( 'Encrypted secret saved', 'blocks' )
							: __( 'Enter API secret', 'blocks' ),
						disabled: inputDisabled,
						autoComplete: 'new-password',
						onChange: ( next ) => updateValue( setting.name, next ),
					} ),
					h( Badge, { kind: badgeKind }, status ),
					setting.hasValue && 'remove' !== mode
						? h(
								Button,
								{
									variant: 'secondary',
									disabled,
									onClick: () => {
										updateValue( setting.name, '' );
										updateSecretMode(
											setting.name,
											'replace'
										);
									},
								},
								__( 'Replace', 'blocks' )
							)
						: null,
					setting.hasValue
						? h(
								Button,
								{
									variant: 'link',
									isDestructive: 'remove' !== mode,
									disabled,
									onClick: () => {
										updateValue( setting.name, '' );
										updateSecretMode(
											setting.name,
											'remove' === mode
												? 'saved'
												: 'remove'
										);
									},
								},
								'remove' === mode
									? __( 'Undo remove', 'blocks' )
									: __( 'Remove', 'blocks' )
							)
						: null
				),
				h(
					'p',
					{ className: 'components-base-control__help' },
					renderHelp( field )
				)
			);
		};

		const renderSupportHours = ( field, disabled ) => {
			const start = field.settings[ 0 ];
			const end = field.settings[ 1 ];

			return h(
				'div',
				null,
				h(
					LayoutGrid,
					{
						className: 'blocks-settings__hours',
						templateColumns: isMobile
							? 'minmax(0, 1fr)'
							: '120px auto 120px',
						gap: 2.5,
						alignment: 'end',
					},
					h( TextControl, {
						label: __( 'Start hour', 'blocks' ),
						type: 'number',
						name: start.name,
						min: 0,
						max: 23,
						value: values[ start.name ],
						disabled,
						onChange: ( next ) =>
							updateValue( start.name, Number( next ) ),
					} ),
					h( 'span', null, __( 'to', 'blocks' ) ),
					h( TextControl, {
						label: __( 'End hour', 'blocks' ),
						type: 'number',
						name: end.name,
						min: 0,
						max: 23,
						value: values[ end.name ],
						disabled,
						onChange: ( next ) =>
							updateValue( end.name, Number( next ) ),
					} )
				),
				h(
					'p',
					{ className: 'components-base-control__help' },
					__(
						'Hours 0 to 23. Set both to 0 for closed days.',
						'blocks'
					)
				)
			);
		};

		const renderControl = ( field, disabled ) => {
			const setting = field.settings[ 0 ];
			const value = values[ setting.name ];
			const common = {
				label: field.label,
				hideLabelFromVision: true,
				disabled,
				help: renderHelp( field ),
			};

			switch ( field.type ) {
				case 'checkbox':
					return h(
						Fragment,
						null,
						h( 'input', {
							type: 'hidden',
							name: setting.name,
							value: value ? '1' : '0',
						} ),
						h( ToggleControl, {
							label: value
								? __( 'Enabled', 'blocks' )
								: __( 'Disabled', 'blocks' ),
							checked: Boolean( value ),
							disabled,
							help: renderHelp( field ),
							onChange: ( next ) =>
								updateValue( setting.name, next ),
						} )
					);
				case 'text':
					return h( TextControl, {
						...common,
						type: field.renderArgs.type || 'text',
						name: setting.name,
						value: value || '',
						placeholder: field.renderArgs.placeholder || '',
						onChange: ( next ) => updateValue( setting.name, next ),
					} );
				case 'textarea':
					return h( TextareaControl, {
						...common,
						name: setting.name,
						value: value || '',
						onChange: ( next ) => updateValue( setting.name, next ),
					} );
				case 'number':
					return h( TextControl, {
						...common,
						type: 'number',
						name: setting.name,
						min: field.renderArgs.min,
						max: field.renderArgs.max,
						step: field.renderArgs.step || 1,
						value,
						onChange: ( next ) =>
							updateValue( setting.name, Number( next ) ),
					} );
				case 'select':
					return h( SelectControl, {
						...common,
						name: setting.name,
						value: String( value || '' ),
						options: Object.entries(
							field.renderArgs.options || {}
						).map( ( [ optionValue, label ] ) => ( {
							value: optionValue,
							label,
						} ) ),
						onChange: ( next ) => updateValue( setting.name, next ),
					} );
				case 'image':
					return renderImage( field, disabled );
				case 'secret':
					return renderSecret( field, disabled );
				case 'support-hours':
					return renderSupportHours( field, disabled );
				case 'product':
					return h( ProductControl, {
						disabled,
						field,
						help: renderHelp( field ),
						onChange: ( next ) =>
							updateValue( setting.name, Number( next || 0 ) ),
						onError: showMessage,
						value: String( value || '' ),
					} );
				default:
					return null;
			}
		};

		const renderDetails = ( field ) => {
			const parts = descriptionParts( field.description );
			if ( 0 === parts.details.length && ! field.docUrl ) {
				return null;
			}

			return h(
				'details',
				{ className: 'blocks-settings__details' },
				h( 'summary', null, __( 'Implementation details', 'blocks' ) ),
				parts.details.map( ( detail ) =>
					h(
						'p',
						{ key: detail.label },
						h( 'strong', null, `${ detail.label }: ` ),
						detail.text
					)
				),
				field.docUrl
					? h(
							'p',
							null,
							h(
								'a',
								{
									href: field.docUrl,
									target: '_blank',
									rel: 'noopener noreferrer',
								},
								field.docLabel ||
									__( 'Documentation', 'blocks' )
							)
						)
					: null
			);
		};

		const renderRequirement = ( field ) => {
			if ( field.available || ! requirementCopy[ field.requirement ] ) {
				return null;
			}

			return h(
				Notice,
				{
					className: 'blocks-settings__requirement',
					status: 'warning',
					isDismissible: false,
				},
				requirementCopy[ field.requirement ].message,
				' ',
				h(
					'a',
					{ href: runtime.pluginsUrl },
					__( 'Review plugins', 'blocks' )
				)
			);
		};

		const renderField = ( field ) => {
			const disabled = ! field.available;

			return h(
				LayoutGrid,
				{
					className: `blocks-settings__field${ disabled ? ' blocks-settings__field--inactive' : '' }`,
					key: field.id,
					templateColumns: isMobile
						? 'minmax(0, 1fr)'
						: 'minmax(180px, 28%) minmax(0, 1fr)',
					gap: isMobile ? 3 : 6,
					alignment: 'topLeft',
				},
				h(
					'div',
					null,
					h(
						'span',
						{ className: 'blocks-settings__field-label' },
						field.label
					),
					'always' !== field.requirement &&
						requirementCopy[ field.requirement ]
						? h(
								'div',
								{ className: 'blocks-settings__field-meta' },
								h(
									Badge,
									{ kind: disabled ? 'warning' : 'ready' },
									disabled
										? sprintf(
												/* translators: %s: name of the requirement. */
												__( '%s missing', 'blocks' ),
												requirementCopy[
													field.requirement
												].label
											)
										: sprintf(
												/* translators: %s: name of the requirement. */
												__( '%s active', 'blocks' ),
												requirementCopy[
													field.requirement
												].label
											)
								)
							)
						: null
				),
				h(
					'div',
					{ className: 'blocks-settings__control' },
					renderControl( field, disabled ),
					renderRequirement( field ),
					renderDetails( field )
				)
			);
		};

		const renderSection = ( section ) =>
			h(
				Card,
				{
					className: 'blocks-settings__section',
					id: section.id,
					key: section.id,
					size: 'small',
				},
				h(
					CardHeader,
					null,
					h(
						'h3',
						{ className: 'blocks-settings__section-title' },
						section.label
					),
					section.description.map( ( paragraph, index ) =>
						h(
							'p',
							{
								className: 'blocks-settings__section-summary',
								key: index,
							},
							cleanText( paragraph )
						)
					)
				),
				h( CardBody, null, section.fields.map( renderField ) )
			);

		const scrollToSection = ( id ) => {
			document
				.getElementById( id )
				?.scrollIntoView( { behavior: 'smooth', block: 'start' } );
		};

		if ( ! currentTab ) {
			return h(
				Notice,
				{ status: 'error', isDismissible: false },
				__(
					'The Blocks settings registry could not be loaded.',
					'blocks'
				)
			);
		}

		const settingCount = currentTab.sections.reduce(
			( total, section ) =>
				total +
				section.fields.reduce(
					( sectionTotal, field ) =>
						sectionTotal + field.settings.length,
					0
				),
			0
		);
		const unavailable = currentTab.sections.reduce(
			( total, section ) =>
				total +
				section.fields.filter( ( field ) => ! field.available ).length,
			0
		);

		return h(
			'div',
			{ className: 'blocks-settings' },
			h(
				'header',
				{ className: 'blocks-settings__masthead' },
				h(
					Flex,
					{
						className: 'blocks-settings__masthead-row',
						align: 'center',
						justify: 'space-between',
						gap: 3,
					},
					h(
						'h2',
						{ className: 'blocks-settings__title' },
						__( 'Blocks Settings', 'blocks' )
					),
					h(
						'span',
						{ className: 'blocks-settings__status' },
						h( 'span', {
							className: 'blocks-settings__status-dot',
							'aria-hidden': true,
						} ),
						sprintf(
							/* translators: %d: number of settings tabs. */
							__( '%d tabs loaded', 'blocks' ),
							schema.length
						)
					)
				),
				h(
					'p',
					{ className: 'blocks-settings__summary' },
					__(
						'Configure the features Blocks provides across your WordPress site.',
						'blocks'
					)
				)
			),
			saveConfirmation
				? h(
						Notice,
						{
							className: 'blocks-settings__notice',
							status: 'success',
							isDismissible: true,
							onRemove: () => setSaveConfirmation( false ),
						},
						__( 'Settings saved.', 'blocks' )
					)
				: null,
			h(
				'nav',
				{
					className: 'blocks-settings__tabs',
					'aria-label': __( 'Settings sections', 'blocks' ),
				},
				schema.map( ( tab ) =>
					h(
						Button,
						{
							className: `blocks-settings__tab${ tab.slug === currentTab.slug ? ' is-active' : '' }`,
							href: tab.url,
							key: tab.slug,
							variant: 'tertiary',
							'aria-current':
								tab.slug === currentTab.slug
									? 'page'
									: undefined,
						},
						tab.label
					)
				)
			),
			h(
				'header',
				{ className: 'blocks-settings__tab-header' },
				h(
					'div',
					{ className: 'blocks-settings__tab-heading' },
					h( 'h2', null, currentTab.label ),
					h(
						Badge,
						{ kind: unavailable ? 'warning' : 'ready' },
						unavailable
							? sprintf(
									/* translators: %d: number of unavailable settings. */
									__( '%d unavailable', 'blocks' ),
									unavailable
								)
							: __( 'Available', 'blocks' )
					)
				),
				h(
					'p',
					null,
					sprintf(
						/* translators: 1: number of settings, 2: number of sections. */
						__(
							'%1$d registered settings in %2$d sections.',
							'blocks'
						),
						settingCount,
						currentTab.sections.length
					)
				)
			),
			! currentTab.available
				? h(
						Notice,
						{
							className: 'blocks-settings__notice',
							status: 'warning',
							isDismissible: false,
						},
						requirementCopy[ currentTab.requirement ].message,
						' ',
						__(
							'The settings remain visible so you can understand what becomes available.',
							'blocks'
						)
					)
				: null,
			h(
				'form',
				{
					action: runtime.form.action,
					method: 'post',
					onSubmit: () => {
						submitting.current = true;
						setSaving( true );
					},
				},
				h( 'input', {
					type: 'hidden',
					name: 'option_page',
					value: runtime.form.optionGroup,
				} ),
				h( 'input', {
					type: 'hidden',
					name: 'action',
					value: 'update',
				} ),
				h( 'input', {
					type: 'hidden',
					name: '_wpnonce',
					value: runtime.form.nonce,
				} ),
				h( 'input', {
					type: 'hidden',
					name: '_wp_http_referer',
					value: runtime.form.referer,
				} ),
				h( 'input', {
					type: 'hidden',
					name: 'blocks_active_tab',
					value: currentTab.slug,
				} ),
				h(
					LayoutGrid,
					{
						templateColumns: hasSidebar
							? `minmax(0, 1fr) ${ hasWideSidebar ? '220px' : '190px' }`
							: 'minmax(0, 1fr)',
						gap: 6,
						alignment: 'topLeft',
					},
					h(
						'main',
						{ className: 'blocks-settings__main' },
						currentTab.sections.map( renderSection ),
						h(
							'div',
							{ className: 'blocks-settings__savebar' },
							h(
								'span',
								{
									className: `blocks-settings__save-state${ dirty ? ' blocks-settings__save-state--dirty' : '' }`,
									'aria-live': 'polite',
								},
								dirty
									? __( 'Unsaved changes', 'blocks' )
									: __( 'No unsaved changes', 'blocks' )
							),
							h(
								'div',
								{ className: 'blocks-settings__save-actions' },
								saving ? h( Spinner, null ) : null,
								h(
									Button,
									{
										variant: 'primary',
										type: 'submit',
										disabled:
											! currentTab.available ||
											! dirty ||
											saving,
									},
									saving
										? __( 'Saving…', 'blocks' )
										: __( 'Save changes', 'blocks' )
								)
							)
						)
					),
					hasSidebar
						? h(
								'aside',
								{
									className: 'blocks-settings__aside',
									'aria-label': __(
										'On this page',
										'blocks'
									),
								},
								h(
									Panel,
									{
										className: 'blocks-settings__sidebar',
										header: __( 'On this page', 'blocks' ),
									},
									h(
										PanelBody,
										{ initialOpen: true },
										currentTab.sections.map( ( section ) =>
											h(
												PanelRow,
												{ key: section.id },
												h(
													Button,
													{
														variant: 'link',
														onClick: () =>
															scrollToSection(
																section.id
															),
													},
													section.label
												)
											)
										)
									)
								)
							)
						: null
				)
			),
			snackbar
				? h(
						'div',
						{ className: 'blocks-settings__snackbar' },
						h(
							Snackbar,
							{ onRemove: () => setSnackbar( '' ) },
							snackbar
						)
					)
				: null
		);
	}

	const root = document.getElementById( 'blocks-settings-root' );
	if ( root ) {
		window.wp.element.createRoot( root ).render( h( SettingsApp ) );
	}
} )();
