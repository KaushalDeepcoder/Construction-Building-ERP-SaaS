export function initProductMaterialRows() {
    let bomIdx = 1;

    document.addEventListener('click', (event) => {
        const addBtn = event.target.closest('[data-add-material-row]');
        if (!addBtn) {
            return;
        }

        const list = document.getElementById('bom-materials-list');
        if (!list || !list.firstElementChild) {
            return;
        }

        const clone = list.firstElementChild.cloneNode(true);
        clone.querySelectorAll('select, input').forEach((el) => {
            el.name = el.name.replace(/\[\d+\]/, `[${bomIdx}]`);
            el.value = '';
        });
        bomIdx++;
        list.appendChild(clone);
    });
}
