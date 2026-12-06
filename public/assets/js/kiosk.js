(function () {
    const config = window.__KIOSK_CONFIG__ || { csrfToken: '', tray: [], total: 0, count: 0 };

    const barCountEl = document.getElementById('kiosk-bar-count');
    const barSubtotalEl = document.getElementById('kiosk-bar-subtotal');
    const checkoutBtn = document.getElementById('kiosk-checkout-btn');
    const drawerCheckoutBtn = document.getElementById('tray-drawer-checkout-btn');
    const drawerSubtotalEl = document.getElementById('tray-drawer-subtotal');
    const trayItemsEl = document.getElementById('kiosk-tray-items');
    const trayDrawer = document.getElementById('kiosk-tray-drawer');
    const viewTrayBtn = document.getElementById('kiosk-view-tray-btn');
    const trayCloseBtn = document.getElementById('tray-close-btn');

    // Customization modal elements
    const modal = document.getElementById('kiosk-customize-modal');
    const modalCloseBtn = document.getElementById('modal-close-btn');
    const modalDishCategory = document.getElementById('modal-dish-category');
    const modalDishName = document.getElementById('modal-dish-name');
    const modalDishDesc = document.getElementById('modal-dish-desc');
    const modalQtyMinus = document.getElementById('modal-qty-minus');
    const modalQtyPlus = document.getElementById('modal-qty-plus');
    const modalQtyValue = document.getElementById('modal-qty-value');
    const modalItemTotal = document.getElementById('modal-item-total');
    const modalAddOrderBtn = document.getElementById('modal-add-order-btn');
    const modalAddonsContainer = document.getElementById('modal-addons-container');

    let modalState = {
        productId: 0,
        basePrice: 0,
        quantity: 1,
        tags: new Set()
    };

    function formatPeso(amount) {
        return '₱' + (Number(amount) || 0).toFixed(2);
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function updateTrayUI(tray, total, count) {
        config.tray = tray || [];
        config.total = Number(total) || 0;
        config.count = Number(count) || 0;

        if (barCountEl) barCountEl.textContent = config.count;
        if (barSubtotalEl) barSubtotalEl.textContent = formatPeso(config.total);
        if (drawerSubtotalEl) drawerSubtotalEl.textContent = formatPeso(config.total);

        const isEmpty = config.count <= 0;
        [checkoutBtn, drawerCheckoutBtn].forEach((btn) => {
            if (!btn) return;
            if (isEmpty) {
                btn.classList.add('opacity-50', 'pointer-events-none');
            } else {
                btn.classList.remove('opacity-50', 'pointer-events-none');
            }
        });

        renderTrayDrawer();
    }

    function renderTrayDrawer() {
        if (!trayItemsEl) return;

        if (!config.tray || config.tray.length === 0) {
            trayItemsEl.innerHTML = `
                <div class="text-center py-12 text-stone-400 space-y-2">
                    <i class="fa-solid fa-basket-shopping text-4xl text-stone-300"></i>
                    <p class="text-sm font-bold text-stone-600">Your tray is empty</p>
                    <p class="text-xs">Tap + Add or Customize on any dish to get started.</p>
                </div>
            `;
            return;
        }

        trayItemsEl.innerHTML = config.tray.map((item) => `
            <div class="p-4 rounded-2xl bg-[#FAF6F0] border border-stone-200/80 space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="font-extrabold text-sm text-[#1C140D]">${escapeHtml(item.name)}</div>
                        ${item.item_notes ? `<div class="text-xs font-semibold text-[#EA580C] mt-0.5">${escapeHtml(item.item_notes)}</div>` : ''}
                        <div class="text-xs text-stone-500 mt-0.5">${formatPeso(item.unit_price)} each</div>
                    </div>
                    <div class="font-black text-sm text-[#1C140D]">${formatPeso(item.subtotal)}</div>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-stone-200/60">
                    <div class="flex items-center gap-2">
                        <button type="button" class="tray-qty-btn w-9 h-9 rounded-xl bg-white border border-stone-300 font-black text-sm text-[#1C140D] hover:bg-stone-50 cursor-pointer" data-cart-key="${escapeHtml(item.cart_key)}" data-next-qty="${item.quantity - 1}">-</button>
                        <span class="w-7 text-center font-extrabold text-sm text-[#1C140D]">${item.quantity}</span>
                        <button type="button" class="tray-qty-btn w-9 h-9 rounded-xl bg-white border border-stone-300 font-black text-sm text-[#1C140D] hover:bg-stone-50 cursor-pointer" data-cart-key="${escapeHtml(item.cart_key)}" data-next-qty="${item.quantity + 1}">+</button>
                    </div>
                    <button type="button" class="tray-remove-btn text-xs font-bold text-rose-600 hover:text-rose-700 px-2.5 py-1.5 rounded-lg hover:bg-rose-50 cursor-pointer" data-cart-key="${escapeHtml(item.cart_key)}">
                        <i class="fa-solid fa-trash-can mr-1"></i>Remove
                    </button>
                </div>
            </div>
        `).join('');
    }

    async function postKiosk(url, params) {
        const body = new URLSearchParams();
        body.append('csrf_token', config.csrfToken);

        Object.entries(params).forEach(([key, val]) => {
            if (Array.isArray(val)) {
                val.forEach((v) => body.append(key + '[]', v));
            } else {
                body.append(key, String(val));
            }
        });

        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: body.toString()
        });

        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'Action failed');
        }
        return data;
    }

    // Category Rail Filtering
    const catButtons = document.querySelectorAll('.kiosk-cat-btn');
    const dishCards = document.querySelectorAll('.kiosk-dish-card');
    const categoryTitle = document.getElementById('kiosk-category-title');

    catButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const filter = btn.dataset.categoryFilter;

            catButtons.forEach((b) => {
                b.classList.remove('active', 'bg-[#EA580C]', 'text-white', 'shadow-md', 'shadow-orange-600/20');
                b.classList.add('bg-[#FAF6F0]', 'text-[#1C140D]');
                const icon = b.querySelector('i');
                if (icon) icon.classList.add('text-[#EA580C]');
            });

            btn.classList.add('active', 'bg-[#EA580C]', 'text-white', 'shadow-md', 'shadow-orange-600/20');
            btn.classList.remove('bg-[#FAF6F0]', 'text-[#1C140D]');
            const activeIcon = btn.querySelector('i');
            if (activeIcon) activeIcon.classList.remove('text-[#EA580C]');

            if (categoryTitle) {
                const labelSpan = btn.querySelector('span');
                categoryTitle.textContent = labelSpan ? labelSpan.textContent : 'All Items';
            }

            dishCards.forEach((card) => {
                if (filter === 'all' || card.dataset.categoryId === filter) {
                    card.classList.remove('hidden');
                } else {
                    card.classList.add('hidden');
                }
            });
        });
    });

    // Quick Add (+ Add)
    document.querySelectorAll('.kiosk-quick-add-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const productId = btn.dataset.productId;
            const originalHtml = btn.innerHTML;
            btn.disabled = true;

            try {
                const data = await postKiosk('/kiosk/cart/add', { product_id: productId, quantity: 1 });
                updateTrayUI(data.tray, data.total, data.count);
                btn.innerHTML = '<i class="fa-solid fa-check"></i><span>Added</span>';
                setTimeout(() => {
                    btn.innerHTML = originalHtml;
                    btn.disabled = false;
                }, 700);
            } catch (err) {
                alert(err.message);
                btn.disabled = false;
            }
        });
    });

    // Customization Modal Helpers
    function updateModalTotal() {
        let addonsSum = 0;
        document.querySelectorAll('input[name="modal_addon"]:checked').forEach((cb) => {
            addonsSum += Number(cb.dataset.price || 0);
        });
        const total = (modalState.basePrice + addonsSum) * modalState.quantity;
        if (modalItemTotal) modalItemTotal.textContent = formatPeso(total);
        if (modalQtyValue) modalQtyValue.textContent = modalState.quantity;
    }

    function renderModalAddons(categoryId) {
        if (!modalAddonsContainer) return;
        const map = config.addonsByCategory || {};
        const groups = map[String(categoryId)] || map[categoryId] || [];

        if (!groups || groups.length === 0) {
            modalAddonsContainer.innerHTML = '<div class="text-xs text-stone-400 italic">No optional add-ons for this category.</div>';
            return;
        }

        modalAddonsContainer.innerHTML = groups.map((grp) => `
            <div>
                <h4 class="text-xs font-extrabold uppercase tracking-wider text-stone-600 mb-2.5">${escapeHtml(grp.group_name)}</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    ${(grp.items || []).map((item) => `
                        <label class="flex items-center justify-between p-3.5 rounded-2xl border border-stone-200 hover:border-[#EA580C] cursor-pointer transition has-[:checked]:border-[#EA580C] has-[:checked]:bg-orange-50/70">
                            <span class="flex items-center gap-2.5">
                                <input type="checkbox" name="modal_addon" value="${Number(item.id)}" data-price="${Number(item.price)}" class="w-5 h-5 accent-[#EA580C] rounded">
                                <span class="font-bold text-sm text-[#1C140D]">${escapeHtml(item.name)}</span>
                            </span>
                            <span class="text-xs font-extrabold text-[#EA580C]">+${formatPeso(item.price)}</span>
                        </label>
                    `).join('')}
                </div>
            </div>
        `).join('');

        modalAddonsContainer.querySelectorAll('input[name="modal_addon"]').forEach((cb) => {
            cb.addEventListener('change', updateModalTotal);
        });
    }

    function openCustomizeModal(btn) {
        modalState = {
            productId: Number(btn.dataset.productId),
            basePrice: Number(btn.dataset.productPrice || 0),
            quantity: 1,
            tags: new Set()
        };

        if (modalDishCategory) modalDishCategory.textContent = btn.dataset.productCategory || 'Canteen Dish';
        if (modalDishName) modalDishName.textContent = btn.dataset.productName || '';
        if (modalDishDesc) modalDishDesc.textContent = btn.dataset.productDesc || '';

        renderModalAddons(btn.dataset.productCategoryId || 0);

        document.querySelectorAll('.modal-prep-tag').forEach((tagBtn) => {
            tagBtn.classList.remove('bg-[#EA580C]', 'text-white', 'border-[#EA580C]');
            tagBtn.classList.add('bg-[#FAF6F0]', 'text-[#1C140D]', 'border-stone-200');
        });

        updateModalTotal();
        if (modal) {
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeCustomizeModal() {
        if (modal) modal.classList.add('hidden');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('.kiosk-customize-btn').forEach((btn) => {
        btn.addEventListener('click', () => openCustomizeModal(btn));
    });

    if (modalCloseBtn) modalCloseBtn.addEventListener('click', closeCustomizeModal);
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeCustomizeModal();
        });
    }

    if (modalQtyMinus) {
        modalQtyMinus.addEventListener('click', () => {
            if (modalState.quantity > 1) {
                modalState.quantity -= 1;
                updateModalTotal();
            }
        });
    }
    if (modalQtyPlus) {
        modalQtyPlus.addEventListener('click', () => {
            if (modalState.quantity < 99) {
                modalState.quantity += 1;
                updateModalTotal();
            }
        });
    }

    document.querySelectorAll('input[name="modal_addon"]').forEach((cb) => {
        cb.addEventListener('change', updateModalTotal);
    });

    document.querySelectorAll('.modal-prep-tag').forEach((tagBtn) => {
        tagBtn.addEventListener('click', () => {
            const tag = tagBtn.dataset.tag;
            if (modalState.tags.has(tag)) {
                modalState.tags.delete(tag);
                tagBtn.classList.remove('bg-[#EA580C]', 'text-white', 'border-[#EA580C]');
                tagBtn.classList.add('bg-[#FAF6F0]', 'text-[#1C140D]', 'border-stone-200');
            } else {
                modalState.tags.add(tag);
                tagBtn.classList.add('bg-[#EA580C]', 'text-white', 'border-[#EA580C]');
                tagBtn.classList.remove('bg-[#FAF6F0]', 'text-[#1C140D]', 'border-stone-200');
            }
        });
    });

    if (modalAddOrderBtn) {
        modalAddOrderBtn.addEventListener('click', async () => {
            const selectedAddons = Array.from(document.querySelectorAll('input[name="modal_addon"]:checked')).map((cb) => cb.value);
            const selectedTags = Array.from(modalState.tags);
            modalAddOrderBtn.disabled = true;

            try {
                const data = await postKiosk('/kiosk/cart/add', {
                    product_id: modalState.productId,
                    quantity: modalState.quantity,
                    addons: selectedAddons,
                    tags: selectedTags
                });
                updateTrayUI(data.tray, data.total, data.count);
                closeCustomizeModal();
            } catch (err) {
                alert(err.message);
            } finally {
                modalAddOrderBtn.disabled = false;
            }
        });
    }

    // Tray Drawer Controls
    function openTrayDrawer() {
        renderTrayDrawer();
        if (trayDrawer) {
            trayDrawer.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeTrayDrawer() {
        if (trayDrawer) trayDrawer.classList.add('hidden');
        document.body.style.overflow = '';
    }

    if (viewTrayBtn) viewTrayBtn.addEventListener('click', openTrayDrawer);
    if (trayCloseBtn) trayCloseBtn.addEventListener('click', closeTrayDrawer);
    if (trayDrawer) {
        trayDrawer.addEventListener('click', (e) => {
            if (e.target === trayDrawer) closeTrayDrawer();
        });
    }

    if (trayItemsEl) {
        trayItemsEl.addEventListener('click', async (e) => {
            const qtyBtn = e.target.closest('.tray-qty-btn');
            if (qtyBtn) {
                const cartKey = qtyBtn.dataset.cartKey;
                const nextQty = Number(qtyBtn.dataset.nextQty);
                try {
                    const data = await postKiosk('/kiosk/cart/update', { cart_key: cartKey, quantity: nextQty });
                    updateTrayUI(data.tray, data.total, data.count);
                } catch (err) {
                    alert(err.message);
                }
                return;
            }

            const removeBtn = e.target.closest('.tray-remove-btn');
            if (removeBtn) {
                const cartKey = removeBtn.dataset.cartKey;
                try {
                    const data = await postKiosk('/kiosk/cart/remove', { cart_key: cartKey });
                    updateTrayUI(data.tray, data.total, data.count);
                } catch (err) {
                    alert(err.message);
                }
            }
        });
    }

    // Initialize UI on load
    updateTrayUI(config.tray, config.total, config.count);
})();
