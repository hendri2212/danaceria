<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TransactionController;
use App\Models\Transaction;
use Illuminate\Support\Carbon;

Route::middleware('guest')->group(function () {
    Route::get('/login', function () {
        return view('auth.login');
    })->name('login');

    Route::post('/login', function (Request $request) {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route(Auth::user()->role === 'admin' ? 'teller' : 'home'));
        }

        return back()->withErrors([
            'email' => 'Email atau password tidak sesuai.',
        ])->onlyInput('email');
    })->name('login.process');
});

Route::middleware('auth')->group(function () {
    Route::middleware(\App\Http\Middleware\EnsureAdmin::class)->group(function () {
        Route::get('/teller', [\App\Http\Controllers\TellerController::class, 'index'])->name('teller');
        Route::get('/customer', fn () => redirect()->route('teller', ['view' => 'customers']))->name('customer');
        Route::post('/transactions', [TransactionController::class, 'store'])->block(10, 10)->name('transactions.store');
        Route::patch('/transactions/{transaction}/type', [TransactionController::class, 'updateType'])->whereNumber('transaction')->name('transactions.update-type');
        Route::patch('/transactions/{transaction}/time', [TransactionController::class, 'updateTime'])->whereNumber('transaction')->name('transactions.update-time');
        Route::post('/transactions/transfer', [TransactionController::class, 'transfer'])->block(10, 10)->name('transactions.transfer');
        Route::post('/teller/customers', [\App\Http\Controllers\TellerCustomerController::class, 'store'])->name('teller.customers.store');
        Route::put('/teller/customers/{customer}', [\App\Http\Controllers\TellerCustomerController::class, 'update'])->name('teller.customers.update');
    });

    Route::get('/', function (Request $request) {
        $validated = $request->validate([
            'view' => ['nullable', 'in:beranda,mutasi,ringkasan,akun'],
            'type' => ['nullable', 'in:in,out'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $activeView = $validated['view'] ?? 'beranda';
        $filters = [
            'type' => $activeView === 'mutasi' ? ($validated['type'] ?? '') : '',
            'q' => $activeView === 'mutasi' ? trim($validated['q'] ?? '') : '',
        ];

        $transactions = Transaction::where('user_id', Auth::id())
            ->when($filters['type'], fn ($query, $type) => $query->where('type', $type))
            ->when($filters['q'] !== '', function ($query) use ($filters) {
                $query->where(function ($search) use ($filters) {
                    $search->where('title', 'like', '%' . $filters['q'] . '%')
                        ->orWhere('description', 'like', '%' . $filters['q'] . '%');
                });
            })
            ->orderByDesc('transacted_at')
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        $timezone = $request->attributes->get('browser_timezone', 'UTC');
        $todayStart = now($timezone)->startOfDay()->utc();
        $todayEnd = now($timezone)->endOfDay()->utc();

        $summary = Transaction::where('user_id', Auth::id())
            ->selectRaw("SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END) as total_in")
            ->selectRaw("SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END) as total_out")
            ->selectRaw("MAX(COALESCE(transacted_at, created_at)) as last_time")
            ->first();

        $todaySummary = Transaction::where('user_id', Auth::id())
            ->where(function ($query) use ($todayStart, $todayEnd) {
                $query->whereBetween('transacted_at', [$todayStart, $todayEnd])
                    ->orWhere(function ($sub) use ($todayStart, $todayEnd) {
                        $sub->whereNull('transacted_at')
                            ->whereBetween('created_at', [$todayStart, $todayEnd]);
                    });
            })
            ->selectRaw("SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END) as total_in")
            ->selectRaw("SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END) as total_out")
            ->first();

        $totalIn = (int) ($summary->total_in ?? 0);
        $totalOut = (int) ($summary->total_out ?? 0);
        $todayNet = (int) ($todaySummary->total_in ?? 0) - (int) ($todaySummary->total_out ?? 0);
        $balance = $totalIn - $totalOut;
        $lastUpdated = $summary->last_time ? Carbon::parse($summary->last_time) : null;

        $chartStart = now($timezone)->subDays(6)->startOfDay();
        $chartStartUtc = $chartStart->copy()->utc();
        $chartRows = Transaction::where('user_id', Auth::id())
            ->where(function ($query) use ($chartStartUtc) {
                $query->where('transacted_at', '>=', $chartStartUtc)
                    ->orWhere(function ($sub) use ($chartStartUtc) {
                        $sub->whereNull('transacted_at')
                            ->where('created_at', '>=', $chartStartUtc);
                    });
            })
            ->get();

        $dailyChart = collect(range(0, 6))->map(function (int $index) use ($chartStart, $chartRows, $timezone) {
            $date = $chartStart->copy()->addDays($index)->toDateString();

            $rowsForDay = $chartRows->filter(function (Transaction $transaction) use ($date, $timezone) {
                $dateToCompare = optional(($transaction->transacted_at ?? $transaction->created_at)?->copy()->setTimezone($timezone))->toDateString();
                return $dateToCompare === $date;
            });

            $totalIn = (int) $rowsForDay->where('type', 'in')->sum('amount');
            $totalOut = (int) $rowsForDay->where('type', 'out')->sum('amount');
            $net = $totalIn - $totalOut;

            return [
                'label' => $chartStart->copy()->addDays($index)->format('d M'),
                'date' => $date,
                'in' => $totalIn,
                'out' => $totalOut,
                'net' => $net,
                'inOutMax' => max($totalIn, $totalOut),
            ];
        });

        $chartMax = max($dailyChart->max('inOutMax') ?? 0, 1);

        return view('home', [
            'activeView' => $activeView,
            'filters' => $filters,
            'transactions' => $transactions,
            'balance' => $balance,
            'totalIn' => $totalIn,
            'totalOut' => $totalOut,
            'todayNet' => $todayNet,
            'lastUpdated' => $lastUpdated,
            'chart' => [
                'daily' => $dailyChart,
                'max' => $chartMax,
            ],
        ]);
    })->name('home');

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
