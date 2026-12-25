(() => {
    const form = document.getElementById('return-form');
    const rows = [...form.querySelectorAll('.return-line')];
    function calculate() {
        let cents = 0;
        let full = rows.length === Number(form.dataset.count);
        for (const row of rows) {
            const selected = row.querySelector('[type=checkbox]').checked;
            const field = row.querySelector('[type=number]');
            field.disabled = !selected;
            const qty = selected && field.validity.valid ? field.valueAsNumber : 0;
            if (qty !== Number(row.dataset.bought)) full = false;
            cents += qty * Number(row.dataset.price);
        }
        if (full) cents = Number(form.dataset.total);
        form.querySelector('output').textContent = 'Estimated refund · Rs. ' +
            (cents / 100).toLocaleString('en-US', {minimumFractionDigits: 2});
        form.querySelector('button').disabled = cents <= 0;
    }
    form.addEventListener('input', calculate);
    window.addEventListener('pageshow', calculate);
    calculate();
})();
