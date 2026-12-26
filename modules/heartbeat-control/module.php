<?php
/**
 * Heartbeat Control: module metadata (read without loading the module class).
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id'       => 'heartbeat-control',
	'class'    => 'Optikit\\Modules\\Heartbeat_Control',
	'file'     => __DIR__ . '/class-heartbeat-control.php',
	'category' => 'performance',
	// The Heartbeat settings are printed with the page (front end or admin screen).
	'contexts' => array( 'frontend', 'admin' ),
	'settings' => array(
		'frontend'          => array(
			'type'    => 'select',
			'choices' => array( 'default', 'disable', 'custom' ),
			'default' => 'default',
			'section' => 'frontend',
		),
		'frontend_interval' => array(
			'type'    => 'int',
			'default' => 60,
			'min'     => 15,
			'max'     => 300,
			'section' => 'frontend',
			'show_if' => array( 'frontend' => 'custom' ),
		),
		'admin'             => array(
			'type'    => 'select',
			'choices' => array( 'default', 'disable', 'custom' ),
			'default' => 'default',
			'section' => 'admin',
		),
		'admin_interval'    => array(
			'type'    => 'int',
			'default' => 60,
			'min'     => 15,
			'max'     => 300,
			'section' => 'admin',
			'show_if' => array( 'admin' => 'custom' ),
		),
		'editor'            => array(
			'type'    => 'select',
			'choices' => array( 'default', 'custom' ),
			'default' => 'default',
			'section' => 'editor',
		),
		'editor_interval'   => array(
			'type'    => 'int',
			'default' => 30,
			'min'     => 15,
			'max'     => 120,
			'section' => 'editor',
			'show_if' => array( 'editor' => 'custom' ),
		),
	),
	'labels'   => static function (): array {
		$mode = array(
			'default' => __( 'Leave as is', 'optikit' ),
			'disable' => __( 'Turn off', 'optikit' ),
			'custom'  => __( 'Set the interval', 'optikit' ),
		);
		return array(
			'name'        => __( 'Heartbeat Control', 'optikit' ),
			'description' => __( 'Controls the WordPress Heartbeat, the background requests a page sends every 15–60 seconds, separately for the front end, the admin screens and the post editor. Fewer requests mean less server load.', 'optikit' ),
			'sections'    => array(
				'frontend' => __( 'Front end', 'optikit' ),
				'admin'    => __( 'Admin screens (dashboard and other pages)', 'optikit' ),
				'editor'   => __( 'Post editor', 'optikit' ),
			),
			'settings'    => array(
				'frontend'          => __( 'Heartbeat on the front end', 'optikit' ),
				'frontend_interval' => __( 'Interval in seconds (15–300)', 'optikit' ),
				'admin'             => __( 'Heartbeat on admin screens', 'optikit' ),
				'admin_interval'    => __( 'Interval in seconds (15–300)', 'optikit' ),
				'editor'            => __( 'Heartbeat in the post editor', 'optikit' ),
				'editor_interval'   => __( 'Interval in seconds (15–120)', 'optikit' ),
			),
			'choices'     => array(
				'frontend' => $mode,
				'admin'    => $mode,
				'editor'   => array(
					'default' => $mode['default'],
					'custom'  => $mode['custom'],
				),
			),
			'help'        => array(
				'admin'    => __( 'Turning it off on admin screens also turns off the "session expired" login prompt and live updates of plugins such as stores or forms.', 'optikit' ),
				'editor'   => __( 'The editor cannot be turned off: autosave and post locking (warning when someone else edits the same post) need the Heartbeat. At most 120 seconds, because post locks expire after 150 seconds.', 'optikit' ),
				'frontend' => __( 'Most sites do not use the Heartbeat on the front end; turning it off is usually safe.', 'optikit' ),
			),
		);
	},
);
