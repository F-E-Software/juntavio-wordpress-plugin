<?php
/**
 * Seeds a demo city website (landing page + events page) built with
 * Elementor on the Hello Biz theme, showing the Juntavio Events element in
 * a real page-builder layout.
 *
 * Dev only: not part of the plugin zip. Run it with `npm run demo:seed`.
 * Re-running it rebuilds the same pages (matched by slug) and resets
 * the Elementor kit to the template's colours and fonts.
 *
 * Pass `de` for the German version of the pages, e.g.
 * `wp eval-file demo/city-template.php de`: Startseite, Veranstaltungen and
 * Veranstaltung, beside the English Home, Events and Event. Only the English
 * run sets the front page. The docs screenshots (`npm run docs:demo:setup`)
 * build both.
 *
 * Everything is built from Elementor's own widgets (container, heading,
 * text editor, button, icon box, counter, icon list, shortcode), so the
 * pages stay editable in the Elementor editor afterwards.
 *
 * @package JuntavioEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! did_action( 'elementor/loaded' ) ) {
	WP_CLI::error( 'Elementor is not active. Run `npm run env:start` first.' );
}

$GLOBALS['jv_demo_lang'] = ( isset( $args[0] ) && 'de' === $args[0] ) ? 'de' : 'en';

/**
 * The page text in the language of this run (English is the source).
 *
 * @param string $text English text.
 * @return string
 */
function jv_demo_t( $text ) {
	static $de = array(
		"What's on"                         => 'Was ist los',
		'Home'                              => 'Startseite',
		'Events'                            => 'Veranstaltungen',
		'Event'                             => 'Veranstaltung',
		'Explore'                           => 'Entdecken',
		'Event data'                        => 'Veranstaltungsdaten',
		'The city portal for everything happening in %s: culture, markets, sport and community life.' => 'Das Stadtportal für alles, was in %s passiert: Kultur, Märkte, Sport und Gemeinschaft.',
		'Events are published on Juntavio and appear here automatically.' => 'Veranstaltungen werden auf Juntavio veröffentlicht und erscheinen hier automatisch.',
		'Demo template built with Elementor and Juntavio Events.' => 'Demo-Vorlage, gebaut mit Elementor und Juntavio Events.',
		'City portal'                       => 'Stadtportal',
		'Discover %s'                       => 'Entdecken Sie %s',
		'Culture, markets, sport and community life. Everything that is happening in %s, in one place and always up to date.' => 'Kultur, Märkte, Sport und Gemeinschaft. Alles, was in %s passiert, an einem Ort und immer aktuell.',
		'Browse events'                     => 'Veranstaltungen ansehen',
		'Living here'                       => 'Leben hier',
		'Living in %s'                      => 'Leben in %s',
		'A city that is easy to get around' => 'Eine Stadt, in der Sie sich leicht zurechtfinden',
		'Placeholder sections for the services a city portal usually links to. Swap the icons, texts and links for your own pages.' => 'Platzhalter für die Angebote, auf die ein Stadtportal meist verweist. Ersetzen Sie Symbole, Texte und Links durch Ihre eigenen Seiten.',
		'City hall'                         => 'Rathaus',
		'Opening hours, appointments and online services for residents.' => 'Öffnungszeiten, Termine und Online-Dienste für Bürgerinnen und Bürger.',
		'Culture'                           => 'Kultur',
		'Museums, theatres and venues, plus the full event calendar.' => 'Museen, Theater und Veranstaltungsorte, dazu der vollständige Veranstaltungskalender.',
		'Getting around'                    => 'Unterwegs',
		'Public transport, cycling routes and parking information.' => 'Nahverkehr, Radwege und Informationen zum Parken.',
		'Parks & nature'                    => 'Parks & Natur',
		'Green spaces, playgrounds and places to relax outdoors.' => 'Grünflächen, Spielplätze und Orte zum Entspannen im Freien.',
		'Upcoming'                          => 'Demnächst',
		"What's on in %s"                   => 'Was ist los in %s',
		'All events'                        => 'Alle Veranstaltungen',
		'Upcoming events'                   => 'Kommende Veranstaltungen',
		'Free to attend'                    => 'Mit freiem Eintritt',
		'Event categories'                  => 'Kategorien',
		'Organising something?'             => 'Sie planen eine Veranstaltung?',
		'Publish your event on Juntavio and it shows up on this site automatically.' => 'Veröffentlichen Sie Ihre Veranstaltung auf Juntavio, und sie erscheint automatisch auf dieser Website.',
		'Submit an event'                   => 'Veranstaltung einreichen',
		'Event calendar'                    => 'Veranstaltungskalender',
		'Events in %s'                      => 'Veranstaltungen in %s',
		'Filter by category or date, or show only free events. Pick an event to see all the details.' => 'Filtern Sie nach Kategorie oder Datum oder zeigen Sie nur kostenlose Veranstaltungen. Wählen Sie eine Veranstaltung für alle Details.',
	);
	if ( 'de' !== $GLOBALS['jv_demo_lang'] ) {
		return $text;
	}
	if ( ! isset( $de[ $text ] ) ) {
		WP_CLI::warning( 'No German text for: ' . $text );
		return $text;
	}
	return $de[ $text ];
}

/**
 * The shortcode's locale attribute for this run, so the German pages show
 * the events in German whatever the plugin's default locale is.
 *
 * @return string
 */
function jv_demo_locale_attr() {
	return 'de' === $GLOBALS['jv_demo_lang'] ? ' locale="de"' : '';
}

