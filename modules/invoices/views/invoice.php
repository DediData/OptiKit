<?php
/**
 * Printable invoice page (one or more invoices). Prints only what the
 * Document view model holds; everything is escaped here.
 *
 * @package Optikit
 *
 * @var array<int, array<string, mixed>> $optikit_docs Documents (Optikit\Invoices\Document::build()).
 * @var array<string, string>            $optikit_page lang, dir, title, paper, print.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints one field list (seller or buyer).
 *
 * @param array<int, array{label: string, value: string, ltr: bool, wide: bool}> $fields Fields.
 * @return void
 */
$optikit_fields = static function ( array $fields ): void {
	foreach ( $fields as $field ) {
		echo '<div class="okinv__field' . ( $field['wide'] ? ' okinv__field--wide' : '' ) . '"><dt>' . esc_html( $field['label'] ) . '</dt><dd>';
		if ( $field['ltr'] ) {
			echo '<bdi dir="ltr">' . esc_html( $field['value'] ) . '</bdi>';
		} else {
			echo nl2br( esc_html( $field['value'] ) );
		}
		echo '</dd></div>';
	}
};
?><!DOCTYPE html>
<html lang="<?php echo esc_attr( $optikit_page['lang'] ); ?>" dir="<?php echo esc_attr( $optikit_page['dir'] ); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( $optikit_page['title'] ); ?></title>
<?php wp_print_styles( array( 'optikit-invoices-print' ) ); ?>
</head>
<body class="okinv-page okinv-paper-<?php echo esc_attr( $optikit_page['paper'] ); ?>">
<div class="okinv-toolbar">
	<button type="button" class="okinv-toolbar__print" data-optikit-print><?php echo esc_html( $optikit_page['print'] ); ?></button>
