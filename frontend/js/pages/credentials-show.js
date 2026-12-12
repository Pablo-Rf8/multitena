document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-reveal-url]').forEach(button => {
        let timeout;
        const area = button.closest('.credential-secret');
        const output = area?.querySelector('[data-secret-output]');
        const copy = area?.querySelector('[data-copy-secret]');
        const errorBox = area?.querySelector('[data-secret-error]');
        let secret = null;
        const showError = (message) => {
            if (errorBox) {
                errorBox.textContent = message;
                errorBox.hidden = false;
            } else {
                window.alert(message);
            }
        };
        const clearError = () => {
            if (errorBox) {
                errorBox.textContent = '';
                errorBox.hidden = true;
            }
        };
        const clear = () => {
            secret = null;
            if (output) output.textContent = '••••••••';
            if (copy) copy.disabled = true;
            button.textContent = button.dataset.labelShow;
        };
        button.addEventListener('click', async () => {
            clearError();
            if (secret !== null) { clearTimeout(timeout); clear(); return; }
            button.disabled = true;
            try {
                const response = await fetch(button.dataset.revealUrl, {
                    method: 'POST', credentials: 'same-origin', cache: 'no-store',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json' },
                });
                if (!response.ok) throw new Error(button.dataset.errorReveal);
                const payload = await response.json().catch(() => null);
                if (!payload || typeof payload.value !== 'string') throw new Error(button.dataset.errorReveal);
                secret = payload.value;
                output.textContent = secret;
                if (copy) copy.disabled = false;
                button.textContent = button.dataset.labelHide;
                timeout = setTimeout(clear, 15000);
            } catch { showError(button.dataset.errorReveal); }
            finally { button.disabled = false; }
        });
        copy?.addEventListener('click', async () => {
            if (secret === null) return;
            clearError();
            try { await navigator.clipboard.writeText(secret); copy.textContent = copy.dataset.labelCopied; setTimeout(() => { copy.textContent = copy.dataset.labelCopy; }, 2000); }
            catch { showError(button.dataset.errorCopy); }
        });
        window.addEventListener('pagehide', clear);
    });
});
