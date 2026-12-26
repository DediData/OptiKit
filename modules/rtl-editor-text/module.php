<?php
/**
 * LTR Text Tab: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'        => 'rtl-editor-text',
	'class'     => 'Optikit\\Modules\\Rtl_Editor_Text',
	'file'      => __DIR__ . '/class-rtl-editor-text.php',
	'category'  => 'editor',
	// Any right-to-left language (Optikit\Core\Languages::RTL).
	'languages' => array( 'rtl' ),
	'contexts'  => array( 'admin' ),
	'labels'    => static function (): array {
		return array(
			'name'        => __( 'Left-to-Right Text Tab', 'optikit' ),
			'description' => __( 'In right-to-left admin languages, writes the Text (HTML) tab of the classic editor from left to right, so HTML code is easy to read and edit. The Visual tab and the block editor are not changed.', 'optikit' ),
		);
	},
);
