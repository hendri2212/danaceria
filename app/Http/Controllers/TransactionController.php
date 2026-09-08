<?php

namespace App\Http\Controllers;

use App\Services\TellerTransactions;
use App\Support\TellerValidation;
use Illuminate\Http\Request;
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

        return $this->process($request, $data, fn () => $service->record($data));
    }

    public function transfer(Request $request, TellerTransactions $service)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        $data = $request->validate($this->commonRules() + [
            'from_user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'customer')],
            'to_user_id' => ['required', 'integer', 'different:from_user_id', Rule::exists('users', 'id')->where('role', 'customer')],
        ], TellerValidation::MESSAGES, TellerValidation::ATTRIBUTES);

        return $this->process($request, $data, fn () => $service->transfer($data));
    }

    private function commonRules(): array
    {
        return [
            'request_token' => ['required', 'uuid'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000000'],
            'title' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'transacted_at' => ['nullable', 'date', 'before_or_equal:now'],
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
