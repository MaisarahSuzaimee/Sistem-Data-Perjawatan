<x-filament-panels::page>
    @if ($this->shouldOpenTransferNotice)
        <div wire:init="mountTransferNotice" class="hidden"></div>
    @endif

    <div class="dashboard-page">

    {{-- Hebahan Terkini --}}
    <div class="dashboard-block">
        <x-filament::section heading="Hebahan Terkini">
            @forelse($recentHebahans as $hebahan)
                <div class="dashboard-hebahan-item">
                    <div class="dashboard-hebahan-copy">
                        <p style="margin:0; font-weight:600; font-size:13px;">{{ $hebahan->tajuk }}</p>
                        @if ($hebahan->kandungan)
                            <p style="margin:2px 0 0; font-size:12px; color:#6b7280;">
                                {{ \Illuminate\Support\Str::limit(strip_tags($hebahan->kandungan), 100) }}</p>
                        @endif
                        @if ($hebahan->lampiran)
                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($hebahan->lampiran) }}"
                                target="_blank" style="font-size:12px; color:#0ea5e9; text-decoration:underline;">
                                Lihat Lampiran
                            </a>
                        @endif
                    </div>
                    <span class="dashboard-hebahan-date">{{ $hebahan->tarikh_hebahan->translatedFormat('d M Y') }}</span>
                </div>
            @empty
                <p style="padding:8px 0; text-align:center; color:#6b7280; font-size:13px;">Tiada hebahan buat masa ini.
                </p>
            @endforelse
        </x-filament::section>
    </div>

    {{-- Stats Cards --}}
    <div class="dashboard-stats">
        <div class="sneat-stat-card sneat-stat-card--blue">
            <div class="sneat-stat-inner">
                <div>
                    <p class="sneat-stat-label">Jumlah Waran</p>
                    <p class="sneat-stat-value" data-target="{{ $totalWaran }}">{{ $totalWaran }}</p>
                </div>
                <div class="sneat-stat-icon sneat-stat-icon--blue">
                    <x-filament::icon icon="heroicon-o-document-text" />
                </div>
            </div>
        </div>
        <div class="sneat-stat-card sneat-stat-card--green">
            <div class="sneat-stat-inner">
                <div>
                    <p class="sneat-stat-label">Pengisian Semasa</p>
                    <p class="sneat-stat-value" data-target="{{ $totalPengisianSemasa }}">{{ $totalPengisianSemasa }}</p>
                </div>
                <div class="sneat-stat-icon sneat-stat-icon--success">
                    <x-filament::icon icon="heroicon-o-users" />
                </div>
            </div>
        </div>
        <div class="sneat-stat-card sneat-stat-card--red">
            <div class="sneat-stat-inner">
                <div>
                    <p class="sneat-stat-label">Kekosongan</p>
                    <p class="sneat-stat-value" data-target="{{ $totalKekosongan }}">{{ $totalKekosongan }}</p>
                </div>
                <div class="sneat-stat-icon sneat-stat-icon--danger">
                    <x-filament::icon icon="heroicon-o-user-minus" />
                </div>
            </div>
        </div>
    </div>

    {{-- Charts Row --}}
    <div class="dashboard-charts">

        {{-- Donut Chart --}}
        <x-filament::section heading="Status Waran">
            @php
                $statusTotal = $totalPengisianSemasa + $totalKekosongan;
                $pct = fn ($n) => $statusTotal > 0 ? round(($n / $statusTotal) * 100) : 0;
            @endphp
            <div class="dashboard-donut">
                <div id="statusChart"></div>
                <div class="dashboard-legend">
                    <div style="display:flex; align-items:center; gap:6px;">
                        <div style="width:12px; height:12px; border-radius:50%; background:#10b981;"></div>
                        <span style="font-size:12px;">Pengisian Semasa ({{ $pct($totalPengisianSemasa) }}%)</span>
                    </div>
                    <div style="display:flex; align-items:center; gap:6px;">
                        <div style="width:12px; height:12px; border-radius:50%; background:#f43f5e;"></div>
                        <span style="font-size:12px;">Kekosongan ({{ $pct($totalKekosongan) }}%)</span>
                    </div>
                </div>
            </div>
        </x-filament::section>

        {{-- Bar Chart --}}
        <x-filament::section heading="Jumlah Pengisian Waran Perjawatan Mengikut Program">
            <div class="dashboard-bar-chart">
                <canvas id="programChart"></canvas>
            </div>
        </x-filament::section>

    </div>

    {{-- Recent Waran --}}
    <div class="dashboard-block">

        <x-filament::section heading="Waran Terbaharu">
            <div class="dashboard-table-scroll">
                <table>
                    <thead>
                        <tr style="background:#f9fafb;">
                            <th style="text-align:left; padding:10px 12px; color:#6b7280; font-weight:600; font-size:11px; text-transform:uppercase; letter-spacing:.03em; border:1px solid #e5e7eb;">
                                <span style="display:inline-flex; align-items:center; gap:6px;">
                                    <x-filament::icon icon="heroicon-o-document-text" class="w-3.5 h-3.5 text-fg-indigo" />
                                    No. Waran
                                </span>
                            </th>
                            <th style="text-align:left; padding:10px 12px; color:#6b7280; font-weight:600; font-size:11px; text-transform:uppercase; letter-spacing:.03em; border:1px solid #e5e7eb;">Jenis</th>
                            <th style="text-align:center; padding:10px 12px; color:#6b7280; font-weight:600; font-size:11px; text-transform:uppercase; letter-spacing:.03em; border:1px solid #e5e7eb;">J</th>
                            <th style="text-align:center; padding:10px 12px; color:#6b7280; font-weight:600; font-size:11px; text-transform:uppercase; letter-spacing:.03em; border:1px solid #e5e7eb;">I</th>
                            <th style="text-align:center; padding:10px 12px; color:#6b7280; font-weight:600; font-size:11px; text-transform:uppercase; letter-spacing:.03em; border:1px solid #e5e7eb;">K</th>
                            <th style="text-align:left; padding:10px 12px; color:#6b7280; font-weight:600; font-size:11px; text-transform:uppercase; letter-spacing:.03em; border:1px solid #e5e7eb;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentWarans as $waran)
                            @php $status = $waran->status_jik; @endphp
                            <tr style="transition:background-color .15s ease;"
                                onmouseover="this.style.backgroundColor='#f9fafb'" onmouseout="this.style.backgroundColor='transparent'">
                                <td style="padding:10px 12px; border:1px solid #e5e7eb;">
                                    <a href="{{ \App\Filament\Resources\Warans\WaranResource::getUrl('view', ['record' => $waran]) }}"
                                        style="color:#4f46e5; font-weight:600; text-decoration:none;">
                                        {{ $waran->no_waran }}
                                    </a>
                                </td>
                                <td style="padding:10px 12px; border:1px solid #e5e7eb;">
                                    @if ($waran->jenis === 'Tambah')
                                        <x-filament::badge color="success" icon="heroicon-o-plus">Tambah</x-filament::badge>
                                    @else
                                        <x-filament::badge color="warning" icon="heroicon-o-minus">Tolak</x-filament::badge>
                                    @endif
                                </td>
                                <td style="padding:10px 12px; text-align:center; border:1px solid #e5e7eb;">
                                    <span style="display:inline-flex; min-width:24px; justify-content:center; padding:2px 8px; border-radius:999px; font-weight:600; font-size:12px; background:#f3f4f6; color:#374151;">{{ $waran->jik }}</span>
                                </td>
                                <td style="padding:10px 12px; text-align:center; border:1px solid #e5e7eb;">
                                    <span style="display:inline-flex; min-width:24px; justify-content:center; padding:2px 8px; border-radius:999px; font-weight:600; font-size:12px; background:#dcfce7; color:#15803d;">{{ $waran->isi_count }}</span>
                                </td>
                                <td style="padding:10px 12px; text-align:center; border:1px solid #e5e7eb;">
                                    @if ($waran->kosong_count < 0)
                                        <span style="display:inline-flex; min-width:24px; justify-content:center; padding:2px 8px; border-radius:999px; font-weight:600; font-size:12px; background:#fee2e2; color:#b91c1c;">{{ $waran->kosong_count }}</span>
                                    @else
                                        <span style="display:inline-flex; min-width:24px; justify-content:center; padding:2px 8px; border-radius:999px; font-weight:600; font-size:12px; background:#fef3c7; color:#b45309;">{{ $waran->kosong_count }}</span>
                                    @endif
                                </td>
                                <td style="padding:10px 12px; border:1px solid #e5e7eb;">
                                    @if ($status === 'Lebih')
                                        <x-filament::badge color="success">{{ $status }}</x-filament::badge>
                                    @elseif($status === 'Kurang')
                                        <x-filament::badge color="danger">{{ $status }}</x-filament::badge>
                                    @else
                                        <x-filament::badge color="info">{{ $status }}</x-filament::badge>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding:16px 0; text-align:center; color:#6b7280; border:1px solid #e5e7eb;">Tiada waran
                                    ditemui.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>

    @if ($canViewJikMengikutPtj)
        <div class="dashboard-block">
            <x-filament::section heading="JIK Mengikut PTJ">
                <div class="dashboard-jik-toolbar">
                    <label for="jik-ptj" class="dashboard-jik-label">PTJ</label>
                    @if ($canChooseJikPtj)
                        <select id="jik-ptj" wire:model.live="jikPtjId" class="dashboard-jik-select">
                            @foreach ($jikPtjOptions as $ptjId => $namaPtj)
                                <option value="{{ $ptjId }}">{{ $namaPtj }}</option>
                            @endforeach
                        </select>
                    @else
                        <span class="dashboard-jik-ptj-name">{{ $jikPtjName }}</span>
                    @endif
                </div>

                @if (! $jikPtjId)
                    <p class="dashboard-jik-empty">Tiada PTJ.</p>
                @else
                    <div class="dashboard-table-scroll dashboard-jik-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th>No Waran</th>
                                    <th>Aktiviti</th>
                                    <th class="dashboard-jik-num">J</th>
                                    <th class="dashboard-jik-num">I</th>
                                    <th class="dashboard-jik-num">K</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($jikMengikutPtjGroups as $group)
                                    @foreach ($group['rows'] as $index => $row)
                                        <tr>
                                            @if ($index === 0)
                                                <td rowspan="{{ count($group['rows']) }}" class="dashboard-jik-waran">
                                                    {{ $group['no_waran'] }}
                                                </td>
                                            @endif
                                            <td>{{ $row['aktiviti'] }}</td>
                                            <td class="dashboard-jik-num">{{ $row['j'] }}</td>
                                            <td class="dashboard-jik-num">{{ $row['i'] }}</td>
                                            <td class="dashboard-jik-num">{{ $row['k'] }}</td>
                                            <td>
                                                @php
                                                    $progress = $row['j'] > 0 ? (int) round(($row['i'] / $row['j']) * 100) : 0;
                                                @endphp
                                                <div class="dashboard-jik-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}" aria-label="Pengisian {{ $progress }}%">
                                                    <span class="dashboard-jik-progress-track">
                                                        <span class="dashboard-jik-progress-fill {{ $progress >= 100 ? 'is-complete' : '' }}" style="width: {{ $progress }}%;"></span>
                                                    </span>
                                                    <span class="dashboard-jik-progress-label">{{ $progress }}%</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                @empty
                                    <tr>
                                        <td colspan="6" class="dashboard-jik-empty-cell">Tiada waran jawatan untuk PTJ ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if ($jikMengikutPtjGroups->isNotEmpty())
                                <tfoot>
                                    <tr>
                                        <td colspan="2">Jumlah</td>
                                        <td class="dashboard-jik-num">{{ $jikMengikutPtjTotals['j'] }}</td>
                                        <td class="dashboard-jik-num">{{ $jikMengikutPtjTotals['i'] }}</td>
                                        <td class="dashboard-jik-num">{{ $jikMengikutPtjTotals['k'] }}</td>
                                        <td>
                                            @php
                                                $totalProgress = $jikMengikutPtjTotals['j'] > 0
                                                    ? (int) round(($jikMengikutPtjTotals['i'] / $jikMengikutPtjTotals['j']) * 100)
                                                    : 0;
                                            @endphp
                                            <div class="dashboard-jik-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $totalProgress }}" aria-label="Jumlah pengisian {{ $totalProgress }}%">
                                                <span class="dashboard-jik-progress-track">
                                                    <span class="dashboard-jik-progress-fill {{ $totalProgress >= 100 ? 'is-complete' : '' }}" style="width: {{ $totalProgress }}%;"></span>
                                                </span>
                                                <span class="dashboard-jik-progress-label">{{ $totalProgress }}%</span>
                                            </div>
                                        </td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                @endif
            </x-filament::section>
        </div>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script>
        let statusApexChart = null;

        function prefersReducedMotion() {
            return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        }

        function animateStatCountUps() {
            const values = document.querySelectorAll('.dashboard-page .sneat-stat-value[data-target]');

            values.forEach((el) => {
                const target = Number.parseInt(el.getAttribute('data-target') ?? '0', 10) || 0;

                if (prefersReducedMotion()) {
                    el.textContent = String(target);
                    return;
                }

                const duration = 800;
                const start = performance.now();

                el.textContent = '0';

                function tick(now) {
                    const progress = Math.min((now - start) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    el.textContent = String(Math.round(target * eased));

                    if (progress < 1) {
                        requestAnimationFrame(tick);
                    } else {
                        el.textContent = String(target);
                    }
                }

                requestAnimationFrame(tick);
            });
        }

        function initDashboardCharts() {
            const statusEl = document.getElementById('statusChart');
            const programEl = document.getElementById('programChart');

            if (!statusEl || !programEl) {
                return;
            }

            const reduceMotion = prefersReducedMotion();

            // Destroy any chart already bound to these elements (Filament's
            // SPA navigation can re-run this without a full page reload).
            statusApexChart?.destroy();
            Chart.getChart(programEl)?.destroy();

            // Donut Chart — Sneat CRM demo style (ApexCharts): compact,
            // no built-in legend, 75% cutout, single aggregate total
            // centered instead of per-segment labels.
            statusApexChart = new ApexCharts(statusEl, {
                chart: {
                    type: 'donut',
                    height: 200,
                    width: '100%',
                    animations: {
                        enabled: ! reduceMotion,
                        speed: 700,
                        easing: 'easeout',
                        animateGradually: {
                            enabled: ! reduceMotion,
                            delay: 120,
                        },
                    },
                },
                series: [{{ $totalPengisianSemasa }}, {{ $totalKekosongan }}],
                labels: ['Pengisian Semasa', 'Kekosongan'],
                colors: ['#10b981', '#f43f5e'],
                legend: { show: false },
                dataLabels: { enabled: false },
                stroke: { width: 0 },
                tooltip: {
                    // Custom HTML tooltip instead of ApexCharts' default
                    // template — the app's global CSS was clobbering the
                    // default markup, leaving just the colour swatch icon
                    // visible with no text.
                    custom: function ({ series, seriesIndex, w }) {
                        const label = w.globals.labels[seriesIndex];
                        const value = series[seriesIndex];
                        const total = series.reduce((a, b) => a + b, 0);
                        const pct = total > 0 ? Math.round((value / total) * 100) : 0;
                        const color = w.globals.colors[seriesIndex];
                        return '<div style="padding:6px 10px; font-size:12px; font-weight:600; background:#1f2937; color:#fff; border-radius:6px; display:flex; align-items:center; gap:6px; white-space:nowrap;">'
                            + '<span style="width:8px; height:8px; border-radius:50%; background:' + color + ';"></span>'
                            + label + ': ' + value + ' (' + pct + '%)'
                            + '</div>';
                    },
                },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '70%',
                            labels: {
                                show: true,
                                total: {
                                    show: true,
                                    showAlways: true,
                                    label: 'Jumlah',
                                    fontSize: '12px',
                                    color: '#6b7280',
                                    formatter: () => '{{ $totalWaran }}',
                                },
                                value: {
                                    fontSize: '24px',
                                    fontWeight: 700,
                                    color: '#32475c',
                                },
                            },
                        },
                    },
                },
            });
            statusApexChart.render();

            // Bar Chart — one colour per program instead of a single flat
            // fill, cycling through the palette if there are more programs
            // than colours.
            const programBarPalette = ['#14b8a6', '#2563eb', '#9333ea', '#db2777', '#d97706', '#16a34a', '#0284c7', '#e11d48'];
            const programLabels = {!! json_encode($waranByProgram->pluck('desc_program')) !!};

            new Chart(programEl, {
                type: 'bar',
                data: {
                    labels: programLabels,
                    datasets: [{
                        label: 'Jumlah',
                        data: {!! json_encode($waranByProgram->pluck('waran_count')) !!},
                        backgroundColor: programLabels.map((_, i) => programBarPalette[i % programBarPalette.length]),
                        borderRadius: 6,
                        borderSkipped: false,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: reduceMotion
                        ? false
                        : {
                            duration: 800,
                            easing: 'easeOutQuart',
                        },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const value = context.parsed.y;
                                    const pct = total > 0 ? Math.round((value / total) * 100) : 0;
                                    return 'Jumlah: ' + value + ' (' + pct + '%)';
                                },
                            },
                        },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                autoSkip: true,
                                maxRotation: 45,
                                minRotation: 0
                            }
                        }
                    }
                }
            });
        }

        function initDashboardMotion() {
            animateStatCountUps();
            whenChartLibsReady(initDashboardCharts);
        }

        // The Chart.js/ApexCharts <script src> tags above load from a CDN
        // asynchronously. On a hard page load the browser happens to finish
        // that before DOMContentLoaded fires, but on Filament's SPA
        // navigation (livewire:navigated) there's no such guarantee — the
        // chart init code can run before the libraries actually exist yet,
        // silently doing nothing. Poll briefly until both are ready instead
        // of assuming they already are.
        function whenChartLibsReady(callback, attemptsLeft = 30) {
            if (typeof Chart !== 'undefined' && typeof ApexCharts !== 'undefined') {
                callback();
                return;
            }

            if (attemptsLeft <= 0) {
                return;
            }

            setTimeout(() => whenChartLibsReady(callback, attemptsLeft - 1), 100);
        }

        document.addEventListener('DOMContentLoaded', initDashboardMotion);
        document.addEventListener('livewire:navigated', initDashboardMotion);

        // Changing the JIK PTJ re-renders this Livewire page and empties the
        // ApexCharts host. Chart init only runs on first load, so the donut
        // has to be drawn again after that update.
        function refreshDashboardChartsAfterLivewireUpdate() {
            if (! document.getElementById('statusChart')) {
                return;
            }

            whenChartLibsReady(initDashboardCharts);
        }

        function bindDashboardChartRefresh() {
            if (! window.Livewire || window.__dashboardChartRefreshBound) {
                return;
            }

            window.__dashboardChartRefreshBound = true;

            Livewire.hook('commit', ({ succeed }) => {
                succeed(() => {
                    requestAnimationFrame(refreshDashboardChartsAfterLivewireUpdate);
                });
            });
        }

        document.addEventListener('livewire:init', bindDashboardChartRefresh);
        bindDashboardChartRefresh();
    </script>

    </div>
</x-filament-panels::page>
