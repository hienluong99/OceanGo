<?php

namespace App\Domains\Rotation\Http\Controllers;

use App\Domains\Fleet\Models\Vessel;
use App\Domains\MasterData\Models\Rank;
use App\Domains\Rotation\Models\CrewChangeChecklist;
use App\Domains\Rotation\Models\CrewRotation;
use App\Domains\Rotation\Services\CrewChangeLifecycleService;
use App\Domains\Rotation\Services\ImoCrewListExportService;
use App\Domains\Rotation\Services\RotationSafetyService;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class RotationController extends Controller
{
    public function __construct(
        private readonly RotationSafetyService $safety,
        private readonly CrewChangeLifecycleService $lifecycle,
        private readonly ImoCrewListExportService $imoExport,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = CrewRotation::query()
            ->with([
                'vessel:id,imo_number,name,flag_iso2',
                'rank:id,code,name,department',
                'port:unlocode,name',
                'joiningSeafarer:id,seafarer_code,first_name,last_name',
                'offSigningSeafarer:id,seafarer_code,first_name,last_name',
                'seaContract:id,contract_number,status,duration_months',
                'checklists',
            ]);

        if ($request->filled('vessel_id')) {
            $query->where('vessel_id', $request->integer('vessel_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->orderBy('planned_date')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vessel_id' => ['required', 'integer', 'exists:vessels,id'],
            'rank_id' => ['required', 'integer', 'exists:ranks,id'],
            'port_unlocode' => ['nullable', 'string', 'size:5', 'exists:ports,unlocode'],
            'planned_date' => ['required', 'date'],
            'joining_seafarer_id' => ['required', 'integer', 'exists:seafarers,id'],
            'off_signing_seafarer_id' => ['nullable', 'integer', 'exists:seafarers,id', 'different:joining_seafarer_id'],
            'sea_contract_id' => ['nullable', 'integer', 'exists:seafarer_contracts,id'],
            'port_agent_name' => ['nullable', 'string', 'max:120'],
            'port_agent_contact' => ['nullable', 'string', 'max:120'],
            'flight_reference' => ['nullable', 'string', 'max:80'],
            'ok_to_board_status' => ['nullable', Rule::in(['pending', 'issued', 'not_required'])],
            'visa_status' => ['nullable', Rule::in(['pending', 'approved', 'not_required'])],
            'notes' => ['nullable', 'string'],
        ]);

        $rank = Rank::findOrFail($validated['rank_id']);
        $this->safety->assertNoSimultaneousKeyRelief(
            (int) $validated['vessel_id'],
            $rank,
            Carbon::parse($validated['planned_date'])
        );

        $nextId = (CrewRotation::max('id') ?? 0) + 1;

        $rotation = CrewRotation::create([
            ...$validated,
            'rotation_code' => sprintf('ROT-%s-%04d', now()->format('Y'), $nextId),
            'status' => 'draft',
        ]);

        $this->lifecycle->createDefaultChecklist($rotation);

        return response()->json([
            'data' => $rotation->load([
                'vessel:id,imo_number,name',
                'rank:id,code,name',
                'joiningSeafarer:id,seafarer_code,first_name,last_name',
                'offSigningSeafarer:id,seafarer_code,first_name,last_name',
                'seaContract:id,contract_number,status',
                'checklists',
            ]),
        ], 201);
    }

    public function approve(Request $request, CrewRotation $rotation): JsonResponse
    {
        $approved = $this->lifecycle->approve($rotation, $request->user());

        return response()->json(['data' => $approved]);
    }

    public function execute(CrewRotation $rotation): JsonResponse
    {
        $executed = $this->lifecycle->executeSignOnOff($rotation);

        return response()->json(['data' => $executed]);
    }

    public function toggleChecklist(Request $request, CrewChangeChecklist $checklist): JsonResponse
    {
        $completed = $request->has('is_completed')
            ? $request->boolean('is_completed')
            : ! $checklist->is_completed;

        $checklist->update([
            'is_completed' => $completed,
            'completed_at' => $completed ? now() : null,
            'remarks' => $request->input('remarks', $checklist->remarks),
        ]);

        return response()->json(['data' => $checklist->fresh()]);
    }

    public function imoCrewList(Vessel $vessel): JsonResponse
    {
        return response()->json(['data' => $this->imoExport->buildFalForm5($vessel)]);
    }

    public function imoCrewListCsv(Vessel $vessel): Response
    {
        $csv = $this->imoExport->toCsv($vessel);
        $filename = sprintf('IMO-FAL5-%s-%s.csv', $vessel->imo_number, now()->format('Ymd'));

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
