<div class="space-y-6">
    <!-- Page Header -->
    <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-[#1C140D] tracking-tight">System Settings</h1>
        <p class="text-xs sm:text-sm text-stone-500 mt-1">Configure canteen branding, kiosk behavior, add-on pricing, and account security</p>
    </div>

    <!-- Main Settings Form -->
    <form action="/staff/settings" method="POST" class="space-y-6">
        <?= csrf_field() ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Card 1: Store Branding & Receipt Info -->
            <div class="bg-white rounded-2xl border border-amber-200/70 p-6 shadow-sm space-y-4">
                <div class="border-b border-stone-100 pb-3">
                    <h2 class="text-base font-extrabold text-[#1C140D]">Store Branding &amp; Canteen Info</h2>
                    <p class="text-xs text-stone-500 mt-0.5">Shown across customer landing, kiosk header, and thermal tickets</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="store_name" class="block text-xs font-extrabold uppercase tracking-wider text-stone-600 mb-1">Store Name</label>
                        <input type="text" id="store_name" name="store_name" value="<?= e($settings['store_name'] ?? 'Meal & Deal') ?>" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm font-semibold text-[#1C140D] focus:outline-none focus:ring-2 focus:ring-[#EA580C]">
                    </div>
                    <div>
                        <label for="store_tagline" class="block text-xs font-extrabold uppercase tracking-wider text-stone-600 mb-1">Store Tagline</label>
                        <input type="text" id="store_tagline" name="store_tagline" value="<?= e($settings['store_tagline'] ?? 'Food Hub Canteen') ?>" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm font-semibold text-[#1C140D] focus:outline-none focus:ring-2 focus:ring-[#EA580C]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="pickup_location" class="block text-xs font-extrabold uppercase tracking-wider text-stone-600 mb-1">Pickup Location</label>
                        <input type="text" id="pickup_location" name="pickup_location" value="<?= e($settings['pickup_location'] ?? 'Main Food Hub Counter') ?>" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm font-semibold text-[#1C140D] focus:outline-none focus:ring-2 focus:ring-[#EA580C]">
                    </div>
                    <div>
                        <label for="operating_hours" class="block text-xs font-extrabold uppercase tracking-wider text-stone-600 mb-1">Operating Hours</label>
                        <input type="text" id="operating_hours" name="operating_hours" value="<?= e($settings['operating_hours'] ?? '8:00 AM – 6:00 PM') ?>" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm font-semibold text-[#1C140D] focus:outline-none focus:ring-2 focus:ring-[#EA580C]">
                    </div>
                </div>

                <div>
                    <label for="receipt_footer" class="block text-xs font-extrabold uppercase tracking-wider text-stone-600 mb-1">Thermal Receipt Footer</label>
                    <textarea id="receipt_footer" name="receipt_footer" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm font-medium text-[#1C140D] focus:outline-none focus:ring-2 focus:ring-[#EA580C]"><?= e($settings['receipt_footer'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- Card 2: Kiosk & Operations Controls -->
            <div class="bg-white rounded-2xl border border-amber-200/70 p-6 shadow-sm space-y-4">
                <div class="border-b border-stone-100 pb-3">
                    <h2 class="text-base font-extrabold text-[#1C140D]">Kiosk &amp; Operations Controls</h2>
                    <p class="text-xs text-stone-500 mt-0.5">Manage store availability, queue prefix, and inactivity timers (Add-ons are managed under Categories &amp; Products)</p>
                </div>

                <!-- Toggles -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <label class="flex items-center justify-between p-3.5 rounded-xl bg-[#FAF6F0] border border-amber-200/70 cursor-pointer">
                        <span class="text-xs font-extrabold text-[#1C140D]">Store Open</span>
                        <input type="checkbox" name="is_store_open" value="1" <?= ($settings['is_store_open'] ?? '1') === '1' ? 'checked' : '' ?> class="w-4 h-4 accent-[#EA580C]">
                    </label>
                    <label class="flex items-center justify-between p-3.5 rounded-xl bg-[#FAF6F0] border border-amber-200/70 cursor-pointer">
                        <span class="text-xs font-extrabold text-[#1C140D]">Allow Dine-In</span>
                        <input type="checkbox" name="allow_dine_in" value="1" <?= ($settings['allow_dine_in'] ?? '1') === '1' ? 'checked' : '' ?> class="w-4 h-4 accent-[#EA580C]">
                    </label>
                    <label class="flex items-center justify-between p-3.5 rounded-xl bg-[#FAF6F0] border border-amber-200/70 cursor-pointer">
                        <span class="text-xs font-extrabold text-[#1C140D]">Allow Takeout</span>
                        <input type="checkbox" name="allow_takeout" value="1" <?= ($settings['allow_takeout'] ?? '1') === '1' ? 'checked' : '' ?> class="w-4 h-4 accent-[#EA580C]">
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="order_prefix" class="block text-xs font-extrabold uppercase tracking-wider text-stone-600 mb-1">Order Prefix</label>
                        <input type="text" id="order_prefix" name="order_prefix" value="<?= e($settings['order_prefix'] ?? 'MD-') ?>" maxlength="10" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm font-mono font-bold text-[#1C140D] focus:outline-none focus:ring-2 focus:ring-[#EA580C]">
                    </div>
                    <div>
                        <label for="kiosk_idle_seconds" class="block text-xs font-extrabold uppercase tracking-wider text-stone-600 mb-1">Kiosk Idle (Secs)</label>
                        <input type="number" id="kiosk_idle_seconds" name="kiosk_idle_seconds" min="15" max="300" value="<?= (int) ($settings['kiosk_idle_seconds'] ?? 45) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm font-bold text-[#1C140D] focus:outline-none focus:ring-2 focus:ring-[#EA580C]">
                    </div>
                    <div>
                        <label for="unclaimed_alert_minutes" class="block text-xs font-extrabold uppercase tracking-wider text-stone-600 mb-1">Unclaimed Alert (Min)</label>
                        <input type="number" id="unclaimed_alert_minutes" name="unclaimed_alert_minutes" min="5" max="180" value="<?= (int) ($settings['unclaimed_alert_minutes'] ?? 20) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm font-bold text-[#1C140D] focus:outline-none focus:ring-2 focus:ring-[#EA580C]">
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-6 py-3 rounded-xl bg-[#EA580C] hover:bg-orange-700 text-white font-extrabold text-sm shadow-sm transition cursor-pointer flex items-center gap-2">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Save System Settings</span>
            </button>
        </div>
    </form>

    <!-- Staff Password Security Card -->
    <form action="/staff/settings/password" method="POST" class="bg-white rounded-2xl border border-amber-200/70 p-6 shadow-sm space-y-4">
        <?= csrf_field() ?>
        <div class="border-b border-stone-100 pb-3">
            <h2 class="text-base font-extrabold text-[#1C140D]">Staff Account Password</h2>
            <p class="text-xs text-stone-500 mt-0.5">Update the password for your currently signed-in staff account</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label for="current_password" class="block text-xs font-extrabold uppercase tracking-wider text-stone-600 mb-1">Current Password</label>
                <input type="password" id="current_password" name="current_password" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#EA580C]">
            </div>
            <div>
                <label for="new_password" class="block text-xs font-extrabold uppercase tracking-wider text-stone-600 mb-1">New Password</label>
                <input type="password" id="new_password" name="new_password" minlength="6" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#EA580C]">
            </div>
            <div>
                <label for="confirm_password" class="block text-xs font-extrabold uppercase tracking-wider text-stone-600 mb-1">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" minlength="6" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#EA580C]">
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#1C140D] hover:bg-stone-800 text-white font-extrabold text-xs shadow-sm transition cursor-pointer">
                Update Password
            </button>
        </div>
    </form>
</div>
