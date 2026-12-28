<?php
/**
 * User profile › Refund bank details (store managers only; loaded only there).
 *
 * @package Optikit
 *
 * @var \Optikit\Modules\Refund_Bank_Details $module  Module.
 * @var array<string, string>                $details Saved details.
 */

use Optikit\Modules\Refund_Bank_Details;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h2 id="optikit-refund-bank-details"><?php esc_html_e( 'Refund bank details', 'optikit' ); ?></h2>
<p class="description"><?php esc_html_e( 'The bank account refunds of this customer are paid to. Visible only to users who manage WooCommerce. Empty a field to remove it.', 'optikit' ); ?></p>
<table class="form-table" role="presentation">
	<?php foreach ( array_keys( Refund_Bank_Details::META ) as $optikit_field ) : ?>
		<?php
		$optikit_id    = 'optikit_refund_' . $optikit_field;
		$optikit_value = isset( $details[ $optikit_field ] ) ? Refund_Bank_Details::display( $optikit_field, $details[ $optikit_field ], true ) : '';
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $optikit_id ); ?>"><?php echo esc_html( Refund_Bank_Details::title( $optikit_field ) ); ?></label></th>
			<td>
				<?php if ( 'holder' === $optikit_field ) : ?>
					<input type="text" class="regular-text" id="<?php echo esc_attr( $optikit_id ); ?>" name="<?php echo esc_attr( $optikit_id ); ?>" value="<?php echo esc_attr( $optikit_value ); ?>" dir="auto" maxlength="100" autocomplete="off">
				<?php else : ?>
					<input type="text" class="regular-text code" id="<?php echo esc_attr( $optikit_id ); ?>" name="<?php echo esc_attr( $optikit_id ); ?>" value="<?php echo esc_attr( $optikit_value ); ?>" dir="ltr" maxlength="40" spellcheck="false" autocomplete="off" placeholder="<?php echo esc_attr( 'sheba' === $optikit_field ? 'IR00 0000 0000 0000 0000 0000 00' : '0000 0000 0000 0000' ); ?>">
				<?php endif; ?>
			</td>
		</tr>
	<?php endforeach; ?>
</table>
<input type="hidden" name="optikit_refund_profile" value="1">
