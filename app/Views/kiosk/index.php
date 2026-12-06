<div class="min-h-screen bg-[#FAF6F0] text-[#1C140D] flex flex-col pb-28">
    <!-- Clean Kiosk Header (No Dine-In / Takeout toggle pill) -->
    <header class="bg-white border-b border-amber-200/70 shadow-sm sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#EA580C] flex items-center justify-center text-white shadow-md shadow-orange-600/20">
                    <i class="fa-solid fa-utensils text-lg"></i>
                </div>
                <div>
                    <span class="font-extrabold text-lg sm:text-xl tracking-tight text-[#1C140D]">
                        Meal <span class="text-[#EA580C]">&amp;</span> Deal
                    </span>
                    <span class="block text-[11px] font-bold text-amber-700 uppercase tracking-wider">Self-Order Kiosk</span>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <a href="/order/dining" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#FAF6F0] hover:bg-orange-50 text-[#1C140D] border border-stone-200 font-bold text-xs sm:text-sm transition">
                    <i class="fa-solid fa-arrows-rotate text-[#EA580C]"></i>
                    <span>Change Dining</span>
                </a>
                <a href="/track" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white hover:bg-stone-50 text-stone-700 border border-stone-200 font-bold text-xs sm:text-sm transition">
                    <i class="fa-solid fa-receipt text-[#EA580C]"></i>
                    <span class="hidden sm:inline">Track Order</span>
                </a>
                <form action="/kiosk/exit" method="POST" class="inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#1C140D] hover:bg-stone-800 text-white font-bold text-xs sm:text-sm transition cursor-pointer">
                        <i class="fa-solid fa-house text-xs"></i>
                        <span class="hidden sm:inline">Exit to Home</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- Kiosk Main Body: Left Vertical Category Rail + 3-Column Dish Grid -->
    <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 flex-1 flex flex-col md:flex-row gap-6">
        <!-- Left Vertical Category Rail -->
        <aside class="md:w-56 lg:w-64 shrink-0">
            <div class="bg-white rounded-3xl border border-stone-200/80 shadow-sm p-3 md:sticky md:top-24 flex md:flex-col gap-2 overflow-x-auto md:overflow-visible">
                <button
                    type="button"
                    data-category-filter="all"
                    class="kiosk-cat-btn active flex items-center gap-3 px-4 py-3.5 rounded-2xl font-extrabold text-sm whitespace-nowrap transition-all bg-[#EA580C] text-white shadow-md shadow-orange-600/20 cursor-pointer"
                >
                    <i class="fa-solid fa-border-all text-base w-5 text-center"></i>
                    <span>All Items</span>
                </button>

                <?php foreach ($categories as $cat): ?>
                    <?php
                        $catIcon = match (strtolower($cat['name'])) {
                            'rice meals' => 'fa-bowl-rice',
                            'viands' => 'fa-drumstick-bite',
                            'snacks' => 'fa-cookie-bite',
                            'drinks' => 'fa-mug-hot',
                            default => 'fa-utensils',
                        };
                    ?>
                    <button
                        type="button"
                        data-category-filter="<?= (int) $cat['id'] ?>"
                        class="kiosk-cat-btn flex items-center gap-3 px-4 py-3.5 rounded-2xl font-bold text-sm whitespace-nowrap transition-all bg-[#FAF6F0] hover:bg-orange-50 text-[#1C140D] cursor-pointer"
                    >
                        <i class="fa-solid <?= $catIcon ?> text-base w-5 text-center text-[#EA580C]"></i>
                        <span><?= e($cat['name']) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </aside>

        <!-- 3-Column Dish Grid -->
        <section class="flex-1">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h1 id="kiosk-category-title" class="text-2xl sm:text-3xl font-extrabold text-[#1C140D] tracking-tight">All Items</h1>
                    <p class="text-sm text-stone-500">Tap <strong>+ Add</strong> for quick order or <strong>Customize</strong> for add-ons &amp; prep notes</p>
                </div>
            </div>

            <?php if (empty($products)): ?>
                <div class="bg-white rounded-3xl border border-stone-200 p-12 text-center text-stone-500">
                    No dishes are currently available. Please check back shortly.
                </div>
            <?php else: ?>
                <div id="kiosk-dish-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    <?php foreach ($products as $product): ?>
                        <?php
                            $isAvailable = (int) ($product['is_available'] ?? 1) === 1;
                            $catName = strtolower($product['category_name'] ?? '');
                            $prodIcon = str_contains($catName, 'drink') ? 'fa-mug-hot' : (str_contains($catName, 'snack') ? 'fa-cookie-bite' : (str_contains($catName, 'rice') ? 'fa-bowl-rice' : 'fa-bowl-food'));
                        ?>
                        <article
                            class="kiosk-dish-card bg-white rounded-3xl border border-stone-200/80 shadow-sm transition-all flex flex-col overflow-hidden <?= $isAvailable ? 'hover:shadow-lg' : 'opacity-75' ?>"
                            data-category-id="<?= (int) ($product['category_id'] ?? 0) ?>"
                        >
                            <!-- Dish Image / Icon -->
                            <div class="h-44 bg-gradient-to-tr from-amber-100 to-orange-50 flex items-center justify-center relative overflow-hidden">
                                <?php if (!empty($product['image'])): ?>
                                    <img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>" class="w-full h-full object-cover <?= $isAvailable ? '' : 'grayscale' ?>">
                                <?php else: ?>
                                    <i class="fa-solid <?= $prodIcon ?> text-5xl text-[#EA580C]/65"></i>
                                <?php endif; ?>

                                <?php if (!empty($product['category_name'])): ?>
                                    <span class="absolute top-3 left-3 bg-white/95 backdrop-blur-sm text-[#1C140D] text-xs font-extrabold px-3 py-1 rounded-full shadow-sm">
                                        <?= e($product['category_name']) ?>
                                    </span>
                                <?php endif; ?>

                                <?php if (!$isAvailable): ?>
                                    <span class="absolute top-3 right-3 bg-rose-600 text-white text-xs font-black uppercase tracking-wider px-3 py-1 rounded-full shadow">
                                        SOLD OUT
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- Dish Details & Dual Buttons -->
                            <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                                <div>
                                    <div class="flex items-start justify-between gap-2">
                                        <h2 class="font-extrabold text-lg text-[#1C140D] leading-snug">
                                            <?= e($product['name']) ?>
                                        </h2>
                                        <span class="text-lg font-black text-[#EA580C] whitespace-nowrap">
                                            <?= format_price($product['price']) ?>
                                        </span>
                                    </div>
                                    <p class="text-xs text-stone-500 mt-1.5 line-clamp-2 leading-relaxed">
                                        <?= e($product['description'] ?? 'Freshly cooked carinderia favorite.') ?>
                                    </p>
                                </div>

                                <div class="grid grid-cols-2 gap-2.5 pt-3 border-t border-stone-100">
                                    <button
                                        type="button"
                                        <?= $isAvailable ? '' : 'disabled' ?>
                                        class="kiosk-quick-add-btn py-3 px-3 rounded-xl font-extrabold text-sm shadow-sm transition flex items-center justify-center gap-1.5 <?= $isAvailable ? 'bg-[#EA580C] hover:bg-orange-700 text-white active:scale-95 cursor-pointer' : 'bg-stone-200 text-stone-400 cursor-not-allowed' ?>"
                                        data-product-id="<?= (int) $product['id'] ?>"
                                        data-product-name="<?= e($product['name']) ?>"
                                    >
                                        <i class="fa-solid fa-plus text-xs"></i>
                                        <span><?= $isAvailable ? 'Add' : 'Sold Out' ?></span>
                                    </button>
                                    <button
                                        type="button"
                                        <?= $isAvailable ? '' : 'disabled' ?>
                                        class="kiosk-customize-btn py-3 px-3 rounded-xl font-bold text-sm border transition flex items-center justify-center gap-1.5 <?= $isAvailable ? 'bg-[#FAF6F0] hover:bg-orange-100 text-[#1C140D] border-stone-200 active:scale-95 cursor-pointer' : 'bg-stone-100 text-stone-400 border-stone-200 cursor-not-allowed' ?>"
                                        data-product-id="<?= (int) $product['id'] ?>"
                                        data-product-name="<?= e($product['name']) ?>"
                                        data-product-price="<?= (float) $product['price'] ?>"
                                        data-product-desc="<?= e($product['description'] ?? '') ?>"
                                        data-product-category="<?= e($product['category_name'] ?? '') ?>"
                                        data-product-category-id="<?= (int) ($product['category_id'] ?? 0) ?>"
                                    >
                                        <i class="fa-solid fa-sliders text-xs <?= $isAvailable ? 'text-[#EA580C]' : 'text-stone-400' ?>"></i>
                                        <span>Customize</span>
                                    </button>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- Sticky Bottom "My Order" Bar -->
    <div class="fixed bottom-0 inset-x-0 z-40 bg-[#1C140D] text-white border-t border-stone-700 shadow-2xl">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-4">
                <div class="w-11 h-11 rounded-2xl bg-[#EA580C] flex items-center justify-center text-white font-black text-lg shadow">
                    <span id="kiosk-bar-count"><?= (int) $trayCount ?></span>
                </div>
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-stone-400">My Order</div>
                    <div class="text-xl font-black text-white" id="kiosk-bar-subtotal"><?= format_price($trayTotal) ?></div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button
                    type="button"
                    id="kiosk-view-tray-btn"
                    class="px-5 py-3.5 rounded-2xl bg-stone-800 hover:bg-stone-700 text-white font-bold text-sm border border-stone-600 transition cursor-pointer flex items-center gap-2"
                >
                    <i class="fa-solid fa-tray"></i>
                    <span>View Tray</span>
                </button>
                <a
                    href="/checkout"
                    id="kiosk-checkout-btn"
                    class="px-6 py-3.5 rounded-2xl bg-[#EA580C] hover:bg-orange-600 text-white font-extrabold text-sm sm:text-base shadow-lg shadow-orange-600/30 transition flex items-center gap-2 <?= $trayCount <= 0 ? 'opacity-50 pointer-events-none' : '' ?>"
                >
                    <span>Review &amp; Checkout &rarr;</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Item Customization Modal -->
    <div id="kiosk-customize-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1C140D]/60 backdrop-blur-sm">
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
            <div class="p-6 border-b border-stone-100 flex items-start justify-between gap-4">
                <div>
                    <span id="modal-dish-category" class="text-xs font-extrabold uppercase tracking-wider text-[#EA580C]"></span>
                    <h3 id="modal-dish-name" class="text-2xl font-extrabold text-[#1C140D] mt-0.5"></h3>
                    <p id="modal-dish-desc" class="text-xs text-stone-500 mt-1"></p>
                </div>
                <button type="button" id="modal-close-btn" class="w-10 h-10 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-600 flex items-center justify-center cursor-pointer" aria-label="Close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="p-6 space-y-6 overflow-y-auto flex-1">
                <!-- Quantity Stepper -->
                <div class="flex items-center justify-between bg-[#FAF6F0] p-4 rounded-2xl border border-stone-200/70">
                    <span class="font-extrabold text-sm text-[#1C140D]">Quantity</span>
                    <div class="flex items-center gap-3">
                        <button type="button" id="modal-qty-minus" class="w-11 h-11 rounded-xl bg-white border border-stone-300 font-black text-lg text-[#1C140D] hover:bg-stone-50 cursor-pointer">-</button>
                        <span id="modal-qty-value" class="w-8 text-center font-black text-lg text-[#1C140D]">1</span>
                        <button type="button" id="modal-qty-plus" class="w-11 h-11 rounded-xl bg-white border border-stone-300 font-black text-lg text-[#1C140D] hover:bg-stone-50 cursor-pointer">+</button>
                    </div>
                </div>

                <!-- Dynamic Category-Mapped Add-Ons -->
                <div id="modal-addons-container" class="space-y-4">
                    <!-- Populated dynamically by kiosk.js -->
                </div>

                <!-- One-Tap Preparation Tags -->
                <div>
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-stone-600 mb-3">Preparation Tags</h4>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($prepTags as $tag): ?>
                            <button
                                type="button"
                                class="modal-prep-tag px-4 py-2.5 rounded-xl border border-stone-200 bg-[#FAF6F0] text-sm font-bold text-[#1C140D] hover:border-[#EA580C] transition cursor-pointer"
                                data-tag="<?= e($tag) ?>"
                            >
                                <?= e($tag) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="p-6 border-t border-stone-100 bg-stone-50 flex items-center justify-between gap-4">
                <div>
                    <div class="text-xs font-semibold text-stone-500">Item Total</div>
                    <div id="modal-item-total" class="text-2xl font-black text-[#EA580C]">₱0.00</div>
                </div>
                <button
                    type="button"
                    id="modal-add-order-btn"
                    class="px-7 py-4 rounded-2xl bg-[#EA580C] hover:bg-orange-700 text-white font-extrabold text-base shadow-lg shadow-orange-600/25 transition cursor-pointer"
                >
                    Add to Order
                </button>
            </div>
        </div>
    </div>

    <!-- View Tray Drawer -->
    <div id="kiosk-tray-drawer" class="hidden fixed inset-0 z-50 flex justify-end bg-[#1C140D]/60 backdrop-blur-sm">
        <div class="bg-white w-full max-w-md h-full flex flex-col shadow-2xl">
            <div class="p-6 border-b border-stone-100 flex items-center justify-between">
                <div>
                    <h3 class="text-xl font-extrabold text-[#1C140D]">Your Order Tray</h3>
                    <p class="text-xs text-stone-500">Review or adjust quantities before checkout</p>
                </div>
                <button type="button" id="tray-close-btn" class="w-10 h-10 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-600 flex items-center justify-center cursor-pointer" aria-label="Close tray">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div id="kiosk-tray-items" class="flex-1 overflow-y-auto p-6 space-y-4">
                <!-- Populated by kiosk.js -->
            </div>

            <div class="p-6 border-t border-stone-200 bg-[#FAF6F0] space-y-4">
                <div class="flex items-center justify-between">
                    <span class="text-base font-bold text-[#1C140D]">Subtotal</span>
                    <span id="tray-drawer-subtotal" class="text-2xl font-black text-[#EA580C]"><?= format_price($trayTotal) ?></span>
                </div>
                <a
                    href="/checkout"
                    id="tray-drawer-checkout-btn"
                    class="block w-full text-center py-4 px-6 rounded-2xl bg-[#EA580C] hover:bg-orange-700 text-white font-extrabold text-base shadow-lg transition <?= $trayCount <= 0 ? 'opacity-50 pointer-events-none' : '' ?>"
                >
                    Review &amp; Checkout &rarr;
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    window.__KIOSK_IDLE_SECONDS__ = <?= (int) setting('kiosk_idle_seconds', 45) ?>;
    window.__KIOSK_CONFIG__ = {
        csrfToken: <?= json_encode(csrf_token()) ?>,
        addonsByCategory: <?= json_encode($addonsByCategory ?? new stdClass()) ?>,
        tray: <?= json_encode($trayItems) ?>,
        total: <?= json_encode((float) $trayTotal) ?>,
        count: <?= json_encode((int) $trayCount) ?>
    };
</script>
<script src="/assets/js/kiosk.js"></script>
<script src="/assets/js/kiosk-idle.js"></script>
