<script>
    (() => {
        const badges = [...document.querySelectorAll('[data-payment-order]')];
        if (!badges.length) return;
        const endpoint = new URL(@json(route('marketplace.orders.statuses')));
        badges.forEach(badge => endpoint.searchParams.append('ids[]', badge.dataset.paymentOrder));
        let updating = false;
        const refresh = async () => {
            if (document.hidden || updating) return;
            updating = true;
            try {
                const response = await fetch(endpoint, {headers: {'Accept': 'application/json'}, cache: 'no-store'});
                if (!response.ok) return;
                const states = await response.json();
                badges.forEach(badge => {
                    const paid = states[badge.dataset.paymentOrder];
                    if (typeof paid !== 'boolean') return;
                    badge.textContent = paid ? '✓ Payment done' : 'Payment pending';
                    badge.classList.toggle('is-paid', paid);
                    badge.classList.toggle('is-pending', !paid);
                });
            } catch {
                // Keep the last known status if the local server is unavailable.
            } finally {
                updating = false;
            }
        };
        window.addEventListener('focus', refresh);
        document.addEventListener('visibilitychange', refresh);
        setInterval(refresh, 5000);
    })();
</script>
