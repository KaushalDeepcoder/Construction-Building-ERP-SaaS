export function initImagePreviews() {
    document.addEventListener('change', (event) => {
        const input = event.target.closest('[data-image-preview]');
        if (!input) {
            return;
        }

        const targetSelector = input.getAttribute('data-image-preview');
        const container = targetSelector ? document.querySelector(targetSelector) : null;
        if (!container) {
            return;
        }

        const mode = input.getAttribute('data-preview-mode') || 'single';
        if (mode === 'multiple') {
            container.innerHTML = '';
            Array.from(input.files || []).forEach((file) => {
                if (!file.type.startsWith('image/')) {
                    return;
                }
                const reader = new FileReader();
                reader.onload = (e) => {
                    const img = document.createElement('img');
                    img.src = e.target?.result || '';
                    img.alt = file.name;
                    img.className = 'h-16 w-16 rounded-lg border border-gray-200 object-cover dark:border-gray-700';
                    container.appendChild(img);
                };
                reader.readAsDataURL(file);
            });
            return;
        }

        const file = input.files?.[0];
        if (!file || !file.type.startsWith('image/')) {
            return;
        }

        const imgEl = container.tagName === 'IMG' ? container : container.querySelector('img');
        const reader = new FileReader();
        reader.onload = (e) => {
            if (imgEl) {
                imgEl.src = e.target?.result || '';
                imgEl.classList.remove('hidden');
            }
            container.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    });
}
