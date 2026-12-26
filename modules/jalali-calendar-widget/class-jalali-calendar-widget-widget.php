<?php
/**
 * Jalali Calendar classic widget.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The same calendar as the block, for classic themes and widget areas.
 */
final class Jalali_Calendar_Widget_Widget extends \WP_Widget {

	/**
	 * Creates the widget.
	 */
	public function __construct() {
		parent::__construct(
			'optikit_jalali_calendar',
			__( 'Jalali Calendar', 'optikit' ),
			array(
				'description'           => __( 'A Jalali month calendar that links the days with posts.', 'optikit' ),
				'show_instance_in_rest' => true,
			)
		);
	}

	/**
	 * Front-end output.
	 *
	 * @param array<string, mixed> $args     Sidebar arguments (theme markup).
	 * @param array<string, mixed> $instance Settings.
	 * @return void
	 */
	public function widget( $args, $instance ) {
		wp_enqueue_style( 'optikit-jalali-calendar' );
		$title = isset( $instance['title'] ) ? (string) $instance['title'] : '';
		/** This filter is documented in wp-includes/widgets/class-wp-widget-pages.php */
		$title = (string) apply_filters( 'widget_title', $title, $instance, $this->id_base );
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme markup.
		if ( '' !== $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme markup.
		}
		echo Jalali_Calendar_Widget::render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render().
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme markup.
	}

	/**
	 * Settings form.
	 *
	 * @param array<string, mixed> $instance Settings.
	 * @return string
	 */
	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? (string) $instance['title'] : '';
		echo '<p><label for="' . esc_attr( $this->get_field_id( 'title' ) ) . '">' . esc_html__( 'Title:', 'optikit' ) . '</label> ';
		echo '<input class="widefat" type="text" id="' . esc_attr( $this->get_field_id( 'title' ) ) . '" name="' . esc_attr( $this->get_field_name( 'title' ) ) . '" value="' . esc_attr( $title ) . '"></p>';
		return '';
	}

	/**
	 * Sanitizes the settings.
	 *
	 * @param array<string, mixed> $new_instance New settings.
	 * @param array<string, mixed> $old_instance Old settings.
	 * @return array<string, mixed>
	 */
	public function update( $new_instance, $old_instance ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP_Widget signature.
		return array(
			'title' => sanitize_text_field( isset( $new_instance['title'] ) ? (string) $new_instance['title'] : '' ),
		);
	}
}
