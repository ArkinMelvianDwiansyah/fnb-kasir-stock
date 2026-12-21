export function registerPosSystem(Alpine) {
    Alpine.data('posSystem', (inlineConfig = null) => {
        const config = { ...(window.__POS_CONFIG__ || {}), ...(inlineConfig || {}) };
        const routes = config.routes || {};
        const defaultOrderType = config.defaultOrderType ?? 'dine_in';

        return {
            allProducts: Array.isArray(config.allProducts) ? config.allProducts : [],
            diningTables: Array.isArray(config.diningTables) ? config.diningTables : [],
            openBills: Array.isArray(config.openBills) ? config.openBills : [],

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

            // F&B Order Context
            orderType: defaultOrderType,
            diningTableId: null,
            tableNumber: '',
            guestName: '',
            editingNoteIndex: null,
            noteDraft: '',
            quickNoteTags: ['Less Ice', 'Less Sugar', 'Normal', 'Hangat', 'Pedas', 'Pisah Kuah'],

            // Active Open Bill Context
            activeOpenBillId: null,
            activeOpenBillNumber: '',
            activeOpenBillKitchenCount: 0,
            isSavingBill: false,

            // Modals: Modifiers, Open Bills, Dining Tables
            modifierModalOpen: false,
            modifierProduct: null,
            modifierSelectedByGroup: {},
            modifierQty: 1,
            modifierNote: '',
            modifierEditCartIndex: null,

            openBillsModalOpen: false,
            tableModalOpen: false,
            selectedTableZone: 'all',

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

            escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            },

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
                                    cartItem.base_price = Number(updatedProduct.price || 0);
                                    cartItem.price = cartItem.base_price + Number(cartItem.modifiers_total || 0);
                                }
                            }
                        });

                        await this.refreshFloorAndBills();

                        if (!isAuto) {
                            await new Promise((r) => setTimeout(r, 400));

                            Swal.fire({
                                icon: 'success',
                                title: 'Stok & Meja Diperbarui',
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

            async refreshFloorAndBills() {
                try {
                    const [tablesRes, billsRes] = await Promise.all([
                        routes.diningTables ? fetch(routes.diningTables, { headers: { 'Accept': 'application/json' } }) : Promise.resolve(null),
                        routes.openBills ? fetch(routes.openBills, { headers: { 'Accept': 'application/json' } }) : Promise.resolve(null),
                    ]);

                    if (tablesRes && tablesRes.ok) {
                        const tablesJson = await tablesRes.json();
                        if (tablesJson.success && Array.isArray(tablesJson.data)) {
                            this.diningTables = tablesJson.data;
                        }
                    }

                    if (billsRes && billsRes.ok) {
                        const billsJson = await billsRes.json();
                        if (billsJson.success && Array.isArray(billsJson.data)) {
                            this.openBills = billsJson.data;
                        }
                    }
                } catch (e) {
                    console.error('Gagal sinkronisasi meja/open bill', e);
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
                this.$watch('diningTableId', () => { this.pendingIdempotencyKey = null; });
                this.$watch('tableNumber', () => { this.pendingIdempotencyKey = null; });
                this.$watch('guestName', () => { this.pendingIdempotencyKey = null; });
                this.$watch('activeOpenBillId', () => { this.pendingIdempotencyKey = null; });

                // Handle deep link from Denah Meja (?bill_id=... or ?table_id=...)
                if (config.initialBillId) {
                    const targetBill = this.openBills.find((b) => Number(b.id) === Number(config.initialBillId));
                    if (targetBill) {
                        this.applyOpenBillToCart(targetBill);
                    } else {
                        this.loadOpenBill(config.initialBillId);
                    }
                } else if (config.initialTableId) {
                    const targetTable = this.diningTables.find((t) => Number(t.id) === Number(config.initialTableId));
                    if (targetTable) {
                        if (targetTable.active_open_bill) {
                            this.loadOpenBill(targetTable.active_open_bill.id);
                        } else {
                            this.selectDiningTable(targetTable);
                        }
                    }
                }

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

            get tableZones() {
                const zones = [...new Set(this.diningTables.map((t) => t.zone).filter(Boolean))];
                return ['all', ...zones];
            },

            get filteredTables() {
                if (this.selectedTableZone === 'all') return this.diningTables;
                return this.diningTables.filter((t) => t.zone === this.selectedTableZone);
            },

            get occupiedTablesCount() {
                return this.diningTables.filter((t) => t.status === 'occupied').length;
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
                    this.handleProductClick(exact);
                    this.searchQuery = '';
                }
            },

            handleProductClick(product) {
                if (!product || Number(product.stock) <= 0) return;

                if (Array.isArray(product.modifier_groups) && product.modifier_groups.length > 0) {
                    this.openModifierModal(product);
                    return;
                }

                this.addToCart(product, 'base');
            },

            openModifierModal(product, editCartIndex = null) {
                this.modifierProduct = product;
                this.modifierEditCartIndex = editCartIndex;
                const initialSelections = {};

                if (editCartIndex !== null && this.cart[editCartIndex]) {
                    const existing = this.cart[editCartIndex];
                    this.modifierQty = Number(existing.quantity || 1);
                    this.modifierNote = existing.notes || '';
                    const existingOptionIds = new Set((existing.modifier_option_ids || []).map(Number));

                    (product.modifier_groups || []).forEach((group) => {
                        if (group.selection_type === 'single') {
                            const matched = (group.options || []).find((o) => existingOptionIds.has(Number(o.id)));
                            initialSelections[group.id] = matched ? Number(matched.id) : null;
                        } else {
                            initialSelections[group.id] = (group.options || [])
                                .filter((o) => existingOptionIds.has(Number(o.id)))
                                .map((o) => Number(o.id));
                        }
                    });
                } else {
                    this.modifierQty = 1;
                    this.modifierNote = '';
                    (product.modifier_groups || []).forEach((group) => {
                        if (group.selection_type === 'single') {
                            initialSelections[group.id] = group.is_required && group.options.length > 0
                                ? Number(group.options[0].id)
                                : null;
                        } else {
                            initialSelections[group.id] = [];
                        }
                    });
                }

                this.modifierSelectedByGroup = initialSelections;
                this.modifierModalOpen = true;
            },

            closeModifierModal() {
                this.modifierModalOpen = false;
                this.modifierProduct = null;
                this.modifierSelectedByGroup = {};
                this.modifierQty = 1;
                this.modifierNote = '';
                this.modifierEditCartIndex = null;
            },

            toggleModifierOption(group, optionId) {
                const numericId = Number(optionId);
                if (group.selection_type === 'single') {
                    if (this.modifierSelectedByGroup[group.id] === numericId && !group.is_required) {
                        this.modifierSelectedByGroup[group.id] = null;
                    } else {
                        this.modifierSelectedByGroup[group.id] = numericId;
                    }
                } else {
                    const current = Array.isArray(this.modifierSelectedByGroup[group.id])
                        ? [...this.modifierSelectedByGroup[group.id]]
                        : [];
                    const idx = current.indexOf(numericId);
                    if (idx > -1) {
                        current.splice(idx, 1);
                    } else {
                        current.push(numericId);
                    }
                    this.modifierSelectedByGroup[group.id] = current;
                }
            },

            isModifierOptionSelected(group, optionId) {
                const numericId = Number(optionId);
                if (group.selection_type === 'single') {
                    return Number(this.modifierSelectedByGroup[group.id]) === numericId;
                }
                return Array.isArray(this.modifierSelectedByGroup[group.id])
                    && this.modifierSelectedByGroup[group.id].includes(numericId);
            },

            toggleModifierQuickNote(tag) {
                const current = (this.modifierNote || '')
                    .split(',')
                    .map((s) => s.trim())
                    .filter(Boolean);
                const idx = current.findIndex((t) => t.toLowerCase() === tag.toLowerCase());
                if (idx > -1) {
                    current.splice(idx, 1);
                } else {
                    current.push(tag);
                }
                this.modifierNote = current.join(', ');
            },

            hasModifierQuickNote(tag) {
                return (this.modifierNote || '')
                    .split(',')
                    .some((s) => s.trim().toLowerCase() === tag.toLowerCase());
            },

            get selectedModifierDetails() {
                if (!this.modifierProduct) return [];
                const details = [];
                (this.modifierProduct.modifier_groups || []).forEach((group) => {
                    const sel = this.modifierSelectedByGroup[group.id];
                    const ids = group.selection_type === 'single'
                        ? (sel ? [Number(sel)] : [])
                        : (Array.isArray(sel) ? sel.map(Number) : []);

                    (group.options || []).forEach((opt) => {
                        if (ids.includes(Number(opt.id))) {
                            details.push({
                                group_id: group.id,
                                group_name: group.name,
                                option_id: Number(opt.id),
                                option_name: opt.name,
                                price_delta: Number(opt.price_delta || 0),
                            });
                        }
                    });
                });
                return details;
            },

            get modifierModalUnitPrice() {
                if (!this.modifierProduct) return 0;
                const delta = this.selectedModifierDetails.reduce((sum, m) => sum + Number(m.price_delta || 0), 0);
                return Number(this.modifierProduct.price || 0) + delta;
            },

            get modifierModalCanConfirm() {
                if (!this.modifierProduct) return false;
                for (const group of (this.modifierProduct.modifier_groups || [])) {
                    if (group.is_required) {
                        const sel = this.modifierSelectedByGroup[group.id];
                        if (group.selection_type === 'single' && !sel) return false;
                        if (group.selection_type === 'multiple' && (!Array.isArray(sel) || sel.length === 0)) return false;
                    }
                }
                return Number(this.modifierQty) > 0;
            },

            confirmModifierSelection() {
                if (!this.modifierProduct || !this.modifierModalCanConfirm) return;

                const product = this.modifierProduct;
                const modifiers = this.selectedModifierDetails;
                const optionIds = modifiers.map((m) => Number(m.option_id)).sort((a, b) => a - b);
                const modifiersTotal = modifiers.reduce((sum, m) => sum + Number(m.price_delta || 0), 0);
                const modifiersSummary = modifiers.map((m) => m.option_name).join(', ');
                const cleanNotes = (this.modifierNote || '').trim();
                const qty = Math.max(1, Number(this.modifierQty) || 1);

                const excludeIdx = this.modifierEditCartIndex !== null ? this.modifierEditCartIndex : -1;
                const reserved = this.getProductReservedBaseQty(product.id, excludeIdx);
                if ((reserved + qty) > Number(product.stock)) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Stok Tidak Cukup',
                        text: `Maksimal stok tersedia untuk ${product.name} adalah ${product.stock}.`,
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000,
                    });
                    return;
                }

                const cartId = `${product.id}-base-${optionIds.join('_')}-${cleanNotes.toLowerCase()}`;
                const unitPrice = Number(product.price || 0) + modifiersTotal;

                if (this.modifierEditCartIndex !== null && this.cart[this.modifierEditCartIndex]) {
                    const existing = this.cart[this.modifierEditCartIndex];
                    existing.cartId = cartId;
                    existing.base_price = Number(product.price || 0);
                    existing.price = unitPrice;
                    existing.quantity = qty;
                    existing.modifiers = modifiers;
                    existing.modifier_option_ids = optionIds;
                    existing.modifiers_total = modifiersTotal;
                    existing.modifiers_summary = modifiersSummary;
                    existing.notes = cleanNotes;
                } else {
                    const existingIndex = this.cart.findIndex((item) => item.cartId === cartId);
                    if (existingIndex > -1) {
                        this.cart[existingIndex].quantity = Number((Number(this.cart[existingIndex].quantity) + qty).toFixed(3));
                    } else {
                        this.cart.push({
                            ...product,
                            cartId,
                            base_price: Number(product.price || 0),
                            price: unitPrice,
                            sale_unit: 'base',
                            base_qty_multiplier: 1,
                            quantity: qty,
                            printed_qty: 0,
                            modifiers,
                            modifier_option_ids: optionIds,
                            modifiers_total: modifiersTotal,
                            modifiers_summary: modifiersSummary,
                            notes: cleanNotes,
                        });
                    }
                }

                this.closeModifierModal();
            },

            editCartItemModifiers(index) {
                const item = this.cart[index];
                if (!item) return;
                const product = this.allProducts.find((p) => Number(p.id) === Number(item.id));
                if (product && Array.isArray(product.modifier_groups) && product.modifier_groups.length > 0) {
                    this.openModifierModal(product, index);
                } else {
                    this.openNoteEditor(index);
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
                    this.diningTableId = null;
                    this.tableNumber = '';
                }
                if (type === 'delivery') {
                    this.showShipping = true;
                } else if (!Number(this.shippingInput)) {
                    this.showShipping = false;
                }
            },

            selectDiningTable(table) {
                if (!table) return;

                if (table.status === 'occupied' && table.active_open_bill && Number(table.active_open_bill.id) !== Number(this.activeOpenBillId)) {
                    this.tableModalOpen = false;
                    this.loadOpenBill(table.active_open_bill.id);
                    return;
                }

                this.orderType = 'dine_in';
                this.diningTableId = Number(table.id);
                this.tableNumber = table.code;
                this.tableModalOpen = false;
            },

            clearSelectedTable() {
                this.diningTableId = null;
                this.tableNumber = '';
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
                        title: 'Stok Habis',
                        text: 'Stok menu tidak mencukupi!',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000,
                    });
                    return;
                }

                const cartId = `${product.id}-${saleUnit}--`;
                const index = this.cart.findIndex((item) => item.cartId === cartId);

                if (index > -1) {
                    this.cart[index].quantity = Number((Number(this.cart[index].quantity) + 1).toFixed(3));
                } else {
                    const price = Number(product.price || 0);
                    this.cart.push({
                        ...product,
                        cartId,
                        name: product.name,
                        base_price: price,
                        price,
                        sale_unit: saleUnit,
                        base_qty_multiplier: 1,
                        quantity: 1,
                        printed_qty: 0,
                        modifiers: [],
                        modifier_option_ids: [],
                        modifiers_total: 0,
                        modifiers_summary: '',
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
                        text: 'Tidak dapat melebihi stok yang tersedia!',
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
                        text: 'Kuantitas disesuaikan dengan stok tersedia!',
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
                this.discountType = 'nominal';
                this.shippingInput = '';
                this.shippingInputFormatted = '';
                this.showDiscount = false;
                this.showShipping = false;
                this.activeOpenBillId = null;
                this.activeOpenBillNumber = '';
                this.activeOpenBillKitchenCount = 0;
                this.diningTableId = null;
                this.tableNumber = '';
                this.guestName = '';
                this.customerId = '';
                this.orderType = defaultOrderType;
            },

            startNewOrder() {
                this.resetOrderState();
            },

            clearCart() {
                Swal.fire({
                    title: 'Kosongkan keranjang?',
                    text: this.activeOpenBillId
                        ? 'Keranjang di layar akan dikosongkan (Open Bill di server tidak dihapus).'
                        : 'Semua item di keranjang akan dihapus!',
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

            // ==================== OPEN BILL WORKFLOWS ====================

            applyOpenBillToCart(bill) {
                this.activeOpenBillId = Number(bill.id);
                this.activeOpenBillNumber = bill.bill_number;
                this.activeOpenBillKitchenCount = Number(bill.kitchen_print_count || 0);
                this.orderType = bill.order_type || 'dine_in';
                this.diningTableId = bill.dining_table_id ? Number(bill.dining_table_id) : null;
                this.tableNumber = bill.table_number || '';
                this.guestName = bill.guest_name || '';
                this.customerId = bill.customer_id ? String(bill.customer_id) : '';
                this.editingNoteIndex = null;

                this.discountType = 'nominal';
                if (Number(bill.discount || 0) > 0) {
                    this.discountInput = Number(bill.discount);
                    this.discountInputFormatted = this.formatRupiahNumber(Number(bill.discount));
                    this.showDiscount = true;
                } else {
                    this.discountInput = '';
                    this.discountInputFormatted = '';
                    this.showDiscount = false;
                }

                if (Number(bill.shipping_cost || 0) > 0) {
                    this.shippingInput = Number(bill.shipping_cost);
                    this.shippingInputFormatted = this.formatRupiahNumber(Number(bill.shipping_cost));
                    this.showShipping = true;
                } else {
                    this.shippingInput = '';
                    this.shippingInputFormatted = '';
                    this.showShipping = this.orderType === 'delivery';
                }

                this.cart = (bill.items || []).map((item) => {
                    const liveProduct = this.allProducts.find((p) => Number(p.id) === Number(item.product_id));
                    const optionIds = (item.modifier_option_ids || []).map(Number).sort((a, b) => a - b);
                    const cleanNotes = (item.notes || '').trim();
                    const cartId = `${item.product_id}-base-${optionIds.join('_')}-${cleanNotes.toLowerCase()}`;

                    return {
                        id: Number(item.product_id),
                        cartId,
                        name: liveProduct?.name || item.name,
                        photo_url: liveProduct?.photo_url || item.photo_url || null,
                        stock: liveProduct ? Number(liveProduct.stock) : Number(item.stock || 999),
                        base_price: Number(item.base_price ?? (liveProduct?.price || item.unit_price)),
                        price: Number(item.unit_price || 0),
                        sale_unit: 'base',
                        base_qty_multiplier: 1,
                        quantity: Number(item.qty || 1),
                        printed_qty: Number(item.printed_qty || 0),
                        modifiers: item.modifiers || [],
                        modifier_option_ids: optionIds,
                        modifiers_total: Number(item.modifiers_total || 0),
                        modifiers_summary: item.modifiers_summary || '',
                        notes: cleanNotes,
                        modifier_groups: liveProduct?.modifier_groups || [],
                    };
                });

                this.openBillsModalOpen = false;
                this.tableModalOpen = false;
            },

            async loadOpenBill(billId) {
                try {
                    const response = await fetch(`/api/pos/open-bills/${billId}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    const result = await response.json();
                    if (response.ok && result.success) {
                        this.applyOpenBillToCart(result.data);
                        Swal.fire({
                            icon: 'info',
                            title: `Memuat ${result.data.bill_number}`,
                            text: 'Silakan tambah pesanan, cetak dapur, atau selesaikan pembayaran.',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 2600,
                        });
                    } else {
                        throw new Error(result.message || 'Gagal memuat Open Bill');
                    }
                } catch (error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Memuat Bill',
                        text: error.message || 'Terjadi kesalahan.',
                        confirmButtonColor: '#0284c7',
                    });
                }
            },

            async saveOpenBill({ silent = false, printKitchenAfter = false } = {}) {
                if (this.isSavingBill || this.cart.length === 0) return null;

                this.isSavingBill = true;
                const wasEditing = Boolean(this.activeOpenBillId);

                const payload = {
                    open_bill_id: this.activeOpenBillId,
                    order_type: this.orderType || 'dine_in',
                    dining_table_id: this.orderType === 'dine_in' ? this.diningTableId : null,
                    table_number: this.orderType === 'dine_in' && this.tableNumber.trim() !== '' ? this.tableNumber.trim() : null,
                    guest_name: this.guestName.trim() !== '' ? this.guestName.trim() : null,
                    customer_id: this.customerId ? Number(this.customerId) : null,
                    discount: this.calculatedDiscount,
                    shipping_cost: parseFloat(this.shippingInput) || 0,
                    items: this.cart.map((item) => ({
                        product_id: item.id,
                        qty: item.quantity,
                        modifier_option_ids: item.modifier_option_ids || [],
                        notes: item.notes && item.notes.trim() !== '' ? item.notes.trim() : null,
                    })),
                };

                try {
                    const response = await fetch(routes.openBillsStore, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify(payload),
                    });

                    const result = await response.json();

                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'Gagal menyimpan Open Bill.');
                    }

                    const savedBill = result.data;
                    this.applyOpenBillToCart(savedBill);
                    await this.refreshFloorAndBills();

                    if (printKitchenAfter) {
                        const mode = savedBill.unprinted_items_count > 0 ? 'new' : 'all';
                        await this.printKitchenTicket('open_bill', savedBill.id, mode);
                        return savedBill;
                    }

                    if (!silent) {
                        const hasNewForKitchen = Number(savedBill.unprinted_items_count || 0) > 0;
                        const tableBadge = savedBill.table_number ? ` · Meja ${this.escapeHtml(savedBill.table_number)}` : '';

                        const action = await Swal.fire({
                            icon: 'success',
                            title: wasEditing ? 'Open Bill Diperbarui!' : 'Open Bill Tersimpan!',
                            html: `
                                <div class="text-left text-sm bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 mt-3 space-y-1.5">
                                    <div class="flex justify-between"><span class="text-slate-500">Nomor Bill</span><span class="font-bold text-slate-900">${this.escapeHtml(savedBill.bill_number)}</span></div>
                                    <div class="flex justify-between"><span class="text-slate-500">Pesanan</span><span class="font-bold text-slate-900">${this.escapeHtml(savedBill.order_type_label)}${tableBadge}</span></div>
                                    <div class="flex justify-between"><span class="text-slate-500">Total Sementara</span><span class="font-extrabold text-sky-700">${this.formatRupiah(savedBill.grand_total)}</span></div>
                                </div>
                            `,
                            showCancelButton: true,
                            showDenyButton: true,
                            confirmButtonColor: '#0284c7',
                            denyButtonColor: '#0f172a',
                            cancelButtonColor: '#94a3b8',
                            confirmButtonText: hasNewForKitchen ? 'Cetak Struk Dapur' : 'Cetak Ulang Dapur',
                            denyButtonText: 'Order Baru',
                            cancelButtonText: 'Tetap di Bill Ini',
                            scrollbarPadding: false,
                            heightAuto: false,
                            customClass: { popup: 'sa-popup-rounded shadow-xl', confirmButton: 'sa-btn-rounded', denyButton: 'sa-btn-rounded', cancelButton: 'sa-btn-rounded' },
                        });

                        if (action.isConfirmed) {
                            await this.printKitchenTicket('open_bill', savedBill.id, hasNewForKitchen ? 'new' : 'all');
                        } else if (action.isDenied) {
                            this.resetOrderState();
                        }
                    }

                    return savedBill;
                } catch (error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Simpan Open Bill',
                        text: error.message || 'Terjadi kesalahan sistem.',
                        confirmButtonColor: '#ef4444',
                        scrollbarPadding: false,
                        heightAuto: false,
                        customClass: { popup: 'sa-popup-rounded shadow-xl', confirmButton: 'sa-btn-rounded' },
                    });
                    return null;
                } finally {
                    this.isSavingBill = false;
                }
            },

            async cancelOpenBill(bill) {
                const confirm = await Swal.fire({
                    title: `Batalkan ${bill.bill_number}?`,
                    text: 'Tagihan ini akan dibatalkan dan meja akan kembali kosong.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ef4444',
                    cancelButtonColor: '#94a3b8',
                    confirmButtonText: 'Ya, Batalkan Bill',
                    cancelButtonText: 'Kembali',
                    scrollbarPadding: false,
                    heightAuto: false,
                    customClass: { popup: 'sa-popup-rounded shadow-xl', confirmButton: 'sa-btn-rounded', cancelButton: 'sa-btn-rounded' },
                });

                if (!confirm.isConfirmed) return;

                try {
                    const response = await fetch(`/api/pos/open-bills/${bill.id}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json',
                        },
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'Gagal membatalkan Open Bill.');
                    }

                    if (Number(this.activeOpenBillId) === Number(bill.id)) {
                        this.resetOrderState();
                    }

                    await this.refreshFloorAndBills();

                    Swal.fire({
                        icon: 'success',
                        title: 'Open Bill Dibatalkan',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2500,
                    });
                } catch (error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: error.message || 'Terjadi kesalahan.',
                        confirmButtonColor: '#ef4444',
                    });
                }
            },

            async saveAndPrintKitchen() {
                if (this.cart.length === 0) return;
                await this.saveOpenBill({ silent: true, printKitchenAfter: true });
            },

            // ==================== TOTALS & FORMATTING ====================

            get subtotal() {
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

            // ==================== CHECKOUT ====================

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
                    open_bill_id: this.activeOpenBillId,
                    dining_table_id: this.orderType === 'dine_in' ? this.diningTableId : null,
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
                        sale_unit: item.sale_unit || 'base',
                        modifier_option_ids: item.modifier_option_ids || [],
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
                                <div class="text-left space-y-2.5 mt-4 p-4 bg-slate-50 rounded-xl border border-slate-100">
                                    <div class="flex justify-between items-center pb-2 border-b border-slate-200">
                                        <span class="text-sm font-medium text-slate-500">No. Transaksi</span>
                                        <span class="text-sm font-bold text-slate-700">${this.escapeHtml(result.data.receipt_number)}</span>
                                    </div>
                                    ${orderLabel ? `
                                    <div class="flex justify-between items-center pb-2 border-b border-slate-200">
                                        <span class="text-sm font-medium text-slate-500">Tipe Order</span>
                                        <span class="text-sm font-bold text-slate-700">${this.escapeHtml(orderLabel)}</span>
                                    </div>
                                    ` : ''}
                                    ${result.data.guest_name ? `
                                    <div class="flex justify-between items-center pb-2 border-b border-slate-200">
                                        <span class="text-sm font-medium text-slate-500">Nama Tamu</span>
                                        <span class="text-sm font-bold text-slate-700">${this.escapeHtml(result.data.guest_name)}</span>
                                    </div>
                                    ` : ''}
                                    <div class="flex justify-between items-center pb-2 border-b border-slate-200">
                                        <span class="text-sm font-medium text-slate-500">Total Tagihan</span>
                                        <span class="text-sm font-bold text-slate-700">${this.formatRupiah(serverTotal)}</span>
                                    </div>
                                    ${Number(result.data.tax_amount ?? 0) > 0 ? `
                                    <div class="flex justify-between items-center pb-2 border-b border-slate-200">
                                        <span class="text-sm font-medium text-slate-500">${this.escapeHtml(this.taxName)} (${this.taxRate}%)</span>
                                        <span class="text-sm font-bold text-slate-700">${this.formatRupiah(Number(result.data.tax_amount))}</span>
                                    </div>
                                    ` : ''}
                                    <div class="flex justify-between items-center pb-2 border-b border-slate-200">
                                        <span class="text-sm font-medium text-slate-500">Metode Bayar</span>
                                        <span class="text-sm font-bold text-slate-700 uppercase">${this.escapeHtml(this.paymentMethod)}</span>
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

                                <div class="mt-5 flex flex-col gap-2.5">
                                    <div class="grid grid-cols-2 gap-2.5">
                                        <button onclick="window.posInstance.printReceipt('${result.data.id}')" class="w-full bg-sky-600 text-white font-bold py-2.5 px-3 rounded-xl shadow-md shadow-sky-600/25 flex items-center justify-center gap-1.5 hover:bg-sky-700 transition-colors text-sm">
                                            Cetak Struk
                                        </button>
                                        <button onclick="window.posInstance.printKitchenTicket('transaction', '${result.data.id}')" class="w-full bg-slate-900 text-white font-bold py-2.5 px-3 rounded-xl flex items-center justify-center gap-1.5 hover:bg-slate-800 transition-colors text-sm">
                                            Struk Dapur
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-2 gap-2.5">
                                        <button onclick="Swal.close()" class="w-full bg-slate-100 text-slate-700 font-bold py-2.5 px-4 rounded-xl border border-slate-200 hover:bg-slate-200 transition-colors text-sm">
                                            Selesai (Tutup)
                                        </button>
                                        <div class="relative">
                                            <button onclick="
                                                const menu = document.getElementById('print-options-menu');
                                                menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
                                            " class="w-full bg-slate-100 text-slate-700 font-bold py-2.5 px-3 rounded-xl border border-slate-200 hover:bg-slate-200 transition-colors flex items-center justify-center gap-1 text-sm">
                                                Opsi Cetak
                                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                            </button>

                                            <div id="print-options-menu" style="display:none;" class="absolute bottom-full left-0 w-full mb-2 bg-white border border-slate-200 rounded-lg shadow-xl overflow-hidden z-50">
                                                <button onclick="window.posInstance.printReceipt('${result.data.id}', 'browser'); document.getElementById('print-options-menu').style.display='none';" class="w-full text-left px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50 border-b border-slate-100 font-medium">Struk: Pop-up Browser</button>
                                                <button onclick="window.posInstance.printReceipt('${result.data.id}', 'qz'); document.getElementById('print-options-menu').style.display='none';" class="w-full text-left px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50 border-b border-slate-100 font-medium">Struk: QZ Tray (PC)</button>
                                                <button onclick="window.posInstance.printReceipt('${result.data.id}', 'rawbt'); document.getElementById('print-options-menu').style.display='none';" class="w-full text-left px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50 font-medium">Struk: RawBT (Android)</button>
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
                        this.mobileCartOpen = false;
                        await this.refreshProducts(true);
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

            // ==================== PRINTING (CUSTOMER RECEIPT & KITCHEN CHECKER) ====================

            async printKitchenTicket(sourceType, sourceId, mode = 'new', method = this.defaultPrintMethod) {
                const htmlUrl = sourceType === 'open_bill'
                    ? `/open-bills/${sourceId}/kitchen-ticket?mode=${mode}`
                    : `/transactions/${sourceId}/kitchen-ticket`;
                const rawUrl = sourceType === 'open_bill'
                    ? `/open-bills/${sourceId}/raw-kitchen-ticket?mode=${mode}`
                    : `/transactions/${sourceId}/raw-kitchen-ticket`;

                if (method === 'browser') {
                    window.open(htmlUrl, '_blank', 'width=420,height=640');
                    if (sourceType === 'open_bill') {
                        setTimeout(() => this.refreshFloorAndBills(), 800);
                    }
                    return;
                }

                await this.dispatchRawPrint(rawUrl, method, 'Struk dapur berhasil dikirim');
                if (sourceType === 'open_bill') {
                    await this.refreshFloorAndBills();
                }
            },

            async printReceipt(transactionId, method = this.defaultPrintMethod) {
                if (method === 'browser') {
                    window.open(`/transactions/${transactionId}/receipt`, '_blank', 'width=400,height=600');
                    return;
                }

                await this.dispatchRawPrint(`/transactions/${transactionId}/raw-receipt`, method, 'Struk berhasil dikirim ke printer');
            },

            async dispatchRawPrint(rawEndpoint, method, successText) {
                try {
                    Swal.fire({
                        title: 'Menyiapkan cetakan...',
                        text: 'Silakan tunggu sebentar',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        didOpen: () => { Swal.showLoading(); },
                    });

                    const response = await fetch(rawEndpoint);
                    const data = await response.json();

                    if (!data.success) {
                        throw new Error(data.message || 'Gagal mengambil data cetak dari server');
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
                        await qz.print(cfg, [
                            { type: 'raw', format: 'plain', data: data.raw_text + '\n\n' },
                        ]);

                        Swal.fire({
                            icon: 'success',
                            title: 'Tercetak',
                            text: successText + ' (QZ Tray)',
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
