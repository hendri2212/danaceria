<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\TellerTransactions;
use App\Support\TellerValidation;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    public function store(Request $request, TellerTransactions $service)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        $data = $request->validate($this->commonRules() + [
            'type' => ['required', Rule::in(['in', 'out'])],
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'customer')],
        ], TellerValidation::MESSAGES, TellerValidation::ATTRIBUTES);

        $data = $this->normalizeTime($data);

        return $this->process($request, $data, fn () => $service->record($data));
    }

    public function transfer(Request $request, TellerTransactions $service)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        $data = $request->validate($this->commonRules() + [
            'from_user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'customer')],
            'to_user_id' => ['required', 'integer', 'different:from_user_id', Rule::exists('users', 'id')->where('role', 'customer')],
        ], TellerValidation::MESSAGES, TellerValidation::ATTRIBUTES);

        $data = $this->normalizeTime($data);

        return $this->process($request, $data, fn () => $service->transfer($data));
    }

    public function updateType(Request $request, int $transaction, TellerTransactions $service)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        $data = $request->validate([
            'type' => ['required', Rule::in(['in', 'out'])],
        ], TellerValidation::MESSAGES, TellerValidation::ATTRIBUTES);
        $service->updateType($transaction, $data['type']);

        return back()->with('success', 'Jenis transaksi berhasil diperbarui. Saldo sudah disesuaikan.');
    }

    public function updateTime(Request $request, int $transaction)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        $record = Transaction::whereHas('user', fn ($query) => $query->where('role', 'customer'))->findOrFail($transaction);
        $rules = $this->timeRules();
        $rules['timezone'] = ['required', 'timezone'];
        $rules['transacted_at'][0] = 'required';
        $data = $request->validate($rules, TellerValidation::MESSAGES, TellerValidation::ATTRIBUTES);
        $record->update($this->normalizeTime($data));

        return back()->with('success', 'Tanggal dan jam transaksi berhasil diperbarui.');
    }

    private function normalizeTime(array $data): array
    {
        if (! empty($data['transacted_at'])) {
            $data['transacted_at'] = Carbon::parse($data['transacted_at'], ($data['timezone'] ?? null) ?: 'UTC')->utc()->toDateTimeString();
        }
        unset($data['timezone']);

        return $data;
    }

    private function commonRules(): array
    {
        return [
            'request_token' => ['required', 'uuid'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000000'],
            'title' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
        ] + $this->timeRules();
    }

    private function timeRules(): array
    {
        return [
            'timezone' => ['nullable', 'timezone'],
            'transacted_at' => ['nullable', 'date', function ($attribute, $value, $fail) {
                $timezone = request()->input('timezone') ?: 'UTC';
                if (! is_string($timezone) || ! is_string($value) || ! in_array($timezone, timezone_identifiers_list(), true) || strtotime($value) === false) {
                    return;
                }
                if (Carbon::parse($value, $timezone)->isFuture()) {
                    $fail(TellerValidation::MESSAGES['before_or_equal']);
                }
            }],
        ];
    }

    private function process(Request $request, array $data, callable $operation)
    {
        // POST routes use session blocking so repeated submissions in this session
        // are serialized. Keep recent receipts to handle reload/double submission.
        $key = $data['request_token'];
        $fingerprint = hash('sha256', json_encode($data));
        $receipts = $request->session()->get('teller_receipts', []);
        if (isset($receipts[$key])) {
            if ($receipts[$key]['fingerprint'] !== $fingerprint) {
                throw ValidationException::withMessages(['request_token' => 'Formulir ini sudah digunakan. Buka formulir transaksi baru.']);
            }
            $ids = $receipts[$key]['ids'];
        } else {
            $ids = $operation();
            $receipts[$key] = compact('fingerprint', 'ids');
            $request->session()->put('teller_receipts', array_slice($receipts, -100, null, true));
        }

        return redirect()->route('teller', ['view' => 'riwayat'])
            ->with('success', 'Transaksi berhasil dicatat. Referensi: '.implode(', ', array_map(fn ($id) => 'DC-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT), $ids)).'.');
    }
}
