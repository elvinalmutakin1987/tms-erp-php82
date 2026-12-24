<?php

namespace App\Http\Controllers\Api;

use App\Models\P2h;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class P2hController extends Controller
{
    /**
     * Shift kerja yang tersedia pada form P2H.
     */
    private const SHIFTS = ['Day', 'Night'];

    /**
     * Pilihan master data untuk form input P2H di aplikasi mobile.
     * GET /api/p2h-options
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

            // Distribusi item pemeriksaan berdasarkan tipe unit, konsisten
            // dengan logika yang dipakai pada web (P2hController).
            $inspection_items = [
                'Light' => config('p2hitem', []),
                'Fuel Truck' => config('p2hitem-fuel', []),
                'default' => config('p2hitem-light', []),
            ];

            return response()->json([
                'success' => true,
                'message' => 'Options retrieved',
                'data' => [
                    'units' => $units,
                    'shifts' => self::SHIFTS,
                    'inspection_items' => $inspection_items,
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
     * GET /api/p2hs?unit_id=&date_start=&date_end=&per_page=
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = P2h::query()
                ->with(['unit', 'p2h_detail', 'checked_by'])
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
            $p2hs = $query->paginate($per_page);

            return response()->json([
                'success' => true,
                'message' => 'Data retrieved',
                'data' => $p2hs->items(),
                'meta' => [
                    'current_page' => $p2hs->currentPage(),
                    'last_page' => $p2hs->lastPage(),
                    'per_page' => $p2hs->perPage(),
                    'total' => $p2hs->total(),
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
     * POST /api/p2hs
     */
    public function store(Request $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            // Idempotensi sinkronisasi offline: request_token yang sama tidak
            // membuat P2H/detail ganda saat aplikasi mengirim ulang.
            if ($request->filled('request_token')) {
                $existing = P2h::where('request_token', $request->request_token)->first();
                if ($existing) {
                    DB::commit();
                    return response()->json([
                        'success' => true,
                        'title' => 'Saved!',
                        'message' => 'Data already saved!',
                        'data' => $existing->fresh()->load(['unit', 'p2h_detail', 'checked_by']),
                    ], 200);
                }
            }

            $request->validate([
                'unit_id' => ['required', 'not_in:All'],
                'date' => 'required',
                'driver' => 'required',
            ]);

            $p2h = P2h::firstOrCreate($this->buildData($request, 'API'));

            $this->syncDetails($p2h, $request->input('details', []));

            DB::commit();

            return response()->json([
                'success' => true,
                'title' => 'Saved!',
                'message' => 'Data saved!',
                'data' => $p2h->fresh()->load(['unit', 'p2h_detail', 'checked_by']),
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
     * GET /api/p2hs/{p2h}
     */
    public function show(P2h $p2h): JsonResponse
    {
        try {
            $p2h->load(['unit', 'p2h_detail', 'checked_by']);
            return response()->json([
                'success' => true,
                'message' => 'Data showed',
                'data' => $p2h,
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
     * PUT /api/p2hs/{p2h}
     */
    public function update(Request $request, P2h $p2h): JsonResponse
    {
        DB::beginTransaction();
        try {
            $request->validate([
                'unit_id' => ['required', 'not_in:All'],
                'date' => 'required',
                'driver' => 'required',
            ]);

            $locked = P2h::where('id', $p2h->id)->lockForUpdate()->first();
            $locked->update($this->buildData($request, 'API'));
            $p2h->refresh();

            $p2h->p2h_detail()->delete();
            $this->syncDetails($p2h, $request->input('details', []));

            DB::commit();

            return response()->json([
                'success' => true,
                'title' => 'Updated!',
                'message' => 'Data updated!',
                'data' => $p2h->fresh()->load(['unit', 'p2h_detail', 'checked_by']),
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
     * DELETE /api/p2hs/{p2h}
     */
    public function destroy(P2h $p2h): JsonResponse
    {
        DB::beginTransaction();
        try {
            $p2h->p2h_detail()->delete();
            $p2h->delete();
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
     * Bangun array data P2H dari input request.
     */
    protected function buildData(Request $request, string $inputMethod): array
    {
        $data = $request->only(
            'unit_id',
            'location_id',
            'date',
            'shift',
            'driver',
            'km_start',
            'km_finish',
            'checked_by'
        );

        $data['input_method'] = $inputMethod;

        // request_token hanya diisi ketika dikirim request. Pada update yang
        // tidak menyertakannya, token lama kustom/pertahankan tetap berlaku.
        if ($request->filled('request_token')) {
            $data['request_token'] = $request->request_token;
        }

        return $data;
    }

    /**
     * Simpan daftar detail hasil inspeksi P2H. Struktur JSON:
     * [
     *   {
     *     "inspection_group": "Inspection Item",
     *     "inspection_item": "Kondisi kemudi / Steering Condition",
     *     "check": 0,
     *     "defect_listed": "Ket",
     *     "action_taken": "Tindakan"
     *   },
     *   ...
     * ]
     * check: 0 = baik (good), 1 = rusak (broken).
     */
    protected function syncDetails(P2h $p2h, array $details): void
    {
        $rows = [];
        foreach ($details as $detail) {
            if (blank($detail['inspection_item'] ?? null)) {
                continue;
            }
            $rows[] = [
                'request_token'    => $p2h->request_token,
                'inspection_group' => $detail['inspection_group'] ?? null,
                'inspection_item'  => $detail['inspection_item'],
                'check'            => (int) ($detail['check'] ?? 0),
                'defect_listed'    => $detail['defect_listed'] ?? null,
                'action_taken'     => $detail['action_taken'] ?? null,
            ];
        }
        if ($rows !== []) {
            $p2h->p2h_detail()->createMany($rows);
        }
    }
}
