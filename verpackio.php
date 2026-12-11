<?php
/**
 * Plugin Name:       Verpackio – Packaging Volumes for LUCID
 * Plugin URI:        https://verpackio.de/
 * Description:       Exports your WooCommerce orders (order number, date, shipping country, SKU, quantity – no customer data) in the format the Verpackio calculator reads, to work out your packaging volumes for the German Packaging Act (LUCID, dual system).
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Verpackio
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       verpackio
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 */

defined( 'ABSPATH' ) || exit;

define( 'VERPACKIO_VERSION', '1.0.0' );
define( 'VERPACKIO_TOOL_URL', 'https://verpackio.de/rechner' );

// The plugin only reads orders through wc_get_orders(), so it works with both order storages.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

add_action(
	'admin_menu',
	static function () {
		add_submenu_page(
			'woocommerce',
			__( 'Packaging volumes (Verpackio)', 'verpackio' ),
			__( 'Packaging volumes', 'verpackio' ),
			'manage_woocommerce',
			'verpackio',
			'verpackio_render_page'
		);
	},
	60
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		$url = admin_url( 'admin.php?page=verpackio' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Export orders', 'verpackio' ) . '</a>' );
		return $links;
	}
);

/** Order statuses that count as sold. Cancelled and refunded orders are exported but flagged, so the calculator can skip them. */
function verpackio_statuses() {
	$statuses = array( 'wc-completed', 'wc-processing', 'wc-on-hold', 'wc-cancelled', 'wc-refunded' );
	return apply_filters( 'verpackio_order_statuses', $statuses );
}

