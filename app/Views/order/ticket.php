<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 md:py-12">
    <div class="bg-white rounded-3xl border border-stone-200/80 shadow-md p-6 sm:p-10 space-y-8">
        <!-- Top Ticket Header -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center pb-8 border-b border-stone-100">
            <div class="text-center md:text-left space-y-3">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-50 text-emerald-700 uppercase tracking-wider">
                    <i class="fa-solid fa-circle-check"></i>
                    Order Placed Successfully
                </span>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-[#1C140D] tracking-tight">
                    Queue Ticket
                </h1>
                <p class="text-sm text-stone-600">
                    Present your Queue Number at the counter to pay cash and claim your meal.
                </p>

                <div class="flex flex-wrap items-center justify-center md:justify-start gap-2 pt-1">
                    <?php $isDineIn = ($order['dining_type'] ?? 'takeout') === 'dine_in'; ?>
                    <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-extrabold uppercase tracking-wider <?= $isDineIn ? 'bg-orange-100 text-[#EA580C]' : 'bg-stone-900 text-white' ?>">
                        <i class="fa-solid <?= $isDineIn ? 'fa-utensils' : 'fa-bag-shopping' ?>"></i>
                        <span><?= $isDineIn ? 'Dine-In' : 'Takeout' ?></span>
                    </span>

                    <?php $isPaid = $order['payment_status'] === 'paid'; ?>
                    <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-extrabold uppercase tracking-wider border <?= $isPaid ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' ?>">
                        <span class="w-2 h-2 rounded-full <?= $isPaid ? 'bg-emerald-500' : 'bg-amber-500' ?>"></span>
                        <span><?= $isPaid ? 'Paid' : 'Unpaid — Pay at Counter' ?></span>
                    </span>
                </div>
            </div>

            <!-- Queue Number & Tracking Token Box -->
            <div class="p-6 bg-gradient-to-tr from-amber-50 to-orange-50 border-2 border-orange-200 rounded-3xl text-center space-y-2">
                <div class="text-xs font-extrabold text-[#EA580C] uppercase tracking-widest">Queue / Order Number</div>
                <div class="text-4xl sm:text-5xl font-black text-[#1C140D] tracking-wider font-mono">
                    #<?= e($order['order_number']) ?>
                </div>
                <div class="text-xs font-bold text-stone-600 pt-1">
                    Tracking Token: <span class="font-mono bg-white px-2.5 py-1 rounded-lg border border-orange-200 text-[#1C140D]"><?= e($trackingToken) ?></span>
                </div>
                <div class="text-[11px] text-stone-400">
                    Placed on <?= date('M d, Y - h:i A', strtotime($order['created_at'])) ?>
                </div>
            </div>
        </div>

        <!-- 4-Step Live Status Progress Bar -->
        <?php $status = $order['order_status']; ?>
        <?php if ($status !== 'cancelled'): ?>
            <?php
                $steps = [
                    'pending' => 'Pending',
                    'confirmed' => 'Confirmed',
                    'preparing' => 'Preparing',
                    'ready' => 'Ready for Pickup',
                ];
                $stepKeys = array_keys($steps);
                $currentIndex = ($status === 'completed') ? 3 : array_search($status, $stepKeys, true);
                if ($currentIndex === false) {
                    $currentIndex = 0;
                }
            ?>
            <div class="py-2">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-stone-500">Live Order Progress</h2>
                    <span class="text-xs font-bold text-[#EA580C]">
                        <?= e(\App\Models\Order::CUSTOMER_STATUS_LABELS[$status] ?? ucwords($status)) ?>
                    </span>
                </div>
                <div class="grid grid-cols-4 gap-2 sm:gap-4 text-center">
                    <?php foreach ($steps as $key => $label): ?>
                        <?php
                            $stepIdx = array_search($key, $stepKeys, true);
                            $isDone = $stepIdx <= $currentIndex;
                            $isCurrent = $stepIdx === $currentIndex && $status !== 'completed';
                        ?>
                        <div class="flex flex-col items-center">
                            <div class="w-11 h-11 rounded-full flex items-center justify-center font-extrabold text-sm mb-2 transition-all <?= $isCurrent ? 'bg-[#EA580C] text-white ring-4 ring-orange-200 shadow-md scale-110' : ($isDone ? 'bg-emerald-600 text-white' : 'bg-stone-100 text-stone-400') ?>">
                                <?php if ($isDone && !$isCurrent): ?>
                                    <i class="fa-solid fa-check text-xs"></i>
                                <?php else: ?>
                                    <?= ($stepIdx + 1) ?>
                                <?php endif; ?>
                            </div>
                            <span class="text-xs font-bold leading-tight <?= $isCurrent ? 'text-[#EA580C]' : ($isDone ? 'text-[#1C140D]' : 'text-stone-400') ?>">
                                <?= $label ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="p-4 bg-rose-50 border border-rose-200 rounded-2xl text-rose-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-circle-xmark text-rose-600 text-lg"></i>
                <span>This order was cancelled. Please speak with canteen staff if you need assistance.</span>
            </div>
        <?php endif; ?>

        <!-- Itemized Receipt -->
        <div class="border-t border-stone-100 pt-6">
            <h2 class="text-xs font-extrabold text-stone-500 uppercase tracking-wider mb-3">Itemized Receipt</h2>
            <div class="divide-y divide-stone-100 border-t border-b border-stone-100">
                <?php foreach ($items as $item): ?>
                    <div class="py-3 flex justify-between items-start gap-4 text-sm">
                        <div>
                            <div>
                                <span class="font-extrabold text-[#1C140D]"><?= (int) $item['quantity'] ?>x</span>
                                <span class="font-bold text-stone-800 ml-1"><?= e($item['product_name']) ?></span>
                                <span class="text-xs text-stone-400 ml-1">(<?= format_price($item['unit_price']) ?> each)</span>
                            </div>
                            <?php if (!empty($item['item_notes'])): ?>
                                <div class="text-xs text-[#EA580C] font-semibold mt-0.5"><?= e($item['item_notes']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="font-extrabold text-[#1C140D] whitespace-nowrap">
                            <?= format_price($item['subtotal']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($order['notes'])): ?>
                <div class="mt-4 p-3.5 rounded-2xl bg-[#FAF6F0] border border-amber-200/70 text-xs text-stone-700">
                    <span class="font-extrabold uppercase tracking-wider text-stone-500 block mb-0.5">Order Notes</span>
                    <?= e($order['notes']) ?>
                </div>
            <?php endif; ?>

            <div class="mt-4 pt-4 flex justify-between items-baseline">
                <span class="text-base font-extrabold text-[#1C140D]">Total Amount</span>
                <span class="text-3xl font-black text-[#EA580C]"><?= format_price($order['total_amount']) ?></span>
            </div>
        </div>

        <!-- Bottom Actions -->
        <div class="pt-4 border-t border-stone-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-3">
                <button type="button" onclick="window.print()" class="px-5 py-3 rounded-2xl bg-[#1C140D] hover:bg-stone-800 text-white font-bold text-sm shadow transition flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-print text-xs"></i>
                    <span>Print Ticket</span>
                </button>
                <a href="/track?token=<?= urlencode($trackingToken) ?>" class="px-5 py-3 rounded-2xl bg-white hover:bg-stone-50 text-[#1C140D] border border-stone-200 font-bold text-sm transition flex items-center gap-2">
                    <i class="fa-solid fa-arrows-rotate text-xs text-[#EA580C]"></i>
                    <span>Refresh Status</span>
                </a>
            </div>

            <a href="/order/dining" class="px-6 py-3.5 rounded-2xl bg-[#EA580C] hover:bg-orange-700 text-white font-extrabold text-sm shadow-lg shadow-orange-600/20 transition flex items-center gap-2">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Start New Order</span>
            </a>
        </div>
    </div>
</div>
<script>
    window.__KIOSK_IDLE_SECONDS__ = <?= (int) setting('kiosk_idle_seconds', 45) ?>;
    window.__KIOSK_IDLE_CSRF__ = <?= json_encode(csrf_token()) ?>;
</script>
<script src="/assets/js/kiosk-idle.js"></script>

<!-- Dedicated 58mm / 80mm Thermal Receipt Slip -->
<div id="thermal-ticket-slip" class="hidden print:block">
    <div style="width:100%;max-width:76mm;margin:0 auto;font-family:monospace;color:#000;background:#fff;font-size:12px;line-height:1.4;">
        <div style="text-align:center;border-bottom:1px dashed #000;padding-bottom:8px;margin-bottom:8px;">
            <div style="font-size:15px;font-weight:900;text-transform:uppercase;">Meal &amp; Deal Food Hub</div>
            <div style="font-size:11px;">Self-Order Queue Ticket</div>
            <div style="font-size:28px;font-weight:900;letter-spacing:1px;margin:6px 0;">#<?= e($order['order_number']) ?></div>
            <div style="font-size:12px;font-weight:700;text-transform:uppercase;">
                <?= ($order['dining_type'] ?? 'takeout') === 'dine_in' ? 'DINE-IN' : 'TAKEOUT / PICKUP' ?>
            </div>
            <div style="font-size:10px;margin-top:4px;"><?= date('M d, Y h:i A', strtotime($order['created_at'])) ?></div>
        </div>

        <div style="border-bottom:1px dashed #000;padding-bottom:8px;margin-bottom:8px;">
            <?php foreach ($items as $item): ?>
                <div style="display:flex;justify-content:space-between;font-weight:700;">
                    <span><?= (int) $item['quantity'] ?>x <?= e($item['product_name']) ?></span>
                    <span><?= format_price($item['subtotal']) ?></span>
                </div>
                <?php if (!empty($item['item_notes'])): ?>
                    <div style="font-size:10px;padding-left:10px;margin-bottom:3px;">* <?= e($item['item_notes']) ?></div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($order['notes'])): ?>
            <div style="border-bottom:1px dashed #000;padding-bottom:6px;margin-bottom:8px;font-size:11px;">
                <strong>Notes:</strong> <?= e($order['notes']) ?>
            </div>
        <?php endif; ?>

        <div style="display:flex;justify-content:space-between;font-size:14px;font-weight:900;margin-bottom:8px;">
            <span>TOTAL CASH DUE</span>
            <span><?= format_price($order['total_amount']) ?></span>
        </div>

        <div style="text-align:center;font-size:10px;border-top:1px dashed #000;padding-top:6px;">
            <div>Token: <?= e($trackingToken) ?></div>
            <div style="margin-top:4px;"><?= e(setting('receipt_footer', 'Present this queue number at the counter to pay cash.')) ?></div>
        </div>
    </div>
</div>

<style>
@media print {
    header, footer, nav, #kiosk-idle-modal, #toast-container { display: none !important; }
    body * { visibility: hidden !important; }
    #thermal-ticket-slip, #thermal-ticket-slip * { visibility: visible !important; }
    #thermal-ticket-slip {
        display: block !important;
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
}
</style>
