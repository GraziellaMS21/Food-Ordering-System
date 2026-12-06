(function () {
    const IDLE_SECONDS = Number(window.__KIOSK_IDLE_SECONDS__) || 45;
    const COUNTDOWN_SECONDS = 15;

    let idleTimer = null;
    let countdownTimer = null;
    let remaining = COUNTDOWN_SECONDS;
    let modalOpen = false;

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = (window.__KIOSK_CONFIG__ && window.__KIOSK_CONFIG__.csrfToken)
        || (window.__KIOSK_IDLE_CSRF__)
        || (csrfMeta ? csrfMeta.getAttribute('content') : '');

    // Build high-contrast inactivity modal
    const modal = document.createElement('div');
    modal.id = 'kiosk-idle-modal';
    modal.className = 'hidden fixed inset-0 z-[100] flex items-center justify-center p-4 bg-[#1C140D]/75 backdrop-blur-sm';
    modal.innerHTML = `
        <div class="bg-white rounded-3xl border border-amber-200 shadow-2xl max-w-md w-full p-8 text-center space-y-5">
            <div class="w-16 h-16 rounded-2xl bg-orange-100 text-[#EA580C] flex items-center justify-center text-3xl mx-auto">
                <i class="fa-solid fa-clock"></i>
            </div>
            <div class="space-y-2">
                <h3 class="text-2xl font-extrabold text-[#1C140D]">Are you still there?</h3>
                <p class="text-sm text-stone-600">
                    Resetting kiosk for the next customer in
                    <span id="kiosk-idle-countdown" class="font-black text-[#EA580C] text-base">15s</span>...
                </p>
            </div>
            <button
                type="button"
                id="kiosk-still-ordering-btn"
                class="w-full py-4 px-6 rounded-2xl bg-[#EA580C] hover:bg-orange-700 text-white font-extrabold text-base shadow-lg transition cursor-pointer"
            >
                I'm Still Ordering
            </button>
        </div>
    `;
    document.body.appendChild(modal);

    const countdownEl = document.getElementById('kiosk-idle-countdown');
    const stillBtn = document.getElementById('kiosk-still-ordering-btn');

    async function triggerReset() {
        clearTimers();
        try {
            const body = new URLSearchParams();
            body.append('csrf_token', csrfToken);
            const res = await fetch('/kiosk/reset', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: body.toString()
            });
            const data = await res.json();
            window.location.href = (data && data.redirect) ? data.redirect : '/order/dining';
        } catch (e) {
            window.location.href = '/order/dining';
        }
    }

    function clearTimers() {
        if (idleTimer) clearTimeout(idleTimer);
        if (countdownTimer) clearInterval(countdownTimer);
        idleTimer = null;
        countdownTimer = null;
    }

    function openIdleModal() {
        modalOpen = true;
        remaining = COUNTDOWN_SECONDS;
        if (countdownEl) countdownEl.textContent = remaining + 's';
        modal.classList.remove('hidden');

        countdownTimer = setInterval(() => {
            remaining -= 1;
            if (countdownEl) countdownEl.textContent = Math.max(0, remaining) + 's';
            if (remaining <= 0) {
                triggerReset();
            }
        }, 1000);
    }

    function resetIdleTimer() {
        if (modalOpen) return;
        clearTimers();
        idleTimer = setTimeout(openIdleModal, IDLE_SECONDS * 1000);
    }

    if (stillBtn) {
        stillBtn.addEventListener('click', () => {
            modalOpen = false;
            modal.classList.add('hidden');
            clearTimers();
            resetIdleTimer();
        });
    }

    ['click', 'touchstart', 'keydown', 'scroll'].forEach((evt) => {
        document.addEventListener(evt, resetIdleTimer, { passive: true });
    });

    resetIdleTimer();
})();