function verpackio_render_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$this_year = (int) wp_date( 'Y' );
	// January to May is reporting season for the previous year.
	$default = (int) wp_date( 'n' ) <= 6 ? $this_year - 1 : $this_year;
	$tool    = add_query_arg(
		array(
			'quelle'     => 'woocommerce',
			'utm_source' => 'woocommerce-plugin',
		),
		VERPACKIO_TOOL_URL
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Packaging volumes for LUCID and your dual system', 'verpackio' ); ?></h1>
		<p style="max-width:760px"><?php esc_html_e( 'If you ship goods in packaging to private customers in Germany, you must report the packaging weight per material every year: to your dual system and, with the same figures, to LUCID. This page exports the order data you need for that.', 'verpackio' ); ?></p>

		<div class="card" style="max-width:760px">
			<h2><?php esc_html_e( 'Step 1: Export your orders', 'verpackio' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="verpackio_export">
				<?php wp_nonce_field( 'verpackio_export' ); ?>
				<p>
					<label for="verpackio-year"><strong><?php esc_html_e( 'Reporting year', 'verpackio' ); ?></strong></label>
					<select id="verpackio-year" name="verpackio_year">
						<?php for ( $y = $this_year; $y >= $this_year - 3; $y-- ) : ?>
							<option value="<?php echo esc_attr( $y ); ?>" <?php selected( $y, $default ); ?>><?php echo esc_html( $y ); ?></option>
						<?php endfor; ?>
					</select>
				</p>
				<p><?php submit_button( __( 'Download order CSV', 'verpackio' ), 'primary', 'submit', false ); ?></p>
			</form>
			<p class="description"><?php esc_html_e( 'The file contains one row per order item: order number, date, shipping country, order status, SKU and quantity. It contains no names, email addresses or postal addresses. The file is created on your server and nothing is sent anywhere.', 'verpackio' ); ?></p>
		</div>

		<div class="card" style="max-width:760px">
			<h2><?php esc_html_e( 'Step 2: Calculate your volumes', 'verpackio' ); ?></h2>
			<p><?php esc_html_e( 'Open the Verpackio calculator, upload the file and enter your shipping boxes and product packaging once. Checking whether and by when you must report is free. With a license (from 79 € per reporting year, no subscription) you get the volumes per material, the LUCID XML file and a record per order.', 'verpackio' ); ?></p>
			<p><a class="button button-primary" href="<?php echo esc_url( $tool ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open the Verpackio calculator', 'verpackio' ); ?></a></p>
			<p class="description"><?php esc_html_e( 'The calculator is an external web service. Your CSV file is read in your browser; only order number, date, country, status, SKU and quantity are sent for the calculation.', 'verpackio' ); ?></p>
		</div>
	</div>
	<?php
}

add_action( 'admin_post_verpackio_export', 'verpackio_export' );

function verpackio_export() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'You are not allowed to export orders.', 'verpackio' ), 403 );
	}
	check_admin_referer( 'verpackio_export' );

	$year = isset( $_POST['verpackio_year'] ) ? absint( wp_unslash( $_POST['verpackio_year'] ) ) : 0;
	if ( $year < 2000 || $year > 2100 ) {
		wp_die( esc_html__( 'Please choose a valid year.', 'verpackio' ), 400 );
	}

	// Large shops: the export streams in batches, so allow it to run past the default limit where the host permits.
	wc_set_time_limit( 0 );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="woocommerce-bestellungen-' . $year . '.csv"' );

	// Streams the CSV straight to the download; WP_Filesystem has no equivalent for php://output.
	$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- BOM, so Excel opens umlauts correctly.
	verpackio_put( $out, array( 'Order Number', 'Order Date', 'Shipping Country', 'Status', 'SKU', 'Quantity' ) );

	// Dates in the shop's time zone, whole calendar year.
	$tz    = wp_timezone();
	$from  = ( new DateTimeImmutable( $year . '-01-01 00:00:00', $tz ) )->getTimestamp();
	$to    = ( new DateTimeImmutable( ( $year + 1 ) . '-01-01 00:00:00', $tz ) )->getTimestamp() - 1;
	$page  = 1;
	$batch = 200;

	do {
		$orders = wc_get_orders(
			array(
				'type'         => 'shop_order',
				'status'       => verpackio_statuses(),
				'date_created' => $from . '...' . $to,
				'orderby'      => 'date',
				'order'        => 'ASC',
				'limit'        => $batch,
				'paged'        => $page,
			)
		);
		foreach ( $orders as $order ) {
			verpackio_write_order( $out, $order );
		}
		$page++;
		flush();
	} while ( count( $orders ) === $batch );

	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	exit;
}

/**
 * @param resource $out
 * @param WC_Order $order
 */
function verpackio_write_order( $out, $order ) {
	$created = $order->get_date_created();
	$date    = $created ? $created->format( 'c' ) : ''; // format() keeps the shop's UTC offset; date() would print local time labelled +00:00.
	$country = $order->get_shipping_country();
	if ( ! $country ) {
		$country = $order->get_billing_country(); // Orders without shipping address (e.g. local pickup).
	}
	$status = $order->get_status();
	foreach ( $order->get_items( 'line_item' ) as $item ) {
		$qty = (int) $item->get_quantity() - absint( $order->get_qty_refunded_for_item( $item->get_id() ) );
		if ( $qty <= 0 ) {
			continue;
		}
		$product = $item->get_product();
		$sku     = $product ? $product->get_sku() : '';
		if ( '' === $sku ) {
			$sku = $item->get_name(); // Products without SKU are matched by name in the calculator.
		}
		verpackio_put( $out, array( $order->get_order_number(), $date, $country, $status, $sku, $qty ) );
	}
}

/**
 * Semicolon CSV (German Excel default). Text that starts like a spreadsheet formula gets a leading apostrophe.
 *
 * @param resource $out
 * @param array    $row
 */
function verpackio_put( $out, $row ) {
	foreach ( $row as $i => $value ) {
		$value = (string) $value;
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) && ! is_numeric( $value ) ) {
			$row[ $i ] = "'" . $value;
		}
	}
	fputcsv( $out, $row, ';', '"', '\\' );
}
