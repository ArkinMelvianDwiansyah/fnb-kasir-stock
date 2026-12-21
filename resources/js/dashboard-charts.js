export function registerDashboardMetrics(Alpine) {
    Alpine.data('dashboardMetrics', (options = {}) => {
        const theme = options.theme === 'sky' ? 'sky' : 'emerald';
        const palette = theme === 'sky'
            ? {
                primary: '#0284c7',
                primarySoft: 'rgba(2, 132, 199, 0.24)',
                primaryFade: 'rgba(2, 132, 199, 0.01)',
                prevLine: '#94a3b8',
                font: "'Plus Jakarta Sans', sans-serif",
            }
            : {
                primary: '#10b981',
                primarySoft: 'rgba(16, 185, 129, 0.24)',
                primaryFade: 'rgba(16, 185, 129, 0.01)',
                prevLine: '#94a3b8',
                font: "'Inter', sans-serif",
            };

        let areaChartInstance = null;

        return {
            theme,
            filter: '7_days',
            isLoading: true,
            trendView: 'bars',
            label: '7 Hari Terakhir',
            summary: {
                revenue: 0,
                shipping: 0,
                revenue_change: 0,
                transactions: 0,
                transactions_change: 0,
                items_sold: 0,
                items_sold_change: 0,
                low_stock_count: 0,
            },
            trendData: { labels: [], current: [], previous: [] },
            topProducts: [],
            peakHours: { labels: [], data: [] },
            paymentMethods: {},
            orderTypes: {},

            initDashboard() {
                this.fetchData();
                this.$watch('trendView', (mode) => {
                    if (mode === 'area') {
                        this.$nextTick(() => this.renderAreaChart());
                    }
                });
            },

            async fetchData() {
                this.isLoading = true;
                try {
                    const res = await fetch(`/api/dashboard/chart-data?filter=${this.filter}`, {
                        headers: { Accept: 'application/json' },
                    });
                    const data = await res.json();
                    this.summary = data.summary || this.summary;
                    this.label = data.label || this.label;
                    this.trendData = data.trend || { labels: [], current: [], previous: [] };
                    this.topProducts = Array.isArray(data.top_products) ? data.top_products : [];
                    this.peakHours = data.peak_hours || { labels: [], data: [] };
                    this.paymentMethods = data.payment_methods || {};
                    this.orderTypes = data.order_types || {};

                    if (this.trendView === 'area') {
                        this.$nextTick(() => this.renderAreaChart());
                    }
                } catch (err) {
                    console.error('Gagal mengambil data dashboard', err);
                } finally {
                    this.isLoading = false;
                }
            },

            formatRp(val) {
                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 0,
                }).format(Number(val || 0));
            },

            formatShortRp(val) {
                const num = Number(val || 0);
                if (num >= 1000000000) return 'Rp ' + (num / 1000000000).toFixed(1).replace(/\.0$/, '').replace('.', ',') + 'M';
                if (num >= 1000000) return 'Rp ' + (num / 1000000).toFixed(1).replace(/\.0$/, '').replace('.', ',') + 'jt';
                if (num >= 1000) return 'Rp ' + Math.round(num / 1000) + 'rb';
                return 'Rp ' + Math.round(num);
            },

            formatNumber(val) {
                return new Intl.NumberFormat('id-ID').format(Number(val || 0));
            },

            badgeClass(val) {
                const num = Number(val || 0);
                if (num > 0) return 'text-emerald-700 bg-emerald-50 border border-emerald-200/70';
                if (num < 0) return 'text-red-700 bg-red-50 border border-red-200/70';
                return 'text-slate-600 bg-slate-100 border border-slate-200/60';
            },

            badgeLabel(val) {
                const num = Number(val || 0);
                if (num > 0) return '+' + Math.abs(num) + '%';
                if (num < 0) return '-' + Math.abs(num) + '%';
                return '0%';
            },

            get maxTrend() {
                if (!this.trendData.current || this.trendData.current.length === 0) return 0;
                return Math.max(...this.trendData.current.map((v) => Number(v || 0)));
            },

            get peakTrendLabel() {
                if (this.maxTrend <= 0) return '';
                const idx = this.trendData.current.findIndex((v) => Number(v || 0) === this.maxTrend);
                return idx >= 0 ? (this.trendData.labels[idx] || '') : '';
            },

            getBarHeight(val) {
                const max = this.maxTrend;
                const num = Number(val || 0);
                if (max <= 0 || num <= 0) return 0;
                return Math.max(14, Math.round((num / max) * 100));
            },

            isMaxTrend(val) {
                return this.maxTrend > 0 && Number(val || 0) === this.maxTrend;
            },

            get maxTopProductRevenue() {
                if (!this.topProducts.length) return 0;
                return Math.max(...this.topProducts.map((p) => Number(p.total_revenue || 0)));
            },

            get totalTopProductsRevenue() {
                return this.topProducts.reduce((sum, p) => sum + Number(p.total_revenue || 0), 0);
            },

            productBarWidth(revenue) {
                if (this.maxTopProductRevenue <= 0) return 0;
                return Math.max(10, Math.round((Number(revenue || 0) / this.maxTopProductRevenue) * 100));
            },

            productShare(revenue) {
                const total = Number(this.summary.revenue || 0) || this.totalTopProductsRevenue;
                if (total <= 0) return 0;
                return Math.round((Number(revenue || 0) / total) * 100);
            },

            get peakHourStats() {
                const values = Array.isArray(this.peakHours.data) ? this.peakHours.data.map((v) => Number(v || 0)) : [];
                const labels = Array.isArray(this.peakHours.labels) ? this.peakHours.labels : [];
                const total = values.reduce((a, b) => a + b, 0);
                const max = values.length ? Math.max(...values) : 0;
                const peakIndex = max > 0 ? values.indexOf(max) : -1;
                const activeHours = values.filter((v) => v > 0).length;

                return {
                    values,
                    labels,
                    total,
                    max,
                    activeHours,
                    peakLabel: peakIndex >= 0 ? (labels[peakIndex] || '') : '-',
                    peakCount: max,
                };
            },

            hourBarHeight(count) {
                const max = this.peakHourStats.max;
                if (max <= 0 || count <= 0) return 0;
                return Math.max(18, Math.round((count / max) * 100));
            },

            get shiftBuckets() {
                const values = this.peakHourStats.values;
                const sumRange = (start, end) => {
                    let s = 0;
                    for (let h = start; h <= end; h++) s += Number(values[h] || 0);
                    return s;
                };
                const raw = [
                    { key: 'morning', label: 'Pagi', range: '06-11', count: sumRange(6, 11) },
                    { key: 'noon', label: 'Siang', range: '12-16', count: sumRange(12, 16) },
                    { key: 'evening', label: 'Sore-Malam', range: '17-21', count: sumRange(17, 21) },
                    { key: 'night', label: 'Malam Larut', range: '22-05', count: sumRange(22, 23) + sumRange(0, 5) },
                ];
                const total = raw.reduce((a, b) => a + b.count, 0);
                const maxShift = raw.length ? Math.max(...raw.map((r) => r.count)) : 0;
                return raw.map((bucket) => ({
                    ...bucket,
                    percent: total > 0 ? Math.round((bucket.count / total) * 100) : 0,
                    isPeak: maxShift > 0 && bucket.count === maxShift,
                }));
            },

            get paymentBreakdown() {
                const entries = Object.entries(this.paymentMethods || {})
                    .map(([key, val]) => ({ key: String(key).toLowerCase(), amount: Number(val || 0) }))
                    .filter((item) => item.amount > 0)
                    .sort((a, b) => b.amount - a.amount);

                const total = entries.reduce((sum, e) => sum + e.amount, 0);
                const metaMap = {
                    cash: { label: 'Tunai', colorClass: this.theme === 'sky' ? 'bg-sky-500' : 'bg-emerald-500', dotClass: this.theme === 'sky' ? 'bg-sky-500' : 'bg-emerald-500' },
                    qris: { label: 'QRIS', colorClass: 'bg-indigo-500', dotClass: 'bg-indigo-500' },
                    transfer: { label: 'Transfer', colorClass: 'bg-amber-500', dotClass: 'bg-amber-500' },
                };

                return {
                    total,
                    items: entries.map((item) => {
                        const meta = metaMap[item.key] || {
                            label: item.key.toUpperCase(),
                            colorClass: 'bg-slate-500',
                            dotClass: 'bg-slate-500',
                        };
                        return {
                            ...item,
                            ...meta,
                            percent: total > 0 ? Math.round((item.amount / total) * 100) : 0,
                        };
                    }),
                };
            },

            get orderTypeBreakdown() {
                const defs = [
                    { key: 'dine_in', label: 'Dine-In', barClass: 'from-sky-600 to-sky-400' },
                    { key: 'takeaway', label: 'Takeaway', barClass: 'from-indigo-500 to-violet-400' },
                    { key: 'delivery', label: 'Delivery', barClass: 'from-amber-500 to-orange-400' },
                ];

                const rows = defs.map((def) => {
                    const raw = this.orderTypes?.[def.key] || {};
                    return {
                        ...def,
                        count: Number(raw.count || 0),
                        amount: Number(raw.revenue || 0),
                    };
                });

                const total = rows.reduce((sum, r) => sum + r.amount, 0);
                const totalCount = rows.reduce((sum, r) => sum + r.count, 0);

                return {
                    total,
                    totalCount,
                    items: rows.map((row) => ({
                        ...row,
                        percent: total > 0 ? Math.round((row.amount / total) * 100) : 0,
                    })),
                };
            },

            renderAreaChart() {
                const canvas = document.getElementById('trendAreaChart');
                if (!canvas || typeof window.Chart === 'undefined') return;

                if (areaChartInstance) {
                    areaChartInstance.destroy();
                    areaChartInstance = null;
                }

                const ctx = canvas.getContext('2d');
                const gradient = ctx.createLinearGradient(0, 0, 0, canvas.height || 240);
                gradient.addColorStop(0, palette.primarySoft);
                gradient.addColorStop(1, palette.primaryFade);

                const labels = this.trendData.labels || [];
                const current = (this.trendData.current || []).map((v) => Number(v || 0));
                const previous = (this.trendData.previous || []).map((v) => Number(v || 0));

                window.Chart.defaults.font.family = palette.font;
                window.Chart.defaults.color = '#64748b';

                areaChartInstance = new window.Chart(ctx, {
                    type: 'line',
                    data: {
                        labels,
                        datasets: [
                            {
                                label: 'Periode Ini',
                                data: current,
                                borderColor: palette.primary,
                                backgroundColor: gradient,
                                borderWidth: 3,
                                fill: true,
                                tension: 0.42,
                                pointRadius: current.map((v) => (v === this.maxTrend && v > 0 ? 5 : 2)),
                                pointHoverRadius: 6,
                                pointBackgroundColor: '#ffffff',
                                pointBorderColor: palette.primary,
                                pointBorderWidth: 2.5,
                            },
                            {
                                label: 'Periode Lalu',
                                data: previous,
                                borderColor: palette.prevLine,
                                borderDash: [5, 5],
                                borderWidth: 1.75,
                                fill: false,
                                tension: 0.42,
                                pointRadius: 0,
                                pointHoverRadius: 4,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                                align: 'end',
                                labels: { usePointStyle: true, boxWidth: 7, font: { size: 11 } },
                            },
                            tooltip: {
                                callbacks: {
                                    label: (context) => `${context.dataset.label}: ${this.formatRp(context.raw)}`,
                                },
                            },
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                ticks: { font: { size: 11 }, color: '#64748b' },
                            },
                            y: {
                                beginAtZero: true,
                                grid: { color: '#f1f5f9' },
                                ticks: {
                                    maxTicksLimit: 5,
                                    font: { size: 11 },
                                    callback: (val) => this.formatShortRp(val),
                                },
                            },
                        },
                    },
                });
            },
        };
    });
}