/*
 * -------------------------------------------------------------------------
 * Element builders
 * -------------------------------------------------------------------------
 */

/**
 * Returns a stable 7-character Elementor element id.
 *
 * @return string
 */
function jv_demo_id() {
	static $n = 0;
	++$n;
	return substr( md5( 'jv-demo-' . $n ), 0, 7 );
}

/**
 * Builds a container element.
 *
 * @param array<string,mixed> $settings Container settings.
 * @param array<int,array>    $elements Child elements.
 * @param bool                $inner    Whether it is nested in another container.
 * @return array<string,mixed>
 */
function jv_demo_container( array $settings, array $elements, $inner = false ) {
	return array(
		'id'       => jv_demo_id(),
		'elType'   => 'container',
		'isInner'  => $inner,
		'settings' => $settings,
		'elements' => $elements,
	);
}

/**
 * Builds a widget element.
 *
 * @param string              $type     Widget type, e.g. "heading".
 * @param array<string,mixed> $settings Widget settings.
 * @return array<string,mixed>
 */
function jv_demo_widget( $type, array $settings ) {
	return array(
		'id'         => jv_demo_id(),
		'elType'     => 'widget',
		'widgetType' => $type,
		'settings'   => $settings,
		'elements'   => array(),
	);
}

/**
 * A four-sided dimensions value (padding, margin, radius).
 *
 * @param int|string      $top    Top.
 * @param int|string|null $right  Right (defaults to top).
 * @param int|string|null $bottom Bottom (defaults to top).
 * @param int|string|null $left   Left (defaults to right).
 * @param string          $unit   CSS unit.
 * @return array<string,mixed>
 */
function jv_demo_box( $top, $right = null, $bottom = null, $left = null, $unit = 'px' ) {
	$right  = null === $right ? $top : $right;
	$bottom = null === $bottom ? $top : $bottom;
	$left   = null === $left ? $right : $left;
	return array(
		'unit'     => $unit,
		'top'      => (string) $top,
		'right'    => (string) $right,
		'bottom'   => (string) $bottom,
		'left'     => (string) $left,
		'isLinked' => ( $top === $right && $right === $bottom && $bottom === $left ),
	);
}

/**
 * A slider value such as a font size or width.
 *
 * @param int|float $size Size.
 * @param string    $unit Unit.
 * @return array<string,mixed>
 */
function jv_demo_size( $size, $unit = 'px' ) {
	return array(
		'unit'  => $unit,
		'size'  => $size,
		'sizes' => array(),
	);
}

/**
 * A gap value for flex and grid containers.
 *
 * @param int $px Gap in pixels.
 * @return array<string,mixed>
 */
function jv_demo_gap( $px ) {
	return array(
		'unit'     => 'px',
		'size'     => $px,
		'column'   => (string) $px,
		'row'      => (string) $px,
		'isLinked' => true,
	);
}

/**
 * A global colour reference, e.g. "accent" or a custom colour id.
 *
 * @param string $id Global colour id.
 * @return string
 */
function jv_demo_color( $id ) {
	return 'globals/colors?id=' . $id;
}

/**
 * A link control value.
 *
 * @param string $url      URL.
 * @param bool   $external Open in a new tab.
 * @return array<string,string>
 */
function jv_demo_link( $url, $external = false ) {
	return array(
		'url'         => $url,
		'is_external' => $external ? 'on' : '',
		'nofollow'    => '',
	);
}

/**
 * A heading widget.
 *
 * Font family and weight come from the kit's Primary font (the Heading
 * widget's default); sizes come from the kit's h1-h6 settings unless $size
 * is given.
 *
 * @param string              $text  Heading text.
 * @param string              $tag   h1-h6, div, p.
 * @param array<string,mixed> $extra Extra settings.
 * @return array<string,mixed>
 */
function jv_demo_heading( $text, $tag = 'h2', array $extra = array() ) {
	return jv_demo_widget(
		'heading',
		array_merge(
			array(
				'title'       => $text,
				'header_size' => $tag,
			),
			$extra
		)
	);
}

/**
 * A small uppercase label above a heading.
 *
 * @param string $text  Label text.
 * @param string $color Global colour id.
 * @param string $align left|center.
 * @return array<string,mixed>
 */
function jv_demo_eyebrow( $text, $color = 'accent', $align = 'left' ) {
	return jv_demo_widget(
		'heading',
		array(
			'title'                     => $text,
			'header_size'               => 'p',
			'align'                     => $align,
			'typography_typography'     => 'custom',
			'typography_font_family'    => 'Inter',
			'typography_font_size'      => jv_demo_size( 13 ),
			'typography_font_weight'    => '700',
			'typography_text_transform' => 'uppercase',
			'typography_letter_spacing' => jv_demo_size( 2 ),
			'__globals__'               => array( 'title_color' => jv_demo_color( $color ) ),
		)
	);
}

/**
 * A text editor widget.
 *
 * @param string              $html  Paragraph HTML.
 * @param array<string,mixed> $extra Extra settings.
 * @return array<string,mixed>
 */
function jv_demo_text( $html, array $extra = array() ) {
	return jv_demo_widget( 'text-editor', array_merge( array( 'editor' => $html ), $extra ) );
}

/**
 * A button widget. Solid buttons use the kit's accent (Elementor's default);
 * outline buttons are transparent with a border in the text colour.
 *
 * @param string $text    Label.
 * @param string $url     Target.
 * @param string $variant solid|outline-light|outline-dark.
 * @return array<string,mixed>
 */
