<!-- Hero Section -->
<section class="bg-gradient-to-b from-amber-100/70 via-[#FAF6F0] to-[#FAF6F0] py-10 md:py-14 border-b border-amber-200/50">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-8">
        <div class="space-y-4 max-w-3xl mx-auto">
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#1C140D] tracking-tight leading-tight">
                Your Favorite Canteen Meals, <span class="text-[#EA580C]">Ready on Time.</span>
            </h1>
            <p class="text-base text-stone-600 max-w-2xl mx-auto leading-relaxed">
                Browse today's home-cooked ulam, sizzling rice meals, merienda snacks, and cold beverages on our touch-friendly Self-Order Kiosk. Zero sign-up needed—order, pay cash at the counter, and claim.
            </p>

            <!-- Primary & Secondary CTAs -->
            <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                <?php if (setting('is_store_open', '1') === '1'): ?>
                    <a href="/order/dining" class="inline-flex items-center justify-center gap-2.5 px-7 py-3.5 rounded-2xl bg-[#EA580C] hover:bg-orange-700 text-white font-extrabold text-base shadow-lg shadow-orange-600/25 transition-all hover:-translate-y-0.5">
                        <i class="fa-solid fa-tablet-screen-button"></i>
                        <span>Start Ordering</span>
                        <i class="fa-solid fa-arrow-right text-sm"></i>
                    </a>
                <?php else: ?>
                    <span class="inline-flex items-center gap-2 px-6 py-3.5 rounded-2xl bg-stone-200 text-stone-700 font-extrabold text-sm">
                        <i class="fa-solid fa-store-slash"></i>
                        <span>Canteen Currently Closed</span>
                    </span>
                <?php endif; ?>
                <a href="/track" class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-2xl bg-white hover:bg-stone-50 text-[#1C140D] font-bold text-sm sm:text-base border border-stone-200 shadow-sm transition">
                    <i class="fa-solid fa-receipt text-[#EA580C]"></i>
                    <span>Track Existing Order</span>
                </a>
            </div>
        </div>

        <!-- Store Hours & Pickup Info -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 max-w-3xl mx-auto text-center">
            <div class="bg-white/85 rounded-2xl p-4 border border-amber-200/60 shadow-sm">
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#EA580C]">Operating Hours</div>
                <div class="text-sm font-extrabold text-[#1C140D] mt-1"><?= e(setting('operating_hours', '8:00 AM – 6:00 PM')) ?></div>
                <div class="text-xs text-stone-500">Monday to Saturday</div>
            </div>
            <div class="bg-white/85 rounded-2xl p-4 border border-amber-200/60 shadow-sm">
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#EA580C]">Pickup Counter</div>
                <div class="text-sm font-extrabold text-[#1C140D] mt-1"><?= e(setting('pickup_location', 'Main Food Hub Counter')) ?></div>
                <div class="text-xs text-stone-500">Dine-In or Takeout</div>
            </div>
            <div class="bg-white/85 rounded-2xl p-4 border border-amber-200/60 shadow-sm">
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#EA580C]">Payment</div>
                <div class="text-sm font-extrabold text-[#1C140D] mt-1">Cash Only</div>
                <div class="text-xs text-stone-500">Pay at Counter Pickup</div>
            </div>
        </div>

        <!-- Compact 3-Step Visual Guide -->
        <div class="bg-[#1C140D] rounded-3xl p-6 sm:p-7 text-white shadow-xl border border-stone-800 max-w-4xl mx-auto text-left">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5 pb-4 border-b border-white/10">
                <div>
                    <h2 class="text-lg font-extrabold">How Kiosk Ordering Works</h2>
                    <p class="text-xs text-stone-400">Fast, zero-contact-info ordering in 3 easy steps</p>
                </div>
                <span class="self-start sm:self-auto bg-[#EA580C] text-white text-[11px] font-extrabold px-3 py-1 rounded-full uppercase tracking-wider">
                    Self-Order Kiosk
                </span>
            </div>

            <ol class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <li class="flex items-start gap-3 bg-white/5 p-4 rounded-2xl border border-white/10">
                    <span class="w-7 h-7 rounded-lg bg-[#EA580C] text-white flex items-center justify-center font-extrabold text-xs shrink-0">1</span>
                    <div>
                        <div class="font-bold text-white text-sm">Choose Dine-In or Takeout</div>
                        <div class="text-xs text-stone-400 mt-0.5">Select whether you'll eat in or take it to go.</div>
                    </div>
                </li>
                <li class="flex items-start gap-3 bg-white/5 p-4 rounded-2xl border border-white/10">
                    <span class="w-7 h-7 rounded-lg bg-[#EA580C] text-white flex items-center justify-center font-extrabold text-xs shrink-0">2</span>
                    <div>
                        <div class="font-bold text-white text-sm">Customize on Kiosk</div>
                        <div class="text-xs text-stone-400 mt-0.5">Tap dishes, add-ons, and one-tap prep tags.</div>
                    </div>
                </li>
                <li class="flex items-start gap-3 bg-white/5 p-4 rounded-2xl border border-white/10">
                    <span class="w-7 h-7 rounded-lg bg-[#EA580C] text-white flex items-center justify-center font-extrabold text-xs shrink-0">3</span>
                    <div>
                        <div class="font-bold text-white text-sm">Pay Cash &amp; Claim</div>
                        <div class="text-xs text-stone-400 mt-0.5">Present your Queue Number at the counter.</div>
                    </div>
                </li>
            </ol>
        </div>
    </div>
</section>
