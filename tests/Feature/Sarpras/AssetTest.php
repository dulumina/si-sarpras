<?php

use App\Enums\AssetCondition;
use App\Models\Asset;
use App\Models\Category;
use App\Models\MaintenanceReport;
use App\Models\MaintenanceSchedule;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\UploadedFile;

test('guests are redirected to login when visiting assets', function () {
    $this->get(route('assets.index'))->assertRedirect(route('login'));
});

test('users without permission cannot view assets', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('assets.index'))->assertForbidden();
});

test('assets index can be rendered', function () {
    $user = sarprasUser(['asset.view']);
    Asset::factory()->count(3)->create();

    $response = $this->actingAs($user)->get(route('assets.index'));

    $response->assertOk()->assertInertia(fn ($assert) => $assert
        ->component('sarpras/assets/index')
        ->has('assets', 3)
    );
});

test('assets index can be filtered by status', function () {
    $user = sarprasUser(['asset.view']);
    Asset::factory()->count(2)->create();
    Asset::factory()->create(['condition' => AssetCondition::Rusak]);

    $response = $this->actingAs($user)->get(route('assets.index', ['condition' => 'rusak']));

    $response->assertOk()->assertInertia(fn ($assert) => $assert
        ->component('sarpras/assets/index')
        ->has('assets', 1)
    );
});

test('assets index can be searched by inventory code', function () {
    $user = sarprasUser(['asset.view']);
    Asset::factory()->create(['inventory_code' => 'INV-99999']);
    Asset::factory()->count(2)->create();

    $response = $this->actingAs($user)->get(route('assets.index', ['search' => 'INV-99999']));

    $response->assertOk()->assertInertia(fn ($assert) => $assert
        ->component('sarpras/assets/index')
        ->has('assets', 1)
    );
});

test('asset can be created with category and unit', function () {
    $user = sarprasUser(['asset.create']);
    $category = Category::factory()->create();
    $unit = Unit::factory()->create();

    $this->actingAs($user)->post(route('assets.store'), [
        'inventory_code' => 'INV-00001',
        'name' => 'Proyektor Epson EB-X06',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'brand' => 'Epson',
        'model' => 'EB-X06',
        'serial_number' => 'SN-ABC123',
        'acquisition_year' => 2024,
        'acquisition_date' => '2024-05-10',
        'acquisition_cost' => 5500000,
        'condition' => 'baik',
        'status' => 'aktif',
        'notes' => 'Aset pertama',
    ]);

    $this->assertDatabaseHas('assets', [
        'inventory_code' => 'INV-00001',
        'name' => 'Proyektor Epson EB-X06',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'deleted_at' => null,
    ]);
});

test('inventory code must be unique', function () {
    $user = sarprasUser(['asset.create']);
    Asset::factory()->create(['inventory_code' => 'INV-00001']);

    $this->actingAs($user)->post(route('assets.store'), [
        'inventory_code' => 'INV-00001',
        'name' => 'Proyektor Lain',
        'condition' => 'baik',
        'status' => 'aktif',
    ])->assertSessionHasErrors('inventory_code');
});

test('asset code is generated when omitted', function () {
    $user = sarprasUser(['asset.create']);

    config(['sarpras.inventory_code.prefix' => 'AST', 'sarpras.inventory_code.separator' => '-']);

    $this->actingAs($user)->post(route('assets.store'), [
        'inventory_code' => '',
        'name' => 'Printer Epson',
        'condition' => 'baik',
        'status' => 'aktif',
    ])->assertRedirect(route('assets.index'));

    $asset = Asset::query()->where('name', 'Printer Epson')->firstOrFail();

    expect($asset->inventory_code)->toStartWith('AST-'.now()->format('Y').'-');
});

test('generated asset code is unique across existing codes', function () {
    $user = sarprasUser(['asset.create']);
    $year = now()->format('Y');
    Asset::factory()->create(['inventory_code' => "INV-{$year}-0001"]);

    $this->actingAs($user)->post(route('assets.store'), [
        'name' => 'Scanner',
        'condition' => 'baik',
        'status' => 'aktif',
    ])->assertRedirect(route('assets.index'));

    $asset = Asset::query()->where('name', 'Scanner')->firstOrFail();

    expect($asset->inventory_code)->toBe("INV-{$year}-0002");
});

