{{--
    Printable gift voucher (M6-S09, spec §3.2) — attached to the gift e-mail, rendered
    by Shop\VoucherPdfRenderer with dompdf: A4 portrait, two identical vouchers with a
    fold line. dompdf has no flex / grid: absolute positioning + tables; the text column flows
    so long titles (DE, FI …) wrap without overlapping.
    M6-S11 (2026-12-07): same look as the website voucher — mint art panel on the left
    (round dog + cat photos, mini Curio) and the line for the child under the title.
--}}
<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<title>{{ $t('pdf_title') }}</title>
<style>
@foreach ($fonts as $family => $path)
@font-face { font-family: '{{ $family }}'; font-style: normal; font-weight: normal; src: url('{{ $path }}') format('truetype'); }
@endforeach
@page { size: A4 portrait; margin: 0; }
html, body { margin: 0; padding: 0; }
body { color: #121614; font-family: 'InstrumentRegular'; }
.v { position: absolute; left: 48px; width: 698px; height: 470px; border: 6px solid #7FE0B4; border-radius: 26px; }
.fold { position: absolute; left: 0; top: 561px; width: 794px; border-top: 1px dashed #A3ADA6; }
.art { position: absolute; left: 0; top: 0; width: 200px; height: 470px; background: #DDF6EA; border-top-left-radius: 20px; border-bottom-left-radius: 20px; }
.pet { position: absolute; width: 118px; height: 118px; }
.curio { position: absolute; left: 50px; top: 300px; width: 110px; height: 145px; }
.body { position: absolute; left: 226px; top: 26px; width: 440px; }
.mark { width: 48px; height: 48px; }
.eyebrow { font-family: 'InstrumentSemiBold'; font-size: 13px; letter-spacing: 1.4px; color: #1A7A55; }
.title { font-family: 'BricolageExtraBold'; font-size: 26px; line-height: 1.1; }
.child { margin-top: 14px; font-family: 'BricolageBold'; font-size: 20px; line-height: 1.2; color: #1A7A55; }
.tag { margin-top: 6px; font-family: 'InstrumentMedium'; font-size: 15px; line-height: 1.35; color: #5A635D; }
.fields { margin-top: 14px; width: 440px; }
.label { font-family: 'InstrumentSemiBold'; font-size: 13px; color: #5A635D; }
.line { border-bottom: 1px solid #A3ADA6; height: 30px; }
.code { margin-top: 20px; width: 440px; background: #DDF6EA; border-radius: 16px; text-align: center; padding: 12px 0; }
.codetxt { font-family: 'BricolageBold'; font-size: 28px; letter-spacing: 3px; }
.foot { position: absolute; left: 226px; top: 420px; width: 440px; font-size: 13px; color: #5A635D; }
td { padding: 0; vertical-align: bottom; }
</style>
</head>
<body>
@foreach ([30, 592] as $top)
<div class="v" style="top: {{ $top }}px;">
    <div class="art">
        <img class="pet" style="left: 20px; top: 28px;" src="{{ $dog }}" alt="">
        <img class="pet" style="left: 62px; top: 168px;" src="{{ $cat }}" alt="">
        <img class="curio" src="{{ $curio }}" alt="">
    </div>
    <div class="body">
        <table style="width: 440px;"><tr>
            <td style="width: 60px; vertical-align: top;"><img class="mark" src="{{ $mark }}" alt=""></td>
            <td style="vertical-align: top;">
                <div class="eyebrow">{{ mb_strtoupper($t('pdf_title')) }}</div>
                <div class="title">{{ $t('pdf_product') }}</div>
            </td>
        </tr></table>
        <div class="child">{{ $t('pdf_child') }}</div>
        <div class="tag">{{ $t('pdf_tagline') }}</div>
        <table class="fields"><tr>
            <td style="width: 48%;"><div class="label">{{ $t('pdf_for') }}</div><div class="line"></div></td>
            <td style="width: 4%;"></td>
            <td style="width: 48%;"><div class="label">{{ $t('pdf_from') }}</div><div class="line"></div></td>
        </tr></table>
        <div class="code">
            <div class="label">{{ $t('pdf_code') }}</div>
            <div class="codetxt">{{ $code }}</div>
        </div>
    </div>
    <div class="foot">{{ $t('pdf_valid') }}: {{ $validUntil }} · {{ $t('pdf_redeem') }} {{ $redeemDisplay }}</div>
</div>
@endforeach
<div class="fold"></div>
</body>
</html>
