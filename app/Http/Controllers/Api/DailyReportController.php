<?php

namespace App\Http\Controllers\Api;

use App\Models\Daily_report;
use App\Models\Location;
use App\Models\Unit;
use App\Services\TimeCountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class DailyReportController extends Controller
{
    /**
     * Pilihan master data untuk form input Daily Report di aplikasi mobile.
     */
    private const ITEMS = ['ANSOL', 'AN', 'Pupuk', 'Access.', 'Used Fuel', 'Pallet'];

    private const UOMS = ['Isotank', 'Bag', 'Sack', 'Cont.', 'IBC', 'Unit', 'Ton'];

    /**
     * Master data form input.
     * GET /api/daily-report-options
     */
    public function options(): JsonResponse
    {
        try {
            $units = Unit::query()
                ->orderBy('vehicle_no')
                ->get(['id', 'vehicle_no', 'type', 'status', 'location_id'])
                ->map(static fn (Unit $unit): array => [
                    'id' => $unit->id,
                    'vehicle_no' => $unit->vehicle_no,
                    'type' => $unit->type,
                    'status' => $unit->status,
                    'location_id' => $unit->location_id,
                ])
                ->values();

            $locations = Location::query()
                ->where('loc_type', 'Project Location')
                ->orderBy('name')
                ->get(['id', 'name', 'loc_type'])
                ->map(static fn (Location $location): array => [
                    'id' => $location->id,
                    'name' => $location->name,
                    'loc_type' => $location->loc_type,
                ])
                ->values();

            return response()->json([
                'success' => true,
                'message' => 'Options retrieved',
                'data' => [
                    'units' => $units,
                    'locations' => $locations,
                    'service_types' => array_values(config('servicetype', [])),
                    'shifts' => ['Day', 'Night'],
                    'refuel_types' => ['KPC', 'POM Bensin'],
                    'items' => self::ITEMS,
                    'uoms' => self::UOMS,
                ],
            ], 200);
        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'title' => 'Opps..',
                'message' => $th->getMessage(),
            ], 400);
        }
    }

    /**
     * Display a listing of the resource.
     * GET /api/daily-reports?unit_id=&date_start=&date_end=&per_page=
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Daily_report::query()
                ->with(['unit', 'daily_report_detail'])
                ->orderBy('id', 'desc');

            if ($request->filled('unit_id') && $request->unit_id !== 'All') {
                $query->where('unit_id', $request->unit_id);
            }
            if ($request->filled('date_start')) {
                $query->where('date', '>=', $request->date_start);
            }
            if ($request->filled('date_end')) {
                $query->where('date', '<=', $request->date_end);
            }

            $per_page = (int) $request->input('per_page', 15);
            $daily_reports = $query->paginate($per_page);

            // Setiap item sudah membawa relasi 'unit' & 'daily_report_detail' (via with()).
            return response()->json([
                'success' => true,
                'message' => 'Data retrieved',
                'data' => $daily_reports->items(),
                'meta' => [
                    'current_page' => $daily_reports->currentPage(),
                    'last_page' => $daily_reports->lastPage(),
                    'per_page' => $daily_reports->perPage(),
                    'total' => $daily_reports->total(),
                ],
            ], 200);
        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'title' => 'Opps..',
                'message' => $th->getMessage(),
            ], 400);
        }
    }

    /**
     * Store a newly created resource in storage.
     * POST /api/daily-reports
     */
    public function store(Request $request, TimeCountService $time_count_service): JsonResponse
    {
        DB::beginTransaction();
        try {
            // Idempotensi sinkronisasi offline: request_token yang sama tidak membuat
            // report/detail ganda saat aplikasi mengirim ulang karena koneksi terputus.
            if ($request->filled('request_token')) {
                $existing = Daily_report::where('request_token', $request->request_token)->first();
                if ($existing) {
                    DB::commit();
                    return response()->json([
                        'success' => true,
                        'title' => 'Saved!',
                        'message' => 'Data already saved!',
                        'data' => $existing->fresh()->load(['unit', 'daily_report_detail']),
                    ], 200);
                }
            }

            $data = $this->buildReportData($request, $time_count_service);

            $daily_report = Daily_report::firstOrCreate($data);

            $this->syncDetails($daily_report, $request->input('details', []));

            DB::commit();

            return response()->json([
                'success' => true,
                'title' => 'Saved!',
                'message' => 'Data saved!',
                'data' => $daily_report->fresh()->load(['unit', 'daily_report_detail']),
            ], 201);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'title' => 'Opps..',
                'message' => $th->getMessage(),
            ], 400);
        }
    }

    /**
     * Display the specified resource.
     * GET /api/daily-reports/{daily_report}
     */
    public function show(Daily_report $daily_report): JsonResponse
    {
        try {
            $daily_report->load(['unit', 'daily_report_detail']);
            return response()->json([
                'success' => true,
                'message' => 'Data showed',
                'data' => $daily_report,
            ], 200);
        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'title' => 'Opps..',
                'message' => $th->getMessage(),
            ], 400);
        }
    }

    /**
     * Update the specified resource in storage.
     * PUT /api/daily-reports/{daily_report}
     */
    public function update(Request $request, Daily_report $daily_report, TimeCountService $time_count_service): JsonResponse
    {
        DB::beginTransaction();
        try {
            $data = $this->buildReportData($request, $time_count_service);

            $locked = Daily_report::where('id', $daily_report->id)->lockForUpdate()->first();
            $locked->update($data);
            $daily_report->refresh();

            $daily_report->daily_report_detail()->delete();
            $this->syncDetails($daily_report, $request->input('details', []));

            DB::commit();

            return response()->json([
                'success' => true,
                'title' => 'Updated!',
                'message' => 'Data updated!',
                'data' => $daily_report->fresh()->load(['unit', 'daily_report_detail']),
            ], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'title' => 'Opps..',
                'message' => $th->getMessage(),
            ], 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     * DELETE /api/daily-reports/{daily_report}
     */
    public function destroy(Daily_report $daily_report): JsonResponse
    {
        DB::beginTransaction();
        try {
            $daily_report->daily_report_detail()->delete();
            $daily_report->delete();
            DB::commit();

            return response()->json([
                'success' => true,
                'title' => 'Deleted!',
                'message' => 'Data Deleted',
            ], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $th->getMessage(),
            ], 400);
        }
    }

    /**
     * Bangun array data report berdasarkan tipe unit (LCT / Non-LCT).
     * Dipakai bersama oleh store dan update.
     */
    protected function buildReportData(Request $request, TimeCountService $time_count_service): array
    {
        $unit = Unit::find($request->unit_id);
        $type = 'Non LCT';
        $duration_trip_1 = '00:00';
        $duration_trip_2 = '00:00';

        if ($unit && $unit->type === 'LCT') {
            $type = 'LCT';
        }

        if ($type === 'LCT') {
            $request->validate([
                'unit_id' => ['required', 'not_in:All'],
                'date' => 'required',
            ]);

            $duration_trip_1 = $request->filled('trip_1_berthing_at') && $request->filled('trip_1_departed_at')
                ? $time_count_service->countDateTime($request->trip_1_departed_at, $request->trip_1_berthing_at)
                : null;

            $duration_trip_2 = $request->filled('trip_2_berthing_at') && $request->filled('trip_2_departed_at')
                ? $time_count_service->countDateTime($request->trip_2_departed_at, $request->trip_2_berthing_at)
                : null;
        } else {
            $request->validate([
                'unit_id' => ['required', 'not_in:All'],
                'date' => 'required',
                'km_start' => 'required',
                'km_finish' => 'required',
                'km_total' => 'required',
            ]);
        }

        return [
            'unit_id' => $request->unit_id,
            'date' => $request->date,
            'shift' => $request->shift,
            'km_start' => $request->km_start,
            'km_finish' => $request->km_finish,
            'km_total' => $request->km_total,
            'trip_1_location_id' => $request->trip_1_location_id,
            'trip_1_arr_location_id' => $request->trip_1_arr_location_id,
            'trip_1_loading_at' => $request->trip_1_loading_at,
            'trip_1_complete_loading_at' => $request->trip_1_complete_loading_at,
            'trip_1_departed_at' => $request->trip_1_departed_at,
            'trip_1_arrived_at' => $request->trip_1_arrived_at,
            'trip_1_berthing_at' => $request->trip_1_berthing_at,
            'trip_2_location_id' => $request->trip_2_location_id,
            'trip_2_arr_location_id' => $request->trip_2_arr_location_id,
            'trip_2_loading_at' => $request->trip_2_loading_at,
            'trip_2_complete_loading_at' => $request->trip_2_complete_loading_at,
            'trip_2_departed_at' => $request->trip_2_departed_at,
            'trip_2_arrived_at' => $request->trip_2_arrived_at,
            'trip_2_berthing_at' => $request->trip_2_berthing_at,
            'operator' => $request->operator,
            'helper' => $request->helper,
            'load' => $request->load,
            'refule_km' => $request->refule_km,
            'refule_liter' => $request->refule_liter,
            'refule_mechine' => $request->refule_mechine,
            'refule_genset' => $request->refule_genset,
            'refule_type' => $request->refule_type,
            'request_token' => $request->request_token,
            'input_method' => 'API',
            'type' => $type,
            'service_type' => $request->service_type,
            'duration_trip_1' => $duration_trip_1,
            'duration_trip_2' => $duration_trip_2,
            'remarks' => $request->remarks,
        ];
    }

    /**
     * Simpan daftar detail report. Struktur JSON:
     * [
     *   { "unit_id": 1, "item": "x", "uom_1": "kg", "value_1": 10, "uom_2": "ltr", "value_2": 5 },
     *   ...
     * ]
     */
    protected function syncDetails(Daily_report $daily_report, array $details): void
    {
        $rows = [];
        foreach ($details as $detail) {
            if (blank($detail['unit_id'] ?? null)) {
                continue;
            }
            $rows[] = [
                'request_token' => $daily_report->request_token,
                'unit_id' => $detail['unit_id'],
                'item' => $detail['item'] ?? null,
                'uom_1' => $detail['uom_1'] ?? null,
                'value_1' => (float) ($detail['value_1'] ?? 0),
                'uom_2' => $detail['uom_2'] ?? null,
                'value_2' => (float) ($detail['value_2'] ?? 0),
            ];
        }
        if ($rows !== []) {
            $daily_report->daily_report_detail()->createMany($rows);
        }
    }
}
