<script>
    document.addEventListener('DOMContentLoaded', () => {
        const toolbar = document.querySelector('[data-live-table-toolbar]');
        const container = document.getElementById('table-container');
        const errorMessage = document.getElementById('live-table-error');

        if (!toolbar || !container || !errorMessage) {
            return;
        }

        const searchInput = toolbar.querySelector('[name="search"]');
        const statusSelect = toolbar.querySelector('[name="status"]');
        const sortSelect = toolbar.querySelector('[name="sort"]');
        let debounceTimer;
        let requestNumber = 0;

        const syncControls = (url) => {
            searchInput.value = url.searchParams.get('search') || '';
            statusSelect.value = url.searchParams.get('status') || statusSelect.dataset.default;
            sortSelect.value = url.searchParams.get('sort') || sortSelect.dataset.default;
        };

        const loadTable = async (targetUrl, replaceHistory = true) => {
            const url = new URL(targetUrl, window.location.origin);
            const currentRequest = ++requestNumber;
            errorMessage.textContent = '';

            try {
                const response = await fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html',
                    },
                });

                if (!response.ok) {
                    throw new Error(`Table request failed with status ${response.status}`);
                }

                const html = await response.text();

                if (currentRequest !== requestNumber) {
                    return;
                }

                container.innerHTML = html;
                syncControls(url);

                if (replaceHistory) {
                    window.history.replaceState({}, '', url);
                }
            } catch (error) {
                if (currentRequest === requestNumber) {
                    console.error('Unable to refresh the table.', error);
                    errorMessage.textContent = 'មិនអាចផ្ទុកទិន្នន័យបានទេ។ សូមព្យាយាមម្តងទៀត។';
                }
            }
        };

        const buildFilterUrl = () => {
            const url = new URL(window.location.href);
            const search = searchInput.value.trim();

            if (search) {
                url.searchParams.set('search', search);
            } else {
                url.searchParams.delete('search');
            }

            if (statusSelect.value === statusSelect.dataset.default) {
                url.searchParams.delete('status');
            } else {
                url.searchParams.set('status', statusSelect.value);
            }

            if (sortSelect.value === sortSelect.dataset.default) {
                url.searchParams.delete('sort');
            } else {
                url.searchParams.set('sort', sortSelect.value);
            }

            url.searchParams.delete('page');

            return url;
        };

        const refreshFilters = () => loadTable(buildFilterUrl());

        toolbar.addEventListener('submit', (event) => event.preventDefault());
        searchInput.addEventListener('input', () => {
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(refreshFilters, 300);
        });
        statusSelect.addEventListener('change', refreshFilters);
        sortSelect.addEventListener('change', refreshFilters);

        container.addEventListener('click', (event) => {
            const link = event.target.closest('a[href]');

            if (!link) {
                return;
            }

            const url = new URL(link.href, window.location.origin);
            if (url.origin !== window.location.origin || url.pathname !== window.location.pathname) {
                return;
            }

            event.preventDefault();
            loadTable(url);
        });

        window.addEventListener('popstate', () => {
            const url = new URL(window.location.href);
            syncControls(url);
            loadTable(url, false);
        });

        syncControls(new URL(window.location.href));
    });
</script>
