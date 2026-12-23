<?php

namespace App\Support;

/**
 * Who sends the e-mail: »PetPrep d.o.o., Cesta k Tamu 12, 2000 Maribor, … « for the footer of every
 * customer e-mail, in the e-mail's language. Data in config/legal.php `company`.
 */
class CompanyLine
{
    public static function for(string $locale): string
    {
        return (string) trans('company.line', [
            'name' => (string) config('legal.company.name'),
            'address' => (string) config('legal.company.address'),
            'registration' => (string) config('legal.company.registration_number'),
            'tax' => (string) config('legal.company.tax_number'),
        ], $locale);
    }
}
