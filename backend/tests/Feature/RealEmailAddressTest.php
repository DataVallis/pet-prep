<?php

use App\Models\EmailContact;
use App\Models\PartnerInquiry;
use App\Support\EmailDomain;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/*
| M6-S15 (David 2026-12-22) — known fake addresses are refused at the public forms: reserved and
| placeholder domains, throw-away mailboxes, domains that receive no mail. DNS is faked.
*/

beforeEach(fn () => Http::preventStrayRequests());

/**
 * EmailDomain with DNS answers by record type (null = no answer) and a lookup counter.
 *
 * @param  array<int, list<array<string, mixed>>|null>  $answers
 */
function fakeEmailDns(array $answers, bool $dnsWorks = true): EmailDomain
{
    $fake = new class($answers, $dnsWorks) extends EmailDomain
    {
        public int $lookups = 0;

        public function __construct(private readonly array $answers, private readonly bool $dnsWorks) {}

        protected function records(string $domain, int $type): ?array
        {
            if ($domain === 'gmail.com') {
                return $this->dnsWorks ? [['target' => 'mx.google.com']] : [];
            }
            $this->lookups++;

            return array_key_exists($type, $this->answers) ? $this->answers[$type] : [];
        }
    };
    app()->instance(EmailDomain::class, $fake);
    config(['email_signups.check_dns' => true]);

    return $fake;
}

/** @return array<string, mixed> */
function realEmailBody(string $email): array
{
    return [
        'email' => $email, 'consent' => true, 'consent_version' => '2026-11', 'purpose' => 'early_access',
        'source' => 'early_access_form', 'page_path' => '/it/elimina-account', 'locale' => 'it',
    ];
}

it('refuses fake and throw-away addresses on every public form and stores nothing', function (string $email) {
    $this->postJson('/api/email-signups', realEmailBody($email))->assertUnprocessable()->assertJsonValidationErrors(['email']);
    $this->postJson('/api/summary-leads', ['email' => $email, 'consent' => true, 'consent_version' => '2026-11', 'source' => 'real_cost'])
        ->assertUnprocessable()->assertJsonValidationErrors(['email']);
    $this->postJson('/api/partner-inquiries', ['company' => 'X', 'contact_name' => 'Y', 'email' => $email, 'type' => 'other', 'message' => 'Z'])
        ->assertUnprocessable()->assertJsonValidationErrors(['email']);

    expect(EmailContact::count())->toBe(0)->and(PartnerInquiry::count())->toBe(0);
})->with([
    'example.com' => 'login-monitor@example.com',
    'capitals' => 'a@Example.ORG',
    'subdomain' => 'a@mail.example.net',
    '.test' => 'a@shop.test',
    '.invalid' => 'a@shop.invalid',
    'localhost' => 'a@localhost',
    'test.com' => 'a@test.com',
    'throw-away' => 'a@mailinator.com',
    'throw-away subdomain' => 'a@inbox.yopmail.com',
]);

it('keeps real providers off both lists', function (string $domain) {
    $check = new EmailDomain;

    expect($check->isReserved($domain))->toBeFalse()->and($check->isDisposable($domain))->toBeFalse();
})->with(['gmail.com', 'onet.pl', 'siol.net', 'icloud.com', 'privaterelay.appleid.com', 'web.de', 'outlook.com', 'proton.me', 'petprep.si', 'mytest.com', 'example.si']);

it('takes an address whose domain receives mail', function (array $answers) {
    fakeEmailDns($answers);

    $this->postJson('/api/email-signups', realEmailBody('ana@primer.si'))->assertNoContent();
    expect(EmailContact::sole()->email)->toBe('ana@primer.si');
})->with([
    'MX' => [[DNS_MX => [['target' => 'mx.primer.si']]]],
    'no MX, an A record' => [[DNS_A => [['ip' => '192.0.2.1']]]],
    'no MX, an AAAA record' => [[DNS_AAAA => [['ipv6' => '2001:db8::1']]]],
    'DNS gives no answer' => [[DNS_MX => null]],
    'DNS gives no answer for the address record' => [[DNS_A => null]],
]);

it('refuses an address whose domain receives no mail', function (array $answers) {
    fakeEmailDns($answers);

    $this->postJson('/api/email-signups', realEmailBody('ana@primer.si'))->assertUnprocessable()->assertJsonValidationErrors(['email']);
    expect(EmailContact::count())->toBe(0);
})->with([
    'no records' => [[]],
    'null MX' => [[DNS_MX => [['target' => '']]]],
]);

it('takes the address when the resolver says no domain exists, not even gmail.com', function () {
    fakeEmailDns([], dnsWorks: false);

    $this->postJson('/api/email-signups', realEmailBody('ana@primer.si'))->assertNoContent();
});

it('remembers the answer for a domain, but not a DNS outage', function () {
    Cache::flush();
    $dns = fakeEmailDns([DNS_MX => [['target' => 'mx.primer.si']]]);
    expect($dns->acceptsMail('primer.si'))->toBeTrue()->and($dns->acceptsMail('Primer.SI.'))->toBeTrue()
        ->and($dns->lookups)->toBe(1);

    Cache::flush();
    $down = fakeEmailDns([DNS_MX => null]);
    $down->acceptsMail('primer.si');
    $down->acceptsMail('primer.si');
    expect($down->lookups)->toBe(2);
});
