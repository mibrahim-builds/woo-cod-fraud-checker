<?php
/**
 * Plugin Name:       Woo COD Fraud Checker
 * Description:       Flags risky cash on delivery orders using the store's own past order history by phone and email.
 * Version:           1.0.0
 * Author:            Muhammad Ibrahim
 * Author URI:        https://github.com/mibrahim-builds
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       woo-cod-fraud-checker
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * WC requires at least: 7.0
 * WC tested up to:   9.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WCFC_VERSION', '1.0.0' );
define( 'WCFC_OPTION', 'wcfc_settings' );

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

register_activation_hook( __FILE__, function () {
	if ( false === get_option( WCFC_OPTION ) ) {
		add_option( WCFC_OPTION, wcfc_defaults() );
	}
} );

function wcfc_defaults() {
	return array(
		'enabled'          => 1,
		'bad_order_limit'  => 2,
		'lookback_days'    => 365,
		'action'           => 'hold',
		'cod_gateways'     => 'cod',
	);
}

function wcfc_settings() {
	return wp_parse_args( (array) get_option( WCFC_OPTION, array() ), wcfc_defaults() );
}

function wcfc_sanitize( $input ) {
	$out = wcfc_defaults();
	$out['enabled']         = empty( $input['enabled'] ) ? 0 : 1;
	$out['bad_order_limit'] = max( 1, min( 20, absint( $input['bad_order_limit'] ?? 2 ) ) );
	$out['lookback_days']   = max( 30, min( 1825, absint( $input['lookback_days'] ?? 365 ) ) );
	$out['action']          = in_array( $input['action'] ?? '', array( 'flag', 'hold' ), true ) ? $input['action'] : 'hold';
	$gateways               = array_filter( array_map( 'sanitize_key', array_map( 'trim', explode( ',', (string) ( $input['cod_gateways'] ?? 'cod' ) ) ) ) );
	$out['cod_gateways']    = $gateways ? implode( ',', $gateways ) : 'cod';
	return $out;
}

add_action( 'admin_init', function () {
	register_setting( 'wcfc_group', WCFC_OPTION, array( 'sanitize_callback' => 'wcfc_sanitize' ) );
} );

add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', __( 'COD Fraud Checker', 'woo-cod-fraud-checker' ), __( 'COD Fraud Checker', 'woo-cod-fraud-checker' ), 'manage_woocommerce', 'woo-cod-fraud-checker', 'wcfc_admin_page' );
} );

function wcfc_admin_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$s = wcfc_settings();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Woo COD Fraud Checker', 'woo-cod-fraud-checker' ); ?></h1>
		<p><?php esc_html_e( 'Checks new cash on delivery orders against cancelled, failed and refunded orders from the same phone or email in this store. No external service, no customer data leaves your site.', 'woo-cod-fraud-checker' ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'wcfc_group' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><?php esc_html_e( 'Enabled', 'woo-cod-fraud-checker' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( WCFC_OPTION ); ?>[enabled]" value="1" <?php checked( $s['enabled'] ); ?>> <?php esc_html_e( 'Check COD orders', 'woo-cod-fraud-checker' ); ?></label></td></tr>
				<tr><th scope="row"><label for="wcfc-limit"><?php esc_html_e( 'Bad order limit', 'woo-cod-fraud-checker' ); ?></label></th>
					<td><input id="wcfc-limit" type="number" min="1" max="20" name="<?php echo esc_attr( WCFC_OPTION ); ?>[bad_order_limit]" value="<?php echo esc_attr( $s['bad_order_limit'] ); ?>">
					<p class="description"><?php esc_html_e( 'Flag when past bad orders reach this number.', 'woo-cod-fraud-checker' ); ?></p></td></tr>
				<tr><th scope="row"><label for="wcfc-days"><?php esc_html_e( 'Lookback days', 'woo-cod-fraud-checker' ); ?></label></th>
					<td><input id="wcfc-days" type="number" min="30" max="1825" name="<?php echo esc_attr( WCFC_OPTION ); ?>[lookback_days]" value="<?php echo esc_attr( $s['lookback_days'] ); ?>"></td></tr>
				<tr><th scope="row"><label for="wcfc-action"><?php esc_html_e( 'Action', 'woo-cod-fraud-checker' ); ?></label></th>
					<td><select id="wcfc-action" name="<?php echo esc_attr( WCFC_OPTION ); ?>[action]">
						<option value="hold" <?php selected( $s['action'], 'hold' ); ?>><?php esc_html_e( 'Put order on hold', 'woo-cod-fraud-checker' ); ?></option>
						<option value="flag" <?php selected( $s['action'], 'flag' ); ?>><?php esc_html_e( 'Flag only, keep status', 'woo-cod-fraud-checker' ); ?></option>
					</select></td></tr>
				<tr><th scope="row"><label for="wcfc-gateways"><?php esc_html_e( 'COD gateway IDs', 'woo-cod-fraud-checker' ); ?></label></th>
					<td><input id="wcfc-gateways" type="text" class="regular-text" name="<?php echo esc_attr( WCFC_OPTION ); ?>[cod_gateways]" value="<?php echo esc_attr( $s['cod_gateways'] ); ?>">
					<p class="description"><?php esc_html_e( 'Comma separated. Default cod.', 'woo-cod-fraud-checker' ); ?></p></td></tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<h2><?php esc_html_e( 'Recently flagged orders', 'woo-cod-fraud-checker' ); ?></h2>
		<?php
		$flagged = function_exists( 'wc_get_orders' ) ? wc_get_orders( array( 'limit' => 20, 'meta_key' => '_wcfc_risk', 'meta_compare' => 'EXISTS', 'orderby' => 'date', 'order' => 'DESC' ) ) : array();
		if ( ! $flagged ) {
			echo '<p>' . esc_html__( 'No flagged orders yet.', 'woo-cod-fraud-checker' ) . '</p>';
		} else {
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Order', 'woo-cod-fraud-checker' ) . '</th><th>' . esc_html__( 'Risk', 'woo-cod-fraud-checker' ) . '</th><th>' . esc_html__( 'Status', 'woo-cod-fraud-checker' ) . '</th></tr></thead><tbody>';
			foreach ( $flagged as $order ) {
				printf( '<tr><td><a href="%s">#%s</a></td><td>%s</td><td>%s</td></tr>', esc_url( $order->get_edit_order_url() ), esc_html( $order->get_order_number() ), esc_html( $order->get_meta( '_wcfc_risk' ) ), esc_html( wc_get_order_status_name( $order->get_status() ) ) );
			}
			echo '</tbody></table>';
		}
		?>
	</div>
	<?php
}

/**
 * Count past bad orders for a phone/email pair, excluding one order.
 * Pure query helper so it can be unit tested with stubbed wc_get_orders.
 */
