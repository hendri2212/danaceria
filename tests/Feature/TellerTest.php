<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TellerTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'customer'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function deposit(User $customer, int $amount = 500000): void
    {
        Transaction::create(['user_id' => $customer->id, 'type' => 'in', 'amount' => $amount, 'title' => 'Saldo awal', 'transacted_at' => now()->subDay()]);
    }

    private function payload(array $data = []): array
    {
        return array_merge(['request_token' => (string) Str::uuid(), 'amount' => 100000], $data);
    }

    public function test_teller_pages_and_all_write_endpoints_are_admin_only(): void
    {
        $customer = $this->user();
        $this->get('/teller')->assertRedirect(route('login'));
        foreach (['customer', 'teller'] as $role) {
            $this->actingAs($this->user($role));
            $this->get('/teller')->assertForbidden();
            $this->get('/customer')->assertForbidden();
            $this->post('/transactions', [])->assertForbidden();
            $this->post('/transactions/transfer', [])->assertForbidden();
            $this->post('/teller/customers', [])->assertForbidden();
            $this->put('/teller/customers/'.$customer->id, [])->assertForbidden();
            $this->get('/?view=akun')->assertDontSee('href="'.route('teller').'"', false);
        }
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_admin_pages_render_with_empty_data(): void
    {
        $this->actingAs($this->user('admin'));
        foreach (['dashboard', 'transaksi', 'riwayat', 'customers'] as $view) {
            $this->get('/teller?view='.$view)->assertOk();
        }
        $this->get('/customer')->assertRedirect(route('teller', ['view' => 'customers']));
    }

    public function test_deposit_withdrawal_and_repeat_submission(): void
    {
        $customer = $this->user();
        $this->actingAs($this->user('admin'));
        $deposit = $this->payload(['user_id' => $customer->id, 'type' => 'in', 'amount' => 300000]);
        $this->post('/transactions', $deposit)->assertRedirect(route('teller', ['view' => 'riwayat']));
        $this->assertDatabaseHas('transactions', ['user_id' => $customer->id, 'type' => 'in', 'amount' => 300000, 'title' => 'Setoran tunai']);
        $this->post('/transactions', $deposit)->assertRedirect();
        $this->assertDatabaseCount('transactions', 1);
        $this->post('/transactions', array_merge($deposit, ['amount' => 100]))->assertSessionHasErrors('request_token');
        $this->post('/transactions', $this->payload(['user_id' => $customer->id, 'type' => 'out', 'amount' => 300000]))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('transactions', 2);
    }

    public function test_insufficient_balance_rejects_withdrawal_and_transfer_without_writes(): void
    {
        $from = $this->user();
        $to = $this->user();
        $this->deposit($from, 50000);
        $this->actingAs($this->user('admin'));
        $this->post('/transactions', $this->payload(['user_id' => $from->id, 'type' => 'out']))->assertSessionHasErrors('amount');
        $this->post('/transactions/transfer', $this->payload(['from_user_id' => $from->id, 'to_user_id' => $to->id]))->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_transfer_records_both_sides_and_preserves_total_balance(): void
    {
        $from = $this->user();
        $to = $this->user();
        $this->deposit($from);
        $this->actingAs($this->user('admin'));
        $payload = $this->payload(['from_user_id' => $from->id, 'to_user_id' => $to->id]);
        $this->post('/transactions/transfer', $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('transactions', ['user_id' => $from->id, 'type' => 'out', 'amount' => 100000]);
        $this->assertDatabaseHas('transactions', ['user_id' => $to->id, 'type' => 'in', 'amount' => 100000]);
        $this->post('/transactions/transfer', $payload)->assertRedirect();
        $this->assertDatabaseCount('transactions', 3);
        $this->get('/teller')->assertViewHas('metrics', fn ($metrics) => $metrics['balance'] === 500000);
    }

    public function test_transfer_rolls_back_if_second_record_fails(): void
    {
        $from = $this->user();
        $to = $this->user();
        $this->deposit($from);
        Transaction::creating(function ($transaction) use ($to) {
            if ($transaction->user_id === $to->id) {
                throw new \RuntimeException('Simulated second record failure');
            }
        });
        try {
            $this->actingAs($this->user('admin'))->post('/transactions/transfer', $this->payload(['from_user_id' => $from->id, 'to_user_id' => $to->id]))->assertStatus(500);
            $this->assertDatabaseCount('transactions', 1);
        } finally {
            Transaction::flushEventListeners();
        }
    }

    public function test_invalid_amounts_dates_and_customer_roles_are_rejected(): void
    {
        $customer = $this->user();
        $admin = $this->user('admin');
        $this->actingAs($admin);
        foreach ([0, -1, 1.5, 1000000000001] as $amount) {
            $this->post('/transactions', $this->payload(['user_id' => $customer->id, 'type' => 'in', 'amount' => $amount]))->assertSessionHasErrors('amount');
        }
        $this->post('/transactions', $this->payload(['user_id' => $admin->id, 'type' => 'in']))->assertSessionHasErrors('user_id');
        $this->post('/transactions', $this->payload(['user_id' => $customer->id, 'type' => 'in', 'transacted_at' => now()->addDay()->toDateTimeString()]))->assertSessionHasErrors('transacted_at');
        $this->post('/transactions/transfer', $this->payload(['from_user_id' => $customer->id, 'to_user_id' => $customer->id]))->assertSessionHasErrors('to_user_id');
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_local_backdated_transactions_are_stored_in_utc_and_future_times_are_rejected(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-10-14 08:00:00', 'UTC'));
        $customer = $this->user();
        $recipient = $this->user();
        $this->actingAs($this->user('admin'));
        $this->post('/transactions', $this->payload([
            'user_id' => $customer->id, 'type' => 'in',
            'transacted_at' => '2026-10-14T10:00', 'timezone' => 'Asia/Makassar',
        ]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('transactions', ['user_id' => $customer->id, 'transacted_at' => '2026-10-14 02:00:00', 'created_at' => '2026-10-14 08:00:00']);
        $this->post('/transactions/transfer', $this->payload([
            'from_user_id' => $customer->id, 'to_user_id' => $recipient->id,
            'transacted_at' => '2026-10-14T09:00', 'timezone' => 'Asia/Jakarta',
        ]))->assertSessionHasNoErrors();
        $this->assertSame(3, Transaction::where('transacted_at', '2026-10-14 02:00:00')->count());
        $future = $this->payload(['user_id' => $customer->id, 'type' => 'in', 'transacted_at' => '2026-10-14T17:00', 'timezone' => 'Asia/Makassar']);
        $this->post('/transactions', $future)->assertSessionHasErrors('transacted_at')->assertSessionHasInput('transacted_at', '2026-10-14T17:00');
        $this->post('/transactions', array_merge($future, ['timezone' => 'Invalid/Zone']))->assertSessionHasErrors('timezone');
        $this->assertDatabaseCount('transactions', 3);
    }

    public function test_admin_filters_and_daily_totals_use_browser_timezone(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-10-14 02:00:00', 'UTC'));
        $customer = $this->user();
        Transaction::create(['user_id' => $customer->id, 'type' => 'in', 'amount' => 100000, 'transacted_at' => '2026-10-13 16:30:00']);
        $this->actingAs($this->user('admin'))->withUnencryptedCookie('browser_timezone', 'Asia/Makassar');
        $this->get('/teller?view=riwayat&from=2026-10-14&to=2026-10-14')
            ->assertOk()->assertViewHas('transactions', fn ($rows) => $rows->total() === 1)
            ->assertViewHas('metrics', fn ($metrics) => $metrics['todayIn'] === 100000)
            ->assertSee('00:30 WITA')->assertSee('2026-10-13T16:30:00+00:00');
        $this->withUnencryptedCookie('browser_timezone', 'Asia/Jakarta');
        $this->get('/teller?view=riwayat&from=2026-10-14&to=2026-10-14')
            ->assertViewHas('transactions', fn ($rows) => $rows->total() === 0)
            ->assertViewHas('metrics', fn ($metrics) => $metrics['todayIn'] === 0);
    }

    public function test_admin_can_correct_transaction_time_without_changing_financial_data(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-10-14 08:00:00', 'UTC'));
        $customer = $this->user();
        $this->deposit($customer);
        $record = $customer->transactions()->firstOrFail();
        $original = $record->only(['user_id', 'type', 'amount', 'title', 'description', 'created_at']);
        $history = '/teller?view=riwayat&user_id='.$customer->id;
        $this->actingAs($this->user('admin'))->withUnencryptedCookie('browser_timezone', 'Asia/Makassar');
        $this->get($history)->assertOk()->assertSee('Edit tanggal & jam', false)
            ->assertSee(route('transactions.update-time', $record->id), false);
        $this->from($history)->patch('/transactions/'.$record->id.'/time', [
            'transacted_at' => '2026-10-14T10:00', 'timezone' => 'Asia/Makassar',
            'amount' => 1, 'user_id' => $this->user()->id, 'type' => 'out',
        ])->assertRedirect($history)->assertSessionHasNoErrors();
        $this->assertSame('2026-10-14 02:00:00', $record->fresh()->transacted_at->format('Y-m-d H:i:s'));
        $this->assertEquals($original, $record->fresh()->only(array_keys($original)));
        $this->assertDatabaseCount('transactions', 1);
        $this->withUnencryptedCookie('browser_timezone', 'Asia/Jakarta');
        $this->get($history)->assertSee('09:00 WIB')->assertSee('value="2026-10-14T09:00"', false);
        $this->actingAs($customer)->get('/?view=mutasi')->assertSee('09:00 WIB');
    }

    public function test_time_edits_require_admin_and_reject_invalid_values_without_writes(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-10-14 08:00:00', 'UTC'));
        $customer = $this->user();
        $this->deposit($customer);
        $record = $customer->transactions()->firstOrFail();
        $original = $record->transacted_at->toDateTimeString();
        $url = '/transactions/'.$record->id.'/time';
        $valid = ['transacted_at' => '2026-10-14T10:00', 'timezone' => 'Asia/Makassar'];
        $this->patch($url, $valid)->assertRedirect(route('login'));
        foreach (['customer', 'teller'] as $role) {
            $this->actingAs($this->user($role))->patch($url, $valid)->assertForbidden();
        }
        $this->actingAs($this->user('admin'));
        foreach (['', 'invalid', '2026-10-14T17:00'] as $date) {
            $this->from('/teller?view=riwayat')->patch($url, array_merge($valid, [
                'transacted_at' => $date, 'editing_transaction' => $record->id,
            ]))->assertSessionHasErrors('transacted_at');
        }
        $this->get('/teller?view=riwayat')->assertOk()->assertSee('value="2026-10-14T17:00"', false);
        $this->patch($url, array_merge($valid, ['timezone' => 'Invalid/Zone']))->assertSessionHasErrors('timezone');
        $this->patch($url, ['transacted_at' => $valid['transacted_at']])->assertSessionHasErrors('timezone');
        $this->patch('/transactions/999999/time', $valid)->assertNotFound();
        $nonCustomer = Transaction::create(['user_id' => $this->user('admin')->id, 'type' => 'in', 'amount' => 100, 'transacted_at' => now()]);
        $this->patch('/transactions/'.$nonCustomer->id.'/time', $valid)->assertNotFound();
        $this->assertSame($original, $record->fresh()->transacted_at->toDateTimeString());
    }

    public function test_type_correction_updates_balance_and_default_title_without_changing_other_fields(): void
    {
        $customer = $this->user();
        $this->deposit($customer, 100000);
        $record = Transaction::create(['user_id' => $customer->id, 'type' => 'in', 'amount' => 100000, 'title' => 'Setoran tunai', 'description' => 'Koreksi', 'transacted_at' => now()->subDay()]);
        $original = $record->only(['user_id', 'amount', 'description', 'transacted_at', 'created_at']);
        $history = '/teller?view=riwayat&user_id='.$customer->id;
        $url = '/transactions/'.$record->id.'/type';
        $this->actingAs($this->user('admin'));
        $this->get($history)->assertOk()->assertSee('Edit jenis transaksi');
        $this->from($history)->patch($url, ['type' => 'out', 'amount' => 1, 'user_id' => $this->user()->id])->assertRedirect($history)->assertSessionHasNoErrors();
        $this->assertSame('out', $record->fresh()->type);
        $this->assertSame('Penarikan tunai', $record->fresh()->title);
        $this->assertEquals($original, $record->fresh()->only(array_keys($original)));
        $this->get('/teller')->assertViewHas('metrics', fn ($metrics) => $metrics['balance'] === 0);
        // A repeated save must not deduct funds twice.
        $this->patch($url, ['type' => 'out'])->assertSessionHasNoErrors();
        $this->actingAs($customer)->get('/')->assertViewHas('balance', 0);
        $this->actingAs($this->user('admin'))->patch($url, ['type' => 'in'])->assertSessionHasNoErrors();
        $this->assertSame('Setoran tunai', $record->fresh()->title);
        $this->get('/teller')->assertViewHas('metrics', fn ($metrics) => $metrics['balance'] === 200000);
        $record->update(['title' => 'Catatan khusus']);
        $this->patch($url, ['type' => 'out'])->assertSessionHasNoErrors();
        $this->assertSame('Catatan khusus', $record->fresh()->title);
        $this->assertDatabaseCount('transactions', 2);
    }

    public function test_type_correction_rejects_negative_balance_invalid_input_and_unauthorized_access(): void
    {
        $customer = $this->user();
        $this->deposit($customer, 100000);
        $record = $customer->transactions()->firstOrFail();
        $url = '/transactions/'.$record->id.'/type';
        $this->patch($url, ['type' => 'out'])->assertRedirect(route('login'));
        foreach (['customer', 'teller'] as $role) {
            $this->actingAs($this->user($role))->patch($url, ['type' => 'out'])->assertForbidden();
        }
        $this->actingAs($this->user('admin'));
        $this->from('/teller?view=riwayat')->patch($url, ['type' => 'out', 'editing_type_transaction' => $record->id])->assertSessionHasErrors('type');
        $this->get('/teller?view=riwayat')->assertOk()->assertSee('Saldo tidak mencukupi.');
        foreach (['', 'invalid'] as $type) {
            $this->patch($url, ['type' => $type])->assertSessionHasErrors('type');
        }
        $this->patch('/transactions/999999/type', ['type' => 'out'])->assertNotFound();
        $nonCustomer = Transaction::create(['user_id' => $this->user('admin')->id, 'type' => 'in', 'amount' => 100, 'transacted_at' => now()]);
        $this->patch('/transactions/'.$nonCustomer->id.'/type', ['type' => 'out'])->assertNotFound();
        $this->assertSame('in', $record->fresh()->type);
        $this->assertSame('Saldo awal', $record->fresh()->title);
    }

    public function test_transfer_types_cannot_be_changed_individually(): void
    {
        $from = $this->user();
        $to = $this->user();
        $this->deposit($from);
        $this->actingAs($this->user('admin'));
        $this->post('/transactions/transfer', $this->payload(['from_user_id' => $from->id, 'to_user_id' => $to->id]))->assertSessionHasNoErrors();
        $records = Transaction::where('title', 'like', 'Transfer %')->get();
        $this->assertCount(2, $records);
        foreach ($records as $record) {
            $this->patch('/transactions/'.$record->id.'/type', ['type' => $record->type === 'in' ? 'out' : 'in'])->assertSessionHasErrors('type');
            $this->assertSame($record->type, $record->fresh()->type);
            $this->get('/teller?view=riwayat')->assertDontSee(route('transactions.update-type', $record->id), false);
        }
        $this->assertDatabaseCount('transactions', 3);
    }

    public function test_history_filters_and_pagination(): void
    {
        $customer = $this->user();
        $other = $this->user();
        $this->deposit($other);
        for ($i = 0; $i < 14; $i++) {
            $this->deposit($customer);
        }
        $this->actingAs($this->user('admin'));
        $query = http_build_query(['view' => 'riwayat', 'user_id' => $customer->id, 'q' => 'Saldo awal', 'type' => 'in', 'from' => now()->subDay()->toDateString(), 'to' => now()->toDateString(), 'page' => 2]);
        $this->get('/teller?'.$query)->assertOk()->assertViewHas('transactions', fn ($rows) => $rows->total() === 14 && $rows->count() === 2 && str_contains($rows->previousPageUrl(), 'user_id='.$customer->id));
        $this->get('/teller?view=riwayat&to='.now()->toDateString())->assertOk();
        $this->get('/teller?view=riwayat&type=out')->assertViewHas('transactions', fn ($rows) => $rows->total() === 0);
    }

    public function test_admin_can_create_and_update_customer_without_changing_role_or_balance(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin);
        $this->post('/teller/customers', ['name' => 'Nadia Putri', 'email' => 'nadia@example.test', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'role' => 'admin'])->assertRedirect()->assertSessionHasNoErrors();
        $customer = User::where('email', 'nadia@example.test')->firstOrFail();
        $this->assertSame('customer', $customer->role);
        $this->assertTrue(\Hash::check('secret123', $customer->password));
        $this->deposit($customer, 75000);
        $this->put('/teller/customers/'.$customer->id, ['name' => 'Nadia Baru', 'email' => 'nadia.baru@example.test', 'role' => 'admin'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('customer', $customer->fresh()->role);
        $this->assertDatabaseHas('transactions', ['user_id' => $customer->id, 'amount' => 75000]);
        $this->put('/teller/customers/'.$admin->id, ['name' => 'Override', 'email' => 'override@example.test'])->assertNotFound();
        $this->get('/teller?view=customers&q=Nadia')->assertViewHas('customers', fn ($rows) => $rows->total() === 1);
    }

    public function test_customer_validation_and_admin_login_destination(): void
    {
        $admin = $this->user('admin');
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('teller'));
        $this->post('/teller/customers', ['name' => 'Duplicate', 'email' => $admin->email, 'password' => 'short', 'password_confirmation' => 'different'])->assertSessionHasErrors(['email', 'password']);
    }
}