test('asset condition must be a valid enum value', function () {
    $user = sarprasUser(['asset.create']);

    $this->actingAs($user)->post(route('assets.store'), [
        'inventory_code' => 'INV-00002',
        'name' => 'Proyektor Lain',
        'condition' => 'hengkeng',
        'status' => 'aktif',
    ])->assertSessionHasErrors('condition');
});

test('asset can be updated', function () {
    $user = sarprasUser(['asset.edit']);
    $asset = Asset::factory()->create(['name' => 'Nama Lama']);

    $this->actingAs($user)->put(route('assets.update', $asset), [
        'inventory_code' => $asset->inventory_code,
        'name' => 'Nama Baru',
        'condition' => 'kurang-baik',
        'status' => 'aktif',
    ]);

    $this->assertDatabaseHas('assets', [
        'id' => $asset->id,
        'name' => 'Nama Baru',
        'condition' => 'kurang-baik',
    ]);
});

test('asset detail can be rendered', function () {
    $user = sarprasUser(['asset.view']);
    $asset = Asset::factory()->create();

    $response = $this->actingAs($user)->get(route('assets.show', $asset));

    $response->assertOk()->assertInertia(fn ($assert) => $assert
        ->component('sarpras/assets/show')
        ->where('asset.inventory_code', $asset->inventory_code)
    );
});

test('archiving an asset soft deletes it instead of removing it', function () {
    $user = sarprasUser(['asset.delete']);
    $asset = Asset::factory()->create();

    $this->actingAs($user)->delete(route('assets.destroy', $asset));

    $this->assertSoftDeleted($asset);
});

test('archived assets are hidden from the index', function () {
    $user = sarprasUser(['asset.view']);
    $asset = Asset::factory()->create();
    $asset->delete();

    $response = $this->actingAs($user)->get(route('assets.index'));

    $response->assertOk()->assertInertia(fn ($assert) => $assert
        ->component('sarpras/assets/index')
        ->has('assets', 0)
    );
});
test('scanning a valid code redirects to the asset detail page', function () {
    $user = sarprasUser(['asset.view']);
    $asset = Asset::factory()->create();

    $this->actingAs($user)
        ->get(route('assets.scan', $asset->inventory_code))
        ->assertRedirect(route('assets.show', $asset));
});

test('scanning an unknown code redirects back with an error toast', function () {
    $user = sarprasUser(['asset.view']);

    $this->actingAs($user)
        ->get(route('assets.scan', 'INV-TIDAKADA'))
        ->assertRedirect(route('assets.index'));
});

test('guests cannot scan codes', function () {
    $this->get(route('assets.scan', 'INV-123'))->assertRedirect(route('login'));
});

test('the asset detail page lists its maintenance reports and schedules', function () {
    $user = sarprasUser(['asset.view']);
    $asset = Asset::factory()->create();
    MaintenanceReport::factory()->create(['asset_id' => $asset->id]);
    MaintenanceSchedule::factory()->create(['asset_id' => $asset->id]);

    $this->actingAs($user)
        ->get(route('assets.show', $asset))
        ->assertOk()
        ->assertInertia(fn ($assert) => $assert
            ->component('sarpras/assets/show')
            ->has('maintenance.reports', 1)
            ->has('maintenance.schedules', 1)
        );
});

test('assets can be imported from csv template', function () {
    $user = sarprasUser(['asset.create']);
    Category::factory()->create(['name' => 'Elektronik']);
    Unit::factory()->create(['name' => 'Lab Komputer']);

    $csv = "kode_inventaris,nama_aset,kategori,unit,merek,model,nomor_seri,tahun_perolehan,tanggal_perolehan,nilai_perolehan,kondisi,status,catatan\n"
        .'INV-100,Laptop Uji,Elektronik,Lab Komputer,Lenovo,ThinkPad,SN1,2025,2025-01-01,1000000,baik,aktif,catatan';
    $file = UploadedFile::fake()->createWithContent('aset.csv', $csv);

    $this->actingAs($user)->post(route('assets.import'), ['file' => $file])->assertRedirect();

    $this->assertDatabaseHas('assets', [
        'inventory_code' => 'INV-100',
        'name' => 'Laptop Uji',
        'condition' => 'baik',
        'status' => 'aktif',
    ]);
});

