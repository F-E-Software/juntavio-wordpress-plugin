<?php
// This file is generated. Do not modify it manually.
return array(
	'my-plugin' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'juntavio/events',
		'version' => '0.1.0',
		'title' => 'Juntavio Events',
		'category' => 'widgets',
		'icon' => 'calendar-alt',
		'description' => 'Display events from the Juntavio API as a responsive grid.',
		'keywords' => array(
			'events',
			'juntavio',
			'calendar'
		),
		'example' => array(
			
		),
		'supports' => array(
			'html' => false,
			'align' => array(
				'wide',
				'full'
			)
		),
		'attributes' => array(
			'limit' => array(
				'type' => 'number',
				'default' => 6
			),
			'filterByCategory' => array(
				'type' => 'boolean',
				'default' => false
			),
			'categories' => array(
				'type' => 'string',
				'default' => ''
			),
			'dateFilter' => array(
				'type' => 'string',
				'default' => ''
			),
			'isFree' => array(
				'type' => 'boolean',
				'default' => false
			),
			'sort' => array(
				'type' => 'string',
				'default' => 'date'
			),
			'locale' => array(
				'type' => 'string',
				'default' => ''
			),
			'excerptLength' => array(
				'type' => 'number',
				'default' => 0
			),
			'showImage' => array(
				'type' => 'boolean',
				'default' => true
			),
			'columns' => array(
				'type' => 'number',
				'default' => 3
			),
			'enableDetail' => array(
				'type' => 'boolean',
				'default' => true
			),
			'userFilters' => array(
				'type' => 'array',
				'items' => array(
					'type' => 'string'
				),
				'default' => array(
					
				)
			)
		),
		'textdomain' => 'my-plugin',
		'editorScript' => 'file:./index.js',
		'editorStyle' => array(
			'file:./index.css',
			'juntavio-events'
		),
		'render' => 'file:./render.php'
	)
);
