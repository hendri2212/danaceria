<div class="transaction-list">
    @forelse($rows as $transaction)
        @php
            $incoming = $transaction->type === 'in';
            $date = $transaction->transacted_at ?? $transaction->created_at;
        @endphp
        <details class="transaction-item">
            <summary><span class="transaction-icon {{ $incoming ? 'mint' : 'peach' }}"><x-icon :name="$incoming ? 'arrow-down' : 'arrow-up'"
                        :size="20" /></span><span
                    class="transaction-info"><strong>{{ $transaction->title ?: ($incoming ? 'Setoran tabungan' : 'Penarikan tabungan') }}</strong><small><x-local-time :value="$date" format="date" />
                        <span>· <x-local-time :value="$date" format="time" /></span></small></span><span class="transaction-value"><strong
                        class="{{ $incoming ? 'text-green' : '' }}" data-private>{{ $incoming ? '+' : '−' }} Rp
                        {{ number_format($transaction->amount, 0, ',', '.') }}</strong><small>{{ $incoming ? 'Uang masuk' : 'Uang keluar' }}</small></span><x-icon
                    name="chevron" :size="15" class="transaction-chevron" /></summary>
            <div class="transaction-description">
                <strong>{{ $transaction->title ?: ($incoming ? 'Setoran tabungan' : 'Penarikan tabungan') }}</strong><br><span>Keterangan
                    transaksi</span>
                <p>{{ $transaction->description ?: 'Tidak ada keterangan tambahan.' }}</p>
            </div>
        </details>
    @empty
        <div class="empty-state"><span class="action-icon mint"><x-icon name="history" :size="28" /></span>
            <h3>{{ $filtered ?? false ? 'Transaksi tidak ditemukan' : 'Awal yang baik dimulai di sini' }}</h3>
            <p>{{ $filtered ?? false ? 'Coba kata kunci lain atau reset filter transaksi Anda.' : 'Belum ada transaksi. Setoran pertama Anda akan tampil di sini setelah dicatat oleh teller.' }}
            </p>
        </div>
    @endforelse
</div>
