@php
    $isTransfer = $action === 'transfer';
    $operationTitle = ['in' => 'Setor tunai', 'out' => 'Tarik tunai', 'transfer' => 'Transfer antar-customer'][$action];
@endphp
<div class="operation-layout">
    <section class="panel operation-panel">
        <nav class="operation-tabs" aria-label="Jenis transaksi">
            @foreach (['in' => ['arrow-down', 'Setor tunai'], 'out' => ['arrow-up', 'Tarik tunai'], 'transfer' => ['transfer', 'Transfer']] as $key => [$icon, $label])
                <a class="{{ $action === $key ? 'is-active' : '' }}"
                    href="{{ route('teller', ['view' => 'transaksi', 'action' => $key, 'user_id' => $filters['user_id']]) }}"
                    @if ($action === $key) aria-current="page" @endif><x-icon :name="$icon"
                        :size="18" /><span>{{ $label }}</span></a>
            @endforeach
        </nav>
        <div class="form-section-heading"><span class="step-number">01</span>
            <div>
                <h2>{{ $operationTitle }}</h2>
                <p>Lengkapi informasi transaksi customer.</p>
            </div>
        </div>
        @if ($customerOptions->count() < ($isTransfer ? 2 : 1))
            <div class="notice">
                {{ $isTransfer ? 'Diperlukan minimal dua customer untuk melakukan transfer.' : 'Tambahkan customer sebelum mencatat transaksi.' }}
            </div><a class="text-link" href="{{ route('teller', ['view' => 'customers']) }}">Kelola customer<x-icon
                    name="arrow-right" :size="16" /></a>
        @else
            <form method="POST" action="{{ route($isTransfer ? 'transactions.transfer' : 'transactions.store') }}"
                class="admin-form" data-transaction-form data-operation="{{ $operationTitle }}">@csrf
                    <input type="hidden" name="timezone" data-browser-timezone value="{{ request()->attributes->get('browser_timezone', 'UTC') }}"><input
                    type="hidden" name="request_token"
                    value="{{ old('request_token', (string) \Illuminate\Support\Str::uuid()) }}">
                @unless ($isTransfer)
                    <input type="hidden" name="type" value="{{ $action }}">
                @endunless
                <div class="admin-field"><label
                        for="transaction-customer">{{ $isTransfer ? 'Customer pengirim' : 'Customer' }}
                        <span>*</span></label><select id="transaction-customer"
                        name="{{ $isTransfer ? 'from_user_id' : 'user_id' }}" required data-source-customer>
                        <option value="">Pilih customer</option>
                        @foreach ($customerOptions as $customer)
                            <option value="{{ $customer->id }}"
                                data-balance="{{ (int) $customer->total_in - (int) $customer->total_out }}"
                                @selected((string) old($isTransfer ? 'from_user_id' : 'user_id', $filters['user_id']) === (string) $customer->id)>{{ $customer->name }} · {{ $customer->email }}</option>
                        @endforeach
                    </select>
                    <p class="available-balance" data-source-balance aria-live="polite">Pilih customer untuk melihat
                        saldo tersedia.</p>
                </div>
                @if ($isTransfer)
                    <div class="admin-field"><label for="transaction-recipient">Customer penerima
                            <span>*</span></label><select id="transaction-recipient" name="to_user_id" required
                            data-target-customer>
                            <option value="">Pilih penerima</option>
                            @foreach ($customerOptions as $customer)
                                <option value="{{ $customer->id }}" @selected((string) old('to_user_id') === (string) $customer->id)>{{ $customer->name }}
                                    · {{ $customer->email }}</option>
                            @endforeach
                        </select>
                        <small>Pengirim dan penerima harus berbeda.</small>
                    </div>
                @endif
                <div class="admin-field"><label for="transaction-amount">Nominal transaksi <span>*</span></label>
                    <div class="amount-input"><span>Rp</span><input id="transaction-amount" name="amount"
                            type="number" inputmode="numeric" min="1" max="1000000000000" step="1"
                            value="{{ old('amount') }}" placeholder="0" required></div><small data-amount-help>Masukkan
                        nominal dalam rupiah, tanpa titik atau koma.</small>
                </div>
                <div class="form-two-columns">
                    <div class="admin-field"><label for="transaction-title">Judul transaksi
                            <small>Opsional</small></label><input id="transaction-title" name="title" maxlength="100"
                            value="{{ old('title') }}" placeholder="{{ $operationTitle }}"></div>
                    <div class="admin-field"><label for="transaction-date">Tanggal & waktu
                            <small>Opsional</small></label><input id="transaction-date" name="transacted_at"
                            type="datetime-local" value="{{ old('transacted_at') }}"
                            max="{{ now(request()->attributes->get('browser_timezone', 'UTC'))->format('Y-m-d\TH:i') }}"><small>Kosongkan untuk waktu saat transaksi
                            diproses. Zona waktu komputer: <span data-timezone-label>{{ request()->attributes->get('browser_timezone', 'UTC') }}</span>.</small></div>
                </div>
                <div class="admin-field"><label for="transaction-description">Keterangan <small>Opsional</small></label>
                    <textarea id="transaction-description" name="description" rows="3" maxlength="500"
                        placeholder="Tambahkan catatan transaksi bila diperlukan">{{ old('description') }}</textarea>
                </div>
                <div class="form-submit-row"><span><x-icon name="shield" :size="16" />Periksa data sebelum
                        menyimpan.</span><button type="submit" class="primary-button" data-review-button>Tinjau
                        transaksi<x-icon name="arrow-right" :size="18" /></button></div>
            </form>
        @endif
    </section>
    <aside class="operation-guide">
        <section class="panel"><span class="action-icon mint"><x-icon name="shield" /></span>
            <h2>Teliti sebelum mencatat</h2>
            <ol class="service-steps">
                <li>Pastikan nama dan email customer sesuai.</li>
                <li>{{ $action === 'in' ? 'Hitung dan pastikan uang setoran sudah diterima.' : 'Pastikan nominal sesuai dan saldo customer mencukupi.' }}
                </li>
                <li>Periksa rincian transaksi sebelum menyimpan.</li>
            </ol>
            <div class="guide-note"><x-icon name="history" :size="18" />
                <p>Transaksi yang berhasil langsung muncul pada mutasi customer.</p>
            </div>
        </section><a class="guide-history" href="{{ route('teller', ['view' => 'riwayat']) }}"><x-icon
                name="history" /><span>Lihat riwayat transaksi</span><x-icon name="chevron" :size="16" /></a>
    </aside>
