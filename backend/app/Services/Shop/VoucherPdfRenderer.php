<?php

namespace App\Services\Shop;

use App\Models\GiftVoucher;
use App\Services\CertificatePdfRenderer;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;

/**
 * The printable gift voucher PDF attached to the gift e-mail (M6-S09, spec §3.2) —
 * the same voucher the website's thank-you page draws. dompdf like the certificate
 * (remote off, fonts from resources/fonts). Since M6-S11 it carries the website
 * voucher's art panel: round dog + cat photos and a mini Curio, plus the line for the child.
 */
class VoucherPdfRenderer
{
    public function render(GiftVoucher $voucher, string $locale): string
    {
        $t = fn (string $key, array $replace = []): string => (string) trans('shop.'.$key, $replace, $locale);
        $html = view('emails.shop.voucher-pdf', [
            'locale' => $locale,
            't' => $t,
            'fonts' => CertificatePdfRenderer::fonts(),
            'mark' => CertificatePdfRenderer::svgDataUri('mark.svg'),
            // M6-S11: the same art as the website voucher (dog + cat + mini Curio).
            'dog' => self::pngDataUri('voucher-dog.png'),
            'cat' => self::pngDataUri('voucher-cat.png'),
            'curio' => self::pngDataUri('voucher-curio.png'),
            'code' => $voucher->code(),
            'validUntil' => ShopLinks::date($voucher->expires_at, $locale),
            'redeemDisplay' => ShopLinks::redeemDisplay($locale),
        ])->render();

        $cache = storage_path('framework/cache/dompdf');
        File::ensureDirectoryExists($cache);
        $options = new Options;
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setChroot([resource_path('fonts'), resource_path('certificates')]);
        $options->setFontDir($cache);
        $options->setFontCache($cache);
        $options->setTempDir($cache);
        $options->setDpi(96);
        $options->setIsFontSubsettingEnabled(true);
        $options->setDefaultFont('InstrumentRegular');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->addInfo('Title', $t('pdf_title'));
        $dompdf->addInfo('Creator', 'PetPrep');

        return (string) $dompdf->output();
    }

    /** A picture from resources/certificates as a data URI (dompdf runs with remote off). */
    public static function pngDataUri(string $file): string
    {
        return 'data:image/png;base64,'.base64_encode((string) file_get_contents(resource_path('certificates/'.$file)));
    }

    public static function fileName(string $locale): string
    {
        return trans('shop.pdf_file', [], $locale).'.pdf';
    }
}
