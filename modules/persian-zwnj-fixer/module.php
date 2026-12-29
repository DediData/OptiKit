<?php
/**
 * Persian Half-Space (ZWNJ) Fixer: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$optikit_areas = array( 'content', 'titles', 'excerpts', 'comments', 'terms' );
$optikit_rules = array( 'prefixes', 'plurals', 'comparatives', 'endings', 'cleanup' );
// "comparatives" is off by default (ADR-0051): تر alone also means "wet", so it cannot be joined safely everywhere.
$optikit_default_rules = array( 'prefixes', 'plurals', 'endings', 'cleanup' );

return array(
	'id'        => 'persian-zwnj-fixer',
	'class'     => 'Optikit\\Modules\\Persian_Zwnj_Fixer',
	'file'      => __DIR__ . '/class-persian-zwnj-fixer.php',
	'category'  => 'localization',
	'subgroup'  => 'letters',
	'languages' => array( 'fa' ),
	'docs_url'  => 'https://github.com/DediData/OptiKit/blob/main/docs/DEVELOPER_API.md',
	// Front-end output only (ADR-0024).
	'contexts'  => array( 'frontend' ),
	'settings'  => array(
		'areas' => array(
			'type'    => 'multiselect',
			'choices' => $optikit_areas,
			'default' => array( 'content', 'titles', 'excerpts' ),
		),
		'rules' => array(
			'type'    => 'multiselect',
			'choices' => $optikit_rules,
			'default' => $optikit_default_rules,
		),
	),
	'labels'    => static function (): array {
		return array(
			'name'        => __( 'Persian Half-Space (ZWNJ) Fixer', 'optikit' ),
			'description' => __( 'Shows common Persian words with a half-space (ZWNJ) instead of a space, for example "می شود" as "می‌شود" and "کتاب ها" as "کتاب‌ها", in the text visitors see. Your saved content, links, attributes and code are not changed.', 'optikit' ),
			'settings'    => array(
				'areas' => __( 'Where to fix half-spaces', 'optikit' ),
				'rules' => __( 'Fixes', 'optikit' ),
			),
			'choices'     => array(
				'areas' => array(
					'content'  => __( 'Post and page content', 'optikit' ),
					'titles'   => __( 'Titles (posts, menus, archive headings)', 'optikit' ),
					'excerpts' => __( 'Excerpts', 'optikit' ),
					'comments' => __( 'Comments and comment authors', 'optikit' ),
					'terms'    => __( 'Categories and tags', 'optikit' ),
				),
				'rules' => array(
					'prefixes'     => __( 'می / نمی before verbs: می شود → می‌شود', 'optikit' ),
					'plurals'      => __( 'ها / های after words: کتاب ها → کتاب‌ها, کتاب های → کتاب‌های', 'optikit' ),
					'comparatives' => __( 'تر / ترین: بزرگ تر → بزرگ‌تر, بزرگ ترین → بزرگ‌ترین', 'optikit' ),
					'endings'      => __( 'ام / ای / ایم / اید / اند after ه: رفته ام → رفته‌ام, خانه ای → خانه‌ای', 'optikit' ),
					'cleanup'      => __( 'Remove spaces around half-spaces and repeated half-spaces', 'optikit' ),
				),
			),
			'help'        => array(
				'rules' => __( 'The fixes are conservative: only these common patterns between Persian letters, inside one piece of text. Words split by formatting (bold, links) are left as they are. "تر / ترین" is off by default because تر alone also means "wet" (دستمال تر).', 'optikit' ),
			),
		);
	},
);