function wcfc_count_bad_orders( $phone, $email, $exclude_id, $lookback_days ) {
	if ( ! function_exists( 'wc_get_orders' ) ) {
		return 0;
	}
	$after = gmdate( 'Y-m-d', time() - ( $lookback_days * DAY_IN_SECONDS ) );
	$ids   = array();
	foreach ( array( 'billing_phone' => $phone, 'billing_email' => $email ) as $key => $value ) {
		if ( '' === trim( (string) $value ) ) {
			continue;
		}
		$found = wc_get_orders( array(
			'limit'        => 100,
			'status'       => array( 'cancelled', 'failed', 'refunded' ),
			'date_created' => '>' . $after,
			$key           => $value,
			'return'       => 'ids',
		) );
		foreach ( (array) $found as $id ) {
			if ( (int) $id !== (int) $exclude_id ) {
				$ids[ (int) $id ] = true;
			}
		}
	}
	return count( $ids );
}

function wcfc_risk_level( $bad_count, $limit ) {
	if ( $bad_count >= $limit * 2 ) {
		return 'high';
	}
	if ( $bad_count >= $limit ) {
		return 'medium';
	}
	return 'low';
}

add_action( 'woocommerce_checkout_order_created', function ( $order ) {
	$s = wcfc_settings();
	if ( ! $s['enabled'] || ! $order instanceof WC_Order ) {
		return;
	}
	$gateways = array_map( 'trim', explode( ',', $s['cod_gateways'] ) );
	if ( ! in_array( $order->get_payment_method(), $gateways, true ) ) {
		return;
	}
	$bad  = wcfc_count_bad_orders( $order->get_billing_phone(), $order->get_billing_email(), $order->get_id(), (int) $s['lookback_days'] );
	$risk = wcfc_risk_level( $bad, (int) $s['bad_order_limit'] );
	$order->update_meta_data( '_wcfc_bad_orders', $bad );
	if ( 'low' === $risk ) {
		$order->save();
		return;
	}
	$order->update_meta_data( '_wcfc_risk', $risk );
	$order->add_order_note( sprintf(
		/* translators: 1: number of past bad orders, 2: risk level */
		__( 'COD Fraud Checker: %1$d past cancelled/failed/refunded order(s) from this phone or email. Risk: %2$s. Verify before dispatch.', 'woo-cod-fraud-checker' ),
		$bad,
		$risk
	) );
	if ( 'hold' === $s['action'] && ! $order->has_status( array( 'on-hold', 'cancelled', 'failed' ) ) ) {
		$order->set_status( 'on-hold' );
	}
	$order->save();
} );
