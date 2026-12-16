<?php
// CLI-only test harness with fake WooCommerce objects. Never included in the plugin ZIP.
if ( PHP_SAPI !== 'cli' ) exit( 1 );
define( 'ABSPATH', __DIR__ );
class WC_Payment_Gateway { public $id = 'satdpaga_infinitepay'; }
function wc_get_price_decimals() { return 2; }
function wc_get_order( $id ) { return $GLOBALS['test_order']; }
require dirname( __DIR__ ) . '/includes/class-wc-infinitepay-gateway.php';
class TestLine {
	public $total, $subtotal;
	public function __construct( $amount ) { $this->total = $this->subtotal = $amount; }
	public function get_total( $context = '' ) { return $this->total; }
	public function get_subtotal( $context = '' ) { return $this->subtotal; }
	public function get_total_tax( $context = '' ) { return 0; }
	public function get_subtotal_tax( $context = '' ) { return 0; }
	public function set_total( $value ) { $this->total = $value; }
	public function save() {}
}
class TestOrder {
	public $lines, $extras, $total, $discount = 0, $tax = 0, $coupon = false, $meta = array();
	public function __construct( $prices, $shipping = 0 ) {
		$this->lines = array_map( function ( $v ) { return new TestLine( $v ); }, $prices );
		$this->extras = $shipping ? array( new TestLine( $shipping ) ) : array();
		$this->total = array_sum( $prices ) + $shipping;
	}
	public function get_id() { return 1; }
	public function get_total( $context = '' ) { return $this->total; }
	public function get_total_tax() { return $this->tax; }
	public function get_discount_tax() { return 0; }
	public function get_total_refunded() { return 0; }
	public function get_discount_total( $context = '' ) { return $this->discount; }
	public function get_items( $kind ) {
		if ( 'line_item' === $kind ) return $this->lines;
		if ( 'coupon' === $kind && $this->coupon ) return array( 1 );
		if ( is_array( $kind ) ) return $this->extras;
		return array();
	}
	public function get_meta( $key ) { return $this->meta[ $key ] ?? ''; }
	public function update_meta_data( $key, $value ) { $this->meta[ $key ] = $value; }
	public function save_meta_data() {}
	public function save() {}
	public function set_total( $v ) { $this->total = $v; }
	public function set_discount_total( $v ) { $this->discount = $v; }
}
function check( $condition, $label ) {
	if ( ! $condition ) { fwrite( STDERR, "FAIL: " . $label . PHP_EOL ); exit( 1 ); }
	echo "PASS: " . $label . PHP_EOL;
}
$class = new ReflectionClass( 'SATDPAGA_InfinitePay_Gateway' );
$gateway = $class->newInstanceWithoutConstructor();
$method = $class->getMethod( 'apply_pix_accounting' );
$method->setAccessible( true );
function apply_test( $order, $original, $paid, $discount, $tx = 'test-tx' ) {
	$GLOBALS['test_order'] = $order;
	return $GLOBALS['method']->invoke( $GLOBALS['gateway'], $order, $tx, $original, $paid, $discount );
}
$o = new TestOrder( array( 1 => 5.00 ) );
check( 'applied' === apply_test( $o, 500, 465, 35 ), 'Pix 5.00 -> 4.65' );
check( 465 === (int) round( $o->total * 100 ) && 35 === (int) round( $o->discount * 100 ), 'Native total and discount' );
check( 'applied' === apply_test( $o, 500, 465, 35 ) && 465 === (int) round( $o->lines[1]->total * 100 ), 'Repeated callback does not duplicate discount' );
check( 'review' === apply_test( $o, 500, 465, 35, 'different-tx' ), 'Different transaction refused' );
$o = new TestOrder( array( 1 => 3.01, 2 => 1.99 ), 2.00 );
check( 'applied' === apply_test( $o, 700, 665, 35 ), 'Multiple products and shipping' );
check( 200 === (int) round( $o->extras[0]->total * 100 ) && 465 === (int) round( ( $o->lines[1]->total + $o->lines[2]->total ) * 100 ), 'Shipping unchanged and exact cent allocation' );
$o->lines[1]->total = 3.01;
$o->total = 7.00;
$o->discount = 0;
check( 'applied' === apply_test( $o, 700, 665, 35 ), 'Interrupted write resumed' );
$o->lines[1]->total = 1.23;
check( 'review' === apply_test( $o, 700, 665, 35 ), 'Edited line refused' );
$o = new TestOrder( array( 1 => 5.00 ) ); $o->tax = 0.5;
check( 'unsupported' === apply_test( $o, 500, 465, 35 ) && 5.00 === $o->total, 'Taxed order preserved' );
$o = new TestOrder( array( 1 => 5.00 ) ); $o->coupon = true;
check( 'unsupported' === apply_test( $o, 500, 465, 35 ) && 5.00 === $o->total, 'Coupon order preserved' );
$o = new TestOrder( array( 1 => 5.00 ) );
check( 'unsupported' === apply_test( $o, 500, 464, 35 ) && 5.00 === $o->total, 'Unexpected captured amount refused' );

