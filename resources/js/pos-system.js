export function registerPosSystem(Alpine) {
    Alpine.data('posSystem', (inlineConfig = null) => {
        const config = { ...(window.__POS_CONFIG__ || {}), ...(inlineConfig || {}) };
        const routes = config.routes || {};
        const defaultOrderType = config.defaultOrderType ?? '';

        return {
            allProducts: Array.isArray(config.allProducts) ? config.allProducts : [],

            defaultPrintMethod: config.defaultPrintMethod || 'browser',
            autoPrint: Boolean(config.autoPrint),
            qzPrinterName: config.qzPrinterName || '',
            taxEnabled: Boolean(config.taxEnabled),
            taxName: config.taxName || 'PPN',
            taxRate: Number(config.taxRate || 0),
            maxDiscountPercent: Number(config.maxDiscountPercent ?? 100),
            isOwner: Boolean(config.isOwner),

            searchQuery: '',
            selectedCategory: 'all',
            cart: [],
            mobileCartOpen: false,

            activePane: 'cart',
            paymentMethod: 'cash',
            cashReceived: 0,
            customerId: '',
            selectedBankAccountId: config.primaryBankAccountId ?? null,

            // F&B Light Fields
            orderType: defaultOrderType,
            tableNumber: '',
            guestName: '',
            editingNoteIndex: null,
            noteDraft: '',
            quickNoteTags: ['Less Ice', 'Less Sugar', 'Normal', 'Hangat', 'Pedas', 'Pisah Kuah'],

            showDiscount: false,
            discountType: 'nominal',
            discountInput: '',
            discountInputFormatted: '',
            showShipping: false,
            shippingInput: '',
            shippingInputFormatted: '',
            cashReceivedFormatted: '',
            isRefreshing: false,
            isSubmitting: false,
            pendingIdempotencyKey: null,
            refreshInterval: null,

            perPage: String(config.defaultPerPage || '20'),
            currentPage: 1,

            async refreshProducts(isAuto = false) {
                if (this.isRefreshing) return;
                this.isRefreshing = true;

                try {
                    const endpoint = isAuto ? routes.stockSync : routes.products;
                    const response = await fetch(endpoint, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    if (response.ok) {
                        const data = await response.json();

                        if (isAuto) {
                            this.allProducts.forEach((product) => {
                                const updated = data.find((p) => p.id === product.id);
                                if (updated) {
                                    product.stock = updated.stock;
                                    product.stock_formatted = updated.stock_formatted;
                                }
                            });
                        } else {
                            this.allProducts = data;
                        }

                        this.cart.forEach((cartItem) => {
                            const updatedProduct = data.find((p) => p.id === cartItem.id);
                            if (updatedProduct) {
                                cartItem.stock = updatedProduct.stock;
                                if (!isAuto) {
                                    cartItem.price = cartItem.sale_unit === 'alt'
                                        ? updatedProduct.alt_sell_price
                                        : updatedProduct.price;
                                }
                            }
                        });

                        if (!isAuto) {
                            await new Promise((r) => setTimeout(r, 600));

                            Swal.fire({
                                icon: 'success',
                                title: 'Stok Diperbarui',
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timer: 2000,
                            });
                        }
                    }
                } catch (error) {
                    console.error('Gagal refresh data', error);
                    if (!isAuto) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: 'Koneksi ke server bermasalah',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 3000,
                        });
                    }
                } finally {
                    this.isRefreshing = false;
                }
            },

            init() {
                window.posInstance = this;

                this.startPolling();

                this.$watch('searchQuery', () => { this.currentPage = 1; });
                this.$watch('selectedCategory', () => { this.currentPage = 1; });
                this.$watch('cart', () => { this.pendingIdempotencyKey = null; }, { deep: true });
                this.$watch('discountInput', () => { this.pendingIdempotencyKey = null; });
                this.$watch('discountType', () => { this.pendingIdempotencyKey = null; });
                this.$watch('shippingInput', () => { this.pendingIdempotencyKey = null; });
                this.$watch('paymentMethod', () => { this.pendingIdempotencyKey = null; });
                this.$watch('customerId', () => { this.pendingIdempotencyKey = null; });
                this.$watch('selectedBankAccountId', () => { this.pendingIdempotencyKey = null; });
                this.$watch('orderType', () => { this.pendingIdempotencyKey = null; });
                this.$watch('tableNumber', () => { this.pendingIdempotencyKey = null; });
                this.$watch('guestName', () => { this.pendingIdempotencyKey = null; });

                document.addEventListener('visibilitychange', () => {
                    if (document.hidden) {
                        this.stopPolling();
                    } else {
                        this.refreshProducts(true);
                        this.startPolling();
                    }
                });
            },

            startPolling() {
                if (!this.refreshInterval) {
                    this.refreshInterval = setInterval(() => {
                        this.refreshProducts(true);
                    }, 15000);
                }
            },

            stopPolling() {
                if (this.refreshInterval) {
                    clearInterval(this.refreshInterval);
                    this.refreshInterval = null;
                }
            },

            get filteredProducts() {
                const q = this.searchQuery.trim().toLowerCase();
                return this.allProducts.filter((p) => {
                    const matchCategory = this.selectedCategory === 'all' || p.category_id == this.selectedCategory;
                    if (!matchCategory) return false;
                    if (!q) return true;
                    return (p.name && p.name.toLowerCase().includes(q))
                        || (p.sku && p.sku.toLowerCase().includes(q))
                        || (p.barcode && p.barcode.toLowerCase().includes(q));
                });
            },

            handleBarcodeEnter() {
                const q = this.searchQuery.trim().toLowerCase();
                if (!q) return;
                const exact = this.allProducts.find((p) =>
                    (p.barcode && p.barcode.toLowerCase() === q) ||
                    (p.sku && p.sku.toLowerCase() === q)
                );
                if (exact && exact.stock > 0) {
                    this.addToCart(exact, 'base');
                    this.searchQuery = '';
                }
            },

            getProductReservedBaseQty(productId, excludeIndex = -1) {
                return this.cart.reduce((sum, item, idx) => {
                    if (idx === excludeIndex || item.id !== productId) return sum;
                    return sum + (Number(item.base_qty_multiplier || 1) * Number(item.quantity || 0));
                }, 0);
            },

            getProductCartQty(productId) {
                return this.cart.reduce((sum, item) => {
                    if (item.id !== productId) return sum;
                    return sum + Number(item.quantity || 0);
                }, 0);
            },

            get totalItemsCount() {
                return this.cart.reduce((sum, item) => sum + Number(item.quantity || 0), 0);
            },

            get paginatedProducts() {
                if (this.perPage === 'all') return this.filteredProducts;
                const size = parseInt(this.perPage, 10) || 20;
                const safePage = Math.min(Math.max(1, this.currentPage), Math.max(1, this.totalPages));
                const start = (safePage - 1) * size;
                return this.filteredProducts.slice(start, start + size);
            },

            get totalPages() {
                if (this.perPage === 'all') return 1;
                const size = parseInt(this.perPage, 10) || 20;
                return Math.max(1, Math.ceil(this.filteredProducts.length / size));
            },

            setOrderType(type) {
                this.orderType = type;
                if (type !== 'dine_in') {
                    this.tableNumber = '';
                }
                if (type === 'delivery') {
                    this.showShipping = true;
                } else if (!Number(this.shippingInput)) {
                    this.showShipping = false;
                }
            },

            openNoteEditor(index) {
                if (this.editingNoteIndex === index) {
                    this.editingNoteIndex = null;
                    this.noteDraft = '';
                    return;
                }
                this.editingNoteIndex = index;
                this.noteDraft = this.cart[index]?.notes || '';
            },

            updateCartItemNote(index, value) {
                if (!this.cart[index]) return;
                this.noteDraft = value;
                this.cart[index].notes = value;
            },

            toggleQuickNote(index, tag) {
                if (!this.cart[index]) return;
                const current = (this.cart[index].notes || '')
                    .split(',')
                    .map((s) => s.trim())
                    .filter(Boolean);
                const existsIdx = current.findIndex((t) => t.toLowerCase() === tag.toLowerCase());
                if (existsIdx > -1) {
                    current.splice(existsIdx, 1);
                } else {
                    current.push(tag);
                }
                const next = current.join(', ');
                this.noteDraft = next;
                this.cart[index].notes = next;
            },

            hasQuickNote(index, tag) {
                const raw = this.cart[index]?.notes || '';
                return raw.split(',').some((s) => s.trim().toLowerCase() === tag.toLowerCase());
            },

            addToCart(product, saleUnit = 'base') {
                const requiredStock = Number(saleUnit === 'alt' ? product.conversion_rate : 1);
                const reservedBaseQty = this.getProductReservedBaseQty(product.id);

                if ((reservedBaseQty + requiredStock) > Number(product.stock)) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Oops...',
                        text: 'Stok dasar tidak mencukupi untuk satuan ini!',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000,
                    });
                    return;
                }

                const cartId = product.id + '-' + saleUnit;
                const index = this.cart.findIndex((item) => item.cartId === cartId);

                if (index > -1) {
                    this.cart[index].quantity = Number((Number(this.cart[index].quantity) + 1).toFixed(3));
                } else {
                    const price = saleUnit === 'alt' ? product.alt_sell_price : product.price;
                    const itemName = saleUnit === 'alt' ? product.name + ' (' + product.alt_unit_name + ')' : product.name;

                    this.cart.push({
                        ...product,
                        cartId,
                        name: itemName,
                        price,
                        sale_unit: saleUnit,
                        base_qty_multiplier: saleUnit === 'alt' ? product.conversion_rate : 1,
                        quantity: 1,
                        notes: '',
                    });
                }
            },

            removeFromCart(index) {
                this.cart.splice(index, 1);
                if (this.editingNoteIndex === index) {
                    this.editingNoteIndex = null;
                    this.noteDraft = '';
                } else if (this.editingNoteIndex !== null && this.editingNoteIndex > index) {
                    this.editingNoteIndex--;
                }
                if (this.cart.length === 0) {
                    this.cashReceived = 0;
                    this.cashReceivedFormatted = '';
                }
            },

            updateQuantity(index, change) {
                const item = this.cart[index];
                if (!item) return;
                const newQty = Number((Number(item.quantity) + change).toFixed(3));
                const otherReserved = this.getProductReservedBaseQty(item.id, index);
                const totalRequiredStock = otherReserved + (item.base_qty_multiplier * newQty);

                if (newQty > 0 && totalRequiredStock <= item.stock) {
                    item.quantity = newQty;
                } else if (newQty <= 0) {
                    this.removeFromCart(index);
                } else if (totalRequiredStock > item.stock) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Peringatan',
                        text: 'Tidak dapat melebihi stok dasar yang ada!',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000,
                    });
                }
            },

            validateQuantity(index) {
                const item = this.cart[index];
                if (!item) return;
                if (!item.quantity || Number(item.quantity) <= 0) {
                    item.quantity = 0.01;
                }

                const otherReserved = this.getProductReservedBaseQty(item.id, index);
                const availableForRow = Math.max(0, Number(item.stock) - otherReserved);
                const totalRequiredStock = item.base_qty_multiplier * Number(item.quantity);
                if (totalRequiredStock > availableForRow) {
                    const maxQty = Math.floor((availableForRow / item.base_qty_multiplier) * 1000) / 1000;
                    if (maxQty <= 0) {
                        this.removeFromCart(index);
                    } else {
                        item.quantity = maxQty;
                    }
                    Swal.fire({
                        icon: 'warning',
                        title: 'Peringatan',
                        text: 'Kuantitas disesuaikan. Tidak dapat melebihi stok dasar!',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000,
                    });
                }
            },

            resetOrderState() {
                this.cart = [];
                this.editingNoteIndex = null;
                this.noteDraft = '';
                this.paymentMethod = 'cash';
                this.cashReceived = 0;
                this.cashReceivedFormatted = '';
                this.discountInput = '';
                this.discountInputFormatted = '';
                this.shippingInput = '';
                this.shippingInputFormatted = '';
                this.showDiscount = false;
                this.showShipping = false;
            },

            clearCart() {
                Swal.fire({
                    title: 'Kosongkan keranjang?',
                    text: 'Semua item di keranjang akan dihapus!',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ef4444',
                    cancelButtonColor: '#94a3b8',
                    confirmButtonText: 'Ya, Kosongkan!',
                    cancelButtonText: 'Batal',
                    scrollbarPadding: false,
                    heightAuto: false,
                    customClass: {
                        popup: 'sa-popup-rounded shadow-xl',
                        confirmButton: 'sa-btn-rounded',
                        cancelButton: 'sa-btn-rounded',
                    },
                }).then((result) => {
                    if (result.isConfirmed) {
                        this.resetOrderState();
                    }
                });
            },

            get subtotal() {
                // Samakan pembulatan per baris dengan TransactionService::processCheckout
                return this.cart.reduce(
                    (total, item) => total + Math.round(Number(item.price || 0) * Number(item.quantity || 0)),
                    0
                );
            },

            get calculatedDiscount() {
                let discount = 0;
                const input = parseFloat(this.discountInput) || 0;

                if (this.discountType === 'percent') {
                    discount = Math.round((input / 100) * this.subtotal);
                } else {
                    discount = Math.round(input);
                }

                if (discount > this.subtotal) {
                    discount = this.subtotal;
                }
                if (!this.isOwner && this.maxDiscountPercent < 100 && this.subtotal > 0) {
                    const maxAllowed = Math.round((this.maxDiscountPercent / 100) * this.subtotal);
                    if (discount > maxAllowed) {
                        discount = maxAllowed;
                    }
                }

                return Math.max(0, discount);
            },

            get taxAmount() {
                if (!this.taxEnabled || this.taxRate <= 0) return 0;
                const taxable = Math.max(0, this.subtotal - this.calculatedDiscount);
                return Math.round(taxable * (this.taxRate / 100));
            },

            get total() {
                const shipping = Math.round(parseFloat(this.shippingInput) || 0);
                return Math.max(0, this.subtotal - this.calculatedDiscount) + this.taxAmount + shipping;
            },

            get changeAmount() {
                return Math.round(Number(this.cashReceived || 0) - this.total);
            },

            get quickCashSuggestions() {
                const t = Math.round(this.total);
                if (t <= 0) return [];

                const suggestions = [];
                const addUnique = (val) => {
                    if (val > t && !suggestions.includes(val)) {
                        suggestions.push(val);
                    }
                };

                const ceil50k = Math.ceil(t / 50000) * 50000;
                const ceil100k = Math.ceil(t / 100000) * 100000;
                addUnique(ceil50k);
                addUnique(ceil100k);

                if (suggestions.length < 2) {
                    const base = suggestions[0] ?? ceil50k;
                    addUnique(Math.ceil((base + 1) / 100000) * 100000);
                }
                if (suggestions.length < 2) {
                    const base = suggestions[suggestions.length - 1] ?? ceil50k;
                    addUnique(base + 50000);
                }

                return suggestions.slice(0, 2);
            },

            formatQuickCashLabel(amount) {
                if (amount >= 1000000) {
                    const jt = amount / 1000000;
                    return Number.isInteger(jt)
                        ? `${jt}jt`
                        : `${jt.toFixed(2).replace(/\.?0+$/, '').replace('.', ',')}jt`;
                }
                return `${Math.round(amount / 1000)}rb`;
            },

            formatRupiahNumber(amount) {
                if (isNaN(amount) || amount === null) return '';
                return new Intl.NumberFormat('id-ID').format(amount);
            },

            formatRupiah(amount) {
                if (isNaN(amount) || amount === null) return 'Rp 0';
                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 0,
                }).format(amount);
            },

            formatDiscountInput(e) {
                let val = e.target.value.replace(/\D/g, '');
                if (val !== '') {
                    val = parseInt(val, 10);
                    if (this.discountType === 'percent' && val > 100) val = 100;
                    this.discountInput = val;
                    this.discountInputFormatted = this.discountType === 'percent'
                        ? val.toString()
                        : this.formatRupiahNumber(val);
                } else {
                    this.discountInput = 0;
                    this.discountInputFormatted = '';
                }
            },

            formatShippingInput(e) {
                let val = e.target.value.replace(/\D/g, '');
                if (val !== '') {
                    val = parseInt(val, 10);
                    this.shippingInput = val;
                    this.shippingInputFormatted = this.formatRupiahNumber(val);
                } else {
                    this.shippingInput = 0;
                    this.shippingInputFormatted = '';
                }
            },

            formatCashInput(e) {
                let val = e.target.value.replace(/\D/g, '');
                if (val !== '') {
                    val = parseInt(val, 10);
                    this.cashReceived = val;
                    this.cashReceivedFormatted = this.formatRupiahNumber(val);
                } else {
                    this.cashReceived = 0;
                    this.cashReceivedFormatted = '';
                }
            },

            applyQuickCash(amount) {
                const numeric = Math.max(0, Number(amount) || 0);
                this.cashReceived = numeric;
                this.cashReceivedFormatted = numeric > 0 ? this.formatRupiahNumber(numeric) : '';
            },

            processPayment() {
                if (this.cart.length === 0) return;

                this.paymentMethod = 'cash';
                this.cashReceived = this.total;
                this.cashReceivedFormatted = this.formatRupiahNumber(this.total);
                this.activePane = 'payment';
            },

            async confirmPayment() {
                if (this.isSubmitting || this.cart.length === 0) return;

                if (this.paymentMethod === 'cash' && this.changeAmount < 0) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Pembayaran Gagal',
                        text: 'Uang tunai yang diterima tidak cukup!',
                        confirmButtonColor: '#0284c7',
                        scrollbarPadding: false,
                        heightAuto: false,
                        customClass: { popup: 'sa-popup-rounded shadow-xl', confirmButton: 'sa-btn-rounded' },
                    });
                    return;
                }

                if (!this.pendingIdempotencyKey) {
                    this.pendingIdempotencyKey = (window.crypto && crypto.randomUUID)
                        ? 'POS-' + crypto.randomUUID()
                        : 'POS-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
                }

                this.isSubmitting = true;

                const transactionData = {
                    idempotency_key: this.pendingIdempotencyKey,
                    payment_method: this.paymentMethod,
                    amount_paid: this.paymentMethod === 'cash' ? this.cashReceived : this.total,
                    customer_id: this.customerId ? this.customerId : null,
                    order_type: this.orderType ? this.orderType : null,
                    table_number: this.orderType === 'dine_in' && this.tableNumber.trim() !== '' ? this.tableNumber.trim() : null,
                    guest_name: this.guestName.trim() !== '' ? this.guestName.trim() : null,
                    store_bank_account_id: this.paymentMethod === 'transfer' ? this.selectedBankAccountId : null,
                    discount: this.calculatedDiscount,
                    shipping_cost: parseFloat(this.shippingInput) || 0,
                    items: this.cart.map((item) => ({
                        product_id: item.id,
                        qty: item.quantity,
                        sale_unit: item.sale_unit,
                        notes: item.notes && item.notes.trim() !== '' ? item.notes.trim() : null,
                    })),
                };

                try {
                    const response = await fetch(routes.checkout, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify(transactionData),
                    });

                    const result = await response.json();

                    if (response.ok && result.success) {
                        this.pendingIdempotencyKey = null;
                        const serverTotal = Number(result.data.grand_total ?? this.total);
                        const serverPaid = Number(result.data.amount_paid ?? (this.paymentMethod === 'cash' ? this.cashReceived : serverTotal));
                        const serverChange = Number(result.data.change_amount ?? Math.max(0, serverPaid - serverTotal));
                        const orderLabel = result.data.order_type === 'dine_in'
                            ? ('Dine-In' + (result.data.table_number ? ` · Meja ${result.data.table_number}` : ''))
                            : (result.data.order_type === 'takeaway'
                                ? 'Takeaway'
                                : (result.data.order_type === 'delivery' ? 'Delivery' : ''));

                        if (this.autoPrint) {
                            this.printReceipt(result.data.id);
                        }

                        await Swal.fire({
                            icon: 'success',
                            title: 'Transaksi Berhasil!',
                            showConfirmButton: false,
                            allowOutsideClick: false,
                            html: `
                                <div class="text-left space-y-3 mt-4 p-4 bg-slate-50 rounded-xl border border-slate-100">
                                    <div class="flex justify-between items-center pb-2 border-b border-slate-200">
                                        <span class="text-sm font-medium text-slate-500">No. Transaksi</span>
                                        <span class="text-sm font-bold text-slate-700">${result.data.receipt_number}</span>
                                    </div>
                                    ${orderLabel ? `
                                    <div class="flex justify-between items-center pb-2 border-b border-slate-200">
                                        <span class="text-sm font-medium text-slate-500">Tipe Order</span>
                                        <span class="text-sm font-bold text-slate-700">${orderLabel}</span>
                                    </div>
                                    ` : ''}
                                    ${result.data.guest_name ? `
                                    <div class="flex justify-between items-center pb-2 border-b border-slate-200">
                                        <span class="text-sm font-medium text-slate-500">Nama Tamu</span>
                                        <span class="text-sm font-bold text-slate-700">${result.data.guest_name}</span>
                                    </div>
                                    ` : ''}
                                    <div class="flex justify-between items-center pb-2 border-b border-slate-200">
                                        <span class="text-sm font-medium text-slate-500">Total Tagihan</span>
                                        <span class="text-sm font-bold text-slate-700">${this.formatRupiah(serverTotal)}</span>
                                    </div>
                                    ${Number(result.data.tax_amount ?? 0) > 0 ? `
                                    <div class="flex justify-between items-center pb-2 border-b border-slate-200">
                                        <span class="text-sm font-medium text-slate-500">${this.taxName} (${this.taxRate}%)</span>
                                        <span class="text-sm font-bold text-slate-700">${this.formatRupiah(Number(result.data.tax_amount))}</span>
                                    </div>
                                    ` : ''}
                                    <div class="flex justify-between items-center pb-2 border-b border-slate-200">
                                        <span class="text-sm font-medium text-slate-500">Metode Bayar</span>
                                        <span class="text-sm font-bold text-slate-700 uppercase">${this.paymentMethod}</span>
                                    </div>
                                    ${this.paymentMethod === 'cash' ? `
                                    <div class="flex justify-between items-center pb-2 border-b border-slate-200">
                                        <span class="text-sm font-medium text-slate-500">Uang Diterima</span>
                                        <span class="text-sm font-bold text-slate-700">${this.formatRupiah(serverPaid)}</span>
                                    </div>
                                    ` : ''}
                                    <div class="flex justify-between items-center pt-1">
                                        <span class="text-base font-bold text-slate-700">${this.paymentMethod === 'cash' ? 'Kembalian' : 'Status'}</span>
                                        <span class="text-xl font-black text-sky-600">${this.paymentMethod === 'cash' ? this.formatRupiah(serverChange) : 'LUNAS'}</span>
                                    </div>
                                </div>

                                <div class="mt-6 flex flex-col gap-3">
                                    <button onclick="window.posInstance.printReceipt('${result.data.id}')" class="w-full bg-sky-600 text-white font-bold py-3 px-4 rounded-xl shadow-lg shadow-sky-600/30 flex items-center justify-center gap-2 hover:bg-sky-700 transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                                        Cetak Struk (${this.defaultPrintMethod === 'qz' ? 'QZ Tray' : (this.defaultPrintMethod === 'rawbt' ? 'RawBT' : 'Browser')})
                                    </button>

                                    <div class="grid grid-cols-2 gap-3">
                                        <button onclick="Swal.close()" class="w-full bg-slate-100 text-slate-700 font-bold py-2.5 px-4 rounded-xl border border-slate-200 hover:bg-slate-200 transition-colors">
                                            Selesai (Tutup)
                                        </button>
                                        <div class="relative">
                                            <button onclick="
                                                const menu = document.getElementById('print-options-menu');
                                                menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
                                            " class="w-full bg-slate-100 text-slate-700 font-bold py-2.5 px-4 rounded-xl border border-slate-200 hover:bg-slate-200 transition-colors flex items-center justify-center gap-1">
                                                Opsi Cetak Lain
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                            </button>

                                            <div id="print-options-menu" style="display:none;" class="absolute bottom-full left-0 w-full mb-2 bg-white border border-slate-200 rounded-lg shadow-xl overflow-hidden z-50">
                                                <button onclick="window.posInstance.printReceipt('${result.data.id}', 'browser'); document.getElementById('print-options-menu').style.display='none';" class="w-full text-left px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 border-b border-slate-100 font-medium">Pop-up Browser</button>
                                                <button onclick="window.posInstance.printReceipt('${result.data.id}', 'qz'); document.getElementById('print-options-menu').style.display='none';" class="w-full text-left px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 border-b border-slate-100 font-medium">QZ Tray (PC)</button>
                                                <button onclick="window.posInstance.printReceipt('${result.data.id}', 'rawbt'); document.getElementById('print-options-menu').style.display='none';" class="w-full text-left px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 font-medium">RawBT (Android)</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `,
                            scrollbarPadding: false,
                            heightAuto: false,
                            customClass: { popup: 'sa-popup-rounded shadow-xl' },
                        });

                        this.resetOrderState();
                        this.activePane = 'cart';
                        this.searchQuery = '';
                        this.customerId = '';
                        this.orderType = defaultOrderType;
                        this.tableNumber = '';
                        this.guestName = '';
                        this.mobileCartOpen = false;
                        this.refreshProducts(true);
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Transaksi Gagal',
                            text: result.message || 'Terjadi kesalahan pada server.',
                            confirmButtonColor: '#ef4444',
                            scrollbarPadding: false,
                            heightAuto: false,
                            customClass: { popup: 'sa-popup-rounded shadow-xl', confirmButton: 'sa-btn-rounded' },
                        });
                    }
                } catch (error) {
                    console.error('Error Checkout:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Kesalahan Sistem',
                        text: 'Terjadi kesalahan jaringan atau server gagal merespons.',
                        confirmButtonColor: '#ef4444',
                        scrollbarPadding: false,
                        heightAuto: false,
                        customClass: { popup: 'sa-popup-rounded shadow-xl', confirmButton: 'sa-btn-rounded' },
                    });
                } finally {
                    this.isSubmitting = false;
                }
            },

            async printReceipt(transactionId, method = this.defaultPrintMethod) {
                if (method === 'browser') {
                    window.open(`/transactions/${transactionId}/receipt`, '_blank', 'width=400,height=600');
                    return;
                }

                try {
                    Swal.fire({
                        title: 'Menyiapkan struk...',
                        text: 'Silakan tunggu sebentar',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        didOpen: () => { Swal.showLoading(); },
                    });

                    const response = await fetch(`/transactions/${transactionId}/raw-receipt`);
                    const data = await response.json();

                    if (!data.success) {
                        throw new Error(data.message || 'Gagal mengambil data struk dari server');
                    }

                    if (method === 'rawbt') {
                        const encoded = encodeURIComponent(data.raw_text);
                        Swal.close();
                        window.location.href = 'intent:' + encoded + '#Intent;scheme=rawbt;package=ru.a402d.rawbtprinter;end;';
                    } else if (method === 'qz') {
                        if (!window.qz) {
                            throw new Error('QZ Tray library tidak dimuat.');
                        }

                        if (!qz.websocket.isActive()) {
                            await qz.websocket.connect({ retries: 2, delay: 1 });
                        }

                        let printer = data.printer_name || this.qzPrinterName;
                        if (!printer) {
                            printer = await qz.printers.getDefault();
                        }

                        const cfg = qz.configs.create(printer);
                        const printData = [
                            { type: 'raw', format: 'plain', data: data.raw_text + '\n\n' },
                        ];

                        await qz.print(cfg, printData);

                        Swal.fire({
                            icon: 'success',
                            title: 'Tercetak',
                            text: 'Struk berhasil dikirim ke printer (QZ Tray)',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 3000,
                        });
                    }
                } catch (error) {
                    console.error('Print Error:', error);
                    let errMessage = error.message || 'Terjadi kesalahan saat mencetak.';

                    if (errMessage.includes('Could not connect to QZ Tray') || errMessage.includes('qz.websocket.connect')) {
                        errMessage = 'Tidak dapat terhubung ke QZ Tray. Pastikan QZ Tray berjalan di komputer Anda.';
                    }

                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Cetak',
                        text: errMessage,
                        confirmButtonColor: '#ef4444',
                        scrollbarPadding: false,
                        heightAuto: false,
                        customClass: { popup: 'sa-popup-rounded shadow-xl', confirmButton: 'sa-btn-rounded' },
                    });
                }
            },
        };
    });
}
