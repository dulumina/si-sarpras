<?php

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Location;
use App\Models\MaintenanceReport;
use App\Models\MaintenanceSchedule;
use App\Models\User;

test('guests are redirected to login when visiting assets', function () {
    $this->get(route('assets.index'))->assertRedirect(route('login'));
});

test('users without permission cannot view assets', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('assets.index'))->assertForbidden();
});

test('assets index can be rendered with aggregated groups', function () {
    $user = sarprasUser(['asset.view']);
    $location = Location::factory()->create(['name' => 'Lab A']);
    $category = Category::factory()->create(['name' => 'Elektronik']);
    Asset::factory()->count(2)->create([
        'name' => 'Proyektor',
        'brand' => 'Epson',
        'model' => 'X06',
        'location_id' => $location->id,
        'category_id' => $category->id,
        'condition' => AssetCondition::Baik,
        'status' => AssetStatus::Aktif,
        'acquisition_cost' => 1000,
    ]);
    Asset::factory()->create([
        'name' => 'Proyektor',
        'brand' => 'Epson',
        'model' => 'X06',
        'location_id' => $location->id,
        'category_id' => $category->id,
        'status' => AssetStatus::Dipinjam,
        'acquisition_cost' => 500,
    ]);

    $response = $this->actingAs($user)->get(route('assets.index'));

    $response->assertOk()->assertInertia(fn ($assert) => $assert
        ->component('sarpras/assets/index')
        ->has('groups', 1)
        ->where('groups.0.name', 'Proyektor')
        ->where('groups.0.location', 'Lab A')
        ->where('groups.0.jumlah', 3)
        ->where('groups.0.jumlah_aktif', 2)
        ->where('groups.0.jumlah_dipinjam', 1)
    );
});

test('assets index can be filtered by location', function () {
    $user = sarprasUser(['asset.view']);
    $a = Location::factory()->create(['name' => 'A']);
    $b = Location::factory()->create(['name' => 'B']);
    Asset::factory()->create(['name' => 'Kursi', 'location_id' => $a->id]);
    Asset::factory()->create(['name' => 'Meja', 'location_id' => $b->id]);

    $response = $this->actingAs($user)->get(route('assets.index', ['location' => $a->id]));

    $response->assertOk()->assertInertia(fn ($assert) => $assert
        ->component('sarpras/assets/index')
        ->has('groups', 1)
        ->where('groups.0.location', 'A')
    );
});

test('assets index can be searched by name brand or model', function () {
    $user = sarprasUser(['asset.view']);
    Asset::factory()->create(['name' => 'Proyektor', 'brand' => 'Epson', 'model' => 'X06']);
    Asset::factory()->create(['name' => 'Laptop', 'brand' => 'Lenovo', 'model' => 'T14']);

    $response = $this->actingAs($user)->get(route('assets.index', ['search' => 'Epson']));

    $response->assertOk()->assertInertia(fn ($assert) => $assert
        ->component('sarpras/assets/index')
        ->has('groups', 1)
        ->where('groups.0.name', 'Proyektor')
    );
});

test('asset can be created with category and location', function () {
    $user = sarprasUser(['asset.create']);
    $category = Category::factory()->create();
    $location = Location::factory()->create();

    $this->actingAs($user)->post(route('assets.store'), [
        'inventory_code' => 'INV-00001',
        'name' => 'Proyektor Epson EB-X06',
        'category_id' => $category->id,
        'location_id' => $location->id,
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
        'location_id' => $location->id,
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

test('archived and disposed assets are hidden from the index aggregation', function () {
    $user = sarprasUser(['asset.view']);
    $softDeleted = Asset::factory()->create();
    $softDeleted->delete();
    Asset::factory()->create(['status' => AssetStatus::Dihapus]);

    $response = $this->actingAs($user)->get(route('assets.index'));

    $response->assertOk()->assertInertia(fn ($assert) => $assert
        ->component('sarpras/assets/index')
        ->has('groups', 0)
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

test('group items returns assets for the same identity', function () {
    $user = sarprasUser(['asset.view']);
    $location = Location::factory()->create();
    $category = Category::factory()->create();
    Asset::factory()->count(2)->create([
        'name' => 'Proyektor',
        'brand' => 'Epson',
        'model' => 'X06',
        'location_id' => $location->id,
        'category_id' => $category->id,
    ]);
    Asset::factory()->create(['name' => 'Lain', 'location_id' => $location->id]);

    $response = $this->actingAs($user)->getJson(route('assets.group-items', [
        'name' => 'Proyektor',
        'location_id' => $location->id,
        'category_id' => $category->id,
        'brand' => 'Epson',
        'model' => 'X06',
    ]));

    $response->assertOk()->assertJsonCount(2, 'items');
});

test('suggestions returns grouped templates across locations', function () {
    $user = sarprasUser(['asset.view']);
    $category = Category::factory()->create();
    Asset::factory()->create([
        'name' => 'Proyektor Epson',
        'brand' => 'Epson',
        'model' => 'X06',
        'category_id' => $category->id,
        'location_id' => Location::factory()->create()->id,
    ]);
    Asset::factory()->create([
        'name' => 'Proyektor Epson',
        'brand' => 'Epson',
        'model' => 'X06',
        'category_id' => $category->id,
        'location_id' => Location::factory()->create()->id,
    ]);

    $response = $this->actingAs($user)->getJson(route('assets.suggestions', ['q' => 'Proy']));

    $response->assertOk()->assertJsonCount(1, 'suggestions')->assertJsonPath('suggestions.0.name', 'Proyektor Epson');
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
