<div class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 md:py-12">
    <!-- Header -->
    <div class="mb-8">
        <a href="/kiosk" class="inline-flex items-center gap-2 text-sm font-bold text-stone-600 hover:text-[#EA580C] mb-2 transition">
            <i class="fa-solid fa-arrow-left text-xs"></i>
            <span>Back to Kiosk Menu</span>
        </a>
        <h1 class="text-3xl font-extrabold text-[#1C140D] tracking-tight">Review &amp; Checkout</h1>
        <p class="text-sm text-stone-500 mt-1">Confirm your dining preference and order details—no name or phone number required.</p>
    </div>

    <form action="/checkout" method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <?= csrf_field() ?>

        <!-- Left Column: Dining Preference, Notes & Payment Method -->
        <div class="lg:col-span-7 bg-white rounded-3xl border border-stone-200/80 shadow-sm p-6 sm:p-8 space-y-6">
            <!-- Read-only Dining Preference Badge -->
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-stone-600">Dining Preference</span>
                    <a href="/order/dining" class="text-xs font-bold text-[#EA580C] hover:underline">Change</a>
                </div>
                <div class="p-4 rounded-2xl bg-[#FAF6F0] border border-amber-200/80 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-xl bg-[#EA580C] text-white flex items-center justify-center text-lg">
                            <i class="fa-solid <?= ($diningType ?? 'takeout') === 'dine_in' ? 'fa-utensils' : 'fa-bag-shopping' ?>"></i>
                        </div>
                        <div>
                            <div class="font-extrabold text-[#1C140D] text-base">
                                <?= e(\App\Models\Order::formatDiningType($diningType ?? 'takeout')) ?>
                            </div>
                            <div class="text-xs text-stone-500">
                                <?= ($diningType ?? 'takeout') === 'dine_in' ? 'Eat inside the canteen dining area' : 'Packed to go at the pickup counter' ?>
                            </div>
                        </div>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase bg-orange-100 text-[#EA580C]">
                        <?= ($diningType ?? 'takeout') === 'dine_in' ? 'Dine-In' : 'Takeout' ?>
                    </span>
                </div>
            </div>

            <!-- Optional Order Notes -->
            <div>
                <label for="notes" class="block text-xs font-extrabold uppercase tracking-wider text-stone-700 mb-2">
                    Order Notes / Special Requests (Optional)
                </label>
                <textarea
                    id="notes"
                    name="notes"
                    rows="3"
                    placeholder="e.g. Extra utensils, separate gravy, extra napkins..."
                    class="w-full px-4 py-3 rounded-2xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-[#EA580C] text-sm font-medium bg-white"
                ></textarea>
            </div>

            <!-- Locked Payment Method Card -->
            <div class="pt-4 border-t border-stone-100">
                <span class="block text-xs font-extrabold uppercase tracking-wider text-stone-700 mb-2">
                    Payment Method
                </span>
                <div class="p-4 rounded-2xl border-2 border-[#EA580C] bg-orange-50/50 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-xl bg-[#EA580C] text-white flex items-center justify-center font-bold text-lg shrink-0">
                            <i class="fa-solid fa-money-bill-wave text-base"></i>
                        </div>
                        <div>
                            <div class="font-extrabold text-[#1C140D] text-sm">Cash on Counter Pickup</div>
                            <div class="text-xs text-stone-600">Pay cash directly to our cashier using your Queue Number.</div>
                        </div>
                    </div>
                    <span class="text-xs font-extrabold text-[#EA580C] bg-orange-200/70 px-3 py-1 rounded-full shrink-0">
                        Locked
                    </span>
                </div>
            </div>
        </div>

        <!-- Right Column: Order Summary & Submit -->
        <div class="lg:col-span-5 bg-white rounded-3xl border border-stone-200/80 shadow-sm p-6 sm:p-8 space-y-6 sticky top-24">
            <h2 class="text-lg font-extrabold text-[#1C140D] border-b border-stone-100 pb-3">Order Summary</h2>

            <div class="divide-y divide-stone-100 max-h-72 overflow-y-auto pr-1">
                <?php foreach ($cartItems as $item): ?>
                    <div class="py-3 flex items-start justify-between gap-3 text-sm">
                        <div>
                            <div>
                                <span class="font-extrabold text-[#1C140D]"><?= (int) $item['quantity'] ?>x</span>
                                <span class="font-bold text-stone-800 ml-1"><?= e($item['name']) ?></span>
                            </div>
                            <?php if (!empty($item['item_notes'])): ?>
                                <div class="text-xs text-[#EA580C] font-semibold mt-0.5"><?= e($item['item_notes']) ?></div>
                            <?php endif; ?>
                            <div class="text-xs text-stone-400 mt-0.5"><?= format_price($item['price']) ?> each</div>
                        </div>
                        <div class="font-extrabold text-[#1C140D] whitespace-nowrap">
                            <?= format_price($item['subtotal']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="border-t border-stone-100 pt-4 space-y-2 text-sm">
                <div class="flex justify-between text-stone-600">
                    <span>Dining Option</span>
                    <span class="font-bold text-[#1C140D]"><?= e(\App\Models\Order::formatDiningType($diningType ?? 'takeout')) ?></span>
                </div>
                <div class="flex justify-between items-baseline pt-2 border-t border-stone-100">
                    <span class="text-base font-extrabold text-[#1C140D]">Total to Pay</span>
                    <span class="text-2xl font-black text-[#EA580C]"><?= format_price($total) ?></span>
                </div>
            </div>

            <button
                type="submit"
                class="w-full py-4 px-6 rounded-2xl bg-[#EA580C] hover:bg-orange-700 text-white font-extrabold text-base shadow-xl shadow-orange-600/25 transition-all hover:-translate-y-0.5 flex items-center justify-center gap-2 cursor-pointer"
            >
                <span>Confirm &amp; Place Pickup Order</span>
                <i class="fa-solid fa-arrow-right text-sm"></i>
            </button>

            <div class="text-center text-xs text-stone-400 leading-relaxed">
                You will receive a Queue Number on the next screen to present at the counter.
            </div>
        </div>
    </form>
</div>
<script>
    window.__KIOSK_IDLE_SECONDS__ = <?= (int) setting('kiosk_idle_seconds', 45) ?>;
    window.__KIOSK_IDLE_CSRF__ = <?= json_encode(csrf_token()) ?>;
</script>
<script src="/assets/js/kiosk-idle.js"></script>
