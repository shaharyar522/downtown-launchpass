@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
@if ($stats['email_failed'] > 0)
    <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-envelope-exclamation fs-5"></i>
        <div class="flex-grow-1">{{ $stats['email_failed'] }} customer voucher email(s) failed to send.</div>
        <a href="{{ route('admin.settings.email') }}" class="btn btn-sm btn-dark">Review &amp; retry</a>
    </div>
@endif
@if (! app(\App\Services\EmailService::class)->adminRecipients())
    <div class="alert alert-info d-flex align-items-center gap-2">
        <i class="bi bi-info-circle fs-5"></i>
        <div class="flex-grow-1">No admin notification email is set yet, so you won't be emailed about new registrations.</div>
        <a href="{{ route('admin.settings.email') }}" class="btn btn-sm btn-outline-dark">Add email</a>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><x-stat-card label="Total registrations" :value="$stats['total']" icon="bi-people-fill" tone="red" :href="route('admin.registrations.index')" /></div>
    <div class="col-6 col-xl-3"><x-stat-card label="Expected visitors" :value="$stats['expected_visitors']" icon="bi-person-check-fill" tone="green" /></div>
    <div class="col-6 col-xl-3"><x-stat-card label="Might not visit" :value="$stats['might_not_visit']" icon="bi-calendar-x" tone="grey" :href="route('admin.registrations.index', ['slot' => 'not_visiting'])" /></div>
    <div class="col-6 col-xl-3"><x-stat-card label="Vouchers generated" :value="$stats['vouchers']" icon="bi-ticket-perforated-fill" tone="yellow" :href="route('admin.vouchers.index')" /></div>
    <div class="col-6 col-xl-3"><x-stat-card label="Vouchers sent successfully" :value="$stats['vouchers_sent']" icon="bi-send-check-fill" tone="blue" /></div>
    <div class="col-6 col-xl-3"><x-stat-card label="Pending (new / contacted)" :value="$stats['pending']" icon="bi-hourglass-split" tone="dark" :href="route('admin.registrations.index', ['status' => 'new'])" /></div>
    <div class="col-6 col-xl-3"><x-stat-card label="Confirmed" :value="$stats['confirmed']" icon="bi-patch-check-fill" tone="green" :href="route('admin.registrations.index', ['status' => 'confirmed'])" /></div>
    <div class="col-6 col-xl-3"><x-stat-card label="Cancelled" :value="$stats['cancelled']" icon="bi-x-octagon-fill" tone="red" :href="route('admin.registrations.index', ['status' => 'cancelled'])" /></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-header">Registrations by day <span class="text-muted fw-normal small">(last 30 days)</span></div>
            <div class="card-body"><div style="height:280px"><canvas id="chartDays" aria-label="Registrations by day chart" role="img"></canvas></div></div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header">Registration status</div>
            <div class="card-body">
                @if ($stats['total'] > 0)
                    <div style="height:280px"><canvas id="chartStatus" aria-label="Registration status chart" role="img"></canvas></div>
                @else
                    <div class="empty-state"><i class="bi bi-pie-chart"></i>No registrations yet</div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="card">
            <div class="card-header">Registrations by expected visiting time</div>
            <div class="card-body">
                @if ($stats['total'] > 0)
                    <div style="height:300px"><canvas id="chartSlots" aria-label="Registrations by time slot chart" role="img"></canvas></div>
                @else
                    <div class="empty-state"><i class="bi bi-bar-chart"></i>Charts will appear as customers register</div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex align-items-center">
        Recent registrations
        <a href="{{ route('admin.registrations.index') }}" class="btn btn-sm btn-outline-primary ms-auto">View all registrations</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Customer</th><th class="d-none d-lg-table-cell">Email</th><th class="d-none d-md-table-cell">Visiting time</th><th class="d-none d-sm-table-cell">Voucher</th><th>Status</th><th class="d-none d-md-table-cell">Registered</th></tr></thead>
            <tbody>
            @forelse ($recent as $r)
                <tr>
                    <td><a href="{{ route('admin.registrations.show', $r) }}" class="fw-semibold text-dark">{{ $r->full_name }}</a><div class="small text-muted d-md-none">{{ $r->visiting_time_label }}</div></td>
                    <td class="d-none d-lg-table-cell">{{ $r->email }}</td>
                    <td class="d-none d-md-table-cell">{{ $r->visiting_time_label }}</td>
                    <td class="d-none d-sm-table-cell">@if ($r->voucher)<span class="code-pill">{{ $r->voucher->voucher_code }}</span>@else<span class="text-muted">—</span>@endif</td>
                    <td><x-status-badge :status="$r->registration_status" :label="$r->status_label" /></td>
                    <td class="text-nowrap d-none d-md-table-cell">{{ local_time($r->created_at)->format('j M Y, H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-inbox"></i>No registrations yet. Share your QR code or <a href="{{ route('register') }}" target="_blank">registration page</a> to get started.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    var charts = @json($charts);
    Chart.defaults.font.family = "'Poppins', system-ui, sans-serif";
    Chart.defaults.color = '#777';
    var red = '#e30326';

    new Chart(document.getElementById('chartDays'), {
        type: 'line',
        data: { labels: charts.days.labels, datasets: [{ label: 'Registrations', data: charts.days.data, borderColor: red, backgroundColor: 'rgba(227,3,38,.12)', fill: true, cubicInterpolationMode: 'monotone', pointRadius: 3, pointBackgroundColor: red }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } }
    });

    var status = document.getElementById('chartStatus');
    if (status) {
        new Chart(status, {
            type: 'doughnut',
            data: { labels: charts.statuses.labels, datasets: [{ data: charts.statuses.data, backgroundColor: ['#0d6efd', '#f1bc1b', '#198754', red], borderWidth: 2 }] },
            options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } } }
        });
    }

    var slots = document.getElementById('chartSlots');
    if (slots) {
        new Chart(slots, {
            type: 'bar',
            data: { labels: charts.slots.labels, datasets: [{ label: 'Registrations', data: charts.slots.data, backgroundColor: charts.slots.labels.map(function (_, i) { return i === charts.slots.labels.length - 1 && /not/i.test(charts.slots.labels[i]) ? '#9a9a9a' : red; }), borderRadius: 8, maxBarThickness: 46 }] },
            options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } }
        });
    }
})();
</script>
@endpush
