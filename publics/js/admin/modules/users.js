export function initialize(root) {
    const search = root.querySelector('[data-admin-search]');
    if (!search) return;

    const table = root.querySelector(search.dataset.adminSearch);
    if (!table) return;

    search.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase();
        table.querySelectorAll('tbody tr').forEach((row) => {
            row.hidden = query !== '' && !row.textContent.toLocaleLowerCase().includes(query);
        });
    });
}