function jv_demo_button( $text, $url, $variant = 'solid' ) {
	$settings = array(
		'text' => $text,
		'link' => jv_demo_link( $url ),
		'size' => 'md',
	);

	if ( 'solid' !== $variant ) {
		$fg       = 'outline-light' === $variant ? 'jvwhite' : 'primary';
		$settings = array_merge(
			$settings,
			array(
				'background_background'              => 'classic',
				'background_color'                   => 'rgba(0,0,0,0)',
				'border_border'                      => 'solid',
				'border_width'                       => jv_demo_box( 2 ),
				'button_background_hover_background' => 'classic',
				'button_background_hover_color'      => 'rgba(255,255,255,0.12)',
				'__globals__'                        => array(
					'button_text_color' => jv_demo_color( $fg ),
					'border_color'      => jv_demo_color( $fg ),
					'hover_color'       => jv_demo_color( $fg ),
				),
			)
		);
	}

	return jv_demo_widget( 'button', $settings );
}

/**
 * Keeps an element at its natural width inside a flex row (no wrapping).
 *
 * @param array<string,mixed> $element Element from jv_demo_widget().
 * @return array<string,mixed>
 */
function jv_demo_no_shrink( array $element ) {
	$element['settings']['_flex_size'] = 'none';
	return $element;
}

/*
 * -------------------------------------------------------------------------
 * Shared header and footer
 * -------------------------------------------------------------------------
 */

/**
 * The header's call to action; hidden on phones, where the Events link sits
 * right next to it.
 *
 * @param string $events_url Events page URL.
 * @return array<string,mixed>
 */
function jv_demo_header_cta( $events_url ) {
	$button                            = jv_demo_no_shrink( jv_demo_button( jv_demo_t( "What's on" ), $events_url ) );
	$button['settings']['hide_mobile'] = 'hidden-mobile';
	return $button;
}

/**
 * The site header: city name, navigation and a call to action.
 *
 * @param string $city       City name.
 * @param string $home_url   Landing page URL.
 * @param string $events_url Events page URL.
 * @return array<string,mixed>
 */
function jv_demo_header( $city, $home_url, $events_url ) {
	$nav_item = function ( $text, $url ) {
		return array(
			'_id'           => jv_demo_id(),
			'text'          => $text,
			'selected_icon' => array(
				'value'   => '',
				'library' => '',
			),
			'link'          => jv_demo_link( $url ),
		);
	};

	return jv_demo_container(
		array(
			'html_tag'              => 'header',
			'content_width'         => 'boxed',
			'flex_direction'        => 'row',
			'flex_wrap'             => 'wrap',
			'flex_justify_content'  => 'space-between',
			'flex_align_items'      => 'center',
			'flex_gap'              => jv_demo_gap( 28 ),
			'padding'               => jv_demo_box( 18, 24 ),
			'background_background' => 'classic',
			'__globals__'           => array( 'background_color' => jv_demo_color( 'jvnight' ) ),
		),
		array(
			jv_demo_heading(
				$city,
				'div',
				array(
					'_flex_size'             => 'grow',
					'link'                   => jv_demo_link( $home_url ),
					'typography_typography'  => 'custom',
					'typography_font_family' => 'Fraunces',
					'typography_font_size'   => jv_demo_size( 26 ),
					'typography_font_weight' => '600',
					'__globals__'            => array( 'title_color' => jv_demo_color( 'jvwhite' ) ),
				)
			),
			jv_demo_widget(
				'icon-list',
				array(
					'view'                        => 'inline',
					'icon_list'                   => array(
						$nav_item( jv_demo_t( 'Home' ), $home_url ),
						$nav_item( jv_demo_t( 'Events' ), $events_url ),
					),
					'space_between'               => jv_demo_size( 28 ),
					'icon_typography_typography'  => 'custom',
					'icon_typography_font_size'   => jv_demo_size( 15 ),
					'icon_typography_font_weight' => '600',
					'__globals__'                 => array(
						'text_color'       => jv_demo_color( 'jvwhite' ),
						'text_color_hover' => jv_demo_color( 'accent' ),
					),
				)
			),
			jv_demo_header_cta( $events_url ),
		)
	);
}

/**
 * The site footer.
 *
 * @param string $city       City name.
 * @param string $home_url   Landing page URL.
 * @param string $events_url Events page URL.
 * @return array<string,mixed>
 */
