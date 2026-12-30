<?php

use App\Enums\AssetStatus;
use App\Enums\LoanStatus;
use App\Models\ApprovalFlow;
use App\Models\Asset;
use App\Models\LoanRequest;
use App\Models\MaintenanceReport;
use App\Models\Unit;
use App\Notifications\Sarpras\LoanApproved;
use App\Notifications\Sarpras\LoanCancelled;
use App\Notifications\Sarpras\LoanHandedOver;
use App\Notifications\Sarpras\LoanRejected;
use App\Notifications\Sarpras\LoanStepApproved;
use App\Notifications\Sarpras\LoanSubmitted;
use App\Services\MaintenanceService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

function notificationFlow(array $steps): ApprovalFlow
{
    return ApprovalFlow::updateOrCreate(
        ['module' => 'loan', 'unit_scope' => 'regular'],
        ['name' => 'Alur Persetujuan Peminjaman', 'steps' => $steps, 'is_active' => true],
    );
}

test('email notification is opt-in', function () {
    Notification::fake();
    config(['sarpras.notify_email' => false]);

    $steps = [['role' => 'admin', 'title' => 'Verifikasi Admin']];
    notificationFlow($steps);
    $approver = roleUser('admin', ['loan.approve']);
    $borrower = sarprasUser(['loan.create']);
    $asset = Asset::factory()->create();

    $this->actingAs($borrower)->post(route('loans.store'), [
        'purpose' => 'Rapat koordinasi',
        'borrowed_at' => '2026-12-01 08:00',
        'due_at' => '2026-12-03 08:00',
        'asset_ids' => [$asset->id],
    ])->assertRedirect();

    Notification::assertSentTo($approver, LoanSubmitted::class, fn (LoanSubmitted $n) => $n->via($approver) === ['database']);
});

test('email notification is sent when enabled', function () {
    Notification::fake();
    config(['sarpras.notify_email' => true]);

    $steps = [['role' => 'admin', 'title' => 'Verifikasi Admin']];
    notificationFlow($steps);
    $approver = roleUser('admin', ['loan.approve']);
    $borrower = sarprasUser(['loan.create']);
    $asset = Asset::factory()->create();

    $this->actingAs($borrower)->post(route('loans.store'), [
        'purpose' => 'Rapat koordinasi',
        'borrowed_at' => '2026-12-01 08:00',
        'due_at' => '2026-12-03 08:00',
        'asset_ids' => [$asset->id],
    ])->assertRedirect();

    Notification::assertSentTo($approver, LoanSubmitted::class, fn (LoanSubmitted $n) => in_array('mail', $n->via($approver), true));
});

test('submitting a loan notifies the first approver', function () {
    Notification::fake();

    $steps = [['role' => 'admin', 'title' => 'Verifikasi Admin']];
    notificationFlow($steps);
    $approver = roleUser('admin', ['loan.approve']);
    $borrower = sarprasUser(['loan.create']);
    $asset = Asset::factory()->create();

    $this->actingAs($borrower)->post(route('loans.store'), [
        'purpose' => 'Rapat koordinasi',
        'borrowed_at' => '2026-12-01 08:00',
        'due_at' => '2026-12-03 08:00',
        'asset_ids' => [$asset->id],
    ])->assertRedirect();

    Notification::assertSentTo(
        $approver,
        LoanSubmitted::class,
        fn (LoanSubmitted $notification) => $notification->toArray($approver)['type'] === 'loan-submitted',
    );
});

test('approving a step notifies the next approver', function () {
    Notification::fake();

    $steps = [
        ['role' => 'admin', 'title' => 'Verifikasi Admin'],
        ['role' => 'pimpinan', 'title' => 'Persetujuan Pimpinan'],
    ];
    notificationFlow($steps);
    $nextApprover = roleUser('pimpinan', ['loan.approve']);
    $loan = LoanRequest::factory()->create(['approval_steps' => $steps]);

    $this->actingAs(roleUser('admin', ['loan.approve']))
        ->post(route('loans.approve', $loan));

    Notification::assertSentTo($nextApprover, LoanStepApproved::class);
});

