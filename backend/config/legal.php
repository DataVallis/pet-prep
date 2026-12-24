<?php

/*
| Legal texts the parent accepts at sign-up (M2-10a): terms of use and
| privacy policy on petprep.si. The version is the date shown there
| (`legalUpdated` in the website's src/lib/site.ts). Bump it whenever a
| published text changes; users.terms_version records which one a parent
| accepted (stored only, returned nowhere).
*/
return [
    'terms_version' => env('LEGAL_TERMS_VERSION', '2026-12-28'),

    // The operator named in e-mail footers (App\Support\CompanyLine). Same data as the website's
    // `site.company` (src/lib/site.ts); not VAT-registered, so the tax number, never a VAT ID.
    'company' => [
        'name' => 'PetPrep d.o.o.',
        'address' => 'Cesta k Tamu 12, 2000 Maribor',
        'registration_number' => '7645902000',
        'tax_number' => '72832231',
    ],
];