$rounding = $class->getMethod( 'verified_pix_discount' );
$rounding->setAccessible( true );
check( 38 === $rounding->invoke( $gateway, 550, 512, 700 ), 'Pix half cent truncated: 5.50 -> 5.12' );
check( 39 === $rounding->invoke( $gateway, 550, 511, 700 ), 'Pix half cent rounded: 5.50 -> 5.11' );
check( 0 === $rounding->invoke( $gateway, 550, 510, 700 ), 'Reject unauthorized extra cent discount' );
check( 35 === $rounding->invoke( $gateway, 500, 465, 700 ), 'Exact Pix discount remains valid' );
check( 0 === $rounding->invoke( $gateway, 500, 464, 700 ), 'No tolerance for unauthorized cent' );
check( 0 === $rounding->invoke( $gateway, 500, 465, 0 ), 'No discount without authorization' );
require dirname( __DIR__ ) . '/includes/class-wc-infinitepay-api.php';
class TestRefundWebhookApi extends SATDPAGA_InfinitePay_API {
	protected function request( $method, $endpoint, array $body ) { return $body; }
}
$api = new TestRefundWebhookApi( 'test' );
$body = $api->create_link( array( 'order_nsu' => 'test', 'redirect_url' => 'https://example.com/return', 'webhook_url' => 'https://example.com/callback', 'items' => array() ) );
check( array( 'paid', 'refunded' ) === $body['webhook']['events'] && 'https://example.com/callback' === $body['webhook']['url'], 'Documented paid/refunded subscription payload' );

