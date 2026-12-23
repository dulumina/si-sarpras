<?php

use App\Models\Asset;
use App\Models\Unit;
use App\Models\User;

test('guests are redirected to login when visiting units', function () {
    $this->get(route('units.index'))->assertRedirect(route('login'));
});

test('users without permission cannot view units', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('units.index'))->assertForbidden();
});

test('units index can be rendered', function () {
    $user = sarprasUser(['unit.view']);
    Unit::factory()->count(2)->create();

    $response = $this->actingAs($user)->get(route('units.index'));

    $response->assertOk()->assertInertia(fn ($assert) => $assert
        ->component('sarpras/units/index')
        ->has('units', 2)
    );
});

test('unit can be created', function () {
    $user = sarprasUser(['unit.create']);

    $this->actingAs($user)->post(route('units.store'), [
        'name' => 'LAB. KIMIA',
        'description' => 'Laboratorium Kimia',
    ]);

    $this->assertDatabaseHas('units', [
        'name' => 'LAB. KIMIA',
        'is_active' => true,
    ]);
});

test('unit in use is deactivated instead of deleted', function () {
    $user = sarprasUser(['unit.delete']);
    $unit = Unit::factory()->create();
    Asset::factory()->create(['unit_id' => $unit->id]);

    $this->actingAs($user)->delete(route('units.destroy', $unit));

    $this->assertDatabaseHas('units', [
        'id' => $unit->id,
        'is_active' => false,
    ]);
});