function jv_demo_footer( $city, $home_url, $events_url ) {
	$muted = array(
		'__globals__' => array(
			'text_color'       => jv_demo_color( 'jvmist' ),
			'link_color'       => jv_demo_color( 'jvwhite' ),
			'link_hover_color' => jv_demo_color( 'accent' ),
		),
	);

	$column = function ( array $elements ) {
		return jv_demo_container(
			array(
				'content_width'  => 'full',
				'flex_direction' => 'column',
				'flex_gap'       => jv_demo_gap( 12 ),
				'padding'        => jv_demo_box( 0 ),
			),
			$elements,
			true
		);
	};

	$white_heading = function ( $text ) {
		return jv_demo_heading(
			$text,
			'h3',
			array(
				'typography_typography'  => 'custom',
				'typography_font_family' => 'Fraunces',
				'typography_font_size'   => jv_demo_size( 20 ),
				'typography_font_weight' => '600',
				'__globals__'            => array( 'title_color' => jv_demo_color( 'jvwhite' ) ),
			)
		);
	};

	return jv_demo_container(
		array(
			'html_tag'              => 'footer',
			'content_width'         => 'full',
			'flex_direction'        => 'column',
			'padding'               => jv_demo_box( 64, 24, 32 ),
			'flex_gap'              => jv_demo_gap( 40 ),
			'background_background' => 'classic',
			'__globals__'           => array( 'background_color' => jv_demo_color( 'jvnight' ) ),
		),
		array(
			jv_demo_container(
				array(
					'content_width'            => 'boxed',
					'container_type'           => 'grid',
					'grid_columns_grid'        => jv_demo_size( 3, 'fr' ),
					'grid_columns_grid_tablet' => jv_demo_size( 3, 'fr' ),
					'grid_columns_grid_mobile' => jv_demo_size( 1, 'fr' ),
					'grid_rows_grid'           => jv_demo_size( 1, 'fr' ),
					'grid_gaps'                => jv_demo_gap( 40 ),
					'padding'                  => jv_demo_box( 0 ),
				),
				array(
					$column(
						array(
							$white_heading( $city ),
							jv_demo_text( '<p>' . sprintf( jv_demo_t( 'The city portal for everything happening in %s: culture, markets, sport and community life.' ), esc_html( $city ) ) . '</p>', $muted ),
						)
					),
					$column(
						array(
							$white_heading( jv_demo_t( 'Explore' ) ),
							jv_demo_text( '<p><a href="' . esc_url( $home_url ) . '">' . esc_html( jv_demo_t( 'Home' ) ) . '</a><br><a href="' . esc_url( $events_url ) . '">' . esc_html( jv_demo_t( 'Events' ) ) . '</a></p>', $muted ),
						)
					),
					$column(
						array(
							$white_heading( jv_demo_t( 'Event data' ) ),
							jv_demo_text( '<p>' . jv_demo_t( 'Events are published on Juntavio and appear here automatically.' ) . '</p>', $muted ),
						)
					),
				),
				true
			),
			jv_demo_text(
				'<p>&copy; ' . gmdate( 'Y' ) . ' ' . esc_html( $city ) . '. ' . jv_demo_t( 'Demo template built with Elementor and Juntavio Events.' ) . '</p>',
				array(
					'align'                 => 'center',
					'typography_typography' => 'custom',
					'typography_font_size'  => jv_demo_size( 13 ),
					'__globals__'           => array( 'text_color' => jv_demo_color( 'jvmist' ) ),
				)
			),
		)
	);
}

/*
 * -------------------------------------------------------------------------
 * Pages
 * -------------------------------------------------------------------------
 */

/**
 * The landing page.
 *
 * @param string            $city       City name.
 * @param string            $home_url   Landing page URL.
 * @param string            $events_url Events page URL.
 * @param array<string,int> $stats      Live numbers from the API.
 * @param string            $detail_url Event detail page URL.
 * @return array<int,array>
 */
