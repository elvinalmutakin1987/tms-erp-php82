<?php

namespace App\Http\Controllers;

use App\Models\Approval_flow;
use App\Models\Approval_process;
use App\Models\Approval_status;
use App\Models\Approval_step;
use App\Models\Contract;
use App\Models\Contract_fmf;
use App\Models\Contract_rate;
use App\Models\Daily_report;
use App\Models\Daily_report_detail;
use App\Models\Maintenance;
use App\Models\Proforma_invoice;
use App\Models\Proforma_invoice_detail;
use App\Models\Purchase_requisition;
use App\Models\Unit;
use App\Models\Unit_target;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\DB;
use CleaniqueCoders\RunningNumber\Generator;
use Illuminate\Support\Number;
use Barryvdh\DomPDF\Facade\Pdf;
use CleaniqueCoders\RunningNumber\Presenters\DatePrefixPresenter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Carbon\Carbon;
use CleaniqueCoders\RunningNumber\Contracts\Presenter;
use Spatie\Permission\Models\Permission;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Services\ProformaInvoiceService;
use App\Services\ApprovalService;

class ProformaInvoiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (request()->ajax()) {
            $proforma_invoice = Proforma_invoice::query();
            if (request()->status != 'All' && request()->status != '') {
                $proforma_invoice = $proforma_invoice->where('status', request()->status);
            }
            if (request()->unit_id != '') {
                $proforma_invoice = $proforma_invoice->where('unit_id', request()->unit_id);
            }
            if (request()->year != 'All') {
                if (request()->month != 'All') {
                    $proforma_invoice = $proforma_invoice->where('periode', request()->year . "-" . request()->month);
                } else {
                    $proforma_invoice = $proforma_invoice->where('periode', 'like', request()->year . '-%');
                }
            }
            if (request()->month != 'All') {
                if (request()->year != 'All') {
                    $proforma_invoice = $proforma_invoice->where('periode', request()->year . "-" . request()->month);
                } else {
                    $proforma_invoice = $proforma_invoice->where('periode', 'like', '%-' . request()->month);
                }
            }
            $proforma_invoice = $proforma_invoice
                ->whereHas('contract.service', function ($query) {
                    $query->where('type', '!=', 'Survey');
                })
                ->orderBy('id', 'desc')
                ->get();
            $user = Auth::user();
            $permissionNames = [
                'proforma_invoice.edit',
                'proforma_invoice.update_progress',
                'proforma_invoice.delete',
            ];
            $guardName = config('auth.defaults.guard', 'web');
            $existingPermissions = Permission::query()
                ->whereIn('name', $permissionNames)
                ->where('guard_name', $guardName)
                ->pluck('name')
                ->flip();
            $canAccess = function (string $permission) use ($user, $existingPermissions) {
                if ($user->hasRole('superadmin')) {
                    return true;
                }
                if (! $existingPermissions->has($permission)) {
                    return false;
                }
                return $user->hasPermissionTo($permission);
            };
            return DataTables::of($proforma_invoice)
                ->addIndexColumn()
                ->addColumn('action', function ($item) use ($canAccess) {
                    $button = '
                        <div class="col">
                            <div class="dropdown">
                                <button class="btn btn-sm btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    Action
                                </button>
                                <ul class="dropdown-menu">
                                    <li>
                                        <a class="dropdown-item exportPdfButton" href="' . route('proformainvoice.export_pdf', $item->id) . '">
                                            Export PDF
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item printButton" href="' . route('proformainvoice.print', $item->id) . '" target="_blank">
                                            Print
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item detailButton" href="#" data-bs-toggle="modal" data-bs-target="#formDetail" data-id="' . $item->id . '">
                                            Detail
                                        </a>
                                    </li>
                    ';
                    /**
                     * Tombol Edit:
                     * - hanya muncul jika status Draft
                     * - hanya untuk superadmin atau user dengan permission proforma_invoice.edit
                     */
                    if (($item->status === 'Draft' && $canAccess('proforma_invoice.edit')) || Auth::user()->hasRole('superadmin')) {
                        $button .= '
                            <li>
                                <a class="dropdown-item editButton" href="#" data-bs-toggle="modal" data-bs-target="#formEdit" data-id="' . $item->id . '">
                                    Edit
                                </a>
                            </li>
                        ';
                    }
                    /**
                     * Tombol Update Progress:
                     * - hanya muncul jika status Approved
                     * - hanya untuk superadmin atau user dengan permission proforma_invoice.update_progress
                     */
                    if (($item->status === 'Approved' && $canAccess('proforma_invoice.update_progress')) || Auth::user()->hasRole('superadmin')) {
                        $button .= '
                            <li>
                                <a class="dropdown-item updateButton" href="#" data-bs-toggle="modal" data-bs-target="#formUpdate" data-id="' . $item->id . '">
                                    Update Progress
                                </a>
                            </li>
                        ';
                    }
                    /**
                     * Tombol Delete:
                     * - hanya muncul jika status bukan Done
                     * - hanya untuk superadmin atau user dengan permission proforma_invoice.delete
                     */
                    if (($item->status !== 'Done' && $canAccess('proforma_invoice.delete')) || Auth::user()->hasRole('superadmin')) {
                        $button .= '
                            <li>
                                <a class="dropdown-item" href="#" onclick="delete_(\'' . $item->id . '\')">
                                    Delete
                                </a>
                            </li>
                        ';
                    }
                    $button .= '
                                </ul>
                            </div>
                        </div>
                    ';
                    return $button;
                })
                ->addColumn('unit', function ($item) {
                    return $item->unit?->vehicle_no ?? '';
                })
                ->addColumn('contract_no', function ($item) {
                    return $item->contract->contract_no ?? '';
                })
                ->addColumn('type', function ($item) {
                    return $item->contract->service->type ?? '';
                })
                ->addColumn('periode_', function ($item) {
                    return Carbon::parse($item->periode)->format('F Y') ?? '';
                })
                ->addColumn('price_', function ($item) {
                    return Number::format($item->price ?? 0, precision: 0) ?? '';
                })
                ->addColumn('penalty_', function ($item) {
                    return Number::format($item->penalty ?? 0, precision: 0) ?? '';
                })
                ->addColumn('total_', function ($item) {
                    return Number::format($item->total ?? 0, precision: 0) ?? '';
                })
                ->rawColumns(['action'])
                ->make();
        }
        $contract = Contract::where('status', 'Active')
            ->whereHas('service', function ($query) {
                $query->where('type', '!=', 'Survey');
            })
            ->get();
        $breadcrum = [
            'module' => 'Equipment',
            'route-module' => null,
            'sub-module' => 'Proforma Invoice',
            'route-sub-module' => 'proformainvoice.index'
        ];
        return view('proforma_invoice.index', compact('breadcrum', 'contract'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, ProformaInvoiceService $proforma_invoice_service, ApprovalService $approval_service)
    {
        DB::beginTransaction();
        try {
            $excelRound = function ($value, int $precision = 2) {
                return round((float) $value, $precision, PHP_ROUND_HALF_UP);
            };
            $request->validate([
                'contract_id' => 'required',
                'year' => 'required',
                'month' => 'required'
            ]);
            $contract = Contract::find($request->contract_id);
            $year = $request->year;
            $month = $request->month;
            $startDate = Carbon::create($year, $month, 1)->startOfMonth();
            $endDate = $startDate->copy()->endOfMonth();
            if ($proforma_invoice_service->checkProformaInvoice($contract, $year, $month)) {
                return response()->json([
                    'success' => false,
                    'title' => 'Oops...',
                    'message' => 'Proforma Invoice on this periode already created.!'
                ], 200);
            }
            $gen_proforma = $proforma_invoice_service->genProformaInvoice($contract, $year, $month);
            $start_date = Carbon::create($year, $month, 1)->startOfMonth();
            $end_date = $start_date->copy()->endOfMonth();
            if ($contract->service->type == 'Unit Rental' || $contract->service->type == 'Fuel Truck Rental') {
                foreach ($gen_proforma['unit_target'] as $unittarget) {
                    $hariKerja = $startDate->daysInMonth;
                    $totalJamKerja = $hariKerja * 24;
                    $totalBreakdownSeconds = Maintenance::whereYear('date', $year)
                        ->whereMonth('date', $month)
                        ->where('unit_id', $unittarget->unit_id)
                        ->where('status', '!=', 'Draft')
                        ->selectRaw('COALESCE(SUM(TIME_TO_SEC(work_duration)), 0) as total_seconds')
                        ->value('total_seconds');
                    $dailyReport = Daily_report::whereBetween('date', [$start_date, $end_date])
                        ->where('unit_id', $unittarget->unit_id);
                    $km_awal = (clone $dailyReport)
                        ->orderBy('date')
                        ->orderBy('id')
                        ->value('km_start');
                    $km_akhir = (clone $dailyReport)
                        ->orderByDesc('date')
                        ->orderByDesc('id')
                        ->value('km_finish');
                    $total_breakdown = $excelRound($totalBreakdownSeconds / 3600, 2);
                    $price = $excelRound($unittarget->price ?? 0, 2);
                    $target = $excelRound($unittarget->target ?? 0, 2);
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
                    $proforma_invoice = Proforma_invoice::firstOrCreate([
                        'contract_id' => $request->contract_id,
                        'unit_target_id' => $unittarget->id,
                        'client_vendor_id' => $contract->client_vendor_id,
                        'request_token' => $request->request_token,
                        'user_id' => Auth::id(),
                        'unit_id' => $unittarget->unit_id,
                        'periode_start' => $start_date,
                        'periode_finish' => $end_date,
                        'periode' => Carbon::parse("$year-$month")->format('Y-m'),
                        'target' => $target,
                        'price' => $price,
                        'pa' => $pa,
                        'penalty' => $penalty,
                        'total' => $total_payment,
                        'km_awal' => $km_awal,
                        'km_akhir' => $km_akhir,
                        'type' => $contract->service->type,
                        'status' => $request->status
                    ]);
                    $this->check_approval($proforma_invoice, $request->status, $approval_service);
                }
            } else if ($contract->service->type == 'LCT') {
                $proforma_invoice_old = Proforma_invoice::where('contract_id', $contract->id)->pluck('id');
                $fix_monthly_fee = $gen_proforma['fix_monthly_fee'];
                $fmf_qty = 1;
                $total = 0;
                $total_ptd = 0;
                $amount = 0;
                $qty_ptd = 0;
                $amount_ptd = 0;
                $fmf_qty_ptd = Proforma_invoice_detail::where('contract_id', $contract->id)
                    ->where('contract_fmf_id', $gen_proforma['contract_fmf']->id)
                    ->whereIn('proforma_invoice_id', $proforma_invoice_old)
                    ->count();
                $fmf_amount_ptd = Proforma_invoice_detail::where('contract_id', $contract->id)
                    ->where('contract_fmf_id', $gen_proforma['contract_fmf']->id)
                    ->whereIn('proforma_invoice_id', $proforma_invoice_old)
                    ->sum('value');
                $amount = $fix_monthly_fee * $fmf_qty;
                $qty_ptd = $fmf_qty_ptd + $fmf_qty;
                $amount_ptd = $fmf_amount_ptd + $amount;
                $total += $amount;
                $total_ptd += $amount_ptd;
                $proforma_invoice = Proforma_invoice::firstOrCreate([
                    'contract_id' => $request->contract_id,
                    'client_vendor_id' => $contract->client_vendor_id,
                    'request_token' => $request->request_token,
                    'user_id' => Auth::id(),
                    'periode_start' => $start_date,
                    'periode_finish' => $end_date,
                    'periode' => Carbon::parse("$year-$month")->format('Y-m'),
                    'total' => $total,
                    'type' => $contract->service->type,
                    'status' => $request->status
                ]);
                $proforma_invoice->proforma_invoice_detail()->create([
                    'proforma_invoice_id' => $proforma_invoice->id,
                    'contract_fmf_id' => $gen_proforma['contract_fmf']->id,
                    'contract_id' => $contract->id,
                    'item_no' => '',
                    'service_item' => 'Fix Monthly Fee',
                    'value' => $gen_proforma['contract_fmf']->value,
                    'qty' => 1,
                    'amount' => $amount,
                    'ptd_qty' => $qty_ptd,
                    'ptd_amount' => $amount_ptd
                ]);
                $unit_lct_id = Unit::where('type', 'LCT')->pluck('id');
                $daily_report = Daily_report::whereBetween('date', [
                    Carbon::parse($startDate)->format('Y-m-d'),
                    Carbon::parse($endDate)->format('Y-m-d'),
                ])
                    ->whereIn('unit_id', $unit_lct_id)
                    ->get();
                $trip = $daily_report->count();
                $contractRates = data_get($gen_proforma, 'contract_rate', []);
                foreach ($contractRates as $contractRate) {
                    if (!$contractRate || blank($contractRate->id)) {
                        continue;
                    }
                    $tripQty = (float) ($trip ?? 0);
                    $rate    = (float) ($contractRate->rate ?? 0);
                    $previousTotal = Proforma_invoice_detail::query()
                        ->where('contract_id', $contract->id)
                        ->where('contract_rate_id', $contractRate->id)
                        ->whereIn('proforma_invoice_id', $proforma_invoice_old ?? [])
                        ->selectRaw('COALESCE(SUM(qty), 0) as total_qty')
                        ->selectRaw('COALESCE(SUM(amount), 0) as total_amount')
                        ->first();
                    $amount = $rate * $tripQty;
                    $qtyPtd = (float) $previousTotal->total_qty + $tripQty;
                    $amountPtd = (float) $previousTotal->total_amount + $amount;
                    $proforma_invoice->proforma_invoice_detail()->create([
                        'request_token' => $contract->request_token,
                        'contract_id' => $contract->id,
                        'contract_rate_id' => $contractRate->id,
                        'service_item' => $contractRate->service_item,
                        'rate' => $rate,
                        'qty' => $tripQty,
                        'amount' => $amount,
                        'ptd_qty' => $qtyPtd,
                        'ptd_amount' => $amountPtd,
                    ]);
                    $total = ($total ?? 0) + $amount;
                    $total_ptd = ($total_ptd ?? 0) + $amountPtd;
                }
                $proforma_invoice->total = $total;
                $proforma_invoice->save();
                $this->check_approval($proforma_invoice, $request->status, $approval_service);
            } else if ($contract->service->type == 'Explosive Material Transport') {
                $contract_rate = Contract_rate::where('contract_id', $contract->id)->get();
                $unit_target = Unit_target::where('contract_id', $contract->id)->pluck('unit_id');
                $proforma_invoice_old = Proforma_invoice::where('contract_id', $contract->id)->pluck('id');
                $daily_report = Daily_report::whereBetween('date', [
                    Carbon::parse($startDate)->format('Y-m-d'),
                    Carbon::parse($endDate)->format('Y-m-d'),
                ])
                    ->where('service_type', 'LCT')
                    ->pluck('id');
                $total_amount = 0;
                $total_amount_ptd = 0;
                $proforma_invoice = Proforma_invoice::firstOrCreate([
                    'contract_id' => $request->contract_id,
                    'client_vendor_id' => $contract->client_vendor_id,
                    'request_token' => $request->request_token,
                    'user_id' => Auth::id(),
                    'periode_start' => $start_date,
                    'periode_finish' => $end_date,
                    'periode' => Carbon::parse("$year-$month")->format('Y-m'),
                    'type' => $contract->service->type,
                    'status' => $request->status
                ]);
                foreach ($contract_rate as $contractrate) {
                    $qty = 0;
                    $amount = 0;
                    $rate = (float) ($contractrate->rate ?? 0);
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
                        ->sum('qty');
                    $amount_ptd = Proforma_invoice_detail::where('contract_id', $contract->id)
                        ->where('contract_rate_id', $contractrate->id)
                        ->whereIn('proforma_invoice_id', $proforma_invoice_old)
                        ->sum('amount');
                    $qty_ptd = (float) $qty_ptd + $qty;
                    $amount_ptd = (float) $amount_ptd + $amount;
                    $total_amount += $amount;
                    $total_amount_ptd += $amount_ptd;
                    $proforma_invoice->proforma_invoice_detail()->create([
                        'contract_id' => $contract->id,
                        'contract_rate_id' => $contractrate->id,
                        'request_token' => $contract->request_token,
                        'service_item' => $contractrate->service_item,
                        'rate' => $rate,
                        'qty' => $qty,
                        'amount' => $amount,
                        'ptd_qty' => $qty_ptd,
                        'ptd_amount' => $amount_ptd,
                    ]);
                }
                $proforma_invoice->total = $total_amount;
                $proforma_invoice->save();
                $this->check_approval($proforma_invoice, $request->status, $approval_service);
            } else if ($contract->service->type == 'Pallet') {
                $contract_rate = Contract_rate::where('contract_id', $contract->id)->get();
                $unit_target = Unit_target::where('contract_id', $contract->id)->pluck('unit_id');
                $total = 0;
                $proforma_invoice = Proforma_invoice::firstOrCreate([
                    'contract_id' => $request->contract_id,
                    'client_vendor_id' => $contract->client_vendor_id,
                    'request_token' => $request->request_token,
                    'user_id' => Auth::id(),
                    'periode_start' => $start_date,
                    'periode_finish' => $end_date,
                    'periode' => Carbon::parse("$year-$month")->format('Y-m'),
                    'type' => $contract->service->type,
                    'status' => $request->status
                ]);
                $total = 0;
                if ($request->filled('service_item')) {
                    $details = [];
                    foreach (
                        $request->input('service_item', [])
                        as $i => $serviceItem
                    ) {
                        if (blank($serviceItem)) {
                            continue;
                        }
                        $total += (float) (float) $request->input("amount.$i", 0);
                        $details[] = [
                            'request_token' => $proforma_invoice->request_token,
                            'contract_id' => $contract->id,
                            'service_item' => $serviceItem,
                            'unit_id' => $request->input("unit_id.$i"),
                            'qty' => (float) $request->input("qty.$i", 0),
                            'rate' => (float) $request->input("rate.$i", 0),
                            'amount' => (float) $request->input("amount.$i", 0),
                        ];
                    }
                    if ($details !== []) {
                        $proforma_invoice
                            ->proforma_invoice_detail()
                            ->createMany($details);
                    }
                }
                $proforma_invoice->total = $total;
                $proforma_invoice->save();
                $this->check_approval($proforma_invoice, $request->status, $approval_service);
            }
            DB::commit();
            return response()->json([
                'success' => true,
                'title' => 'Saved!',
                'message' => 'Data saved!'
            ], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'title' => 'Opps..',
                'message' => $th->getMessage()
            ], 400);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Proforma_invoice $proforma_invoice)
    {
        $proforma_no = $proforma_invoice->proforma_no;
        $contract = Contract::find($proforma_invoice->contract_id);
        $contract_id = $contract->id;
        $contract_no = $contract->contract_no;
        $contract_rate = Contract_rate::find($proforma_invoice->contract_rate_id);
        $contract_fmf = Contract_fmf::find($proforma_invoice->contract_fmf_id);
        $unit_target = Unit_target::find($proforma_invoice->unit_target_id);
        $approval_flow = Approval_flow::where('approvable_model', 'App\Models\Proforma_invoice')
            ->where('department', 'Equipment')
            ->first();
        $approval_process = $approval_flow
            ? Approval_process::where('approval_flow_id', $approval_flow->id)
            ->where('approvable_id', $proforma_invoice->id)
            ->get()
            : null;
        $periode = $proforma_invoice->periode;
        $exp_periode = explode("-", $periode);
        $year = $exp_periode[0];
        $month = $exp_periode[1];
        $month_name = $this->convertMonthName($exp_periode[1]);
        $html = '';
        if ($contract->service->type == "Unit Rental") {
            $unit_id = $unit_target->unit_id;
            $html = view('proforma_invoice.table-rental-edit', compact(
                'proforma_invoice',
                'contract',
                'contract_rate',
                'contract_fmf',
                'unit_target',
                'approval_process',
                'year',
                'month',
                'month_name',
                'unit_id'
            ))->render();
        } else if ($contract->service->type == 'LCT') {
            $html = view('proforma_invoice.table-lct-edit', compact(
                'proforma_invoice',
                'contract',
                'contract_rate',
                'contract_fmf',
                'unit_target',
                'approval_process',
                'year',
                'month',
                'month_name'
            ))->render();
        } else if ($contract->service->type == 'Explosive Material Transport') {
            $html = view('proforma_invoice.table-explo-edit', compact(
                'proforma_invoice',
                'contract',
                'contract_rate',
                'contract_fmf',
                'unit_target',
                'approval_process',
                'year',
                'month',
                'month_name'
            ))->render();
        } else if ($contract->service->type == 'Pallet') {
            $contract_rate = Contract_rate::where('contract_id', $contract->id)->get();
            $unit_target = Unit_target::where('contract_id', $contract->id)->get();
            $html = view('proforma_invoice.table-pallet-edit', compact(
                'proforma_invoice',
                'contract',
                'contract_rate',
                'contract_fmf',
                'unit_target',
                'approval_process',
                'year',
                'month',
                'month_name',
                'unit_target',
                'contract_rate'
            ))->render();
        }
        return response()->json([
            'success' => true,
            'message' => 'Data showed',
            'year' => $year,
            'month' => $month,
            'month_name' => $month_name,
            'contract_id' => $contract_id,
            'contract_no' => $contract_no,
            'proforma_no' => $proforma_no,
            'proforma_invoice' => $proforma_invoice,
            'unit' => $proforma_invoice->unit->vehicle_no,
            'html' => $html
        ], 200);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Proforma_invoice $proforma_invoice)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Proforma_invoice $proforma_invoice, ProformaInvoiceService $proforma_invoice_service, ApprovalService $approval_service)
    {
        DB::beginTransaction();
        try {
            $request->validate([
                'edit_contract_id' => 'required',
                'edit_year' => 'required',
                'edit_month' => 'required'
            ]);
            $contract = Contract::find($proforma_invoice->contract_id);
            $unit_target_id = $proforma_invoice->unit_target_id;
            $unit_target = Unit_target::find($unit_target_id);
            $unit_id = $proforma_invoice->unit_id;
            $year = $request->edit_year;
            $month = $request->edit_month;
            $start_date = Carbon::create($year, $month, 1)->startOfMonth();
            $end_date = $start_date->copy()->endOfMonth();
            $startDate = Carbon::create($year, $month, 1)->startOfMonth();
            $endDate = $startDate->copy()->endOfMonth();
            $gen_proforma = $proforma_invoice_service->genProformaInvoice($contract, $year, $month);
            if ($contract->service->type == 'Unit Rental') {
                $excelRound = function ($value, int $precision = 2) {
                    return round((float) $value, $precision, PHP_ROUND_HALF_UP);
                };
                $hariKerja = $startDate->daysInMonth;
                $totalJamKerja = $hariKerja * 24;
                $totalBreakdownSeconds = Maintenance::whereYear('date', $year)
                    ->whereMonth('date', $month)
                    ->where('unit_id', $unit_id)
                    ->where('status', '!=', 'Draft')
                    ->selectRaw('COALESCE(SUM(TIME_TO_SEC(work_duration)), 0) as total_seconds')
                    ->value('total_seconds');
                $dailyReport = Daily_report::whereBetween('date', [$start_date, $end_date])
                    ->where('unit_id', $unit_id);
                $km_awal = (clone $dailyReport)
                    ->orderBy('date')
                    ->orderBy('id')
                    ->value('km_start');
                $km_akhir = (clone $dailyReport)
                    ->orderByDesc('date')
                    ->orderByDesc('id')
                    ->value('km_finish');
                $total_breakdown = $excelRound($totalBreakdownSeconds / 3600, 2);
                $price = $excelRound($unit_target->price ?? 0, 2);
                $target = $excelRound($unit_target->target ?? 0, 2);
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
                $data = [
                    'user_id' => Auth::id(),
                    'unit_id' => $unit_id,
                    'periode_start' => $start_date,
                    'periode_finish' => $end_date,
                    'periode' => Carbon::parse("$year-$month")->format('Y-m'),
                    'target' => $target,
                    'price' => $price,
                    'pa' => $pa,
                    'penalty' => $penalty,
                    'total' => $total_payment,
                    'km_awal' => $km_awal,
                    'km_akhir' => $km_akhir,
                    'type' => $contract->service->type,
                    'status' => $request->status
                ];
                $lockProforma_invoice = Proforma_invoice::where('id', $proforma_invoice->id)->lockForUpdate()->first();
                $lockProforma_invoice->update($data);
                $this->check_approval($lockProforma_invoice, $request->status, $approval_service);
            } else if ($contract->service->type == 'LCT') {
                $proforma_invoice_old = Proforma_invoice::where('contract_id', $contract->id)->pluck('id');
                $fix_monthly_fee = $gen_proforma['fix_monthly_fee'];
                $fmf_qty = 1;
                $total = 0;
                $total_ptd = 0;
                $amount = 0;
                $qty_ptd = 0;
                $amount_ptd = 0;
                $fmf_qty_ptd = Proforma_invoice_detail::where('contract_id', $contract->id)
                    ->where('contract_fmf_id', $gen_proforma['contract_fmf']->id)
                    ->whereIn('proforma_invoice_id', $proforma_invoice_old)
                    ->count();
                $fmf_amount_ptd = Proforma_invoice_detail::where('contract_id', $contract->id)
                    ->where('contract_fmf_id', $gen_proforma['contract_fmf']->id)
                    ->whereIn('proforma_invoice_id', $proforma_invoice_old)
                    ->sum('value');
                $amount = $fix_monthly_fee * $fmf_qty;
                $qty_ptd = $fmf_qty_ptd + $fmf_qty;
                $amount_ptd = $fmf_amount_ptd + $amount;
                $total += $amount;
                $total_ptd += $amount_ptd;
                $data = [
                    'request_token' => $contract->request_token,
                    'user_id' => Auth::id(),
                    'periode_start' => $start_date,
                    'periode_finish' => $end_date,
                    'periode' => Carbon::parse("$year-$month")->format('Y-m'),
                    'total' => $total,
                    'type' => $contract->service->type,
                    'status' => $request->status
                ];
                $lockProforma_invoice = Proforma_invoice::where('id', $proforma_invoice->id)->lockForUpdate()->first();
                $lockProforma_invoice->update($data);
                $lockProforma_invoice->proforma_invoice_detail()->delete();
                $lockProforma_invoice->proforma_invoice_detail()->create([
                    'proforma_invoice_id' => $lockProforma_invoice->id,
                    'contract_fmf_id' => $gen_proforma['contract_fmf']->id,
                    'value' => $gen_proforma['contract_fmf']->value,
                    'service_item' => 'Fix Monthly Fee',
                    'qty' => 1,
                    'amount' => $amount,
                    'ptd_qty' => $qty_ptd,
                    'ptd_amount' => $amount_ptd
                ]);
                $unit_lct_id = Unit::where('type', 'LCT')->pluck('id');
                $daily_report = Daily_report::whereBetween('date', [
                    Carbon::parse($startDate)->format('Y-m-d'),
                    Carbon::parse($endDate)->format('Y-m-d'),
                ])
                    ->whereIn('unit_id', $unit_lct_id)
                    ->get();
                $trip = $daily_report->count();
                foreach ($gen_proforma['contract_rate'] as $contractrate) {
                    $rate_qty_ptd = Proforma_invoice_detail::where('contract_id', $contract->id)
                        ->where('contract_rate_id', $contractrate->id)
                        ->whereIn('proforma_invoice_id', $proforma_invoice_old)
                        ->sum('qty');
                    $rate_amount_ptd = Proforma_invoice_detail::where('contract_id', $contract->id)
                        ->where('contract_rate_id', $contractrate->id)
                        ->whereIn('proforma_invoice_id', $proforma_invoice_old)
                        ->sum('amount');
                    $amount = $contractrate->rate * $trip;
                    $qty_ptd = $rate_qty_ptd + $trip;
                    $amount_ptd = $rate_amount_ptd + $amount;
                    $lockProforma_invoice->proforma_invoice_detail()->create([
                        'request_token' => $contract->request_token,
                        'proforma_invoice_id' => $proforma_invoice->id,
                        'contract_rate_id' => $contractrate->id,
                        'rate' => $contractrate->rate,
                        'service_item' => $contractrate->service_item,
                        'qty' => $trip,
                        'amount' => $amount,
                        'ptd_qty' => $qty_ptd,
                        'ptd_amount' => $amount_ptd
                    ]);
                    $total += $amount;
                    $total_ptd += $amount_ptd;
                }
            } else if ($contract->service->type == 'Explosive Material Transport') {
                $contract_rate = Contract_rate::where('contract_id', $contract->id)->get();
                $unit_target = Unit_target::where('contract_id', $contract->id)->pluck('unit_id');
                $proforma_invoice_old = Proforma_invoice::where('contract_id', $contract->id)->pluck('id');
                $daily_report = Daily_report::whereBetween('date', [
                    Carbon::parse($startDate)->format('Y-m-d'),
                    Carbon::parse($endDate)->format('Y-m-d'),
                ])
                    ->where('service_type', 'LCT')
                    ->pluck('id');
                $total_amount = 0;
                $total_amount_ptd = 0;
                $data = [
                    'user_id' => Auth::id(),
                    'periode_start' => $start_date,
                    'periode_finish' => $end_date,
                    'periode' => Carbon::parse("$year-$month")->format('Y-m'),
                    'type' => $contract->service->type,
                    'status' => $request->status
                ];
                $lockProforma_invoice = Proforma_invoice::where('id', $proforma_invoice->id)->lockForUpdate()->first();
                $lockProforma_invoice->update($data);
                $lockProforma_invoice->proforma_invoice_detail()->delete();
                foreach ($contract_rate as $contractrate) {
                    $qty = 0;
                    $amount = 0;
                    $rate = (float) ($contractrate->rate ?? 0);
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
                        ->sum('qty');
                    $amount_ptd = Proforma_invoice_detail::where('contract_id', $contract->id)
                        ->where('contract_rate_id', $contractrate->id)
                        ->whereIn('proforma_invoice_id', $proforma_invoice_old)
                        ->sum('amount');
                    $qty_ptd = (float) $qty_ptd + $qty;
                    $amount_ptd = (float) $amount_ptd + $amount;
                    $total_amount += $amount;
                    $total_amount_ptd += $amount_ptd;
                    $lockProforma_invoice->proforma_invoice_detail()->create([
                        'request_token' => $contract->request_token,
                        'contract_id' => $contract->id,
                        'contract_rate_id' => $contractrate->id,
                        'service_item' => $contractrate->service_item,
                        'rate' => $rate,
                        'qty' => $qty,
                        'amount' => $amount,
                        'ptd_qty' => $qty_ptd,
                        'ptd_amount' => $amount_ptd,
                    ]);
                }
                $lockProforma_invoice->total = $total_amount;
                $lockProforma_invoice->save();
                $this->check_approval($lockProforma_invoice, $request->status, $approval_service);
            } else if ($contract->service->type == 'Pallet') {
                $contract_rate = Contract_rate::where('contract_id', $contract->id)->get();
                $unit_target = Unit_target::where('contract_id', $contract->id)->pluck('unit_id');
                $total = 0;
                $data = [
                    'user_id' => Auth::id(),
                    'periode_start' => $start_date,
                    'periode_finish' => $end_date,
                    'periode' => Carbon::parse("$year-$month")->format('Y-m'),
                    'type' => $contract->service->type,
                    'status' => $request->status
                ];
                $lockProforma_invoice = Proforma_invoice::where('id', $proforma_invoice->id)->lockForUpdate()->first();
                $lockProforma_invoice->update($data);
                $lockProforma_invoice->proforma_invoice_detail()->delete();
                $total = 0;
                if ($request->filled('service_item')) {
                    $details = [];
                    foreach (
                        $request->input('service_item', [])
                        as $i => $serviceItem
                    ) {
                        if (blank($serviceItem)) {
                            continue;
                        }
                        $total += (float) (float) $request->input("amount.$i", 0);
                        $details[] = [
                            'contract_id' => $contract->id,
                            'request_token' => $proforma_invoice->request_token,
                            'service_item' => $serviceItem,
                            'unit_id' => $request->input("unit_id.$i"),
                            'qty' => (float) $request->input("qty.$i", 0),
                            'rate' => (float) $request->input("rate.$i", 0),
                            'amount' => (float) $request->input("amount.$i", 0),
                        ];
                    }
                    if ($details !== []) {
                        $proforma_invoice
                            ->proforma_invoice_detail()
                            ->createMany($details);
                    }
                }
                $lockProforma_invoice->total = $total;
                $lockProforma_invoice->save();
                $this->check_approval($lockProforma_invoice, $request->status, $approval_service);
            }
            DB::commit();
            return response()->json([
                'success' => true,
                'title' => 'Saved!',
                'message' => 'Data saved!'
            ], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'title' => 'Opps..',
                'message' => $th->getMessage()
            ], 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Proforma_invoice $proforma_invoice)
    {
        DB::beginTransaction();
        try {
            $proforma_invoice->proforma_invoice_detail()->delete();
            $proforma_invoice->delete();
            DB::commit();
            return response()->json([
                'success' => true,
                'title' => 'Deleted!',
                'message' => 'Data Deleted'
            ], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $th->getMessage()
            ], 400);
        }
    }

    /**
     * Ngambil tabel add
     */
    public function get_table_add(Request $request, ProformaInvoiceService $proforma_invoice_service)
    {
        try {
            $contract = Contract::find($request->contract_id);
            $month = $request->month;
            $year = $request->year;
            $data = $proforma_invoice_service->genProformaInvoice($contract, $year, $month);
            $kodeDokumen = 'P-INV';
            $year_no = date('y');
            $month_no = date('m');
            $proforma_prev_no = running_number()
                ->type('pro-inv')
                ->formatter(new class($kodeDokumen, $year_no, $month_no) implements Presenter {
                    public function __construct(
                        private string $kodeDokumen,
                        private string $year,
                        private string $month
                    ) {}
                    public function format(string $type, int $number): string
                    {
                        return sprintf(
                            '%s/%s/%s-%03d',
                            $this->kodeDokumen,
                            $this->year,
                            $this->month,
                            $number
                        );
                    }
                })
                ->preview();
            $html = '';
            if ($contract->service->type == 'Unit Rental') {
                $html = view('proforma_invoice.table-rental-add', compact(
                    'data',
                    'contract',
                    'year',
                    'month'
                ))->render();
            } else if ($contract->service->type == 'LCT') {
                $html = view('proforma_invoice.table-lct-add', compact(
                    'data',
                    'contract',
                    'year',
                    'month'
                ))->render();
            } else if ($contract->service->type == 'Fuel Truck Rental') {
                $html = view('proforma_invoice.table-fuel-add', compact(
                    'data',
                    'contract',
                    'year',
                    'month'
                ))->render();
            } else if ($contract->service->type == 'Explosive Material Transport') {
                $html = view('proforma_invoice.table-explo-add', compact(
                    'data',
                    'contract',
                    'year',
                    'month'
                ))->render();
            } else if ($contract->service->type == 'Pallet') {
                $contract_rate = Contract_rate::where('contract_id', $contract->id)->get();
                $unit_target = Unit_target::where('contract_id', $contract->id)->get();
                $html = view('proforma_invoice.table-pallet-add', compact(
                    'data',
                    'contract',
                    'year',
                    'month',
                    'contract_rate',
                    'unit_target'
                ))->render();
            } else if ($contract->service->type == 'Dry Hire') {
                $html = view('proforma_invoice.table-dryhire-add', compact(
                    'data',
                    'contract',
                    'year',
                    'month'
                ))->render();
            }
            /**
             * Check contract id sudah dibuatkan proforma invoice di bulan ini atau belum
             */
            $doc_status = 0;
            if ($proforma_invoice_service->checkProformaInvoice($contract, $year, $month)) {
                $doc_status = 1;
            }
            return response()->json([
                'success' => true,
                'html' => $html,
                'proforma_prev_no' => $proforma_prev_no,
                'data' => $data,
                'doc_status' => $doc_status,
            ], 200);
        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage()
            ], 400);
        }
    }

    /**
     * Ngambil data unit
     */
    public function get_unit_all(Request $request)
    {
        if ($request->ajax()) {
            $term = trim($request->term);
            $unit = Unit::selectRaw("id, vehicle_no as text")
                ->where('vehicle_no', 'like', '%' . $term . '%')
                ->orderBy('vehicle_no')
                ->simplePaginate(10);
            $total_count = count($unit);
            $morePages = true;
            $pagination_obj = json_encode($unit);
            if (empty($unit->nextPageUrl())) {
                $morePages = false;
            }
            $result = [
                "results" => $unit->items(),
                "pagination" => [
                    "more" => $morePages
                ],
                "total_count" => $total_count
            ];
            return response()->json($result);
        }
    }

    public function check_approval(Proforma_invoice $proforma_invoice, string $status, ApprovalService $approval_service)
    {
        $model = 'App\Models\Proforma_invoice';
        $department = 'Equipment';
        if ($approval_service->checkHasApproval($model, $department)) {
            if ($status == 'Open') {
                $proforma_invoice->status = 'Approval';
                $proforma_invoice->save();
                $approval_flow_id = $approval_service->getApprovalFlowId($model, $department);
                $approval_service->createApprovalProcess($approval_flow_id, $proforma_invoice->id);
            }
        } else {
            if ($status == 'Open') {
                $proforma_invoice->status = 'Approved';
                $proforma_invoice->save();
            }
        }
    }

    public function check_proforma_invoice(Request $request, ProformaInvoiceService $proforma_invoice_service)
    {
        $contract = Contract::find($request->contract_id);
        $year = $request->year;
        $month = $request->month;
        return response()->json([
            'status' => $proforma_invoice_service->checkProformaInvoice($contract, $year, $month)
        ], 200);
    }

    /**
     * ngambil detail purchase requisition
     */
    public function get_detail(Request $request, String $proforma_invoice_id)
    {
        try {
            $proforma_invoice = Proforma_invoice::find($proforma_invoice_id);
            $contract = Contract::find($proforma_invoice->contract_id);
            $contract_rate = Contract_rate::find($proforma_invoice->contract_rate_id);
            $contract_fmf = Contract_fmf::find($proforma_invoice->contract_fmf_id);
            $unit_target = Unit_target::find($proforma_invoice->unit_target_id);
            $approval_flow = Approval_flow::where('approvable_model', 'App\Models\Proforma_invoice')
                ->where('department', 'Equipment')
                ->first();
            $approval_process = $approval_flow
                ? Approval_process::where('approval_flow_id', $approval_flow->id)
                ->where('approvable_id', $proforma_invoice->id)
                ->get()
                : null;
            $periode = $proforma_invoice->periode;
            $exp_periode = explode("-", $periode);
            $year = $exp_periode[0];
            $month = $exp_periode[1];
            $view = 'proforma_invoice.detail';
            $json_data = [
                'proforma_no' => $proforma_invoice->proforma_no,
            ];
            return response()->view($view, compact(
                'proforma_invoice',
                'contract',
                'contract_rate',
                'contract_fmf',
                'unit_target',
                'approval_process',
                'year',
                'month'
            ), 200)->header('X-Json-Data', base64_encode(json_encode($json_data)));
        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage()
            ], 400);
        }
    }

    public function convertMonthName(string $month)
    {
        $months = [
            '01' => 'January',
            '02' => 'February',
            '03' => 'March',
            '04' => 'April',
            '05' => 'May',
            '06' => 'June',
            '07' => 'July',
            '08' => 'August',
            '09' => 'September',
            '10' => 'October',
            '11' => 'November',
            '12' => 'December',
        ];

        return $months[$month] ?? null;
    }

    /**
     * ngeprint
     */
    public function print(Request $request, Proforma_invoice $proforma_invoice)
    {
        $approval_flow = Approval_flow::where('approvable_model', 'App\Models\Proforma_invoice')
            ->where('department', 'Equipment')->first();
        $approval_step = $approval_flow ? Approval_step::where('approval_flow_id', $approval_flow->id)->orderBy('order', 'asc')->get() : null;
        $approval_process = $approval_flow ? Approval_process::where('approval_flow_id', $approval_flow->id)->get() : null;
        $approval_status = $approval_flow ? Approval_status::where('approval_flow_id', $approval_flow->id)->get() : null;
        $contract = Contract::find($proforma_invoice->contract_id);
        $contract_rate = Contract_rate::where('contract_id', $proforma_invoice->contract_id)->get();
        $contract_fmf = Contract_fmf::where('contract_id', $proforma_invoice->contract_id)->get();
        $unit_target = Unit_target::where('contract_id', $proforma_invoice->contract_id)->get();
        $periode = $proforma_invoice->periode;
        $exp_periode = explode("-", $periode);
        $year = $exp_periode[0];
        $month = $exp_periode[1];
        $system_setting = config('system_setting');
        $pdf = Pdf::loadView('proforma_invoice.print', [
            'proforma_invoice' => $proforma_invoice,
            'contract' => $contract,
            'contract_rate' => $contract_rate,
            'contract_fmf' => $contract_fmf,
            'unit_target' => $unit_target,
            'approval_flow' => $approval_flow,
            'approval_step' => $approval_step,
            'approval_process' => $approval_process,
            'approval_status' => $approval_status,
            'system_setting' => $system_setting,
            'year' => $year,
            'month' => $month
        ])->setPaper('a4', 'portrait');

        $dompdf = $pdf->getDomPDF();
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $fontMetrics = $dompdf->getFontMetrics();

        $fontNormal = $fontMetrics->getFont('Helvetica', 'normal');
        $fontBold = $fontMetrics->getFont('Helvetica', 'bold');

        $width  = $canvas->get_width();
        $height = $canvas->get_height();

        // if (in_array($proforma_invoice->status, ['Approved', 'CIC Approval', 'Invoicing', 'Done'], true)) {
        //     $qrText = 'PT. Tunas Mitra Sejati' . "\n" . "\n" .
        //         'Nomor Proforma Invoice : ' . $proforma_invoice->proforma_no . "\n" .
        //         'Tanggal : ' . Carbon::parse($proforma_invoice->date)->format('d-m-Y') . "\n" .
        //         'Client : ' . optional($proforma_invoice->client_vendor)->name . "\n" .
        //         'Total : ' . Number::format($proforma_invoice->total, 0) . "\n" .
        //         'Telah disetujui secara digital.';

        //     $qrImage = QrCode::format('png')
        //         ->size(150)
        //         ->margin(1)
        //         ->generate($qrText);

        //     $qrBase64 = 'data:image/png;base64,' . base64_encode($qrImage);

        //     // Posisi QR Code di atas page number
        //     $qrSize = 55;
        //     $qrX = $width - 120;
        //     $qrY = $height - 100;

        //     $canvas->image(
        //         $qrBase64,
        //         $qrX,
        //         $qrY,
        //         $qrSize,
        //         $qrSize
        //     );
        // }
        $canvas->page_text(
            $width - 120,
            $height - 35,
            "Page {PAGE_NUM} of {PAGE_COUNT}",
            $fontNormal,
            10,
            [0, 0, 0]
        );
        $status = ['Draft', 'Open', 'Approval', 'Cancel', 'Received'];
        // if (in_array($proforma_invoice->status, $status, true)) {
        //     $size = 48;
        //     $text = $proforma_invoice->status;

        //     $x = ($width / 2) - 100;
        //     $y = $height / 2 - 350;

        //     $canvas->text(
        //         $x,
        //         $y,
        //         $text,
        //         $fontBold,
        //         $size,
        //         [0.6, 0.6, 0.6]
        //     );
        // }
        $safeFilename = Str::of($proforma_invoice->proforma_no)
            ->replace(['/', '\\'], '-')
            ->toString();

        return $pdf->stream("report-{$safeFilename}.pdf");
    }

    /**
     * export pdf
     */

    public function export_pdf(Request $request, Proforma_invoice $proforma_invoice)
    {
        $approval_flow = Approval_flow::where('approvable_model', 'App\Models\Proforma_invoice')
            ->where('department', 'Equipment')->first();
        $approval_step = $approval_flow ? Approval_step::where('approval_flow_id', $approval_flow->id)->orderBy('order', 'asc')->get() : null;
        $approval_process = $approval_flow ? Approval_process::where('approval_flow_id', $approval_flow->id)->get() : null;
        $approval_status = $approval_flow ? Approval_status::where('approval_flow_id', $approval_flow->id)->get() : null;
        $contract = Contract::find($proforma_invoice->contract_id);
        $contract_rate = Contract_rate::where('contract_id', $proforma_invoice->contract_id)->get();
        $contract_fmf = Contract_fmf::where('contract_id', $proforma_invoice->contract_id)->get();
        $unit_target = Unit_target::where('contract_id', $proforma_invoice->contract_id)->get();
        $periode = $proforma_invoice->periode;
        $exp_periode = explode("-", $periode);
        $year = $exp_periode[0];
        $month = $exp_periode[1];
        $system_setting = config('system_setting');
        $pdf = Pdf::loadView('proforma_invoice.print', [
            'proforma_invoice' => $proforma_invoice,
            'contract' => $contract,
            'contract_rate' => $contract_rate,
            'contract_fmf' => $contract_fmf,
            'unit_target' => $unit_target,
            'approval_flow' => $approval_flow,
            'approval_step' => $approval_step,
            'approval_process' => $approval_process,
            'approval_status' => $approval_status,
            'system_setting' => $system_setting,
            'year' => $year,
            'month' => $month
        ])->setPaper('a4', 'portrait');

        $dompdf = $pdf->getDomPDF();
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $fontMetrics = $dompdf->getFontMetrics();

        $fontNormal = $fontMetrics->getFont('Helvetica', 'normal');
        $fontBold = $fontMetrics->getFont('Helvetica', 'bold');

        $width  = $canvas->get_width();
        $height = $canvas->get_height();

        // if (in_array($proforma_invoice->status, ['Approved', 'Approval', 'Received', 'Done'], true)) {
        //     $qrText = 'PT. Tunas Mitra Sejati' . "\n" . "\n" .
        //         'Nomor Proforma Invoice : ' . $proforma_invoice->proforma_no . "\n" .
        //         'Tanggal : ' . Carbon::parse($proforma_invoice->date)->format('d-m-Y') . "\n" .
        //         'Client : ' . optional($proforma_invoice->client_vendor)->name . "\n" .
        //         'Total : ' . Number::format($proforma_invoice->total, 0) . "\n" .
        //         'Telah disetujui secara digital.';

        //     $qrImage = QrCode::format('png')
        //         ->size(150)
        //         ->margin(1)
        //         ->generate($qrText);

        //     $qrBase64 = 'data:image/png;base64,' . base64_encode($qrImage);

        //     // Posisi QR Code di atas page number
        //     $qrSize = 55;
        //     $qrX = $width - 120;
        //     $qrY = $height - 100;

        //     $canvas->image(
        //         $qrBase64,
        //         $qrX,
        //         $qrY,
        //         $qrSize,
        //         $qrSize
        //     );
        // }
        $canvas->page_text(
            $width - 120,
            $height - 35,
            "Page {PAGE_NUM} of {PAGE_COUNT}",
            $fontNormal,
            10,
            [0, 0, 0]
        );
        $status = ['Draft', 'Open', 'Approval', 'Cancel', 'Received'];
        // if (in_array($proforma_invoice->status, $status, true)) {
        //     $size = 48;
        //     $text = $proforma_invoice->status;

        //     $x = ($width / 2) - 100;
        //     $y = $height / 2 - 350;

        //     $canvas->text(
        //         $x,
        //         $y,
        //         $text,
        //         $fontBold,
        //         $size,
        //         [0.6, 0.6, 0.6]
        //     );
        // }
        $safeFilename = Str::of($proforma_invoice->proforma_no)
            ->replace(['/', '\\'], '-')
            ->toString();
        return $pdf->download("{$safeFilename}.pdf");
    }

    /*
    * Update progress proforma invoice
    */
    public function update_progress(Request $request, Proforma_invoice $proforma_invoice, ProformaInvoiceService $proforma_invoice_service)
    {
        DB::beginTransaction();
        try {
            $lockProforma_invoice = Proforma_invoice::where('id', $proforma_invoice->id)->lockForUpdate()->first();
            if ($request->cut_off_date) $lockProforma_invoice->cut_off_date = $request->cut_off_date;
            if ($request->consolidation_date) $lockProforma_invoice->consolidation_date = $request->consolidation_date;
            if ($request->progress_claim_date) $lockProforma_invoice->progress_claim_date = $request->progress_claim_date;
            if ($request->ops_received_date) $lockProforma_invoice->ops_received_date = $request->ops_received_date;
            if ($request->prof_inv_app_date) $lockProforma_invoice->prof_inv_app_date = $request->prof_inv_app_date;
            if ($request->cic_request_date) $lockProforma_invoice->cic_request_date = $request->cic_request_date;
            $lockProforma_invoice->save();
            if ($request->status == 'Done') {
                $lockProforma_invoice->status = $request->status;
                $proforma_invoice_service->genInvoiceFromProforma($lockProforma_invoice);
            }
            DB::commit();
            return response()->json([
                'success' => true,
                'title' => 'Saved!',
                'message' => 'Data saved!'
            ], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'title' => 'Opps..',
                'message' => $th->getMessage()
            ], 400);
        }
    }
}
