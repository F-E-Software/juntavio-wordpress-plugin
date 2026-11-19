/**
 * Editor UI for the Juntavio Events block.
 *
 * The preview is a <ServerSideRender>, so the editor shows exactly what the
 * front end renders (real, cached API data) rather than a re-implementation.
 */
import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	PanelColorSettings,
} from '@wordpress/block-editor';
import {
	PanelBody,
	RangeControl,
	SelectControl,
	TextControl,
	ToggleControl,
	CheckboxControl,
	Spinner,
	Notice,
	Disabled,
} from '@wordpress/components';
import { useState, useEffect } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import ServerSideRender from '@wordpress/server-side-render';

import './editor.scss';

const DETAIL_SECTIONS = [
	{
		key: 'description',
		label: __( 'Description and image', 'juntavio-events' ),
	},
	{
		key: 'facts',
		label: __( 'Facts (date, category, admission)', 'juntavio-events' ),
	},
	{ key: 'location', label: __( 'Location and map', 'juntavio-events' ) },
	{ key: 'organizer', label: __( 'Organizer', 'juntavio-events' ) },
	{
		key: 'actions',
		label: __( 'Calendar, website and share', 'juntavio-events' ),
	},
];

const DATE_OPTIONS = [
	{ label: __( 'Any date', 'juntavio-events' ), value: '' },
	{ label: __( 'Today', 'juntavio-events' ), value: 'today' },
	{ label: __( 'Tomorrow', 'juntavio-events' ), value: 'tomorrow' },
	{ label: __( 'This week', 'juntavio-events' ), value: 'this_week' },
	{ label: __( 'This weekend', 'juntavio-events' ), value: 'this_weekend' },
	{ label: __( 'Next week', 'juntavio-events' ), value: 'next_week' },
	{ label: __( 'Next weekend', 'juntavio-events' ), value: 'next_weekend' },
	{ label: __( 'This month', 'juntavio-events' ), value: 'this_month' },
	{ label: __( 'Specific date', 'juntavio-events' ), value: 'custom_date' },
];

/**
 * Loads categories from the plugin's editor-only REST proxy and renders them as
 * checkboxes. Selected ids are stored back into the block's `categories`
 * attribute as a comma-separated string.
 *
 * @param {Object}   props          Component props.
 * @param {string}   props.selected Comma-separated selected category ids.
 * @param {string}   props.locale   Locale used to load category titles.
 * @param {Function} props.onChange Called with the new comma-separated ids.
 * @return {Element} Category checkboxes, a spinner, or a notice.
 */
function CategoryPicker( { selected, locale, onChange } ) {
	const [ items, setItems ] = useState( null );
	const [ error, setError ] = useState( '' );

	useEffect( () => {
		let active = true;
		setItems( null );
		setError( '' );

		const path =
			'/juntavio-events/v1/categories' +
			( locale ? '?locale=' + encodeURIComponent( locale ) : '' );

		apiFetch( { path } )
			.then( ( data ) => {
				if ( active ) {
					setItems( Array.isArray( data ) ? data : [] );
				}
			} )
			.catch( ( err ) => {
				if ( active ) {
					setError(
						err.message ||
							__(
								'Could not load categories.',
								'juntavio-events'
							)
					);
				}
			} );

		return () => {
			active = false;
		};
	}, [ locale ] );

	const selectedIds = selected
		? selected
				.split( ',' )
				.map( ( s ) => s.trim() )
				.filter( Boolean )
		: [];

	const toggle = ( id, checked ) => {
		const set = new Set( selectedIds );
		if ( checked ) {
			set.add( String( id ) );
		} else {
			set.delete( String( id ) );
		}
		onChange( Array.from( set ).join( ',' ) );
	};

	if ( error ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ error }
			</Notice>
		);
	}
	if ( items === null ) {
		return <Spinner />;
	}
	if ( items.length === 0 ) {
		return <p>{ __( 'No categories available.', 'juntavio-events' ) }</p>;
	}

	return items.map( ( category ) => (
		<CheckboxControl
			key={ category.id }
			label={ category.title }
			checked={ selectedIds.includes( String( category.id ) ) }
			onChange={ ( value ) => toggle( category.id, value ) }
		/>
	) );
}

