<?php
/**
 * Order screen › Refund bank details meta box (loaded only on order screens).
 *
 * @package Optikit
 *
 * @var \Optikit\Modules\Refund_Bank_Details                          $module    Module.
 * @var \WC_Order                                                     $order     Order.
 * @var bool                                                          $full      Full values and actions (manage_woocommerce).
 * @var array{source: string, details: array<string, string>}         $found     Details and where they are stored.
 * @var array<int, array<string, mixed>>                              $transfers Transfer records.
 */

use Optikit\I18n\Iran_Bank;
use Optikit\I18n\Jalali;
use Optikit\Modules\Refund_Bank_Details;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$optikit_details  = $found['details'];
$optikit_customer = (int) $order->get_customer_id();
$optikit_dests    = Refund_Bank_Details::destinations( $optikit_details );
$optikit_jalali   = Refund_Bank_Details::jalali_input();
$optikit_today    = current_datetime();

/**
 * Prints the date, destination, reference and note fields of a transfer.
 *
 * @param string $prefix Id prefix.
 * @return void
 */
$optikit_fields = static function ( string $prefix ) use ( $optikit_dests, $optikit_jalali, $optikit_today ): void {
	echo '<p class="optikit-refund-box__row"><span class="optikit-refund-box__label">' . esc_html__( 'Transfer date', 'optikit' ) . '</span>';
	if ( $optikit_jalali ) {
		$j = Jalali::from_gregorian( (int) $optikit_today->format( 'Y' ), (int) $optikit_today->format( 'n' ), (int) $optikit_today->format( 'j' ) );
		echo '<span class="optikit-refund-box__date">';
		echo '<input type="text" inputmode="numeric" dir="ltr" size="2" maxlength="2" data-optikit-field="jd" value="' . esc_attr( (string) $j[2] ) . '" aria-label="' . esc_attr__( 'Day', 'optikit' ) . '">';
		echo '<select data-optikit-field="jm" aria-label="' . esc_attr__( 'Month', 'optikit' ) . '">';
		for ( $m = 1; $m <= 12; $m++ ) {
			echo '<option value="' . esc_attr( (string) $m ) . '"' . selected( $m, $j[1], false ) . '>' . esc_html( Jalali::month_name( $m ) ) . '</option>';
		}
		echo '</select>';
		echo '<input type="text" inputmode="numeric" dir="ltr" size="4" maxlength="4" data-optikit-field="jy" value="' . esc_attr( (string) $j[0] ) . '" aria-label="' . esc_attr__( 'Year', 'optikit' ) . '">';
		echo '</span>';
	} else {
		echo '<input type="date" dir="ltr" data-optikit-field="date" value="' . esc_attr( $optikit_today->format( 'Y-m-d' ) ) . '" aria-label="' . esc_attr__( 'Transfer date', 'optikit' ) . '">';
	}
	echo '</p>';
	echo '<p class="optikit-refund-box__row"><label class="optikit-refund-box__label" for="' . esc_attr( $prefix . '-dest' ) . '">' . esc_html__( 'Transferred to', 'optikit' ) . '</label>';
	echo '<select id="' . esc_attr( $prefix . '-dest' ) . '" data-optikit-field="dest" class="optikit-refund-box__dest">';
	foreach ( $optikit_dests as $key => $dest ) {
		echo '<option value="' . esc_attr( $key ) . '">' . esc_html( Refund_Bank_Details::title( $key ) . ': ' . Iran_Bank::format( $dest['value'] ) ) . '</option>';
	}
	echo '<option value="other">' . esc_html__( 'Another account…', 'optikit' ) . '</option>';
	echo '</select>';
	echo '<input type="text" dir="ltr" maxlength="64" spellcheck="false" data-optikit-field="dest_other" class="optikit-refund-box__other" placeholder="' . esc_attr__( 'Sheba or card number', 'optikit' ) . '" aria-label="' . esc_attr__( 'Sheba or card number', 'optikit' ) . '"' . ( array() === $optikit_dests ? '' : ' hidden' ) . '>';
	echo '</p>';
	echo '<p class="optikit-refund-box__row"><label class="optikit-refund-box__label" for="' . esc_attr( $prefix . '-ref' ) . '">' . esc_html__( 'Bank reference number', 'optikit' ) . '</label>';
	echo '<input type="text" id="' . esc_attr( $prefix . '-ref' ) . '" dir="ltr" maxlength="64" spellcheck="false" data-optikit-field="ref"></p>';
	echo '<p class="optikit-refund-box__row"><label class="optikit-refund-box__label" for="' . esc_attr( $prefix . '-note' ) . '">' . esc_html__( 'Note', 'optikit' ) . '</label>';
	echo '<textarea id="' . esc_attr( $prefix . '-note' ) . '" rows="2" maxlength="500" data-optikit-field="note" dir="auto"></textarea></p>';
};
?>
<div class="optikit-refund-box" data-order="<?php echo esc_attr( (string) $order->get_id() ); ?>" data-nonce="<?php echo esc_attr( $full ? wp_create_nonce( 'optikit_refund_transfer_' . $order->get_id() ) : '' ); ?>">
	<p class="optikit-refund-box__source">
		<?php
		if ( 'account' === $found['source'] ) {
			esc_html_e( 'Saved on the customer\'s account; changes there apply to all orders.', 'optikit' );
			if ( $full && current_user_can( 'edit_user', $optikit_customer ) ) {
				echo ' <a href="' . esc_url( get_edit_user_link( $optikit_customer ) . '#optikit-refund-bank-details' ) . '">' . esc_html__( 'Edit in the customer\'s profile', 'optikit' ) . '</a>';
			}
		} else {
			esc_html_e( 'Guest order: given with this order.', 'optikit' );
		}
		?>
	</p>
	<?php if ( array() === $optikit_details ) : ?>
		<p class="optikit-refund-box__empty"><?php echo esc_html( 'account' === $found['source'] ? __( 'The customer has not saved bank details yet.', 'optikit' ) : __( 'None given.', 'optikit' ) ); ?></p>
	<?php else : ?>
		<table class="widefat striped optikit-refund-box__details">
			<tbody>
			<?php foreach ( $optikit_details as $optikit_field => $optikit_value ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( Refund_Bank_Details::title( $optikit_field ) ); ?></th>
					<td>
						<bdi dir="<?php echo esc_attr( 'holder' === $optikit_field ? 'auto' : 'ltr' ); ?>" class="optikit-refund-box__value"><?php echo esc_html( Refund_Bank_Details::display( $optikit_field, $optikit_value, $full ) ); ?></bdi>
						<?php if ( $full ) : ?>
							<button type="button" class="button button-small optikit-refund-copy" data-copy="<?php echo esc_attr( $optikit_value ); ?>"><?php esc_html_e( 'Copy', 'optikit' ); ?></button>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<?php if ( $full && 'order' === $found['source'] ) : ?>
		<details class="optikit-refund-box__edit">
			<summary><?php esc_html_e( 'Edit bank details', 'optikit' ); ?></summary>
			<?php foreach ( array_keys( Refund_Bank_Details::META ) as $optikit_field ) : ?>
				<?php $optikit_id = 'optikit_refund_' . $optikit_field; ?>
				<p class="optikit-refund-box__row">
					<label class="optikit-refund-box__label" for="<?php echo esc_attr( $optikit_id ); ?>"><?php echo esc_html( Refund_Bank_Details::title( $optikit_field ) ); ?></label>
					<input type="text" id="<?php echo esc_attr( $optikit_id ); ?>" name="<?php echo esc_attr( $optikit_id ); ?>" value="<?php echo esc_attr( isset( $optikit_details[ $optikit_field ] ) ? Refund_Bank_Details::display( $optikit_field, $optikit_details[ $optikit_field ], true ) : '' ); ?>" autocomplete="off" <?php echo 'holder' === $optikit_field ? 'dir="auto" maxlength="100"' : 'dir="ltr" maxlength="40" spellcheck="false"'; ?>>
				</p>
			<?php endforeach; ?>
			<input type="hidden" name="optikit_refund_guest" value="1">
			<p class="description"><?php esc_html_e( 'Empty a field to remove it. Saved with the order (Update).', 'optikit' ); ?></p>
		</details>
	<?php endif; ?>

	<h4 class="optikit-refund-box__title"><?php esc_html_e( 'Refund transfers', 'optikit' ); ?></h4>
	<?php if ( array() === $transfers ) : ?>
		<p class="optikit-refund-box__empty"><?php esc_html_e( 'No transfer recorded yet.', 'optikit' ); ?></p>
	<?php else : ?>
		<div class="optikit-refund-box__scroll">
			<table class="widefat striped optikit-refund-box__transfers">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Transfer date', 'optikit' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Amount', 'optikit' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Transferred to', 'optikit' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Bank reference number', 'optikit' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Note', 'optikit' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Recorded', 'optikit' ); ?></th>
						<?php if ( $full ) : ?>
							<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'optikit' ); ?></span></th>
						<?php endif; ?>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $transfers as $optikit_record ) : ?>
					<?php
					$optikit_user = get_userdata( (int) $optikit_record['user'] );
					$optikit_by   = $optikit_user instanceof \WP_User ? $optikit_user->display_name : '';
					?>
					<tr>
						<td class="optikit-refund-box__date-cell"><?php echo esc_html( Refund_Bank_Details::record_date( $optikit_record ) ); ?></td>
						<td class="optikit-refund-box__amount"><?php echo wp_kses_post( Refund_Bank_Details::record_amount( $optikit_record, true ) ); ?></td>
						<td>
							<bdi dir="ltr"><?php echo esc_html( Refund_Bank_Details::record_destination( $optikit_record, $full ) ); ?></bdi>
							<?php if ( $full && '' !== (string) $optikit_record['holder'] ) : ?>
								<br><bdi dir="auto"><?php echo esc_html( (string) $optikit_record['holder'] ); ?></bdi>
							<?php endif; ?>
						</td>
						<td><bdi dir="ltr"><?php echo esc_html( (string) $optikit_record['ref'] ); ?></bdi></td>
						<td class="optikit-refund-box__note"><?php echo esc_html( (string) $optikit_record['note'] ); ?></td>
						<td>
							<?php
							$optikit_meta = array();
							if ( (int) $optikit_record['refund'] > 0 ) {
								/* translators: %d: WooCommerce refund id. */
								$optikit_meta[] = sprintf( __( 'WooCommerce refund #%d', 'optikit' ), (int) $optikit_record['refund'] );
							}
							if ( '' !== $optikit_by ) {
								/* translators: %s: user name. */
								$optikit_meta[] = sprintf( __( 'by %s', 'optikit' ), $optikit_by );
							}
							echo esc_html( implode( ' ', $optikit_meta ) );
							?>
						</td>
						<?php if ( $full ) : ?>
							<td><button type="button" class="button-link button-link-delete optikit-refund-delete" data-id="<?php echo esc_attr( (string) $optikit_record['id'] ); ?>"><?php esc_html_e( 'Delete', 'optikit' ); ?></button></td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>

	<?php if ( $full ) : ?>
		<details class="optikit-refund-box__record">
			<summary><?php esc_html_e( 'Record bank refund', 'optikit' ); ?></summary>
			<p class="description"><?php esc_html_e( 'For a transfer made without a WooCommerce refund. When you refund in WooCommerce (Refund button above), the transfer can be recorded in the refund panel.', 'optikit' ); ?></p>
			<div class="optikit-refund-record" data-optikit-form="record">
				<p class="optikit-refund-box__row">
					<label class="optikit-refund-box__label" for="optikit-record-amount"><?php esc_html_e( 'Amount', 'optikit' ); ?></label>
					<input type="text" id="optikit-record-amount" inputmode="decimal" dir="ltr" maxlength="20" data-optikit-field="amount">
					<span class="optikit-refund-box__currency"><?php echo esc_html( $order->get_currency() ); ?></span>
				</p>
				<?php $optikit_fields( 'optikit-record' ); ?>
				<p class="optikit-refund-box__error" role="alert" hidden></p>
				<p><button type="button" class="button button-primary optikit-refund-save"><?php esc_html_e( 'Record bank refund', 'optikit' ); ?></button></p>
			</div>
		</details>
		<template id="optikit-refund-panel">
			<div class="optikit-refund-panel" data-optikit-form="panel">
				<p class="optikit-refund-panel__toggle"><label><input type="checkbox" data-optikit-field="record" <?php checked( array() !== $optikit_dests ); ?>> <?php esc_html_e( 'Record the bank transfer of this refund (OptiKit)', 'optikit' ); ?></label></p>
				<div class="optikit-refund-panel__fields">
					<?php $optikit_fields( 'optikit-panel' ); ?>
				</div>
			</div>
		</template>
	<?php endif; ?>
</div>
