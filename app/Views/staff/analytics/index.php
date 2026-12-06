<?php
$presets = \App\Models\AnalyticsModel::PRESETS;
$exportUrl = '/staff/analytics/export?' . http_build_query([
    'preset' => $preset,
    'start_date' => $startDate,
    'end_date' => $endDate,
    'csrf_token' => csrf_token(),
]);
?>

<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#1C140D] tracking-tight">Sales &amp; Kitchen Analytics</h1>
            <p class="text-xs sm:text-sm text-stone-500 mt-1">Monitor cash revenue, category performance, rush hours, and order collection</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 self-start lg:self-auto">
            <button
                type="button"
                onclick="openZReadingModal()"
                class="inline-flex items-center gap-2 bg-white hover:bg-amber-50 text-[#1C140D] border border-amber-300 text-xs font-extrabold px-4 py-2.5 rounded-xl shadow-sm transition whitespace-nowrap cursor-pointer"
            >
                <i class="fa-solid fa-cash-register text-[#EA580C]"></i>
                <span>Z-Reading / Shift Close</span>
            </button>

            <a
                href="<?= e($exportUrl) ?>"
                class="inline-flex items-center gap-2 bg-[#1C140D] hover:bg-stone-800 text-white text-xs font-extrabold px-4 py-2.5 rounded-xl shadow-sm transition whitespace-nowrap"
            >
                <i class="fa-solid fa-download text-[#EA580C]"></i>
                <span>Export Sales Report</span>
            </a>
        </div>
    </div>

    <!-- Date Range Filter Bar (Quick Presets + Custom Start/End Date Picker) -->
    <div class="bg-white rounded-2xl border border-amber-200/70 p-4 sm:p-5 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center gap-1.5">
            <?php foreach ($presets as $pKey => $pLabel): ?>
                <?php if ($pKey === 'custom') continue; ?>
                <?php $active = ($preset === $pKey); ?>
                <a
                    href="/staff/analytics?preset=<?= e($pKey) ?>"
                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition whitespace-nowrap <?= $active ? 'bg-[#EA580C] text-white shadow-sm' : 'bg-[#FAF6F0] text-stone-700 hover:bg-orange-50 hover:text-[#EA580C]' ?>"
                >
                    <?= e($pLabel) ?>
                </a>
            <?php endforeach; ?>
            <?php if ($preset === 'custom'): ?>
                <span class="px-3.5 py-2 rounded-xl text-xs font-extrabold bg-[#EA580C] text-white shadow-sm">
                    Custom Range
                </span>
            <?php endif; ?>
        </div>

        <form action="/staff/analytics" method="GET" class="pt-3 border-t border-stone-100 flex flex-wrap items-end gap-3">
            <input type="hidden" name="preset" value="custom">
            <div>
                <label for="start_date" class="block text-[11px] font-extrabold uppercase tracking-wider text-stone-500 mb-1">Start Date</label>
                <input
                    type="date"
                    id="start_date"
                    name="start_date"
                    value="<?= e($startDate) ?>"
                    class="px-3.5 py-2 rounded-xl border border-stone-300 text-xs font-bold text-[#1C140D] bg-white focus:outline-none focus:ring-2 focus:ring-[#EA580C]"
                >
            </div>
            <div>
                <label for="end_date" class="block text-[11px] font-extrabold uppercase tracking-wider text-stone-500 mb-1">End Date</label>
                <input
                    type="date"
                    id="end_date"
                    name="end_date"
                    value="<?= e($endDate) ?>"
                    class="px-3.5 py-2 rounded-xl border border-stone-300 text-xs font-bold text-[#1C140D] bg-white focus:outline-none focus:ring-2 focus:ring-[#EA580C]"
                >
            </div>
            <button
                type="submit"
                class="px-5 py-2.5 rounded-xl bg-[#EA580C] hover:bg-orange-700 text-white text-xs font-extrabold shadow-sm transition cursor-pointer"
            >
                Apply Filter
            </button>
            <a href="/staff/analytics" class="px-3 py-2 text-xs font-bold text-stone-500 hover:text-[#1C140D] underline">
                Reset
            </a>
            <div class="ml-auto text-xs font-semibold text-stone-500">
                Showing: <span class="font-extrabold text-[#1C140D]"><?= $startDate && $endDate ? e($startDate . ' to ' . $endDate) : 'All Time' ?></span>
            </div>
        </form>
    </div>

    <!-- Row 1: 4 Top-Level KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- Cash Collected -->
        <div class="bg-white rounded-2xl border border-amber-200/70 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-extrabold uppercase tracking-wider text-stone-500">Cash Collected (Paid)</span>
                <span class="w-9 h-9 rounded-xl bg-orange-50 text-[#EA580C] flex items-center justify-center text-sm">
                    <i class="fa-solid fa-peso-sign"></i>
                </span>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-[#1C140D] tracking-tight">
                <?= format_price($kpis['cash_collected']) ?>
            </div>
            <div class="text-xs font-semibold text-stone-500 mt-2">
                <span class="text-emerald-700 font-bold"><?= (int) $kpis['paid_orders_count'] ?></span> paid <?= (int) $kpis['paid_orders_count'] === 1 ? 'order' : 'orders' ?>
            </div>
        </div>

        <!-- Pending Cash (Unpaid) -->
        <div class="bg-white rounded-2xl border border-amber-200/70 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-extrabold uppercase tracking-wider text-stone-500">Pending / Uncollected Cash</span>
                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-hourglass-half"></i>
                </span>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-[#1C140D] tracking-tight">
                <?= format_price($kpis['pending_cash']) ?>
            </div>
            <div class="text-xs font-semibold text-stone-500 mt-2">
                <span class="text-amber-700 font-bold"><?= (int) $kpis['pending_orders_count'] ?></span> active unpaid in queue
            </div>
        </div>

        <!-- Completed Orders & Avg Prep Time -->
        <div class="bg-white rounded-2xl border border-amber-200/70 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-extrabold uppercase tracking-wider text-stone-500">Completed Orders</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-circle-check"></i>
                </span>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-[#1C140D] tracking-tight">
                <?= (int) $kpis['completed_orders'] ?>
            </div>
            <div class="mt-2">
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FAF6F0] text-[#1C140D] border border-amber-200/80">
                    <i class="fa-regular fa-clock text-[#EA580C]"></i>
                    Avg Prep: <?= e((string) $kpis['avg_fulfillment_minutes']) ?> mins
                </span>
            </div>
        </div>

        <!-- Average Order Value -->
        <div class="bg-white rounded-2xl border border-amber-200/70 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-extrabold uppercase tracking-wider text-stone-500">Average Order Value</span>
                <span class="w-9 h-9 rounded-xl bg-stone-100 text-[#1C140D] flex items-center justify-center text-sm">
                    <i class="fa-solid fa-receipt"></i>
                </span>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-[#1C140D] tracking-tight">
                <?= format_price($kpis['average_order_value']) ?>
            </div>
            <div class="text-xs font-semibold text-stone-500 mt-2">
                Per paid / completed order
            </div>
        </div>
    </div>

    <!-- Row 2: Revenue & Order Volume Charts (7 cols + 5 cols) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left (7 cols): Daily Revenue & Order Trend Combo Chart -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-amber-200/70 p-6 shadow-sm">
            <div class="flex items-center justify-between gap-4 mb-4">
                <div>
                    <h2 class="text-base font-extrabold text-[#1C140D]">
                        <?= $isSingleDay ? 'Hourly Revenue & Order Volume (8 AM – 6 PM)' : 'Daily Revenue & Order Trend' ?>
                    </h2>
                    <p class="text-xs text-stone-500 mt-0.5">Collected cash revenue (₱) vs. order volume</p>
                </div>
            </div>
            <div class="h-72">
                <canvas id="revenueTrendChart"></canvas>
            </div>
        </div>

        <!-- Right (5 cols): Sales Breakdown by Category -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-amber-200/70 p-6 shadow-sm flex flex-col justify-between">
            <div>
                <h2 class="text-base font-extrabold text-[#1C140D]">Sales Breakdown by Category</h2>
                <p class="text-xs text-stone-500 mt-0.5 mb-4">Revenue &amp; % share across menu categories</p>
            </div>
            <?php if (empty($categories)): ?>
                <div class="p-8 rounded-xl bg-[#FAF6F0] text-xs text-stone-500 text-center my-auto">
                    No category sales recorded in this date range.
                </div>
            <?php else: ?>
                <div class="h-52">
                    <canvas id="categoryChart"></canvas>
                </div>
                <div class="mt-4 pt-3 border-t border-stone-100 grid grid-cols-2 gap-2 text-xs">
                    <?php foreach ($categories as $cat): ?>
                        <div class="flex items-center justify-between bg-[#FAF6F0] px-3 py-1.5 rounded-lg">
                            <span class="font-bold text-[#1C140D] truncate"><?= e($cat['category_name']) ?></span>
                            <span class="font-extrabold text-[#EA580C] ml-2"><?= e((string) $cat['share_percent']) ?>%</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Row 3: Operational & Customer Behavior Charts (3 Columns) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- 1. Peak Canteen Hours -->
        <div class="bg-white rounded-2xl border border-amber-200/70 p-6 shadow-sm">
            <h2 class="text-base font-extrabold text-[#1C140D]">Peak Canteen Hours</h2>
            <p class="text-xs text-stone-500 mt-0.5 mb-4">Order volume by hour (8 AM – 6 PM)</p>
            <div class="h-56">
                <canvas id="peakHoursChart"></canvas>
            </div>
        </div>

        <!-- 2. Dine-In vs Takeout Ratio (Doughnut) -->
        <div class="bg-white rounded-2xl border border-amber-200/70 p-6 shadow-sm flex flex-col justify-between">
            <div>
                <h2 class="text-base font-extrabold text-[#1C140D]">Dine-In vs. Takeout Ratio</h2>
                <p class="text-xs text-stone-500 mt-0.5 mb-4">Plan takeout packaging vs. canteen seating</p>
            </div>
            <div class="h-48">
                <canvas id="diningRatioChart"></canvas>
            </div>
            <div class="grid grid-cols-2 gap-2 pt-3 mt-3 border-t border-stone-100 text-xs">
                <div class="bg-[#FAF6F0] px-3 py-2 rounded-xl flex items-center justify-between">
                    <span class="font-bold text-[#1C140D]">Dine-In</span>
                    <span class="font-extrabold text-[#EA580C]"><?= (int) $diningRatio['dine_in_count'] ?> (<?= e((string) $diningRatio['dine_in_percent']) ?>%)</span>
                </div>
                <div class="bg-[#FAF6F0] px-3 py-2 rounded-xl flex items-center justify-between">
                    <span class="font-bold text-[#1C140D]">Takeout</span>
                    <span class="font-extrabold text-[#1C140D]"><?= (int) $diningRatio['takeout_count'] ?> (<?= e((string) $diningRatio['takeout_percent']) ?>%)</span>
                </div>
            </div>
        </div>

        <!-- 3. Order Status & Payment Collection Breakdown -->
        <div class="bg-white rounded-2xl border border-amber-200/70 p-6 shadow-sm">
            <h2 class="text-base font-extrabold text-[#1C140D]">Order &amp; Payment Collection</h2>
            <p class="text-xs text-stone-500 mt-0.5 mb-4">Paid vs. active unpaid vs. cancelled orders</p>
            <div class="h-56">
                <canvas id="statusCollectionChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Row 4: Actionable Kitchen & Menu Tables (2 Columns) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Left: Top 5 Best-Selling Dishes -->
        <div class="bg-white rounded-2xl border border-amber-200/70 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-stone-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-extrabold text-[#1C140D]">Top 5 Best-Selling Dishes</h2>
                    <p class="text-xs text-stone-500 mt-0.5">Highest demand items to keep stocked</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-orange-50 text-[#EA580C]">Best Sellers</span>
            </div>

            <?php if (empty($topDishes)): ?>
                <div class="p-8 text-center text-xs text-stone-500">
                    No dish sales recorded for this date range.
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-[#FAF6F0] text-stone-500 uppercase font-extrabold tracking-wider border-b border-amber-200/50">
                            <tr>
                                <th class="px-5 py-3">Rank</th>
                                <th class="px-5 py-3">Dish</th>
                                <th class="px-5 py-3">Category</th>
                                <th class="px-5 py-3 text-center">Units</th>
                                <th class="px-5 py-3 text-right">Revenue</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            <?php foreach ($topDishes as $idx => $dish): ?>
                                <tr class="hover:bg-[#FAF6F0]/60 transition">
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg font-black text-[11px] <?= $idx === 0 ? 'bg-[#EA580C] text-white' : 'bg-[#FAF6F0] text-[#1C140D] border border-amber-200' ?>">
                                            #<?= $idx + 1 ?>
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 font-bold text-[#1C140D]">
                                        <?= e($dish['dish_name']) ?>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#FAF6F0] text-stone-700 border border-amber-200/60">
                                            <?= e($dish['category_name'] ?? 'Canteen') ?>
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-center font-extrabold text-[#EA580C]">
                                        <?= (int) $dish['total_sold'] ?>
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-extrabold text-[#1C140D]">
                                        <?= format_price($dish['total_revenue']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right: Low-Demand & Cancellation Watchlist -->
        <div class="bg-white rounded-2xl border border-amber-200/70 shadow-sm overflow-hidden flex flex-col justify-between">
            <div>
                <div class="p-5 border-b border-stone-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-extrabold text-[#1C140D]">Low-Demand &amp; Cancellation Watchlist</h2>
                        <p class="text-xs text-stone-500 mt-0.5">Slow-moving active dishes to avoid overcooking</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-stone-100 text-stone-700">Waste Control</span>
                </div>

                <?php if (empty($slowDishes)): ?>
                    <div class="p-8 text-center text-xs text-stone-500">
                        No active products found.
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[#FAF6F0] text-stone-500 uppercase font-extrabold tracking-wider border-b border-amber-200/50">
                                <tr>
                                    <th class="px-5 py-3">Dish Name</th>
                                    <th class="px-5 py-3">Category</th>
                                    <th class="px-5 py-3 text-right">Units Sold</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                <?php foreach ($slowDishes as $dish): ?>
                                    <tr class="hover:bg-[#FAF6F0]/60 transition">
                                        <td class="px-5 py-3 font-bold text-[#1C140D]">
                                            <?= e($dish['dish_name']) ?>
                                        </td>
                                        <td class="px-5 py-3 text-stone-500">
                                            <?= e($dish['category_name'] ?? 'Uncategorized') ?>
                                        </td>
                                        <td class="px-5 py-3 text-right font-extrabold <?= (int) $dish['total_sold'] === 0 ? 'text-rose-600' : 'text-stone-700' ?>">
                                            <?= (int) $dish['total_sold'] ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Cancellation Summary Alert Box -->
            <div class="p-5 bg-[#FAF6F0] border-t border-amber-200/70">
                <div class="p-4 rounded-2xl bg-white border border-rose-200 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-ban"></i>
                        </div>
                        <div>
                            <div class="text-xs font-extrabold uppercase tracking-wider text-rose-700">Cancelled / Abandoned Orders</div>
                            <div class="text-xs text-stone-500 mt-0.5">
                                <strong><?= (int) $kpis['cancelled_count'] ?></strong> cancelled <?= (int) $kpis['cancelled_count'] === 1 ? 'order' : 'orders' ?> in selected range
                            </div>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-[11px] font-bold text-stone-400 uppercase">Lost Value</div>
                        <div class="text-lg font-black text-rose-600"><?= format_price($kpis['cancelled_value']) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js CDN & Initialization -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') return;

    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
    Chart.defaults.color = '#78716C';

    const gridColor = 'rgba(214, 211, 209, 0.45)';
    const trendData = <?= json_encode($revenueTrend) ?>;
    const categoryData = <?= json_encode($categories) ?>;
    const hourlyData = <?= json_encode($hourlyVolume) ?>;
    const diningData = <?= json_encode($diningRatio) ?>;
    const statusData = <?= json_encode($statusBreakdown) ?>;

    // 1. Revenue & Order Trend Combo Chart
    const trendCtx = document.getElementById('revenueTrendChart');
    if (trendCtx) {
        new Chart(trendCtx, {
            data: {
                labels: trendData.labels || [],
                datasets: [
                    {
                        type: 'line',
                        label: 'Collected Cash (₱)',
                        data: trendData.revenue || [],
                        borderColor: '#EA580C',
                        backgroundColor: 'rgba(234, 88, 12, 0.12)',
                        borderWidth: 3,
                        tension: 0.35,
                        fill: true,
                        yAxisID: 'yRevenue',
                        pointRadius: 3,
                        pointBackgroundColor: '#EA580C'
                    },
                    {
                        type: 'bar',
                        label: 'Order Count',
                        data: trendData.orders || [],
                        backgroundColor: 'rgba(28, 20, 13, 0.18)',
                        borderColor: '#1C140D',
                        borderWidth: 1,
                        borderRadius: 6,
                        yAxisID: 'yOrders'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { grid: { display: false } },
                    yRevenue: {
                        type: 'linear',
                        position: 'left',
                        beginAtZero: true,
                        grid: { color: gridColor },
                        ticks: { callback: (v) => '₱' + v }
                    },
                    yOrders: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        grid: { display: false },
                        ticks: { precision: 0 }
                    }
                }
            }
        });
    }

    // 2. Sales Breakdown by Category (Horizontal Bar)
    const catCtx = document.getElementById('categoryChart');
    if (catCtx && categoryData.length > 0) {
        new Chart(catCtx, {
            type: 'bar',
            data: {
                labels: categoryData.map(c => c.category_name),
                datasets: [{
                    label: 'Revenue (₱)',
                    data: categoryData.map(c => c.total_revenue),
                    backgroundColor: ['#EA580C', '#D97706', '#1C140D', '#10B981', '#78716C'],
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, grid: { color: gridColor }, ticks: { callback: (v) => '₱' + v } },
                    y: { grid: { display: false } }
                }
            }
        });
    }

    // 3. Peak Canteen Hours (Bar Chart)
    const peakCtx = document.getElementById('peakHoursChart');
    if (peakCtx) {
        const counts = hourlyData.map(h => h.order_count);
        const maxCount = Math.max(0, ...counts);
        new Chart(peakCtx, {
            type: 'bar',
            data: {
                labels: hourlyData.map(h => h.label),
                datasets: [{
                    label: 'Orders',
                    data: counts,
                    backgroundColor: counts.map(c => (maxCount > 0 && c === maxCount) ? '#EA580C' : '#1C140D'),
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, grid: { color: gridColor }, ticks: { precision: 0 } }
                }
            }
        });
    }

    // 4. Dine-In vs Takeout Ratio (Doughnut)
    const diningCtx = document.getElementById('diningRatioChart');
    if (diningCtx) {
        const hasOrders = (diningData.total_count || 0) > 0;
        new Chart(diningCtx, {
            type: 'doughnut',
            data: {
                labels: ['Dine-In', 'Takeout'],
                datasets: [{
                    data: hasOrders ? [diningData.dine_in_count, diningData.takeout_count] : [1, 0],
                    backgroundColor: hasOrders ? ['#EA580C', '#1C140D'] : ['#E7E5E4', '#E7E5E4'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { weight: 'bold' } } }
                }
            }
        });
    }

    // 5. Order Status & Payment Collection Breakdown
    const statusCtx = document.getElementById('statusCollectionChart');
    if (statusCtx) {
        new Chart(statusCtx, {
            type: 'bar',
            data: {
                labels: ['Completed (Paid)', 'Active (Unpaid)', 'Cancelled'],
                datasets: [{
                    label: 'Orders',
                    data: [
                        statusData.paid_count || 0,
                        statusData.unpaid_active_count || 0,
                        statusData.cancelled_count || 0
                    ],
                    backgroundColor: ['#10B981', '#D97706', '#78716C'],
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, grid: { color: gridColor }, ticks: { precision: 0 } }
                }
            }
        });
    }
})();
</script>

<!-- Z-Reading / End-of-Shift Cash Drawer Reconciliation Modal -->
<div id="zReadingModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1C140D]/60 backdrop-blur-sm">
    <div id="zReadingSheet" class="bg-white rounded-3xl border border-amber-200 shadow-2xl w-full max-w-lg p-6 sm:p-8 space-y-5">
        <div class="flex items-start justify-between gap-4 border-b border-stone-100 pb-4">
            <div>
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#EA580C]">End-of-Shift Reconciliation</span>
                <h2 class="text-xl font-black text-[#1C140D]">Daily Z-Reading Report</h2>
                <p class="text-xs text-stone-500 mt-0.5">Date: <span id="zr-date"><?= e($zReading['date'] ?? date('Y-m-d')) ?></span></p>
            </div>
            <button type="button" onclick="closeZReadingModal()" class="no-print w-9 h-9 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-600 flex items-center justify-center cursor-pointer" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="space-y-2.5 text-xs bg-[#FAF6F0] p-4 rounded-2xl border border-amber-200/70">
            <div class="flex justify-between">
                <span class="font-semibold text-stone-600">Total Paid Cash Orders</span>
                <span class="font-extrabold text-[#1C140D]" id="zr-paid-count"><?= (int) ($zReading['paid_orders_count'] ?? 0) ?></span>
            </div>
            <div class="flex justify-between">
                <span class="font-semibold text-stone-600">Total Collected Kiosk Cash</span>
                <span class="font-extrabold text-[#EA580C]" id="zr-collected-cash"><?= format_price($zReading['collected_cash'] ?? 0) ?></span>
            </div>
            <div class="flex justify-between pt-2 border-t border-amber-200/60">
                <span class="font-semibold text-stone-600">Uncollected Active Orders</span>
                <span class="font-bold text-amber-700" id="zr-unpaid"><?= (int) ($zReading['unpaid_active_count'] ?? 0) ?> (<?= format_price($zReading['unpaid_active_value'] ?? 0) ?>)</span>
            </div>
            <div class="flex justify-between">
                <span class="font-semibold text-stone-600">Cancelled Orders</span>
                <span class="font-bold text-rose-600" id="zr-cancelled"><?= (int) ($zReading['cancelled_count'] ?? 0) ?> (<?= format_price($zReading['cancelled_value'] ?? 0) ?>)</span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div>
                <label for="zr-float" class="block font-extrabold uppercase tracking-wider text-stone-600 mb-1">Opening Cash Float (₱)</label>
                <input type="number" step="0.01" min="0" id="zr-float" value="0.00" oninput="recalcZReading()" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-bold text-sm text-[#1C140D] focus:outline-none focus:ring-2 focus:ring-[#EA580C]">
            </div>
            <div>
                <label for="zr-actual" class="block font-extrabold uppercase tracking-wider text-stone-600 mb-1">Actual Counted Cash (₱)</label>
                <input type="number" step="0.01" min="0" id="zr-actual" value="0.00" oninput="recalcZReading()" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-bold text-sm text-[#1C140D] focus:outline-none focus:ring-2 focus:ring-[#EA580C]">
            </div>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-stone-200 space-y-2 text-sm">
            <div class="flex justify-between">
                <span class="font-bold text-stone-600">Expected Drawer Cash</span>
                <span class="font-black text-[#1C140D]" id="zr-expected">₱0.00</span>
            </div>
            <div class="flex justify-between pt-2 border-t border-stone-100">
                <span class="font-bold text-stone-600">Variance (Over / Short)</span>
                <span class="font-black" id="zr-variance">₱0.00</span>
            </div>
        </div>

        <div class="no-print flex items-center justify-end gap-2 pt-2">
            <button type="button" onclick="closeZReadingModal()" class="px-4 py-2.5 rounded-xl border border-stone-300 text-stone-700 font-bold text-xs hover:bg-stone-50 cursor-pointer">Close</button>
            <button type="button" onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-[#1C140D] hover:bg-stone-800 text-white font-extrabold text-xs flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-print text-[#EA580C]"></i>
                <span>Print Z-Reading</span>
            </button>
        </div>
    </div>
</div>

<style>
@media print {
    body * { visibility: hidden !important; }
    #zReadingSheet, #zReadingSheet * { visibility: visible !important; }
    #zReadingSheet {
        position: fixed;
        left: 0;
        top: 0;
        width: 100%;
        max-width: 80mm;
        box-shadow: none !important;
        border: none !important;
        padding: 12px !important;
    }
    .no-print { display: none !important; }
}
</style>

<script>
let __zrCollectedCash = <?= json_encode((float) ($zReading['collected_cash'] ?? 0)) ?>;
function openZReadingModal() {
    document.getElementById('zReadingModal').classList.remove('hidden');
    recalcZReading();
    fetch('/staff/analytics/z-reading', { headers: { 'Accept': 'application/json' } })
        .then(r => r.ok ? r.json() : null)
        .then(data => {
            if (!data || !data.z_reading) return;
            const z = data.z_reading;
            __zrCollectedCash = Number(z.collected_cash) || 0;
            document.getElementById('zr-date').textContent = z.date;
            document.getElementById('zr-paid-count').textContent = z.paid_orders_count;
            document.getElementById('zr-collected-cash').textContent = '₱' + __zrCollectedCash.toFixed(2);
            document.getElementById('zr-unpaid').textContent = z.unpaid_active_count + ' (₱' + Number(z.unpaid_active_value).toFixed(2) + ')';
            document.getElementById('zr-cancelled').textContent = z.cancelled_count + ' (₱' + Number(z.cancelled_value).toFixed(2) + ')';
            recalcZReading();
        })
        .catch(() => {});
}
function closeZReadingModal() {
    document.getElementById('zReadingModal').classList.add('hidden');
}
function recalcZReading() {
    const floatVal = parseFloat(document.getElementById('zr-float').value) || 0;
    const actualVal = parseFloat(document.getElementById('zr-actual').value) || 0;
    const expected = floatVal + __zrCollectedCash;
    const variance = actualVal - expected;
    document.getElementById('zr-expected').textContent = '₱' + expected.toFixed(2);
    const varEl = document.getElementById('zr-variance');
    varEl.textContent = (variance >= 0 ? '+₱' : '-₱') + Math.abs(variance).toFixed(2);
    varEl.className = 'font-black ' + (Math.abs(variance) < 0.01 ? 'text-emerald-600' : (variance > 0 ? 'text-sky-600' : 'text-rose-600'));
}
</script>
