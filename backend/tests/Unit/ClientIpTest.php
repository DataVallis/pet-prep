<?php

use App\Support\ClientIp;

it('groups a client into its network: IPv4 /24, IPv6 /48', function (string $ip, string $network) {
    expect(ClientIp::networkKey($ip))->toBe($network);
})->with([
    'ipv4' => ['203.0.113.77', '203.0.113.0/24'],
    'ipv4-mapped' => ['::ffff:203.0.113.77', '203.0.113.0/24'],
    'ipv6' => ['2001:db8:7:abcd::1', '2001:db8:7::/48'],
    'ipv6 same /48' => ['2001:db8:7:ffff:1:2:3:4', '2001:db8:7::/48'],
    'not an ip' => ['garbage', 'garbage'],
]);
