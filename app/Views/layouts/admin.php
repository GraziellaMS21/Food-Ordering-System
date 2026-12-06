<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($title) ? e($title) . ' - Staff Portal' : 'Staff Portal - Meal and Deal Food Hub' ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-[#FAF6F0] text-[#1C140D] min-h-screen flex flex-col md:block">

    <?php $currentUser = auth_user(); ?>

    <!-- Fixed Sidebar Navigation -->
    <aside class="w-full md:w-64 md:fixed md:inset-y-0 md:left-0 z-30 bg-[#1C140D] text-stone-200 flex flex-col justify-between border-r border-stone-800">
        <div>
            <!-- Header Brand -->
            <div class="p-6 border-b border-stone-800 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-[#EA580C] flex items-center justify-center text-white font-black text-sm shadow">
                        <i class="fa-solid fa-utensils"></i>
                    </div>
                    <div>
                        <div class="font-extrabold text-sm tracking-tight text-white leading-tight">Meal &amp; Deal</div>
                        <div class="text-[10px] uppercase font-bold tracking-wider text-orange-400">Staff Portal</div>
                    </div>
                </div>
            </div>

            <!-- Nav Links -->
            <nav class="p-4 space-y-1 text-sm font-semibold">
                <?php
                    $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
                    $isActive = function(string $prefix) use ($currentPath) {
                        return str_starts_with($currentPath, $prefix);
                    };
                ?>
                <a href="/admin" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= ($currentPath === '/admin') ? 'bg-[#EA580C] text-white' : 'text-stone-300 hover:bg-stone-800 hover:text-white' ?>">
                    <i class="fa-solid fa-chart-pie w-5 text-center"></i>
                    <span>Dashboard</span>
                </a>

                <a href="/admin/orders" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $isActive('/admin/orders') ? 'bg-[#EA580C] text-white' : 'text-stone-300 hover:bg-stone-800 hover:text-white' ?>">
                    <i class="fa-solid fa-clipboard-list w-5 text-center"></i>
                    <span>Orders</span>
                </a>

                <a href="/admin/products" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $isActive('/admin/products') ? 'bg-[#EA580C] text-white' : 'text-stone-300 hover:bg-stone-800 hover:text-white' ?>">
                    <i class="fa-solid fa-bowl-food w-5 text-center"></i>
                    <span>Products</span>
                </a>

                <a href="/admin/categories" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $isActive('/admin/categories') ? 'bg-[#EA580C] text-white' : 'text-stone-300 hover:bg-stone-800 hover:text-white' ?>">
                    <i class="fa-solid fa-layer-group w-5 text-center"></i>
                    <span>Categories</span>
                </a>

                <a href="/staff/analytics" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $isActive('/staff/analytics') ? 'bg-[#EA580C] text-white' : 'text-stone-300 hover:bg-stone-800 hover:text-white' ?>">
                    <i class="fa-solid fa-chart-column w-5 text-center"></i>
                    <span>Analytics</span>
                </a>

                <a href="/staff/settings" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $isActive('/staff/settings') ? 'bg-[#EA580C] text-white' : 'text-stone-300 hover:bg-stone-800 hover:text-white' ?>">
                    <i class="fa-solid fa-gear w-5 text-center"></i>
                    <span>Settings</span>
                </a>

                <div class="pt-4 mt-4 border-t border-stone-800">
                    <a href="/" target="_blank" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-stone-400 hover:text-white hover:bg-stone-800 text-xs transition">
                        <i class="fa-solid fa-arrow-up-right-from-square w-4 text-center"></i>
                        <span>View Customer Store &nearr;</span>
                    </a>
                </div>
            </nav>
        </div>

        <!-- User Info & Logout -->
        <div class="p-4 border-t border-stone-800 bg-stone-950/50">
            <?php if ($currentUser): ?>
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <div class="font-bold text-xs text-white"><?= e($currentUser['name']) ?></div>
                        <div class="text-[10px] text-stone-400 capitalize">@<?= e($currentUser['username']) ?> &bull; <?= e($currentUser['role']) ?></div>
                    </div>
                    <span class="text-[10px] uppercase font-black px-2 py-0.5 rounded <?= ($currentUser['role'] === 'admin') ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30' : 'bg-stone-800 text-stone-300' ?>">
                        <?= e($currentUser['role']) ?>
                    </span>
                </div>
            <?php endif; ?>

            <form action="/staff/logout" method="POST" data-confirm-title="Sign Out" data-confirm-message="Are you sure you want to sign out?" data-confirm-variant="confirm" data-confirm-confirm-text="Sign Out">
                <?= csrf_field() ?>
                <button type="submit" class="w-full py-2 px-3 rounded-lg bg-stone-800 hover:bg-rose-900/60 hover:text-rose-200 text-stone-400 text-xs font-semibold transition text-left flex items-center justify-center gap-2">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Sign Out</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content Container -->
    <div class="md:ml-64 flex-1 flex flex-col min-w-0 min-h-screen">
        <!-- Global Flash -> Modal -->
        <?php $flashes = get_flashes(); ?>
        <script>window.__FLASHES__ = <?= json_encode($flashes ?: new stdClass()) ?>;</script>

        <main class="flex-1 p-4 sm:p-6 lg:p-8">
            <?= $content ?>
        </main>
    </div>

    <script src="/assets/js/modal.js"></script>
    <script>if (window.showFlashModals) window.showFlashModals(window.__FLASHES__ || {});</script>
</body>
</html>
