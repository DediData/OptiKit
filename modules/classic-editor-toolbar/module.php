<?php
/**
 * Classic Editor Toolbar: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'classic-editor-toolbar',
	'class'    => 'Optikit\\Modules\\Classic_Editor_Toolbar',
	'file'     => __DIR__ . '/class-classic-editor-toolbar.php',
	'category' => 'editor',
	// The classic editor runs on admin screens only; nothing on the front end (R158, ADR-0063).
	'contexts' => array( 'admin' ),
	'docs_url' => 'https://github.com/DediData/OptiKit/blob/main/docs/adr/0063-classic-editor-toolbar.md',
	'settings' => array(
		'preset'    => array(
			'type'    => 'select',
			'choices' => array( 'minimal', 'standard', 'full', 'custom' ),
			'default' => 'standard',
		),
		'features'  => array(
			'type'    => 'multiselect',
			'choices' => \Optikit\Editor\Toolbar::feature_ids(),
			'default' => \Optikit\Editor\Toolbar::PRESETS['standard'],
			'show_if' => array( 'preset' => 'custom' ),
		),
		'show_rows' => array(
			'type'    => 'bool',
			'default' => true,
		),
		'scope'     => array(
			'type'    => 'select',
			'choices' => array( 'content', 'admin' ),
			'default' => 'content',
		),
	),
	// Another toolbar plugin active (R159) or a TinyMCE version mismatch (R156): say so, also while the module is off.
	'card'     => static function ( bool $enabled = true ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Shown on and off.
		$card = \Optikit\Editor\Overlap::card( 'classic-editor-toolbar' );
		if ( ! isset( $card['note'] ) ) {
			$note = \Optikit\Editor\Toolbar::version_note();
			if ( '' !== $note ) {
				$card['note'] = $note;
			}
		}
		return $card;
	},
	'labels'   => static function (): array {
		return array(
			'name'        => __( 'Classic Editor Toolbar', 'optikit' ),
			'description' => __( 'Adds the missing buttons to the classic editor: tables, search and replace, font family and size, background colour, text direction, anchors, a table of contents, code samples, date and time, non-breaking spaces, visual blocks and characters, source code and print. Uses only official TinyMCE plugins of the version WordPress ships, and keeps the buttons of other plugins.', 'optikit' ),
			'settings'    => array(
				'preset'    => __( 'Buttons', 'optikit' ),
				'features'  => __( 'Choose the buttons', 'optikit' ),
				'show_rows' => __( 'Always show all toolbar rows', 'optikit' ),
				'scope'     => __( 'Where', 'optikit' ),
			),
			'choices'     => array(
				'preset'   => array(
					'minimal'  => __( 'Minimal: tables, search and replace, basic formatting', 'optikit' ),
					'standard' => __( 'Standard: adds fonts, text direction, anchors, code samples and more', 'optikit' ),
					'full'     => __( 'Full: every button', 'optikit' ),
					'custom'   => __( 'Custom', 'optikit' ),
				),
				'features' => array(
					'underline'      => __( 'Underline', 'optikit' ),
					'alignjustify'   => __( 'Justify', 'optikit' ),
					'backcolor'      => __( 'Background colour', 'optikit' ),
					'subsup'         => __( 'Subscript and superscript', 'optikit' ),
					'directionality' => __( 'Left to right / right to left', 'optikit' ),
					'fonts'          => __( 'Font family and font size', 'optikit' ),
					'importcss'      => __( 'Formats menu with the theme\'s editor styles', 'optikit' ),
					'advlist'        => __( 'List styles (numbers, letters, bullets)', 'optikit' ),
					'table'          => __( 'Tables', 'optikit' ),
					'anchor'         => __( 'Anchors', 'optikit' ),
					'toc'            => __( 'Table of contents', 'optikit' ),
					'codesample'     => __( 'Code samples', 'optikit' ),
					'insertdatetime' => __( 'Date and time', 'optikit' ),
					'nonbreaking'    => __( 'Non-breaking space', 'optikit' ),
					'pagebreak'      => __( 'Page break', 'optikit' ),
					'searchreplace'  => __( 'Search and replace', 'optikit' ),
					'visualblocks'   => __( 'Show blocks', 'optikit' ),
					'visualchars'    => __( 'Show invisible characters', 'optikit' ),
					'code'           => __( 'Source code', 'optikit' ),
					'print'          => __( 'Print', 'optikit' ),
					'contextmenu'    => __( 'Right-click menu for links and tables', 'optikit' ),
				),
				'scope'    => array(
					'content' => __( 'The content editor of posts, pages and other post types', 'optikit' ),
					'admin'   => __( 'Every full classic editor in the admin', 'optikit' ),
				),
			),
			'help'        => array(
				'preset'    => __( 'New buttons are added after the existing ones; buttons of WordPress and of other plugins are kept in their place. Code samples are saved as plain preformatted code: they are highlighted in the editor only, not on your site, unless your theme highlights code. Fonts chosen in OptiKit\'s font modules are listed first in the font list; text set in one of them shows in that font on your site only when the font module is also used for the front end.', 'optikit' ),
				'features'  => __( 'The right-click menu replaces the browser\'s own menu inside the editor; hold Ctrl while right-clicking for the browser\'s menu (for example spelling suggestions).', 'optikit' ),
				'show_rows' => __( 'When off, the second and third rows follow WordPress\'s Toolbar Toggle button.', 'optikit' ),
				'scope'     => __( 'Used wherever posts of any type are edited in the classic editor (also with Editor Switcher or the Classic Editor plugin). Small editors with a reduced toolbar, the Classic block inside the block editor and editors on the front end are never changed.', 'optikit' ),
			),
		);
	},
);
