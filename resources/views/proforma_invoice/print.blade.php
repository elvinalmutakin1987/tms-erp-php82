@php
    use Carbon\Carbon;
    use Illuminate\Support\Number;
    use SimpleSoftwareIO\QrCode\Facades\QrCode;
    use App\Models\Approval_flow;
    use App\Models\Approval_status;
    use App\Models\Approval_process;
    use App\Models\Approval_step;
    use App\Models\Proforma_invoice;
    use App\Models\Proforma_invoice_detail;
    use App\Models\Contract;
    use App\Models\Contract_rate;
    use App\Models\Contract_fmf;
    use App\Models\Unit_target;
    use App\Models\Maintenance;
    use App\Models\Daily_report;
    use App\Models\Daily_report_detail;
    use App\Models\Unit;

    $qrDate = $proforma_invoice->date ? Carbon::parse($proforma_invoice->date)->format('d-m-Y') : '-';

    $qrText =
        'PT. Tunas Mitra Sejati' .
        "\n" .
        "\n" .
        'Nomor Proforma Invoice : ' .
        $proforma_invoice->proforma_no .
        "\n" .
        'Tanggal : ' .
        $qrDate .
        "\n" .
        'Client : ' .
        optional($proforma_invoice->client_vendor)->name .
        "\n" .
        'Total : ' .
        Number::format($proforma_invoice->total ?? 0, 0) .
        "\n" .
        'Telah disetujui secara digital.';

    $qrImage = QrCode::format('svg')->size(150)->margin(1)->generate($qrText);

    // SVG renderer avoids the optional Imagick PHP extension and is supported by DomPDF.
    $qrBase64 = 'data:image/svg+xml;base64,' . base64_encode($qrImage);

    $layout = 'potrait';
    // if ($proforma_invoice->contract->service->type === 'Unit Rental') {
    //     $layout = 'potrait';
    // } elseif ($proforma_invoice->contract->service->type === 'LCT') {
    //     $layout = 'landscape';
    // } elseif ($proforma_invoice->contract->service->type === 'Explosive Material Transport') {
    //     $layout = 'landscape';
    // } elseif ($proforma_invoice->contract->service->type === 'Pallet') {
    //     $layout = 'landscape';
    // }
@endphp