function jv_demo_landing( $city, $home_url, $events_url, array $stats, $detail_url ) {
	$white      = array( '__globals__' => array( 'title_color' => jv_demo_color( 'jvwhite' ) ) );
	$white_text = array(
		'typography_typography'  => 'custom',
		'typography_font_size'   => jv_demo_size( 19 ),
		'typography_line_height' => jv_demo_size( 1.6, 'em' ),
		'__globals__'            => array( 'text_color' => jv_demo_color( 'jvmist' ) ),
	);

	$hero = jv_demo_container(
		array(
			'html_tag'                  => 'section',
			'content_width'             => 'boxed',
			'flex_direction'            => 'column',
			'flex_justify_content'      => 'center',
			'flex_gap'                  => jv_demo_gap( 20 ),
			'min_height'                => jv_demo_size( 78, 'vh' ),
			'min_height_mobile'         => jv_demo_size( 0, 'vh' ),
			'padding'                   => jv_demo_box( 120, 24 ),
			'padding_mobile'            => jv_demo_box( 80, 20 ),
			'background_background'     => 'gradient',
			'background_gradient_type'  => 'linear',
			'background_gradient_angle' => jv_demo_size( 135, 'deg' ),
			'__globals__'               => array(
				'background_color'   => jv_demo_color( 'jvnight' ),
				'background_color_b' => jv_demo_color( 'primary' ),
			),
		),
		array(
			jv_demo_eyebrow( jv_demo_t( 'City portal' ) ),
			jv_demo_heading( sprintf( jv_demo_t( 'Discover %s' ), $city ), 'h1', $white ),
			jv_demo_text( '<p>' . sprintf( jv_demo_t( 'Culture, markets, sport and community life. Everything that is happening in %s, in one place and always up to date.' ), esc_html( $city ) ) . '</p>', $white_text ),
			jv_demo_container(
				array(
					'content_width'  => 'full',
					'flex_direction' => 'row',
					'flex_wrap'      => 'wrap',
					'flex_gap'       => jv_demo_gap( 16 ),
					'padding'        => jv_demo_box( 16, 0, 0 ),
				),
				array(
					jv_demo_button( jv_demo_t( 'Browse events' ), $events_url ),
					jv_demo_button( jv_demo_t( 'Living here' ), '#living', 'outline-light' ),
				),
				true
			),
		)
	);

	$box = function ( $icon, $title, $text ) {
		return jv_demo_container(
			array(
				'content_width'         => 'full',
				'flex_direction'        => 'column',
				'padding'               => jv_demo_box( 32, 28 ),
				'border_radius'         => jv_demo_box( 16 ),
				'background_background' => 'classic',
				'__globals__'           => array( 'background_color' => jv_demo_color( 'jvwhite' ) ),
			),
			array(
				jv_demo_widget(
					'icon-box',
					array(
						'selected_icon'                    => array(
							'value'   => $icon,
							'library' => 'fa-solid',
						),
						'title_text'                       => $title,
						'description_text'                 => $text,
						'position'                         => 'top',
						'text_align'                       => 'left',
						'title_size'                       => 'h3',
						'icon_size'                        => jv_demo_size( 34 ),
						'icon_space'                       => jv_demo_size( 18 ),
						'title_typography_typography'      => 'custom',
						'title_typography_font_family'     => 'Fraunces',
						'title_typography_font_size'       => jv_demo_size( 22 ),
						'title_typography_font_weight'     => '600',
						'description_typography_typography' => 'custom',
						'description_typography_font_size' => jv_demo_size( 16 ),
						'__globals__'                      => array(
							'primary_color'     => jv_demo_color( 'accent' ),
							'title_color'       => jv_demo_color( 'primary' ),
							'description_color' => jv_demo_color( 'text' ),
						),
					)
				),
			),
			true
		);
	};

	$living = jv_demo_container(
		array(
			'html_tag'              => 'section',
			'_element_id'           => 'living',
			'content_width'         => 'boxed',
			'flex_direction'        => 'column',
			'flex_gap'              => jv_demo_gap( 16 ),
			'padding'               => jv_demo_box( 96, 24 ),
			'padding_mobile'        => jv_demo_box( 64, 20 ),
			'background_background' => 'classic',
			'__globals__'           => array( 'background_color' => jv_demo_color( 'jvsand' ) ),
		),
		array(
			jv_demo_eyebrow( sprintf( jv_demo_t( 'Living in %s' ), $city ), 'secondary' ),
			jv_demo_heading( jv_demo_t( 'A city that is easy to get around' ), 'h2' ),
			jv_demo_text(
				'<p>' . jv_demo_t( 'Placeholder sections for the services a city portal usually links to. Swap the icons, texts and links for your own pages.' ) . '</p>',
				array(
					'typography_typography' => 'custom',
					'typography_font_size'  => jv_demo_size( 18 ),
				)
			),
			jv_demo_container(
				array(
					'content_width'            => 'full',
					'container_type'           => 'grid',
					'grid_columns_grid'        => jv_demo_size( 4, 'fr' ),
					'grid_columns_grid_tablet' => jv_demo_size( 2, 'fr' ),
					'grid_columns_grid_mobile' => jv_demo_size( 1, 'fr' ),
					'grid_rows_grid'           => jv_demo_size( 1, 'fr' ),
					'grid_gaps'                => jv_demo_gap( 24 ),
					'padding'                  => jv_demo_box( 24, 0, 0 ),
				),
				array(
					$box( 'fas fa-landmark', jv_demo_t( 'City hall' ), jv_demo_t( 'Opening hours, appointments and online services for residents.' ) ),
					$box( 'fas fa-theater-masks', jv_demo_t( 'Culture' ), jv_demo_t( 'Museums, theatres and venues, plus the full event calendar.' ) ),
					$box( 'fas fa-bus', jv_demo_t( 'Getting around' ), jv_demo_t( 'Public transport, cycling routes and parking information.' ) ),
					$box( 'fas fa-tree', jv_demo_t( 'Parks & nature' ), jv_demo_t( 'Green spaces, playgrounds and places to relax outdoors.' ) ),
				),
				true
			),
		)
	);

	$events = jv_demo_container(
		array(
			'html_tag'       => 'section',
			'content_width'  => 'boxed',
			'flex_direction' => 'column',
			'flex_gap'       => jv_demo_gap( 16 ),
			'padding'        => jv_demo_box( 96, 24 ),
			'padding_mobile' => jv_demo_box( 64, 20 ),
		),
		array(
			jv_demo_container(
				array(
					'content_width'           => 'full',
					'flex_direction'          => 'row',
					'flex_direction_mobile'   => 'column',
					'flex_justify_content'    => 'space-between',
					'flex_align_items'        => 'flex-end',
					'flex_align_items_mobile' => 'flex-start',
					'flex_gap'                => jv_demo_gap( 16 ),
					'padding'                 => jv_demo_box( 0, 0, 16 ),
				),
				array(
					jv_demo_container(
						array(
							'content_width'  => 'full',
							'flex_direction' => 'column',
							'flex_gap'       => jv_demo_gap( 12 ),
							'padding'        => jv_demo_box( 0 ),
						),
						array(
							jv_demo_eyebrow( jv_demo_t( 'Upcoming' ), 'secondary' ),
							jv_demo_heading( sprintf( jv_demo_t( "What's on in %s" ), $city ), 'h2' ),
						),
						true
					),
					jv_demo_no_shrink( jv_demo_button( jv_demo_t( 'All events' ), $events_url, 'outline-dark' ) ),
				),
				true
			),
			jv_demo_widget(
				'shortcode',
				array( 'shortcode' => '[juntavio_events limit="3" columns="3" excerpt="120"' . jv_demo_locale_attr() . ' detailurl="' . esc_url( $detail_url ) . '"]' )
			),
		)
	);

	$counter = function ( $number, $label ) {
		return jv_demo_widget(
			'counter',
			array(
				'starting_number'               => 0,
				'ending_number'                 => $number,
				'title'                         => $label,
				'thousand_separator'            => 'yes',
				'typography_number_typography'  => 'custom',
				'typography_number_font_family' => 'Fraunces',
				'typography_number_font_size'   => jv_demo_size( 64 ),
				'typography_number_font_weight' => '600',
				'typography_title_typography'   => 'custom',
				'typography_title_font_size'    => jv_demo_size( 16 ),
				'__globals__'                   => array(
					'number_color' => jv_demo_color( 'jvwhite' ),
					'title_color'  => jv_demo_color( 'jvmist' ),
				),
			)
		);
	};

	$stats_band = jv_demo_container(
		array(
			'html_tag'                 => 'section',
			'content_width'            => 'boxed',
			'container_type'           => 'grid',
			'grid_columns_grid'        => jv_demo_size( 3, 'fr' ),
			'grid_columns_grid_mobile' => jv_demo_size( 1, 'fr' ),
			'grid_rows_grid'           => jv_demo_size( 1, 'fr' ),
			'grid_gaps'                => jv_demo_gap( 32 ),
			'padding'                  => jv_demo_box( 80, 24 ),
			'background_background'    => 'classic',
			'__globals__'              => array( 'background_color' => jv_demo_color( 'primary' ) ),
		),
		array(
			$counter( $stats['events'], jv_demo_t( 'Upcoming events' ) ),
			$counter( $stats['free'], jv_demo_t( 'Free to attend' ) ),
			$counter( $stats['categories'], jv_demo_t( 'Event categories' ) ),
		)
	);

	$cta = jv_demo_container(
		array(
			'html_tag'              => 'section',
			'content_width'         => 'boxed',
			'flex_direction'        => 'column',
			'flex_align_items'      => 'center',
			'flex_gap'              => jv_demo_gap( 16 ),
			'padding'               => jv_demo_box( 96, 24 ),
			'background_background' => 'classic',
			'__globals__'           => array( 'background_color' => jv_demo_color( 'jvsand' ) ),
		),
		array(
			jv_demo_heading( jv_demo_t( 'Organising something?' ), 'h2', array( 'align' => 'center' ) ),
			jv_demo_text(
				'<p>' . jv_demo_t( 'Publish your event on Juntavio and it shows up on this site automatically.' ) . '</p>',
				array(
					'align'                 => 'center',
					'typography_typography' => 'custom',
					'typography_font_size'  => jv_demo_size( 18 ),
				)
			),
			jv_demo_button( jv_demo_t( 'Submit an event' ), 'https://juntavio.com' ),
		)
	);

	return array(
		jv_demo_header( $city, $home_url, $events_url ),
		$hero,
		$living,
		$events,
		$stats_band,
		$cta,
		jv_demo_footer( $city, $home_url, $events_url ),
	);
}

