<?php

namespace App\Domains\MasterData\Http\Controllers;

use App\Domains\MasterData\Models\CertificateType;
use App\Domains\MasterData\Models\Country;
use App\Domains\MasterData\Models\Currency;
use App\Domains\MasterData\Models\Port;
use App\Domains\MasterData\Models\Rank;
use App\Domains\MasterData\Models\VesselType;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MasterDataController extends Controller
{
    public function summary(): JsonResponse
    {
        return response()->json([
            'countries' => Country::where('is_active', true)->orderBy('name')->get(),
            'ports' => Port::where('is_active', true)->orderBy('unlocode')->get(),
            'ranks' => Rank::where('is_active', true)->orderBy('sort_order')->get(),
            'vessel_types' => VesselType::where('is_active', true)->orderBy('name')->get(),
            'certificate_types' => CertificateType::where('is_active', true)->orderBy('category')->orderBy('code')->get(),
            'currencies' => Currency::where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function countries(Request $request): JsonResponse
    {
        $query = Country::query()->where('is_active', true);

        if ($request->boolean('flag_state')) {
            $query->where('is_flag_state', true);
        }

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('iso2', 'like', "%{$search}%")
                    ->orWhere('iso3', 'like', "%{$search}%");
            });
        }

        return response()->json(['data' => $query->orderBy('name')->get()]);
    }

    public function ports(Request $request): JsonResponse
    {
        $query = Port::query()->with('country:iso2,name')->where('is_active', true);

        if ($request->filled('country_iso2')) {
            $query->where('country_iso2', strtoupper($request->string('country_iso2')->toString()));
        }

        if ($request->boolean('eca')) {
            $query->where('is_eca_zone', true);
        }

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('unlocode', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        return response()->json(['data' => $query->orderBy('unlocode')->get()]);
    }

    public function ranks(Request $request): JsonResponse
    {
        $query = Rank::query()->where('is_active', true);

        if ($request->filled('department')) {
            $query->where('department', $request->string('department')->toString());
        }

        if ($request->has('officer')) {
            $query->where('is_officer', $request->boolean('officer'));
        }

        return response()->json(['data' => $query->orderBy('sort_order')->get()]);
    }

    public function vesselTypes(): JsonResponse
    {
        return response()->json([
            'data' => VesselType::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function certificateTypes(Request $request): JsonResponse
    {
        $query = CertificateType::query()->where('is_active', true);

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        return response()->json(['data' => $query->orderBy('category')->orderBy('code')->get()]);
    }

    public function currencies(): JsonResponse
    {
        return response()->json([
            'data' => Currency::where('is_active', true)->orderBy('code')->get(),
        ]);
    }
}