<style>
    * {
        box-sizing: border-box;
    }

    body {
        font-family: "Times New Roman", Times, serif;
        margin: 0;
        padding: 0;
        font-size: 12px;
        color: #000;
    }

    .table-p2h {
        width: 100%;
        border-collapse: collapse;
        border-spacing: 0;
        margin: 0;
        padding: 0;
        table-layout: fixed;
    }

    .table-p2h th,
    .table-p2h td {
        border: 1px solid #000;
        padding: 6px 7px;
        vertical-align: top;
        line-height: 1.25;
        word-wrap: break-word;
    }

    .table-p2h .doc-header-wrapper {
        padding: 0 !important;
        border: 0 !important;
        line-height: 0;
    }

    .doc-header-table {
        width: 100%;
        border-collapse: collapse;
        border-spacing: 0;
        table-layout: fixed;
        border: none !important;
    }

    .doc-header-table td {
        border: 0px solid #000;
        padding: 8px 10px;
        vertical-align: middle;
        line-height: 1.2;
    }

    .doc-header-vendor {
        width: 100%;
        border-collapse: collapse;
        border-spacing: 0;
        table-layout: fixed;
        border: none !important;
    }

    .doc-header-vendor-td {
        border: none !important;
        vertical-align: middle;
        border-spacing: 0;
        font-weight: 700;
        font-size: 12pt;
        padding-top: 0;
    }

    .doc-header-detail {
        width: 100%;
        border-collapse: collapse;
        border-spacing: 0;
        table-layout: fixed;
        border: none !important;
    }

    .doc-header-detail td {
        border: none !important;
        padding: 0px;
        line-height: 1.2;
    }

    .logo-cell {
        width: 20%;
        text-align: center;
    }

    .title-cell {
        text-align: left;
    }

    .doc-title {
        font-size: 15pt;
        font-weight: 700;
        letter-spacing: .6px;
        line-height: 1.1;
    }

    .doc-subtitle {
        margin-top: 2px;
        font-size: 8.5pt;
        letter-spacing: .05px;
    }

    .avoid-break {
        page-break-inside: avoid;
    }

    img {
        display: block;
    }

    .custom-table-no-body-border tbody td {
        border-top: 0 !important;
        border-bottom: 0 !important;
    }

    .custom-table-no-body-border tbody tr:last-child td {
        border-bottom: 1px solid #000 !important;
    }

    /* Hilangkan garis kanan kolom 1, 2, dan 3 di body, kecuali baris pertama */
    .custom-table-no-body-border tbody td:nth-child(1),
    .custom-table-no-body-border tbody td:nth-child(2),
    .custom-table-no-body-border tbody td:nth-child(3),
    {
    border-right: 0 !important;
    }

    .custom-table-no-body-border tbody td:nth-child(4),
    {
    border-left: 0 !important;
    }

    /* Hilangkan garis kanan header kolom pertama dan kedua */
    .custom-table-no-body-border thead th:nth-child(1),
    .custom-table-no-body-border thead th:nth-child(2) {
        border-right: 0 !important;
    }

    @media print {
        @page {
            size: A4 {{ $layout }} !important;
            margin: 14px 14px 20px 14px !important;
        }

        thead {
            display: table-header-group !important;
        }

        tfoot {
            display: table-footer-group !important;
        }

        table {
            page-break-inside: auto;
        }

        tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }

        * {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>
<table class="table-p2h">
    <thead>
        <tr>
            <th class="doc-header-wrapper">
                <table class="doc-header-table">
                    <tr>
                        <td class="logo-cell">
                            <img src="{{ public_path('assets/images/tms_logo.png') }}" alt="Logo"
                                style="max-width:120px;height:auto;margin:0 auto;">
                        </td>

                        <td class="title-cell">
                            <div class="doc-title">PT. TUNAS MITRA SEJATI</div>
                            <div class="doc-subtitle">Perum GPL Munthe Hatari A4-05</div>
                            <div class="doc-subtitle">Sangatta - Kutai Timur</div>
                            <div class="doc-subtitle">Telp. (0549)-2129100 Cp. 082370205584</div>
                        </td>
                    </tr>
                </table>
            </th>
        </tr>

        <tr>
            <th class="doc-header-wrapper">
                <div class="doc-title" style="padding-top: 15px">
                    PROFORMA INVOICE
                </div>
            </th>
        </tr>
    </thead>
</table>

@if (
    $proforma_invoice->contract->service->type == 'Unit Rental' ||
        $proforma_invoice->contract->service->type == 'Fuel Truck Rental')
    <table class="table-p2h"
        style="border: 1px double #000; border-collapse: separate; border-spacing: 1px; width: 100%;">
        <tbody>
            <tr>
                <td style="padding: 8px;">
                    <table class="doc-header-vendor" style="padding-bottom: 10px">
                        <tr>
                            <td style="width: 50%" class="doc-header-vendor-td">
                                Client
                            </td>
                            <td style="width: 50%" class="doc-header-vendor-td"></td>
                        </tr>
                        <tr>
                            <td style="width: 50%">
                                <table class="doc-header-detail">
                                    <tr>
                                        <td style="width: 30%">Name</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>{{ $proforma_invoice->client_vendor->name ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Address</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>{{ $proforma_invoice->client_vendor->address ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Phone</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>{{ $proforma_invoice->client_vendor->phone ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Email</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>{{ $proforma_invoice->client_vendor->email ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Contract No.</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td><b>{{ $contract->contract_no ?? '' }}</b></td>
                                    </tr>
                                </table>
                            </td>

                            <td style="width: 50%">
                                <table class="doc-header-detail">
                                    <tr>
                                        <td style="width: 30%">PI. No</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td><b>{{ $proforma_invoice->proforma_no }}</b></td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Date</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>
                                            {{ \Carbon\Carbon::parse($proforma_invoice->date)->locale('id')->translatedFormat('d F Y') }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Reff</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>

                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Currency</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>IDR</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                    @php
                        $unit_id = $proforma_invoice->unit_id;
                        $price = $proforma_invoice->unit_target->price;
                        $target = $proforma_invoice->unit_target->target;
                        $excelRound = function ($value, int $precision = 2) {
                            return round((float) $value, $precision, PHP_ROUND_HALF_UP);
                        };
                        $year = (int) $year;
                        $month = (int) $month;
                        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
                        $endDate = $startDate->copy()->endOfMonth();
                        $hariKerja = $startDate->daysInMonth;
                        $totalJamKerja = $hariKerja * 24;
                        $totalBreakdownSeconds = Maintenance::whereYear('date', $year)
                            ->whereMonth('date', $month)
                            ->where('unit_id', $unit_id)
                            ->where('status', '!=', 'Draft')
                            ->selectRaw('COALESCE(SUM(TIME_TO_SEC(work_duration)), 0) as total_seconds')
                            ->value('total_seconds');
                        $total_breakdown = $excelRound($totalBreakdownSeconds / 3600, 2);
                        $price = $excelRound($price ?? 0, 2);
                        $target = $excelRound($target ?? 0, 2);
                        if ($totalJamKerja > 0) {
                            $pa = 100 - ($total_breakdown / $totalJamKerja) * 100;
                        } else {
                            $pa = 0;
                        }
                        $pa = max(0, min(100, $pa));
                        $pa = $excelRound($pa, 2);
                        $penalty = $pa >= $target ? 0 : $excelRound(((100 - $pa) / 100) * $price, 2);
                        $total_payment = $price - $penalty;
                        $total_payment = max(0, min($price, $total_payment));
                        $total_payment = $excelRound($total_payment, 2);
                    @endphp

                    <table class="custom-table-no-body-border"
                        style="width: 100%; border-collapse: separate; border-spacing: 0;">
                        <thead>
                            <tr>
                                <th scope="col" style="width: 30%">Order Number</th>
                                <th scope="col" style="width: 50%">Description</th>
                                <th scope="col" style="width: 20%" colspan="2">Amount</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr>
                                <td class="p-1">
                                    <b>{{ $contract->contract_no }}</b>
                                </td>

                                <td class="p-1">
                                    {{ $proforma_invoice->unit_target->unit->description }}
                                    (<b>{{ $proforma_invoice->unit_target->unit->vehicle_no }}</b>)
                                </td>

                                <td class="p-1" width="10px"></td>
                                <td class="p-1"></td>
                            </tr>

                            <tr>
                                <td class="p-1">
                                    (Rate IDR {{ Number::format($price, precision: 0) }})
                                </td>

                                <td class="p-1">
                                    Periode
                                    <b>
                                        {{ $startDate->locale('id')->translatedFormat('d F Y') }}
                                        -
                                        {{ $endDate->locale('id')->translatedFormat('d F Y') }}
                                    </b>
                                </td>

                                <td class="p-1" width="10px"></td>
                                <td class="p-1"></td>
                            </tr>

                            <tr>
                                <td class="p-1"></td>

                                <td class="p-1">
                                    1. Target PA &nbsp;&nbsp; {{ Number::format($target, precision: 2) }}%
                                </td>

                                <td class="p-1" width="10px"></td>
                                <td class="p-1"></td>
                            </tr>

                            <tr>
                                <td class="p-1"></td>

                                <td class="p-1">
                                    2. Actual Hari Kerja {{ $hariKerja }} <br>
                                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ({{ $hariKerja }} hari @
                                    Rp.
                                    {{ Number::format($price, precision: 0) }})
                                </td>

                                <td class="p-1" width="10px">IDR</td>
                                <td class="p-1" style="text-align: right">
                                    {{ Number::format($price, precision: 0) }}
                                </td>
                            </tr>

                            <tr>
                                <td class="p-1"></td>

                                <td class="p-1">
                                    3. Aktual PA <br>
                                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Jam Tersedia
                                    {{ $hariKerja }} x 24 Jam =
                                    {{ Number::format($totalJamKerja, precision: 0) }} Jam
                                    <br>

                                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Breakdown =
                                    <b>{{ Number::format($total_breakdown, precision: 2) }}</b> Jam
                                    <br>

                                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; PA =
                                    {{ Number::format($pa, precision: 2) }}%
                                </td>

                                <td class="p-1" width="10px"></td>
                                <td class="p-1"></td>
                            </tr>

                            <tr>
                                <td class="p-1"></td>

                                <td class="p-1">
                                    4. Penalty / Potongan Breakdown (PA)
                                </td>

                                <td class="p-1" width="10px">IDR</td>

                                <td class="p-1" style="text-align: right">
                                    {{ Number::format($penalty, precision: 0) }}
                                </td>
                            </tr>

                            <tr>
                                <td class="p-1"></td>

                                <td class="p-1">
                                    5. Total Payment
                                </td>

                                <td class="p-1" width="10px">IDR</td>

                                <td class="p-1" style="text-align: right">
                                    {{ Number::format($total_payment, precision: 0) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
@elseif($proforma_invoice->contract->service->type == 'LCT')
    <table class="table-p2h"
        style="border: 1px double #000; border-collapse: separate; border-spacing: 1px; width: 100%;">
        <tbody>
            <tr>
                <td style="padding: 8px;">
                    <table class="doc-header-vendor" style="padding-bottom: 10px">
                        <tr>
                            <td style="width: 50%" class="doc-header-vendor-td">
                                Client
                            </td>
                            <td style="width: 50%" class="doc-header-vendor-td"></td>
                        </tr>
                        <tr>
                            <td style="width: 50%">
                                <table class="doc-header-detail">
                                    <tr>
                                        <td style="width: 30%">Name</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>{{ $proforma_invoice->client_vendor->name ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Address</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>{{ $proforma_invoice->client_vendor->address ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Phone</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>{{ $proforma_invoice->client_vendor->phone ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Email</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>{{ $proforma_invoice->client_vendor->email ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Contract No.</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td><b>{{ $contract->contract_no ?? '' }}</b></td>
                                    </tr>
                                </table>
                            </td>
                            <td style="width: 50%">
                                <table class="doc-header-detail">
                                    <tr>
                                        <td style="width: 30%">PI. No</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td><b>{{ $proforma_invoice->proforma_no }}</b></td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Date</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>
                                            {{ \Carbon\Carbon::parse($proforma_invoice->date)->locale('id')->translatedFormat('d F Y') }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Reff</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>

                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Currency</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>IDR</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>

                    <table
                        style="border: 1px double #000; border-collapse: collapse; border-spacing: 1px; width: 100%;">
                        <thead>
                            <tr>
                                <th scope="col" style="width: 5px; vertical-align:middle">No.</th>
                                <th scope="col" style="vertical-align:middle">Item</th>
                                <th scope="col" style="width: 10%; vertical-align:middle">Unit</th>
                                <th scope="col" style="width: 13%; vertical-align:middle">Rate (IDR)</th>
                                <th scope="col" style="width: 8%; vertical-align:middle">Qty</th>
                                <th scope="col" style="width: 13%; vertical-align:middle">Amount (IDR)</th>
                                <th scope="col" style="width: 8%; vertical-align:middle">Qty PTD</th>
                                <th scope="col" style="width: 13%; vertical-align:middle">PTD Amount (IDR)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $contract_rate = Contract_rate::where('contract_id', $contract->id)->get();
                                $proforma_invoice_old = Proforma_invoice::where('contract_id', $contract->id)->pluck(
                                    'id',
                                );
                                $contract_fmf = Contract_fmf::where('contract_id', $contract->id)
                                    ->where('year', $year)
                                    ->first();
                                $fix_monthly_fee = $contract_fmf->value;
                                $fmf_qty = 1;
                                $fmf_qty_ptd = Proforma_invoice_detail::where('contract_id', $contract->id)
                                    ->where('contract_fmf_id', $contract_fmf->id)
                                    ->whereIn('proforma_invoice_id', $proforma_invoice_old)
                                    ->count();
                                $fmf_amount_ptd = Proforma_invoice_detail::where('contract_id', $contract->id)
                                    ->where('contract_fmf_id', $contract_fmf->id)
                                    ->whereIn('proforma_invoice_id', $proforma_invoice_old)
                                    ->sum('value');

                                $total_amount = 0;
                                $total_amount_ptd = 0;
                            @endphp
                            @foreach ($proforma_invoice->proforma_invoice_detail as $proforma_invoice_detail)
                                @if ($proforma_invoice_detail->contract_rate_id == null && $proforma_invoice_detail->contract_fmf_id != null)
                                    <tr>
                                        <td style="text-align:center">
                                            {{ $loop->iteration }}
                                        </td>
                                        <td>
                                            Fix Monthly Fee
                                        </td>
                                        <td style="text-align: center">
                                            Month
                                        </td>
                                        <td style="text-align: right">
                                            {{ Number::format($proforma_invoice_detail->value ?? 0, precision: 0) }}
                                        </td>
                                        <td style="text-align: right">
                                            {{ Number::format($proforma_invoice_detail->qty ?? 0, precision: 2) }}
                                        </td>
                                        <td style="text-align: right">
                                            {{ Number::format($proforma_invoice_detail->amount ?? 0, precision: 0) }}
                                        </td>
                                        <td style="text-align: right">
                                            {{ Number::format($proforma_invoice_detail->ptd_qty ?? 0, precision: 2) }}
                                        </td>
                                        <td style="text-align: right">
                                            {{ Number::format($proforma_invoice_detail->ptd_amount ?? 0, precision: 0) }}
                                        </td>
                                    </tr>
                                @else
                                    <tr>
                                        <td style="text-align:center">
                                            {{ $loop->iteration }}
                                        </td>
                                        <td>
                                            {{ $proforma_invoice_detail->contract_rate->service_item }}
                                        </td>
                                        <td style="text-align: center">
                                            Trip
                                        </td>
                                        <td style="text-align: right">
                                            {{ Number::format($proforma_invoice_detail->rate ?? 0, precision: 0) }}
                                        </td>
                                        <td style="text-align: right">
                                            {{ Number::format($proforma_invoice_detail->qty ?? 0, precision: 2) }}
                                        </td>
                                        <td style="text-align: right">
                                            {{ Number::format($proforma_invoice_detail->amount ?? 0, precision: 0) }}
                                        </td>
                                        <td style="text-align: right">
                                            {{ Number::format($proforma_invoice_detail->ptd_qty ?? 0, precision: 2) }}
                                        </td>
                                        <td style="text-align: right">
                                            {{ Number::format($proforma_invoice_detail->ptd_amount ?? 0, precision: 0) }}
                                        </td>
                                    </tr>
                                @endif
                                @php
                                    $total_amount += $proforma_invoice_detail->amount;
                                    $total_amount_ptd += $proforma_invoice_detail->ptd_amount;
                                @endphp
                            @endforeach
                            <tr>
                                <td colspan="5" style="text-align:right"><b>Total</b></td>
                                <td style="text-align: right"><b>{{ Number::format($total_amount, precision: 0) }}</b>
                                </td>
                                <td></td>
                                <td style="text-align: right">
                                    <b>{{ Number::format($total_amount_ptd, precision: 0) }}</b>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
@elseif($proforma_invoice->contract->service->type == 'Explosive Material Transport')
    <table class="table-p2h"
        style="border: 1px double #000; border-collapse: separate; border-spacing: 1px; width: 100%;">
        <tbody>
            <tr>
                <td style="padding: 8px;">
                    <table class="doc-header-vendor" style="padding-bottom: 10px">
                        <tr>
                            <td style="width: 50%" class="doc-header-vendor-td">
                                Client
                            </td>
                            <td style="width: 50%" class="doc-header-vendor-td"></td>
                        </tr>
                        <tr>
                            <td style="width: 50%">
                                <table class="doc-header-detail">
                                    <tr>
                                        <td style="width: 30%">Name</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>{{ $proforma_invoice->client_vendor->name ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Address</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>{{ $proforma_invoice->client_vendor->address ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Phone</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>{{ $proforma_invoice->client_vendor->phone ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Email</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>{{ $proforma_invoice->client_vendor->email ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Contract No.</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td><b>{{ $contract->contract_no ?? '' }}</b></td>
                                    </tr>
                                </table>
                            </td>
                            <td style="width: 50%">
                                <table class="doc-header-detail">
                                    <tr>
                                        <td style="width: 30%">PI. No</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td><b>{{ $proforma_invoice->proforma_no }}</b></td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Date</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>
                                            {{ \Carbon\Carbon::parse($proforma_invoice->date)->locale('id')->translatedFormat('d F Y') }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Reff</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>

                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Currency</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>IDR</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>

                    <table
                        style="border: 1px double #000; border-collapse: collapse; border-spacing: 1px; width: 100%;">
                        <thead>
                            <tr>
                                <th scope="col" style="width: 5px; vertical-align:middle">No.</th>
                                <th scope="col" style="vertical-align:middle">Item</th>
                                <th scope="col" style="width: 10%; vertical-align:middle">Unit</th>
                                <th scope="col" style="width: 13%; vertical-align:middle">Rate (IDR)</th>
                                <th scope="col" style="width: 8%; vertical-align:middle">Qty</th>
                                <th scope="col" style="width: 13%; vertical-align:middle">Amount (IDR)</th>
                                <th scope="col" style="width: 8%; vertical-align:middle">Qty PTD</th>
                                <th scope="col" style="width: 13%; vertical-align:middle">PTD Amount (IDR)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $startDate = Carbon::create($year, $month, 1)->startOfMonth();
                                $endDate = $startDate->copy()->endOfMonth();
                                $contract_rate = Contract_rate::where('contract_id', $contract->id)->get();
                                $unit_target = Unit_target::where('contract_id', $contract->id)->pluck('unit_id');
                                // $proforma_invoice_old = Proforma_invoice::where('contract_id', $contract->id)->pluck(
                                //     'id',
                                // );
                                $inputPeriod = Carbon::createFromFormat('Y-m', sprintf('%04d-%02d', $year, $month));
                                $startPeriod = $inputPeriod->copy()->startOfYear()->format('Y-m');
                                $endPeriod = $inputPeriod->copy()->subMonth()->format('Y-m');
                                $proforma_invoice_old = Proforma_invoice::query()
                                    ->where('contract_id', $contract->id)
                                    ->whereBetween('periode', [$startPeriod, $endPeriod])
                                    ->pluck('id');
                                $daily_report = Daily_report::whereBetween('date', [
                                    Carbon::parse($startDate)->format('Y-m-d'),
                                    Carbon::parse($endDate)->format('Y-m-d'),
                                ])
                                    ->where('service_type', 'LCT')
                                    ->pluck('id');
                                $total_amount = 0;
                                $total_amount_ptd = 0;
                            @endphp
                            @foreach ($contract_rate as $contractrate)
                                @php
                                    $qty = 0;
                                    $amount = 0;
                                    if ($contractrate->type == 'AN') {
                                        $total_an = Daily_report_detail::whereIn('daily_report_id', $daily_report)
                                            ->whereIn('unit_id', $unit_target)
                                            ->where('item', 'AN')
                                            ->sum('value_2');
                                        $total_pupuk = Daily_report_detail::whereIn('daily_report_id', $daily_report)
                                            ->whereIn('unit_id', $unit_target)
                                            ->where('item', 'Pupuk')
                                            ->sum('value_2');
                                        $qty = $total_an + $total_pupuk;
                                    } elseif ($contractrate->type == 'ANSOL') {
                                        $total_ansol = Daily_report_detail::whereIn('daily_report_id', $daily_report)
                                            ->whereIn('unit_id', $unit_target)
                                            ->where('item', 'ANSOL')
                                            ->sum('value_1');
                                        $qty = $total_ansol;
                                    }
                                    $amount = $contractrate->rate * $qty;
                                    $qty_ptd = Proforma_invoice_detail::where('contract_id', $contract->id)
                                        ->where('contract_rate_id', $contractrate->id)
                                        ->whereIn('proforma_invoice_id', $proforma_invoice_old)
                                        ->where('deleted_at', null)
                                        ->sum('qty');
                                    $amount_ptd = Proforma_invoice_detail::where('contract_id', $contract->id)
                                        ->where('contract_rate_id', $contractrate->id)
                                        ->whereIn('proforma_invoice_id', $proforma_invoice_old)
                                        ->where('deleted_at', null)
                                        ->sum('amount');
                                    $qty_ptd = $qty_ptd + $qty;
                                    $amount_ptd = $amount_ptd + $amount;
                                @endphp

                                <tr>
                                    <td style="text-align:center">
                                        {{ $loop->iteration }}
                                    </td>
                                    <td>
                                        {{ $contractrate->service_item }}
                                    </td>
                                    <td style="text-align: center">
                                        {{ $contractrate->unit }}
                                    </td>
                                    <td style="text-align: right">
                                        {{ Number::format($contractrate->rate, precision: 0) }}
                                    </td>
                                    <td style="text-align: right">
                                        {{ Number::format($qty, precision: 2) }}
                                    </td>
                                    <td style="text-align: right">
                                        {{ Number::format($amount, precision: 0) }}
                                    </td>
                                    <td style="text-align: right">
                                        {{ Number::format($qty_ptd, precision: 2) }}
                                    </td>
                                    <td style="text-align: right">
                                        {{ Number::format($amount_ptd, precision: 0) }}
                                    </td>
                                </tr>
                                @php
                                    $total_amount += $amount;
                                    $total_amount_ptd += $amount_ptd;
                                @endphp
                            @endforeach
                            <tr>
                                <td colspan="5" style="text-align:right"><b>Total</b></td>
                                <td style="text-align: right"><b>{{ Number::format($total_amount, precision: 0) }}</b>
                                </td>
                                <td></td>
                                <td style="text-align: right">
                                    <b>{{ Number::format($total_amount_ptd, precision: 0) }}</b>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
@elseif($proforma_invoice->contract->service->type == 'Pallet')
    <table class="table-p2h"
        style="border: 1px double #000; border-collapse: separate; border-spacing: 1px; width: 100%;">
        <tbody>
            <tr>
                <td style="padding: 8px;">
                    <table class="doc-header-vendor" style="padding-bottom: 10px">
                        <tr>
                            <td style="width: 50%" class="doc-header-vendor-td">
                                Client
                            </td>
                            <td style="width: 50%" class="doc-header-vendor-td"></td>
                        </tr>
                        <tr>
                            <td style="width: 50%">
                                <table class="doc-header-detail">
                                    <tr>
                                        <td style="width: 30%">Name</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>{{ $proforma_invoice->client_vendor->name ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Address</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>{{ $proforma_invoice->client_vendor->address ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Phone</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>{{ $proforma_invoice->client_vendor->phone ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Email</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>{{ $proforma_invoice->client_vendor->email ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Contract No.</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td><b>{{ $contract->contract_no ?? '' }}</b></td>
                                    </tr>
                                </table>
                            </td>
                            <td style="width: 50%">
                                <table class="doc-header-detail">
                                    <tr>
                                        <td style="width: 30%">PI. No</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td><b>{{ $proforma_invoice->proforma_no }}</b></td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Date</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>
                                            {{ \Carbon\Carbon::parse($proforma_invoice->date)->locale('id')->translatedFormat('d F Y') }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Reff</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>

                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width: 30%">Currency</td>
                                        <td style="width: 5%; text-align: center">:</td>
                                        <td>IDR</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>

                    <table
                        style="border: 1px double #000; border-collapse: collapse; border-spacing: 1px; width: 100%;">
                        <thead>
                            <tr>
                                <th scope="col" style="width: 5px; vertical-align:middle">No.</th>
                                <th scope="col" style="vertical-align:middle">Item</th>
                                <th scope="col" style="width: 10%; vertical-align:middle">Unit</th>
                                <th scope="col" style="width: 15%; vertical-align:right">Rate</th>
                                <th scope="col" style="width: 10%; vertical-align:right">Qty</th>
                                <th scope="col" style="width: 15%; vertical-align:right">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $total = 0;
                            @endphp
                            @foreach ($proforma_invoice->proforma_invoice_detail as $d)
                                @php
                                    $unit = Unit::find($d->unit_id);
                                @endphp
                                <tr>
                                    <td style="text-align:center">
                                        {{ $loop->iteration }}
                                    </td>
                                    <td>
                                        {{ $d->service_item }}
                                    </td>
                                    <td style="text-align: center">
                                        {{ $unit->vehicle_no }}
                                    </td>
                                    <td style="text-align: right">
                                        {{ Number::format($d->rate ?? 0, precision: 0) }}
                                    </td>
                                    <td style="text-align: right">
                                        {{ Number::format($d->qty ?? 0, precision: 2) }}
                                    </td>
                                    <td style="text-align: right">
                                        {{ Number::format($d->amount ?? 0, precision: 0) }}
                                    </td>
                                </tr>
                                @php
                                    $total += $d->amount ?? 0;
                                @endphp
                            @endforeach
                            <tr>
                                <td colspan="5" style="text-align:right"><b>Total</b></td>
                                <td style="text-align: right">
                                    <b>{{ Number::format($total, precision: 0) }}</b>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                </td>
            </tr>
        </tbody>
    </table>
@endif

@if (!in_array($proforma_invoice->status, ['Draft', 'Open', 'Approval', 'Cancel', 'Received']))
    @if ($proforma_invoice->contract->service->type === 'Unit Rental')
        <table style="width: 100%; border-collapse: collapse; margin-top: 10px;" class="avoid-break">

            {{-- DATE --}}
            <tr>
                <td style="border: none;" colspan="5">
                    <div>
                        Sangatta,
                        {{ \Carbon\Carbon::parse(date('Y-m-d'))->locale('id')->translatedFormat('d F Y') }}
                    </div>
                </td>
            </tr>

            {{-- HEADER --}}
            <tr>
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">

                </td>
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">
                    <div style="height: 30px;">
                        Dibuat Oleh,
                    </div>
                </td>

                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">
                    <div style="height: 30px;">
                        Diketahui Oleh,
                    </div>
                </td>

                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">
                    <div style="height: 30px;">
                    </div>
                </td>

                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">
                    <div style="height: 30px;">
                        Disetujui Oleh,
                    </div>
                </td>
            </tr>

            {{-- SIGNATURE AREA --}}
            <tr>

                {{-- DIBUAT OLEH --}}
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">
                    <div style="width: 68px; text-align: center; font-size: 7px; line-height: 1.15;">
                        {{-- Di modif dikit, jika statusnya masih draf,approval,cancelled,done barcode nya gak muncul --}}
                        <img src="{{ $qrBase64 }}" alt="QR Verifikasi"
                            style="width: 58px; height: 58px; display: block; margin: 0 auto 2px;">
                        Verifikasi Digital<br>
                        {{ $proforma_invoice->status }}
                    </div>
                </td>
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 0 10px 10px;
                    ">
                    <div
                        style="
                            height: 85px;
                            line-height: 85px;
                            text-align: center;
                            vertical-align: middle;
                        ">
                    </div>

                    <div style="min-height: 35px; text-align: center;">
                        ( {{ $proforma_invoice->user->name ?? '' }} )<br>
                        PT. Tunas Mitra Sejati
                    </div>
                </td>

                {{-- DIKETAHUI OLEH --}}
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 0 10px 10px;
                    ">
                    <div
                        style="
                        height: 85px;
                        line-height: 85px;
                        text-align: center;
                        vertical-align: middle;
                    ">
                    </div>

                    <div style="min-height: 35px; text-align: center;">
                        User
                    </div>
                </td>

                {{-- TEAM DEWATERING --}}
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 0 10px 10px;
                    ">
                    <div
                        style="
                            height: 85px;
                            line-height: 85px;
                            text-align: center;
                            vertical-align: middle;
                        ">
                    </div>

                    <div style="min-height: 35px; text-align: center;">
                        Team Dewatering
                    </div>
                </td>

                {{-- DISETUJUI OLEH --}}
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 0 10px 10px;
                    ">
                    <div
                        style="
                            height: 85px;
                            line-height: 85px;
                            text-align: center;
                            vertical-align: middle;
                        ">
                    </div>

                    <div style="min-height: 35px; text-align: center;">
                        Custodian
                    </div>
                </td>

            </tr>
        </table>
    @elseif($proforma_invoice->contract->service->type === 'LCT')
        <table style="width: 100%; border-collapse: collapse; margin-top: 10px;" class="avoid-break">

            {{-- DATE --}}
            <tr>
                <td style="border: none;" colspan="4">
                    <div>
                        Sangatta,
                        {{ \Carbon\Carbon::parse(date('Y-m-d'))->locale('id')->translatedFormat('d F Y') }}
                    </div>
                </td>
            </tr>

            {{-- HEADER --}}
            <tr>
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">

                </td>
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">
                    <div style="height: 30px;">
                        Dibuat Oleh,
                    </div>
                </td>

                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">
                    <div style="height: 30px;">
                        Diketahui Oleh,
                    </div>
                </td>

                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">
                    <div style="height: 30px;">
                        Disetujui Oleh,
                    </div>
                </td>
            </tr>

            {{-- SIGNATURE AREA --}}
            <tr>

                {{-- DIBUAT OLEH --}}
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">
                    <div style="width: 68px; text-align: center; font-size: 7px; line-height: 1.15;">
                        {{-- Di modif dikit, jika statusnya masih draf,approval,cancelled,done barcode nya gak muncul --}}
                        <img src="{{ $qrBase64 }}" alt="QR Verifikasi"
                            style="width: 58px; height: 58px; display: block; margin: 0 auto 2px;">
                        Verifikasi Digital<br>
                        {{ $proforma_invoice->status }}
                    </div>
                </td>
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 0 10px 10px;
                    ">
                    <div
                        style="
                            height: 85px;
                            line-height: 85px;
                            text-align: center;
                            vertical-align: middle;
                        ">
                    </div>

                    <div style="min-height: 35px; text-align: center;">
                        ( {{ $proforma_invoice->user->name ?? '' }} )<br>
                        PT. Tunas Mitra Sejati
                    </div>
                </td>

                {{-- DIKETAHUI OLEH --}}
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 0 10px 10px;
                    ">
                    <div
                        style="
                            height: 85px;
                            line-height: 85px;
                            text-align: center;
                            vertical-align: middle;
                        ">
                    </div>

                    <div style="min-height: 35px; text-align: center;">
                        Drill Blast Department
                    </div>
                </td>

                {{-- DISETUJUI OLEH --}}
                <td
                    style="
            border: none;
            text-align: center;
            vertical-align: middle;
            padding: 0 10px 10px;
        ">
                    <div
                        style="
                height: 85px;
                line-height: 85px;
                text-align: center;
                vertical-align: middle;
            ">
                    </div>

                    <div style="min-height: 35px; text-align: center;">
                        Purchasing
                    </div>
                </td>

            </tr>
        </table>
    @elseif($proforma_invoice->contract->service->type === 'Explosive Material Transport')
        <table style="width: 100%; border-collapse: collapse; margin-top: 10px;" class="avoid-break">

            {{-- DATE --}}
            <tr>
                <td style="border: none;" colspan="4">
                    <div>
                        Sangatta,
                        {{ \Carbon\Carbon::parse(date('Y-m-d'))->locale('id')->translatedFormat('d F Y') }}
                    </div>
                </td>
            </tr>

            {{-- HEADER --}}
            <tr>
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">

                </td>
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">
                    <div style="height: 30px;">
                        Dibuat Oleh,
                    </div>
                </td>

                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">
                    <div style="height: 30px;">
                        Diketahui Oleh,
                    </div>
                </td>

                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">
                    <div style="height: 30px;">
                        Disetujui Oleh,
                    </div>
                </td>
            </tr>

            {{-- SIGNATURE AREA --}}
            <tr>

                {{-- DIBUAT OLEH --}}
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">
                    <div style="width: 68px; text-align: center; font-size: 7px; line-height: 1.15;">
                        {{-- Di modif dikit, jika statusnya masih draf,approval,cancelled,done barcode nya gak muncul --}}
                        <img src="{{ $qrBase64 }}" alt="QR Verifikasi"
                            style="width: 58px; height: 58px; display: block; margin: 0 auto 2px;">
                        Verifikasi Digital<br>
                        {{ $proforma_invoice->status }}
                    </div>
                </td>
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 0 10px 10px;
                    ">
                    <div
                        style="
                            height: 85px;
                            line-height: 85px;
                            text-align: center;
                            vertical-align: middle;
                        ">
                    </div>

                    <div style="min-height: 35px; text-align: center;">
                        ( {{ $proforma_invoice->user->name ?? '' }} )<br>
                        PT. Tunas Mitra Sejati
                    </div>
                </td>

                {{-- DIKETAHUI OLEH --}}
                <td
                    style="
                            border: none;
                            text-align: center;
                            vertical-align: middle;
                            padding: 0 10px 10px;
                        ">
                    <div
                        style="
                            height: 85px;
                            line-height: 85px;
                            text-align: center;
                            vertical-align: middle;
                        ">
                    </div>

                    <div style="min-height: 35px; text-align: center;">
                        Drill Blast Department
                    </div>
                </td>

                {{-- DISETUJUI OLEH --}}
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 0 10px 10px;
                    ">
                    <div
                        style="
                            height: 85px;
                            line-height: 85px;
                            text-align: center;
                            vertical-align: middle;
                        ">
                    </div>

                    <div style="min-height: 35px; text-align: center;">
                        Purchasing
                    </div>
                </td>

            </tr>
        </table>
    @elseif($proforma_invoice->contract->service->type === 'Pallet')
        <table style="width: 100%; border-collapse: collapse; margin-top: 10px;" class="avoid-break">

            {{-- DATE --}}
            <tr>
                <td style="border: none;" colspan="3">
                    <div>
                        Sangatta,
                        {{ \Carbon\Carbon::parse(date('Y-m-d'))->locale('id')->translatedFormat('d F Y') }}
                    </div>
                </td>
            </tr>

            {{-- HEADER --}}
            <tr>
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">

                </td>
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">
                    <div style="height: 30px;">
                        Dibuat Oleh,
                    </div>
                </td>

                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">
                    <div style="height: 30px;">
                        Disetujui Oleh,
                    </div>
                </td>
            </tr>

            {{-- SIGNATURE AREA --}}
            <tr>

                {{-- DIBUAT OLEH --}}
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 10px 10px 0;
                    ">
                    <div style="width: 68px; text-align: center; font-size: 7px; line-height: 1.15;">
                        {{-- Di modif dikit, jika statusnya masih draf,approval,cancelled,done barcode nya gak muncul --}}
                        <img src="{{ $qrBase64 }}" alt="QR Verifikasi"
                            style="width: 58px; height: 58px; display: block; margin: 0 auto 2px;">
                        Verifikasi Digital<br>
                        {{ $proforma_invoice->status }}
                    </div>
                </td>
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 0 10px 10px;
                    ">
                    <div
                        style="
                            height: 85px;
                            line-height: 85px;
                            text-align: center;
                            vertical-align: middle;
                        ">
                    </div>

                    <div style="min-height: 35px; text-align: center;">
                        ( {{ $proforma_invoice->user->name ?? '' }} )<br>
                        PT. Tunas Mitra Sejati
                    </div>
                </td>

                {{-- DISETUJUI OLEH --}}
                <td
                    style="
                        border: none;
                        text-align: center;
                        vertical-align: middle;
                        padding: 0 10px 10px;
                    ">
                    <div
                        style="
                            height: 85px;
                            line-height: 85px;
                            text-align: center;
                            vertical-align: middle;
                        ">
                    </div>

                    <div style="min-height: 35px; text-align: center;">
                        Purchasing
                    </div>
                </td>

            </tr>
        </table>
    @endif
@endif

<script type="text/php">
    if (isset($pdf)) {
        $font = $fontMetrics->getFont("Helvetica", "normal");
        $pdf->page_text(430, 820, "Halaman {PAGE_NUM} / {PAGE_COUNT}", $font, 8, array(0, 0, 0));
    }
</script>
