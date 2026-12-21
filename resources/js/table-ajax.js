export function registerTableAjax(Alpine) {
    Alpine.data('tableAjax', (initialSearch = '', initialStatus = '') => ({
        searchQuery: initialSearch,
        statusFilter: initialStatus,
        perPage: new URLSearchParams(window.location.search).get('per_page') || '10',
        isTableLoading: false,
        init() {
            this.$watch('searchQuery', (value, oldValue) => {
                if (value === oldValue) return;
                this.updateUrlAndFetch();
            });
            this.$watch('statusFilter', (value, oldValue) => {
                if (value === oldValue) return;
                this.updateUrlAndFetch();
            });
            this.$watch('perPage', (value, oldValue) => {
                if (value === oldValue) return;
                this.updateUrlAndFetch();
            });
        },
        updateUrlAndFetch() {
            const url = new URL(window.location.href);
            if (this.searchQuery) {
                url.searchParams.set('search', this.searchQuery);
            } else {
                url.searchParams.delete('search');
            }
            if (this.statusFilter) {
                url.searchParams.set('status', this.statusFilter);
            } else {
                url.searchParams.delete('status');
            }
            if (this.perPage && this.perPage !== '10') {
                url.searchParams.set('per_page', this.perPage);
            } else if (this.perPage === '10') {
                url.searchParams.delete('per_page');
            }
            url.searchParams.delete('page');
            this.fetchData(url.toString());
            window.history.pushState({}, '', url);
        },
        fetchData(url) {
            this.isTableLoading = true;
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then((res) => res.text())
                .then((html) => {
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const newContent = doc.querySelector('#table-container');
                    const currentContainer = document.getElementById('table-container');
                    if (newContent && currentContainer) {
                        currentContainer.innerHTML = newContent.innerHTML;
                        if (window.Alpine) {
                            window.Alpine.initTree(currentContainer);
                        }
                    }
                    this.isTableLoading = false;
                })
                .catch(() => {
                    this.isTableLoading = false;
                });
        },
        handlePaginationClick(event) {
            const link = event.target.closest('nav[role=navigation] a');
            if (link) {
                event.preventDefault();
                this.fetchData(link.href);
                window.history.pushState({}, '', link.href);
            }
        },
    }));
}