test('unit-scoped users only see assets of their own unit', function () {
    $ownUnit = Unit::factory()->create();
    $otherUnit = Unit::factory()->create();
    $user = roleUser('pegawai', ['asset.view', 'asset.create', 'asset.edit']);
    $user->update(['unit_id' => $ownUnit->id]);
    $ownAsset = Asset::factory()->create(['unit_id' => $ownUnit->id]);
    $otherAsset = Asset::factory()->create(['unit_id' => $otherUnit->id]);

    $this->actingAs($user)->get(route('assets.index'))
        ->assertOk()
        ->assertInertia(fn ($assert) => $assert->has('assets', 1)->where('assets.0.id', $ownAsset->id));

    $this->actingAs($user)->get(route('assets.edit', $ownAsset))
        ->assertOk()
        ->assertInertia(fn ($assert) => $assert->where('unit_locked', true)->where('locked_unit_id', $ownUnit->id));

    $this->actingAs($user)->get(route('assets.show', $otherAsset))->assertNotFound();
    $this->actingAs($user)->put(route('assets.update', $otherAsset), [
        'inventory_code' => $otherAsset->inventory_code,
        'name' => 'Diubah',
        'condition' => 'baik',
        'status' => 'aktif',
    ])->assertNotFound();
    expect($otherAsset->fresh()->name)->not->toBe('Diubah');
});

test('unit-scoped users can only create assets in their own unit', function () {
    $ownUnit = Unit::factory()->create();
    $otherUnit = Unit::factory()->create();
    $user = roleUser('pegawai', ['asset.view', 'asset.create', 'asset.edit']);
    $user->update(['unit_id' => $ownUnit->id]);

    $this->actingAs($user)->post(route('assets.store'), [
        'name' => 'Aset Unit Lain',
        'unit_id' => $otherUnit->id,
        'condition' => 'baik',
        'status' => 'aktif',
    ])->assertForbidden();
    $this->assertDatabaseMissing('assets', ['name' => 'Aset Unit Lain']);

    $this->actingAs($user)->post(route('assets.store'), [
        'name' => 'Aset Sendiri',
        'condition' => 'baik',
        'status' => 'aktif',
    ])->assertRedirect(route('assets.index'));
    $this->assertDatabaseHas('assets', ['name' => 'Aset Sendiri', 'unit_id' => $ownUnit->id]);
});

test('unit-scoped users cannot import assets into another unit', function () {
    $ownUnit = Unit::factory()->create(['name' => 'Unit Sendiri']);
    Unit::factory()->create(['name' => 'Unit Lain']);
    $user = roleUser('kaprodi', ['asset.view', 'asset.create', 'asset.edit']);
    $user->update(['unit_id' => $ownUnit->id]);

    $header = "kode_inventaris,nama_aset,kategori,unit,merek,model,nomor_seri,tahun_perolehan,tanggal_perolehan,nilai_perolehan,kondisi,status,catatan\n";

    $otherFile = UploadedFile::fake()->createWithContent(
        'lain.csv',
        $header.'INV-202,Aset Unit Lain,,Unit Lain,,,,,,,baik,aktif,',
    );
    $this->actingAs($user)->post(route('assets.import'), ['file' => $otherFile])
        ->assertSessionHas('error');
    $this->assertDatabaseMissing('assets', ['inventory_code' => 'INV-202']);

    $ownFile = UploadedFile::fake()->createWithContent(
        'sendiri.csv',
        $header.'INV-201,Aset Sendiri,,Unit Sendiri,,,,,,,baik,aktif,',
    );
    $this->actingAs($user)->post(route('assets.import'), ['file' => $ownFile])
        ->assertSessionHas('success');
    $this->assertDatabaseHas('assets', ['inventory_code' => 'INV-201', 'unit_id' => $ownUnit->id]);
});

test('admin with a unit remains unrestricted', function () {
    $ownUnit = Unit::factory()->create();
    $otherUnit = Unit::factory()->create();
    $admin = roleUser('admin', ['asset.view', 'asset.create', 'asset.edit']);
    $admin->update(['unit_id' => $ownUnit->id]);

    $this->actingAs($admin)->post(route('assets.store'), [
        'name' => 'Aset Semua Unit',
        'unit_id' => $otherUnit->id,
        'condition' => 'baik',
        'status' => 'aktif',
    ])->assertRedirect(route('assets.index'));

    $this->assertDatabaseHas('assets', ['name' => 'Aset Semua Unit', 'unit_id' => $otherUnit->id]);
});
