<div class="min-h-screen bg-[#FAF6F0] text-[#1C140D] flex flex-col">
    <!-- Espresso Monitor Header -->
    <header class="bg-[#1C140D] text-white border-b border-stone-800 px-6 sm:px-10 py-4 flex items-center justify-between">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-[#EA580C] flex items-center justify-center text-white text-xl shadow">
                <i class="fa-solid fa-utensils"></i>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-black tracking-tight">Meal <span class="text-[#EA580C]">&amp;</span> Deal Food Hub</h1>
                <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Counter Queue Status Monitor</p>
            </div>
        </div>

        <div class="text-right">
            <div id="display-clock" class="text-2xl sm:text-3xl font-black font-mono text-white tracking-wider"><?= date('h:i:s A') ?></div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-400 flex items-center justify-end gap-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>Live Auto-Updating</span>
            </div>
        </div>
    </header>

    <!-- Two Bold Columns -->
    <div class="flex-1 grid grid-cols-1 lg:grid-cols-2 gap-6 p-6 sm:p-8 max-w-[1600px] w-full mx-auto">
        <!-- Left Column: NOW PREPARING -->
        <section class="bg-white rounded-3xl border border-amber-200/80 shadow-sm flex flex-col overflow-hidden">
            <div class="bg-amber-50 border-b border-amber-200/80 px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="w-3.5 h-3.5 rounded-full bg-amber-500"></span>
                    <h2 class="text-xl sm:text-2xl font-black tracking-tight text-[#1C140D]">NOW PREPARING</h2>
                </div>
                <span id="preparing-count" class="px-3 py-1 rounded-full text-xs font-extrabold bg-amber-200/70 text-amber-900">
                    <?= count($preparingOrders) ?>
                </span>
            </div>
            <div id="preparing-grid" class="p-6 grid grid-cols-2 sm:grid-cols-3 gap-4 content-start flex-1">
                <?php if (empty($preparingOrders)): ?>
                    <div class="col-span-full text-center py-16 text-stone-400 text-sm font-semibold">
                        No orders currently preparing.
                    </div>
                <?php else: ?>
                    <?php foreach ($preparingOrders as $ord): ?>
                        <?php $isDineIn = ($ord['dining_type'] ?? 'takeout') === 'dine_in'; ?>
                        <div class="p-4 rounded-2xl bg-[#FAF6F0] border border-amber-200/80 text-center space-y-1.5">
                            <div class="text-2xl sm:text-3xl font-black font-mono text-[#1C140D]">#<?= e($ord['order_number']) ?></div>
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase tracking-wider <?= $isDineIn ? 'bg-orange-100 text-[#EA580C]' : 'bg-stone-800 text-white' ?>">
                                <?= $isDineIn ? 'Dine-In' : 'Takeout' ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- Right Column: READY FOR PICKUP -->
        <section class="bg-white rounded-3xl border-2 border-[#EA580C] shadow-sm flex flex-col overflow-hidden">
            <div class="bg-[#EA580C] text-white px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="w-3.5 h-3.5 rounded-full bg-emerald-300 animate-ping"></span>
                    <h2 class="text-xl sm:text-2xl font-black tracking-tight">READY FOR PICKUP</h2>
                </div>
                <span id="ready-count" class="px-3 py-1 rounded-full text-xs font-extrabold bg-white text-[#EA580C]">
                    <?= count($readyOrders) ?>
                </span>
            </div>
            <div id="ready-grid" class="p-6 grid grid-cols-2 sm:grid-cols-3 gap-4 content-start flex-1">
                <?php if (empty($readyOrders)): ?>
                    <div class="col-span-full text-center py-16 text-stone-400 text-sm font-semibold">
                        No orders ready for pickup yet.
                    </div>
                <?php else: ?>
                    <?php foreach ($readyOrders as $ord): ?>
                        <?php $isDineIn = ($ord['dining_type'] ?? 'takeout') === 'dine_in'; ?>
                        <div class="p-5 rounded-2xl bg-emerald-50 border-2 border-emerald-500 text-center space-y-2 shadow-sm">
                            <div class="text-3xl sm:text-4xl font-black font-mono text-[#1C140D]">#<?= e($ord['order_number']) ?></div>
                            <span class="inline-block px-3 py-0.5 rounded-full text-xs font-extrabold uppercase tracking-wider <?= $isDineIn ? 'bg-[#EA580C] text-white' : 'bg-[#1C140D] text-white' ?>">
                                <?= $isDineIn ? 'Dine-In' : 'Takeout' ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<script>
(function () {
    const clockEl = document.getElementById('display-clock');
    const prepGrid = document.getElementById('preparing-grid');
    const readyGrid = document.getElementById('ready-grid');
    const prepCount = document.getElementById('preparing-count');
    const readyCount = document.getElementById('ready-count');

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function updateClock() {
        if (!clockEl) return;
        const now = new Date();
        clockEl.textContent = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }
    setInterval(updateClock, 1000);

    function renderBoard(data) {
        const prep = data.preparing || [];
        const ready = data.ready || [];

        if (prepCount) prepCount.textContent = prep.length;
        if (readyCount) readyCount.textContent = ready.length;

        if (prepGrid) {
            prepGrid.innerHTML = prep.length === 0
                ? '<div class="col-span-full text-center py-16 text-stone-400 text-sm font-semibold">No orders currently preparing.</div>'
                : prep.map((o) => {
                    const isDineIn = o.dining_type === 'dine_in';
                    return `
                        <div class="p-4 rounded-2xl bg-[#FAF6F0] border border-amber-200/80 text-center space-y-1.5">
                            <div class="text-2xl sm:text-3xl font-black font-mono text-[#1C140D]">#${escapeHtml(o.order_number)}</div>
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase tracking-wider ${isDineIn ? 'bg-orange-100 text-[#EA580C]' : 'bg-stone-800 text-white'}">
                                ${isDineIn ? 'Dine-In' : 'Takeout'}
                            </span>
                        </div>
                    `;
                }).join('');
        }

        if (readyGrid) {
            readyGrid.innerHTML = ready.length === 0
                ? '<div class="col-span-full text-center py-16 text-stone-400 text-sm font-semibold">No orders ready for pickup yet.</div>'
                : ready.map((o) => {
                    const isDineIn = o.dining_type === 'dine_in';
                    return `
                        <div class="p-5 rounded-2xl bg-emerald-50 border-2 border-emerald-500 text-center space-y-2 shadow-sm">
                            <div class="text-3xl sm:text-4xl font-black font-mono text-[#1C140D]">#${escapeHtml(o.order_number)}</div>
                            <span class="inline-block px-3 py-0.5 rounded-full text-xs font-extrabold uppercase tracking-wider ${isDineIn ? 'bg-[#EA580C] text-white' : 'bg-[#1C140D] text-white'}">
                                ${isDineIn ? 'Dine-In' : 'Takeout'}
                            </span>
                        </div>
                    `;
                }).join('');
        }
    }

    setInterval(async () => {
        try {
            const res = await fetch('/display/poll', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            renderBoard(data);
        } catch (e) {
            // Silent retry on next interval
        }
    }, 5000);
})();
</script>