/**
 * The events page.
 *
 * @param string $city       City name.
 * @param string $home_url   Landing page URL.
 * @param string $events_url Events page URL.
 * @param string $detail_url Event detail page URL.
 * @return array<int,array>
 */
function jv_demo_events_page( $city, $home_url, $events_url, $detail_url ) {
	$hero = jv_demo_container(
		array(
			'html_tag'                  => 'section',
			'content_width'             => 'boxed',
			'flex_direction'            => 'column',
			'flex_gap'                  => jv_demo_gap( 16 ),
			'padding'                   => jv_demo_box( 88, 24, 72 ),
			'padding_mobile'            => jv_demo_box( 56, 20 ),
			'background_background'     => 'gradient',
			'background_gradient_type'  => 'linear',
			'background_gradient_angle' => jv_demo_size( 135, 'deg' ),
			'__globals__'               => array(
				'background_color'   => jv_demo_color( 'jvnight' ),
				'background_color_b' => jv_demo_color( 'primary' ),
			),
		),
		array(
			jv_demo_eyebrow( jv_demo_t( 'Event calendar' ) ),
			jv_demo_heading( sprintf( jv_demo_t( 'Events in %s' ), $city ), 'h1', array( '__globals__' => array( 'title_color' => jv_demo_color( 'jvwhite' ) ) ) ),
			jv_demo_text(
				'<p>' . jv_demo_t( 'Filter by category or date, or show only free events. Pick an event to see all the details.' ) . '</p>',
				array(
					'typography_typography' => 'custom',
					'typography_font_size'  => jv_demo_size( 19 ),
					'__globals__'           => array( 'text_color' => jv_demo_color( 'jvmist' ) ),
				)
			),
		)
	);

	$listing = jv_demo_container(
		array(
			'html_tag'       => 'section',
			'content_width'  => 'boxed',
			'flex_direction' => 'column',
			'padding'        => jv_demo_box( 64, 24, 96 ),
			'padding_mobile' => jv_demo_box( 40, 20, 64 ),
		),
		array(
			jv_demo_widget(
				'shortcode',
				array( 'shortcode' => '[juntavio_events limit="12" columns="3" excerpt="140" filters="categories,date,free"' . jv_demo_locale_attr() . ' detailurl="' . esc_url( $detail_url ) . '"]' )
			),
		)
	);

	return array(
		jv_demo_header( $city, $home_url, $events_url ),
		$hero,
		$listing,
		jv_demo_footer( $city, $home_url, $events_url ),
	);
}

/**
 * The event detail page: header, the detail view (event title as the
 * page's h1, breadcrumb back to the events page) and footer.
 *
 * @param string $city       City name.
 * @param string $home_url   Landing page URL.
 * @param string $events_url Events page URL.
 * @param string $detail_url This page's URL.
 * @return array<int,array>
 */
