@foreach (['dashboard' => ['home', 'Dashboard'], 'transaksi' => ['transfer', 'Transaksi'], 'riwayat' => ['history', 'Riwayat'], 'customers' => ['user', 'Customer']] as $key => [$icon, $label])
    <a href="{{ route('teller', ['view' => $key]) }}" class="nav-item {{ $activeView === $key ? 'is-active' : '' }}"
        @if ($activeView === $key) aria-current="page" @endif><x-icon
            :name="$icon" /><span>{{ $label }}</span></a>
@endforeach
