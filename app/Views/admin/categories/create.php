<div class="mx-auto space-y-6">
    <!-- Back Link -->
    <a href="/admin/categories" class="inline-flex items-center gap-1.5 text-xs font-bold text-stone-600 hover:text-orange-600 transition">
        <i class="fa-solid fa-arrow-left"></i>
        <span>Back to Categories</span>
    </a>

    <div class="bg-white rounded-2xl border border-stone-200/80 shadow-sm p-6 sm:p-8 space-y-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-stone-900 tracking-tight">Add New Category</h1>
            <p class="text-xs text-stone-500 mt-1">Enter the details for this menu category</p>
        </div>

        <form action="/admin/categories/store" method="POST" class="space-y-5">
            <?= csrf_field() ?>

            <div>
                <label for="name" class="block text-xs font-bold uppercase tracking-wider text-stone-700 mb-1">
                    Category Name <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    required
                    placeholder="e.g. Desserts, Specials"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-orange-500 text-sm font-medium"
                >
            </div>

            <div>
                <label for="description" class="block text-xs font-bold uppercase tracking-wider text-stone-700 mb-1">
                    Description (Optional)
                </label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    placeholder="Short summary of items in this category"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-orange-500 text-sm font-medium"
                ></textarea>
            </div>

            <div class="p-4 rounded-xl bg-[#FAF6F0] border border-amber-200/70 space-y-3">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" id="is_addon_group" name="is_addon_group" value="1" class="w-4 h-4 accent-[#EA580C]" onchange="document.getElementById('addon-mapping-box').classList.toggle('hidden', this.checked)">
                    <div>
                        <span class="text-xs font-extrabold text-[#1C140D] block">This is an Add-On / Modifier Group</span>
                        <span class="text-[11px] text-stone-500">Add-on groups are hidden from main kiosk tabs and appear inside the Customize modal.</span>
                    </div>
                </label>

                <?php if (!empty($addonGroups)): ?>
                    <div id="addon-mapping-box" class="pt-3 border-t border-amber-200/60 space-y-2">
                        <span class="block text-xs font-extrabold uppercase tracking-wider text-stone-600">Applicable Add-On Groups (for Menu Categories)</span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <?php foreach ($addonGroups as $ag): ?>
                                <label class="flex items-center gap-2 p-2.5 rounded-lg bg-white border border-stone-200 text-xs font-bold text-[#1C140D] cursor-pointer">
                                    <input type="checkbox" name="addon_group_ids[]" value="<?= (int) $ag['id'] ?>" class="w-4 h-4 accent-[#EA580C]">
                                    <span><?= e($ag['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="pt-4 border-t border-stone-100 flex items-center justify-end gap-3">
                <a href="/admin/categories" class="px-4 py-2.5 rounded-xl border border-stone-200 hover:bg-stone-50 text-stone-700 text-xs font-bold transition">
                    Cancel
                </a>
                <button
                    type="submit"
                    class="inline-flex items-center gap-1.5 px-6 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs shadow-sm hover:shadow transition"
                >
                    <i class="fa-solid fa-floppy-disk text-xs"></i>
                    <span>Save Category</span>
                </button>
            </div>
        </form>
    </div>
</div>
