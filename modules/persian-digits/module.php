<?php
/**
 * Persian Digits: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$optikit_areas = array( 'content', 'titles', 'excerpts', 'comments', 'terms', 'comment_counts', 'document_title' );

return array(
	'id'        => 'persian-digits',
	'class'     => 'Optikit\\Modules\\Persian_Digits',
	'file'      => __DIR__ . '/class-persian-digits.php',
	'category'  => 'localization',
	'subgroup'  => 'digits',
	'languages' => array( 'fa' ),
	'docs_url'  => 'https://github.com/DediData/OptiKit/blob/main/docs/DEVELOPER_API.md',
	// Front-end output only (ADR-0024).
	'contexts'  => array( 'frontend' ),
	'settings'  => array(
		'areas'      => array(
			'type'    => 'multiselect',
			'choices' => $optikit_areas,
			'default' => $optikit_areas,
		),
		'separators' => array(
			'type'    => 'bool',
			'default' => false,
		),
	),
	'labels'    => static function (): array {
		return array(
			'name'        => __( 'Persian Digits', 'optikit' ),
			'description' => __( 'Shows numbers with Persian digits (۰۱۲۳۴۵۶۷۸۹) on your site: in posts, titles, excerpts, comments, categories and tags, comment counts and the browser tab title. Only visible text changes; links, attributes, code and your saved content stay as they are.', 'optikit' ),
			'settings'    => array(
				'areas'      => __( 'Where to show Persian digits', 'optikit' ),
				'separators' => __( 'Use the Persian decimal (٫) and thousands (٬) separators', 'optikit' ),
			),
			'choices'     => array(
				'areas' => array(
					'content'        => __( 'Post and page content', 'optikit' ),
					'titles'         => __( 'Titles (posts, menus, archive headings)', 'optikit' ),
					'excerpts'       => __( 'Excerpts', 'optikit' ),
					'comments'       => __( 'Comments and comment authors', 'optikit' ),
					'terms'          => __( 'Categories and tags', 'optikit' ),
					'comment_counts' => __( 'Comment counts', 'optikit' ),
					'document_title' => __( 'Browser tab title', 'optikit' ),
				),
			),
			'help'        => array(
				'separators' => __( 'For example 1,234.5 becomes ۱٬۲۳۴٫۵. Numbers with more than one dot, such as versions (1.2.3) or IP addresses, keep their dots.', 'optikit' ),
			),
		);
	},
);