class TestTaxLine extends TestLine {
	public $taxes;
	public function __construct( $subtotal, $net, $subtax, $tax ) {
		parent::__construct( $subtotal );
		$this->total = $net;
		$this->taxes = array( 'subtotal' => array( 1 => $subtax ), 'total' => array( 1 => $tax ) );
	}
	public function get_total_tax( $context = '' ) { return array_sum( $this->taxes['total'] ); }
	public function get_subtotal_tax( $context = '' ) { return array_sum( $this->taxes['subtotal'] ); }
	public function get_taxes( $context = '' ) { return $this->taxes; }
	public function set_taxes( $taxes ) { $this->taxes = $taxes; }
}
class TestTaxRow {
	public $tax, $compound = false;
	public function __construct( $tax ) { $this->tax = $tax; }
	public function get_compound() { return $this->compound; }
	public function get_rate_percent() { return 10; }
	public function get_rate_id() { return 1; }
	public function get_shipping_tax_total() { return 0; }
	public function get_tax_total( $context = '' ) { return $this->tax; }
	public function set_tax_total( $v ) { $this->tax = $v; }
	public function save() {}
}
class TestExtendedOrder extends TestOrder {
	public $taxrows = array(), $discount_tax = 0;
	public function get_items( $kind ) {
		return 'tax' === $kind ? $this->taxrows : parent::get_items( $kind );
	}
	public function get_discount_tax( $context = '' ) { return $this->discount_tax; }
	public function get_cart_tax( $context = '' ) { return $this->tax; }
	public function get_shipping_tax( $context = '' ) { return 0; }
	public function set_cart_tax( $v ) { $this->tax = $v; }
	public function set_discount_tax( $v ) { $this->discount_tax = $v; }
}
$extended = $class->getMethod( 'apply_pix_accounting_extended' );
$extended->setAccessible( true );
function extended_test( $order, $original, $paid, $discount, $tx = 'test-tx' ) {
	$GLOBALS['test_order'] = $order;
	return $GLOBALS['extended']->invoke( $GLOBALS['gateway'], $order, $tx, $original, $paid, $discount );
}
function cents_test( $value ) { return (int) round( $value * 100 ); }
$o = new TestExtendedOrder( array( 1 => 3.00 ) );
$o->lines[1] = new TestTaxLine( 3, 3, .30, .30 );
$o->taxrows[2] = new TestTaxRow( .30 );
$o->tax = .30; $o->total = 3.30;
check( 'applied' === extended_test( $o, 330, 307, 23 ), 'Taxed Pix 3.30 -> 3.07' );
check( 279 === cents_test( $o->lines[1]->total ) && 28 === cents_test( $o->tax ) && 21 === cents_test( $o->discount ) && 2 === cents_test( $o->discount_tax ) && 307 === cents_test( $o->total ), 'Exact net, tax and total after Pix' );
check( 28 === cents_test( $o->taxrows[2]->tax ) && 30 === cents_test( $o->lines[1]->get_subtotal_tax() ), 'Historical tax row updated, original tax subtotal preserved' );
check( 'applied' === extended_test( $o, 330, 307, 23 ) && 307 === cents_test( $o->total ), 'Taxed webhook retry is idempotent' );
check( 'review' === extended_test( $o, 330, 307, 23, 'other-tx' ), 'Taxed retry rejects unrelated transaction' );
$o->total = 3.30; $o->tax = .30; $o->discount = 0; $o->discount_tax = 0;
check( 'applied' === extended_test( $o, 330, 307, 23 ), 'Resume after item writes but before order save' );
$o = new TestExtendedOrder( array( 1 => 5.00 ), 2.00 );
$o->lines[1]->total = 4.00; $o->discount = 1.00; $o->total = 6.00; $o->coupon = true;
check( 'applied' === extended_test( $o, 600, 572, 28 ), 'Coupon plus Pix and shipping' );
check( 372 === cents_test( $o->lines[1]->total ) && 128 === cents_test( $o->discount ) && 200 === cents_test( $o->extras[0]->total ) && $o->coupon && 572 === cents_test( $o->total ), 'Coupon amount retained; shipping untouched' );
$o = new TestExtendedOrder( array( 1 => 5.00 ), 2.00 );
$o->lines[1] = new TestTaxLine( 5, 4, .50, .40 ); $o->taxrows[2] = new TestTaxRow( .40 );
$o->tax = .40; $o->total = 6.40; $o->discount = 1; $o->discount_tax = .10; $o->coupon = true;
check( 'applied' === extended_test( $o, 640, 609, 31 ), 'Coupon plus simple tax and shipping' );
check( 372 === cents_test( $o->lines[1]->total ) && 37 === cents_test( $o->tax ) && 128 === cents_test( $o->discount ) && 13 === cents_test( $o->discount_tax ) && 609 === cents_test( $o->total ), 'Tax-inclusive discount allocated exactly' );
$o = new TestExtendedOrder( array( 1 => 3.00 ) );
$o->lines[1] = new TestTaxLine( 3, 3, .30, .30 ); $o->taxrows[2] = new TestTaxRow( .30 ); $o->tax = .30; $o->total = 3.30;
$o->taxrows[2]->compound = true;
check( 'unsupported' === extended_test( $o, 330, 307, 23 ) && 330 === cents_test( $o->total ) && ! $o->get_meta( '_satdpaga_pix_accounting_plan' ), 'Compound taxes untouched' );
$o->taxrows[2]->compound = false;
// 3.02 cannot be expressed by a cent-exact net and 10% tax (2.74+0.27=3.01; 2.75+0.28=3.03).
check( 'unsupported' === extended_test( $o, 330, 302, 28 ) && 330 === cents_test( $o->total ), 'Non-representable tax rounding uses fallback' );

