<?php

namespace App\Domains\Crewing\Http\Controllers;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\Crewing\Services\SeafarerStateMachine;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SeafarerController extends Controller
{
    public function __construct(
        private readonly SeafarerStateMachine $stateMachine
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Seafarer::query()
            ->with(['rank:id,code,name,department', 'nationality:iso2,name'])
            ->withCount(['currentCertificates as certificates_count']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('rank_id')) {
            $query->where('rank_id', $request->integer('rank_id'));
        }

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('seafarer_code', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('seaman_book_number', 'like', "%{$search}%")
                    ->orWhere('passport_number', 'like', "%{$search}%");
            });
        }

        $seafarers = $query->orderByDesc('id')->paginate($request->integer('per_page', 20));

        return response()->json($seafarers);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'seafarer_code' => ['nullable', 'string', 'max:32', 'unique:seafarers,seafarer_code'],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'date_of_birth' => ['required', 'date'],
            'nationality_iso2' => ['required', 'string', 'size:2', 'exists:countries,iso2'],
            'rank_id' => ['required', 'integer', 'exists:ranks,id'],
            'seaman_book_number' => ['nullable', 'string', 'max:50'],
            'passport_number' => ['nullable', 'string', 'max:50'],
            'home_airport' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'next_of_kin_name' => ['nullable', 'string', 'max:120'],
            'next_of_kin_phone' => ['nullable', 'string', 'max:30'],
            'next_of_kin_relation' => ['nullable', 'string', 'max:40'],
            'status' => ['nullable', Rule::in(SeafarerStateMachine::allStatuses())],
            'notes' => ['nullable', 'string'],
        ]);

        if (empty($validated['seafarer_code'])) {
            $nextId = (Seafarer::withTrashed()->max('id') ?? 0) + 1;
            $validated['seafarer_code'] = sprintf('OG-SF-%04d', $nextId);
        }

        $validated['nationality_iso2'] = strtoupper($validated['nationality_iso2']);
        $validated['status'] = $validated['status'] ?? SeafarerStateMachine::STATUS_APPLICANT;

        $seafarer = Seafarer::create($validated)
            ->load(['rank:id,code,name,department', 'nationality:iso2,name']);

        return response()->json(['data' => $seafarer], 201);
    }

    public function show(Seafarer $seafarer): JsonResponse
    {
        $seafarer->load([
            'rank:id,code,name,department,level',
            'nationality:iso2,name',
            'seaServices.vesselType:id,code,name',
            'seaServices.rank:id,code,name',
            'certificates.certificateType:id,code,name,category,stcw_regulation,alert_days_before',
            'certificates.issuingCountry:iso2,name',
        ]);

        return response()->json([
            'data' => $seafarer,
            'allowed_next_statuses' => $this->stateMachine->allowedNextStatuses($seafarer->status),
        ]);
    }

    public function update(Request $request, Seafarer $seafarer): JsonResponse
    {
        $validated = $request->validate([
            'first_name' => ['sometimes', 'string', 'max:80'],
            'last_name' => ['sometimes', 'string', 'max:80'],
            'date_of_birth' => ['sometimes', 'date'],
            'nationality_iso2' => ['sometimes', 'string', 'size:2', 'exists:countries,iso2'],
            'rank_id' => ['sometimes', 'integer', 'exists:ranks,id'],
            'seaman_book_number' => ['nullable', 'string', 'max:50'],
            'passport_number' => ['nullable', 'string', 'max:50'],
            'home_airport' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'next_of_kin_name' => ['nullable', 'string', 'max:120'],
            'next_of_kin_phone' => ['nullable', 'string', 'max:30'],
            'next_of_kin_relation' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string'],
        ]);

        if (isset($validated['nationality_iso2'])) {
            $validated['nationality_iso2'] = strtoupper($validated['nationality_iso2']);
        }

        $seafarer->update($validated);

        return response()->json([
            'data' => $seafarer->fresh(['rank:id,code,name,department', 'nationality:iso2,name']),
        ]);
    }

    public function transition(Request $request, Seafarer $seafarer): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(SeafarerStateMachine::allStatuses())],
        ]);

        $updated = $this->stateMachine->transition($seafarer, $validated['status']);

        return response()->json([
            'data' => $updated,
            'allowed_next_statuses' => $this->stateMachine->allowedNextStatuses($updated->status),
        ]);
    }

    public function storeSeaService(Request $request, Seafarer $seafarer): JsonResponse
    {
        $validated = $request->validate([
            'vessel_name' => ['required', 'string', 'max:120'],
            'imo_number' => ['nullable', 'string', 'max:10'],
            'vessel_type_id' => ['required', 'integer', 'exists:vessel_types,id'],
            'rank_id' => ['required', 'integer', 'exists:ranks,id'],
            'flag_iso2' => ['nullable', 'string', 'size:2', 'exists:countries,iso2'],
            'gross_tonnage' => ['nullable', 'integer', 'min:0'],
            'engine_kw' => ['nullable', 'integer', 'min:0'],
            'sign_on_date' => ['required', 'date'],
            'sign_off_date' => ['nullable', 'date', 'after_or_equal:sign_on_date'],
            'sign_off_reason' => ['nullable', 'string', 'max:60'],
            'company_name' => ['nullable', 'string', 'max:120'],
        ]);

        if (isset($validated['flag_iso2'])) {
            $validated['flag_iso2'] = strtoupper($validated['flag_iso2']);
        }

        $service = $seafarer->seaServices()->create($validated)
            ->load(['vesselType:id,code,name', 'rank:id,code,name']);

        return response()->json(['data' => $service], 201);
    }
}
