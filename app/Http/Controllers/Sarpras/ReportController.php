<?php

namespace App\Http\Controllers\Sarpras;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\DisposalStatus;
use App\Enums\LoanStatus;
use App\Enums\MaintenanceStatus;
use App\Enums\ProcurementStatus;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Disposal;
use App\Models\LoanRequest;
use App\Models\MaintenanceReport;
use App\Models\Procurement;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Loan history and lateness report.
     */
    public function loans(Request $request): Response|StreamedResponse
    {
        [$from, $to] = $this->period($request);
        $status = $request->string('status')->toString();
        $late = $request->boolean('late');
        $unitIds = $this->scopedUnitIds($request);

        $rows = LoanRequest::query()
            ->with('user:id,name')
            ->withCount('items')
            ->whereBetween('borrowed_at', [$from, $to->copy()->endOfDay()])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($unitIds, fn ($query) => $query->whereHas('items.asset', fn ($asset) => $asset->whereIn('unit_id', $unitIds)))
            ->orderBy('borrowed_at')
            ->get()
            ->map(fn (LoanRequest $loan) => [
                'id' => $loan->id,
                'borrower' => $loan->user?->name,
                'purpose' => $loan->purpose,
                'item_count' => $loan->items_count,
                'borrowed_at' => $loan->borrowed_at->format('d/m/Y H:i'),
                'due_at' => $loan->due_at->format('d/m/Y H:i'),
                'returned_at' => $loan->returned_at?->format('d/m/Y H:i'),
                'status' => ['value' => $loan->status->value, 'label' => $loan->status->label()],
                'overdue_days' => $this->overdueDays($loan),
            ])
            ->filter(fn (array $row) => ! $late || $row['overdue_days'] > 0)
            ->values();

        $export = $request->string('export')->toString();
        if (in_array($export, ['csv', 'xlsx', 'pdf'], true)) {
            return $this->export($export, 'riwayat-peminjaman', 'Laporan Riwayat Peminjaman', [
                'No', 'Nama Peminjam', 'Keperluan', 'Jumlah Item', 'Tanggal Pinjam', 'Batas Pengembalian',
                'Tanggal Dikembalikan', 'Status', 'Keterlambatan (Hari)',
            ], $rows->values()->map(fn (array $row, int $i) => [
                $i + 1, $row['borrower'] ?? '-', $row['purpose'], $row['item_count'], $row['borrowed_at'],
                $row['due_at'], $row['returned_at'] ?? '-', $row['status']['label'], $row['overdue_days'],
            ]));
        }

        return Inertia::render('sarpras/reports/loans', [
            'rows' => $rows,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'status' => $status,
            'late' => $late,
            'statuses' => LoanStatus::options(),
            'summary' => [
                'total' => $rows->count(),
                'late' => $rows->where('overdue_days', '>', 0)->count(),
                'active' => $rows->where('status.value', LoanStatus::Active->value)->count(),
                'items' => $rows->sum('item_count'),
            ],
        ]);
    }

    /**
     * Damage report and repair cost recap.
     */
    public function maintenance(Request $request): Response|StreamedResponse
    {
        [$from, $to] = $this->period($request);
        $status = $request->string('status')->toString();
        $unitIds = $this->scopedUnitIds($request) ?? ($request->integer('unit_id') ? [$request->integer('unit_id')] : null);

        $rows = MaintenanceReport::query()
            ->with([
                'asset:id,inventory_code,name,category_id,unit_id',
                'asset.category:id,name',
                'asset.unit:id,name',
                'reporter:id,name',
                'assignee:id,name',
            ])
            ->whereBetween('created_at', [$from, $to->copy()->endOfDay()])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($unitIds, fn ($query) => $query->whereHas('asset', fn ($asset) => $asset->whereIn('unit_id', $unitIds)))
            ->orderBy('created_at')
            ->get()
            ->map(fn (MaintenanceReport $report) => [
                'id' => $report->id,
                'asset_id' => $report->asset?->id,
                'asset' => $report->asset
                    ? "{$report->asset->inventory_code} - {$report->asset->name}"
                    : '-',
                'category' => $report->asset?->category?->name ?? 'Tanpa kategori',
                'unit' => $report->asset?->unit?->name ?? 'Tanpa unit',
                'reporter' => $report->reporter?->name,
                'assignee' => $report->assignee?->name,
                'urgency' => ['value' => $report->urgency->value, 'label' => $report->urgency->label()],
                'status' => ['value' => $report->status->value, 'label' => $report->status->label()],
                'created_at' => $report->created_at->format('d/m/Y'),
                'completed_at' => $report->completed_at?->format('d/m/Y'),
                'cost' => (float) $report->cost,
                'spare_parts' => $report->spare_parts,
            ]);

        $export = $request->string('export')->toString();
        if (in_array($export, ['csv', 'xlsx', 'pdf'], true)) {
            return $this->export($export, 'rekap-kerusakan', 'Laporan Rekap Kerusakan & Biaya Perbaikan', [
                'No', 'Aset', 'Unit', 'Kategori', 'Pelapor', 'Petugas', 'Urgensi', 'Status',
                'Tanggal Lapor', 'Tanggal Selesai', 'Biaya (Rp)', 'Suku Cadang',
            ], $rows->values()->map(fn (array $row, int $i) => [
                $i + 1, $row['asset'], $row['unit'], $row['category'], $row['reporter'] ?? '-', $row['assignee'] ?? '-',
                $row['urgency']['label'], $row['status']['label'], $row['created_at'],
                $row['completed_at'] ?? '-', $row['cost'], $row['spare_parts'] ?? '-',
            ]));
        }

        return Inertia::render('sarpras/reports/maintenance', [
            'rows' => $rows,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'status' => $status,
            'unit_id' => count($unitIds ?? []) === 1 ? $unitIds[0] : '',
            'statuses' => MaintenanceStatus::options(),
            'units' => Unit::query()->when($unitIds, fn ($q) => $q->whereKey($unitIds))->orderBy('name')->get(['id', 'name']),
            'summary' => [
                'total' => $rows->count(),
                'asset_total' => $rows->pluck('asset_id')->filter()->unique()->count(),
                'completed' => $rows->where('status.value', MaintenanceStatus::Completed->value)->count(),
                'open' => $rows->whereIn('status.value', [
                    MaintenanceStatus::Pending->value,
                    MaintenanceStatus::InProgress->value,
                ])->count(),
                'total_cost' => $rows->sum('cost'),
            ],
            'category_recap' => $rows->groupBy('category')->map(fn (Collection $group) => [
                'category' => $group->first()['category'],
                'total' => $group->count(),
                'asset_total' => $group->pluck('asset_id')->filter()->unique()->count(),
                'cost' => $group->sum('cost'),
            ])->values(),
            'unit_recap' => $rows->groupBy('unit')->map(fn (Collection $group) => [
                'unit' => $group->first()['unit'],
                'total' => $group->count(),
                'asset_total' => $group->pluck('asset_id')->filter()->unique()->count(),
                'cost' => $group->sum('cost'),
            ])->values(),
        ]);
    }

    /**
     * Procurement and disposal recap.
     */
    public function governance(Request $request): Response|StreamedResponse
    {
        [$from, $to] = $this->period($request);
        $unitIds = $this->scopedUnitIds($request);

        $procurements = Procurement::query()
            ->with(['user:id,name', 'items:id,procurement_id,quantity,unit_price'])
            ->whereBetween('created_at', [$from, $to->copy()->endOfDay()])
            ->when($unitIds, fn ($query) => $query->whereHas('items', fn ($item) => $item->whereIn('unit_id', $unitIds)))
            ->orderBy('created_at')
            ->get()
            ->map(fn (Procurement $procurement) => [
                'id' => $procurement->id,
                'title' => $procurement->title,
                'proposer' => $procurement->user?->name,
                'item_count' => $procurement->items->count(),
                'estimated_total' => $procurement->items->sum(fn ($item) => $item->estimatedTotal()),
                'status' => ['value' => $procurement->status->value, 'label' => $procurement->status->label()],
                'created_at' => $procurement->created_at->format('d/m/Y'),
                'received_at' => $procurement->received_at?->format('d/m/Y'),
            ]);

        $disposals = Disposal::query()
            ->with(['user:id,name', 'asset:id,inventory_code,name'])
            ->whereBetween('created_at', [$from, $to->copy()->endOfDay()])
            ->when($unitIds, fn ($query) => $query->whereHas('asset', fn ($asset) => $asset->whereIn('unit_id', $unitIds)))
            ->orderBy('created_at')
            ->get()
            ->map(fn (Disposal $disposal) => [
                'id' => $disposal->id,
                'asset' => $disposal->asset
                    ? "{$disposal->asset->inventory_code} · {$disposal->asset->name}"
                    : '—',
                'proposer' => $disposal->user?->name,
                'reason' => $disposal->reason,
                'status' => ['value' => $disposal->status->value, 'label' => $disposal->status->label()],
                'created_at' => $disposal->created_at->format('d/m/Y'),
                'method' => $disposal->method?->label(),
                'realized_at' => $disposal->realized_at?->format('d/m/Y'),
            ]);

        $export = $request->string('export')->toString();
        $format = $request->string('format', 'csv')->toString();
        if (! in_array($format, ['csv', 'xlsx', 'pdf'], true)) {
            $format = 'csv';
        }

        if (str_starts_with($export, 'procurement')) {
            $fmt = $export === 'procurement' ? $format : str_replace('procurement-', '', $export);

            return $this->export($fmt, 'laporan-pengadaan', 'Laporan Pengadaan', [
                'No', 'Judul Usulan', 'Pengusul', 'Jumlah Item', 'Estimasi Biaya (Rp)', 'Status',
                'Tanggal Usul', 'Tanggal Terima',
            ], $procurements->values()->map(fn (array $row, int $i) => [
                $i + 1, $row['title'], $row['proposer'] ?? '-', $row['item_count'], $row['estimated_total'],
                $row['status']['label'], $row['created_at'], $row['received_at'] ?? '-',
            ]));
        }

        if (str_starts_with($export, 'disposal')) {
            $fmt = $export === 'disposal' ? $format : str_replace('disposal-', '', $export);

            return $this->export($fmt, 'laporan-penghapusan', 'Laporan Penghapusan Aset', [
                'No', 'Aset', 'Pengusul', 'Alasan Penghapusan', 'Status', 'Tanggal Usul', 'Metode', 'Tanggal Realisasi',
            ], $disposals->values()->map(fn (array $row, int $i) => [
                $i + 1, $row['asset'], $row['proposer'] ?? '-', $row['reason'], $row['status']['label'],
                $row['created_at'], $row['method'] ?? '-', $row['realized_at'] ?? '-',
            ]));
        }

        return Inertia::render('sarpras/reports/governance', [
            'procurements' => $procurements,
            'disposals' => $disposals,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'summary' => [
                'procurement_total' => $procurements->count(),
                'procurement_received' => $procurements->where('status.value', ProcurementStatus::Received->value)->count(),
                'procurement_cost' => $procurements->sum('estimated_total'),
                'disposal_total' => $disposals->count(),
                'disposal_completed' => $disposals->where('status.value', DisposalStatus::Completed->value)->count(),
            ],
        ]);
    }

    /**
     * Asset inventory report: condition recap, filtered listing, and records
     * with incomplete data (no inventory code or no photo).
     */
    public function assets(Request $request): Response|StreamedResponse
    {
        $filters = $request->validate([
            'category_id' => ['nullable', 'integer'],
            'unit_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(AssetStatus::class)],
            'condition' => ['nullable', Rule::enum(AssetCondition::class)],
        ]);

        $categoryId = isset($filters['category_id']) ? (int) $filters['category_id'] : null;
        $unitIds = $this->scopedUnitIds($request) ?? (isset($filters['unit_id']) ? [(int) $filters['unit_id']] : null);

        $rows = Asset::query()
            ->with(['category:id,name', 'unit:id,name'])
            ->withCount('images')
            ->when($categoryId, fn ($query, $category) => $query->where('category_id', $category))
            ->when($unitIds, fn ($query, $units) => $query->whereIn('unit_id', $units))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['condition'] ?? null, fn ($query, $condition) => $query->where('condition', $condition))
            ->orderBy('name')
            ->get()
            ->map(fn (Asset $asset) => [
                'id' => $asset->id,
                'inventory_code' => $asset->inventory_code,
                'name' => $asset->name,
                'category' => $asset->category?->name ?? 'Tanpa kategori',
                'unit' => $asset->unit?->name ?? 'Tanpa unit',
                'condition' => ['value' => $asset->condition->value, 'label' => $asset->condition->label()],
                'status' => ['value' => $asset->status->value, 'label' => $asset->status->label()],
                'image_count' => $asset->images_count,
                'acquisition_cost' => $asset->acquisition_cost,
            ]);

        $grouped = $rows
            ->groupBy(fn (array $r) => $r['unit'].'|'.$r['name'])
            ->map(function (Collection $g): array {
                $jumlah = $g->count();
                $unitCost = (float) ($g->first(fn (array $r) => $r['acquisition_cost'] !== null)['acquisition_cost'] ?? 0);

                return [
                    'unit' => $g->first()['unit'],
                    'name' => $g->first()['name'],
                    'jumlah' => $jumlah,
                    'unit_cost' => $unitCost,
                    'baik' => $g->where('condition.value', AssetCondition::Baik->value)->count(),
                    'kurang_baik' => $g->where('condition.value', AssetCondition::KurangBaik->value)->count(),
                    'rusak' => $g->where('condition.value', AssetCondition::Rusak->value)->count(),
                    'total_cost' => $jumlah * $unitCost,
                ];
            })
            ->sortBy([['unit', 'asc'], ['name', 'asc']])
            ->values();

        $export = $request->string('export')->toString();
        if (in_array($export, ['csv', 'xlsx', 'pdf'], true)) {
            $title = 'LAPORAN SARPRAS';
            $grandTotal = $grouped->sum('total_cost');

            if ($export === 'csv') {
                return $this->csv('laporan-aset.csv', [
                    'NO', 'Ruangan Unit', 'Nama Barang', 'Jumlah', 'Harga Per Unit (Rp)', 'Baik', 'Kurang Baik', 'Rusak', 'Total Nilai (Rp)',
                ], $grouped->map(fn (array $r, int $i) => [
                    $i + 1, $r['unit'], $r['name'], $r['jumlah'],
                    'Rp '.number_format((float) $r['unit_cost'], 0, ',', '.'),
                    $r['baik'], $r['kurang_baik'], $r['rusak'],
                    'Rp '.number_format((float) $r['total_cost'], 0, ',', '.'),
                ])->push(['', '', 'TOTAL', '', '', '', '', '', 'Rp '.number_format((float) $grandTotal, 0, ',', '.')]));
            }

            if ($export === 'xlsx') {
                return $this->xlsxAssetReport('laporan-aset.xlsx', $title, $grouped);
            }

            return $this->printableAssetReport($title, $grouped);
        }

        return Inertia::render('sarpras/reports/assets', [
            'rows' => $rows,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'units' => Unit::query()->when($unitIds, fn ($q) => $q->whereKey($unitIds))->orderBy('name')->get(['id', 'name']),
            'statuses' => AssetStatus::options(),
            'conditions' => AssetCondition::options(),
            'filters' => [
                'category_id' => $categoryId ?? '',
                'unit_id' => count($unitIds ?? []) === 1 ? $unitIds[0] : '',
                'status' => $filters['status'] ?? '',
                'condition' => $filters['condition'] ?? '',
            ],
            'grouped' => $grouped,
            'summary' => [
                'total' => $rows->count(),
                'total_value' => $grouped->sum('total_cost'),
                'by_condition' => collect(AssetCondition::cases())
                    ->map(fn (AssetCondition $condition) => [
                        'value' => $condition->value,
                        'label' => $condition->label(),
                        'count' => $rows->where('condition.value', $condition->value)->count(),
                    ])
                    ->all(),
                'without_code' => $rows->filter(fn (array $row) => blank($row['inventory_code']))->count(),
                'without_photo' => $rows->where('image_count', 0)->count(),
            ],
            'missing_code' => $rows->filter(fn (array $row) => blank($row['inventory_code']))->values(),
            'missing_photo' => $rows->where('image_count', 0)->values(),
        ]);
    }

    /**
     * Units a unit-scoped user is restricted to, or null for global access.
     *
     * @return list<int>|null
     */
    private function scopedUnitIds(Request $request): ?array
    {
        $user = $request->user();

        return $user->isUnitScoped() ? $user->unitIds() : null;
    }

    /**
     * Resolve the requested period, defaulting to the current month.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function period(Request $request): array
    {
        $rules = [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ];

        if ($request->filled('from')) {
            $rules['to'][] = 'after_or_equal:from';
        }

        $validated = $request->validate($rules);

        return [
            Carbon::parse($validated['from'] ?? now()->startOfMonth())->startOfDay(),
            Carbon::parse($validated['to'] ?? now())->startOfDay(),
        ];
    }

    /**
     * Days past the due date, for active or returned loans.
     */
    private function overdueDays(LoanRequest $loan): int
    {
        if (! in_array($loan->status, [LoanStatus::Active, LoanStatus::Returned], true)) {
            return 0;
        }

        $end = $loan->returned_at ?? now();

        if ($end->lte($loan->due_at)) {
            return 0;
        }

        return (int) floor(($end->getTimestamp() - $loan->due_at->getTimestamp()) / 86400);
    }

    /**
     * Stream the given rows as a CSV download.
     *
     * @param  array<int, string>  $headings
     * @param  Collection<int, array<int, mixed>>  $rows
     */
    private function csv(string $filename, array $headings, Collection $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headings);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Stream the given rows as a simple XLSX download.
     *
     * @param  array<int, string>  $headings
     * @param  Collection<int, array<int, mixed>>  $rows
     */
    private function xlsx(string $filename, array $headings, Collection $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows) {
            $all = collect([$headings])->concat($rows->values());
            $xmlRows = '';
            $rowNum = 1;
            foreach ($all as $row) {
                $xmlRows .= '<row r="'.$rowNum.'">';
                $colNum = 0;
                foreach ($row as $value) {
                    $ref = $this->xlsxColumn($colNum).$rowNum;
                    $escaped = htmlspecialchars((string) ($value ?? ''), ENT_XML1 | ENT_COMPAT, 'UTF-8');
                    $xmlRows .= '<c r="'.$ref.'" t="inlineStr"><is><t xml:space="preserve">'.$escaped.'</t></is></c>';
                    $colNum++;
                }
                $xmlRows .= '</row>';
                $rowNum++;
            }

            $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<sheetData>'.$xmlRows.'</sheetData></worksheet>';
            $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                .'<sheets><sheet name="Laporan" sheetId="1" r:id="rId1"/></sheets></workbook>';
            $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                .'</Relationships>';
            $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                .'</Types>';
            $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                .'</Relationships>';

            $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
            $zip = new \ZipArchive;
            $zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
            $zip->addFromString('[Content_Types].xml', $contentTypes);
            $zip->addFromString('_rels/.rels', $rels);
            $zip->addFromString('xl/workbook.xml', $workbook);
            $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
            $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
            $zip->close();
            readfile($tmp);
            @unlink($tmp);
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function xlsxColumn(int $index): string
    {
        $name = '';
        while ($index >= 0) {
            $name = chr(65 + ($index % 26)).$name;
            $index = intdiv($index, 26) - 1;
        }

        return $name;
    }

    /**
     * Export asset report as XLSX with the campus format.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    private function xlsxAssetReport(string $filename, string $title, Collection $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($title, $rows) {
            $esc = fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $cell = function (int $col, int $rowNum, mixed $value) use ($esc): string {
                $ref = $this->xlsxColumn($col).$rowNum;

                return '<c r="'.$ref.'" t="inlineStr"><is><t xml:space="preserve">'.$esc($value).'</t></is></c>';
            };

            $xmlRows = '<row r="1">'.$cell(0, 1, $title).'</row>';
            $xmlRows .= '<row r="2"></row>';
            $xmlRows .= '<row r="3">'
                .$cell(0, 3, 'NO').$cell(1, 3, 'Ruangan Unit').$cell(2, 3, 'Nama Barang').$cell(3, 3, 'Jumlah')
                .$cell(4, 3, 'Harga Per Unit (Rp)').$cell(5, 3, 'Kondisi').$cell(8, 3, 'Total Nilai (Rp)')
                .'</row>';
            $xmlRows .= '<row r="4">'
                .$cell(0, 4, '').$cell(1, 4, '').$cell(2, 4, '').$cell(3, 4, '').$cell(4, 4, '')
                .$cell(5, 4, 'Baik').$cell(6, 4, 'Kurang Baik').$cell(7, 4, 'Rusak')
                .'</row>';

            $rowNum = 5;
            foreach ($rows->values() as $i => $row) {
                $xmlRows .= '<row r="'.$rowNum.'">'
                    .$cell(0, $rowNum, $i + 1)
                    .$cell(1, $rowNum, $row['unit'])
                    .$cell(2, $rowNum, $row['name'])
                    .$cell(3, $rowNum, $row['jumlah'])
                    .$cell(4, $rowNum, 'Rp '.number_format((float) $row['unit_cost'], 0, ',', '.'))
                    .$cell(5, $rowNum, $row['baik'])
                    .$cell(6, $rowNum, $row['kurang_baik'])
                    .$cell(7, $rowNum, $row['rusak'])
                    .$cell(8, $rowNum, 'Rp '.number_format((float) $row['total_cost'], 0, ',', '.'))
                    .'</row>';
                $rowNum++;
            }

            $xmlRows .= '<row r="'.$rowNum.'">'
                .$cell(2, $rowNum, 'TOTAL')
                .$cell(8, $rowNum, 'Rp '.number_format((float) $rows->sum('total_cost'), 0, ',', '.'))
                .'</row>';

            $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<sheetData>'.$xmlRows.'</sheetData>'
                .'<mergeCells count="1"><mergeCell ref="F3:H3"/></mergeCells>'
                .'</worksheet>';
            $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Laporan Sarpras" sheetId="1" r:id="rId1"/></sheets></workbook>';
            $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>';
            $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>';
            $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';

            $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
            $zip = new \ZipArchive;
            $zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
            $zip->addFromString('[Content_Types].xml', $contentTypes);
            $zip->addFromString('_rels/.rels', $rels);
            $zip->addFromString('xl/workbook.xml', $workbook);
            $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
            $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
            $zip->close();
            readfile($tmp);
            @unlink($tmp);
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * Print-friendly asset report matching the campus format.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    private function printableAssetReport(string $title, Collection $rows): StreamedResponse
    {
        $esc = fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
        $body = '';
        foreach ($rows->values() as $i => $row) {
            $body .= '<tr>'
                .'<td>'.$esc($i + 1).'</td>'
                .'<td>'.$esc($row['unit']).'</td>'
                .'<td>'.$esc($row['name']).'</td>'
                .'<td>'.$esc($row['jumlah']).'</td>'
                .'<td>'.$esc('Rp '.number_format((float) $row['unit_cost'], 0, ',', '.')).'</td>'
                .'<td>'.$esc($row['baik']).'</td>'
                .'<td>'.$esc($row['kurang_baik']).'</td>'
                .'<td>'.$esc($row['rusak']).'</td>'
                .'<td>'.$esc('Rp '.number_format((float) $row['total_cost'], 0, ',', '.')).'</td>'
                .'</tr>';
        }

        $body .= '<tr><td></td><td></td><td><strong>TOTAL</strong></td><td></td><td></td><td></td><td></td><td></td>'
            .'<td><strong>'.$esc('Rp '.number_format((float) $rows->sum('total_cost'), 0, ',', '.')).'</strong></td></tr>';

        $html = '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>'.$esc($title).'</title>'
            .'<style>body{font-family:Arial,sans-serif;font-size:12px;margin:24px}h1{font-size:18px;margin:0 0 12px;text-align:center}'
            .'table{width:100%;border-collapse:collapse}th,td{border:1px solid #000;padding:6px 8px;text-align:left;vertical-align:top}'
            .'th{background:#f2f2f2;text-align:center}td:first-child,td:nth-child(4),td:nth-child(6),td:nth-child(7),td:nth-child(8){text-align:center}'
            .'td:nth-child(5),td:nth-child(9){text-align:right}'
            .'@media print{body{margin:0}}</style></head><body>'
            .'<h1>'.$esc($title).'</h1>'
            .'<table><thead>'
            .'<tr><th rowspan="2">NO</th><th rowspan="2">Ruangan Unit</th><th rowspan="2">Nama Barang</th><th rowspan="2">Jumlah</th><th rowspan="2">Harga Per Unit (Rp)</th><th colspan="3">Kondisi</th><th rowspan="2">Total Nilai (Rp)</th></tr>'
            .'<tr><th>Baik</th><th>Kurang Baik</th><th>Rusak</th></tr>'
            .'</thead><tbody>'.$body.'</tbody></table>'
            .'<script>window.onload=function(){window.print()}</script></body></html>';

        return response()->stream(function () use ($html): void {
            echo $html;
        }, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * Return a print-friendly HTML page (Save as PDF via browser).
     *
     * @param  array<int, string>  $headings
     * @param  Collection<int, array<int, mixed>>  $rows
     */
    private function printable(string $title, array $headings, Collection $rows): StreamedResponse
    {
        $esc = fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
        $head = '';
        foreach ($headings as $h) {
            $head .= '<th>'.$esc($h).'</th>';
        }
        $body = '';
        foreach ($rows as $row) {
            $body .= '<tr>';
            foreach ($row as $value) {
                $body .= '<td>'.$esc($value).'</td>';
            }
            $body .= '</tr>';
        }

        $html = '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>'.$esc($title).'</title>'
            .'<style>body{font-family:Arial,sans-serif;font-size:12px;margin:24px}h1{font-size:18px;margin:0 0 12px}'
            .'table{width:100%;border-collapse:collapse}th,td{border:1px solid #999;padding:6px 8px;text-align:left;vertical-align:top}'
            .'th{background:#f2f2f2}@media print{body{margin:0}}</style></head><body>'
            .'<h1>'.$esc($title).'</h1><table><thead><tr>'.$head.'</tr></thead><tbody>'.$body.'</tbody></table>'
            .'<script>window.onload=function(){window.print()}</script></body></html>';

        return response()->stream(function () use ($html): void {
            echo $html;
        }, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * Export rows in the requested format.
     *
     * @param  array<int, string>  $headings
     * @param  Collection<int, array<int, mixed>>  $rows
     */
    private function export(string $format, string $basename, string $title, array $headings, Collection $rows): StreamedResponse|\Illuminate\Http\Response
    {
        return match ($format) {
            'xlsx' => $this->xlsx($basename.'.xlsx', $headings, $rows),
            'pdf' => $this->printable($title, $headings, $rows),
            default => $this->csv($basename.'.csv', $headings, $rows),
        };
    }
}