test('the final approval notifies the borrower', function () {
    Notification::fake();

    $steps = [['role' => 'admin', 'title' => 'Verifikasi Admin']];
    notificationFlow($steps);
    $loan = LoanRequest::factory()->create(['approval_steps' => $steps]);

    $this->actingAs(roleUser('admin', ['loan.approve']))
        ->post(route('loans.approve', $loan));

    Notification::assertSentTo($loan->user, LoanApproved::class);
});

test('rejecting a loan notifies the borrower', function () {
    Notification::fake();

    $steps = [['role' => 'admin', 'title' => 'Verifikasi Admin']];
    notificationFlow($steps);
    $loan = LoanRequest::factory()->create(['approval_steps' => $steps]);

    $this->actingAs(roleUser('admin', ['loan.approve']))
        ->post(route('loans.reject', $loan), ['note' => 'Tidak tersedia']);

    Notification::assertSentTo($loan->user, LoanRejected::class);
});

test('handing over a loan notifies the borrower', function () {
    Notification::fake();

    $loan = LoanRequest::factory()->create(['status' => LoanStatus::Approved]);
    $asset = Asset::factory()->create();
    $item = $loan->items()->create(['asset_id' => $asset->id]);

    $this->actingAs(sarprasUser(['loan.approve']))
        ->post(route('loans.handover', $loan), ['conditions' => [$item->id => 'baik']]);

    Notification::assertSentTo($loan->user, LoanHandedOver::class);
});

test('returning an asset with an open report keeps it under repair', function () {
    $loan = LoanRequest::factory()->create(['status' => LoanStatus::Active]);
    $asset = Asset::factory()->create(['status' => AssetStatus::Dipinjam]);
    $loan->items()->create(['asset_id' => $asset->id]);
    MaintenanceReport::factory()->create(['asset_id' => $asset->id]);

    $this->actingAs(sarprasUser(['loan.approve']))
        ->post(route('loans.return', $loan));

    expect($asset->fresh()->status)->toBe(AssetStatus::DalamPerbaikan);
});

test('the maintenance service can resynchronise an asset with no open reports', function () {
    $asset = Asset::factory()->create(['status' => AssetStatus::DalamPerbaikan]);

    app(MaintenanceService::class)->syncAssetStatus($asset);

    expect($asset->fresh()->status)->toBe(AssetStatus::Aktif);
});

test('cancelling a loan notifies the current approver', function () {
    Notification::fake();

    $steps = [['role' => 'admin', 'title' => 'Verifikasi Admin']];
    notificationFlow($steps);
    $approver = roleUser('admin', ['loan.approve']);
    $borrower = sarprasUser(['loan.create']);
    $loan = LoanRequest::factory()->create([
        'user_id' => $borrower->id,
        'status' => LoanStatus::Pending,
        'approval_steps' => $steps,
    ]);

    $this->actingAs($borrower)->post(route('loans.cancel', $loan));

    Notification::assertSentTo($approver, LoanCancelled::class);
});

test('kaprodi notifications are limited to the unit of the loaned assets', function () {
    Notification::fake();

    $steps = [['role' => 'kaprodi', 'title' => 'Persetujuan Kaprodi']];
    notificationFlow($steps);

    $ownUnit = Unit::factory()->create();
    $otherUnit = Unit::factory()->create();
    $ownKaprodi = roleUser('kaprodi', ['loan.approve']);
    $ownKaprodi->update(['unit_id' => $ownUnit->id]);
    $otherKaprodi = roleUser('kaprodi', ['loan.approve']);
    $otherKaprodi->update(['unit_id' => $otherUnit->id]);

    $borrower = sarprasUser(['loan.create']);
    $asset = Asset::factory()->create(['unit_id' => $ownUnit->id]);

    $this->actingAs($borrower)->post(route('loans.store'), [
        'purpose' => 'Peminjaman prodi',
        'borrowed_at' => '2026-12-01 08:00',
        'due_at' => '2026-12-03 08:00',
        'asset_ids' => [$asset->id],
    ])->assertRedirect();

    Notification::assertSentTo($ownKaprodi, LoanSubmitted::class);
    Notification::assertNotSentTo($otherKaprodi, LoanSubmitted::class);
});

