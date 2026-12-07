document.addEventListener('DOMContentLoaded', () => {
    // Mobile sidebar drawer toggle
    const sidebar = document.getElementById('mobile-sidebar');
    const backdrop = document.getElementById('mobile-sidebar-backdrop');
    const openBtn = document.getElementById('open-sidebar-btn');
    const closeBtn = document.getElementById('close-sidebar-btn');

    const toggleSidebar = (open) => {
        if (!sidebar || !backdrop) return;
        if (open) {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
            openBtn?.setAttribute('aria-expanded', 'true');
        } else {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
            openBtn?.setAttribute('aria-expanded', 'false');
        }
    };

    openBtn?.addEventListener('click', () => toggleSidebar(true));
    closeBtn?.addEventListener('click', () => toggleSidebar(false));
    backdrop?.addEventListener('click', () => toggleSidebar(false));

    // Copy Public User ID buttons
    document.querySelectorAll('[data-copy-text]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const text = btn.getAttribute('data-copy-text') || '';
            if (!text) return;
            try {
                await navigator.clipboard.writeText(text);
                const original = btn.innerHTML;
                btn.innerHTML = 'Copied!';
                setTimeout(() => {
                    btn.innerHTML = original;
                }, 1600);
            } catch {
                // Fallback ignored
            }
        });
    });

    // Confirmation prompts on destructive forms
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm');
            if (message && !window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // PNG Evidence preview & instant size/type feedback
    const evidenceInput = document.getElementById('evidence-file-input');
    const previewWrap = document.getElementById('evidence-preview-wrapper');
    const previewImg = document.getElementById('evidence-preview-image');
    const previewMeta = document.getElementById('evidence-preview-meta');

    evidenceInput?.addEventListener('change', () => {
        const file = evidenceInput.files?.[0];
        if (!file || !previewWrap || !previewImg || !previewMeta) {
            previewWrap?.classList.add('hidden');
            return;
        }

        const sizeKb = (file.size / 1024).toFixed(1);
        const isPng = file.type === 'image/png' || file.name.toLowerCase().endsWith('.png');
        const withinLimit = file.size <= 2048 * 1024;

        previewMeta.textContent = `${file.name} (${sizeKb} KB)` + (!isPng ? ' — Must be PNG!' : !withinLimit ? ' — Exceeds 2 MB limit!' : '');
        previewMeta.className = (!isPng || !withinLimit)
            ? 'text-xs font-medium text-rose-700 mt-2'
            : 'text-xs font-medium text-muted mt-2';

        if (isPng) {
            const reader = new FileReader();
            reader.onload = (e) => {
                previewImg.src = e.target?.result;
                previewWrap.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        } else {
            previewWrap.classList.remove('hidden');
            previewImg.removeAttribute('src');
        }
    });
});
