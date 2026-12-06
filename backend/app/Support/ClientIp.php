<?php

namespace App\Support;

/**
 * Rate-limit identity of a client address (M2-02).
 *
 * An IPv6 client usually controls a whole /64 (SLAAC, privacy addresses),
 * so per-address limits would be trivial to dodge: IPv6 is keyed on its /64
 * prefix ("2001:db8:1:2::/64"). IPv4 stays the full address.
 */
final class ClientIp
{
    public static function rateLimitKey(?string $ip): string
    {
        $ip = (string) $ip;

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
            return $ip;
        }

        $packed = inet_pton($ip);
        if ($packed === false || strlen($packed) !== 16) {
            return $ip;
        }

        // IPv4-mapped (::ffff:a.b.c.d) → the IPv4 address.
        if (str_starts_with($packed, str_repeat("\0", 10)."\xff\xff")) {
            return (string) inet_ntop(substr($packed, 12));
        }

        return inet_ntop(substr($packed, 0, 8).str_repeat("\0", 8)).'/64';
    }

    /**
     * Coarse network of a client — IPv4 /24, IPv6 /48 (security review 2026-12-06).
     * Used where per-address keys are cheap to rotate (an attacker on IPv6 gets a
     * fresh /64 for every request out of one /48 allocation): the child PIN
     * login's strict mode counts failures per network as well.
     */
    public static function networkKey(?string $ip): string
    {
        $ip = (string) $ip;
        $packed = filter_var($ip, FILTER_VALIDATE_IP) === false ? false : inet_pton($ip);
        if ($packed === false) {
            return $ip;
        }

        // IPv4-mapped (::ffff:a.b.c.d) → the IPv4 network.
        if (strlen($packed) === 16 && str_starts_with($packed, str_repeat("\0", 10)."\xff\xff")) {
            $packed = substr($packed, 12);
        }

        if (strlen($packed) === 4) {
            return inet_ntop(substr($packed, 0, 3)."\0").'/24';
        }

        return inet_ntop(substr($packed, 0, 6).str_repeat("\0", 10)).'/48';
    }
}
