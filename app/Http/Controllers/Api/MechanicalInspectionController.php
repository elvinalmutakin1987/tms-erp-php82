<?php

namespace App\Http\Controllers\Api;

use App\Models\Mechanical_inspection;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class MechanicalInspectionController extends Controller
{
    /**
     * Pilihan master data untuk form input Mechanical Inspection di aplikasi mobile.
     * GET /api/mechanical-inspection-options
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

            return response()->json([
                'success' => true,
                'message' => 'Options retrieved',
                'data' => [
                    'units' => $units,
                    'inspection_items' => config('mechanical-inspection', []),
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
     * GET /api/mechanical-inspections?unit_id=&date_start=&date_end=&per_page=
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Mechanical_inspection::query()
                ->with(['unit', 'mechanical_inspection_detail'])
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
            $inspections = $query->paginate($per_page);

            return response()->json([
                'success' => true,
                'message' => 'Data retrieved',
                'data' => $inspections->items(),
                'meta' => [
                    'current_page' => $inspections->currentPage(),
                    'last_page' => $inspections->lastPage(),
                    'per_page' => $inspections->perPage(),
                    'total' => $inspections->total(),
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
     * POST /api/mechanical-inspections
     */
    public function store(Request $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            // Idempotensi sinkronisasi offline: request_token yang sama tidak
            // membuat inspeksi/detail ganda saat aplikasi mengirim ulang.
            if ($request->filled('request_token')) {
                $existing = Mechanical_inspection::where('request_token', $request->request_token)->first();
                if ($existing) {
                    DB::commit();
                    return response()->json([
                        'success' => true,
                        'title' => 'Saved!',
                        'message' => 'Data already saved!',
                        'data' => $existing->fresh()->load(['unit', 'mechanical_inspection_detail']),
                    ], 200);
                }
            }

            $request->validate([
                'unit_id' => ['required', 'not_in:All'],
                'date' => 'required',
                'inspector' => 'required',
            ]);

            $inspection = Mechanical_inspection::firstOrCreate($this->buildData($request, 'API'));

            $this->syncDetails($inspection, $request->input('details', []));

            DB::commit();

            return response()->json([
                'success' => true,
                'title' => 'Saved!',
                'message' => 'Data saved!',
                'data' => $inspection->fresh()->load(['unit', 'mechanical_inspection_detail']),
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
     * GET /api/mechanical-inspections/{mechanical_inspection}
     */
    public function show(Mechanical_inspection $mechanical_inspection): JsonResponse
    {
        try {
            $mechanical_inspection->load(['unit', 'mechanical_inspection_detail']);
            return response()->json([
                'success' => true,
                'message' => 'Data showed',
                'data' => $mechanical_inspection,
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
     * PUT /api/mechanical-inspections/{mechanical_inspection}
     */
    public function update(Request $request, Mechanical_inspection $mechanical_inspection): JsonResponse
    {
        DB::beginTransaction();
        try {
            $request->validate([
                'unit_id' => ['required', 'not_in:All'],
                'date' => 'required',
                'inspector' => 'required',
            ]);

            $locked = Mechanical_inspection::where('id', $mechanical_inspection->id)->lockForUpdate()->first();
            $locked->update($this->buildData($request, 'API'));
            $mechanical_inspection->refresh();

            $mechanical_inspection->mechanical_inspection_detail()->delete();
            $this->syncDetails($mechanical_inspection, $request->input('details', []));

            DB::commit();

            return response()->json([
                'success' => true,
                'title' => 'Updated!',
                'message' => 'Data updated!',
                'data' => $mechanical_inspection->fresh()->load(['unit', 'mechanical_inspection_detail']),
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
     * DELETE /api/mechanical-inspections/{mechanical_inspection}
     */
    public function destroy(Mechanical_inspection $mechanical_inspection): JsonResponse
    {
        DB::beginTransaction();
        try {
            $mechanical_inspection->mechanical_inspection_detail()->delete();
            $mechanical_inspection->delete();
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
     * Bangun array data Mechanical Inspection dari input request.
     */
    protected function buildData(Request $request, string $inputMethod): array
    {
        $data = $request->only(
            'unit_id',
            'date',
            'inspector',
            'notes',
            'checked_by'
        );

        $data['input_method'] = $inputMethod;

        if ($request->filled('request_token')) {
            $data['request_token'] = $request->request_token;
        }

        return $data;
    }

    /**
     * Simpan daftar detail hasil inspeksi. Struktur JSON:
     * [
     *   {
     *     "inspection_group": "Engine",
     *     "inspection_item": "Kebocoran Oli",
     *     "check": 0,
     *     "remarks": "Ket",
     *     "inspected_by": "Nama"
     *   },
     *   ...
     * ]
     * check: 0 = baik (good), 1 = rusak (broken).
     */
    protected function syncDetails(Mechanical_inspection $inspection, array $details): void
    {
        $rows = [];
        foreach ($details as $detail) {
            if (blank($detail['inspection_item'] ?? null)) {
                continue;
            }
            $rows[] = [
                'request_token'     => $inspection->request_token,
                'inspection_group'  => $detail['inspection_group'] ?? null,
                'inspection_item'   => $detail['inspection_item'],
                'check'             => (int) ($detail['check'] ?? 0),
                'remarks'           => $detail['remarks'] ?? null,
                'inspected_by'      => $detail['inspected_by'] ?? null,
            ];
        }
        if ($rows !== []) {
            $inspection->mechanical_inspection_detail()->createMany($rows);
        }
    }
}
