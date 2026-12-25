document.querySelectorAll('.forecast-download').forEach(button => {
    button.addEventListener('click', async event => {
        event.preventDefault();
        if (button.hasAttribute('aria-busy')) return;
        const status = document.getElementById('forecast-status');
        button.setAttribute('aria-busy', 'true');
        status.textContent = 'Preparing report…';
        try {
            const url = new URL(button.href);
            url.searchParams.set('browser', '1');
            const response = await fetch(url, {cache: 'no-store'});
            if (!response.ok || response.redirected) throw new Error();
            const ext = url.searchParams.get('export');
            const binary = atob((await response.json()).data);
            if (!binary.startsWith(ext === 'pdf' ? '%PDF-' : 'PK')) throw new Error();
            const data = Uint8Array.from(binary, char => char.charCodeAt(0));
            const type = ext === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
            const link = document.createElement('a');
            link.href = URL.createObjectURL(new Blob([data], {type}));
            link.download = 'ElectroDeals-forecast.' + ext;
            document.body.append(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(link.href), 60000);
            status.textContent = '';
        } catch {
            status.textContent = 'Unable to download. Refresh and try again.';
        } finally {
            button.removeAttribute('aria-busy');
        }
    });
});
