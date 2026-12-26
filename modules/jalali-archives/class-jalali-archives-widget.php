<?php
/**
 * Jalali Archives classic widget.
 *
 * @package Optikit
 */

namespace Optikit\Modules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The same list as the block, for classic themes and widget areas.
 */
final class Jalali_Archives_Widget extends \WP_Widget {

	/**
	 * Creates the widget.
	 */
	public function __construct() {
		parent::__construct(
			'optikit_jalali_archives',
			__( 'Jalali Archives', 'optikit' ),
			array(
				'description'           => __( 'Jalali months that have posts, with links.', 'optikit' ),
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
		$list = Jalali_Archives::render_list( ! empty( $instance['count'] ), isset( $instance['limit'] ) ? absint( $instance['limit'] ) : 0 );
		if ( '' === $list ) {
			return;
		}
		$title = isset( $instance['title'] ) ? (string) $instance['title'] : '';
		/** This filter is documented in wp-includes/widgets/class-wp-widget-pages.php */
		$title = (string) apply_filters( 'widget_title', $title, $instance, $this->id_base );
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme markup.
		if ( '' !== $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme markup.
		}
		echo $list; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render_list().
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
		$limit = isset( $instance['limit'] ) ? absint( $instance['limit'] ) : 0;
		$count = ! isset( $instance['count'] ) || ! empty( $instance['count'] );
		echo '<p><label for="' . esc_attr( $this->get_field_id( 'title' ) ) . '">' . esc_html__( 'Title:', 'optikit' ) . '</label> ';
		echo '<input class="widefat" type="text" id="' . esc_attr( $this->get_field_id( 'title' ) ) . '" name="' . esc_attr( $this->get_field_name( 'title' ) ) . '" value="' . esc_attr( $title ) . '"></p>';
		echo '<p><input type="checkbox" class="checkbox" id="' . esc_attr( $this->get_field_id( 'count' ) ) . '" name="' . esc_attr( $this->get_field_name( 'count' ) ) . '" value="1"' . checked( $count, true, false ) . '> ';
		echo '<label for="' . esc_attr( $this->get_field_id( 'count' ) ) . '">' . esc_html__( 'Show post counts', 'optikit' ) . '</label></p>';
		echo '<p><label for="' . esc_attr( $this->get_field_id( 'limit' ) ) . '">' . esc_html__( 'Number of months (0 = all):', 'optikit' ) . '</label> ';
		echo '<input class="tiny-text" type="number" dir="ltr" min="0" max="120" step="1" id="' . esc_attr( $this->get_field_id( 'limit' ) ) . '" name="' . esc_attr( $this->get_field_name( 'limit' ) ) . '" value="' . esc_attr( (string) $limit ) . '"></p>';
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
			'count' => empty( $new_instance['count'] ) ? 0 : 1,
			'limit' => min( 120, isset( $new_instance['limit'] ) ? absint( $new_instance['limit'] ) : 0 ),
		);
	}
}
