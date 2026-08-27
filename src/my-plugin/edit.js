/**
 * Editor UI for the Juntavio Events block.
 *
 * The preview is a <ServerSideRender>, so the editor shows exactly what the
 * front end renders (real, cached API data) rather than a re-implementation.
 */
import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	RangeControl,
	SelectControl,
	ToggleControl,
	CheckboxControl,
	Spinner,
	Notice,
} from '@wordpress/components';
import { useState, useEffect } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import ServerSideRender from '@wordpress/server-side-render';

import './editor.scss';

const DATE_OPTIONS = [
	{ label: __( 'Any date', 'my-plugin' ), value: '' },
	{ label: __( 'Today', 'my-plugin' ), value: 'today' },
	{ label: __( 'Tomorrow', 'my-plugin' ), value: 'tomorrow' },
	{ label: __( 'This week', 'my-plugin' ), value: 'this_week' },
	{ label: __( 'This weekend', 'my-plugin' ), value: 'this_weekend' },
	{ label: __( 'Next week', 'my-plugin' ), value: 'next_week' },
	{ label: __( 'Next weekend', 'my-plugin' ), value: 'next_weekend' },
	{ label: __( 'This month', 'my-plugin' ), value: 'this_month' },
];

/**
 * Loads categories from the plugin's editor-only REST proxy and renders them as
 * checkboxes. Selected ids are stored back into the block's `categories`
 * attribute as a comma-separated string.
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
					setError( err.message || __( 'Could not load categories.', 'my-plugin' ) );
				}
			} );

		return () => {
			active = false;
		};
	}, [ locale ] );

	const selectedIds = selected
		? selected.split( ',' ).map( ( s ) => s.trim() ).filter( Boolean )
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
		return <p>{ __( 'No categories available.', 'my-plugin' ) }</p>;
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
		isFree,
		sort,
		locale,
		excerptLength,
		showImage,
		columns,
		enableDetail,
		userFilters,
	} = attributes;

	const blockProps = useBlockProps();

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
				<PanelBody title={ __( 'Query', 'my-plugin' ) }>
					<RangeControl
						label={ __( 'Number of events', 'my-plugin' ) }
						value={ limit }
						onChange={ ( value ) => setAttributes( { limit: value } ) }
						min={ 1 }
						max={ 100 }
					/>
					<SelectControl
						label={ __( 'Date', 'my-plugin' ) }
						value={ dateFilter }
						options={ DATE_OPTIONS }
						onChange={ ( value ) => setAttributes( { dateFilter: value } ) }
					/>
					<SelectControl
						label={ __( 'Sort by', 'my-plugin' ) }
						value={ sort }
						options={ [
							{ label: __( 'Soonest first', 'my-plugin' ), value: 'date' },
							{ label: __( 'Recently added', 'my-plugin' ), value: 'newest' },
						] }
						onChange={ ( value ) => setAttributes( { sort: value } ) }
					/>
					<ToggleControl
						label={ __( 'Filter by category', 'my-plugin' ) }
						checked={ filterByCategory }
						onChange={ ( value ) => setAttributes( { filterByCategory: value } ) }
					/>
					{ filterByCategory && (
						<CategoryPicker
							selected={ categories }
							locale={ locale }
							onChange={ ( value ) => setAttributes( { categories: value } ) }
						/>
					) }
					<ToggleControl
						label={ __( 'Free events only', 'my-plugin' ) }
						checked={ isFree }
						onChange={ ( value ) => setAttributes( { isFree: value } ) }
					/>
					<SelectControl
						label={ __( 'Locale override', 'my-plugin' ) }
						value={ locale }
						options={ [
							{ label: __( 'Site default', 'my-plugin' ), value: '' },
							{ label: 'English (en)', value: 'en' },
							{ label: 'Deutsch (de)', value: 'de' },
							{ label: 'Nederlands (nl)', value: 'nl' },
						] }
						onChange={ ( value ) => setAttributes( { locale: value } ) }
					/>
				</PanelBody>
				<PanelBody title={ __( 'Display', 'my-plugin' ) } initialOpen={ false }>
					<RangeControl
						label={ __( 'Columns', 'my-plugin' ) }
						value={ columns }
						onChange={ ( value ) => setAttributes( { columns: value } ) }
						min={ 1 }
						max={ 6 }
					/>
					<ToggleControl
						label={ __( 'Show images', 'my-plugin' ) }
						checked={ showImage }
						onChange={ ( value ) => setAttributes( { showImage: value } ) }
					/>
					<ToggleControl
						label={ __( 'Allow detail page', 'my-plugin' ) }
						help={ __( 'When on, cards link to a full event page (needs the events:detail API scope). When off, cards are not clickable and the detail page is disabled.', 'my-plugin' ) }
						checked={ enableDetail }
						onChange={ ( value ) => setAttributes( { enableDetail: value } ) }
					/>
					<RangeControl
						label={ __( 'Excerpt length (0 = off)', 'my-plugin' ) }
						value={ excerptLength }
						onChange={ ( value ) => setAttributes( { excerptLength: value } ) }
						min={ 0 }
						max={ 500 }
						step={ 10 }
					/>
				</PanelBody>
				<PanelBody title={ __( 'Visitor filters', 'my-plugin' ) } initialOpen={ false }>
					<p className="jv-events-help">
						{ __( 'Filters shown above the grid so visitors can narrow the events themselves.', 'my-plugin' ) }
					</p>
					<ToggleControl
						label={ __( 'Categories', 'my-plugin' ) }
						checked={ userFilters.includes( 'categories' ) }
						onChange={ ( on ) => toggleFilter( 'categories', on ) }
					/>
					<ToggleControl
						label={ __( 'Date', 'my-plugin' ) }
						checked={ userFilters.includes( 'date' ) }
						onChange={ ( on ) => toggleFilter( 'date', on ) }
					/>
					<ToggleControl
						label={ __( 'Free only', 'my-plugin' ) }
						checked={ userFilters.includes( 'free' ) }
						onChange={ ( on ) => toggleFilter( 'free', on ) }
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<ServerSideRender
					block="juntavio/events"
					attributes={ attributes }
				/>
			</div>
		</>
	);
}