</div>
<dialog class="service-dialog review-dialog" id="transaction-review" aria-labelledby="review-title">
    <div class="dialog-header"><span class="action-icon mint"><x-icon name="transfer" /></span><button type="button"
            class="icon-button" data-cancel-review aria-label="Tutup tinjauan"><x-icon name="close" /></button></div>
    <span class="eyebrow">PERIKSA KEMBALI</span>
    <h2 id="review-title">Konfirmasi transaksi</h2>
    <p>Pastikan rincian berikut sudah sesuai.</p>
    <dl class="review-details">
        <div>
            <dt>Layanan</dt>
            <dd data-review-operation></dd>
        </div>
        <div>
            <dt>{{ $isTransfer ? 'Pengirim' : 'Customer' }}</dt>
            <dd data-review-source></dd>
        </div>
        @if ($isTransfer)
            <div>
                <dt>Penerima</dt>
                <dd data-review-target></dd>
            </div>
        @endif
        <div>
            <dt>Nominal</dt>
            <dd class="review-amount" data-review-amount></dd>
        </div>
        <div>
            <dt>Waktu transaksi</dt>
            <dd data-review-date></dd>
        </div>
        <div>
            <dt>Judul</dt>
            <dd data-review-title></dd>
        </div>
        <div>
            <dt>Keterangan</dt>
            <dd data-review-description></dd>
        </div>
    </dl><button type="button" class="primary-button full-width" data-confirm-transaction>Konfirmasi &
        simpan</button><button type="button" class="review-back" data-cancel-review>Kembali, periksa data</button>
</dialog>
