<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Tells a made-up or throw-away e-mail domain from a real one (M6-S15, David 2026-12-22: known fake
 * addresses are refused at the form). Only the domain is looked at, never logged; used by App\Rules\RealEmailAddress.
 *
 * The website keeps its own copy of the lists for /api/subscribe (pet-prep-website
 * src/lib/emailDomain.ts, src/data/disposable-email-domains.json) — change both.
 */
class EmailDomain
{
    /** Top-level names that never exist on the internet (RFC 2606, RFC 6761, RFC 6762, RFC 7686, ICANN .internal). */
    public const RESERVED_TLDS = ['test', 'example', 'invalid', 'localhost', 'local', 'internal', 'onion', 'alt', 'arpa'];

    /** Reserved example domains (RFC 2606) and the usual made-up ones; subdomains included. */
    public const PLACEHOLDER_DOMAINS = ['example.com', 'example.net', 'example.org', 'example.edu', 'test.com', 'domain.com', 'asdf.com'];

    /** disposable-email-domains/disposable-email-domains (CC0), one lower-case domain per line. */
    private const DISPOSABLE_LIST = 'data/disposable-email-domains.txt';

    /** A domain that always has an MX: when even this one has none, DNS is broken, not the address. */
    private const CONTROL_DOMAIN = 'gmail.com';

    private const MAIL_CACHE_HOURS = 24;

    private const NO_MAIL_CACHE_MINUTES = 10;

    public function isReserved(string $domain): bool
    {
        $domain = self::normalize($domain);
        $labels = explode('.', $domain);

        return in_array(end($labels), self::RESERVED_TLDS, true)
            || array_intersect(self::withParents($domain), self::PLACEHOLDER_DOMAINS) !== [];
    }

    public function isDisposable(string $domain): bool
    {
        $list = "\n".file_get_contents(resource_path(self::DISPOSABLE_LIST));
        foreach (self::withParents(self::normalize($domain)) as $candidate) {
            if (str_contains($list, "\n{$candidate}\n")) {
                return true;
            }
        }

        return false;
    }

    /**
     * Can the domain receive mail: an MX record, or an address record when it has no MX (RFC 5321).
     * A »null MX« (RFC 7505) means it accepts none. When DNS does not answer the domain counts as
     * real: a DNS outage must not lose a parent's sign-up.
     */
    public function acceptsMail(string $domain): bool
    {
        $domain = self::normalize($domain);
        $key = 'email-domain:'.sha1($domain);
        $cached = Cache::get($key);
        if (is_bool($cached)) {
            return $cached;
        }

        $accepts = $this->lookUp($domain);
        if ($accepts === null) {
            return true;
        }
        Cache::put($key, $accepts, $accepts ? now()->addHours(self::MAIL_CACHE_HOURS) : now()->addMinutes(self::NO_MAIL_CACHE_MINUTES));

        return $accepts;
    }

    /** null = DNS gave no answer. */
    private function lookUp(string $domain): ?bool
    {
        $mx = $this->records($domain, DNS_MX);
        if ($mx === null) {
            return null;
        }
        if ($mx !== []) {
            return array_filter($mx, fn (array $r) => trim((string) ($r['target'] ?? ''), '.') !== '') !== [];
        }

        $a = $this->records($domain, DNS_A);
        if ($a !== null && $a !== []) {
            return true;
        }
        $aaaa = $this->records($domain, DNS_AAAA);
        if ($aaaa !== null && $aaaa !== []) {
            return true;
        }

        // A broken resolver can answer »does not exist« for everything, so a refusal needs a working control lookup.
        return $a === null || $aaaa === null || ! $this->records(self::CONTROL_DOMAIN, DNS_MX) ? null : false;
    }

    /**
     * DNS records of one type; [] = the domain or the record does not exist, null = no answer.
     *
     * @return list<array<string, mixed>>|null
     */
    protected function records(string $domain, int $type): ?array
    {
        // The trailing dot keeps the server's own search domains out of the lookup.
        $records = @dns_get_record($domain.'.', $type);

        return $records === false ? null : $records;
    }

    private static function normalize(string $domain): string
    {
        return rtrim(strtolower(trim($domain)), '.');
    }

    /**
     * The domain and its parents, without the bare top-level name: a.b.com → a.b.com, b.com.
     *
     * @return list<string>
     */
    private static function withParents(string $domain): array
    {
        $labels = explode('.', $domain);
        $out = [];
        for ($i = 0; $i < count($labels) - 1; $i++) {
            $out[] = implode('.', array_slice($labels, $i));
        }

        return $out;
    }
}
