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
        <details class="ledger-row">
            <summary><span class="ledger-person"><span class="transaction-icon {{ $incoming ? 'mint' : 'peach' }}"><x-icon
                            :name="$incoming ? 'arrow-down' : 'arrow-up'"
                            :size="20" /></span><span><strong>{{ $transaction->user?->name ?? 'Customer tidak tersedia' }}</strong><small>{{ $transaction->title ?: ($incoming ? 'Uang masuk' : 'Uang keluar') }}</small></span></span><span
                    class="ledger-reference">{{ $reference }}</span><span
                    class="ledger-date">{{ $time?->format('d M Y') }}<small>{{ $time?->format('H:i') }}</small></span><span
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
                        <dd>{{ $time?->format('d M Y, H:i') }}</dd>
                    </div>
                    <div>
                        <dt>Judul transaksi</dt>
                        <dd>{{ $transaction->title ?: 'Tanpa judul' }}</dd>
                    </div>
                    <div class="detail-wide">
                        <dt>Keterangan</dt>
                        <dd>{{ $transaction->description ?: 'Tidak ada keterangan tambahan.' }}</dd>
                    </div>
                </dl><a class="text-link"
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