</div>
<?php foreach ( $optikit_docs as $optikit_doc ) : ?>
<article class="okinv okinv--<?php echo esc_attr( $optikit_doc['layout'] ); ?>">
	<header class="okinv__header">
		<div class="okinv__brand">
			<?php if ( '' !== $optikit_doc['logo'] ) : ?>
				<img class="okinv__logo" src="<?php echo esc_url( $optikit_doc['logo'] ); ?>" alt="<?php echo esc_attr( $optikit_doc['seller']['name'] ); ?>">
			<?php endif; ?>
		</div>
		<div class="okinv__heading">
			<h1><?php echo esc_html( $optikit_doc['title'] ); ?></h1>
		</div>
		<dl class="okinv__meta">
			<div><dt><?php esc_html_e( 'Invoice number', 'optikit' ); ?></dt><dd><bdi dir="ltr"><?php echo esc_html( $optikit_doc['number'] ); ?></bdi></dd></div>
			<div><dt><?php esc_html_e( 'Invoice date', 'optikit' ); ?></dt><dd><bdi dir="ltr"><?php echo esc_html( $optikit_doc['date'] ); ?></bdi></dd></div>
			<div><dt><?php esc_html_e( 'Order number', 'optikit' ); ?></dt><dd><bdi dir="ltr"><?php echo esc_html( $optikit_doc['order_number'] ); ?></bdi></dd></div>
		</dl>
	</header>

	<section class="okinv__party">
		<h2><?php esc_html_e( 'Seller', 'optikit' ); ?></h2>
		<dl class="okinv__fields">
			<div class="okinv__field okinv__field--name"><dt><?php esc_html_e( 'Name', 'optikit' ); ?></dt><dd><strong><?php echo esc_html( $optikit_doc['seller']['name'] ); ?></strong></dd></div>
			<?php $optikit_fields( $optikit_doc['seller']['fields'] ); ?>
		</dl>
	</section>

	<section class="okinv__party">
		<h2><?php esc_html_e( 'Buyer', 'optikit' ); ?></h2>
		<dl class="okinv__fields">
			<?php if ( '' !== $optikit_doc['buyer']['name'] ) : ?>
				<div class="okinv__field okinv__field--name"><dt><?php esc_html_e( 'Name', 'optikit' ); ?></dt><dd><strong><?php echo esc_html( $optikit_doc['buyer']['name'] ); ?></strong></dd></div>
			<?php endif; ?>
			<?php $optikit_fields( $optikit_doc['buyer']['fields'] ); ?>
		</dl>
	</section>

	<table class="okinv__items">
		<thead>
			<tr>
				<th class="okinv__no"><?php esc_html_e( 'No.', 'optikit' ); ?></th>
				<th class="okinv__desc"><?php esc_html_e( 'Description', 'optikit' ); ?></th>
				<?php if ( $optikit_doc['show_sku'] ) : ?>
					<th><?php esc_html_e( 'SKU', 'optikit' ); ?></th>
				<?php endif; ?>
				<th><?php esc_html_e( 'Qty', 'optikit' ); ?></th>
				<th><?php esc_html_e( 'Unit price', 'optikit' ); ?></th>
				<?php if ( $optikit_doc['has_discount'] ) : ?>
					<th><?php esc_html_e( 'Discount', 'optikit' ); ?></th>
				<?php endif; ?>
				<th><?php esc_html_e( 'Total', 'optikit' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $optikit_doc['lines'] as $optikit_line ) : ?>
				<tr>
					<td class="okinv__no"><?php echo esc_html( $optikit_line['no'] ); ?></td>
					<td class="okinv__desc">
						<strong><?php echo esc_html( $optikit_line['name'] ); ?></strong>
						<?php if ( '' !== $optikit_line['meta'] ) : ?>
							<small><?php echo wp_kses_post( $optikit_line['meta'] ); ?></small>
						<?php endif; ?>
					</td>
					<?php if ( $optikit_doc['show_sku'] ) : ?>
						<td class="okinv__sku"><bdi dir="ltr"><?php echo esc_html( '' !== $optikit_line['sku'] ? $optikit_line['sku'] : '—' ); ?></bdi></td>
					<?php endif; ?>
					<td class="okinv__num"><?php echo esc_html( $optikit_line['qty'] ); ?></td>
					<td class="okinv__num"><?php echo wp_kses_post( $optikit_line['unit_html'] ); ?></td>
					<?php if ( $optikit_doc['has_discount'] ) : ?>
						<td class="okinv__num"><?php echo '' !== $optikit_line['discount_html'] ? wp_kses_post( $optikit_line['discount_html'] ) : '—'; ?></td>
					<?php endif; ?>
					<td class="okinv__num"><?php echo wp_kses_post( $optikit_line['total_html'] ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<div class="okinv__bottom">
		<div class="okinv__info">
			<?php if ( '' !== $optikit_doc['payment'] ) : ?>
				<p><strong><?php esc_html_e( 'Payment method:', 'optikit' ); ?></strong> <?php echo esc_html( $optikit_doc['payment'] ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== $optikit_doc['order_date'] ) : ?>
				<p><strong><?php esc_html_e( 'Order date:', 'optikit' ); ?></strong> <bdi dir="ltr"><?php echo esc_html( $optikit_doc['order_date'] ); ?></bdi></p>
			<?php endif; ?>
			<?php if ( '' !== $optikit_doc['note'] ) : ?>
				<p><strong><?php esc_html_e( 'Customer note:', 'optikit' ); ?></strong> <?php echo nl2br( esc_html( $optikit_doc['note'] ) ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== $optikit_doc['words'] ) : ?>
				<p class="okinv__words"><strong><?php esc_html_e( 'Amount in words:', 'optikit' ); ?></strong> <?php echo esc_html( $optikit_doc['words'] ); ?></p>
			<?php endif; ?>
		</div>
		<table class="okinv__totals">
			<tbody>
				<?php foreach ( $optikit_doc['totals'] as $optikit_row ) : ?>
					<tr class="okinv__total--<?php echo esc_attr( $optikit_row['kind'] ); ?>">
						<th scope="row"><?php echo esc_html( $optikit_row['label'] ); ?></th>
						<td><?php echo wp_kses_post( $optikit_row['html'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?php if ( $optikit_doc['signatures'] ) : ?>
		<div class="okinv__signatures">
			<div class="okinv__signature">
				<span><?php esc_html_e( 'Seller stamp and signature', 'optikit' ); ?></span>
				<?php if ( '' !== $optikit_doc['stamp'] ) : ?>
					<img src="<?php echo esc_url( $optikit_doc['stamp'] ); ?>" alt="">
				<?php endif; ?>
			</div>
			<div class="okinv__signature">
				<span><?php esc_html_e( 'Buyer signature', 'optikit' ); ?></span>
			</div>
		</div>
	<?php elseif ( '' !== $optikit_doc['stamp'] ) : ?>
		<div class="okinv__signatures okinv__signatures--single">
			<div class="okinv__signature">
				<span><?php esc_html_e( 'Authorised signature', 'optikit' ); ?></span>
				<img src="<?php echo esc_url( $optikit_doc['stamp'] ); ?>" alt="">
			</div>
		</div>
	<?php endif; ?>

	<?php if ( '' !== $optikit_doc['footer'] || $optikit_doc['moadian_note'] ) : ?>
		<footer class="okinv__footer">
			<?php if ( '' !== $optikit_doc['footer'] ) : ?>
				<p><?php echo nl2br( esc_html( $optikit_doc['footer'] ) ); ?></p>
			<?php endif; ?>
			<?php if ( $optikit_doc['moadian_note'] ) : ?>
				<p class="okinv__legal"><?php esc_html_e( 'This invoice is issued by the store and is not an official e-invoice of the tax authority\'s Moadian system.', 'optikit' ); ?></p>
			<?php endif; ?>
		</footer>
	<?php endif; ?>
</article>
<?php endforeach; ?>
<?php wp_print_scripts( array( 'optikit-invoices-print' ) ); ?>
</body>
</html>
