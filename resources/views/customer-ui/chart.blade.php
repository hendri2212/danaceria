@php
    $days = collect($chart['daily']);
    $weeklyIn = $days->sum('in');
    $weeklyOut = $days->sum('out');
@endphp
<section class="panel chart-panel">
    <div class="section-heading">
        <div>
            <h2>Arus tabungan</h2>
            <p>Aktivitas 7 hari terakhir</p>
        </div><span class="period-badge">7 hari</span>
    </div>
    <div class="chart-legend"><span><i class="legend-dot in"></i>Uang masuk</span><span><i class="legend-dot out"></i>Uang
            keluar</span></div>
    <div class="bar-chart" role="img"
        aria-label="Grafik uang masuk dan keluar tujuh hari terakhir. Rincian nominal tersedia di bawah grafik.">
        <div class="chart-gridlines"><span></span><span></span><span></span><span></span></div>
        @foreach ($days as $day)
            <div class="chart-day">
                <div class="bar-pair"><span class="bar bar-in"
                        style="--bar-height: {{ ($day['in'] / $chart['max']) * 100 }}%"
                        title="Masuk {{ $day['label'] }}: Rp {{ number_format($day['in'], 0, ',', '.') }}"></span><span
                        class="bar bar-out" style="--bar-height: {{ ($day['out'] / $chart['max']) * 100 }}%"
                        title="Keluar {{ $day['label'] }}: Rp {{ number_format($day['out'], 0, ',', '.') }}"></span>
                </div><span class="chart-day-label">{{ $day['label'] }}</span>
            </div>
        @endforeach
        @if ($weeklyIn + $weeklyOut === 0)
            <span class="chart-empty">Belum ada aktivitas minggu ini</span>
        @endif
    </div>
    <div class="chart-totals">
        <div><span>Masuk minggu ini</span><strong data-private>Rp {{ number_format($weeklyIn, 0, ',', '.') }}</strong>
        </div>
        <div><span>Keluar minggu ini</span><strong data-private>Rp {{ number_format($weeklyOut, 0, ',', '.') }}</strong>
        </div>
    </div>
    <details class="chart-details">
        <summary>Lihat rincian harian</summary>
        <div class="daily-table-wrap">
            <table>
                <caption class="sr-only">Rincian tabungan tujuh hari terakhir</caption>
                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Masuk</th>
                        <th scope="col">Keluar</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($days as $day)
                        <tr>
                            <th scope="row">{{ $day['label'] }}</th>
                            <td data-private>Rp {{ number_format($day['in'], 0, ',', '.') }}</td>
                            <td data-private>Rp {{ number_format($day['out'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</section>
