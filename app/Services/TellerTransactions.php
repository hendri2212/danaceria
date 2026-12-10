<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TellerTransactions
{
    public function record(array $data): array
    {
        return DB::transaction(function () use ($data) {
            // Every balance-changing operation locks the same customer row first.
            $customer = User::where('role', 'customer')->lockForUpdate()->findOrFail($data['user_id']);
            if ($data['type'] === 'out') {
                $this->ensureFunds($customer, (int) $data['amount']);
            }
            $transaction = Transaction::create([
                'user_id' => $customer->id,
                'type' => $data['type'],
                'amount' => $data['amount'],
                'title' => $data['title'] ?? ($data['type'] === 'in' ? 'Setoran tunai' : 'Penarikan tunai'),
                'description' => $data['description'] ?? null,
                'transacted_at' => $data['transacted_at'] ?? now(),
            ]);

            return [$transaction->id];
        }, 3);
    }

    public function transfer(array $data): array
    {
        return DB::transaction(function () use ($data) {
            // Stable lock ordering avoids opposing transfers locking in reverse order.
            $users = User::where('role', 'customer')->whereIn('id', [$data['from_user_id'], $data['to_user_id']])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($users->count() !== 2) {
                throw ValidationException::withMessages(['to_user_id' => 'Pengirim dan penerima harus berupa dua akun customer yang berbeda.']);
            }
            $from = $users[$data['from_user_id']];
            $to = $users[$data['to_user_id']];
            $this->ensureFunds($from, (int) $data['amount']);
            $suffix = ! empty($data['title']) ? ' · '.$data['title'] : '';
            $common = ['amount' => $data['amount'], 'description' => $data['description'] ?? null, 'transacted_at' => $data['transacted_at'] ?? now()];
            $out = Transaction::create($common + ['user_id' => $from->id, 'type' => 'out', 'title' => Str::limit('Transfer ke '.$to->name.$suffix, 255, '')]);
            $in = Transaction::create($common + ['user_id' => $to->id, 'type' => 'in', 'title' => Str::limit('Transfer dari '.$from->name.$suffix, 255, '')]);

            return [$out->id, $in->id];
        }, 3);
    }

    public function updateType(int $id, string $type): void
    {
        DB::transaction(function () use ($id, $type) {
            $ownerId = Transaction::whereKey($id)->value('user_id');
            abort_if($ownerId === null, 404);
            // Match the customer-first lock order used by deposits, withdrawals and transfers.
            $customer = User::where('role', 'customer')->lockForUpdate()->findOrFail($ownerId);
            $record = $customer->transactions()->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($record->isTransfer()) {
                throw ValidationException::withMessages(['type' => 'Jenis transfer tidak dapat diubah per catatan. Kedua sisi transfer harus dikoreksi bersama.']);
            }
            if ($record->type === $type) {
                return;
            }
            if ($type === 'out') {
                // Remove the old credit and apply the new debit: balance falls by twice the amount.
                $this->ensureFunds($customer, 2 * (int) $record->amount, 'type');
            }
            if (in_array($record->title, ['Setoran tunai', 'Penarikan tunai'], true)) {
                $record->title = $type === 'in' ? 'Setoran tunai' : 'Penarikan tunai';
            }
            $record->type = $type;
            $record->save();
        }, 3);
    }

    private function ensureFunds(User $customer, int $amount, string $field = 'amount'): void
    {
        $balance = (int) $customer->transactions()->selectRaw("COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE -amount END), 0) as balance")->value('balance');
        if ($amount > $balance) {
            throw ValidationException::withMessages([$field => 'Saldo tidak mencukupi. Saldo tersedia: Rp '.number_format($balance, 0, ',', '.').'.']);
        }
    }
}
