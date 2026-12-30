<?php

namespace App\Http\Controllers\Sarpras;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Category;
use App\Models\MaintenanceReport;
use App\Models\MaintenanceSchedule;
use App\Models\Unit;
use App\Models\User;
use App\Support\InventoryCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetController extends Controller
{
    /** @var array<string, array<string, string>> */
    private const EXTRA_FIELDS = [
        'tanah' => [
            'luas' => 'Luas Tanah (m²)',
            'status_hak' => 'Status Hak',
            'nomor_sertifikat' => 'Nomor Sertifikat',
        ],
        'bangunan' => [
            'luas' => 'Luas Bangunan (m²)',
            'jumlah_lantai' => 'Jumlah Lantai',
        ],
        'ruangan' => [
            'luas' => 'Luas Ruangan (m²)',
            'kapasitas' => 'Kapasitas (orang)',
            'lantai' => 'Lantai',
        ],
    ];

    /** @var array<string, string> */
    private const CATEGORY_KEYWORDS = [
        'tanah' => 'tanah',
        'lahan' => 'tanah',
        'bangunan' => 'bangunan',
        'gedung' => 'bangunan',
        'ruangan' => 'ruangan',
    ];

    /**
     * Display a listing of the assets.
     */
    public function index(Request $request): Response
    {
        $search = $request->get('search', '');
        $perPage = (int) $request->get('perPage', 10);
        $categoryId = $request->get('category');
        $unitId = $request->get('unit');
        $condition = $request->get('condition');
        $status = $request->get('status');

        $user = $request->user();

        $assets = Asset::with(['category:id,name', 'unit:id,name'])
            ->when($user->isUnitScoped(), fn ($q) => $q->whereIn('unit_id', $user->unitIds()))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('inventory_code', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%")
                        ->orWhere('serial_number', 'like', "%{$search}%");
                });
            })
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($unitId, fn ($q) => $q->where('unit_id', $unitId))
            ->when($condition, fn ($q) => $q->where('condition', $condition))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate($perPage)
            ->through(fn ($asset) => [
                'id' => $asset->id,
                'inventory_code' => $asset->inventory_code,
                'name' => $asset->name,
                'category' => $asset->category?->name,
                'unit' => $asset->unit?->name,
                'brand' => $asset->brand,
                'condition' => $asset->condition->label(),
                'status' => $asset->status->label(),
                'acquisition_year' => $asset->acquisition_year,
            ]);

        return Inertia::render('sarpras/assets/index', [
            'assets' => $assets->items(),
            'total' => $assets->total(),
            'page' => $assets->currentPage(),
            'perPage' => $assets->perPage(),
            'search' => $search,
            'filters' => [
                'category' => $categoryId,
                'unit' => $unitId,
                'condition' => $condition,
                'status' => $status,
            ],
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'units' => $this->unitOptions(request()->user()),
            'conditions' => AssetCondition::options(),
            'statuses' => AssetStatus::options(),
        ]);
    }

    /**
     * Show the form for creating a new asset.
     */
    public function create(): Response
    {
        return Inertia::render('sarpras/assets/create', $this->formOptions());
    }

    /**
     * Store a newly created asset in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        if (! $request->filled('inventory_code')) {
            $request->merge(['inventory_code' => null]);
        }

        $this->authorizeUnitInput($request);
        $validated = $this->prepareAttributes($request, $request->validate($this->rules($request)));

        if ($request->user()->isUnitScoped()) {
            $validated['unit_id'] = $request->user()->unitIds()[0];
        }

        if (blank($validated['inventory_code'] ?? null)) {
            $validated['inventory_code'] = InventoryCode::generate();
        }

        Asset::create($validated);

        return redirect()->route('assets.index')->with('success', 'Aset berhasil dibuat.');
    }

    /**
     * Display the specified asset.
     */
    public function show(Asset $asset): Response
    {
        $this->authorizeAssetUnit($asset);
        $asset->load(['category:id,name,description', 'unit:id,name,description']);

        $categories = Category::pluck('name', 'id');
        $units = Unit::pluck('name', 'id');

        $histories = $asset->histories()
            ->with('user:id,name')
            ->get()
            ->map(fn ($history) => [
                'id' => $history->id,
                'action' => $history->action,
                'user' => $history->user?->name ?? 'Sistem',
                'changes' => $this->describeChanges($history->changes, $categories, $units),
                'created_at' => $history->created_at->format('Y-m-d H:i:s'),
            ]);

        $images = $asset->images()->get()->map(fn ($image) => [
            'id' => $image->id,
            'url' => filled($image->data)
                ? route('assets.images.file', [$asset->id, $image->id])
                : Storage::disk('public')->url($image->path),
        ]);

        $maintenanceReports = $asset->maintenanceReports()
            ->with('assignee:id,name')
            ->latest('id')
            ->get()
            ->map(fn (MaintenanceReport $report) => [
                'id' => $report->id,
                'urgency' => $report->urgency->label(),
                'status' => $report->status->label(),
                'status_value' => $report->status->value,
                'assignee' => $report->assignee?->name,
                'created_at' => $report->created_at->format('d/m/Y'),
                'completed_at' => $report->completed_at?->format('d/m/Y'),
            ]);

        $maintenanceSchedules = $asset->maintenanceSchedules()
            ->orderBy('next_due_at')
            ->get()
            ->map(fn (MaintenanceSchedule $schedule) => [
                'id' => $schedule->id,
                'title' => $schedule->title,
                'frequency' => $schedule->frequency->label(),
                'next_due_at' => $schedule->next_due_at->format('d/m/Y'),
                'due_state' => $schedule->due_state,
            ]);

        return Inertia::render('sarpras/assets/show', [
            'asset' => [
                'id' => $asset->id,
                'inventory_code' => $asset->inventory_code,
                'name' => $asset->name,
                'category' => $asset->category?->name,
                'unit' => $asset->unit?->name,
                'brand' => $asset->brand,
                'model' => $asset->model,
                'serial_number' => $asset->serial_number,
                'acquisition_year' => $asset->acquisition_year,
                'acquisition_date' => $asset->acquisition_date?->format('Y-m-d'),
                'acquisition_cost' => $asset->acquisition_cost,
                'condition' => $asset->condition->label(),
                'status' => $asset->status->label(),
                'notes' => $asset->notes,
                'extra_attributes' => collect($this->extraFieldsForName($asset->category?->name ?? ''))
                    ->filter(fn (string $label, string $key) => filled($asset->attributes[$key] ?? null))
                    ->map(fn (string $label, string $key) => [
                        'label' => $label,
                        'value' => $asset->attributes[$key],
                    ])
                    ->values()
                    ->all(),
                'created_at' => $asset->created_at->format('Y-m-d H:i:s'),
            ],
            'images' => $images,
            'hide_generic_specs' => in_array($this->categoryGroupForName($asset->category?->name ?? ''), ['tanah', 'bangunan'], true),
            'histories' => $histories,
            'maintenance' => [
                'reports' => $maintenanceReports,
                'schedules' => $maintenanceSchedules,
            ],
        ]);
    }

    /**
     * Show the form for editing the specified asset.
     */
    public function edit(Asset $asset): Response
    {
        $this->authorizeAssetUnit($asset);

        return Inertia::render('sarpras/assets/edit', [
            'asset' => [
                'id' => $asset->id,
                'inventory_code' => $asset->inventory_code,
                'name' => $asset->name,
                'category_id' => $asset->category_id,
                'unit_id' => $asset->unit_id,
                'brand' => $asset->brand,
                'model' => $asset->model,
                'serial_number' => $asset->serial_number,
                'acquisition_year' => $asset->acquisition_year,
                'acquisition_date' => $asset->acquisition_date?->format('Y-m-d'),
                'acquisition_cost' => $asset->acquisition_cost,
                'condition' => $asset->condition->value,
                'status' => $asset->status->value,
                'notes' => $asset->notes,
                'attributes' => $asset->attributes ?? [],
            ],
            ...$this->formOptions(),
        ]);
    }

    /**
     * Update the specified asset in storage.
     */
    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $this->authorizeAssetUnit($asset);
        $this->authorizeUnitInput($request);
        $validated = $this->prepareAttributes($request, $request->validate($this->rules($request, $asset)));

        if ($request->user()->isUnitScoped()) {
            $validated['unit_id'] = $asset->unit_id;
        }

        $asset->update($validated);

        return redirect()->route('assets.index')->with('success', 'Aset berhasil diperbarui.');
    }

    /**
     * Archive the asset (soft delete) so history stays traceable.
     */
    public function destroy(Asset $asset): RedirectResponse
    {
        $this->authorizeAssetUnit($asset);
        $asset->delete();

        return redirect()->route('assets.index')->with('success', 'Aset berhasil diarsipkan.');
    }

    /**
     * Resolve a scanned inventory code to its asset detail page.
     */
    public function scan(string $code): RedirectResponse
    {
        $asset = Asset::where('inventory_code', $code)->first();
        $user = request()->user();

        if (! $asset || ($user->isUnitScoped() && ! in_array((int) $asset->unit_id, $user->unitIds(), true))) {
            Inertia::flash('toast', ['type' => 'error', 'message' => "Kode inventaris tidak dikenal: {$code}"]);

            return redirect()->route('assets.index');
        }

        return redirect()->route('assets.show', $asset);
    }

    /**
     * Download XLSX template for asset import.
     */
    public function template(): StreamedResponse
    {
        $headings = ['kode_inventaris', 'nama_aset', 'kategori', 'unit', 'merek', 'model', 'nomor_seri', 'tahun_perolehan', 'tanggal_perolehan', 'nilai_perolehan', 'kondisi', 'status', 'catatan'];
        $example = ['INV-001', 'Laptop Contoh', 'Elektronik', 'Nama Unit', 'Lenovo', 'ThinkPad', 'SN123', '2026', '2026-01-15', '10000000', 'baik', 'aktif', 'Opsional'];

        return response()->streamDownload(function () use ($headings, $example) {
            $rows = collect([$headings, $example]);
            $xmlRows = '';
            $rowNum = 1;
            foreach ($rows as $row) {
                $xmlRows .= '<row r="'.$rowNum.'">';
                $colNum = 0;
                foreach ($row as $value) {
                    $ref = $this->xlsxColumn($colNum).$rowNum;
                    $escaped = htmlspecialchars((string) $value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
                    $xmlRows .= '<c r="'.$ref.'" t="inlineStr"><is><t xml:space="preserve">'.$escaped.'</t></is></c>';
                    $colNum++;
                }
                $xmlRows .= '</row>';
                $rowNum++;
            }

            $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$xmlRows.'</sheetData></worksheet>';
            $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Aset" sheetId="1" r:id="rId1"/></sheets></workbook>';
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
        }, 'template-import-aset.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * Import assets from an uploaded CSV/XLSX file.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120'],
        ]);

        $file = $request->file('file');
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $rows = $ext === 'xlsx' ? $this->parseXlsx($file->getRealPath()) : $this->parseCsv($file->getRealPath());

        if (count($rows) < 2) {
            return back()->with('error', 'File kosong atau hanya berisi header.');
        }

        $header = array_map(fn ($v) => strtolower(trim((string) $v)), array_shift($rows));
        $required = ['kode_inventaris', 'nama_aset', 'kondisi', 'status'];
        foreach ($required as $col) {
            if (! in_array($col, $header, true)) {
                return back()->with('error', "Kolom wajib tidak ditemukan: {$col}. Unduh template terlebih dahulu.");
            }
        }

        $user = $request->user();
        $categories = Category::query()->get(['id', 'name']);
        $units = $this->unitOptions($user);
        $errors = [];
        $payloads = [];

        foreach ($rows as $i => $row) {
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $data = [];
            foreach ($header as $idx => $key) {
                $data[$key] = trim((string) ($row[$idx] ?? ''));
            }
            $line = $i + 2;
            $name = $data['nama_aset'] ?? '';
            $code = $data['kode_inventaris'] ?? '';
            $condition = strtolower($data['kondisi'] ?? '');
            $status = strtolower($data['status'] ?? '');
            if ($name === '' || $code === '') {
                $errors[] = "Baris {$line}: kode_inventaris dan nama_aset wajib diisi.";

                continue;
            }
            if (! AssetCondition::tryFrom($condition)) {
                $errors[] = "Baris {$line}: kondisi '{$condition}' tidak valid (pakai: baik/kurang_baik/rusak).";

                continue;
            }
            if (! AssetStatus::tryFrom($status)) {
                $errors[] = "Baris {$line}: status '{$status}' tidak valid (pakai: aktif/dipinjam/dalam_perbaikan/diarsipkan).";

                continue;
            }
            $categoryId = null;
            if (($data['kategori'] ?? '') !== '') {
                $categoryId = $categories->first(fn ($c) => strcasecmp($c->name, $data['kategori']) === 0)?->id;
                if (! $categoryId) {
                    $errors[] = "Baris {$line}: kategori '{$data['kategori']}' tidak ditemukan.";

                    continue;
                }
            }
            $unitId = null;
            if (($data['unit'] ?? '') !== '') {
                $unitId = $units->first(fn ($u) => strcasecmp($u->name, $data['unit']) === 0)?->id;
                if (! $unitId) {
                    $errors[] = $user->isUnitScoped()
                        ? "Baris {$line}: Anda hanya dapat mengimpor aset pada unit sendiri."
                        : "Baris {$line}: unit '{$data['unit']}' tidak ditemukan.";

                    continue;
                }
            }
            if ($user->isUnitScoped()) {
                $unitId = $user->unitIds()[0];
            }
            $payloads[] = [
                'inventory_code' => $code,
                'name' => $name,
                'category_id' => $categoryId,
                'unit_id' => $unitId,
                'brand' => $data['merek'] ?: null,
                'model' => $data['model'] ?: null,
                'serial_number' => $data['nomor_seri'] ?: null,
                'acquisition_year' => $data['tahun_perolehan'] !== '' ? (int) $data['tahun_perolehan'] : null,
                'acquisition_date' => $data['tanggal_perolehan'] ?: null,
                'acquisition_cost' => $data['nilai_perolehan'] !== '' ? $data['nilai_perolehan'] : null,
                'condition' => $condition,
                'status' => $status,
                'notes' => $data['catatan'] ?: null,
            ];
        }

        if ($errors !== []) {
            return back()->with('error', implode(' ', array_slice($errors, 0, 5)).(count($errors) > 5 ? ' (dan '.(count($errors) - 5).' error lain)' : ''));
        }
        if ($payloads === []) {
            return back()->with('error', 'Tidak ada baris data yang bisa diimpor.');
        }

        DB::transaction(function () use ($payloads) {
            foreach ($payloads as $payload) {
                Asset::updateOrCreate(['inventory_code' => $payload['inventory_code']], $payload);
            }
        });

        return back()->with('success', count($payloads).' aset berhasil diimpor.');
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function parseCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        $rows = [];
        if (! $handle) {
            return $rows;
        }
        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = array_map(fn ($v) => is_string($v) ? preg_replace('/^\xEF\xBB\xBF/', '', $v) : $v, $row);
        }
        fclose($handle);

        return $rows;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function parseXlsx(string $path): array
    {
        $zip = new \ZipArchive;
        if ($zip->open($path) !== true) {
            return [];
        }
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if (! $xml) {
            return [];
        }
        $sheet = simplexml_load_string($xml);
        if (! $sheet) {
            return [];
        }
        $sheet->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $rows = [];
        foreach ($sheet->xpath('//m:sheetData/m:row') as $row) {
            $cells = [];
            foreach ($row->xpath('m:c') as $c) {
                $ref = (string) $c['r'];
                $colLetters = preg_replace('/\d+/', '', $ref);
                $colIndex = $this->xlsxColumnIndex($colLetters);
                $value = isset($c->is->t) ? (string) $c->is->t : (string) $c->v;
                $cells[$colIndex] = $value;
            }
            if ($cells !== []) {
                $max = max(array_keys($cells));
                $full = [];
                for ($i = 0; $i <= $max; $i++) {
                    $full[$i] = $cells[$i] ?? '';
                }
                $rows[] = $full;
            }
        }

        return $rows;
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

    private function xlsxColumnIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }

        return $index - 1;
    }

    /**
     * Upload a photo for the asset.
     */
    public function storeImage(Request $request, Asset $asset): RedirectResponse
    {
        $this->authorizeAssetUnit($asset);
        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $file = $request->file('image');

        $asset->images()->create([
            'data' => $file->get(),
            'mime' => $file->getMimeType(),
        ]);

        return redirect()->route('assets.show', $asset)->with('success', 'Foto berhasil diunggah.');
    }

    /**
     * Serve a photo stored in the database.
     */
    public function imageFile(Asset $asset, int $imageId): SymfonyResponse
    {
        $this->authorizeAssetUnit($asset);
        $image = $asset->images()->whereKey($imageId)->firstOrFail();

        abort_if(blank($image->data), 404);

        return response($image->data, 200)
            ->header('Content-Type', $image->mime ?: 'image/jpeg')
            ->header('Cache-Control', 'private, max-age=3600');
    }

    /**
     * Delete a photo of the asset.
     */
    public function destroyImage(Asset $asset, int $imageId): RedirectResponse
    {
        $this->authorizeAssetUnit($asset);
        $image = $asset->images()->whereKey($imageId)->firstOrFail();

        if (blank($image->data) && filled($image->path)) {
            Storage::disk('public')->delete($image->path);
        }

        $image->delete();

        return redirect()->route('assets.show', $asset)->with('success', 'Foto berhasil dihapus.');
    }

    /**
     * Validation rules for storing and updating an asset.
     *
     * @return array<string, mixed>
     */
    private function rules(Request $request, ?Asset $asset = null): array
    {
        $uniqueInventoryCode = $asset
            ? 'unique:assets,inventory_code,'.$asset->id
            : 'unique:assets,inventory_code';

        $codeRule = $asset ? 'required' : 'nullable';

        $rules = [
            'inventory_code' => $codeRule.'|string|max:255|'.$uniqueInventoryCode,
            'name' => 'required|string|max:255',
            'category_id' => 'nullable|integer|exists:categories,id',
            'unit_id' => 'nullable|integer|exists:units,id',
            'brand' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|max:255',
            'acquisition_year' => 'nullable|integer|min:1900|max:'.(int) now()->year + 1,
            'acquisition_date' => 'nullable|date',
            'acquisition_cost' => 'nullable|numeric|min:0',
            'condition' => ['required', Rule::enum(AssetCondition::class)],
            'status' => ['required', Rule::enum(AssetStatus::class)],
            'notes' => 'nullable|string|max:5000',
        ];

        foreach (array_keys($this->extraFieldsForCategory($request->input('category_id') ?? $asset?->category_id)) as $key) {
            $rules['attributes.'.$key] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    /**
     * Keep only the extra fields allowed for the selected category.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function prepareAttributes(Request $request, array $validated): array
    {
        $allowed = array_keys($this->extraFieldsForCategory($validated['category_id'] ?? null));
        $attributes = collect($validated['attributes'] ?? [])
            ->only($allowed)
            ->filter(fn ($value) => filled($value))
            ->all();

        $validated['attributes'] = $attributes ?: null;

        if (in_array($this->categoryGroupForName((string) Category::whereKey($validated['category_id'] ?? null)->value('name')), ['tanah', 'bangunan'], true)) {
            $validated['brand'] = $validated['model'] = $validated['serial_number'] = null;
        }

        return $validated;
    }

    /**
     * @return array<string, string>
     */
    private function extraFieldsForCategory(mixed $categoryId): array
    {
        if (! $categoryId) {
            return [];
        }

        return $this->extraFieldsForName((string) Category::whereKey($categoryId)->value('name'));
    }

    /**
     * Static extra fields by category name keyword.
     *
     * @return array<string, string>
     */
    private function extraFieldsForName(string $categoryName): array
    {
        $group = $this->categoryGroupForName($categoryName);

        return $group ? self::EXTRA_FIELDS[$group] : [];
    }

    private function categoryGroupForName(string $categoryName): ?string
    {
        $haystack = strtolower($categoryName);

        foreach (self::CATEGORY_KEYWORDS as $keyword => $group) {
            if (str_contains($haystack, $keyword)) {
                return $group;
            }
        }

        return null;
    }

    /**
     * Shared select options for the asset form pages.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        $user = request()->user();

        return [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'units' => $this->unitOptions($user),
            'unit_locked' => $user->isUnitScoped() && count($user->unitIds()) === 1,
            'locked_unit_id' => $user->isUnitScoped() ? $user->unitIds()[0] : null,
            'conditions' => AssetCondition::options(),
            'statuses' => AssetStatus::options(),
            'category_fields' => Category::orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn (Category $category) => [$category->id => $this->extraFieldsForName($category->name)])
                ->filter()
                ->all(),
            'category_spec_type' => Category::orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn (Category $category) => [$category->id => $this->categoryGroupForName($category->name)])
                ->filter()
                ->all(),
        ];
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Unit>
     */
    private function unitOptions(User $user): \Illuminate\Database\Eloquent\Collection
    {
        return Unit::query()
            ->when($user->isUnitScoped(), fn ($q) => $q->whereKey($user->unitIds()))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function authorizeAssetUnit(Asset $asset): void
    {
        $user = request()->user();

        abort_unless(! $user->isUnitScoped() || in_array((int) $asset->unit_id, $user->unitIds(), true), 404);
    }

    private function authorizeUnitInput(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            ! $user->isUnitScoped() || blank($request->input('unit_id')) || in_array((int) $request->input('unit_id'), $user->unitIds(), true),
            403,
            'Anda hanya dapat menginput aset pada unit sendiri.',
        );
    }

    /**
     * Humanize a history changes payload into readable lines.
     *
     * @param  array<string, array{old: mixed, new: mixed}>  $changes
     * @param  Collection<int, string>  $categories
     * @param  Collection<int, string>  $units
     * @return array<string, string>
     */
    private function describeChanges(array $changes, $categories, $units): array
    {
        $labels = [
            'inventory_code' => 'Kode Inventaris',
            'name' => 'Nama',
            'category_id' => 'Kategori',
            'unit_id' => 'Unit',
            'brand' => 'Merek',
            'model' => 'Model',
            'serial_number' => 'Nomor Seri',
            'acquisition_year' => 'Tahun Perolehan',
            'acquisition_date' => 'Tanggal Perolehan',
            'acquisition_cost' => 'Nilai Perolehan',
            'condition' => 'Kondisi',
            'status' => 'Status',
            'notes' => 'Catatan',
            'attributes' => 'Info Tambahan',
        ];

        $lines = [];

        foreach ($changes as $field => $change) {
            [$old, $new] = [$change['old'] ?? null, $change['new'] ?? null];

            if ($field === 'category_id') {
                $old = $categories[$old] ?? $old;
                $new = $categories[$new] ?? $new;
            } elseif ($field === 'unit_id') {
                $old = $units[$old] ?? $old;
                $new = $units[$new] ?? $new;
            } elseif ($field === 'condition') {
                $old = AssetCondition::tryFrom((string) $old)?->label() ?? $old;
                $new = AssetCondition::tryFrom((string) $new)?->label() ?? $new;
            } elseif ($field === 'status') {
                $old = AssetStatus::tryFrom((string) $old)?->label() ?? $old;
                $new = AssetStatus::tryFrom((string) $new)?->label() ?? $new;
            } elseif ($field === 'attributes') {
                $old = $this->formatAttributes($old);
                $new = $this->formatAttributes($new);
            }

            $lines[$field] = sprintf(
                '%s: %s → %s',
                $labels[$field] ?? $field,
                $old ?? '-',
                $new ?? '-',
            );
        }

        return $lines;
    }

    private function formatAttributes(mixed $value): string
    {
        if (! is_array($value) || $value === []) {
            return '-';
        }

        return collect($value)
            ->map(fn ($v, $k) => $k.': '.$v)
            ->implode(', ');
    }
}