export default function Edit( { attributes, setAttributes } ) {
	const {
		limit,
		filterByCategory,
		categories,
		dateFilter,
		customDate,
		isFree,
		sort,
		locale,
		excerptLength,
		showImage,
		columns,
		enableDetail,
		userFilters,
		accentColor,
		cacheTtl,
		detailUrl,
		listUrl,
		detailStyle,
		detailHeading,
		detailBack,
		detailSections,
	} = attributes;

	const blockProps = useBlockProps();

	// Editor-only: show the detail view of the first matching event.
	const [ previewDetail, setPreviewDetail ] = useState( false );

	const enabledSections = Array.isArray( detailSections )
		? detailSections
		: DETAIL_SECTIONS.map( ( section ) => section.key );

	const toggleSection = ( key, on ) => {
		const next = DETAIL_SECTIONS.map( ( section ) => section.key ).filter(
			( name ) => ( name === key ? on : enabledSections.includes( name ) )
		);
		setAttributes( { detailSections: next } );
	};

	const toggleFilter = ( key, on ) => {
		const next = new Set( userFilters );
		if ( on ) {
			next.add( key );
		} else {
			next.delete( key );
		}
		setAttributes( { userFilters: Array.from( next ) } );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Query', 'juntavio-events' ) }>
					<RangeControl
						label={ __( 'Number of events', 'juntavio-events' ) }
						value={ limit }
						onChange={ ( value ) =>
							setAttributes( { limit: value } )
						}
						min={ 1 }
						max={ 100 }
					/>
					<SelectControl
						label={ __( 'Date', 'juntavio-events' ) }
						value={ dateFilter }
						options={ DATE_OPTIONS }
						onChange={ ( value ) =>
							setAttributes( { dateFilter: value } )
						}
					/>
					{ 'custom_date' === dateFilter && (
						<TextControl
							type="date"
							label={ __( 'Show events on', 'juntavio-events' ) }
							value={ customDate }
							onChange={ ( value ) =>
								setAttributes( { customDate: value } )
							}
							help={
								customDate
									? undefined
									: __(
											'Pick a day. Until then, events of any date are shown.',
											'juntavio-events'
									  )
							}
						/>
					) }
					<SelectControl
						label={ __( 'Sort by', 'juntavio-events' ) }
						value={ sort }
						options={ [
							{
								label: __( 'Soonest first', 'juntavio-events' ),
								value: 'date',
							},
							{
								label: __(
									'Recently added',
									'juntavio-events'
								),
								value: 'newest',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { sort: value } )
						}
					/>
					<ToggleControl
						label={ __( 'Filter by category', 'juntavio-events' ) }
						checked={ filterByCategory }
						onChange={ ( value ) =>
							setAttributes( { filterByCategory: value } )
						}
					/>
					{ filterByCategory && (
						<CategoryPicker
							selected={ categories }
							locale={ locale }
							onChange={ ( value ) =>
								setAttributes( { categories: value } )
							}
						/>
					) }
					<ToggleControl
						label={ __( 'Free events only', 'juntavio-events' ) }
						checked={ isFree }
						onChange={ ( value ) =>
							setAttributes( { isFree: value } )
						}
					/>
					<SelectControl
						label={ __( 'Locale override', 'juntavio-events' ) }
						value={ locale }
						options={ [
							{
								label: __( 'Site default', 'juntavio-events' ),
								value: '',
							},
							{ label: 'English (en)', value: 'en' },
							{ label: 'Deutsch (de)', value: 'de' },
							{ label: 'Nederlands (nl)', value: 'nl' },
						] }
						onChange={ ( value ) =>
							setAttributes( { locale: value } )
						}
					/>
				</PanelBody>
				<PanelBody
					title={ __( 'Display', 'juntavio-events' ) }
					initialOpen={ false }
				>
					<RangeControl
						label={ __( 'Columns', 'juntavio-events' ) }
						value={ columns }
						onChange={ ( value ) =>
							setAttributes( { columns: value } )
						}
						min={ 1 }
						max={ 6 }
					/>
					<ToggleControl
						label={ __( 'Show images', 'juntavio-events' ) }
						checked={ showImage }
						onChange={ ( value ) =>
							setAttributes( { showImage: value } )
						}
					/>
					<ToggleControl
						label={ __( 'Allow detail page', 'juntavio-events' ) }
						help={ __(
							'When on, cards link to a full event page (needs the events:detail API scope). When off, cards are not clickable and the detail page is disabled.',
							'juntavio-events'
						) }
						checked={ enableDetail }
						onChange={ ( value ) =>
							setAttributes( { enableDetail: value } )
						}
					/>
					<RangeControl
						label={ __(
							'Excerpt length (0 = off)',
							'juntavio-events'
						) }
						value={ excerptLength }
						onChange={ ( value ) =>
							setAttributes( { excerptLength: value } )
						}
						min={ 0 }
						max={ 500 }
						step={ 10 }
					/>
				</PanelBody>
				<PanelBody
					title={ __( 'Visitor filters', 'juntavio-events' ) }
					initialOpen={ false }
				>
					<p className="jv-events-help">
						{ __(
							'Filters shown above the grid so visitors can narrow the events themselves.',
							'juntavio-events'
						) }
					</p>
					<ToggleControl
						label={ __( 'Categories', 'juntavio-events' ) }
						checked={ userFilters.includes( 'categories' ) }
						onChange={ ( on ) => toggleFilter( 'categories', on ) }
					/>
					<ToggleControl
						label={ __( 'Date', 'juntavio-events' ) }
						checked={ userFilters.includes( 'date' ) }
						onChange={ ( on ) => toggleFilter( 'date', on ) }
					/>
					<ToggleControl
						label={ __( 'Free only', 'juntavio-events' ) }
						checked={ userFilters.includes( 'free' ) }
						onChange={ ( on ) => toggleFilter( 'free', on ) }
					/>
				</PanelBody>
				{ enableDetail && (
					<PanelBody
						title={ __( 'Detail page', 'juntavio-events' ) }
						initialOpen={ false }
					>
						<ToggleControl
							label={ __(
								'Preview the detail page here',
								'juntavio-events'
							) }
							help={ __(
								'Editor only. Shows the first matching event.',
								'juntavio-events'
							) }
							checked={ previewDetail }
							onChange={ setPreviewDetail }
						/>
						<SelectControl
							label={ __( 'Style', 'juntavio-events' ) }
							value={ detailStyle }
							options={ [
								{
									label: __(
										'Page (no box)',
										'juntavio-events'
									),
									value: 'page',
								},
								{
									label: __( 'Card', 'juntavio-events' ),
									value: 'card',
								},
							] }
							onChange={ ( value ) =>
								setAttributes( { detailStyle: value } )
							}
						/>
						<SelectControl
							label={ __( 'Title heading', 'juntavio-events' ) }
							value={ detailHeading }
							options={ [
								{
									label: __(
										'H1 (page of its own)',
										'juntavio-events'
									),
									value: 'h1',
								},
								{
									label: __(
										'H2 (below a page title)',
										'juntavio-events'
									),
									value: 'h2',
								},
							] }
							onChange={ ( value ) =>
								setAttributes( { detailHeading: value } )
							}
						/>
						<SelectControl
							label={ __( 'Back navigation', 'juntavio-events' ) }
							value={ detailBack }
							options={ [
								{
									label: __(
										'Breadcrumb',
										'juntavio-events'
									),
									value: 'breadcrumb',
								},
								{
									label: __( 'Back link', 'juntavio-events' ),
									value: 'link',
								},
								{
									label: __( 'None', 'juntavio-events' ),
									value: 'none',
								},
							] }
							onChange={ ( value ) =>
								setAttributes( { detailBack: value } )
							}
						/>
						<p className="jv-events-help">
							{ __( 'Sections', 'juntavio-events' ) }
						</p>
						{ DETAIL_SECTIONS.map( ( section ) => (
							<CheckboxControl
								key={ section.key }
								label={ section.label }
								checked={ enabledSections.includes(
									section.key
								) }
								onChange={ ( on ) =>
									toggleSection( section.key, on )
								}
							/>
						) ) }
						<TextControl
							type="url"
							label={ __(
								'Open details on another page',
								'juntavio-events'
							) }
							help={ __(
								'Optional. URL of a page that also holds an events block, e.g. a dedicated event page.',
								'juntavio-events'
							) }
							value={ detailUrl }
							onChange={ ( value ) =>
								setAttributes( { detailUrl: value } )
							}
						/>
						<TextControl
							type="url"
							label={ __(
								'Back link target',
								'juntavio-events'
							) }
							help={ __(
								'Optional. Where the breadcrumb or back link points. Defaults to this page.',
								'juntavio-events'
							) }
							value={ listUrl }
							onChange={ ( value ) =>
								setAttributes( { listUrl: value } )
							}
						/>
					</PanelBody>
				) }
				<PanelBody
					title={ __( 'Caching', 'juntavio-events' ) }
					initialOpen={ false }
				>
					<TextControl
						type="number"
						min={ 0 }
						step={ 60 }
						label={ __(
							'Cache duration (seconds)',
							'juntavio-events'
						) }
						value={ cacheTtl || '' }
						placeholder={ __( 'Site default', 'juntavio-events' ) }
						onChange={ ( value ) =>
							setAttributes( {
								cacheTtl: Math.max(
									0,
									parseInt( value, 10 ) || 0
								),
							} )
						}
						help={ __(
							'How long this block reuses fetched events. Leave empty for the site setting (Settings > Juntavio Events). Minimum 60.',
							'juntavio-events'
						) }
					/>
				</PanelBody>
				<PanelColorSettings
					title={ __( 'Accent', 'juntavio-events' ) }
					initialOpen={ false }
					colorSettings={ [
						{
							label: __(
								'Badges, chips and buttons',
								'juntavio-events'
							),
							value: accentColor,
							onChange: ( value ) =>
								setAttributes( { accentColor: value || '' } ),
						},
					] }
				/>
			</InspectorControls>

			<div { ...blockProps }>
				{ /* Disabled keeps preview links from navigating the editor.
				Colour, typography and spacing are already applied to this
				wrapper by useBlockProps, so the preview skips them. */ }
				<Disabled>
					<ServerSideRender
						block="juntavio/events"
						attributes={ attributes }
						skipBlockSupportAttributes
						urlQueryArgs={
							enableDetail && previewDetail
								? { jv_event: '__preview' }
								: undefined
						}
					/>
				</Disabled>
			</div>
		</>
	);
}