test('regular loan flow notifies and can be approved by pegawai', function () {
    Notification::fake();
    $this->seed(RoleAndPermissionSeeder::class);

    $steps = [['role' => 'pegawai', 'title' => 'Verifikasi Petugas Unit']];
    notificationFlow($steps);
    $unit = Unit::factory()->create();
    $pegawai = roleUser('pegawai');
    $pegawai->update(['unit_id' => $unit->id]);
    $borrower = sarprasUser(['loan.create']);
    $asset = Asset::factory()->create(['unit_id' => $unit->id]);

    $this->actingAs($borrower)->post(route('loans.store'), [
        'purpose' => 'Peminjaman unit biasa',
        'borrowed_at' => '2026-12-01 08:00',
        'due_at' => '2026-12-03 08:00',
        'asset_ids' => [$asset->id],
    ])->assertRedirect();

    Notification::assertSentTo($pegawai, LoanSubmitted::class);

    $loan = LoanRequest::latest('id')->firstOrFail();

    $this->actingAs($pegawai)->post(route('loans.approve', $loan))
        ->assertRedirect(route('loans.show', $loan));

    expect($loan->fresh()->status)->toBe(LoanStatus::Approved);
});

test('a loan of a university unit asset notifies admin via database and email', function () {
    Notification::fake();
    config(['sarpras.notify_email' => true]);
    $this->seed(RoleAndPermissionSeeder::class);

    ApprovalFlow::updateOrCreate(
        ['module' => 'loan', 'unit_scope' => 'university'],
        [
            'name' => 'Alur Persetujuan Peminjaman - Unit Universitas',
            'steps' => [['role' => 'admin', 'title' => 'Verifikasi Admin IT']],
            'is_active' => true,
        ],
    );

    $admin = roleUser('admin', ['loan.approve']);
    $borrower = sarprasUser(['loan.create']);
    $asset = Asset::factory()->create([
        'unit_id' => Unit::factory()->create(['is_university_unit' => true])->id,
    ]);

    $this->actingAs($borrower)->post(route('loans.store'), [
        'purpose' => 'Peminjaman aset unit universitas',
        'borrowed_at' => '2026-12-01 08:00',
        'due_at' => '2026-12-03 08:00',
        'asset_ids' => [$asset->id],
    ])->assertRedirect();

    Notification::assertSentTo(
        $admin,
        LoanSubmitted::class,
        fn (LoanSubmitted $notification) => $notification->via($admin) === ['database', 'mail'],
    );
});

test('smtp transport can be built with the configured mail port', function () {
    expect(config('mail.mailers.smtp.port'))->toBeInt();

    $transport = app(MailManager::class)->createSymfonyTransport(config('mail.mailers.smtp'));

    expect($transport)->toBeInstanceOf(EsmtpTransport::class);
});

test('notification bell refreshes via partial auth reload', function () {
    $user = sarprasUser(['loan.view', 'loan.create']);
    $loan = LoanRequest::factory()->create(['user_id' => $user->id]);
    $user->notify(new LoanSubmitted($loan));

    $this->actingAs($user)
        ->get(route('dashboard'), [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => hash_file('xxh128', public_path('build/manifest.json')),
            'X-Inertia-Partial-Component' => 'dashboard',
            'X-Inertia-Partial-Data' => 'auth',
        ])
        ->assertOk()
        ->assertJsonPath('props.auth.user.unread_notifications_count', 1);
});

test('notification email uses the branded app name, STIFA logo and Indonesian greeting', function () {
    config(['app.name' => 'SARPAS STIFA']);
    $loan = LoanRequest::factory()->create();
    $notification = new LoanSubmitted($loan);
    $recipient = $loan->user;

    $mail = $notification->toMail($recipient);

    expect(str_contains($mail->subject, 'SARPAS STIFA: '))->toBeTrue();

    $html = $mail->render();
    expect(str_contains($html, '/Logo_STIFA_FIX-PNG.png'))->toBeTrue()
        ->and(str_contains($html, 'Salam hangat'))->toBeTrue()
        ->and(str_contains($html, 'SARPAS STIFA'))->toBeTrue()
        ->and(str_contains($html, 'laravel.com/img/notification-logo'))->toBeFalse();
});
