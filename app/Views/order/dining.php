<section class="min-h-[calc(100vh-14rem)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-4xl w-full mx-auto text-center space-y-10">
        <div class="space-y-3">
            <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-orange-100 text-[#EA580C] text-xs font-extrabold uppercase tracking-wider">
                Step 1 of 3 &bull; Self-Order Kiosk
            </span>
            <h1 class="text-3xl sm:text-5xl font-extrabold text-[#1C140D] tracking-tight">
                Where will you be eating today?
            </h1>
            <p class="text-base text-stone-600 max-w-xl mx-auto">
                Tap an option below to open the kiosk menu and customize your meal.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 sm:gap-8">
            <?php if ($allowDineIn ?? true): ?>
            <!-- Dine-In Card -->
            <form action="/order/dining" method="POST" class="h-full">
                <?= csrf_field() ?>
                <input type="hidden" name="dining_type" value="dine_in">
                <button
                    type="submit"
                    class="w-full h-full min-h-[260px] p-8 sm:p-10 rounded-3xl bg-white border-2 <?= ($currentDiningType ?? '') === 'dine_in' ? 'border-[#EA580C] ring-4 ring-orange-200/70' : 'border-stone-200 hover:border-[#EA580C]' ?> shadow-lg hover:shadow-2xl transition-all hover:-translate-y-1 flex flex-col items-center justify-center gap-5 group cursor-pointer text-center"
                >
                    <div class="w-24 h-24 rounded-3xl bg-orange-50 group-hover:bg-[#EA580C] text-[#EA580C] group-hover:text-white flex items-center justify-center text-4xl transition-colors shadow-sm">
                        <i class="fa-solid fa-utensils"></i>
                    </div>
                    <div>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#1C140D] group-hover:text-[#EA580C] transition-colors">
                            Dine-In
                        </h2>
                        <p class="text-sm text-stone-500 mt-2 max-w-xs mx-auto">
                            Eat inside the canteen dining area
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#FAF6F0] group-hover:bg-[#EA580C] text-[#1C140D] group-hover:text-white font-bold text-sm transition-colors">
                        <span>Select Dine-In</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </span>
                </button>
            </form>
            <?php endif; ?>

            <?php if ($allowTakeout ?? true): ?>
            <!-- Takeout / Pickup Card -->
            <form action="/order/dining" method="POST" class="h-full">
                <?= csrf_field() ?>
                <input type="hidden" name="dining_type" value="takeout">
                <button
                    type="submit"
                    class="w-full h-full min-h-[260px] p-8 sm:p-10 rounded-3xl bg-white border-2 <?= ($currentDiningType ?? '') === 'takeout' ? 'border-[#EA580C] ring-4 ring-orange-200/70' : 'border-stone-200 hover:border-[#EA580C]' ?> shadow-lg hover:shadow-2xl transition-all hover:-translate-y-1 flex flex-col items-center justify-center gap-5 group cursor-pointer text-center"
                >
                    <div class="w-24 h-24 rounded-3xl bg-orange-50 group-hover:bg-[#EA580C] text-[#EA580C] group-hover:text-white flex items-center justify-center text-4xl transition-colors shadow-sm">
                        <i class="fa-solid fa-bag-shopping"></i>
                    </div>
                    <div>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#1C140D] group-hover:text-[#EA580C] transition-colors">
                            Takeout / Pickup
                        </h2>
                        <p class="text-sm text-stone-500 mt-2 max-w-xs mx-auto">
                            Packed to go at the pickup counter
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#FAF6F0] group-hover:bg-[#EA580C] text-[#1C140D] group-hover:text-white font-bold text-sm transition-colors">
                        <span>Select Takeout</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </span>
                </button>
            </form>
            <?php endif; ?>
        </div>

        <div>
            <a href="/" class="inline-flex items-center gap-2 text-sm font-semibold text-stone-500 hover:text-[#1C140D] transition">
                <i class="fa-solid fa-arrow-left text-xs"></i>
                <span>Back to Home</span>
            </a>
        </div>
    </div>
</section>
