<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $breadcrum = [
            'module' => 'Profile',
            'route-module' => null,
            'sub-module' => null,
            'route-sub-module' => null,
        ];
        return view('profile.index', compact('breadcrum'));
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
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        DB::beginTransaction();
        try {
            if ($request->password) {
                $request->validate([
                    'password' => 'required|string|min:6|max:255|confirmed',
                ]);
            }
            $user = User::findOrFail($id);
            $user->name = $request->name;
            if ($request->password) {
                $user->password = bcrypt($request->password);
            }
            if ($request->sign_path) {
                $file = $request->file('sign_path');
                $extension = $file->getClientOriginalExtension();
                $directory = "sign_path";
                $filename = Str::random(24) . "." . $extension;
                $file->storeAs($directory, $filename);
                $user->sign_path = $directory . '/' . $filename;
            }
            $user->save();
            DB::commit();
            return response()->json([
                'success' => true,
                'title' => 'Updated!',
                'message' => 'Profile updated!'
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
    public function destroy(string $id)
    {
        //
    }
}
