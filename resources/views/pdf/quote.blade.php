{{-- The quote for the customer. QuotePdfService::viewData() gives it only what the customer may see. The texts on the
    conditions and the guarantee are those of the terms and of the trip page; the one on STO Garant is prescribed.
    The text on VAT is the owner's own. --}}
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="utf-8">
    <title>Offerte {{ $tripName }}</title>
    <style>
        {{-- The font of the site as TrueType, which dompdf needs. It takes one bold per family, here the 600 of the site. --}}
        @font-face { font-family: 'poppins'; font-weight: normal; src: url('{{ str_replace('\\', '/', resource_path('fonts/poppins')) }}/Poppins-Regular.ttf') format('truetype'); }
        @font-face { font-family: 'poppins'; font-weight: bold; src: url('{{ str_replace('\\', '/', resource_path('fonts/poppins')) }}/Poppins-SemiBold.ttf') format('truetype'); }

        @page { margin: 14mm 20mm 28mm; }

        body { font-family: 'poppins', 'dejavu sans'; font-size: 10pt; line-height: 1.5; color: #1e2d3d; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 0; vertical-align: top; }
        p { margin: 0; }
        a:link { color: #2d5f6e; text-decoration: none; }

        h1 { margin: 9mm 0 0; font-size: 21pt; line-height: 1.25; color: #2d5f6e; }
        h2 { margin: 7mm 0 1.5mm; font-size: 12pt; line-height: 1.4; color: #2d5f6e; page-break-after: avoid; }

        .logo { height: 17mm; }
        .right { text-align: right; }
        .muted { color: #4d6f80; }
        .kicker { font-size: 14pt; line-height: 1.3; font-weight: bold; color: #2d5f6e; }

        .facts { margin-top: 5mm; }
        .facts td { padding: 0.4mm 0; }
        .label { width: 38mm; color: #4d6f80; }

        .included td { padding: 0.4mm 0; }
        {{-- A line of this font is lower, which would put the check above the text --}}
        .included .check { width: 6mm; padding-top: 1.1mm; font-family: 'dejavu sans'; color: #2d5f6e; }

        .price { margin-top: 7mm; page-break-inside: avoid; }
        .price td { padding: 0.5mm 6mm; background-color: #f5f0e8; }
        .price tr:first-child td { padding-top: 4mm; }
        .price tr:last-child td { padding-bottom: 4mm; }
        .vat { margin-top: 2mm; page-break-before: avoid; page-break-inside: avoid; font-size: 9pt; }
        .total { font-size: 15pt; line-height: 1.4; font-weight: bold; color: #2d5f6e; }

        .conditions { page-break-inside: avoid; font-size: 9pt; }
        .conditions h3 { margin: 3mm 0 0; font-size: 9pt; }

        .foot { position: fixed; bottom: -17mm; left: 0; right: 0; border-top: 0.3mm solid #dcc7aa; padding-top: 3mm; font-size: 8pt; line-height: 1.6; color: #4d6f80; text-align: center; }
    </style>
</head>

<body>
    <div class="foot">
        {{ config('app.name') }} · {{ config('contact.address') }}, {{ config('contact.postal_code') }} {{ config('contact.city') }} · KvK {{ config('contact.kvk') }}<br>
        {{ config('contact.phone') }} · <a href="mailto:{{ config('contact.mail') }}">{{ config('contact.mail') }}</a> · <a href="{{ config('app.url') }}">{{ Str::after(config('app.url'), '://') }}</a>
    </div>

    <table>
        <tr>
            <td><img class="logo" src="{{ resource_path('images/logos/logo-text.svg') }}" alt="{{ config('app.name') }}"></td>
            <td class="right">
                <p class="kicker">Offerte</p>
                <p class="muted">{{ $date }}</p>
            </td>
        </tr>
    </table>

    <h1>{{ $tripName }}</h1>
    @if ($customerName)
        <p>Voor {{ $customerName }}</p>
    @endif

    <table class="facts">
        <tr>
            <td class="label">Vertrek</td>
            <td>{{ $departureDate }}</td>
        </tr>
        <tr>
            <td class="label">Terugkomst</td>
            <td>{{ $returnDate }}</td>
        </tr>
        <tr>
            <td class="label">Duur</td>
            <td>{{ $days }} {{ $days === 1 ? 'dag' : 'dagen' }}</td>
        </tr>
        <tr>
            <td class="label">Reizigers</td>
            <td>{{ $adults }} {{ $adults === 1 ? 'volwassene' : 'volwassenen' }}@if ($children) en {{ $children }} {{ $children === 1 ? 'kind' : 'kinderen' }}@endif</td>
        </tr>
    </table>

    <h2>Inbegrepen</h2>
    <table class="included">
        @foreach ($inclusions as $inclusion)
            <tr>
                <td class="check">✓</td>
                <td>{{ $inclusion }}</td>
            </tr>
        @endforeach
    </table>

    <table class="price">
        @if ($guaranteeFund)
            <tr>
                <td>Reissom</td>
                <td class="right">{{ $tripPrice }}</td>
            </tr>
            <tr>
                <td>Bijdrage garantiefonds</td>
                <td class="right">{{ $guaranteeFund }}</td>
            </tr>
        @endif
        <tr>
            <td class="total">Totaalprijs</td>
            <td class="total right">{{ $price }}</td>
        </tr>
        <tr>
            {{-- With children along it is an average, as they rarely cost the same --}}
            <td>{{ $children ? 'Gemiddeld per persoon' : 'Prijs per persoon' }}</td>
            <td class="right">{{ $pricePerPerson }}</td>
        </tr>
        <tr>
            <td>Geldig tot en met</td>
            <td class="right">{{ $validUntil }}</td>
        </tr>
    </table>
    <p class="vat">
        Alle prijzen zijn inclusief btw. Op deze reis is de bijzondere regeling voor reisbureaus van toepassing.
        Daarom zie je geen apart btw-bedrag op deze offerte.
    </p>

    <div class="conditions">
        <h2>Voorwaarden</h2>
        <p>
            Deze offerte is onder voorbehoud van beschikbaarheid. Op deze offerte zijn de algemene voorwaarden van
            {{ config('app.name') }} van toepassing. Je leest ze op
            <a href="{{ route('terms') }}">{{ Str::after(route('terms'), '://') }}</a>.
        </p>
        <h3>Betalingsgarantie via STO Garant</h3>
        <p>
            Dit aanbod valt onder de garantie van STO Garant. U kunt de voorwaarden van deze garantieregeling vinden op
            de website van STO Garant <a href="https://www.sto-garant.nl/downloads">(www.sto-garant.nl/downloads)</a>
        </p>
    </div>
</body>

</html>
