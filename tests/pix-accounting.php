<?php
// CLI-only test harness with fake WooCommerce objects. Never included in the plugin ZIP.
if ( PHP_SAPI !== 'cli' ) exit( 1 );
define( 'ABSPATH', __DIR__ );
class WC_Payment_Gateway {}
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
