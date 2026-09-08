@foreach ([['arrow-down', 'mint', 'Total uang masuk', $totalIn, 'Seluruh transaksi masuk'], ['arrow-up', 'peach', 'Total uang keluar', $totalOut, 'Seluruh transaksi keluar'], ['transfer', 'lavender', 'Arus bersih hari ini', $todayNet, 'Uang masuk dikurangi uang keluar']] as [$icon, $color, $label, $amount, $description])
    <section class="total-card"><span class="stat-icon {{ $color }}"><x-icon :name="$icon"
                :size="20" /></span>
        <div>
            <p>{{ $label }}</p><strong data-private>{{ $amount < 0 ? '−' : '' }}Rp
                {{ number_format(abs($amount), 0, ',', '.') }}</strong><small>{{ $description }}</small>
        </div>
    </section>
@endforeach