$diagnostic = $class->getMethod( 'refund_diagnostic_fields' );
$diagnostic->setAccessible( true );
$summary = $diagnostic->invoke( $gateway, array( 'event' => 'refunded', 'paid' => false, 'refunded' => true, 'transaction_nsu' => 'secret-tx', 'order_nsu' => 'secret-order', 'customer' => array( 'email' => 'private@example.com' ), 'status' => 'unknown-private-value' ) );
check( false !== strpos( $summary, 'event=refunded' ) && false !== strpos( $summary, 'paid=false' ) && false !== strpos( $summary, 'refunded=true' ), 'Explicit event and flags visible in diagnostic' );
check( false !== strpos( $summary, 'transaction_nsu=present' ) && false === strpos( $summary, 'secret-' ) && false === strpos( $summary, 'private' ), 'Diagnostic excludes identifiers and private values' );
$summary = $diagnostic->invoke( $gateway, array( 'success' => false ) );
check( false !== strpos( $summary, 'paid=absent' ) && false !== strpos( $summary, 'refunded=absent' ), 'Absent fields not mistaken for refund or unpaid' );
check( 'json=invalid' === $diagnostic->invoke( $gateway, null ), 'Invalid JSON diagnostic' );

$negative = $class->getMethod( 'negative_payment_check' );
$negative->setAccessible( true );
check( $negative->invoke( $gateway, array( 'success' => true, 'paid' => false ) ), 'Explicit negative payment check eligible only for manual confirmation' );
foreach ( array( array( 'success' => true ), array( 'success' => false, 'paid' => false ), array( 'success' => true, 'paid' => true ), array( 'success' => true, 'paid' => 'false' ), null ) as $bad ) {
	check( ! $negative->invoke( $gateway, $bad ), 'Unverified negative payment check rejected' );
}
class TestRefundOrder extends TestOrder {
	public $notes = array();
	public function add_order_note( $note ) { $this->notes[] = $note; }
	public $refunds = array(), $paid = true, $refunded = 0, $tx = 'test-tx', $date_paid = true;
	public function get_payment_method() { return 'satdpaga_infinitepay'; }
	public function get_currency() { return 'BRL'; }
	public function is_paid() { return $this->paid; }
	public function get_date_paid() { return $this->date_paid; }
	public function get_transaction_id() { return $this->tx; }
	public function get_refunds() { return $this->refunds; }
	public function get_total_refunded() { return $this->refunded; }
	public function meta_exists( $key ) { return array_key_exists( $key, $this->meta ); }
}
function current_user_can( $capability ) { return $GLOBALS['refund_test_permission'] ?? true; }
$o = new TestRefundOrder( array( 1 => 5.00 ) );
$o->meta = array( '_satdpaga_order_nsu' => 'ref', '_satdpaga_slug' => 'slug', '_satdpaga_paid_amount' => 500 );
$candidate = $class->getMethod( 'refund_candidate_amount' );
$candidate->setAccessible( true );
check( 500 === $candidate->invoke( $gateway, $o ), 'Captured amount equals order total' );
check( ! $gateway->can_record_external_refund( $o ), 'No confirmation action without fresh check' );
$confirmation_key = $class->getMethod( 'refund_confirmation_key' );
$confirmation_key->setAccessible( true );
$key = $confirmation_key->invoke( $gateway, $o );
set_transient( $key, time(), 900 );
check( $gateway->can_record_external_refund( $o ), 'Confirmation action available after recent negative check' );
$GLOBALS['refund_test_permission'] = false;
check( ! $gateway->can_record_external_refund( $o ), 'Unauthorized confirmation blocked' );
$GLOBALS['refund_test_permission'] = true;
$o->refunds = array( 10 );
check( ! $gateway->can_record_external_refund( $o ), 'Existing refund blocks duplicate' );
$o->refunds = array(); $o->refunded = 1;
check( ! $gateway->can_record_external_refund( $o ), 'Partial refund blocks integral action' );
$o->refunded = 0; $o->total = 5.50;
check( ! $gateway->can_record_external_refund( $o ), 'Unreconciled amount blocks integral action' );
$o->total = 5; $o->paid = false;
check( ! $gateway->can_record_external_refund( $o ), 'Unpaid order blocked' );
$o->paid = true; $o->date_paid = false;
check( ! $gateway->can_record_external_refund( $o ), 'Missing historical paid date blocked' );
$o->date_paid = true; set_transient( $key, time() - 901, 900 );
check( ! $gateway->can_record_external_refund( $o ), 'Expired confirmation blocked' );

function get_transient( $key ) { return $GLOBALS['refund_test_transients'][ $key ] ?? false; }
function set_transient( $key, $value, $expiry ) { $GLOBALS['refund_test_transients'][ $key ] = $value; return true; }
function delete_transient( $key ) { unset( $GLOBALS['refund_test_transients'][ $key ] ); }
function __( $message, $domain = '' ) { return $message; }

