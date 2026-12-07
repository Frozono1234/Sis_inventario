export function initialize(root) {
    const search = root.querySelector('[data-admin-search]');
    const status = root.querySelector('[data-admin-status-filter]');
    const table = root.querySelector(search?.dataset.adminSearch || status?.dataset.adminStatusFilter);
    if (!table) return;

    const apply = () => {
        const query = search?.value.trim().toLocaleLowerCase() || '';
        const state = status?.value.trim().toLocaleLowerCase() || '';
        let visibleCount = 0;

        table.querySelectorAll('tbody tr:not([data-admin-empty])').forEach((row) => {
            const rowState = row.querySelector('.estado')?.textContent.trim()
                || row.querySelector('select[name="estado"]')?.value.trim()
                || '';
            const normalizedState = rowState.toLocaleLowerCase();
            row.hidden = (query !== '' && !row.textContent.toLocaleLowerCase().includes(query))
                || (state !== '' && normalizedState !== state);
            if (!row.hidden) visibleCount += 1;
        });

        const emptyRow = table.querySelector('[data-admin-empty]');
        if (emptyRow) emptyRow.hidden = visibleCount > 0;
    };

    search?.addEventListener('input', apply);
    status?.addEventListener('change', apply);
}
