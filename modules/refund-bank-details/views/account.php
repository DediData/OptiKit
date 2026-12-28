<?php
/**
 * My Account › Refund bank details (loaded only on this endpoint).
 *
 * @package Optikit
 *
 * @var \Optikit\Modules\Refund_Bank_Details $module       Module.
 * @var array<string, string>                $details      Saved details.
 * @var array<string, bool>                  $fields       Field => required.
 * @var array<string, string|null>           $typed        Values typed in a form that failed validation.
 */

use Optikit\Modules\Refund_Bank_Details;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$optikit_button = 'button' . ( function_exists( 'wc_wp_theme_get_element_class_name' ) && '' !== wc_wp_theme_get_element_class_name( 'button' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '' );
?>
<div class="optikit-refund-details optikit-refund-account">
	<p><?php esc_html_e( 'If we need to refund a payment, we transfer the money to this bank account. You enter it once; it is used for all your orders until you change it.', 'optikit' ); ?></p>
	<?php if ( array() !== $details ) : ?>
		<table class="woocommerce-table shop_table optikit-refund-details__table">
			<tbody>
			<?php foreach ( $details as $optikit_field => $optikit_value ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( Refund_Bank_Details::title( $optikit_field ) ); ?></th>
					<td><bdi dir="<?php echo esc_attr( 'holder' === $optikit_field ? 'auto' : 'ltr' ); ?>"><?php echo esc_html( Refund_Bank_Details::display( $optikit_field, $optikit_value, false ) ); ?></bdi></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php else : ?>
		<p class="woocommerce-info"><?php esc_html_e( 'You have not saved bank details for refunds yet.', 'optikit' ); ?></p>
	<?php endif; ?>

	<form method="post" class="woocommerce-EditAccountForm optikit-refund-account__form" novalidate>
		<h3><?php echo esc_html( array() === $details ? __( 'Add bank details for refunds', 'optikit' ) : __( 'Change bank details', 'optikit' ) ); ?></h3>
		<?php if ( array() !== $details ) : ?>
			<p class="description"><?php esc_html_e( 'For security, saved numbers are not shown in full. Type a new number to replace one; leave a number field empty to keep it.', 'optikit' ); ?></p>
		<?php endif; ?>
		<?php
		foreach ( $fields as $optikit_field => $optikit_required ) {
			$optikit_value = '';
			if ( null !== $typed[ $optikit_field ] ) {
				$optikit_value = (string) $typed[ $optikit_field ];
			} elseif ( 'holder' === $optikit_field && isset( $details['holder'] ) ) {
				$optikit_value = $details['holder'];
			}
			$optikit_args = $module->input_args( $optikit_field, $optikit_required && ! isset( $details[ $optikit_field ] ), $module->label( $optikit_field ) );
			if ( 'holder' !== $optikit_field && isset( $details[ $optikit_field ] ) ) {
				$optikit_args['placeholder'] = Refund_Bank_Details::display( $optikit_field, $details[ $optikit_field ], false );
			}
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- woocommerce_form_field() escapes its output.
			echo woocommerce_form_field( 'optikit_refund_' . $optikit_field, $optikit_args, $optikit_value );
		}
		wp_nonce_field( 'optikit_refund_account', 'optikit_refund_nonce' );
		?>
		<p class="optikit-refund-account__actions">
			<button type="submit" class="<?php echo esc_attr( $optikit_button ); ?>" name="optikit_refund_account" value="save"><?php esc_html_e( 'Save bank details', 'optikit' ); ?></button>
			<?php if ( array() !== $details ) : ?>
				<button type="submit" class="<?php echo esc_attr( $optikit_button ); ?> optikit-refund-account__remove" name="optikit_refund_account" value="remove" formnovalidate><?php esc_html_e( 'Remove my bank details', 'optikit' ); ?></button>
			<?php endif; ?>
		</p>
	</form>
</div>
