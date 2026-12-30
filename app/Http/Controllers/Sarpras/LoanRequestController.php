<?php

namespace App\Http\Controllers\Sarpras;

use App\Enums\ApprovalDecision;
use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Models\ApprovalFlow;
use App\Models\Asset;
use App\Models\LoanApproval;
use App\Models\LoanRequest;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\Sarpras\LoanApproved;
use App\Notifications\Sarpras\LoanCancelled;
use App\Notifications\Sarpras\LoanHandedOver;
use App\Notifications\Sarpras\LoanRejected;
use App\Notifications\Sarpras\LoanReturned;
use App\Notifications\Sarpras\LoanStepApproved;
use App\Notifications\Sarpras\LoanSubmitted;
use App\Services\MaintenanceService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LoanRequestController extends Controller
{
    public function __construct(
        private NotificationService $notifications,
        private MaintenanceService $maintenance,
    ) {}

    /**
     * Display a listing of loan requests.
     */
    public function index(Request $request): Response
    {
        $search = $request->get('search', '');
        $perPage = (int) $request->get('perPage', 10);
        $status = $request->get('status', '');
        $user = $request->user();

        $loans = LoanRequest::query()
            ->with(['user:id,name', 'items:id,loan_request_id,condition_out'])
            ->withCount('items')
            ->when($search, function ($query, $search) {
                $query->where('purpose', 'like', "%{$search}%");
            })
            ->when($status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->when($user->isUnitScoped() && $user->can('loan.approve'), function ($query) use ($user) {
                $query->where(function ($query) use ($user) {
                    $query->where('user_id', $user->id)
                        ->orWhereHas('items.asset', fn ($q) => $q->whereIn('unit_id', $user->unitIds()));
                });
            })
            ->when(! $user->can('loan.approve'), function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->orderByDesc('id')
            ->paginate($perPage)
            ->through(fn (LoanRequest $loan) => [
                'id' => $loan->id,
                'borrower' => $loan->user->name,
                'purpose' => $loan->purpose,
                'item_count' => $loan->items_count,
                'borrowed_at' => $loan->borrowed_at->format('d/m/Y H:i'),
                'due_at' => $loan->due_at->format('d/m/Y H:i'),
                'condition_out' => $loan->items->pluck('condition_out')->filter()->map(fn ($c) => $c->label())->unique()->implode(', ') ?: '-',
                'status' => ['value' => $loan->status->value, 'label' => $loan->status->label()],
            ]);

        return Inertia::render('sarpras/loans/index', [
            'loans' => $loans->items(),
            'total' => $loans->total(),
            'page' => $loans->currentPage(),
            'perPage' => $loans->perPage(),
            'search' => $search,
            'status' => $status,
            'statuses' => LoanStatus::options(),
            'can_create' => $request->user()->can('loan.create'),
        ]);
    }

    /**
     * Show the form for creating a loan request.
     */
    public function create(): Response
    {
        return Inertia::render('sarpras/loans/create', [
            'assets' => Asset::query()
                ->with('unit:id,name')
                ->where('status', AssetStatus::Aktif->value)
                ->orderBy('name')
                ->get(['id', 'inventory_code', 'name', 'unit_id'])
                ->map(fn (Asset $asset) => [
                    'value' => $asset->id,
                    'label' => $asset->inventory_code ? "{$asset->inventory_code} - {$asset->name}" : $asset->name,
                    'unit_id' => $asset->unit_id,
                    'unit' => $asset->unit?->name,
                ]),
            'units' => Unit::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Store a newly submitted loan request.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'purpose' => ['required', 'string', 'max:1000'],
            'borrowed_at' => ['required', 'date'],
            'due_at' => ['required', 'date', 'after:borrowed_at'],
            'asset_ids' => ['required', 'array', 'min:1'],
            'asset_ids.*' => ['integer', 'exists:assets,id'],
        ]);

        $assetIds = $validated['asset_ids'];
        $assets = Asset::query()->whereIn('id', $assetIds)->get();

        if ($assets->count() !== count($assetIds)) {
            return back()->withErrors(['asset_ids' => 'Ada aset yang tidak dikenal.']);
        }

        $unavailable = $assets->filter(
            fn (Asset $asset) => $asset->status !== AssetStatus::Aktif
        );

        if ($unavailable->isNotEmpty()) {
            return back()->withErrors([
                'asset_ids' => 'Aset berikut tidak tersedia: '.$unavailable->pluck('name')->implode(', '),
            ]);
        }

        $start = $validated['borrowed_at'];
        $end = $validated['due_at'];

        $busyAssets = $assets->filter(
            fn (Asset $asset) => LoanRequest::query()
                ->overlapping($start, $end)
                ->whereHas('items', fn ($query) => $query->where('asset_id', $asset->id))
                ->exists()
        );

        if ($busyAssets->isNotEmpty()) {
            $names = $busyAssets->pluck('name')->implode(', ');

            return back()->withErrors(['asset_ids' => "Jadwal bentrok dengan peminjaman lain: {$names}."]);
        }

        $steps = ApprovalFlow::stepsFor('loan', $assets->pluck('unit_id')->filter()->values()->all());

        if (empty($steps)) {
            return back()->withErrors(['asset_ids' => 'Alur persetujuan peminjaman belum dikonfigurasi.']);
        }

        $loan = DB::transaction(function () use ($request, $validated, $assets, $steps) {
            $loan = LoanRequest::create([
                'user_id' => $request->user()->id,
                'purpose' => $validated['purpose'],
                'borrowed_at' => $validated['borrowed_at'],
                'due_at' => $validated['due_at'],
                'status' => LoanStatus::Pending,
                'approval_steps' => $steps,
                'current_step' => 0,
            ]);

            foreach ($assets as $asset) {
                $loan->items()->create(['asset_id' => $asset->id]);
            }

            return $loan;
        });

        $loan->loadMissing('user');

        $this->notifyApprovers($loan, $steps[0]['role'] ?? null, new LoanSubmitted($loan), $request->user());

        return redirect()->route('loans.show', $loan)->with('success', 'Pengajuan peminjaman berhasil dikirim.');
    }

    /**
     * Display the specified loan request.
     */
    public function show(Request $request, LoanRequest $loanRequest): Response
    {
        $loanRequest->load(['user:id,name', 'items.asset', 'approvals.user:id,name']);

        $user = $request->user();

        abort_unless(
            $loanRequest->user_id === $user->id
                || ! ($user->can('loan.approve') && $user->isUnitScoped())
                || $this->involvesUserUnit($loanRequest, $user),
            404,
        );

        $steps = collect($loanRequest->approval_steps)->map(function (array $step, int $index) use ($loanRequest) {
            $approval = $loanRequest->approvals->firstWhere('step_index', $index);

            return [
                'title' => $step['title'],
                'role' => $step['role'],
                'state' => $this->stepState($loanRequest, $index, $approval),
                'approval' => $approval ? [
                    'user' => $approval->user->name,
                    'decision' => $approval->decision->label(),
                    'note' => $approval->note,
                    'created_at' => $approval->created_at->format('d/m/Y H:i'),
                ] : null,
            ];
        });

        $canApprove = $loanRequest->status === LoanStatus::Pending
            && $user->can('loan.approve')
            && $this->involvesUserUnit($loanRequest, $user)
            && ($role = $loanRequest->currentStepRole()) !== null
            && ($user->hasRole($role) || $user->hasRole(['super-admin', 'admin']));

        return Inertia::render('sarpras/loans/show', [
            'loan' => [
                'id' => $loanRequest->id,
                'borrower' => $loanRequest->user->name,
                'purpose' => $loanRequest->purpose,
                'borrowed_at' => $loanRequest->borrowed_at->format('d/m/Y H:i'),
                'due_at' => $loanRequest->due_at->format('d/m/Y H:i'),
                'handed_at' => $loanRequest->handed_at?->format('d/m/Y H:i'),
                'returned_at' => $loanRequest->returned_at?->format('d/m/Y H:i'),
                'status' => ['value' => $loanRequest->status->value, 'label' => $loanRequest->status->label()],
                'steps' => $steps,
            ],
            'items' => $loanRequest->items->map(fn ($item) => [
                'id' => $item->id,
                'type' => 'asset',
                'label' => $item->asset
                    ? (($item->asset->inventory_code ? $item->asset->inventory_code.' - ' : '').$item->asset->name)
                    : '-',
                'condition_out' => $item->condition_out?->label(),
                'condition_in' => $item->condition_in?->label(),
            ]),
            'conditions' => AssetCondition::options(),
            'can_approve' => $canApprove,
            'can_handover' => $loanRequest->status === LoanStatus::Approved
                && $user->can('loan.approve')
                && $this->involvesUserUnit($loanRequest, $user),
            'can_return' => $loanRequest->status === LoanStatus::Active
                && $user->can('loan.approve')
                && $this->involvesUserUnit($loanRequest, $user),
            'can_cancel' => $loanRequest->status === LoanStatus::Pending
                && ($loanRequest->user_id === $user->id
                    || ($user->can('loan.approve') && $this->involvesUserUnit($loanRequest, $user))),
        ]);
    }

    /**
     * Approve the loan request at the current step.
     */
    public function approve(Request $request, LoanRequest $loanRequest): RedirectResponse
    {
        return $this->decide($request, $loanRequest, ApprovalDecision::Approved);
    }

    /**
     * Reject the loan request at the current step.
     */
    public function reject(Request $request, LoanRequest $loanRequest): RedirectResponse
    {
        return $this->decide($request, $loanRequest, ApprovalDecision::Rejected);
    }

    /**
     * Record the handover of approved items.
     */
    public function handover(Request $request, LoanRequest $loanRequest): RedirectResponse
    {
        $this->authorizeLoanUnit($request, $loanRequest);
        abort_unless($loanRequest->status === LoanStatus::Approved, 409, 'Hanya pengajuan disetujui yang dapat diserahterimakan.');

        $loanRequest->loadMissing('items.asset');
        $assetItemIds = $loanRequest->items->filter(fn ($item) => $item->asset !== null)->pluck('id')->all();

        $validated = $request->validate([
            'conditions' => ['required', 'array', ...($assetItemIds ? ['required_array_keys:'.implode(',', $assetItemIds)] : [])],
            'conditions.*' => ['required', Rule::enum(AssetCondition::class)],
        ]);

        $unavailable = $loanRequest->items
            ->map(fn ($item) => $item->asset)
            ->filter(fn (?Asset $asset) => $asset && $asset->status !== AssetStatus::Aktif);

        if ($unavailable->isNotEmpty()) {
            return redirect()->route('loans.show', $loanRequest)->withErrors([
                'assets' => 'Aset berikut sedang tidak tersedia: '.$unavailable->pluck('name')->implode(', ').'.',
            ]);
        }

        DB::transaction(function () use ($loanRequest, $validated) {
            $loanRequest->items->loadMissing('asset')->each(function ($item) use ($validated) {
                $conditionOut = $validated['conditions'][$item->id] ?? null;
                $item->update(['condition_out' => $conditionOut]);

                if ($item->asset) {
                    $item->asset->update([
                        'status' => AssetStatus::Dipinjam,
                        'condition' => $conditionOut ?? $item->asset->condition,
                    ]);
                }
            });

            $loanRequest->update([
                'status' => LoanStatus::Active,
                'handed_at' => now(),
            ]);
        });

        $loanRequest->loadMissing('user');
        $this->notify($loanRequest->user, new LoanHandedOver($loanRequest), $request->user());

        return redirect()->route('loans.show', $loanRequest)->with('success', 'Serah terima tercatat. Aset kini berstatus dipinjam.');
    }

    /**
     * Record the return of borrowed items.
     */
    public function returnLoan(Request $request, LoanRequest $loanRequest): RedirectResponse
    {
        $this->authorizeLoanUnit($request, $loanRequest);
        abort_unless($loanRequest->status === LoanStatus::Active, 409, 'Hanya peminjaman aktif yang dapat dikembalikan.');

        $validated = $request->validate([
            'conditions' => ['nullable', 'array'],
            'conditions.*' => [Rule::enum(AssetCondition::class)],
        ]);

        DB::transaction(function () use ($loanRequest, $validated) {
            $loanRequest->items->loadMissing('asset')->each(function ($item) use ($validated) {
                $conditionIn = $validated['conditions'][$item->id] ?? null;

                $item->update(['condition_in' => $conditionIn]);

                if ($item->asset) {
                    $item->asset->update([
                        'status' => AssetStatus::Aktif,
                        'condition' => $conditionIn ?? $item->asset->condition,
                    ]);

                    $this->maintenance->syncAssetStatus($item->asset);
                }
            });

            $loanRequest->update([
                'status' => LoanStatus::Returned,
                'returned_at' => now(),
            ]);
        });

        $loanRequest->loadMissing('user');
        $this->notify($loanRequest->user, new LoanReturned($loanRequest), $request->user());

        return redirect()->route('loans.show', $loanRequest)->with('success', 'Pengembalian tercatat.');
    }

    /**
     * Cancel a pending loan request.
     */
    public function cancel(Request $request, LoanRequest $loanRequest): RedirectResponse
    {
        abort_unless($loanRequest->status === LoanStatus::Pending, 409, 'Hanya pengajuan menunggu persetujuan yang dapat dibatalkan.');

        $user = $request->user();
        abort_unless(
            $loanRequest->user_id === $user->id || ($user->can('loan.approve') && $this->involvesUserUnit($loanRequest, $user)),
            403,
        );

        $loanRequest->update(['status' => LoanStatus::Cancelled]);

        $loanRequest->loadMissing('user');
        $this->notifyApprovers(
            $loanRequest,
            $loanRequest->currentStepRole(),
            new LoanCancelled($loanRequest),
            $user,
        );

        return redirect()->route('loans.show', $loanRequest)->with('success', 'Pengajuan dibatalkan.');
    }

    /**
     * Record an approval decision and advance the flow.
     */
    private function decide(Request $request, LoanRequest $loanRequest, ApprovalDecision $decision): RedirectResponse
    {
        $this->authorizeLoanUnit($request, $loanRequest);
        abort_unless($loanRequest->status === LoanStatus::Pending, 409, 'Pengajuan sudah diproses.');

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $role = $loanRequest->currentStepRole();
        $user = $request->user();

        abort_unless(
            $role !== null && ($user->hasRole($role) || $user->hasRole(['super-admin', 'admin'])),
            403,
            'Anda tidak berwenang pada langkah persetujuan ini.',
        );

        DB::transaction(function () use ($loanRequest, $decision, $validated, $user) {
            $loanRequest->approvals()->create([
                'step_index' => $loanRequest->current_step,
                'user_id' => $user->id,
                'decision' => $decision,
                'note' => $validated['note'] ?? null,
            ]);

            if ($decision === ApprovalDecision::Approved) {
                $loanRequest->fill(['current_step' => $loanRequest->current_step + 1]);

                if (! $loanRequest->hasMoreSteps()) {
                    $loanRequest->status = LoanStatus::Approved;
                }

                $loanRequest->save();
            } else {
                $loanRequest->update(['status' => LoanStatus::Rejected]);
            }
        });

        $message = $decision === ApprovalDecision::Approved
            ? 'Persetujuan langkah ini tercatat.'
            : 'Pengajuan ditolak.';

        $loanRequest->loadMissing('user');

        if ($decision === ApprovalDecision::Rejected) {
            $this->notify($loanRequest->user, new LoanRejected($loanRequest), $user);
        } elseif ($loanRequest->status === LoanStatus::Approved) {
            $this->notify($loanRequest->user, new LoanApproved($loanRequest), $user);
        } else {
            $this->notifyApprovers(
                $loanRequest,
                $loanRequest->currentStepRole(),
                new LoanStepApproved($loanRequest),
                $user,
            );
        }

        return redirect()->route('loans.show', $loanRequest)->with('success', $message);
    }

    /**
     * Notify every approver of the given role except the actor.
     */
    private function notifyApprovers(LoanRequest $loan, ?string $role, Notification $notification, ?User $actor = null): void
    {
        if ($role === null) {
            return;
        }

        $unitIds = $role === 'kaprodi'
            ? $loan->items()->with('asset:id,unit_id')->get()->pluck('asset.unit_id')->filter()->unique()->all()
            : [];

        $approvers = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', $role))
            ->get()
            ->filter(fn (User $user) => $user->can('loan.approve')
                && ($role !== 'kaprodi' || array_intersect($user->unitIds(), $unitIds) !== []))
            ->reject(fn (User $user) => $actor?->is($user));

        if ($approvers->isNotEmpty()) {
            $this->notifications->sendToMultiple($approvers, $notification);
        }
    }

    private function involvesUserUnit(LoanRequest $loanRequest, User $user): bool
    {
        if (! $user->isUnitScoped()) {
            return true;
        }

        return $loanRequest->items()
            ->whereHas('asset', fn ($query) => $query->whereIn('unit_id', $user->unitIds()))
            ->exists();
    }

    private function authorizeLoanUnit(Request $request, LoanRequest $loanRequest): void
    {
        abort_unless($this->involvesUserUnit($loanRequest, $request->user()), 404);
    }

    /**
     * Send a notification unless the actor is the recipient.
     */
    private function notify(?User $recipient, Notification $notification, ?User $actor = null): void
    {
        if (! $recipient || $actor?->is($recipient)) {
            return;
        }

        $this->notifications->send($recipient, $notification);
    }

    /**
     * Derive the display state of an approval step.
     */
    private function stepState(LoanRequest $loan, int $index, ?LoanApproval $approval): string
    {
        if ($approval) {
            return $approval->decision->value;
        }

        if ($index < $loan->current_step) {
            return 'approved';
        }

        if ($index === $loan->current_step && $loan->status === LoanStatus::Pending) {
            return 'current';
        }

        return 'waiting';
    }
}
