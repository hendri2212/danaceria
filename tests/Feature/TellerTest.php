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
