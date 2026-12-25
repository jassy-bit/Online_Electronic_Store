(() => {
    const box = document.getElementById('ed-suggestions');
    if (!box) return;
    const form = box.closest('form');
    const input = form.querySelector('input[type=search]');
    let timer, request;

    function close() {
        clearTimeout(timer);
        request?.abort();
        box.hidden = true;
        box.replaceChildren();
    }

    input.addEventListener('input', () => {
        close();
        const query = input.value.trim();
        if (query.length < 2 || query.length > 80) return;
        timer = setTimeout(async () => {
            const controller = request = new AbortController();
            try {
                const response = await fetch('suggestions.php?q=' + encodeURIComponent(query), {
                    signal: controller.signal
                });
                if (!response.ok) return;
                const products = await response.json();
                if (controller.signal.aborted || !products.length) return;
                for (const product of products) {
                    const link = document.createElement('a');
                    link.href = 'products_details.php?id=' + product.id;
                    const price = document.createElement('strong');
                    price.textContent = 'Rs. ' + product.price;
                    link.append(product.name, price);
                    box.append(link);
                }
                box.hidden = false;
            } catch {
                // The regular search form remains available if suggestions fail.
            }
        }, 220);
    });

    form.addEventListener('keydown', event => {
        if (box.hidden) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            input.focus();
        } else if (['ArrowDown', 'ArrowUp'].includes(event.key)) {
            event.preventDefault();
            const items = [input, ...box.children];
            const offset = event.key === 'ArrowDown' ? 1 : -1;
            items[(items.indexOf(event.target) + offset + items.length) % items.length].focus();
        }
    });
    document.addEventListener('pointerdown', event => {
        if (!form.contains(event.target)) close();
    });
    form.addEventListener('focusout', () => {
        setTimeout(() => { if (!form.contains(document.activeElement)) close(); }, 0);
    });
})();
