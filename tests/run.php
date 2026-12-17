<?php
require __DIR__ . '/bootstrap.php';
foreach (['endpoints', 'payload', 'signer', 'retry-policy'] as $f) {
    require __DIR__ . "/../includes/class-$f.php";
}

use WWR\Endpoints;
use WWR\Payload;
use WWR\Signer;
use WWR\Retry_Policy;

test('parses endpoint lines and skips junk', function () {
    $eps = Endpoints::parse("# comment\norder.created | https://a.test/x\n Order.Status.* , order.created| https://b.test/y \nbad | ftp://nope\n| https://c.test/z\n");
    eq(3, count($eps));
    eq(['order.status.*', 'order.created'], $eps[1]['events']);
    eq(['*'], $eps[2]['events']);
});

test('routes events with wildcards', function () {
    $eps = Endpoints::parse("order.created | https://a.test\norder.status.* | https://b.test\norder.status.completed | https://c.test\n* | https://a.test");
    eq(['https://a.test'], Endpoints::for_event($eps, 'order.created'));
    eq(['https://b.test', 'https://c.test', 'https://a.test'], Endpoints::for_event($eps, 'order.status.completed'));
    eq(['https://b.test', 'https://a.test'], Endpoints::for_event($eps, 'order.status.refunded'));
});

test('builds a compact payload', function () {
    $p = Payload::build('order.status.completed', [
        'id' => 42, 'number' => '1042', 'status' => 'completed', 'currency' => 'BDT', 'total' => '1500',
        'billing' => ['first_name' => 'Ana', 'email' => ' Ana@Example.COM ', 'phone' => '+8801712345678'],
        'items' => [['product_id' => 7, 'sku' => 'TS-1', 'name' => 'T-shirt', 'quantity' => 2, 'total' => 1500]],
    ], 'https://shop.test', 'processing');
    eq('1500.00', $p['order']['total']);
    eq('ana@example.com', $p['order']['customer']['email']);
    eq('processing', $p['order']['previous_status']);
    eq('1500.00', $p['order']['items'][0]['total']);
    eq(1, preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $p['id']));
    eq('{}', json_encode($p['order']['meta']));
});

test('signs bodies GitHub-style', function () {
    $h = Signer::headers('{"a":1}', 'secret', 1700000000);
    eq('sha256=' . hash_hmac('sha256', '{"a":1}', 'secret'), $h['X-Relay-Signature']);
    eq(true, Signer::verify('{"a":1}', $h['X-Relay-Signature'], 'secret'));
    eq(false, Signer::verify('{"a":2}', $h['X-Relay-Signature'], 'secret'));
});

test('retry policy backs off and gives up', function () {
    $r = new Retry_Policy(4, 60, 600);
    eq([60, 120, 240, null], [$r->delay(2), $r->delay(3), $r->delay(4), $r->delay(5)]);
    eq([true, true, true, false, false], [$r->retryable(0), $r->retryable(429), $r->retryable(503), $r->retryable(404), $r->retryable(400)]);
    eq(600, (new Retry_Policy(10, 60, 600))->delay(8));
});

done();