function jv_demo_event_page( $city, $home_url, $events_url, $detail_url ) {
	$detail = jv_demo_container(
		array(
			'html_tag'       => 'main',
			'content_width'  => 'boxed',
			'flex_direction' => 'column',
			'padding'        => jv_demo_box( 56, 24, 96 ),
			'padding_mobile' => jv_demo_box( 32, 20, 64 ),
		),
		array(
			jv_demo_widget(
				'shortcode',
				array(
					'shortcode' => '[juntavio_events limit="12" columns="3" excerpt="140"' . jv_demo_locale_attr() . ' detailheading="h1" listurl="' . esc_url( $events_url ) . '" detailurl="' . esc_url( $detail_url ) . '"]',
				)
			),
		)
	);

	return array(
		jv_demo_header( $city, $home_url, $events_url ),
		$detail,
		jv_demo_footer( $city, $home_url, $events_url ),
	);
}

/*
 * -------------------------------------------------------------------------
 * Kit (global colours, fonts, buttons)
 * -------------------------------------------------------------------------
 */

/**
 * Applies the template's global colours, fonts and button style to the
 * active Elementor kit, keeping any other kit settings.
 *
 * Colour roles follow Elementor's conventions: Primary for headings,
 * Secondary for sub-headings, Text for body copy, Accent for buttons. The
 * Juntavio Events element picks up Accent and the Primary/Accent fonts on
 * its own.
 *
 * @param string $city City name, used as the site name.
 * @return void
 */
function jv_demo_kit( $city ) {
	$kit_id = (int) get_option( 'elementor_active_kit' );
	if ( ! $kit_id ) {
		$kit_id = \Elementor\Plugin::$instance->kits_manager->create_default();
		update_option( 'elementor_active_kit', $kit_id );
	}

	$settings = get_post_meta( $kit_id, '_elementor_page_settings', true );
	$settings = is_array( $settings ) ? $settings : array();

	$font = function ( $id, $title, $family, $weight, array $extra = array() ) {
		return array_merge(
			array(
				'_id'                    => $id,
				'title'                  => $title,
				'typography_typography'  => 'custom',
				'typography_font_family' => $family,
				'typography_font_weight' => $weight,
			),
			$extra
		);
	};

	$heading_size = function ( $desktop, $tablet, $mobile ) {
		return array(
			'typography'       => 'custom',
			'font_size'        => jv_demo_size( $desktop ),
			'font_size_tablet' => jv_demo_size( $tablet ),
			'font_size_mobile' => jv_demo_size( $mobile ),
			'line_height'      => jv_demo_size( 1.15, 'em' ),
		);
	};

	$settings = array_merge(
		$settings,
		array(
			'site_name'                    => $city,
			'system_colors'                => array(
				array(
					'_id'   => 'primary',
					'title' => 'Primary',
					'color' => '#12343B',
				),
				array(
					'_id'   => 'secondary',
					'title' => 'Secondary',
					'color' => '#2D7D7A',
				),
				array(
					'_id'   => 'text',
					'title' => 'Text',
					'color' => '#33403F',
				),
				array(
					'_id'   => 'accent',
					'title' => 'Accent',
					'color' => '#B85A1E',
				),
			),
			'custom_colors'                => array(
				array(
					'_id'   => 'jvnight',
					'title' => 'Night',
					'color' => '#0C2328',
				),
				array(
					'_id'   => 'jvsand',
					'title' => 'Sand',
					'color' => '#F6F1E9',
				),
				array(
					'_id'   => 'jvmist',
					'title' => 'Mist',
					'color' => '#C9D6D4',
				),
				array(
					'_id'   => 'jvwhite',
					'title' => 'White',
					'color' => '#FFFFFF',
				),
			),
			'system_typography'            => array(
				$font( 'primary', 'Primary', 'Fraunces', '600' ),
				$font( 'secondary', 'Secondary', 'Fraunces', '500' ),
				$font(
					'text',
					'Text',
					'Inter',
					'400',
					array(
						'typography_font_size'   => jv_demo_size( 17 ),
						'typography_line_height' => jv_demo_size( 1.6, 'em' ),
					)
				),
				$font( 'accent', 'Accent', 'Inter', '600' ),
			),
			'container_width'              => jv_demo_size( 1200 ),
			'button_border_radius'         => jv_demo_box( 999 ),
			'button_padding'               => jv_demo_box( 14, 28 ),
			'button_background_background' => 'classic',
			'__globals__'                  => array(
				'body_color'                    => jv_demo_color( 'text' ),
				'body_typography_typography'    => 'globals/typography?id=text',
				'link_normal_color'             => jv_demo_color( 'secondary' ),
				'link_hover_color'              => jv_demo_color( 'accent' ),
				'h1_color'                      => jv_demo_color( 'primary' ),
				'h2_color'                      => jv_demo_color( 'primary' ),
				'h3_color'                      => jv_demo_color( 'primary' ),
				'button_typography_typography'  => 'globals/typography?id=accent',
				'button_background_color'       => jv_demo_color( 'accent' ),
				'button_hover_background_color' => jv_demo_color( 'primary' ),
				'button_text_color'             => jv_demo_color( 'jvwhite' ),
			),
		)
	);

	foreach ( array(
		'h1' => $heading_size( 64, 48, 38 ),
		'h2' => $heading_size( 42, 34, 30 ),
		'h3' => $heading_size( 24, 22, 20 ),
	) as $tag => $values ) {
		foreach ( $values as $key => $value ) {
			$settings[ $tag . '_typography_' . $key ] = $value;
		}
	}

	update_post_meta( $kit_id, '_elementor_page_settings', $settings );
}

/*
 * -------------------------------------------------------------------------
 * Run
 * -------------------------------------------------------------------------
 */

/**
 * Creates or updates an Elementor page by slug.
 *
 * @param string $slug  Page slug.
 * @param string $title Page title.
 * @return int Page id.
 */
