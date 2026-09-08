@foreach (['beranda' => ['home', 'Beranda'], 'mutasi' => ['history', 'Mutasi'], 'ringkasan' => ['chart', 'Ringkasan'], 'akun' => ['user', 'Akun']] as $key => [$icon, $label])
    <a href="{{ route('home', ['view' => $key]) }}" class="nav-item {{ $activeView === $key ? 'is-active' : '' }}"
        @if ($activeView === $key) aria-current="page" @endif>
        <x-icon :name="$icon" /><span>{{ $label }}</span>
    </a>
@endforeach
