<?php

use App\Support\Auth\Totp;

// RFC 6238 appendix B (SHA1 secret "12345678901234567890"), last 6 of the 8 digits.
const TOTP_RFC_SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

it('matches the RFC 6238 test vectors', function (int $time, string $code) {
    expect(Totp::codeAt(TOTP_RFC_SECRET, Totp::step($time)))->toBe($code);
})->with([
    [59, '287082'],
    [1111111109, '081804'],
    [1111111111, '050471'],
    [1234567890, '005924'],
    [2000000000, '279037'],
]);

it('round-trips base32', function () {
    $bytes = random_bytes(20);
    expect(Totp::base32Decode(Totp::base32Encode($bytes)))->toBe($bytes)
        ->and(strlen(Totp::newSecret()))->toBe(32);
});

it('accepts ±1 step, refuses replays and junk', function () {
    $t = 1234567890;
    $code = Totp::codeAt(TOTP_RFC_SECRET, Totp::step($t));
    expect(Totp::verify(TOTP_RFC_SECRET, $code, $t))->toBe(Totp::step($t))
        ->and(Totp::verify(TOTP_RFC_SECRET, $code, $t + 30))->toBe(Totp::step($t))
        ->and(Totp::verify(TOTP_RFC_SECRET, $code, $t + 90))->toBeNull()
        ->and(Totp::verify(TOTP_RFC_SECRET, $code, $t, Totp::step($t)))->toBeNull()
        ->and(Totp::verify(TOTP_RFC_SECRET, '12ab56', $t))->toBeNull()
        ->and(Totp::verify(TOTP_RFC_SECRET, substr($code, 0, 3).' '.substr($code, 3), $t))->toBe(Totp::step($t));
});