function jv_demo_upsert_page( $slug, $title ) {
	$existing = get_page_by_path( $slug, OBJECT, 'page' );
	$postarr  = array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_name'   => $slug,
		'post_title'  => $title,
	);
	if ( $existing ) {
		$postarr['ID'] = $existing->ID;
		return (int) wp_update_post( $postarr );
	}
	return (int) wp_insert_post( $postarr );
}

/**
 * Stores Elementor data on a page and switches it to the Canvas template
 * (no theme header/footer; the page brings its own).
 *
 * @param int              $page_id  Page id.
 * @param array<int,array> $elements Top-level elements.
 * @return void
 */
function jv_demo_save_elementor( $page_id, array $elements ) {
	update_post_meta( $page_id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $page_id, '_elementor_template_type', 'wp-page' );
	update_post_meta( $page_id, '_elementor_version', ELEMENTOR_VERSION );
	update_post_meta( $page_id, '_wp_page_template', 'elementor_canvas' );
	update_post_meta( $page_id, '_elementor_data', wp_slash( wp_json_encode( $elements ) ) );
	delete_post_meta( $page_id, '_elementor_css' );
	delete_post_meta( $page_id, '_elementor_element_cache' );
}

// Theme.
if ( wp_get_theme( 'hello-biz' )->exists() ) {
	switch_theme( 'hello-biz' );
} else {
	WP_CLI::warning( 'Hello Biz is not installed; keeping the current theme.' );
}

// City name and live numbers from the API (with safe fallbacks).
$jv_city = 'Your City';
$jv_data = JV_Events_Cache::get_city();
if ( ! is_wp_error( $jv_data ) && ! empty( $jv_data['data']['name'] ) ) {
	$jv_city = (string) $jv_data['data']['name'];
} else {
	WP_CLI::warning( 'Could not read the city from the API; using "Your City".' );
}

$jv_stats = array(
	'events'     => 0,
	'free'       => 0,
	'categories' => 0,
);
$jv_all   = JV_Events_Cache::get_events( array( 'limit' => 1 ) );
$jv_free  = JV_Events_Cache::get_events(
	array(
		'limit'  => 1,
		'isFree' => 'true',
	)
);
$jv_cats  = JV_Events_Cache::get_categories( (string) JV_Events_Settings::get( 'locale' ) );
if ( ! is_wp_error( $jv_all ) ) {
	$jv_stats['events'] = (int) ( $jv_all['pagination']['total'] ?? 0 );
}
if ( ! is_wp_error( $jv_free ) ) {
	$jv_stats['free'] = (int) ( $jv_free['pagination']['total'] ?? 0 );
}
if ( ! is_wp_error( $jv_cats ) && isset( $jv_cats['data'] ) && is_array( $jv_cats['data'] ) ) {
	$jv_stats['categories'] = count( $jv_cats['data'] );
}

update_option( 'blogname', $jv_city );
if ( 'en' === $GLOBALS['jv_demo_lang'] ) {
	update_option( 'blogdescription', 'City portal' );
}

jv_demo_kit( $jv_city );

$jv_slugs     = 'de' === $GLOBALS['jv_demo_lang'] ? array( 'startseite', 'veranstaltungen', 'veranstaltung' ) : array( 'home', 'events', 'event' );
$jv_home_id   = jv_demo_upsert_page( $jv_slugs[0], jv_demo_t( 'Home' ) );
$jv_events_id = jv_demo_upsert_page( $jv_slugs[1], jv_demo_t( 'Events' ) );
$jv_detail_id = jv_demo_upsert_page( $jv_slugs[2], jv_demo_t( 'Event' ) );
// The English landing page is the front page; the German one keeps its own address.
$jv_home_url  = 'en' === $GLOBALS['jv_demo_lang'] ? home_url( '/' ) : get_permalink( $jv_home_id );
$jv_event_url = get_permalink( $jv_events_id );
$jv_detail    = get_permalink( $jv_detail_id );

jv_demo_save_elementor( $jv_home_id, jv_demo_landing( $jv_city, $jv_home_url, $jv_event_url, $jv_stats, $jv_detail ) );
jv_demo_save_elementor( $jv_events_id, jv_demo_events_page( $jv_city, $jv_home_url, $jv_event_url, $jv_detail ) );
jv_demo_save_elementor( $jv_detail_id, jv_demo_event_page( $jv_city, $jv_home_url, $jv_event_url, $jv_detail ) );

if ( 'en' === $GLOBALS['jv_demo_lang'] ) {
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $jv_home_id );
}

// Site-wide Juntavio Events tokens, set the way a site owner on Elementor
// Free would: in Appearance > Customize > Additional CSS. They style the
// listings only; the detail page keeps the plugin's default look.
wp_update_custom_css_post(
	"/* Juntavio Events: match the city template's rounded cards and pill buttons (listings only). */\n"
	. ".jv-events:not(:has(.jv-events__detail)) {\n"
	. "\t--jv-radius: 16px;\n"
	. "\t--jv-button-radius: 999px;\n"
	. "\t--jv-card-bg: #fff;\n"
	. "\t--jv-border-color: rgba(18, 52, 59, 0.1);\n"
	. "\t--jv-card-padding: 1.25em;\n"
	. "\t--jv-image-ratio: 3 / 2;\n"
	. "}\n"
);

\Elementor\Plugin::$instance->files_manager->clear_cache();

WP_CLI::success(
	sprintf(
		'City template for %s is ready: %s (landing), %s (events) and %s (event detail).',
		$jv_city,
		$jv_home_url,
		$jv_event_url,
		$jv_detail
	)
);
