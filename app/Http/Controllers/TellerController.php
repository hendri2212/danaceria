<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use App\Support\TellerValidation;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TellerController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'view' => ['nullable', Rule::in(['dashboard', 'transaksi', 'riwayat', 'customers'])],
            'action' => ['nullable', Rule::in(['in', 'out', 'transfer'])],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'customer')],
            'type' => ['nullable', Rule::in(['in', 'out'])],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => array_merge(['nullable', 'date_format:Y-m-d'], $request->filled('from') ? ['after_or_equal:from'] : []),
            'edit' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'customer')],
        ], TellerValidation::MESSAGES, TellerValidation::ATTRIBUTES);
        $filters = array_merge(['view' => 'dashboard', 'action' => 'in', 'user_id' => '', 'type' => '', 'q' => '', 'from' => '', 'to' => '', 'edit' => ''], array_filter($filters, fn ($value) => $value !== null));
        $filters['q'] = trim($filters['q']);
        $activeView = $filters['view'];
        $action = $filters['action'];

        $timezone = $request->attributes->get('browser_timezone', 'UTC');
        $localNow = now($timezone);
        $base = Transaction::whereHas('user', fn ($query) => $query->where('role', 'customer'));
        $totals = (clone $base)->selectRaw("COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE -amount END), 0) as balance")->first();
        $today = (clone $base)->whereBetween(DB::raw('COALESCE(transacted_at, created_at)'), [$localNow->copy()->startOfDay()->utc(), $localNow->copy()->endOfDay()->utc()])
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END), 0) as total_in")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END), 0) as total_out")
            ->selectRaw('COUNT(*) as count')->first();
        $metrics = ['balance' => (int) $totals->balance, 'todayIn' => (int) $today->total_in, 'todayOut' => (int) $today->total_out, 'todayCount' => (int) $today->count, 'customers' => User::where('role', 'customer')->count()];

        $transactions = (clone $base)->with('user:id,name,email')
            ->when($activeView === 'riwayat', function ($query) use ($filters, $timezone) {
                $query->when($filters['user_id'], fn ($q, $id) => $q->where('user_id', $id))
                    ->when($filters['type'], fn ($q, $type) => $q->where('type', $type))
                    ->when($filters['q'] !== '', function ($q) use ($filters) {
                        $q->where(function ($search) use ($filters) {
                            $term = '%'.$filters['q'].'%';
                            $search->where('title', 'like', $term)->orWhere('description', 'like', $term)
                                ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $term)->orWhere('email', 'like', $term));
                        });
                    })
                    ->when($filters['from'], fn ($q, $from) => $q->whereRaw('COALESCE(transacted_at, created_at) >= ?', [Carbon::parse($from, $timezone)->startOfDay()->utc()->toDateTimeString()]))
                    ->when($filters['to'], fn ($q, $to) => $q->whereRaw('COALESCE(transacted_at, created_at) <= ?', [Carbon::parse($to, $timezone)->endOfDay()->utc()->toDateTimeString()]));
            })
            ->orderByRaw('COALESCE(transacted_at, created_at) DESC')->orderByDesc('id')
            ->paginate($activeView === 'dashboard' ? 5 : 12)->withQueryString();

        $customerQuery = User::select(['id', 'name', 'email'])->where('role', 'customer')
            ->withSum(['transactions as total_in' => fn ($q) => $q->where('type', 'in')], 'amount')
            ->withSum(['transactions as total_out' => fn ($q) => $q->where('type', 'out')], 'amount');
        $customerOptions = (clone $customerQuery)->orderBy('name')->get();
        $customers = (clone $customerQuery)
            ->when($activeView === 'customers' && $filters['q'] !== '', fn ($q) => $q->where(fn ($search) => $search->where('name', 'like', '%'.$filters['q'].'%')->orWhere('email', 'like', '%'.$filters['q'].'%')))
            ->orderBy('name')->paginate(12, ['*'], 'customers_page')->withQueryString();
        $editingCustomer = $activeView === 'customers' && $filters['edit'] ? User::where('role', 'customer')->findOrFail($filters['edit']) : null;

        return view('teller', compact('activeView', 'action', 'filters', 'metrics', 'transactions', 'customers', 'customerOptions', 'editingCustomer'));
    }
}
