<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function customer(string $name = 'Nadia Putri'): User
    {
        return User::factory()->create(['name' => $name, 'role' => 'customer']);
    }

    private function transaction(User $user, string $type, int $amount, string $title, ?string $description = null): void
    {
        Transaction::create([
            'user_id' => $user->id,
            'type' => $type,
            'amount' => $amount,
            'title' => $title,
            'description' => $description,
            'transacted_at' => now(),
        ]);
    }

    public function test_dashboard_totals_and_history_belong_to_the_authenticated_customer(): void
    {
        $customer = $this->customer();
        $other = $this->customer('Other Customer');
        $this->transaction($customer, 'in', 500000, 'Setoran pertama');
        $this->transaction($customer, 'out', 75000, 'Penarikan tunai');
        $this->transaction($other, 'in', 9000000, 'Transaksi rahasia');

        $this->actingAs($customer)->get('/')->assertOk()
            ->assertViewHas('balance', 425000)
            ->assertViewHas('totalIn', 500000)
            ->assertViewHas('totalOut', 75000)
            ->assertSee('Setoran pertama')
            ->assertDontSee('Transaksi rahasia')
            ->assertDontSee('href="' . route('teller') . '"', false);
    }

    public function test_history_search_and_type_filter_keep_summaries_unfiltered(): void
    {
        $customer = $this->customer();
        $other = $this->customer();
        $this->transaction($customer, 'in', 300000, 'Setoran bulanan', 'Dana pendidikan');
        $this->transaction($customer, 'out', 50000, 'Penarikan pendidikan');
        $this->transaction($other, 'in', 100000, 'Pendidikan orang lain');

        $this->actingAs($customer)->get('/?view=mutasi&type=in&q=pendidikan')->assertOk()
            ->assertViewHas('balance', 250000)
            ->assertViewHas('transactions', fn ($rows) => $rows->total() === 1)
            ->assertSee('Setoran bulanan')
            ->assertDontSee('Penarikan pendidikan')
            ->assertDontSee('Pendidikan orang lain');
    }

    public function test_customer_views_handle_empty_data_and_account_access(): void
    {
        $customer = $this->customer();
        foreach (['beranda', 'mutasi', 'ringkasan', 'akun'] as $view) {
            $this->actingAs($customer)->get('/?view=' . $view)->assertOk();
        }
        $this->get('/?view=mutasi&q=missing')->assertSee('Transaksi tidak ditemukan');
        $this->get('/teller')->assertForbidden();
        $this->get('/customer')->assertForbidden();
    }

    public function test_history_pagination_preserves_filters(): void
    {
        $customer = $this->customer();
        for ($i = 0; $i < 12; $i++) {
            $this->transaction($customer, 'in', 10000, 'Setoran rutin ' . $i);
        }
        $this->actingAs($customer)->get('/?view=mutasi&type=in&q=rutin&page=2')->assertOk()
            ->assertViewHas('transactions', fn ($rows) => $rows->count() === 2 && str_contains($rows->previousPageUrl(), 'q=rutin'));
    }

    public function test_customer_timezone_controls_history_daily_summary_and_chart(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-10-14 02:00:00', 'UTC'));
        $customer = $this->customer();
        Transaction::create(['user_id' => $customer->id, 'type' => 'in', 'amount' => 100000, 'transacted_at' => '2026-10-13 16:30:00']);
        $this->actingAs($customer)->withUnencryptedCookie('browser_timezone', 'Asia/Makassar');
        $this->get('/')->assertOk()->assertSee('00:30 WITA')
            ->assertViewHas('todayNet', 100000)
            ->assertViewHas('chart', fn ($chart) => $chart['daily']->last()['in'] === 100000);
        $this->withUnencryptedCookie('browser_timezone', 'Asia/Jakarta');
        $this->get('/')->assertOk()->assertSee('23:30 WIB')
            ->assertViewHas('todayNet', 0)
            ->assertViewHas('chart', fn ($chart) => $chart['daily']->last()['in'] === 0 && $chart['daily'][5]['in'] === 100000);
    }

    public function test_only_admin_can_reach_teller_from_account(): void
    {
        $staff = User::factory()->create(['role' => 'admin']);
        $this->actingAs($staff)->get('/?view=akun')->assertOk()->assertSee('href="' . route('teller') . '"', false);
        $this->get('/teller')->assertOk();
    }
}