$reason = $class->getMethod( 'refund_block_reason' );
$reason->setAccessible( true );
$o->total = 5; $o->paid = true; $o->date_paid = true;
check( '' === $reason->invoke( $gateway, $o ), 'Valid refund has no accounting block' );
$o->paid = false;
check( false !== strpos( $reason->invoke( $gateway, $o ), 'status atual' ), 'Explicit status block reason' );
$o->paid = true; $o->total = 6;
check( false !== strpos( $reason->invoke( $gateway, $o ), 'Valor confirmado' ), 'Explicit accounting mismatch reason' );
$o->total = 5; $o->tx = 'other-tx';
set_transient( $key, time(), 900 );
check( ! $gateway->can_record_external_refund( $o ), 'Negative check bound to original transaction' );

/* Exercise the real diagnostic and recording methods against controlled service and CRUD doubles. */
class WP_Error {
	private $message;
	public function __construct( $code, $message ) { $this->message = $message; }
	public function get_error_message() { return $this->message; }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function absint( $value ) { return abs( (int) $value ); }
function wc_format_decimal( $value, $places ) { return number_format( $value, $places, '.', '' ); }
// Mock only the HTTP transport; keep the actual API client and its validation.
function wp_json_encode( $data ) { return json_encode( $data ); }
function wp_remote_request( $url, $args ) {
	check( 'https://api.checkout.infinitepay.io/payment_check' === $url && 'POST' === $args['method'], 'Payment check uses original API endpoint' );
	$body = json_decode( $args['body'], true );
	check( 'ref' === $body['order_nsu'] && 'test-tx' === $body['transaction_nsu'] && 'slug' === $body['slug'], 'Payment check retains original transaction binding' );
	return array( 'code' => 200, 'body' => json_encode( $GLOBALS['refund_api_result'] ) );
}
function wp_remote_retrieve_response_code( $response ) { return $response['code']; }
function wp_remote_retrieve_body( $response ) { return $response['body']; }
class TestRefundDatabase {
	public $prefix = 'wp_';
	public function prepare( $query, $key ) { return $query; }
	public function get_var( $query ) { return '1'; }
}
$GLOBALS['wpdb'] = new TestRefundDatabase();
function wc_create_refund( $args ) {
	$GLOBALS['refund_created'][] = $args;
	$GLOBALS['test_order']->refunds = array( 99 );
	$GLOBALS['test_order']->refunded = (float) $args['amount'];
	return (object) array( 'id' => 99 );
}
$o = new TestRefundOrder( array( 1 => 5.00 ) );
$o->meta = array( '_satdpaga_order_nsu' => 'ref', '_satdpaga_slug' => 'slug', '_satdpaga_paid_amount' => 500, '_satdpaga_handle' => 'merchant' );
$GLOBALS['test_order'] = $o;
$GLOBALS['refund_created'] = array();
$GLOBALS['refund_test_transients'] = array();
$GLOBALS['refund_api_result'] = array( 'success' => true, 'paid' => false );
check( false === $gateway->record_external_refund( $o ), 'Cannot record before recent negative check' );
check( true === $gateway->diagnose_refund_status( $o ), 'Actual diagnostic enables confirmation' );
check( array() === $GLOBALS['refund_created'], 'Checking or dismissing confirmation does not create a refund' );
$GLOBALS['refund_api_result'] = array( 'success' => true, 'paid' => true );
check( false === $gateway->record_external_refund( $o ) && array() === $GLOBALS['refund_created'], 'Fresh positive payment check prevents refund registration' );
$GLOBALS['refund_test_transients'] = array();
$GLOBALS['refund_api_result'] = array( 'success' => true, 'paid' => false );
check( true === $gateway->diagnose_refund_status( $o ), 'Fresh negative check restores availability' );
check( true === $gateway->record_external_refund( $o ), 'Explicit confirmation registers local refund' );
$args = $GLOBALS['refund_created'][0];
check( '5.00' === $args['amount'] && false === $args['refund_payment'] && false === $args['restock_items'], 'Exact amount, no provider refund or restock' );
check( false === $gateway->record_external_refund( $o ) && 1 === count( $GLOBALS['refund_created'] ), 'Repeated request cannot create a second refund' );
