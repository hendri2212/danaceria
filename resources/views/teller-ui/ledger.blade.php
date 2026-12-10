<div class="ledger-head" aria-hidden="true"><span>Customer &
        transaksi</span><span>Referensi</span><span>Tanggal</span><span class="align-right">Nominal</span><span></span>
</div>
<div class="ledger-list">
    @forelse($transactions as $transaction)
        @php
            $incoming = $transaction->type === 'in';
            $time = $transaction->transacted_at ?? $transaction->created_at;
            $reference = 'DC-' . str_pad((string) $transaction->id, 6, '0', STR_PAD_LEFT);
        @endphp
        <details class="ledger-row" @if ((string) old('editing_transaction') === (string) $transaction->id || (string) old('editing_type_transaction') === (string) $transaction->id) open @endif>
            <summary><span class="ledger-person"><span class="transaction-icon {{ $incoming ? 'mint' : 'peach' }}"><x-icon
                            :name="$incoming ? 'arrow-down' : 'arrow-up'"
                            :size="20" /></span><span><strong>{{ $transaction->user?->name ?? 'Customer tidak tersedia' }}</strong><small>{{ $transaction->title ?: ($incoming ? 'Uang masuk' : 'Uang keluar') }}</small></span></span><span
                    class="ledger-reference">{{ $reference }}</span><span
                    class="ledger-date"><x-local-time :value="$time" format="date" /><small><x-local-time :value="$time" format="time" /></small></span><span
                    class="ledger-amount {{ $incoming ? 'text-green' : '' }}"><strong>{{ $incoming ? '+' : '−' }} Rp
                        {{ number_format($transaction->amount, 0, ',', '.') }}</strong><small>{{ $incoming ? 'Uang masuk' : 'Uang keluar' }}</small></span><x-icon
                    name="chevron" :size="16" class="ledger-chevron" /></summary>
            <div class="ledger-detail">
                <dl>
                    <div>
                        <dt>Referensi</dt>
                        <dd>{{ $reference }}</dd>
                    </div>
                    <div>
                        <dt>Customer</dt>
                        <dd>{{ $transaction->user?->name }}<small>{{ $transaction->user?->email }}</small></dd>
                    </div>
                    <div>
                        <dt>Tanggal transaksi</dt>
                        <dd><x-local-time :value="$time" /></dd>
                    </div>
                    <div>
                        <dt>Judul transaksi</dt>
                        <dd>{{ $transaction->title ?: 'Tanpa judul' }}</dd>
                    </div>
                    <div class="detail-wide">
                        <dt>Keterangan</dt>
                        <dd>{{ $transaction->description ?: 'Tidak ada keterangan tambahan.' }}</dd>
                    </div>
                </dl>
                @if ($activeView === 'riwayat')
                    @if ($transaction->isTransfer())
                        <p>Jenis transfer tidak dapat diubah per catatan. Kedua sisi transfer harus dikoreksi bersama.</p>
                    @else
                        <details class="transaction-time-editor" @if ((string) old('editing_type_transaction') === (string) $transaction->id) open @endif>
                            <summary class="text-link">Edit jenis transaksi</summary>
                            <form action="{{ route('transactions.update-type', $transaction->id) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="editing_type_transaction" value="{{ $transaction->id }}">
                                <div class="admin-field">
                                    <label for="edit-type-{{ $transaction->id }}">Jenis transaksi</label>
                                    <select id="edit-type-{{ $transaction->id }}" name="type" required>
                                        <option value="in" @selected(((string) old('editing_type_transaction') === (string) $transaction->id ? old('type') : $transaction->type) === 'in')>Uang masuk</option>
                                        <option value="out" @selected(((string) old('editing_type_transaction') === (string) $transaction->id ? old('type') : $transaction->type) === 'out')>Uang keluar</option>
                                    </select>
                                    <small>Nominal tetap Rp {{ number_format($transaction->amount, 0, ',', '.') }}. Mengubah {{ $incoming ? 'masuk menjadi keluar mengurangi' : 'keluar menjadi masuk menambah' }} saldo Rp {{ number_format(2 * $transaction->amount, 0, ',', '.') }}. Saldo akhir tidak boleh negatif.</small>
                                </div>
                                <button class="primary-button" type="submit">Simpan jenis transaksi</button>
                            </form>
                        </details>
                    @endif
                    <details class="transaction-time-editor" @if ((string) old('editing_transaction') === (string) $transaction->id) open @endif>
                        <summary class="text-link">Edit tanggal & jam</summary>
                        <form action="{{ route('transactions.update-time', $transaction->id) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="editing_transaction" value="{{ $transaction->id }}">
                            <input type="hidden" name="timezone" data-browser-timezone value="{{ request()->attributes->get('browser_timezone', 'UTC') }}">
                            <div class="admin-field">
                                <label for="edit-time-{{ $transaction->id }}">Tanggal & jam transaksi</label>
                                <input id="edit-time-{{ $transaction->id }}" type="datetime-local" name="transacted_at" required
                                    value="{{ (string) old('editing_transaction') === (string) $transaction->id ? old('transacted_at') : $time?->copy()->setTimezone(request()->attributes->get('browser_timezone', 'UTC'))->format('Y-m-d\TH:i') }}"
                                    max="{{ now(request()->attributes->get('browser_timezone', 'UTC'))->format('Y-m-d\TH:i') }}">
                                <small>Zona waktu komputer: <span data-timezone-label>{{ request()->attributes->get('browser_timezone', 'UTC') }}</span>. Hanya tanggal dan jam catatan ini yang diperbarui.</small>
                            </div>
                            <button class="primary-button" type="submit">Simpan tanggal & jam</button>
                        </form>
                    </details>
                @endif
                <a class="text-link"
                    href="{{ route('teller', ['view' => 'riwayat', 'user_id' => $transaction->user_id]) }}">Lihat
                    seluruh riwayat customer<x-icon name="arrow-right" :size="16" /></a>
            </div>
        </details>
    @empty
        <div class="empty-state"><span class="action-icon mint"><x-icon name="history" /></span>
            <h3>Belum ada catatan yang ditampilkan</h3>
            <p>Catat transaksi pertama atau sesuaikan filter untuk menemukan transaksi customer.</p>
        </div>
    @endforelse
</div>
