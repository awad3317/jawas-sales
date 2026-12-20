document.addEventListener('alpine:init', function () {
    var _adminConfirmCallback = null;

    Alpine.data('adminApp', function () {
        return {
            authenticated: Boolean(window.JawasAdminApi && window.JawasAdminApi.getToken()),
            adminProfile: window.JawasAdminApi ? window.JawasAdminApi.getStoredProfile() : null,
            isOnline: typeof navigator !== 'undefined' ? navigator.onLine !== false : true,
            darkMode: document.documentElement.classList.contains('dark'),
            activeTab: 'dashboard',
            sidebarOpen: false,
            sidebarCollapsed: false,
            notificationsOpen: false,
            profileMenuOpen: false,
            headerQuickSearch: '',
            canInstallPwa: false,
            deferredInstallPrompt: null,

            loginForm: { identifier: '', password: '' },
            showLoginPassword: false,
            loginSubmitting: false,
            loginError: '',

            hasSnapshot: false,
            _serverSnapshotApplied: false,
            loadingBootstrap: false,
            syncedAt: '',
            kpis: {},
            dashboardCurrencyFilter: 'ALL',
            dashboardBarCurrency: '',
            dashboardDonutCurrency: '',
            topDebtorsByCurrency: {},
            otherDebtorsByCurrency: {},
            totalDebtByCurrency: {},
            charts: {
                sales_vs_collections_7d: [],
                debt_by_region: [],
                top_debt_customers: [],
                other_debt_summary: { customers_count: 0, total_debt_yer: 0, percentage: 0 },
                top_debtors_by_currency: {},
                other_debtors_by_currency: {},
                total_debt_by_currency: {}
            },
            longestOpenCycles: [],
            recentInvoices: [],
            lastSeenInvoiceId: (function () {
                try {
                    return Number(localStorage.getItem('jawas_admin_last_seen_invoice_id') || 0) || 0;
                } catch (err) {
                    return 0;
                }
            })(),
            sessionUnreadCutoffId: (function () {
                try {
                    return Number(localStorage.getItem('jawas_admin_last_seen_invoice_id') || 0) || 0;
                } catch (err) {
                    return 0;
                }
            })(),
            selectedNotificationInvoice: null,
            hoveredDayIndex: null,
            hoveredDebtIndex: null,
            categories: [],
            products: [],
            currencies: [],
            settlementCycles: [],
            regions: [],
            distributors: [],
            recentActivity: [],
            activityFilter: 'all',
            customers: [],
            recentPayments: [],
            auditLogs: [],
            printTarget: '',

            customerSearch: '',
            customerRegionFilter: '',
            customerBalanceFilter: 'all',
            customerActiveFilter: 'all',
            customerModalOpen: false,
            customerSubmitting: false,
            customerFormError: '',
            customerForm: { id: null, name: '', region_id: '', phone_local: '', address: '', opening_balance: '0', is_active: true },

            officePaymentModalOpen: false,
            officePaymentTarget: null,
            officePaymentSubmitting: false,
            officePaymentError: '',
            officePaymentForm: { customer_account_id: '', account_currency_code: 'SAR', amount: '', currency_code: 'SAR', is_full_settlement: false, notes: '' },

            openAccountModalOpen: false,
            openAccountTarget: null,
            openAccountSubmitting: false,
            openAccountError: '',
            openAccountForm: { currency_code: 'USD', opening_balance: '0' },

            customerReturnTab: 'customers',
            customerProfileTab: 'ledger',
            statementLoading: false,
            statementOfflineMode: false,
            statementCustomer: null,
            statementData: null,
            statementFilters: { customer_account_id: '', currency_code: '', type: '', from_date: '', to_date: '' },

            txSubTab: 'invoices',
            txLoading: false,
            txArchiveInvoices: null,
            txArchivePayments: null,
            txPagination: { current_page: 1, per_page: 40, total: 0, last_page: 1 },
            txFilters: {
                search: '',
                distributor_id: '',
                region_id: '',
                payment_type: '',
                currency_code: '',
                reprinted_only: false,
                date_from: '',
                date_to: ''
            },
            archiveDetailModalOpen: false,
            archiveDetailType: 'invoice',
            archiveDetailItem: null,
            archiveDetailLoading: false,

            auditLoading: false,
            auditArchiveItems: null,
            auditActionTypes: [],
            auditPagination: { current_page: 1, per_page: 50, total: 0, last_page: 1 },
            auditFilters: { search: '', action: '', severity: '', user_id: '', date_from: '', date_to: '' },

            productSearch: '',
            productFilter: 'all',
            productModalOpen: false,
            productSubmitting: false,
            productFormError: '',
            productForm: {
                id: null,
                category_id: '',
                sku: '',
                name: '',
                currency_code: 'SAR',
                is_carton_only: false,
                units_per_carton_locked: false,
                major_unit_name: 'كرتون',
                small_unit_name: 'باكت',
                large_unit_name: 'كرتون',
                units_per_carton: 12,
                carton_price: '',
                small_unit_price: '',
                is_active: true,
                has_clearance: false,
                clearance_carton_price: '',
                clearance_max_cartons: 10
            },

            currencyModalOpen: false,
            currencySubmitting: false,
            currencyFormError: '',
            currencyForm: { code: '', name_ar: '', exchange_rate: '', is_active: true },

            cycleSearch: '',
            cycleFilter: 'open',
            openCycleModalOpen: false,
            openCycleSubmitting: false,
            openCycleFormError: '',
            openCycleForm: { distributor_id: '', notes: '' },

            cycleReturnTab: 'cycles',
            loadingCycleDetail: false,
            cycleDetailOfflineMode: false,
            selectedCycleDetail: null,
            cycleDetailsTab: 'overview',
            closeCycleForm: { cash_boxes: [], actual_cash_yer: '', remaining_stock_action: '', open_next_cycle_immediately: false, notes: '' },
            closingCycle: false,
            closeCycleError: '',

            distributorClearanceModalOpen: false,
            distributorClearanceSubmitting: false,
            distributorClearanceError: '',
            distributorClearanceTargetStock: null,
            distributorClearanceForm: { clearance_price: '', clearance_unit_price: '', max_cartons: 0, max_units: 0, reason: '' },

            distributorProfileLoading: false,
            distributorProfileOfflineMode: false,
            distributorProfileTab: 'stocks',
            distributorProfileTarget: null,
            distributorProfileData: null,

            printDocument: { type: '', data: null, printedAt: '' },

            photoLightboxOpen: false,
            loadingPhoto: false,
            photoLightboxTitle: '',
            photoLightboxUrl: '',
            photoLightboxError: '',

            outboxItems: [],
            syncing: false,
            outboxModalOpen: false,
            isRefreshing: false,
            lastAutoRefreshAt: 0,
            lastAutoRefreshedTab: 'dashboard',

            regionSearch: '',
            regionFilter: 'all',
            regionModalOpen: false,
            regionSubmitting: false,
            regionFormError: '',
            regionForm: { id: null, name: '', is_active: true },

            distributorSearch: '',
            distributorFilter: 'all',
            distributorModalOpen: false,
            distributorSubmitting: false,
            distributorFormError: '',
            distributorForm: { id: null, name: '', phone_local: '', password: '', email: '', is_active: true, region_ids: [] },

            confirmModal: {
                open: false,
                title: '',
                message: '',
                targetLabel: '',
                targetMeta: '',
                confirmText: 'تأكيد',
                cancelText: 'إلغاء',
                variant: 'danger',
                busy: false
            },

            toast: { visible: false, message: '', type: 'success', timer: null },

            init: function () {
                var self = this;

                window.addEventListener('online', function () {
                    self.isOnline = true;
                    self.syncNow(false);
                });
                window.addEventListener('offline', function () {
                    self.isOnline = false;
                });

                document.addEventListener('visibilitychange', function () {
                    if (document.visibilityState === 'visible') {
                        self.isOnline = typeof navigator !== 'undefined' ? navigator.onLine !== false : true;
                        self.refreshOnNavigation(self.activeTab, { source: 'focus' });
                    }
                });
                window.addEventListener('focus', function () {
                    self.isOnline = typeof navigator !== 'undefined' ? navigator.onLine !== false : true;
                    self.refreshOnNavigation(self.activeTab, { source: 'focus' });
                });

                window.addEventListener('beforeinstallprompt', function (e) {
                    e.preventDefault();
                    self.deferredInstallPrompt = e;
                    self.canInstallPwa = true;
                });
                window.addEventListener('appinstalled', function () {
                    self.canInstallPwa = false;
                    self.deferredInstallPrompt = null;
                });

                window.addEventListener('jawas-admin:outbox-changed', function () {
                    self.loadOutbox();
                });
                window.addEventListener('jawas-admin:snapshot-updated', function (e) {
                    if (e.detail) {
                        self.applySnapshot(e.detail);
                    }
                });
                window.addEventListener('jawas-admin:auth-expired', function () {
                    self.authenticated = false;
                    self.notify('انتهت الجلسة أو تم إيقاف الصلاحية، يرجى تسجيل الدخول.', 'warning');
                });

                var outboxReady = this.loadOutbox();
                if (this.authenticated) {
                    window.JawasAdminOffline.getSnapshot().then(function (snap) {
                        if (snap && !self._serverSnapshotApplied) {
                            self.applySnapshot(snap);
                        }
                    }).catch(function () {});

                    if (this.isOnline) {
                        Promise.resolve(outboxReady).then(function () {
                            if (!self.authenticated || !self.isOnline) {
                                return;
                            }
                            self.refreshBootstrap({ silent: true });
                        });
                    }
                }
            },

            get productMajorUnit() {
                return String((this.productForm && this.productForm.major_unit_name) || '').trim() || 'كرتون';
            },

            get cycleDetailStocks() {
                if (!this.selectedCycleDetail) {
                    return [];
                }
                return Array.isArray(this.selectedCycleDetail.van_stocks)
                    ? this.selectedCycleDetail.van_stocks
                    : (Array.isArray(this.selectedCycleDetail.remaining_stock) ? this.selectedCycleDetail.remaining_stock : []);
            },

            get cycleDetailInvoices() {
                if (!this.selectedCycleDetail) {
                    return [];
                }
                return Array.isArray(this.selectedCycleDetail.invoices)
                    ? this.selectedCycleDetail.invoices
                    : (Array.isArray(this.selectedCycleDetail.recent_invoices) ? this.selectedCycleDetail.recent_invoices : []);
            },

            get cycleDetailPayments() {
                if (!this.selectedCycleDetail) {
                    return [];
                }
                return Array.isArray(this.selectedCycleDetail.payments)
                    ? this.selectedCycleDetail.payments
                    : (Array.isArray(this.selectedCycleDetail.recent_payments) ? this.selectedCycleDetail.recent_payments : []);
            },

            get cycleDetailReturns() {
                if (!this.selectedCycleDetail) {
                    return [];
                }
                return Array.isArray(this.selectedCycleDetail.sales_returns)
                    ? this.selectedCycleDetail.sales_returns
                    : [];
            },

            get cycleDetailReturnsSummary() {
                var detail = this.selectedCycleDetail || {};
                var rs = detail.returns_summary && typeof detail.returns_summary === 'object' ? detail.returns_summary : {};
                var fs = detail.financial_summary && typeof detail.financial_summary === 'object' ? detail.financial_summary : {};
                var cyc = detail.cycle && typeof detail.cycle === 'object' ? detail.cycle : {};
                return {
                    returns_count: Number(rs.returns_count !== undefined ? rs.returns_count : (detail.returns_count !== undefined ? detail.returns_count : (fs.returns_count || cyc.returns_count || this.cycleDetailReturns.length))) || 0,
                    credit_returns_by_currency: rs.credit_returns_by_currency || detail.credit_returns_by_currency || fs.credit_returns_by_currency || cyc.credit_returns_by_currency || {},
                    cash_returns_by_currency: rs.cash_returns_by_currency || detail.cash_returns_by_currency || fs.cash_returns_by_currency || cyc.cash_returns_by_currency || {},
                    total_returns_by_currency: rs.total_returns_by_currency || detail.total_returns_by_currency || fs.total_returns_by_currency || cyc.total_returns_by_currency || {}
                };
            },

            get statementLedgerEntries() {
                if (!this.statementData) {
                    return [];
                }
                return Array.isArray(this.statementData.ledger)
                    ? this.statementData.ledger
                    : (Array.isArray(this.statementData.entries) ? this.statementData.entries : []);
            },

            get statementCustomerInvoices() {
                if (!this.statementData) {
                    return [];
                }
                return Array.isArray(this.statementData.invoices) ? this.statementData.invoices : [];
            },

            get statementCustomerPayments() {
                if (!this.statementData) {
                    return [];
                }
                return Array.isArray(this.statementData.payments) ? this.statementData.payments : [];
            },

            get statementCustomerReturns() {
                if (!this.statementData) {
                    return [];
                }
                return Array.isArray(this.statementData.sales_returns) ? this.statementData.sales_returns : [];
            },

            get distributorProfileReturns() {
                if (!this.distributorProfileData) {
                    return [];
                }
                return Array.isArray(this.distributorProfileData.recent_sales_returns) ? this.distributorProfileData.recent_sales_returns : [];
            },

            get dashboardReturnsSummary() {
                var kpis = this.kpis || {};
                var rs = kpis.returns_summary && typeof kpis.returns_summary === 'object' ? kpis.returns_summary : {};
                return {
                    returns_count: Number(rs.returns_count !== undefined ? rs.returns_count : 0) || 0,
                    credit_returns_by_currency: kpis.credit_returns_by_currency || rs.credit_returns_by_currency || {},
                    cash_returns_by_currency: kpis.cash_returns_by_currency || rs.cash_returns_by_currency || {},
                    total_returns_by_currency: kpis.total_returns_by_currency || rs.total_returns_by_currency || {},
                    net_sales_by_currency: kpis.net_sales_by_currency || kpis.sales_by_currency || {}
                };
            },

            get activePageTitle() {
                if (this.activeTab === 'cycle-details') {
                    var cycObj = this.selectedCycleDetail && this.selectedCycleDetail.cycle ? this.selectedCycleDetail.cycle : null;
                    if (cycObj) {
                        return 'تفاصيل الدورة #' + cycObj.id + (cycObj.distributor_name ? (' — ' + cycObj.distributor_name) : '');
                    }
                    return 'تفاصيل وتصفية الدورة';
                }
                if (this.activeTab === 'cycles') {
                    return 'الدورات والعُهد';
                }
                if (this.activeTab === 'transactions') {
                    return 'فواتير المبيعات وسندات القبض';
                }
                if (this.activeTab === 'customer-profile') {
                    var cpName = this.statementCustomer && this.statementCustomer.name ? String(this.statementCustomer.name) : '';
                    return cpName ? ('ملف وكشف حساب البقالة — ' + cpName) : 'ملف وكشف حساب البقالة';
                }
                if (this.activeTab === 'customers') {
                    return 'البقالات والمديونيات';
                }
                if (this.activeTab === 'products') {
                    return 'المنتجات والأسعار';
                }
                if (this.activeTab === 'currencies') {
                    return 'العملات وأسعار الصرف';
                }
                if (this.activeTab === 'regions') {
                    return 'المناطق وخطوط السير';
                }
                if (this.activeTab === 'distributor-profile') {
                    var dpName = (this.distributorProfileData && this.distributorProfileData.distributor && this.distributorProfileData.distributor.name)
                        || (this.distributorProfileTarget && this.distributorProfileTarget.name)
                        || '';
                    return dpName ? ('ملف الموزع — ' + dpName) : 'ملف الموزع';
                }
                if (this.activeTab === 'distributors') {
                    return 'الموزعون الميدانيون';
                }
                if (this.activeTab === 'auditLogs') {
                    return 'سجل التدقيق والتنبيهات';
                }
                return 'لوحة التحكم';
            },

            get activePageSubtitle() {
                if (this.activeTab === 'cycle-details') {
                    return 'جرد المخزون المتبقي، فواتير المبيعات، سندات القبض، والعُهد المستلمة';
                }
                if (this.activeTab === 'cycles') {
                    return 'مراجعة العُهد وفواتير المبيعات وتصفية دورات الموزعين';
                }
                if (this.activeTab === 'transactions') {
                    return 'الأرشيف الكامل لفواتير المبيعات وسندات القبض والطباعة الرسمية';
                }
                if (this.activeTab === 'customer-profile') {
                    return 'كشف الحساب الكامل منذ التسجيل، فواتير المبيعات، وسندات القبض';
                }
                if (this.activeTab === 'customers') {
                    return 'إدارة البقالات وكشوف الحسابات والتسديد المباشر';
                }
                if (this.activeTab === 'products') {
                    return 'إدارة الأصناف والتسعير وعروض التصفية';
                }
                if (this.activeTab === 'currencies') {
                    return 'أسعار الصرف المباشرة مقابل الريال اليمني (YER)';
                }
                if (this.activeTab === 'regions') {
                    return 'إدارة النطاق الجغرافي وتوزيع البقالات';
                }
                if (this.activeTab === 'distributor-profile') {
                    return 'تفاصيل المخزون والمبيعات والدورات وخط السير';
                }
                if (this.activeTab === 'distributors') {
                    return 'إدارة الحسابات، خطوط السير، وأجهزة الدخول';
                }
                if (this.activeTab === 'auditLogs') {
                    return 'متابعة الأحداث الأمنية والتنبيهات الحرجة';
                }
                return 'المؤشرات المباشرة، المديونيات، والتنبيهات';
            },

            get adminInitials() {
                var name = this.adminProfile && this.adminProfile.name ? String(this.adminProfile.name).trim() : 'مدير';
                return name.charAt(0) || 'م';
            },

            get unreadInvoicesCount() {
                var lastSeen = Number(this.lastSeenInvoiceId || 0);
                var list = Array.isArray(this.recentInvoices) ? this.recentInvoices : [];
                var count = 0;
                for (var i = 0; i < list.length; i++) {
                    if (Number(list[i].id) > lastSeen) {
                        count++;
                    }
                }
                return count;
            },

            get bellAlertCount() {
                return this.unreadInvoicesCount;
            },

            get highestRecentInvoiceId() {
                var list = Array.isArray(this.recentInvoices) ? this.recentInvoices : [];
                var maxId = 0;
                for (var i = 0; i < list.length; i++) {
                    var idVal = Number(list[i].id) || 0;
                    if (idVal > maxId) {
                        maxId = idVal;
                    }
                }
                return maxId;
            },

            isInvoiceUnreadInBell: function (inv) {
                if (!inv) {
                    return false;
                }
                return (Number(inv.id) || 0) > Number(this.sessionUnreadCutoffId || 0);
            },

            markAllInvoicesAsRead: function (syncVisualCutoff) {
                var maxId = this.highestRecentInvoiceId;
                if (maxId > Number(this.lastSeenInvoiceId || 0)) {
                    this.lastSeenInvoiceId = maxId;
                    try {
                        localStorage.setItem('jawas_admin_last_seen_invoice_id', String(maxId));
                    } catch (err) {}
                }
                if (syncVisualCutoff === true) {
                    this.sessionUnreadCutoffId = Number(this.lastSeenInvoiceId || 0);
                }
            },

            toggleNotificationBell: function () {
                if (this.notificationsOpen) {
                    this.closeNotificationBell();
                    return;
                }
                this.sessionUnreadCutoffId = Number(this.lastSeenInvoiceId || 0);
                this.notificationsOpen = true;
                this.profileMenuOpen = false;
                this.markAllInvoicesAsRead(false);
                this.refreshOnNavigation(this.activeTab, { source: 'bell' });
            },

            closeNotificationBell: function () {
                this.notificationsOpen = false;
                this.sessionUnreadCutoffId = Number(this.lastSeenInvoiceId || 0);
            },

            openNotificationInvoicePreview: function (inv) {
                this.notificationsOpen = false;
                this.markAllInvoicesAsRead(true);
                this.selectedNotificationInvoice = inv || null;
            },

            closeNotificationInvoicePreview: function () {
                this.selectedNotificationInvoice = null;
            },

            formatNotificationItemQty: function (item) {
                return this.formatVanStockQty(item);
            },

            get filteredActivity() {
                var list = Array.isArray(this.recentActivity) ? this.recentActivity : [];
                if (this.activityFilter === 'alerts') {
                    return list.filter(function (item) {
                        return Boolean(item.is_red_flag);
                    });
                }
                return list;
            },

            syncHeaderQuickSearch: function () {
                if (this.activeTab === 'regions') {
                    this.regionSearch = this.headerQuickSearch;
                } else if (this.activeTab === 'distributors') {
                    this.distributorSearch = this.headerQuickSearch;
                } else if (this.activeTab === 'products') {
                    this.productSearch = this.headerQuickSearch;
                } else if (this.activeTab === 'cycles') {
                    this.cycleSearch = this.headerQuickSearch;
                } else if (this.activeTab === 'customers') {
                    this.customerSearch = this.headerQuickSearch;
                } else if (this.activeTab === 'transactions') {
                    this.txFilters.search = this.headerQuickSearch;
                    this.applyTransactionFilters(1);
                } else if (this.activeTab === 'auditLogs') {
                    this.auditFilters.search = this.headerQuickSearch;
                    this.loadAuditLogsFromServer(1);
                }
            },

            jumpFromHeaderSearch: function () {
                var q = String(this.headerQuickSearch || '').trim();
                if (!q) {
                    return;
                }
                if (this.activeTab === 'dashboard') {
                    this.distributorSearch = q;
                    this.selectTab('distributors');
                }
            },

            notify: function (message, type) {
                var self = this;
                if (this.toast.timer) {
                    clearTimeout(this.toast.timer);
                }
                this.toast.message = message;
                this.toast.type = type || 'success';
                this.toast.visible = true;
                this.toast.timer = setTimeout(function () {
                    self.toast.visible = false;
                }, 3400);
            },

            toggleDarkMode: function () {
                this.darkMode = !this.darkMode;
                document.documentElement.classList.toggle('dark', this.darkMode);
                try {
                    localStorage.setItem('jawas_admin_theme', this.darkMode ? 'dark' : 'light');
                } catch (err) {}
            },

            promptInstallPwa: function () {
                if (!this.deferredInstallPrompt) {
                    return;
                }
                var self = this;
                this.deferredInstallPrompt.prompt();
                this.deferredInstallPrompt.userChoice.finally(function () {
                    self.canInstallPwa = false;
                    self.deferredInstallPrompt = null;
                });
            },

            loadOutbox: function () {
                var self = this;
                return window.JawasAdminOffline.getOutbox().then(function (items) {
                    self.outboxItems = items || [];
                });
            },

            applySnapshot: function (snap) {
                if (!snap) {
                    return;
                }
                this.hasSnapshot = true;
                if (snap.admin) {
                    this.adminProfile = snap.admin;
                }
                this.syncedAt = snap.synced_at || '';
                this.kpis = snap.kpis || {};
                var chartsObj = snap.charts && typeof snap.charts === 'object' ? snap.charts : {};
                var otherSummaryObj = chartsObj.other_debt_summary && typeof chartsObj.other_debt_summary === 'object'
                    ? chartsObj.other_debt_summary
                    : {};
                var topDebtByCurrObj = (chartsObj.top_debtors_by_currency && typeof chartsObj.top_debtors_by_currency === 'object' && !Array.isArray(chartsObj.top_debtors_by_currency))
                    ? chartsObj.top_debtors_by_currency
                    : ((snap.top_debtors_by_currency && typeof snap.top_debtors_by_currency === 'object' && !Array.isArray(snap.top_debtors_by_currency))
                        ? snap.top_debtors_by_currency
                        : {});
                var otherDebtByCurrObj = (chartsObj.other_debtors_by_currency && typeof chartsObj.other_debtors_by_currency === 'object' && !Array.isArray(chartsObj.other_debtors_by_currency))
                    ? chartsObj.other_debtors_by_currency
                    : ((snap.other_debtors_by_currency && typeof snap.other_debtors_by_currency === 'object' && !Array.isArray(snap.other_debtors_by_currency))
                        ? snap.other_debtors_by_currency
                        : {});
                var totalDebtByCurrObj = (chartsObj.total_debt_by_currency && typeof chartsObj.total_debt_by_currency === 'object' && !Array.isArray(chartsObj.total_debt_by_currency))
                    ? chartsObj.total_debt_by_currency
                    : ((snap.total_debt_by_currency && typeof snap.total_debt_by_currency === 'object' && !Array.isArray(snap.total_debt_by_currency))
                        ? snap.total_debt_by_currency
                        : ((this.kpis && this.kpis.market_debt_by_currency && typeof this.kpis.market_debt_by_currency === 'object') ? this.kpis.market_debt_by_currency : {}));
                this.topDebtorsByCurrency = topDebtByCurrObj;
                this.otherDebtorsByCurrency = otherDebtByCurrObj;
                this.totalDebtByCurrency = totalDebtByCurrObj;
                this.charts = {
                    sales_vs_collections_7d: Array.isArray(chartsObj.sales_vs_collections_7d) ? chartsObj.sales_vs_collections_7d : [],
                    debt_by_region: Array.isArray(chartsObj.debt_by_region) ? chartsObj.debt_by_region : [],
                    top_debt_customers: Array.isArray(chartsObj.top_debt_customers) ? chartsObj.top_debt_customers : [],
                    other_debt_summary: {
                        customers_count: Number(otherSummaryObj.customers_count) || 0,
                        total_debt_yer: Number(otherSummaryObj.total_debt_yer) || 0,
                        percentage: Number(otherSummaryObj.percentage) || 0
                    },
                    top_debtors_by_currency: topDebtByCurrObj,
                    other_debtors_by_currency: otherDebtByCurrObj,
                    total_debt_by_currency: totalDebtByCurrObj
                };
                var mergePendingOfflineItems = function (serverList, currentList) {
                    var serverRows = Array.isArray(serverList) ? serverList : [];
                    var outboxSet = {};
                    (Array.isArray(self.outboxItems) ? self.outboxItems : []).forEach(function (item) {
                        if (item && item.client_uuid) {
                            outboxSet['offline_' + item.client_uuid] = true;
                        }
                    });
                    var preserved = (Array.isArray(currentList) ? currentList : []).filter(function (row) {
                        return row && row.pending_sync && typeof row.id === 'string' && outboxSet[row.id];
                    });
                    return preserved.concat(serverRows);
                };

                var self = this;
                this.longestOpenCycles = Array.isArray(snap.longest_open_cycles) ? snap.longest_open_cycles : [];
                this.recentInvoices = Array.isArray(snap.recent_invoices) ? snap.recent_invoices : [];
                this.recentPayments = Array.isArray(snap.recent_payments) ? snap.recent_payments : [];
                this.categories = Array.isArray(snap.categories) ? snap.categories : [];
                this.customers = mergePendingOfflineItems(snap.customers, this.customers);
                this.products = mergePendingOfflineItems(snap.products, this.products);
                this.currencies = Array.isArray(snap.currencies) ? snap.currencies : [];
                this.settlementCycles = mergePendingOfflineItems(snap.settlement_cycles, this.settlementCycles);
                this.regions = mergePendingOfflineItems(snap.regions, this.regions);
                this.distributors = mergePendingOfflineItems(snap.distributors, this.distributors);
                this.recentActivity = Array.isArray(snap.recent_activity) ? snap.recent_activity : [];
                this.auditLogs = Array.isArray(snap.audit_logs) ? snap.audit_logs : [];
                this.syncDashboardCurrencyDefaults();
            },

            persistLocalSnapshot: function () {
                var snap = {
                    admin: this.adminProfile,
                    synced_at: this.syncedAt,
                    kpis: this.kpis,
                    top_debtors_by_currency: this.topDebtorsByCurrency,
                    other_debtors_by_currency: this.otherDebtorsByCurrency,
                    total_debt_by_currency: this.totalDebtByCurrency,
                    charts: this.charts,
                    longest_open_cycles: this.longestOpenCycles,
                    recent_invoices: this.recentInvoices,
                    recent_payments: this.recentPayments,
                    categories: this.categories,
                    customers: this.customers,
                    products: this.products,
                    currencies: this.currencies,
                    settlement_cycles: this.settlementCycles,
                    regions: this.regions,
                    distributors: this.distributors,
                    recent_activity: this.recentActivity,
                    audit_logs: this.auditLogs
                };
                return window.JawasAdminOffline.saveSnapshot(snap);
            },

            selectTab: function (tab) {
                if (!tab) {
                    return Promise.resolve();
                }
                this.activeTab = tab;
                this.sidebarOpen = false;
                return this.refreshOnNavigation(tab, { source: 'tab' });
            },

            switchCycleFilter: function (filter) {
                this.cycleFilter = filter || 'open';
                return this.refreshOnNavigation('cycles', { source: 'filter' });
            },

            refreshOnNavigation: function (targetTab, options) {
                var self = this;
                var opts = (typeof options === 'object' && options !== null) ? options : {};
                var tab = targetTab || this.activeTab || 'dashboard';
                var source = opts.source || 'tab';

                if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                    this.isOnline = false;
                    return Promise.resolve();
                }

                if (!this.authenticated || !this.isOnline || !window.JawasAdminApi || !window.JawasAdminApi.getToken()) {
                    return Promise.resolve();
                }

                if (this.isRefreshing || this.syncing || this.loadingBootstrap) {
                    return Promise.resolve();
                }

                var nowMs = Date.now();
                var elapsed = nowMs - (Number(this.lastAutoRefreshAt) || 0);
                var isDifferentTab = tab !== this.lastAutoRefreshedTab;

                if (source === 'focus') {
                    if (elapsed < 4000) {
                        return Promise.resolve();
                    }
                } else if (source === 'bell') {
                    if (elapsed < 3000) {
                        return Promise.resolve();
                    }
                } else if (source === 'filter' || source === 'subtab') {
                    if (elapsed < 2000) {
                        return Promise.resolve();
                    }
                } else if (!isDifferentTab && elapsed < 3000) {
                    return Promise.resolve();
                }

                this.lastAutoRefreshAt = nowMs;
                this.lastAutoRefreshedTab = tab;
                this.isRefreshing = true;

                var jobs = [this.refreshBootstrap({ silent: true })];

                if (tab === 'transactions') {
                    jobs.push(this.applyTransactionFilters(this.txPagination.current_page || 1, { silent: true }));
                } else if (tab === 'auditLogs') {
                    jobs.push(this.loadAuditLogsFromServer(this.auditPagination.current_page || 1, { silent: true }));
                } else if (tab === 'distributor-profile' && this.distributorProfileTarget && this.distributorProfileTarget.id) {
                    jobs.push(this.refreshOpenDistributorProfileSilently());
                }

                if (this.activeTab === 'cycle-details' && this.selectedCycleDetail && this.selectedCycleDetail.cycle && this.selectedCycleDetail.cycle.id) {
                    jobs.push(this.refreshOpenCycleDetailSilently());
                }

                if (this.activeTab === 'customer-profile' && this.statementCustomer && this.statementCustomer.id) {
                    jobs.push(this.loadCustomerStatement({ silent: true }));
                }

                return Promise.all(jobs).catch(function () {
                    // Silently retain cached snapshot if background network calls fail
                }).finally(function () {
                    self.isRefreshing = false;
                });
            },

            refreshOpenDistributorProfileSilently: function () {
                var self = this;
                var target = this.distributorProfileTarget;
                if (!this.isOnline || !target || !target.id || String(target.id).indexOf('offline_') === 0) {
                    return Promise.resolve();
                }
                return window.JawasAdminApi.fetchDistributorProfile(target.id).then(function (res) {
                    if (res.ok && res.data && self.activeTab === 'distributor-profile') {
                        self.distributorProfileData = res.data;
                        self.distributorProfileOfflineMode = false;
                    }
                }).catch(function () {});
            },

            refreshOpenCycleDetailSilently: function () {
                var self = this;
                if (!this.isOnline || !this.selectedCycleDetail || !this.selectedCycleDetail.cycle || !this.selectedCycleDetail.cycle.id) {
                    return Promise.resolve();
                }
                return window.JawasAdminApi.fetchCycleDetail(this.selectedCycleDetail.cycle.id).then(function (res) {
                    if (res.ok && res.data && self.activeTab === 'cycle-details') {
                        self.selectedCycleDetail = res.data;
                        self.syncCloseCycleCashBoxes(res.data);
                        self.cycleDetailOfflineMode = false;
                    }
                }).catch(function () {});
            },

            refreshBootstrap: function (options) {
                var self = this;
                var opts = (typeof options === 'object' && options !== null)
                    ? options
                    : { showToast: Boolean(options), silent: !options };

                if (!this.authenticated) {
                    return Promise.resolve();
                }

                if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                    this.isOnline = false;
                    return Promise.resolve();
                }

                this.loadingBootstrap = true;
                var hasPendingOutbox = (this.outboxItems || []).some(function (item) {
                    return item && item.status === 'pending';
                });

                var bootstrapPromise = hasPendingOutbox
                    ? window.JawasAdminOffline.flushOutbox(false).then(function (syncRes) {
                        self.loadOutbox();
                        if (syncRes && syncRes.ok && syncRes.bootstrap) {
                            return { ok: true, isNetworkError: false, data: syncRes.bootstrap, syncedFirst: true };
                        }
                        return window.JawasAdminApi.fetchBootstrap();
                    })
                    : window.JawasAdminApi.fetchBootstrap();

                return bootstrapPromise.then(function (res) {
                    self.loadingBootstrap = false;
                    if (res && res.ok && res.data) {
                        self._serverSnapshotApplied = true;
                        self.lastAutoRefreshAt = Date.now();
                        self.lastAutoRefreshedTab = self.activeTab || 'dashboard';
                        self.applySnapshot(res.data);
                        if (!res.syncedFirst) {
                            window.JawasAdminOffline.saveSnapshot(res.data);
                        }
                        if (opts.showToast) {
                            self.notify('تم تحديث بيانات الإدارة بنجاح ✓', 'success');
                        }
                    } else if (res && res.isNetworkError) {
                        if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                            self.isOnline = false;
                        }
                    } else if (opts.showToast && !opts.silent) {
                        self.notify((res && res.message) ? res.message : 'تعذر تحديث البيانات.', 'error');
                    }
                }).catch(function () {
                    self.loadingBootstrap = false;
                    if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                        self.isOnline = false;
                    }
                });
            },

            sanitizeLoginPhone: function () {
                var raw = this.loginForm.identifier || '';
                var str = (window.JawasAdminApi && typeof window.JawasAdminApi.toWesternDigits === 'function')
                    ? window.JawasAdminApi.toWesternDigits(raw)
                    : String(raw);
                var digits = str.replace(/[^0-9]/g, '');
                if (digits.indexOf('00967') === 0) {
                    digits = digits.slice(5);
                } else if (digits.indexOf('967') === 0 && digits.length >= 12) {
                    digits = digits.slice(3);
                }
                if (digits.length > 9 && digits.charAt(0) === '0') {
                    digits = digits.slice(1);
                }
                this.loginForm.identifier = digits.slice(0, 9);
            },

            handleLoginPhonePaste: function (event) {
                var clipboard = event && event.clipboardData ? event.clipboardData : window.clipboardData;
                var pasted = clipboard ? clipboard.getData('text') : '';
                this.loginForm.identifier = pasted;
                this.sanitizeLoginPhone();
            },

            submitLogin: function () {
                var self = this;
                this.loginError = '';
                this.sanitizeLoginPhone();

                if (!/^7\d{8}$/.test(this.loginForm.identifier)) {
                    this.loginError = 'يرجى إدخال رقم هاتف صحيح مكون من 9 أرقام بدون رمز الدولة';
                    return;
                }

                this.loginSubmitting = true;

                window.JawasAdminApi.login(this.loginForm.identifier, this.loginForm.password).then(function (res) {
                    self.loginSubmitting = false;
                    if (!res.ok) {
                        self.loginError = res.message || 'رقم الهاتف أو كلمة المرور غير صحيحة';
                        return;
                    }
                    self.authenticated = true;
                    self.adminProfile = res.data ? res.data.admin : null;
                    self.loginForm.password = '';
                    self.refreshBootstrap(false);
                });
            },

            submitLogout: function () {
                var self = this;
                this.notificationsOpen = false;
                this.profileMenuOpen = false;
                this.openConfirm({
                    title: 'تسجيل الخروج من لوحة الإدارة',
                    message: 'هل أنت متأكد من رغبتك في تسجيل الخروج من هذا الجهاز؟',
                    targetLabel: (this.adminProfile && this.adminProfile.name) ? this.adminProfile.name : 'حساب الإدارة',
                    confirmText: 'تسجيل الخروج',
                    variant: 'warning',
                    onConfirm: function () {
                        return window.JawasAdminApi.logout().finally(function () {
                            self.authenticated = false;
                            self.adminProfile = null;
                            self.notify('تم تسجيل الخروج بأمان.', 'success');
                        });
                    }
                });
            },

            get formattedSyncTime() {
                return this.syncedAt ? this.formatDateTime(this.syncedAt) : 'لم يُحدّث بعد';
            },

            get openCyclesCount() {
                return (this.settlementCycles || []).filter(function (c) {
                    return c.status === 'open';
                }).length;
            },

            get filteredProducts() {
                var q = window.JawasAdminApi.normalizeArabicText(this.productSearch || '');
                var filter = this.productFilter;
                return (this.products || []).filter(function (p) {
                    if (filter === 'active' && !p.is_active) {
                        return false;
                    }
                    if (filter === 'inactive' && p.is_active) {
                        return false;
                    }
                    if (q !== '') {
                        var hay = window.JawasAdminApi.normalizeArabicText((p.name || '') + ' ' + (p.sku || '') + ' ' + (p.category_name || ''));
                        if (hay.indexOf(q) === -1) {
                            return false;
                        }
                    }
                    return true;
                });
            },

            get filteredCycles() {
                var q = window.JawasAdminApi.normalizeArabicText(this.cycleSearch || '');
                var filter = this.cycleFilter;
                return (this.settlementCycles || []).filter(function (c) {
                    if (filter === 'open' && c.status !== 'open') {
                        return false;
                    }
                    if (filter === 'closed' && c.status !== 'closed') {
                        return false;
                    }
                    if (q !== '') {
                        var regText = Array.isArray(c.regions) ? c.regions.join(' ') : '';
                        var hay = window.JawasAdminApi.normalizeArabicText(String(c.id || '') + ' ' + (c.distributor_name || '') + ' ' + (c.distributor_phone || '') + ' ' + regText);
                        if (hay.indexOf(q) === -1) {
                            return false;
                        }
                    }
                    return true;
                });
            },

            get eligibleDistributorsForNewCycle() {
                return (this.distributors || []).filter(function (d) {
                    return Boolean(d.is_active) && !d.active_cycle;
                });
            },

            get liveCycleVariance() {
                var boxes = (this.closeCycleForm && Array.isArray(this.closeCycleForm.cash_boxes)) ? this.closeCycleForm.cash_boxes : [];
                if (boxes.length > 0) {
                    var sumVar = 0;
                    var hasInput = false;
                    for (var i = 0; i < boxes.length; i++) {
                        var rawB = boxes[i].delivered_amount;
                        if (rawB !== '' && rawB !== null && rawB !== undefined && !isNaN(Number(rawB))) {
                            hasInput = true;
                            var expB = Number(boxes[i].expected_amount || 0);
                            var effectiveDelivered = expB < -0.009 ? -Math.abs(Number(rawB)) : Number(rawB);
                            var diff = effectiveDelivered - expB;
                            sumVar += diff * this.getBaseRate(boxes[i].currency_code || 'YER');
                        }
                    }
                    return hasInput ? (Math.round(sumVar * 100) / 100) : null;
                }
                var raw = this.closeCycleForm ? this.closeCycleForm.actual_cash_yer : '';
                if (raw === '' || raw === null || raw === undefined || isNaN(Number(raw))) {
                    return null;
                }
                var expected = (this.selectedCycleDetail && this.selectedCycleDetail.financial_summary)
                    ? Number(this.selectedCycleDetail.financial_summary.expected_cash_yer || 0)
                    : 0;
                return Math.round((Number(raw) - expected) * 100) / 100;
            },

            /* ---------------- Multi-Currency & FX Helpers ---------------- */
            currencySymbol: function (code) {
                var c = String(code || 'SAR').trim().toUpperCase();
                if (c === 'SAR') {
                    return 'ر.س';
                }
                if (c === 'YER') {
                    return 'ر.ي';
                }
                if (c === 'USD') {
                    return '$';
                }
                return c;
            },

            sortCurrencyCodes: function (codes) {
                var priority = { SAR: 0, YER: 1, USD: 2 };
                return (codes || []).slice().sort(function (a, b) {
                    var ca = String(a || '').toUpperCase();
                    var cb = String(b || '').toUpperCase();
                    var pa = Object.prototype.hasOwnProperty.call(priority, ca) ? priority[ca] : 99;
                    var pb = Object.prototype.hasOwnProperty.call(priority, cb) ? priority[cb] : 99;
                    if (pa !== pb) {
                        return pa - pb;
                    }
                    return ca < cb ? -1 : (ca > cb ? 1 : 0);
                });
            },

            currencyBreakdownEntries: function (mapObj, allowNegative) {
                var self = this;
                if (!mapObj) {
                    return [];
                }
                var totals = {};
                var keepNeg = Boolean(allowNegative);
                if (Array.isArray(mapObj)) {
                    mapObj.forEach(function (item) {
                        if (!item || !item.currency_code) {
                            return;
                        }
                        var code = String(item.currency_code).trim().toUpperCase();
                        var rawVal = item.amount !== undefined ? item.amount : (item.total_original !== undefined ? item.total_original : item.expected_amount);
                        var val = Math.round((Number(rawVal) || 0) * 100) / 100;
                        if (keepNeg ? Math.abs(val) > 0.009 : val > 0.009) {
                            totals[code] = Math.round(((totals[code] || 0) + val) * 100) / 100;
                        }
                    });
                } else if (typeof mapObj === 'object') {
                    Object.keys(mapObj).forEach(function (k) {
                        var code = String(k || '').trim().toUpperCase();
                        if (!code) {
                            return;
                        }
                        var val = Math.round((Number(mapObj[k]) || 0) * 100) / 100;
                        if (keepNeg ? Math.abs(val) > 0.009 : val > 0.009) {
                            totals[code] = val;
                        }
                    });
                }

                return self.sortCurrencyCodes(Object.keys(totals)).map(function (code) {
                    var amt = totals[code];
                    var sym = self.currencySymbol(code);
                    return {
                        currency_code: code,
                        symbol: sym,
                        amount: amt,
                        text: (amt < 0 ? '-' : '') + self.formatMoney(Math.abs(amt)) + ' ' + sym
                    };
                });
            },

            formatCurrencyBreakdown: function (mapObj, emptyText, allowNegative) {
                var entries = this.currencyBreakdownEntries(mapObj, allowNegative);
                if (entries.length === 0) {
                    return emptyText !== undefined ? emptyText : '0';
                }
                return entries.map(function (e) { return e.text; }).join(' + ');
            },

            formatCurrencyBreakdownHtml: function (mapObj, emptyText, allowNegative) {
                var escapeHtml = function (str) {
                    return String(str === null || str === undefined ? '' : str)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#39;');
                };
                var entries = this.currencyBreakdownEntries(mapObj, allowNegative);
                if (entries.length === 0) {
                    return escapeHtml(emptyText !== undefined ? emptyText : '0');
                }
                return entries.map(function (e) {
                    return '<div class="leading-snug">' + escapeHtml(e.text) + '</div>';
                }).join('');
            },

            hasAnyCurrencyEntries: function (mapObj, allowNegative) {
                return this.currencyBreakdownEntries(mapObj, allowNegative).length > 0;
            },

            formatReturnSettlementLabel: function (settlementType) {
                return String(settlementType || '').toLowerCase() === 'cash' ? 'رد كاش' : 'خصم مديونية';
            },

            formatReturnSettlementBadgeClass: function (settlementType) {
                if (String(settlementType || '').toLowerCase() === 'cash') {
                    return 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300 border border-rose-200/70 dark:border-rose-500/30';
                }
                return 'bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-500/30';
            },

            formatReturnItemsSummary: function (ret) {
                if (!ret || !Array.isArray(ret.items) || ret.items.length === 0) {
                    return '—';
                }
                return ret.items.map(function (item) {
                    var parts = [];
                    var majorName = item.major_unit_name || 'كرتون';
                    var smallName = item.small_unit_name || 'باكت';
                    var cartons = Number(item.cartons_qty || 0);
                    var smalls = Number(item.small_units_qty || 0);
                    if (cartons > 0) {
                        parts.push(cartons + ' ' + majorName);
                    }
                    if (smalls > 0 && Number(item.units_per_carton_snapshot || 1) !== 1) {
                        parts.push(smalls + ' ' + smallName);
                    }
                    var label = item.product_name || ('صنف #' + (item.product_id || ''));
                    return parts.length > 0 ? (label + ' (' + parts.join(' + ') + ')') : label;
                }).join('، ');
            },

            nonZeroCashBoxes: function (boxes, isClosed) {
                var self = this;
                if (!Array.isArray(boxes) || boxes.length === 0) {
                    return [];
                }
                var filtered = boxes.filter(function (b) {
                    if (!b) {
                        return false;
                    }
                    var exp = Math.abs(Number(b.expected_amount) || 0);
                    var del = Math.abs(Number(b.delivered_amount) || 0);
                    var v = Math.abs(Number(b.variance) || 0);
                    if (exp > 0.009) {
                        return true;
                    }
                    return Boolean(isClosed) && (del > 0.009 || v > 0.009);
                });
                return filtered.sort(function (a, b) {
                    var sorted = self.sortCurrencyCodes([a.currency_code, b.currency_code]);
                    return sorted[0] === String(a.currency_code || '').toUpperCase() ? -1 : 1;
                });
            },

            formatSingleVariance: function (varianceVal, currencyCode) {
                if (varianceVal === null || varianceVal === undefined || varianceVal === '') {
                    return '—';
                }
                var num = Math.round((Number(varianceVal) || 0) * 100) / 100;
                var sym = this.currencySymbol(currencyCode || 'SAR');
                if (Math.abs(num) <= 0.009) {
                    return 'مطابق 0 ' + sym;
                }
                if (num < 0) {
                    return 'عجز ' + this.formatMoney(Math.abs(num)) + ' ' + sym;
                }
                return 'زيادة ' + this.formatMoney(num) + ' ' + sym;
            },

            varianceBreakdownEntries: function (mapOrBoxes) {
                var self = this;
                var map = {};
                if (Array.isArray(mapOrBoxes)) {
                    mapOrBoxes.forEach(function (b) {
                        if (!b || b.variance === null || b.variance === undefined) {
                            return;
                        }
                        var exp = Math.abs(Number(b.expected_amount) || 0);
                        var del = Math.abs(Number(b.delivered_amount) || 0);
                        var v = Math.round((Number(b.variance) || 0) * 100) / 100;
                        if (exp > 0.009 || del > 0.009 || Math.abs(v) > 0.009) {
                            map[String(b.currency_code || 'SAR').toUpperCase()] = v;
                        }
                    });
                } else if (mapOrBoxes && typeof mapOrBoxes === 'object') {
                    Object.keys(mapOrBoxes).forEach(function (k) {
                        if (mapOrBoxes[k] !== null && mapOrBoxes[k] !== undefined) {
                            map[String(k).toUpperCase()] = Math.round((Number(mapOrBoxes[k]) || 0) * 100) / 100;
                        }
                    });
                }
                return self.sortCurrencyCodes(Object.keys(map)).map(function (code) {
                    var v = map[code];
                    return {
                        currency_code: code,
                        variance: v,
                        text: self.formatSingleVariance(v, code)
                    };
                });
            },

            formatVarianceBreakdownHtml: function (mapOrBoxes) {
                var escapeHtml = function (str) {
                    return String(str === null || str === undefined ? '' : str)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#39;');
                };
                var entries = this.varianceBreakdownEntries(mapOrBoxes);
                if (entries.length === 0) {
                    return 'مطابق 0';
                }
                return entries.map(function (e) {
                    var cls = e.variance < -0.009 ? 'text-[#E11D48]' : (e.variance > 0.009 ? 'text-[#2563EB]' : 'text-[#059669]');
                    return '<div class="leading-snug ' + cls + '">' + escapeHtml(e.text) + '</div>';
                }).join('');
            },

            vanStockTotalsByCurrency: function (stocks) {
                var map = {};
                if (!Array.isArray(stocks)) {
                    return map;
                }
                stocks.forEach(function (st) {
                    if (!st) {
                        return;
                    }
                    var code = String(st.currency_code || 'SAR').trim().toUpperCase();
                    var val = st.estimated_value !== undefined && st.estimated_value !== null
                        ? Number(st.estimated_value)
                        : Number(st.estimated_value_yer || 0);
                    val = Math.round((val || 0) * 100) / 100;
                    if (val > 0.009) {
                        map[code] = Math.round(((map[code] || 0) + val) * 100) / 100;
                    }
                });
                return map;
            },

            currencyBadgeClasses: function (code) {
                var c = String(code || '').trim().toUpperCase();
                if (c === 'SAR') {
                    return 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-500/30';
                }
                if (c === 'YER') {
                    return 'bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-200/80 dark:border-sky-500/30';
                }
                if (c === 'USD') {
                    return 'bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-200/80 dark:border-amber-500/30';
                }
                return 'bg-slate-100 dark:bg-slate-500/15 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-500/30';
            },

            currencyActivePillClasses: function (code) {
                var c = String(code || '').trim().toUpperCase();
                if (c === 'ALL') {
                    return 'bg-[#1C2434] text-white dark:bg-[#333A48] shadow-xs';
                }
                if (c === 'SAR') {
                    return 'bg-[#059669] text-white shadow-xs';
                }
                if (c === 'YER') {
                    return 'bg-[#0284c7] text-white shadow-xs';
                }
                if (c === 'USD') {
                    return 'bg-[#d97706] text-white shadow-xs';
                }
                return 'bg-slate-700 text-white shadow-xs';
            },

            currencyTextClasses: function (code) {
                var c = String(code || '').trim().toUpperCase();
                if (c === 'SAR') {
                    return 'text-emerald-700 dark:text-emerald-400';
                }
                if (c === 'YER') {
                    return 'text-sky-700 dark:text-sky-400';
                }
                if (c === 'USD') {
                    return 'text-amber-700 dark:text-amber-400';
                }
                return 'text-[#1C2434] dark:text-white';
            },

            currencyAccentHex: function (code) {
                var c = String(code || '').trim().toUpperCase();
                if (c === 'SAR') {
                    return '#059669';
                }
                if (c === 'YER') {
                    return '#0284c7';
                }
                if (c === 'USD') {
                    return '#d97706';
                }
                return '#64748b';
            },

            currencyDebtTitle: function (code) {
                var c = String(code || 'SAR').trim().toUpperCase();
                if (c === 'SAR') {
                    return 'ديون السعودي';
                }
                if (c === 'YER') {
                    return 'ديون اليمني';
                }
                if (c === 'USD') {
                    return 'ديون الدولار';
                }
                return 'ديون ' + c;
            },

            get dashboardActiveCurrencies() {
                var seen = {};
                var collectMap = function (mapObj) {
                    if (!mapObj || typeof mapObj !== 'object' || Array.isArray(mapObj)) {
                        return;
                    }
                    Object.keys(mapObj).forEach(function (k) {
                        var code = String(k || '').trim().toUpperCase();
                        if (code && (Number(mapObj[k]) || 0) > 0.009) {
                            seen[code] = true;
                        }
                    });
                };

                var kpis = this.kpis || {};
                collectMap(kpis.today_sales_by_currency);
                collectMap(kpis.today_collections_by_currency);
                collectMap(kpis.sales_by_currency);
                collectMap(kpis.total_returns_by_currency);
                collectMap(kpis.credit_returns_by_currency);
                collectMap(kpis.cash_returns_by_currency);
                collectMap(kpis.net_sales_by_currency);
                collectMap(kpis.market_debt_by_currency);
                collectMap(kpis.expected_cash_by_currency);
                collectMap(kpis.remaining_stock_value_by_currency);

                var days = this.salesChartDays;
                for (var i = 0; i < days.length; i++) {
                    collectMap(days[i] && days[i].sales_by_currency);
                    collectMap(days[i] && days[i].collections_by_currency);
                }

                var topDebtMap = this.resolvedTopDebtorsMap;
                Object.keys(topDebtMap).forEach(function (k) {
                    var code = String(k || '').trim().toUpperCase();
                    if (code && Array.isArray(topDebtMap[k]) && topDebtMap[k].length > 0) {
                        seen[code] = true;
                    }
                });

                return this.sortCurrencyCodes(Object.keys(seen));
            },

            dashboardKpiEntries: function (mapObj, allowNegative) {
                var entries = this.currencyBreakdownEntries(mapObj, allowNegative);
                var filter = String(this.dashboardCurrencyFilter || 'ALL').trim().toUpperCase();
                if (filter === 'ALL') {
                    return entries;
                }
                return entries.filter(function (e) {
                    return e.currency_code === filter;
                });
            },

            sevenDayTotalsByCurrency: function () {
                var totals = {};
                var days = this.salesChartDays;
                for (var i = 0; i < days.length; i++) {
                    var day = days[i] || {};
                    var sMap = day.sales_by_currency && typeof day.sales_by_currency === 'object' ? day.sales_by_currency : {};
                    var cMap = day.collections_by_currency && typeof day.collections_by_currency === 'object' ? day.collections_by_currency : {};
                    Object.keys(sMap).forEach(function (k) {
                        var code = String(k || '').trim().toUpperCase();
                        var val = Number(sMap[k]) || 0;
                        if (code && val > 0.009) {
                            totals[code] = (totals[code] || 0) + val;
                        }
                    });
                    Object.keys(cMap).forEach(function (k) {
                        var code = String(k || '').trim().toUpperCase();
                        var val = Number(cMap[k]) || 0;
                        if (code && val > 0.009) {
                            totals[code] = (totals[code] || 0) + val;
                        }
                    });
                }
                return totals;
            },

            hasSevenDayDataForCurrency: function (code) {
                var target = String(code || '').trim().toUpperCase();
                if (!target) {
                    return false;
                }
                var totals = this.sevenDayTotalsByCurrency();
                return (Number(totals[target]) || 0) > 0.009;
            },

            pickPrimaryBarCurrency: function () {
                var self = this;
                var totals = this.sevenDayTotalsByCurrency();
                var active7d = this.sortCurrencyCodes(Object.keys(totals));
                if (active7d.length > 0) {
                    var bestCode = active7d[0];
                    var bestScore = -1;
                    active7d.forEach(function (code) {
                        var score = (Number(totals[code]) || 0) * self.getBaseRate(code);
                        if (score > bestScore) {
                            bestScore = score;
                            bestCode = code;
                        }
                    });
                    return bestCode;
                }
                var dashActive = this.dashboardActiveCurrencies;
                if (dashActive.length > 0) {
                    return dashActive[0];
                }
                return 'SAR';
            },

            get barChartCurrencies() {
                var seen = {};
                var totals = this.sevenDayTotalsByCurrency();
                Object.keys(totals).forEach(function (k) {
                    if ((Number(totals[k]) || 0) > 0.009) {
                        seen[k] = true;
                    }
                });
                this.dashboardActiveCurrencies.forEach(function (c) {
                    seen[c] = true;
                });
                var list = this.sortCurrencyCodes(Object.keys(seen));
                return list.length > 0 ? list : ['SAR', 'YER'];
            },

            get activeBarCurrency() {
                var chosen = String(this.dashboardBarCurrency || '').trim().toUpperCase();
                var options = this.barChartCurrencies;
                if (chosen && options.indexOf(chosen) !== -1) {
                    return chosen;
                }
                return this.pickPrimaryBarCurrency();
            },

            get resolvedTopDebtorsMap() {
                var explicit = (this.charts && this.charts.top_debtors_by_currency && typeof this.charts.top_debtors_by_currency === 'object' && !Array.isArray(this.charts.top_debtors_by_currency))
                    ? this.charts.top_debtors_by_currency
                    : ((this.topDebtorsByCurrency && typeof this.topDebtorsByCurrency === 'object') ? this.topDebtorsByCurrency : null);
                if (explicit && Object.keys(explicit).length > 0) {
                    return explicit;
                }
                // Offline fallback from cached customers.accounts when upgrading an older local snapshot
                var grouped = {};
                var totals = {};
                (this.customers || []).forEach(function (cust) {
                    if (!cust || cust.is_active === false || !Array.isArray(cust.accounts)) {
                        return;
                    }
                    cust.accounts.forEach(function (acc) {
                        var bal = Math.round((Number(acc && acc.current_balance) || 0) * 100) / 100;
                        if (!acc || acc.is_active === false || bal <= 0.009) {
                            return;
                        }
                        var code = String(acc.currency_code || 'SAR').trim().toUpperCase();
                        if (!grouped[code]) {
                            grouped[code] = [];
                        }
                        grouped[code].push({
                            id: cust.id,
                            customer_id: cust.id,
                            name: cust.name,
                            customer_name: cust.name,
                            region_name: cust.region_name || 'غير محددة',
                            currency_code: code,
                            balance: bal
                        });
                        totals[code] = Math.round(((totals[code] || 0) + bal) * 100) / 100;
                    });
                });
                var built = {};
                this.sortCurrencyCodes(Object.keys(grouped)).forEach(function (code) {
                    var total = totals[code] || 0;
                    if (total <= 0.009) {
                        return;
                    }
                    var sorted = grouped[code].sort(function (a, b) {
                        if (b.balance !== a.balance) {
                            return b.balance - a.balance;
                        }
                        return Number(a.id) - Number(b.id);
                    });
                    var top5 = sorted.slice(0, 5).map(function (row) {
                        return Object.assign({}, row, {
                            total_debt: total,
                            share_percent: Math.round((row.balance / total) * 1000) / 10
                        });
                    });
                    if (sorted.length <= 5 && top5.length > 0) {
                        var prev = 0;
                        for (var idx = 0; idx < top5.length - 1; idx++) {
                            prev += top5[idx].share_percent;
                        }
                        top5[top5.length - 1].share_percent = Math.round(Math.max(0, 100 - prev) * 10) / 10;
                    }
                    built[code] = top5;
                });
                return built;
            },

            get resolvedTotalDebtByCurrency() {
                var marketMap = (this.kpis && this.kpis.market_debt_by_currency && typeof this.kpis.market_debt_by_currency === 'object')
                    ? this.kpis.market_debt_by_currency
                    : {};
                if (Object.keys(marketMap).length > 0) {
                    return marketMap;
                }
                var chartTotals = (this.charts && this.charts.total_debt_by_currency && typeof this.charts.total_debt_by_currency === 'object')
                    ? this.charts.total_debt_by_currency
                    : {};
                return chartTotals;
            },

            hasMarketDebtForCurrency: function (code) {
                var target = String(code || '').trim().toUpperCase();
                if (!target) {
                    return false;
                }
                var debtTotals = this.resolvedTotalDebtByCurrency;
                if ((Number(debtTotals[target]) || 0) > 0.009) {
                    return true;
                }
                var topMap = this.resolvedTopDebtorsMap;
                return Array.isArray(topMap[target]) && topMap[target].length > 0;
            },

            pickPrimaryDonutCurrency: function () {
                var self = this;
                var debtTotals = this.resolvedTotalDebtByCurrency;
                var debtCodes = this.sortCurrencyCodes(Object.keys(debtTotals).filter(function (k) {
                    return (Number(debtTotals[k]) || 0) > 0.009;
                }));
                if (debtCodes.length > 0) {
                    var bestCode = debtCodes[0];
                    var bestScore = -1;
                    debtCodes.forEach(function (code) {
                        var score = (Number(debtTotals[code]) || 0) * self.getBaseRate(code);
                        if (score > bestScore) {
                            bestScore = score;
                            bestCode = code;
                        }
                    });
                    return bestCode;
                }
                var dashActive = this.dashboardActiveCurrencies;
                if (dashActive.length > 0) {
                    return dashActive[0];
                }
                return 'SAR';
            },

            get donutChartCurrencies() {
                var seen = {};
                var debtTotals = this.resolvedTotalDebtByCurrency;
                Object.keys(debtTotals).forEach(function (k) {
                    if ((Number(debtTotals[k]) || 0) > 0.009) {
                        seen[String(k).toUpperCase()] = true;
                    }
                });
                this.dashboardActiveCurrencies.forEach(function (c) {
                    seen[c] = true;
                });
                var list = this.sortCurrencyCodes(Object.keys(seen));
                return list.length > 0 ? list : ['SAR', 'YER'];
            },

            get activeDonutCurrency() {
                var chosen = String(this.dashboardDonutCurrency || '').trim().toUpperCase();
                var options = this.donutChartCurrencies;
                if (chosen && options.indexOf(chosen) !== -1) {
                    return chosen;
                }
                return this.pickPrimaryDonutCurrency();
            },

            get activeDonutTotalDebt() {
                var code = this.activeDonutCurrency;
                var totals = this.resolvedTotalDebtByCurrency;
                if ((Number(totals[code]) || 0) > 0.009) {
                    return Math.round((Number(totals[code]) || 0) * 100) / 100;
                }
                var list = this.resolvedTopDebtorsMap[code];
                if (Array.isArray(list) && list.length > 0 && Number(list[0].total_debt) > 0) {
                    return Math.round(Number(list[0].total_debt) * 100) / 100;
                }
                return 0;
            },

            syncDashboardCurrencyDefaults: function () {
                var activeList = this.dashboardActiveCurrencies;
                if (this.dashboardCurrencyFilter !== 'ALL' && activeList.indexOf(this.dashboardCurrencyFilter) === -1) {
                    this.dashboardCurrencyFilter = 'ALL';
                }
                var barOpts = this.barChartCurrencies;
                if (!this.dashboardBarCurrency || barOpts.indexOf(this.dashboardBarCurrency) === -1) {
                    this.dashboardBarCurrency = this.pickPrimaryBarCurrency();
                }
                var donutOpts = this.donutChartCurrencies;
                if (!this.dashboardDonutCurrency || donutOpts.indexOf(this.dashboardDonutCurrency) === -1) {
                    this.dashboardDonutCurrency = this.pickPrimaryDonutCurrency();
                }
            },

            setDashboardCurrencyFilter: function (code) {
                var next = String(code || 'ALL').trim().toUpperCase();
                this.dashboardCurrencyFilter = next;
                this.hoveredDayIndex = null;
                this.hoveredDebtIndex = null;

                if (next === 'ALL') {
                    this.dashboardBarCurrency = this.pickPrimaryBarCurrency();
                    this.dashboardDonutCurrency = this.pickPrimaryDonutCurrency();
                    return;
                }

                var any7d = Object.keys(this.sevenDayTotalsByCurrency()).length > 0;
                this.dashboardBarCurrency = (this.hasSevenDayDataForCurrency(next) || !any7d)
                    ? next
                    : this.pickPrimaryBarCurrency();

                var anyDebt = Object.keys(this.resolvedTotalDebtByCurrency).some(function (k) {
                    return (Number(this.resolvedTotalDebtByCurrency[k]) || 0) > 0.009;
                }, this);
                this.dashboardDonutCurrency = (this.hasMarketDebtForCurrency(next) || !anyDebt)
                    ? next
                    : this.pickPrimaryDonutCurrency();
            },

            setDashboardBarCurrency: function (code) {
                var next = String(code || '').trim().toUpperCase();
                if (!next) {
                    return;
                }
                this.hoveredDayIndex = null;
                this.dashboardBarCurrency = next;
            },

            setDashboardDonutCurrency: function (code) {
                var next = String(code || '').trim().toUpperCase();
                if (!next) {
                    return;
                }
                this.hoveredDebtIndex = null;
                this.dashboardDonutCurrency = next;
            },

            roundYerCashHalfDown: function (exactYer) {
                var val = Number(exactYer) || 0;
                if (val <= 0) {
                    return 0;
                }
                return Math.floor((val + 49.9999) / 100) * 100;
            },

            getBaseRate: function (code) {
                var target = String(code || 'YER').trim().toUpperCase();
                var match = (this.currencies || []).find(function (c) {
                    return c && String(c.code || '').trim().toUpperCase() === target;
                });
                if (match && Number(match.exchange_rate) > 0) {
                    return Number(match.exchange_rate);
                }
                if (target === 'SAR') {
                    return 530;
                }
                if (target === 'USD') {
                    return 2000;
                }
                return 1;
            },

            fxRate: function (fromCurrency, toCurrency) {
                var from = String(fromCurrency || 'SAR').trim().toUpperCase();
                var to = String(toCurrency || 'SAR').trim().toUpperCase();
                if (from === to) {
                    return 1;
                }
                return this.getBaseRate(from) / this.getBaseRate(to);
            },

            fxConvert: function (amount, fromCurrency, toCurrency) {
                var num = Number(amount) || 0;
                if (num <= 0) {
                    return 0;
                }
                return Math.round(num * this.fxRate(fromCurrency, toCurrency) * 100) / 100;
            },

            get activeCurrenciesList() {
                var active = (this.currencies || []).filter(function (c) {
                    return c && c.is_active;
                });
                if (active.length > 0) {
                    return active;
                }
                return [
                    { code: 'SAR', name_ar: 'ريال سعودي', symbol: 'ر.س', is_base: false, exchange_rate: '530.0000', is_active: true },
                    { code: 'YER', name_ar: 'ريال يمني', symbol: 'ر.ي', is_base: true, exchange_rate: '1.0000', is_active: true }
                ];
            },

            customerCurrencyBadges: function (cust) {
                var self = this;
                if (!cust) {
                    return [];
                }
                var accounts = Array.isArray(cust.accounts) ? cust.accounts : [];
                var badges = [];
                if (accounts.length > 0) {
                    var byCode = {};
                    accounts.forEach(function (acc) {
                        var bal = Math.round((Number(acc.current_balance) || 0) * 100) / 100;
                        if (Math.abs(bal) <= 0.009) {
                            return;
                        }
                        var code = String(acc.currency_code || 'SAR').toUpperCase();
                        var sym = self.currencySymbol(code);
                        var status = bal > 0.009 ? 'debt' : 'credit';
                        byCode[code] = {
                            id: acc.id || code,
                            currency_code: code,
                            symbol: sym,
                            balance: bal,
                            abs_balance: Math.abs(bal),
                            status: status,
                            text: (status === 'debt' ? 'عليه ' : 'له ') + self.formatMoney(Math.abs(bal)) + ' ' + sym
                        };
                    });
                    self.sortCurrencyCodes(Object.keys(byCode)).forEach(function (c) {
                        badges.push(byCode[c]);
                    });
                    return badges;
                }
                var baseBal = Math.round((Number(cust.current_balance) || 0) * 100) / 100;
                if (Math.abs(baseBal) > 0.009) {
                    var bStatus = baseBal > 0.009 ? 'debt' : 'credit';
                    badges.push({
                        id: 'base',
                        currency_code: 'YER',
                        symbol: 'ر.ي',
                        balance: baseBal,
                        abs_balance: Math.abs(baseBal),
                        status: bStatus,
                        text: (bStatus === 'debt' ? 'عليه ' : 'له ') + this.formatMoney(Math.abs(baseBal)) + ' ر.ي'
                    });
                }
                return badges;
            },

            /* ---------------- Products CRUD (Online + Offline) ---------------- */
            setProductMajorUnit: function (unitName) {
                var clean = String(unitName || '').trim() || 'كرتون';
                this.productForm.major_unit_name = clean;
                this.productForm.large_unit_name = clean;
                if (this.productForm.is_carton_only && !this.productForm.units_per_carton_locked) {
                    this.productForm.small_unit_name = clean;
                }
            },

            syncMajorUnitName: function () {
                var clean = String(this.productForm.major_unit_name || '').trim() || 'كرتون';
                this.productForm.large_unit_name = clean;
                if (this.productForm.is_carton_only && !this.productForm.units_per_carton_locked) {
                    this.productForm.small_unit_name = clean;
                }
            },

            openCreateProductModal: function () {
                this.productFormError = '';
                var defaultCatId = (this.categories && this.categories.length > 0) ? String(this.categories[0].id) : '';
                this.productForm = {
                    id: null,
                    category_id: defaultCatId,
                    sku: '',
                    name: '',
                    currency_code: 'SAR',
                    is_carton_only: false,
                    units_per_carton_locked: false,
                    major_unit_name: 'كرتون',
                    small_unit_name: 'باكت',
                    large_unit_name: 'كرتون',
                    units_per_carton: 12,
                    carton_price: '',
                    small_unit_price: '',
                    is_active: true,
                    has_clearance: false,
                    clearance_carton_price: '',
                    clearance_max_cartons: 10
                };
                this.productModalOpen = true;
            },

            openEditProductModal: function (prod) {
                this.productFormError = '';
                var isLocked = Boolean(prod.units_per_carton_locked);
                var rawUnits = Number(prod.units_per_carton) || 12;
                var isCartonOnly = Boolean(prod.is_carton_only) || rawUnits === 1;
                var majorUnit = prod.major_unit_name || prod.large_unit_name || 'كرتون';
                this.productForm = {
                    id: prod.id,
                    category_id: prod.category_id ? String(prod.category_id) : '',
                    sku: prod.sku || '',
                    name: prod.name || '',
                    currency_code: String(prod.currency_code || 'SAR').toUpperCase(),
                    is_carton_only: isCartonOnly,
                    units_per_carton_locked: isLocked,
                    major_unit_name: majorUnit,
                    small_unit_name: prod.small_unit_name || (isCartonOnly && rawUnits === 1 ? majorUnit : 'باكت'),
                    large_unit_name: majorUnit,
                    units_per_carton: rawUnits,
                    carton_price: prod.carton_price || '',
                    small_unit_price: prod.small_unit_price || (isCartonOnly ? (prod.carton_price || '') : ''),
                    is_active: Boolean(prod.is_active),
                    has_clearance: Boolean(prod.has_clearance),
                    clearance_carton_price: prod.clearance_carton_price || '',
                    clearance_max_cartons: prod.clearance_max_cartons || 10
                };
                this.productModalOpen = true;
            },

            toggleProductCartonOnly: function () {
                if (this.productForm.units_per_carton_locked) {
                    return;
                }
                var majorUnit = this.productMajorUnit;
                if (this.productForm.is_carton_only) {
                    this.productForm.units_per_carton = 1;
                    this.productForm.small_unit_name = majorUnit;
                    this.productForm.small_unit_price = this.productForm.carton_price || '';
                } else {
                    if (Number(this.productForm.units_per_carton) === 1) {
                        this.productForm.units_per_carton = 12;
                    }
                    if (!this.productForm.small_unit_name || this.productForm.small_unit_name === majorUnit || this.productForm.small_unit_name === 'كرتون') {
                        this.productForm.small_unit_name = 'باكت';
                    }
                    if (String(this.productForm.small_unit_price || '') === String(this.productForm.carton_price || '')) {
                        this.productForm.small_unit_price = '';
                    }
                }
            },

            syncCartonOnlyPrice: function () {
                if (this.productForm.is_carton_only && !this.productForm.units_per_carton_locked) {
                    this.productForm.units_per_carton = 1;
                    this.productForm.small_unit_name = this.productMajorUnit;
                    this.productForm.small_unit_price = this.productForm.carton_price;
                }
            },

            submitSaveProduct: function () {
                var self = this;
                var isCartonOnly = Boolean(this.productForm.is_carton_only);
                var isLocked = Boolean(this.productForm.units_per_carton_locked);
                var majorUnit = String(this.productForm.major_unit_name || '').trim() || 'كرتون';
                this.productForm.major_unit_name = majorUnit;
                this.productForm.large_unit_name = majorUnit;
                if (isCartonOnly && !isLocked) {
                    this.productForm.units_per_carton = 1;
                    this.productForm.small_unit_name = majorUnit;
                    this.productForm.small_unit_price = this.productForm.carton_price;
                }
                var cleanName = String(this.productForm.name || '').trim();
                var units = Number(this.productForm.units_per_carton) || (isCartonOnly ? 1 : 0);
                var cartonPrice = Number(this.productForm.carton_price) || 0;
                var smallPrice = (isCartonOnly && !isLocked)
                    ? cartonPrice
                    : (Number(this.productForm.small_unit_price) || (isCartonOnly ? cartonPrice : 0));
                if (cleanName.length < 2) {
                    this.productFormError = 'اسم المنتج يجب ألا يقل عن حرفين.';
                    return;
                }
                if (units < 1 || cartonPrice <= 0 || smallPrice <= 0) {
                    this.productFormError = isCartonOnly
                        ? ('يرجى إدخال سعر ' + majorUnit + ' (> 0).')
                        : ('يرجى التحقق من التعبئة وأسعار ' + majorUnit + ' والوحدة (> 0).');
                    return;
                }
                if (this.productForm.has_clearance) {
                    var clPrice = Number(this.productForm.clearance_carton_price) || 0;
                    if (clPrice <= 0 || clPrice >= cartonPrice) {
                        this.productFormError = 'سعر التصفية يجب أن يكون أكبر من صفر وأقل من السعر الأساسي.';
                        return;
                    }
                }

                var payload = {
                    category_id: this.productForm.category_id ? Number(this.productForm.category_id) : null,
                    sku: String(this.productForm.sku || '').trim() || null,
                    name: cleanName,
                    currency_code: String(this.productForm.currency_code || 'SAR').toUpperCase(),
                    major_unit_name: majorUnit,
                    small_unit_name: String(this.productForm.small_unit_name || '').trim() || 'باكت',
                    large_unit_name: majorUnit,
                    units_per_carton: units,
                    is_carton_only: isCartonOnly,
                    carton_price: cartonPrice,
                    small_unit_price: smallPrice,
                    is_active: Boolean(this.productForm.is_active),
                    has_clearance: Boolean(this.productForm.has_clearance),
                    clearance_carton_price: this.productForm.has_clearance ? Number(this.productForm.clearance_carton_price) : null,
                    clearance_max_cartons: this.productForm.has_clearance ? (Number(this.productForm.clearance_max_cartons) || 10) : null,
                    device_created_at: window.JawasAdminApi.nowAdenIso()
                };

                var queueProductOffline = function () {
                    var isEdit = Boolean(self.productForm.id);
                    var clientUuid = window.JawasAdminApi.generateUuid();
                    var catObj = (self.categories || []).find(function (c) {
                        return String(c.id) === String(self.productForm.category_id);
                    });
                    if (!isEdit) {
                        var offlineId = 'offline_' + clientUuid;
                        self.products.unshift({
                            id: offlineId,
                            category_id: payload.category_id,
                            category_name: catObj ? catObj.name : 'أصناف',
                            sku: payload.sku,
                            name: payload.name,
                            currency_code: payload.currency_code,
                            major_unit_name: payload.major_unit_name,
                            small_unit_name: payload.small_unit_name,
                            large_unit_name: payload.large_unit_name,
                            units_per_carton: payload.units_per_carton,
                            is_carton_only: payload.is_carton_only || payload.units_per_carton === 1,
                            units_per_carton_locked: false,
                            carton_price: String(payload.carton_price),
                            small_unit_price: String(payload.small_unit_price),
                            is_active: payload.is_active,
                            has_clearance: payload.has_clearance,
                            clearance_carton_price: payload.clearance_carton_price ? String(payload.clearance_carton_price) : null,
                            active_distributor_clearances_count: 0,
                            pending_sync: true
                        });
                        window.JawasAdminOffline.enqueueOperation('product.create', payload, 'إضافة منتج: ' + payload.name, clientUuid);
                    } else {
                        var idx = self.products.findIndex(function (p) {
                            return String(p.id) === String(self.productForm.id);
                        });
                        if (idx !== -1) {
                            self.products[idx] = Object.assign({}, self.products[idx], payload, {
                                carton_price: String(payload.carton_price),
                                small_unit_price: String(payload.small_unit_price),
                                clearance_carton_price: payload.clearance_carton_price ? String(payload.clearance_carton_price) : null,
                                pending_sync: true
                            });
                        }
                        var opPayload = Object.assign({}, payload);
                        if (String(self.productForm.id).indexOf('offline_') === 0) {
                            opPayload.product_client_uuid = String(self.productForm.id).slice('offline_'.length);
                        } else {
                            opPayload.product_id = Number(self.productForm.id);
                        }
                        window.JawasAdminOffline.enqueueOperation('product.update', opPayload, 'تعديل منتج: ' + payload.name);
                    }
                    self.persistLocalSnapshot();
                    self.productSubmitting = false;
                    self.productModalOpen = false;
                    self.notify('تم حفظ المنتج محلياً وسيتم رفعه تلقائياً عند الاتصال.', 'warning');
                };

                this.productSubmitting = true;
                this.productFormError = '';

                if (!this.isOnline || (this.productForm.id && String(this.productForm.id).indexOf('offline_') === 0)) {
                    queueProductOffline();
                    return;
                }

                var isEditMode = Boolean(this.productForm.id);
                var req = isEditMode
                    ? window.JawasAdminApi.updateProduct(this.productForm.id, payload)
                    : window.JawasAdminApi.createProduct(Object.assign({ client_uuid: window.JawasAdminApi.generateUuid() }, payload));

                req.then(function (res) {
                    if (!res.ok && res.isNetworkError) {
                        queueProductOffline();
                        return;
                    }
                    self.productSubmitting = false;
                    if (!res.ok) {
                        self.productFormError = res.message || 'تعذر حفظ بيانات المنتج.';
                        return;
                    }
                    self.productModalOpen = false;
                    self.notify(isEditMode ? 'تم تحديث بيانات المنتج بنجاح ✓' : 'تمت إضافة المنتج بنجاح ✓', 'success');
                    self.refreshBootstrap(false);
                });
            },

            submitToggleProduct: function (prod) {
                var self = this;
                if (!prod) {
                    return;
                }
                var isDisabling = Boolean(prod.is_active);
                var queueToggleOffline = function () {
                    prod.is_active = !prod.is_active;
                    prod.pending_sync = true;
                    var payload = {};
                    if (String(prod.id).indexOf('offline_') === 0) {
                        payload.product_client_uuid = String(prod.id).slice('offline_'.length);
                    } else {
                        payload.product_id = Number(prod.id);
                    }
                    window.JawasAdminOffline.enqueueOperation('product.toggle', payload, (prod.is_active ? 'تفعيل منتج: ' : 'تعطيل منتج: ') + prod.name);
                    self.persistLocalSnapshot();
                    self.notify('تم حفظ تعديل حالة المنتج أوفلاين.', 'warning');
                };

                this.openConfirm({
                    title: isDisabling ? 'تعطيل المنتج' : 'تفعيل المنتج',
                    message: isDisabling
                        ? 'سيتم إخفاء هذا الصنف من عُهد ومبيعات الموزعين الجديدة مع بقاء السجلات السابقة.'
                        : 'سيصبح هذا الصنف متاحاً لعُهد ومبيعات الموزعين فوراً.',
                    targetLabel: prod.name || '',
                    targetMeta: prod.sku ? ('الرمز: ' + prod.sku) : '',
                    confirmText: isDisabling ? 'تأكيد التعطيل' : 'تأكيد التفعيل',
                    variant: isDisabling ? 'warning' : 'success',
                    onConfirm: function () {
                        if (!self.isOnline || String(prod.id).indexOf('offline_') === 0) {
                            queueToggleOffline();
                            return;
                        }
                        return window.JawasAdminApi.toggleProduct(prod.id).then(function (res) {
                            if (!res.ok && res.isNetworkError) {
                                queueToggleOffline();
                                return;
                            }
                            if (!res.ok) {
                                self.notify(res.message, 'error');
                                return;
                            }
                            self.notify(res.data && res.data.is_active ? 'تم تفعيل المنتج ✓' : 'تم تعطيل المنتج ✓', 'success');
                            self.refreshBootstrap(false);
                        });
                    }
                });
            },

            /* ---------------- Currencies (Online + Offline) ---------------- */
            openEditCurrencyModal: function (curr) {
                if (!curr || curr.is_base) {
                    return;
                }
                this.currencyFormError = '';
                this.currencyForm = {
                    code: curr.code,
                    name_ar: curr.name_ar || curr.name,
                    exchange_rate: curr.exchange_rate,
                    is_active: Boolean(curr.is_active)
                };
                this.currencyModalOpen = true;
            },

            submitSaveCurrency: function () {
                var self = this;
                var rate = Number(this.currencyForm.exchange_rate) || 0;
                if (rate <= 0) {
                    this.currencyFormError = 'سعر الصرف يجب أن يكون أكبر من صفر.';
                    return;
                }

                var payload = {
                    code: this.currencyForm.code,
                    exchange_rate: rate,
                    is_active: Boolean(this.currencyForm.is_active),
                    device_created_at: window.JawasAdminApi.nowAdenIso()
                };

                var queueCurrencyOffline = function () {
                    var idx = self.currencies.findIndex(function (c) {
                        return c.code === self.currencyForm.code;
                    });
                    if (idx !== -1) {
                        self.currencies[idx] = Object.assign({}, self.currencies[idx], {
                            exchange_rate: String(rate),
                            is_active: payload.is_active,
                            pending_sync: true
                        });
                    }
                    window.JawasAdminOffline.enqueueOperation(
                        'currency.update',
                        payload,
                        'تحديث سعر صرف ' + self.currencyForm.code + ': ' + rate
                    );
                    self.persistLocalSnapshot();
                    self.currencySubmitting = false;
                    self.currencyModalOpen = false;
                    self.notify('تم حفظ سعر الصرف محلياً وسيتم رفعه عند الاتصال.', 'warning');
                };

                this.currencySubmitting = true;
                this.currencyFormError = '';

                if (!this.isOnline) {
                    queueCurrencyOffline();
                    return;
                }

                window.JawasAdminApi.updateCurrency(this.currencyForm.code, payload).then(function (res) {
                    if (!res.ok && res.isNetworkError) {
                        queueCurrencyOffline();
                        return;
                    }
                    self.currencySubmitting = false;
                    if (!res.ok) {
                        self.currencyFormError = res.message || 'تعذر تحديث سعر الصرف.';
                        return;
                    }
                    self.currencyModalOpen = false;
                    self.notify('تم تحديث سعر الصرف بنجاح ✓', 'success');
                    self.refreshBootstrap(false);
                });
            },

            /* ---------------- Settlement Cycles & Custodies ---------------- */
            distributorActiveRegions: function (dist) {
                if (!dist || !Array.isArray(dist.assigned_regions)) {
                    return [];
                }
                return dist.assigned_regions.filter(function (reg) {
                    return reg && reg.is_active !== false;
                });
            },

            distributorHasActiveRoute: function (dist) {
                return this.distributorActiveRegions(dist).length > 0;
            },

            get selectedOpenCycleDistributor() {
                var distId = this.openCycleForm ? String(this.openCycleForm.distributor_id || '') : '';
                if (!distId) {
                    return null;
                }
                return (this.distributors || []).find(function (d) {
                    return String(d.id) === distId;
                }) || null;
            },

            get openCycleDistributorMissingRoute() {
                var dist = this.selectedOpenCycleDistributor;
                if (!dist) {
                    return false;
                }
                return !this.distributorHasActiveRoute(dist);
            },

            openNewCycleModal: function (preselectedDistributorId) {
                var self = this;
                this.openCycleFormError = '';
                var eligible = this.eligibleDistributorsForNewCycle;
                var initialId = '';
                if (preselectedDistributorId) {
                    initialId = String(preselectedDistributorId);
                } else if (eligible.length > 0) {
                    var withRoute = eligible.find(function (d) {
                        return self.distributorHasActiveRoute(d);
                    });
                    initialId = String((withRoute || eligible[0]).id);
                }
                this.openCycleForm = {
                    distributor_id: initialId,
                    notes: ''
                };
                this.openCycleModalOpen = true;
            },

            submitOpenCycle: function () {
                var self = this;
                var distId = this.openCycleForm.distributor_id;
                if (!distId) {
                    this.openCycleFormError = 'يرجى اختيار الموزع الميداني.';
                    return;
                }

                if (this.openCycleDistributorMissingRoute) {
                    this.openCycleFormError = 'لا يمكن فتح دورة لهذا الموزع قبل تعيين خط سير (منطقة) له أولاً.';
                    return;
                }

                var distObj = (this.distributors || []).find(function (d) {
                    return String(d.id) === String(distId);
                });

                var payload = {
                    notes: String(this.openCycleForm.notes || '').trim() || null,
                    device_created_at: window.JawasAdminApi.nowAdenIso()
                };

                var queueOpenCycleOffline = function () {
                    var clientUuid = window.JawasAdminApi.generateUuid();
                    var opPayload = Object.assign({}, payload);
                    if (String(distId).indexOf('offline_') === 0) {
                        opPayload.distributor_client_uuid = String(distId).slice('offline_'.length);
                    } else {
                        opPayload.distributor_id = Number(distId);
                    }

                    var nowIso = window.JawasAdminApi.nowAdenIso();
                    var tempCycleId = 'offline_' + clientUuid;
                    var regionNames = distObj && Array.isArray(distObj.assigned_regions)
                        ? distObj.assigned_regions.map(function (r) { return r.name; })
                        : [];

                    self.settlementCycles.unshift({
                        id: tempCycleId,
                        distributor_id: distId,
                        distributor_name: distObj ? distObj.name : 'موزع',
                        distributor_phone: distObj ? (distObj.phone_local || distObj.phone) : '',
                        regions: regionNames,
                        status: 'open',
                        opened_at: nowIso,
                        closed_at: null,
                        days_open: 0,
                        hours_open: 0,
                        total_hours_open: 0,
                        severity: 'normal',
                        custodies_count: 0,
                        unmatched_custodies_count: 0,
                        invoices_count: 0,
                        total_sales_yer: 0,
                        expected_cash_yer: 0,
                        pending_sync: true
                    });

                    if (distObj) {
                        distObj.active_cycle = {
                            id: tempCycleId,
                            status: 'open',
                            opened_at: nowIso,
                            expected_cash: '0.00'
                        };
                    }

                    window.JawasAdminOffline.enqueueOperation(
                        'cycle.open',
                        opPayload,
                        'فتح دورة لموزع: ' + (distObj ? distObj.name : distId),
                        clientUuid
                    );
                    self.persistLocalSnapshot();
                    self.openCycleSubmitting = false;
                    self.openCycleModalOpen = false;
                    self.notify('تم تسجيل فتح الدورة محلياً وسيتم رفعها عند الاتصال.', 'warning');
                };

                this.openCycleSubmitting = true;
                this.openCycleFormError = '';

                if (!this.isOnline || String(distId).indexOf('offline_') === 0) {
                    queueOpenCycleOffline();
                    return;
                }

                window.JawasAdminApi.openCycle(Object.assign({
                    client_uuid: window.JawasAdminApi.generateUuid(),
                    distributor_id: Number(distId)
                }, payload)).then(function (res) {
                    if (!res.ok && res.isNetworkError) {
                        queueOpenCycleOffline();
                        return;
                    }
                    self.openCycleSubmitting = false;
                    if (!res.ok) {
                        self.openCycleFormError = res.message || 'تعذر فتح دورة التصفية.';
                        return;
                    }
                    self.openCycleModalOpen = false;
                    self.notify('تم فتح دورة التصفية الجديدة بنجاح ✓', 'success');
                    self.refreshBootstrap(false);
                });
            },

            openCycleAuditModalById: function (cycleId) {
                var found = (this.settlementCycles || []).find(function (c) {
                    return String(c.id) === String(cycleId);
                });
                if (found) {
                    this.openCycleAuditModal(found);
                    return;
                }
                this.openCycleAuditModal({ id: cycleId, distributor_name: 'الموزع', status: 'open', expected_cash_yer: 0, total_sales_yer: 0 });
            },

            syncCloseCycleCashBoxes: function (detail) {
                var sourceBoxes = [];
                if (detail && Array.isArray(detail.cash_boxes) && detail.cash_boxes.length > 0) {
                    sourceBoxes = detail.cash_boxes;
                } else if (detail && detail.financial_summary && Array.isArray(detail.financial_summary.cash_boxes) && detail.financial_summary.cash_boxes.length > 0) {
                    sourceBoxes = detail.financial_summary.cash_boxes;
                } else if (detail && detail.cycle && Array.isArray(detail.cycle.cash_boxes) && detail.cycle.cash_boxes.length > 0) {
                    sourceBoxes = detail.cycle.cash_boxes;
                }
                var existingMap = {};
                ((this.closeCycleForm && Array.isArray(this.closeCycleForm.cash_boxes)) ? this.closeCycleForm.cash_boxes : []).forEach(function (b) {
                    existingMap[String(b.currency_code || '').toUpperCase()] = b.delivered_amount;
                });
                this.closeCycleForm.cash_boxes = sourceBoxes.map(function (b) {
                    var code = String(b.currency_code || 'SAR').toUpperCase();
                    var existing = existingMap.hasOwnProperty(code) ? existingMap[code] : '';
                    return {
                        currency_code: code,
                        expected_amount: Number(b.expected_amount || 0),
                        delivered_amount: (existing !== '' && existing !== null && existing !== undefined) ? String(existing) : ''
                    };
                });
            },

            fillAllCloseCycleCashBoxes: function () {
                var boxes = (this.closeCycleForm && Array.isArray(this.closeCycleForm.cash_boxes)) ? this.closeCycleForm.cash_boxes : [];
                boxes.forEach(function (box) {
                    var exp = Number(box.expected_amount) || 0;
                    box.delivered_amount = String(Math.round((exp < -0.009 ? Math.abs(exp) : exp) * 100) / 100);
                });
            },

            boxVariance: function (box) {
                if (!box || box.delivered_amount === '' || box.delivered_amount === null || box.delivered_amount === undefined || isNaN(Number(box.delivered_amount))) {
                    return null;
                }
                var exp = Number(box.expected_amount || 0);
                var effectiveDelivered = exp < -0.009 ? -Math.abs(Number(box.delivered_amount)) : Number(box.delivered_amount);
                return Math.round((effectiveDelivered - exp) * 100) / 100;
            },

            openCycleAuditModal: function (cycle) {
                var self = this;
                if (!cycle || String(cycle.id).indexOf('offline_') === 0) {
                    this.notify('هذه الدورة بانتظار المزامنة عند توفر الإنترنت.', 'warning');
                    return;
                }

                var prevTab = this.activeTab;
                if (prevTab !== 'cycle-details') {
                    this.cycleReturnTab = prevTab === 'distributor-profile' ? 'distributor-profile' : 'cycles';
                }

                var cid = Number(cycle.id);
                var offlineInvoices = (this.recentInvoices || []).filter(function (inv) {
                    return Number(inv.settlement_cycle_id) === cid;
                });
                var offlinePayments = (this.recentPayments || []).filter(function (pay) {
                    return !pay.is_office_payment && Number(pay.settlement_cycle_id) === cid;
                });
                var fallbackStocks = (this.distributorProfileData && this.distributorProfileData.active_cycle && Number(this.distributorProfileData.active_cycle.id) === cid && Array.isArray(this.distributorProfileData.van_stocks))
                    ? this.distributorProfileData.van_stocks
                    : [];

                this.cycleDetailsTab = 'overview';
                this.closeCycleForm = {
                    cash_boxes: [],
                    actual_cash_yer: '',
                    remaining_stock_action: '',
                    open_next_cycle_immediately: false,
                    notes: ''
                };
                this.closeCycleError = '';
                this.cycleDetailOfflineMode = false;
                var offlineSalesByCurrency = Object.assign({}, cycle.sales_by_currency || {});
                if (Object.keys(offlineSalesByCurrency).length === 0) {
                    offlineInvoices.forEach(function (inv) {
                        var c = String(inv.currency_code || 'SAR').toUpperCase();
                        var amt = inv.grand_total_original !== undefined && inv.grand_total_original !== null
                            ? Number(inv.grand_total_original)
                            : Number(inv.total_amount || 0);
                        if (amt > 0.009) {
                            offlineSalesByCurrency[c] = Math.round(((offlineSalesByCurrency[c] || 0) + amt) * 100) / 100;
                        }
                    });
                }
                var offlineExpByCurrency = Object.assign({}, cycle.expected_cash_by_currency || {});
                if (Object.keys(offlineExpByCurrency).length === 0 && Array.isArray(cycle.cash_boxes)) {
                    cycle.cash_boxes.forEach(function (b) {
                        var amt = Number(b.expected_amount || 0);
                        if (Math.abs(amt) > 0.009) {
                            offlineExpByCurrency[String(b.currency_code || 'SAR').toUpperCase()] = Math.round(amt * 100) / 100;
                        }
                    });
                }
                var offlineRemByCurrency = Object.assign({}, cycle.remaining_stock_value_by_currency || this.vanStockTotalsByCurrency(fallbackStocks));
                this.selectedCycleDetail = {
                    cycle: cycle,
                    cash_boxes: Array.isArray(cycle.cash_boxes) ? cycle.cash_boxes : [],
                    custodies: [],
                    van_stocks: fallbackStocks,
                    remaining_stock: fallbackStocks,
                    invoices: offlineInvoices,
                    payments: offlinePayments,
                    sales_returns: [],
                    returns_count: Number(cycle.returns_count || 0),
                    credit_returns_by_currency: cycle.credit_returns_by_currency || {},
                    cash_returns_by_currency: cycle.cash_returns_by_currency || {},
                    total_returns_by_currency: cycle.total_returns_by_currency || {},
                    returns_summary: (cycle.returns_summary && typeof cycle.returns_summary === 'object') ? cycle.returns_summary : {
                        returns_count: Number(cycle.returns_count || 0),
                        credit_returns_by_currency: cycle.credit_returns_by_currency || {},
                        cash_returns_by_currency: cycle.cash_returns_by_currency || {},
                        total_returns_by_currency: cycle.total_returns_by_currency || {}
                    },
                    carried_over_from_cycle: null,
                    remaining_stock_action: cycle.remaining_stock_action || 'none',
                    remaining_stock_value_yer: Number(cycle.remaining_stock_value_yer || 0),
                    remaining_stock_value_by_currency: offlineRemByCurrency,
                    remaining_stock_snapshot: Array.isArray(cycle.remaining_stock_snapshot) ? cycle.remaining_stock_snapshot : [],
                    carried_over_to_cycle_id: cycle.carried_over_to_cycle_id || null,
                    inventory_reconciliation: {
                        total_received_custodies_yer: Number(cycle.total_custodies_value_yer || 0),
                        carried_over_in_value_yer: 0,
                        total_stock_charged_yer: Number(cycle.total_custodies_value_yer || 0),
                        total_sales_yer: Number(cycle.total_sales_yer || 0),
                        remaining_van_stock_value_yer: Number(cycle.remaining_stock_value_yer || 0),
                        custodies_by_currency: cycle.custodies_by_currency || {},
                        carried_over_by_currency: cycle.carried_over_by_currency || {},
                        stock_charged_by_currency: cycle.stock_charged_by_currency || cycle.custodies_by_currency || {},
                        sales_by_currency: offlineSalesByCurrency,
                        remaining_stock_value_by_currency: offlineRemByCurrency
                    },
                    financial_summary: {
                        total_custodies_value_yer: Number(cycle.total_custodies_value_yer || 0),
                        total_sales_yer: Number(cycle.total_sales_yer || 0),
                        cash_sales_yer: 0,
                        credit_sales_yer: 0,
                        payments_collected_yer: Number(cycle.total_collections_yer || 0),
                        expected_cash_yer: Number(cycle.expected_cash_yer || 0),
                        custodies_by_currency: cycle.custodies_by_currency || {},
                        sales_by_currency: offlineSalesByCurrency,
                        cash_sales_by_currency: cycle.cash_sales_by_currency || {},
                        credit_sales_by_currency: cycle.credit_sales_by_currency || {},
                        collections_by_currency: cycle.collections_by_currency || {},
                        expected_cash_by_currency: offlineExpByCurrency,
                        actual_cash_by_currency: cycle.actual_cash_by_currency || {},
                        cash_variance_by_currency: cycle.cash_variance_by_currency || {},
                        returns_count: Number(cycle.returns_count || 0),
                        credit_returns_by_currency: cycle.credit_returns_by_currency || {},
                        cash_returns_by_currency: cycle.cash_returns_by_currency || {},
                        total_returns_by_currency: cycle.total_returns_by_currency || {},
                        cash_boxes: Array.isArray(cycle.cash_boxes) ? cycle.cash_boxes : [],
                        currency_breakdown: []
                    },
                    recent_invoices: offlineInvoices,
                    recent_payments: offlinePayments
                };
                this.syncCloseCycleCashBoxes(this.selectedCycleDetail);
                this.activeTab = 'cycle-details';
                this.sidebarOpen = false;
                this.lastAutoRefreshedTab = 'cycle-details';

                if (!this.isOnline) {
                    this.cycleDetailOfflineMode = true;
                    this.loadingCycleDetail = false;
                    return;
                }

                this.loadingCycleDetail = true;
                window.JawasAdminApi.fetchCycleDetail(cycle.id).then(function (res) {
                    self.loadingCycleDetail = false;
                    if (res.ok && res.data) {
                        self.selectedCycleDetail = res.data;
                        self.syncCloseCycleCashBoxes(res.data);
                        self.cycleDetailOfflineMode = false;
                    } else if (res.isNetworkError) {
                        self.cycleDetailOfflineMode = true;
                    } else {
                        self.notify(res.message || 'تعذر جلب تفاصيل الدورة.', 'error');
                    }
                });
            },

            backFromCycleDetails: function () {
                this.activeTab = this.cycleReturnTab || 'cycles';
            },

            submitCloseCycle: function () {
                var self = this;
                if (!this.isOnline) {
                    this.closeCycleError = 'إغلاق الدورة وتصفيتها يتطلب اتصالاً مباشراً بالإنترنت لضمان وصول جميع فواتير الموزع.';
                    return;
                }
                if (!this.selectedCycleDetail || !this.selectedCycleDetail.cycle) {
                    return;
                }

                var boxes = (this.closeCycleForm && Array.isArray(this.closeCycleForm.cash_boxes)) ? this.closeCycleForm.cash_boxes : [];
                var deliveredCashBoxes = [];
                var actualRaw = this.closeCycleForm.actual_cash_yer;

                if (boxes.length > 0) {
                    for (var bi = 0; bi < boxes.length; bi++) {
                        var rawDelivered = boxes[bi].delivered_amount;
                        if (rawDelivered === '' || rawDelivered === null || rawDelivered === undefined || isNaN(Number(rawDelivered)) || Number(rawDelivered) < 0) {
                            this.closeCycleError = 'يرجى إدخال المبلغ المُسلّم لصندوق عملة ' + boxes[bi].currency_code + ' (0 أو أكثر).';
                            return;
                        }
                        var expAmt = Number(boxes[bi].expected_amount || 0);
                        var enteredAmt = Math.round(Number(rawDelivered) * 100) / 100;
                        deliveredCashBoxes.push({
                            currency_code: boxes[bi].currency_code,
                            delivered_amount: expAmt < -0.009 ? -Math.abs(enteredAmt) : enteredAmt
                        });
                    }
                } else if (actualRaw === '' || isNaN(Number(actualRaw)) || Number(actualRaw) < 0) {
                    this.closeCycleError = 'يرجى إدخال مبلغ النقد الفعلي المُسلّم (0 أو أكثر).';
                    return;
                }

                var hasRemainingStock = Array.isArray(this.selectedCycleDetail.van_stocks) && this.selectedCycleDetail.van_stocks.length > 0;
                if (hasRemainingStock && ['carry_over', 'return_to_warehouse'].indexOf(this.closeCycleForm.remaining_stock_action) === -1) {
                    this.closeCycleError = 'يوجد مخزون متبقٍ في السيارة، يرجى تحديد مصير البضاعة (إرجاع للمستودع أو ترحيل للدورة القادمة).';
                    return;
                }

                this.closingCycle = true;
                this.closeCycleError = '';
                var cycleId = this.selectedCycleDetail.cycle.id;

                var payload = {
                    notes: String(this.closeCycleForm.notes || '').trim() || null
                };
                if (deliveredCashBoxes.length > 0) {
                    payload.delivered_cash_boxes = deliveredCashBoxes;
                } else {
                    payload.actual_cash_yer = Number(actualRaw);
                }
                if (hasRemainingStock) {
                    payload.remaining_stock_action = this.closeCycleForm.remaining_stock_action;
                    payload.open_next_cycle_immediately = this.closeCycleForm.remaining_stock_action === 'carry_over'
                        ? Boolean(this.closeCycleForm.open_next_cycle_immediately)
                        : false;
                }

                window.JawasAdminApi.closeCycle(cycleId, payload).then(function (res) {
                    self.closingCycle = false;
                    if (!res.ok) {
                        self.closeCycleError = res.message || 'تعذر إغلاق وتصفية الدورة.';
                        return;
                    }
                    self.selectedCycleDetail = res.data;
                    self.syncCloseCycleCashBoxes(res.data);
                    var toastMsg = (res.data && res.data.opened_cycle)
                        ? ('تم إغلاق الدورة وفتح الدورة الجديدة #' + res.data.opened_cycle.id + ' بالبضاعة المرحّلة ✓')
                        : 'تم اعتماد التصفية وإغلاق الدورة بنجاح ✓';
                    self.notify(toastMsg, 'success');
                    self.refreshBootstrap(false);
                });
            },

            openCustodyPhotoLightbox: function (custody) {
                var self = this;
                this.closePhotoLightbox();
                this.photoLightboxTitle = 'صورة الفاتورة الورقية #' + (custody.paper_invoice_number || '');
                this.photoLightboxError = '';
                this.photoLightboxOpen = true;
                this.loadingPhoto = true;

                window.JawasAdminApi.fetchCustodyPhotoBlobUrl(custody.id).then(function (res) {
                    self.loadingPhoto = false;
                    if (res.ok && res.objectUrl) {
                        self.photoLightboxUrl = res.objectUrl;
                    } else {
                        self.photoLightboxError = res.message || 'تعذر عرض الصورة.';
                    }
                });
            },

            closePhotoLightbox: function () {
                if (this.photoLightboxUrl && typeof URL !== 'undefined' && typeof URL.revokeObjectURL === 'function') {
                    try {
                        URL.revokeObjectURL(this.photoLightboxUrl);
                    } catch (err) {}
                }
                this.photoLightboxUrl = '';
                this.photoLightboxError = '';
                this.loadingPhoto = false;
                this.photoLightboxOpen = false;
            },

            get filteredRegions() {
                var q = window.JawasAdminApi.normalizeArabicText(this.regionSearch || '');
                var filter = this.regionFilter;
                return (this.regions || []).filter(function (r) {
                    if (filter === 'active' && !r.is_active) {
                        return false;
                    }
                    if (q !== '' && window.JawasAdminApi.normalizeArabicText(r.name || '').indexOf(q) === -1) {
                        return false;
                    }
                    return true;
                });
            },

            get filteredDistributors() {
                var q = window.JawasAdminApi.normalizeArabicText(this.distributorSearch || '');
                var filter = this.distributorFilter;
                return (this.distributors || []).filter(function (d) {
                    if (filter === 'active' && !d.is_active) {
                        return false;
                    }
                    if (q !== '') {
                        var regionText = (d.assigned_regions || []).map(function (r) { return r.name; }).join(' ');
                        var hay = window.JawasAdminApi.normalizeArabicText((d.name || '') + ' ' + (d.phone || '') + ' ' + (d.phone_local || '') + ' ' + regionText);
                        if (hay.indexOf(q) === -1) {
                            return false;
                        }
                    }
                    return true;
                });
            },

            openOutboxModal: function () {
                this.notificationsOpen = false;
                this.profileMenuOpen = false;
                this.loadOutbox();
                this.outboxModalOpen = true;
            },

            syncNow: function (showFeedback) {
                var self = this;
                if (!this.isOnline) {
                    if (showFeedback) {
                        this.notify('لا يوجد اتصال بالإنترنت حالياً.', 'warning');
                    }
                    return Promise.resolve();
                }
                this.syncing = true;
                return window.JawasAdminOffline.flushOutbox(true).then(function (res) {
                    self.syncing = false;
                    self.loadOutbox();
                    if (res && res.ok && (res.synced > 0 || res.duplicate > 0)) {
                        if (showFeedback) {
                            self.notify('تمت مزامنة ' + res.synced + ' عملية بنجاح.', 'success');
                        }
                    } else if (res && res.failed > 0 && showFeedback) {
                        self.notify('تعذر مزامنة بعض العمليات، يرجى المراجعة في الصندوق.', 'warning');
                    }
                });
            },

            retryOutboxItem: function (uuid) {
                var self = this;
                window.JawasAdminOffline.retryFailedItem(uuid).then(function () {
                    self.loadOutbox();
                });
            },

            removeOutboxItem: function (uuid) {
                window.JawasAdminOffline.removeOperation(uuid);
            },

            /* ---------------- Regions CRUD (Online + Offline) ---------------- */
            openCreateRegionModal: function () {
                this.regionFormError = '';
                this.regionForm = { id: null, name: '', is_active: true };
                this.regionModalOpen = true;
            },

            openEditRegionModal: function (region) {
                this.regionFormError = '';
                this.regionForm = { id: region.id, name: region.name, is_active: Boolean(region.is_active) };
                this.regionModalOpen = true;
            },

            submitSaveRegion: function () {
                var self = this;
                var cleanName = String(this.regionForm.name || '').trim();
                if (cleanName.length < 2) {
                    this.regionFormError = 'اسم المنطقة يجب ألا يقل عن حرفين.';
                    return;
                }

                var queueRegionOffline = function () {
                    var isEdit = Boolean(self.regionForm.id);
                    var clientUuid = window.JawasAdminApi.generateUuid();
                    if (!isEdit) {
                        var offlineId = 'offline_' + clientUuid;
                        self.regions.unshift({
                            id: offlineId,
                            client_uuid: clientUuid,
                            name: cleanName,
                            is_active: Boolean(self.regionForm.is_active),
                            customers_count: 0,
                            distributors_count: 0,
                            pending_sync: true
                        });
                        window.JawasAdminOffline.enqueueOperation(
                            'region.create',
                            { name: cleanName, is_active: Boolean(self.regionForm.is_active) },
                            'إضافة منطقة: ' + cleanName,
                            clientUuid
                        );
                    } else {
                        var target = self.regions.find(function (r) { return String(r.id) === String(self.regionForm.id); });
                        if (target) {
                            target.name = cleanName;
                            target.is_active = Boolean(self.regionForm.is_active);
                            target.pending_sync = true;
                        }
                        var payload = { name: cleanName, is_active: Boolean(self.regionForm.is_active) };
                        if (String(self.regionForm.id).indexOf('offline_') === 0) {
                            payload.region_client_uuid = String(self.regionForm.id).slice('offline_'.length);
                        } else {
                            payload.region_id = Number(self.regionForm.id);
                        }
                        window.JawasAdminOffline.enqueueOperation('region.update', payload, 'تعديل منطقة: ' + cleanName, clientUuid);
                    }
                    self.persistLocalSnapshot();
                    self.regionSubmitting = false;
                    self.regionModalOpen = false;
                    self.notify('تم حفظ المنطقة أوفلاين وستُزامن عند عودة الاتصال.', 'warning');
                };

                this.regionFormError = '';
                this.regionSubmitting = true;

                if (!this.isOnline) {
                    queueRegionOffline();
                    return;
                }

                var promise = this.regionForm.id
                    ? window.JawasAdminApi.updateRegion(this.regionForm.id, {
                        name: cleanName,
                        is_active: Boolean(this.regionForm.is_active),
                        device_created_at: window.JawasAdminApi.nowAdenIso()
                    })
                    : window.JawasAdminApi.createRegion({
                        client_uuid: window.JawasAdminApi.generateUuid(),
                        name: cleanName,
                        is_active: Boolean(this.regionForm.is_active),
                        device_created_at: window.JawasAdminApi.nowAdenIso()
                    });

                promise.then(function (res) {
                    if (!res.ok && res.isNetworkError) {
                        queueRegionOffline();
                        return;
                    }
                    self.regionSubmitting = false;
                    if (!res.ok) {
                        self.regionFormError = res.message;
                        return;
                    }
                    self.regionModalOpen = false;
                    self.notify(self.regionForm.id ? 'تم تحديث المنطقة بنجاح ✓' : 'تمت إضافة المنطقة بنجاح ✓', 'success');
                    self.refreshBootstrap(false);
                });
            },

            submitToggleRegion: function (region) {
                var self = this;
                if (!region) {
                    return;
                }
                var isDisabling = Boolean(region.is_active);
                var queueToggleOffline = function () {
                    region.is_active = !region.is_active;
                    region.pending_sync = true;
                    var payload = {};
                    if (String(region.id).indexOf('offline_') === 0) {
                        payload.region_client_uuid = String(region.id).slice('offline_'.length);
                    } else {
                        payload.region_id = Number(region.id);
                    }
                    window.JawasAdminOffline.enqueueOperation('region.toggle', payload, 'تغيير حالة منطقة: ' + region.name);
                    self.persistLocalSnapshot();
                    self.notify('تم حفظ تغيير حالة المنطقة أوفلاين.', 'warning');
                };

                this.openConfirm({
                    title: isDisabling ? 'تعطيل المنطقة' : 'تفعيل المنطقة',
                    message: isDisabling
                        ? 'هل تريد تعطيل هذه المنطقة مؤقتاً؟ لن تظهر في خطوط السير النشطة عند الإضافة.'
                        : 'سيتم إعادة تفعيل هذه المنطقة في النظام وخطوط السير.',
                    targetLabel: region.name || '',
                    confirmText: isDisabling ? 'تأكيد التعطيل' : 'تأكيد التفعيل',
                    variant: isDisabling ? 'warning' : 'success',
                    onConfirm: function () {
                        if (!self.isOnline || String(region.id).indexOf('offline_') === 0) {
                            queueToggleOffline();
                            return;
                        }
                        return window.JawasAdminApi.toggleRegion(region.id).then(function (res) {
                            if (!res.ok && res.isNetworkError) {
                                queueToggleOffline();
                                return;
                            }
                            if (!res.ok) {
                                self.notify(res.message, 'error');
                                return;
                            }
                            self.notify(res.data && res.data.is_active ? 'تم تفعيل المنطقة ✓' : 'تم تعطيل المنطقة ✓', 'success');
                            self.refreshBootstrap(false);
                        });
                    }
                });
            },

            /* ---------------- Distributors CRUD & Route Assignment (Online + Offline) ---------------- */
            openCreateDistributorModal: function () {
                this.distributorFormError = '';
                this.distributorForm = {
                    id: null,
                    name: '',
                    phone_local: '',
                    password: '',
                    email: '',
                    is_active: true,
                    region_ids: []
                };
                this.distributorModalOpen = true;
            },

            openEditDistributorModal: function (dist) {
                this.distributorFormError = '';
                this.distributorForm = {
                    id: dist.id,
                    name: dist.name,
                    phone_local: dist.phone_local || window.JawasAdminApi.formatLocalPhone(dist.phone),
                    password: '',
                    email: dist.email || '',
                    is_active: Boolean(dist.is_active),
                    region_ids: Array.isArray(dist.assigned_region_ids) ? dist.assigned_region_ids.slice() : []
                };
                this.distributorModalOpen = true;
            },

            isRegionSelectedForDistributor: function (regionId) {
                return this.distributorForm.region_ids.some(function (id) {
                    return String(id) === String(regionId);
                });
            },

            toggleDistributorRegionSelection: function (regionId) {
                var targetStr = String(regionId);
                var exists = this.distributorForm.region_ids.some(function (id) {
                    return String(id) === targetStr;
                });
                if (exists) {
                    this.distributorForm.region_ids = this.distributorForm.region_ids.filter(function (id) {
                        return String(id) !== targetStr;
                    });
                } else {
                    this.distributorForm.region_ids.push(regionId);
                }
            },

            submitSaveDistributor: function () {
                var self = this;
                var cleanName = String(this.distributorForm.name || '').trim();
                var localPhone = window.JawasAdminApi.sanitizeLocalPhoneInput(this.distributorForm.phone_local);

                if (cleanName.length < 2) {
                    this.distributorFormError = 'اسم الموزع يجب ألا يقل عن حرفين.';
                    return;
                }
                if (!/^\d{9}$/.test(localPhone)) {
                    this.distributorFormError = 'رقم الهاتف يجب أن يتكون من 9 أرقام صحيحة.';
                    return;
                }
                if (!this.distributorForm.id && String(this.distributorForm.password || '').length < 6) {
                    this.distributorFormError = 'كلمة المرور يجب ألا تقل عن 6 أحرف.';
                    return;
                }

                var selectedRegionsObjs = this.regions.filter(function (r) {
                    return self.distributorForm.region_ids.some(function (id) { return String(id) === String(r.id); });
                });

                var numericRegionIds = [];
                var offlineRegionUuids = [];
                this.distributorForm.region_ids.forEach(function (rid) {
                    var str = String(rid);
                    if (str.indexOf('offline_') === 0) {
                        offlineRegionUuids.push(str.slice('offline_'.length));
                    } else if (/^\d+$/.test(str)) {
                        numericRegionIds.push(Number(str));
                    }
                });

                var queueDistOffline = function () {
                    var isEdit = Boolean(self.distributorForm.id);
                    var clientUuid = window.JawasAdminApi.generateUuid();
                    var normalizedFullPhone = '967' + localPhone;

                    if (!isEdit) {
                        var offlineId = 'offline_' + clientUuid;
                        self.distributors.unshift({
                            id: offlineId,
                            client_uuid: clientUuid,
                            name: cleanName,
                            phone: normalizedFullPhone,
                            phone_local: localPhone,
                            email: self.distributorForm.email || null,
                            is_active: Boolean(self.distributorForm.is_active),
                            has_device_lock: false,
                            device_id_preview: null,
                            assigned_region_ids: self.distributorForm.region_ids.slice(),
                            assigned_regions: selectedRegionsObjs.map(function (r) {
                                return { id: r.id, name: r.name, is_active: r.is_active };
                            }),
                            customers_count: 0,
                            active_cycle: null,
                            pending_sync: true
                        });
                        window.JawasAdminOffline.enqueueOperation(
                            'distributor.create',
                            {
                                name: cleanName,
                                phone: localPhone,
                                password: self.distributorForm.password,
                                email: self.distributorForm.email || null,
                                is_active: Boolean(self.distributorForm.is_active),
                                region_ids: numericRegionIds,
                                region_client_uuids: offlineRegionUuids
                            },
                            'إضافة موزع: ' + cleanName,
                            clientUuid
                        );
                    } else {
                        var target = self.distributors.find(function (d) { return String(d.id) === String(self.distributorForm.id); });
                        if (target) {
                            target.name = cleanName;
                            target.phone = normalizedFullPhone;
                            target.phone_local = localPhone;
                            target.email = self.distributorForm.email || null;
                            target.is_active = Boolean(self.distributorForm.is_active);
                            target.assigned_region_ids = self.distributorForm.region_ids.slice();
                            target.assigned_regions = selectedRegionsObjs.map(function (r) {
                                return { id: r.id, name: r.name, is_active: r.is_active };
                            });
                            target.pending_sync = true;
                        }
                        var payload = {
                            name: cleanName,
                            phone: localPhone,
                            email: self.distributorForm.email || null,
                            is_active: Boolean(self.distributorForm.is_active),
                            region_ids: numericRegionIds,
                            region_client_uuids: offlineRegionUuids
                        };
                        if (self.distributorForm.password && String(self.distributorForm.password).trim() !== '') {
                            payload.password = self.distributorForm.password;
                        }
                        if (String(self.distributorForm.id).indexOf('offline_') === 0) {
                            payload.distributor_client_uuid = String(self.distributorForm.id).slice('offline_'.length);
                        } else {
                            payload.distributor_id = Number(self.distributorForm.id);
                        }
                        window.JawasAdminOffline.enqueueOperation('distributor.update', payload, 'تعديل موزع: ' + cleanName, clientUuid);
                    }

                    self.persistLocalSnapshot();
                    self.distributorSubmitting = false;
                    self.distributorModalOpen = false;
                    self.notify('تم حفظ بيانات الموزع أوفلاين وستُزامن عند عودة الاتصال.', 'warning');
                };

                this.distributorFormError = '';
                this.distributorSubmitting = true;

                if (!this.isOnline || offlineRegionUuids.length > 0 || (this.distributorForm.id && String(this.distributorForm.id).indexOf('offline_') === 0)) {
                    queueDistOffline();
                    return;
                }

                var body = {
                    name: cleanName,
                    phone: localPhone,
                    email: this.distributorForm.email || null,
                    is_active: Boolean(this.distributorForm.is_active),
                    region_ids: numericRegionIds,
                    device_created_at: window.JawasAdminApi.nowAdenIso()
                };
                if (this.distributorForm.password && String(this.distributorForm.password).trim() !== '') {
                    body.password = this.distributorForm.password;
                }

                var reqPromise = this.distributorForm.id
                    ? window.JawasAdminApi.updateDistributor(this.distributorForm.id, body)
                    : window.JawasAdminApi.createDistributor(Object.assign({ client_uuid: window.JawasAdminApi.generateUuid() }, body));

                reqPromise.then(function (res) {
                    if (!res.ok && res.isNetworkError) {
                        queueDistOffline();
                        return;
                    }
                    self.distributorSubmitting = false;
                    if (!res.ok) {
                        self.distributorFormError = res.message;
                        return;
                    }
                    self.distributorModalOpen = false;
                    self.notify(self.distributorForm.id ? 'تم تحديث الموزع وخط السير بنجاح ✓' : 'تم إنشاء حساب الموزع بنجاح ✓', 'success');
                    self.refreshBootstrap(false);
                });
            },

            submitToggleDistributor: function (dist) {
                var self = this;
                if (!dist) {
                    return;
                }
                var isDisabling = Boolean(dist.is_active);
                var queueToggleOffline = function () {
                    dist.is_active = !dist.is_active;
                    dist.pending_sync = true;
                    var payload = {};
                    if (String(dist.id).indexOf('offline_') === 0) {
                        payload.distributor_client_uuid = String(dist.id).slice('offline_'.length);
                    } else {
                        payload.distributor_id = Number(dist.id);
                    }
                    window.JawasAdminOffline.enqueueOperation('distributor.toggle', payload, 'تغيير حالة الموزع: ' + dist.name);
                    self.persistLocalSnapshot();
                    self.notify('تم حفظ تغيير حالة الموزع أوفلاين.', 'warning');
                };

                this.openConfirm({
                    title: isDisabling ? 'تعطيل حساب الموزع' : 'تفعيل حساب الموزع',
                    message: isDisabling
                        ? 'سيتم إيقاف دخول هذا الموزع وسحب جلساته الفعالة فوراً لحين إعادة تفعيله.'
                        : 'سيتم إعادة تفعيل حساب الموزع ليتمكن من الدخول والمزامنة.',
                    targetLabel: dist.name || '',
                    targetMeta: dist.phone_local || dist.phone || '',
                    confirmText: isDisabling ? 'تعطيل الموزع' : 'تفعيل الموزع',
                    variant: isDisabling ? 'danger' : 'success',
                    onConfirm: function () {
                        if (!self.isOnline || String(dist.id).indexOf('offline_') === 0) {
                            queueToggleOffline();
                            return;
                        }
                        return window.JawasAdminApi.toggleDistributor(dist.id).then(function (res) {
                            if (!res.ok && res.isNetworkError) {
                                queueToggleOffline();
                                return;
                            }
                            if (!res.ok) {
                                self.notify(res.message, 'error');
                                return;
                            }
                            self.notify(res.data && res.data.is_active ? 'تم تفعيل الموزع ✓' : 'تم تعطيل الموزع وإلغاء جلساته ✓', 'success');
                            self.refreshBootstrap(false);
                        });
                    }
                });
            },

            openResetDeviceModal: function (dist) {
                var self = this;
                if (!dist) {
                    return;
                }
                var queueResetOffline = function () {
                    dist.has_device_lock = false;
                    dist.device_id_preview = null;
                    dist.pending_sync = true;
                    var payload = {};
                    if (String(dist.id).indexOf('offline_') === 0) {
                        payload.distributor_client_uuid = String(dist.id).slice('offline_'.length);
                    } else {
                        payload.distributor_id = Number(dist.id);
                    }
                    window.JawasAdminOffline.enqueueOperation('distributor.reset_device', payload, 'تصفير جهاز الموزع: ' + dist.name);
                    self.persistLocalSnapshot();
                    self.notify('تم حفظ طلب تصفير الجهاز أوفلاين.', 'warning');
                };

                this.openConfirm({
                    title: 'تأكيد تصفير قفل الجهاز',
                    message: 'سيؤدي هذا إلى فك ارتباط الجهاز الحالي وإلغاء جلسات الدخول السابقة ليتمكن الموزع من الدخول بهاتفه الجديد فوراً.',
                    targetLabel: dist.name || '',
                    targetMeta: dist.device_id_preview ? ('معرّف الجهاز الحالي: ' + dist.device_id_preview) : (dist.phone_local || ''),
                    confirmText: 'تأكيد التصفير',
                    variant: 'warning',
                    onConfirm: function () {
                        if (!self.isOnline || String(dist.id).indexOf('offline_') === 0) {
                            queueResetOffline();
                            return;
                        }
                        return window.JawasAdminApi.resetDistributorDevice(dist.id).then(function (res) {
                            if (!res.ok && res.isNetworkError) {
                                queueResetOffline();
                                return;
                            }
                            if (!res.ok) {
                                self.notify(res.message, 'error');
                                return;
                            }
                            self.notify('تم تصفير قفل الجهاز وسحب الجلسات بنجاح ✓', 'success');
                            self.refreshBootstrap(false);
                        });
                    }
                });
            },

            get salesChartDays() {
                return (this.charts && Array.isArray(this.charts.sales_vs_collections_7d))
                    ? this.charts.sales_vs_collections_7d
                    : [];
            },

            daySalesForBarCurrency: function (day) {
                if (!day || !day.sales_by_currency || typeof day.sales_by_currency !== 'object') {
                    return 0;
                }
                return Number(day.sales_by_currency[this.activeBarCurrency]) || 0;
            },

            dayCollectionsForBarCurrency: function (day) {
                if (!day || !day.collections_by_currency || typeof day.collections_by_currency !== 'object') {
                    return 0;
                }
                return Number(day.collections_by_currency[this.activeBarCurrency]) || 0;
            },

            get salesChartMaxY() {
                var maxVal = 0;
                var list = this.salesChartDays;
                for (var i = 0; i < list.length; i++) {
                    var s = this.daySalesForBarCurrency(list[i]);
                    var c = this.dayCollectionsForBarCurrency(list[i]);
                    if (s > maxVal) {
                        maxVal = s;
                    }
                    if (c > maxVal) {
                        maxVal = c;
                    }
                }
                if (maxVal <= 0) {
                    var curr = this.activeBarCurrency;
                    if (curr === 'YER') {
                        return 10000;
                    }
                    if (curr === 'USD') {
                        return 200;
                    }
                    return 500;
                }
                if (maxVal <= 10) {
                    return 20;
                }
                var magnitude = Math.pow(10, Math.floor(Math.log10(maxVal)));
                var normalized = maxVal / magnitude;
                var niceFactor = 10;
                if (normalized <= 1) {
                    niceFactor = 1;
                } else if (normalized <= 2) {
                    niceFactor = 2;
                } else if (normalized <= 2.5) {
                    niceFactor = 2.5;
                } else if (normalized <= 4) {
                    niceFactor = 4;
                } else if (normalized <= 5) {
                    niceFactor = 5;
                } else if (normalized <= 8) {
                    niceFactor = 8;
                }
                return niceFactor * magnitude;
            },

            get salesChartHasData() {
                var list = this.salesChartDays;
                for (var i = 0; i < list.length; i++) {
                    if (this.daySalesForBarCurrency(list[i]) > 0.009 || this.dayCollectionsForBarCurrency(list[i]) > 0.009) {
                        return true;
                    }
                }
                return false;
            },

            formatBarAxisTick: function (val) {
                var n = Number(val) || 0;
                if (n <= 0) {
                    return '0';
                }
                return this.formatCompactAmount(n) + ' ' + this.currencySymbol(this.activeBarCurrency);
            },

            salesSlotCenterX: function (idx) {
                var count = Math.max(1, this.salesChartDays.length);
                return 62 + ((idx + 0.5) * (562 / count));
            },

            salesBarHeight: function (val) {
                var num = Number(val) || 0;
                if (num <= 0) {
                    return 0;
                }
                var maxY = this.salesChartMaxY || 1;
                return Math.max(4, Math.round((num / maxY) * 174 * 10) / 10);
            },

            salesBarY: function (val) {
                return 196 - this.salesBarHeight(val);
            },

            get hoveredDayItem() {
                if (this.hoveredDayIndex === null || this.hoveredDayIndex === undefined) {
                    return null;
                }
                return this.salesChartDays[this.hoveredDayIndex] || null;
            },

            get donutSegments() {
                var code = this.activeDonutCurrency;
                var topMap = this.resolvedTopDebtorsMap;
                var topItems = Array.isArray(topMap[code]) ? topMap[code].slice(0, 5) : [];
                var otherMap = (this.charts && this.charts.other_debtors_by_currency && typeof this.charts.other_debtors_by_currency === 'object')
                    ? this.charts.other_debtors_by_currency
                    : (this.otherDebtorsByCurrency || {});
                var otherSummary = (otherMap && otherMap[code] && typeof otherMap[code] === 'object')
                    ? otherMap[code]
                    : null;

                var accent = this.currencyAccentHex(code);
                var basePalette = [accent, '#F43F5E', '#3C50E0', '#10B981', '#F59E0B', '#8B5CF6'];
                var palette = [];
                basePalette.forEach(function (hex) {
                    if (palette.indexOf(hex) === -1) {
                        palette.push(hex);
                    }
                });

                var circumference = 2 * Math.PI * 42;
                var offsetAccum = 0;
                var result = [];
                var topBalanceAccum = 0;
                var topPctAccum = 0;

                for (var i = 0; i < topItems.length; i++) {
                    var item = topItems[i];
                    var bal = Math.round((Number(item.balance) || 0) * 100) / 100;
                    if (bal <= 0.009) {
                        continue;
                    }
                    var pct = Math.max(0, Number(item.share_percent !== undefined ? item.share_percent : item.percentage) || 0);
                    var segLen = (pct / 100) * circumference;
                    topBalanceAccum = Math.round((topBalanceAccum + bal) * 100) / 100;
                    topPctAccum = Math.round((topPctAccum + pct) * 10) / 10;
                    var cid = item.id !== undefined ? item.id : item.customer_id;
                    var cname = item.name || item.customer_name || '';

                    result.push({
                        key: 'customer-' + code + '-' + cid,
                        is_other: false,
                        customer_id: cid,
                        customer_name: cname,
                        region_name: item.region_name || '',
                        currency_code: code,
                        balance: bal,
                        share_percent: pct,
                        percentage: pct,
                        color: palette[i % palette.length],
                        dashArray: segLen.toFixed(2) + ' ' + circumference.toFixed(2),
                        dashOffset: (-offsetAccum).toFixed(2)
                    });
                    offsetAccum += segLen;
                }

                var totalDebtInCurr = this.activeDonutTotalDebt;
                var otherDebt = otherSummary ? (Number(otherSummary.balance) || 0) : Math.max(0, Math.round((totalDebtInCurr - topBalanceAccum) * 100) / 100);
                var otherCount = otherSummary ? (Number(otherSummary.customers_count) || 0) : 0;

                if (otherDebt > 0.009 && (otherCount > 0 || topItems.length === 5)) {
                    var otherPct = otherSummary && otherSummary.share_percent !== undefined
                        ? Math.max(0, Number(otherSummary.share_percent) || 0)
                        : Math.round(Math.max(0, 100 - topPctAccum) * 10) / 10;
                    var remainingLen = Math.max(0, circumference - offsetAccum);
                    var otherLen = remainingLen > 0 ? remainingLen : (otherPct / 100) * circumference;
                    result.push({
                        key: 'other-customers-' + code,
                        is_other: true,
                        customer_id: null,
                        customer_name: otherCount > 0 ? ('أخرى (' + otherCount + ')') : 'أخرى',
                        region_name: '',
                        customers_count: otherCount,
                        currency_code: code,
                        balance: otherDebt,
                        share_percent: otherPct,
                        percentage: otherPct,
                        color: '#64748B',
                        dashArray: otherLen.toFixed(2) + ' ' + circumference.toFixed(2),
                        dashOffset: (-offsetAccum).toFixed(2)
                    });
                }

                return result;
            },

            get hoveredDebtSegment() {
                if (this.hoveredDebtIndex === null || this.hoveredDebtIndex === undefined) {
                    return null;
                }
                return this.donutSegments[this.hoveredDebtIndex] || null;
            },

            formatCompactAmount: function (val) {
                var n = Number(val) || 0;
                if (n === 0) {
                    return '0';
                }
                if (n >= 1000000) {
                    return (n / 1000000).toFixed(n % 1000000 === 0 ? 0 : 1) + 'M';
                }
                if (n >= 1000) {
                    return (n / 1000).toFixed(n >= 10000 || n % 1000 === 0 ? 0 : 1) + 'K';
                }
                if (Number.isInteger(n)) {
                    return String(n);
                }
                return n.toFixed(1).replace(/\.0$/, '');
            },

            formatCycleDuration: function (cycle) {
                if (!cycle) {
                    return '—';
                }
                var days = Number(cycle.days_open) || 0;
                var hours = Number(cycle.hours_open) || 0;
                var totalHours = Number(cycle.total_hours_open) || 0;
                if (totalHours === 0 && days === 0) {
                    return 'أقل من ساعة';
                }
                if (days > 0) {
                    return days + ' يوم' + (hours > 0 ? ' و ' + hours + ' س' : '');
                }
                return hours + ' ساعة';
            },

            openDistributorFromCycle: function (cycle) {
                this.distributorFilter = 'all';
                this.distributorSearch = (cycle && cycle.distributor_name) ? cycle.distributor_name : '';
                this.selectTab('distributors');
            },

            /* ---------------- Batch 3: Customers, Statement, Direct Office Payment ---------------- */
            formatBalanceLabel: function (val, currencyCode) {
                var n = Math.round((Number(val) || 0) * 100) / 100;
                var sym = this.currencySymbol(currencyCode || 'YER');
                if (n > 0.009) {
                    return 'عليه ' + this.formatMoney(n) + ' ' + sym;
                }
                if (n < -0.009) {
                    return 'له ' + this.formatMoney(Math.abs(n)) + ' ' + sym;
                }
                return 'خالص';
            },

            formatBalanceBadgeClass: function (val) {
                var n = Math.round((Number(val) || 0) * 100) / 100;
                if (n > 0.009) {
                    return 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300';
                }
                if (n < -0.009) {
                    return 'bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-300';
                }
                return 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]';
            },

            get filteredCustomers() {
                var q = window.JawasAdminApi.normalizeArabicText(this.customerSearch || '');
                var regFilter = String(this.customerRegionFilter || '').trim();
                var balFilter = this.customerBalanceFilter;
                var actFilter = this.customerActiveFilter;

                return (this.customers || []).filter(function (c) {
                    if (regFilter !== '' && String(c.region_id || '') !== regFilter) {
                        return false;
                    }
                    if (actFilter === 'active' && !c.is_active) {
                        return false;
                    }
                    if (actFilter === 'inactive' && c.is_active) {
                        return false;
                    }
                    var accounts = Array.isArray(c.accounts) ? c.accounts : [];
                    var hasDebt = Number(c.current_balance) > 0.009 || accounts.some(function (a) { return Number(a.current_balance) > 0.009; });
                    var hasCredit = Number(c.current_balance) < -0.009 || accounts.some(function (a) { return Number(a.current_balance) < -0.009; });
                    if (balFilter === 'debt' && !hasDebt) {
                        return false;
                    }
                    if (balFilter === 'credit' && !hasCredit) {
                        return false;
                    }
                    if (balFilter === 'settled' && (hasDebt || hasCredit)) {
                        return false;
                    }
                    if (q !== '') {
                        var hay = window.JawasAdminApi.normalizeArabicText(
                            (c.name || '') + ' ' + (c.phone || '') + ' ' + (c.phone_local || '') + ' ' + (c.address || '') + ' ' + (c.region_name || '')
                        );
                        if (hay.indexOf(q) === -1) {
                            return false;
                        }
                    }
                    return true;
                });
            },

            get customerSummaryStats() {
                var list = this.filteredCustomers;
                var totalDebt = 0;
                var indebtedCount = 0;
                var totalCredit = 0;
                var debtByCurr = {};
                var creditByCurr = {};

                for (var i = 0; i < list.length; i++) {
                    var cust = list[i];
                    var accounts = Array.isArray(cust.accounts) ? cust.accounts : [];
                    if (accounts.length > 0) {
                        var custHasDebt = false;
                        for (var j = 0; j < accounts.length; j++) {
                            var acc = accounts[j];
                            var code = String((acc && acc.currency_code) || 'SAR').toUpperCase();
                            var abal = Math.round((Number(acc && acc.current_balance) || 0) * 100) / 100;
                            if (abal > 0.009) {
                                debtByCurr[code] = Math.round(((debtByCurr[code] || 0) + abal) * 100) / 100;
                                custHasDebt = true;
                            } else if (abal < -0.009) {
                                creditByCurr[code] = Math.round(((creditByCurr[code] || 0) + Math.abs(abal)) * 100) / 100;
                            }
                        }
                        if (custHasDebt) {
                            indebtedCount++;
                        }
                        var legBal = Number(cust.current_balance) || 0;
                        if (legBal > 0.009) {
                            totalDebt += legBal;
                        } else if (legBal < -0.009) {
                            totalCredit += Math.abs(legBal);
                        }
                    } else {
                        var bal = Number(cust.current_balance) || 0;
                        if (bal > 0.009) {
                            totalDebt += bal;
                            indebtedCount++;
                            debtByCurr.YER = Math.round(((debtByCurr.YER || 0) + bal) * 100) / 100;
                        } else if (bal < -0.009) {
                            totalCredit += Math.abs(bal);
                            creditByCurr.YER = Math.round(((creditByCurr.YER || 0) + Math.abs(bal)) * 100) / 100;
                        }
                    }
                }

                return {
                    total_debt_yer: Math.round(totalDebt * 100) / 100,
                    indebted_customers_count: indebtedCount,
                    total_credit_yer: Math.round(totalCredit * 100) / 100,
                    debt_by_currency: debtByCurr,
                    credit_by_currency: creditByCurr
                };
            },

            normalizeLocalYemeniPhoneInput: function (raw) {
                var str = String(raw || '').trim();
                if (!str) {
                    return '';
                }
                var western = window.JawasAdminApi.toWesternDigits(str).replace(/\D/g, '');
                if (western.indexOf('00967') === 0) {
                    western = western.slice(5);
                } else if (western.indexOf('967') === 0 && western.length === 12) {
                    western = western.slice(3);
                }
                return western;
            },

            openCreateCustomerModal: function () {
                this.customerFormError = '';
                var defaultReg = (this.regions && this.regions.length > 0) ? String(this.regions[0].id) : '';
                this.customerForm = {
                    id: null,
                    name: '',
                    region_id: defaultReg,
                    phone_local: '',
                    address: '',
                    opening_balance: '0',
                    is_active: true
                };
                this.customerModalOpen = true;
            },

            openEditCustomerModal: function (cust) {
                this.customerFormError = '';
                this.customerForm = {
                    id: cust.id,
                    name: cust.name || '',
                    region_id: cust.region_id ? String(cust.region_id) : '',
                    phone_local: cust.phone_local || '',
                    address: cust.address || '',
                    opening_balance: '0',
                    is_active: Boolean(cust.is_active)
                };
                this.customerModalOpen = true;
            },

            submitSaveCustomer: function () {
                var self = this;
                var cleanName = String(this.customerForm.name || '').trim();
                var rawRegion = String(this.customerForm.region_id || '').trim();
                var cleanPhone = this.normalizeLocalYemeniPhoneInput(this.customerForm.phone_local);
                var cleanAddress = String(this.customerForm.address || '').trim();
                var openingBalance = Number(this.customerForm.opening_balance) || 0;

                if (cleanName.length < 2) {
                    this.customerFormError = 'اسم البقالة / العميل مطلوب ويجب ألا يقل عن حرفين.';
                    return;
                }
                if (!rawRegion) {
                    this.customerFormError = 'يرجى تحديد المنطقة.';
                    return;
                }
                if (cleanPhone !== '' && !/^\d{9}$/.test(cleanPhone)) {
                    this.customerFormError = 'رقم الهاتف يجب أن يتكون من 9 أرقام يمنية صحيحة.';
                    return;
                }
                if (!this.customerForm.id && openingBalance < 0) {
                    this.customerFormError = 'الرصيد الافتتاحي لا يمكن أن يكون سالباً.';
                    return;
                }

                var matchedRegion = (this.regions || []).find(function (r) {
                    return String(r.id) === rawRegion;
                });

                var queueCustomerOffline = function () {
                    var isEdit = Boolean(self.customerForm.id);
                    var clientUuid = window.JawasAdminApi.generateUuid();
                    var payload = {
                        name: cleanName,
                        phone: cleanPhone || null,
                        address: cleanAddress || null,
                        is_active: Boolean(self.customerForm.is_active)
                    };
                    if (rawRegion.indexOf('offline_') === 0) {
                        payload.region_client_uuid = rawRegion.slice('offline_'.length);
                    } else {
                        payload.region_id = Number(rawRegion);
                    }

                    if (!isEdit) {
                        payload.opening_balance = Math.round(openingBalance * 100) / 100;
                        self.customers.unshift({
                            id: 'offline_' + clientUuid,
                            client_uuid: clientUuid,
                            name: cleanName,
                            phone: cleanPhone ? ('967' + cleanPhone) : null,
                            phone_local: cleanPhone || null,
                            region_id: rawRegion,
                            region_name: matchedRegion ? matchedRegion.name : '',
                            address: cleanAddress || null,
                            current_balance: String(payload.opening_balance.toFixed(2)),
                            balance_status: payload.opening_balance > 0 ? 'debt' : 'settled',
                            is_active: Boolean(self.customerForm.is_active),
                            invoices_count: 0,
                            payments_count: 0,
                            pending_sync: true
                        });
                        window.JawasAdminOffline.enqueueOperation('customer.create', payload, 'إضافة بقالة: ' + cleanName, clientUuid);
                    } else {
                        var target = (self.customers || []).find(function (c) {
                            return String(c.id) === String(self.customerForm.id);
                        });
                        if (target) {
                            target.name = cleanName;
                            target.phone = cleanPhone ? ('967' + cleanPhone) : null;
                            target.phone_local = cleanPhone || null;
                            target.region_id = rawRegion;
                            target.region_name = matchedRegion ? matchedRegion.name : target.region_name;
                            target.address = cleanAddress || null;
                            target.is_active = Boolean(self.customerForm.is_active);
                            target.pending_sync = true;
                        }
                        if (String(self.customerForm.id).indexOf('offline_') === 0) {
                            payload.customer_client_uuid = String(self.customerForm.id).slice('offline_'.length);
                        } else {
                            payload.customer_id = Number(self.customerForm.id);
                        }
                        window.JawasAdminOffline.enqueueOperation('customer.update', payload, 'تعديل بقالة: ' + cleanName, clientUuid);
                    }

                    self.persistLocalSnapshot();
                    self.customerSubmitting = false;
                    self.customerModalOpen = false;
                    self.notify('تم حفظ البقالة أوفلاين وستُزامن عند عودة الاتصال.', 'warning');
                };

                this.customerFormError = '';
                this.customerSubmitting = true;

                if (!this.isOnline || rawRegion.indexOf('offline_') === 0 || (this.customerForm.id && String(this.customerForm.id).indexOf('offline_') === 0)) {
                    queueCustomerOffline();
                    return;
                }

                var promise = this.customerForm.id
                    ? window.JawasAdminApi.updateCustomer(this.customerForm.id, {
                        name: cleanName,
                        region_id: Number(rawRegion),
                        phone: cleanPhone || null,
                        address: cleanAddress || null,
                        is_active: Boolean(this.customerForm.is_active),
                        device_created_at: window.JawasAdminApi.nowAdenIso()
                    })
                    : window.JawasAdminApi.createCustomer({
                        client_uuid: window.JawasAdminApi.generateUuid(),
                        name: cleanName,
                        region_id: Number(rawRegion),
                        phone: cleanPhone || null,
                        address: cleanAddress || null,
                        opening_balance: Math.round(openingBalance * 100) / 100,
                        is_active: Boolean(this.customerForm.is_active),
                        device_created_at: window.JawasAdminApi.nowAdenIso()
                    });

                promise.then(function (res) {
                    self.customerSubmitting = false;
                    if (res.isNetworkError) {
                        queueCustomerOffline();
                        return;
                    }
                    if (!res.ok) {
                        self.customerFormError = res.message || 'تعذر حفظ بيانات البقالة.';
                        return;
                    }
                    if (res.data) {
                        var idx = self.customers.findIndex(function (c) {
                            return Number(c.id) === Number(res.data.id);
                        });
                        if (idx >= 0) {
                            self.customers.splice(idx, 1, res.data);
                        } else {
                            self.customers.unshift(res.data);
                        }
                        if (self.activeTab === 'customer-profile' && self.statementCustomer && Number(self.statementCustomer.id) === Number(res.data.id)) {
                            self.statementCustomer = Object.assign({}, self.statementCustomer, res.data);
                            self.loadCustomerStatement({ silent: true });
                        }
                        self.persistLocalSnapshot();
                    }
                    self.customerModalOpen = false;
                    self.notify(res.message || 'تم حفظ بيانات البقالة بنجاح ✓', 'success');
                    self.refreshBootstrap(false);
                });
            },

            submitToggleCustomer: function (cust) {
                var self = this;
                if (!cust) {
                    return;
                }
                var nextState = !Boolean(cust.is_active);
                var isDisabling = !nextState;
                var label = nextState ? 'تفعيل' : 'تعطيل';

                var queueToggleOffline = function () {
                    var clientUuid = window.JawasAdminApi.generateUuid();
                    cust.is_active = nextState;
                    cust.pending_sync = true;
                    var payload = {};
                    if (String(cust.id).indexOf('offline_') === 0) {
                        payload.customer_client_uuid = String(cust.id).slice('offline_'.length);
                    } else {
                        payload.customer_id = Number(cust.id);
                    }
                    window.JawasAdminOffline.enqueueOperation('customer.toggle', payload, label + ' بقالة: ' + cust.name, clientUuid);
                    self.persistLocalSnapshot();
                    self.notify('تم حفظ تغيير الحالة أوفلاين.', 'warning');
                };

                this.openConfirm({
                    title: isDisabling ? 'تعطيل حساب البقالة' : 'تفعيل حساب البقالة',
                    message: isDisabling
                        ? 'سيتم إيقاف التعاملات الجديدة مع هذه البقالة مع بقاء كامل كشف حسابها ومديونيتها محفوظة.'
                        : 'سيتم إعادة تفعيل هذه البقالة لتظهر في فواتير وسندات الموزعين.',
                    targetLabel: cust.name || '',
                    targetMeta: cust.region_name || '',
                    confirmText: isDisabling ? 'تأكيد التعطيل' : 'تأكيد التفعيل',
                    variant: isDisabling ? 'warning' : 'success',
                    onConfirm: function () {
                        if (!self.isOnline || String(cust.id).indexOf('offline_') === 0) {
                            queueToggleOffline();
                            return;
                        }
                        return window.JawasAdminApi.toggleCustomer(cust.id, { device_created_at: window.JawasAdminApi.nowAdenIso() }).then(function (res) {
                            if (res.isNetworkError) {
                                queueToggleOffline();
                                return;
                            }
                            if (!res.ok) {
                                self.notify(res.message || 'تعذر تغيير حالة البقالة.', 'error');
                                return;
                            }
                            if (res.data) {
                                cust.is_active = Boolean(res.data.is_active);
                                if (self.statementCustomer && Number(self.statementCustomer.id) === Number(cust.id)) {
                                    self.statementCustomer.is_active = Boolean(res.data.is_active);
                                }
                                self.persistLocalSnapshot();
                            }
                            self.notify(res.message || 'تم تحديث حالة البقالة ✓', 'success');
                        });
                    }
                });
            },

            /* ---------------- Open Multi-Currency Customer Account ---------------- */
            get availableCurrenciesToOpenForCustomer() {
                var cust = this.openAccountTarget;
                var existing = {};
                if (cust && Array.isArray(cust.accounts)) {
                    cust.accounts.forEach(function (a) {
                        existing[String(a.currency_code || '').toUpperCase()] = true;
                    });
                }
                return (this.activeCurrenciesList || []).filter(function (c) {
                    return !existing[String(c.code || '').toUpperCase()];
                });
            },

            openCustomerAccountModal: function (cust) {
                if (!cust || cust.pending_sync) {
                    this.notify('يرجى مزامنة البقالة أولاً قبل فتح دفتر عملة إضافية.', 'warning');
                    return;
                }
                this.openAccountTarget = cust;
                this.openAccountError = '';
                var available = this.availableCurrenciesToOpenForCustomer;
                var defaultCode = available.length > 0 ? String(available[0].code) : 'USD';
                this.openAccountForm = {
                    currency_code: defaultCode,
                    opening_balance: '0'
                };
                this.openAccountModalOpen = true;
            },

            submitOpenCustomerAccount: function () {
                var self = this;
                if (!this.isOnline) {
                    this.openAccountError = 'فتح دفتر عملة إضافية يتطلب اتصالاً مباشراً بالإنترنت.';
                    return;
                }
                if (!this.openAccountTarget) {
                    return;
                }
                var code = String(this.openAccountForm.currency_code || '').trim().toUpperCase();
                if (!code) {
                    this.openAccountError = 'يرجى اختيار العملة المطلوبة.';
                    return;
                }
                var opening = Number(this.openAccountForm.opening_balance);
                if (isNaN(opening) || opening < 0) {
                    this.openAccountError = 'الرصيد الافتتاحي يجب أن يكون صفراً أو أكبر.';
                    return;
                }

                this.openAccountError = '';
                this.openAccountSubmitting = true;

                window.JawasAdminApi.openCustomerAccount(this.openAccountTarget.id, {
                    currency_code: code,
                    opening_balance: Math.round(opening * 100) / 100
                }).then(function (res) {
                    self.openAccountSubmitting = false;
                    if (!res.ok) {
                        self.openAccountError = res.message || 'تعذر فتح حساب العملة.';
                        return;
                    }
                    self.openAccountModalOpen = false;
                    if (res.data && res.data.customer) {
                        var idx = self.customers.findIndex(function (c) {
                            return Number(c.id) === Number(res.data.customer.id);
                        });
                        if (idx >= 0) {
                            self.customers.splice(idx, 1, res.data.customer);
                        }
                        if (self.statementCustomer && Number(self.statementCustomer.id) === Number(res.data.customer.id)) {
                            self.statementCustomer = res.data.customer;
                            if (res.data.account) {
                                self.statementFilters.customer_account_id = String(res.data.account.id);
                                self.statementFilters.currency_code = String(res.data.account.currency_code);
                            }
                            self.loadCustomerStatement({ silent: true });
                        }
                        self.persistLocalSnapshot();
                    }
                    self.notify('تم فتح دفتر العملة (' + code + ') للبقالة بنجاح ✓', 'success');
                    self.refreshBootstrap(false);
                });
            },

            /* ---------------- Direct Office Payment (Multi-Currency) ---------------- */
            get officePaymentCustomerAccounts() {
                if (!this.officePaymentTarget || !Array.isArray(this.officePaymentTarget.accounts)) {
                    return [];
                }
                return this.officePaymentTarget.accounts;
            },

            get selectedOfficePaymentAccount() {
                var list = this.officePaymentCustomerAccounts;
                if (!list.length) {
                    return null;
                }
                var targetId = this.officePaymentForm.customer_account_id ? String(this.officePaymentForm.customer_account_id) : '';
                var targetCode = String(this.officePaymentForm.account_currency_code || '').toUpperCase();
                var found = list.find(function (a) {
                    return (targetId && String(a.id) === targetId)
                        || (!targetId && targetCode && String(a.currency_code || '').toUpperCase() === targetCode);
                });
                return found || list[0];
            },

            get officePaymentAccountCurrency() {
                var acc = this.selectedOfficePaymentAccount;
                if (acc && acc.currency_code) {
                    return String(acc.currency_code).toUpperCase();
                }
                return String(this.officePaymentForm.account_currency_code || this.officePaymentForm.currency_code || 'SAR').toUpperCase();
            },

            get officePaymentIsCrossCurrency() {
                return String(this.officePaymentForm.currency_code || '').toUpperCase() !== this.officePaymentAccountCurrency;
            },

            get officePaymentExactYerNeeded() {
                var acc = this.selectedOfficePaymentAccount;
                if (!acc || Number(acc.current_balance) <= 0.009) {
                    return 0;
                }
                var accCode = this.officePaymentAccountCurrency;
                if (accCode === 'YER') {
                    return Math.round(Number(acc.current_balance) * 100) / 100;
                }
                return this.fxConvert(Number(acc.current_balance), accCode, 'YER');
            },

            get officePaymentFullYerRoundedAmount() {
                return this.roundYerCashHalfDown(this.officePaymentExactYerNeeded);
            },

            get officePaymentCanFullSettleInYer() {
                var acc = this.selectedOfficePaymentAccount;
                return Boolean(
                    acc
                    && Number(acc.current_balance) > 0.009
                    && this.officePaymentAccountCurrency !== 'YER'
                    && String(this.officePaymentForm.currency_code || '').toUpperCase() === 'YER'
                );
            },

            get officePaymentAccountAmount() {
                var amt = Number(this.officePaymentForm.amount) || 0;
                if (amt <= 0) {
                    return 0;
                }
                var paidCode = String(this.officePaymentForm.currency_code || '').toUpperCase();
                var accCode = this.officePaymentAccountCurrency;
                if (this.officePaymentForm.is_full_settlement && this.officePaymentCanFullSettleInYer && Math.abs(amt - this.officePaymentFullYerRoundedAmount) <= 0.01) {
                    return Math.round(Number(this.selectedOfficePaymentAccount.current_balance) * 100) / 100;
                }
                return this.fxConvert(amt, paidCode, accCode);
            },

            get officePaymentReceiptPreview() {
                var amt = Number(this.officePaymentForm.amount) || 0;
                var paidCode = String(this.officePaymentForm.currency_code || '').toUpperCase();
                var accCode = this.officePaymentAccountCurrency;
                if (amt <= 0) {
                    return '';
                }
                return 'استلمت ' + this.formatMoney(amt) + ' ' + this.currencySymbol(paidCode)
                    + ' تعادل وتُقيّد بحساب ' + accCode + ': ' + this.formatMoney(this.officePaymentAccountAmount) + ' ' + this.currencySymbol(accCode);
            },

            selectOfficePaymentAccount: function (acc) {
                if (!acc) {
                    return;
                }
                this.officePaymentForm.customer_account_id = acc.id ? String(acc.id) : '';
                this.officePaymentForm.account_currency_code = String(acc.currency_code || 'SAR').toUpperCase();
                this.officePaymentForm.currency_code = String(acc.currency_code || 'SAR').toUpperCase();
                this.officePaymentForm.is_full_settlement = false;
            },

            onOfficePaidCurrencyChanged: function () {
                this.officePaymentForm.is_full_settlement = false;
            },

            fillFullOfficePayment: function () {
                var acc = this.selectedOfficePaymentAccount;
                if (!acc || Number(acc.current_balance) <= 0.009) {
                    return;
                }
                var accCode = this.officePaymentAccountCurrency;
                var paidCode = String(this.officePaymentForm.currency_code || accCode).toUpperCase();
                if (paidCode === 'YER' && accCode !== 'YER') {
                    this.officePaymentForm.amount = String(this.officePaymentFullYerRoundedAmount);
                    this.officePaymentForm.is_full_settlement = true;
                } else if (paidCode === accCode) {
                    this.officePaymentForm.amount = String(Math.round(Number(acc.current_balance) * 100) / 100);
                    this.officePaymentForm.is_full_settlement = true;
                } else {
                    this.officePaymentForm.amount = String(this.fxConvert(Number(acc.current_balance), accCode, paidCode));
                    this.officePaymentForm.is_full_settlement = false;
                }
            },

            openOfficePaymentModal: function (cust, preferredAccount) {
                if (!cust || cust.pending_sync) {
                    this.notify('يرجى مزامنة البقالة أولاً قبل تسجيل تسديد مباشر.', 'warning');
                    return;
                }
                this.officePaymentTarget = cust;
                this.officePaymentError = '';
                var accounts = Array.isArray(cust.accounts) ? cust.accounts : [];
                var initialAcc = preferredAccount || null;
                if (!initialAcc && accounts.length > 0) {
                    initialAcc = accounts.find(function (a) { return Number(a.current_balance) > 0.009; })
                        || accounts.find(function (a) { return String(a.currency_code).toUpperCase() === 'SAR'; })
                        || accounts[0];
                }
                var accCurr = initialAcc ? String(initialAcc.currency_code || 'SAR').toUpperCase() : 'SAR';
                var activeList = this.activeCurrenciesList;
                var defaultPaidCurr = activeList.some(function (c) { return String(c.code).toUpperCase() === accCurr; })
                    ? accCurr
                    : (activeList.length > 0 ? activeList[0].code : 'SAR');

                this.officePaymentForm = {
                    customer_account_id: initialAcc && initialAcc.id ? String(initialAcc.id) : '',
                    account_currency_code: accCurr,
                    amount: '',
                    currency_code: defaultPaidCurr,
                    is_full_settlement: false,
                    notes: ''
                };
                this.officePaymentModalOpen = true;
            },

            submitOfficePayment: function () {
                var self = this;
                if (!this.isOnline) {
                    this.officePaymentError = 'التسديد المباشر في الإدارة يتطلب اتصالاً مباشراً بالإنترنت.';
                    return;
                }
                if (!this.officePaymentTarget) {
                    return;
                }
                var amount = Number(this.officePaymentForm.amount) || 0;
                if (amount <= 0) {
                    this.officePaymentError = 'يرجى إدخال مبلغ سداد أكبر من صفر.';
                    return;
                }

                var paidCurr = String(this.officePaymentForm.currency_code || 'SAR').toUpperCase();
                var accCurr = this.officePaymentAccountCurrency;
                var sendFullSettle = Boolean(
                    this.officePaymentForm.is_full_settlement
                    && (
                        (paidCurr === 'YER' && accCurr !== 'YER' && Math.abs(amount - this.officePaymentFullYerRoundedAmount) <= 0.01)
                        || (paidCurr === accCurr && this.selectedOfficePaymentAccount && Math.abs(amount - Number(this.selectedOfficePaymentAccount.current_balance)) <= 0.01)
                    )
                );

                var payload = {
                    amount: amount,
                    paid_amount: amount,
                    currency_code: paidCurr,
                    paid_currency_code: paidCurr,
                    account_currency_code: accCurr,
                    is_full_settlement: sendFullSettle,
                    notes: this.officePaymentForm.notes || null
                };
                if (this.officePaymentForm.customer_account_id) {
                    payload.customer_account_id = Number(this.officePaymentForm.customer_account_id);
                }

                this.officePaymentError = '';
                this.officePaymentSubmitting = true;

                window.JawasAdminApi.recordOfficePayment(this.officePaymentTarget.id, payload).then(function (res) {
                    self.officePaymentSubmitting = false;
                    if (!res.ok) {
                        self.officePaymentError = res.message || 'تعذر اعتماد سند التسديد المباشر.';
                        return;
                    }
                    self.officePaymentModalOpen = false;
                    if (res.data && res.data.customer) {
                        var idx = self.customers.findIndex(function (c) {
                            return Number(c.id) === Number(res.data.customer.id);
                        });
                        if (idx >= 0) {
                            self.customers.splice(idx, 1, res.data.customer);
                        }
                        if (self.statementCustomer && Number(self.statementCustomer.id) === Number(res.data.customer.id)) {
                            self.statementCustomer = res.data.customer;
                        }
                    }
                    if (res.data && res.data.payment) {
                        self.recentPayments.unshift(res.data.payment);
                    }
                    self.persistLocalSnapshot();
                    self.notify('تم تسجيل سند التسديد المباشر بنجاح ✓', 'success');
                    self.refreshBootstrap(false);
                    if (self.activeTab === 'customer-profile' && self.statementCustomer) {
                        self.loadCustomerStatement({ silent: true });
                    }
                    if (res.data && res.data.payment) {
                        self.openArchivePaymentModal(res.data.payment);
                    }
                });
            },

            openCustomerStatementById: function (customerId) {
                var found = (this.customers || []).find(function (c) {
                    return Number(c.id) === Number(customerId);
                });
                if (!found) {
                    found = {
                        id: Number(customerId),
                        name: 'كشف حساب البقالة #' + customerId,
                        region_name: '',
                        current_balance: 0
                    };
                }
                this.openCustomerStatementModal(found);
            },

            get statementVisibleAccountTabs() {
                if (this.statementData && Array.isArray(this.statementData.accounts) && this.statementData.accounts.length > 0) {
                    return this.statementData.accounts;
                }
                if (this.statementCustomer && Array.isArray(this.statementCustomer.accounts) && this.statementCustomer.accounts.length > 0) {
                    return this.statementCustomer.accounts;
                }
                return [];
            },

            selectStatementAccount: function (acc) {
                if (!acc) {
                    return;
                }
                this.statementFilters.customer_account_id = acc.id ? String(acc.id) : '';
                this.statementFilters.currency_code = String(acc.currency_code || 'SAR').toUpperCase();
                this.loadCustomerStatement();
            },

            openCustomerStatementModal: function (cust) {
                if (!cust) {
                    return;
                }
                if (this.activeTab !== 'customer-profile') {
                    this.customerReturnTab = this.activeTab || 'customers';
                }
                this.statementCustomer = cust;
                this.statementData = null;
                var accounts = Array.isArray(cust.accounts) ? cust.accounts : [];
                var initialAcc = accounts.find(function (a) { return String(a.currency_code || '').toUpperCase() === 'SAR'; })
                    || accounts.find(function (a) { return Number(a.current_balance) > 0.009; })
                    || accounts[0]
                    || null;
                this.statementFilters = {
                    customer_account_id: initialAcc && initialAcc.id ? String(initialAcc.id) : '',
                    currency_code: initialAcc && initialAcc.currency_code ? String(initialAcc.currency_code).toUpperCase() : '',
                    type: '',
                    from_date: '',
                    to_date: ''
                };
                this.statementOfflineMode = false;
                this.customerProfileTab = 'ledger';
                this.activeTab = 'customer-profile';
                this.sidebarOpen = false;
                this.loadCustomerStatement();
                try {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } catch (err) {}
            },

            backFromCustomerProfile: function () {
                var target = this.customerReturnTab && this.customerReturnTab !== 'customer-profile'
                    ? this.customerReturnTab
                    : 'customers';
                this.selectTab(target);
            },

            resetCustomerStatementFilters: function () {
                this.statementFilters.type = '';
                this.statementFilters.from_date = '';
                this.statementFilters.to_date = '';
                this.loadCustomerStatement();
            },

            loadCustomerStatement: function (options) {
                var self = this;
                var isSilent = Boolean(options && options.silent);
                if (!this.statementCustomer) {
                    return Promise.resolve();
                }
                if (!this.isOnline) {
                    this.statementOfflineMode = true;
                    this.statementData = this.buildOfflineCustomerStatement(this.statementCustomer);
                    return Promise.resolve();
                }

                if (!isSilent || !this.statementData) {
                    this.statementLoading = true;
                }
                this.statementOfflineMode = false;

                return window.JawasAdminApi.fetchCustomerStatement(this.statementCustomer.id, {
                    customer_account_id: this.statementFilters.customer_account_id || '',
                    currency_code: this.statementFilters.currency_code || '',
                    type: this.statementFilters.type || '',
                    from_date: this.statementFilters.from_date || '',
                    to_date: this.statementFilters.to_date || ''
                }).then(function (res) {
                    self.statementLoading = false;
                    if (res.isNetworkError || !res.ok || !res.data) {
                        if (!isSilent || !self.statementData) {
                            self.statementOfflineMode = true;
                            self.statementData = self.buildOfflineCustomerStatement(self.statementCustomer);
                        }
                        return;
                    }
                    self.statementData = res.data;
                    if (res.data.selected_account) {
                        self.statementFilters.customer_account_id = String(res.data.selected_account.id || '');
                        self.statementFilters.currency_code = String(res.data.selected_account.currency_code || '');
                    }
                    if (res.data.customer) {
                        self.statementCustomer = Object.assign({}, self.statementCustomer, res.data.customer);
                    }
                }).catch(function () {
                    self.statementLoading = false;
                });
            },

            buildOfflineCustomerStatement: function (cust) {
                var cid = Number(cust.id);
                var accounts = Array.isArray(cust.accounts) ? cust.accounts : [];
                var targetAccId = this.statementFilters.customer_account_id ? String(this.statementFilters.customer_account_id) : '';
                var targetCurr = String(this.statementFilters.currency_code || '').toUpperCase();
                var selectedAcc = accounts.find(function (a) {
                    return (targetAccId && String(a.id) === targetAccId)
                        || (targetCurr && String(a.currency_code || '').toUpperCase() === targetCurr);
                }) || accounts[0] || null;
                var activeCurrency = selectedAcc ? String(selectedAcc.currency_code || 'SAR').toUpperCase() : (targetCurr || 'SAR');
                var activeBalance = selectedAcc ? Number(selectedAcc.current_balance || 0) : Number(cust.current_balance || 0);

                var items = [];
                var custInvoices = [];
                var custPayments = [];
                var typeFilter = this.statementFilters.type;
                var totalDebit = 0;
                var totalCredit = 0;

                (this.recentInvoices || []).forEach(function (inv) {
                    if (Number(inv.customer_id) !== cid) {
                        return;
                    }
                    var invCurr = String(inv.account_currency_code || inv.currency_code || 'SAR').toUpperCase();
                    if (selectedAcc && invCurr !== activeCurrency) {
                        return;
                    }
                    custInvoices.push(inv);
                    var amtOrig = Number(inv.grand_total_original != null ? inv.grand_total_original : inv.total_amount) || 0;
                    totalDebit += amtOrig;
                    if (typeFilter === '' || typeFilter === 'invoice') {
                        items.push({
                            id: 'inv-' + inv.id,
                            entry_type: 'invoice',
                            type: 'invoice',
                            type_label: 'فاتورة مبيعات',
                            reference_id: inv.id,
                            reference_number: inv.invoice_number,
                            debit: amtOrig.toFixed(2),
                            credit: '0.00',
                            balance_after: activeBalance.toFixed(2),
                            currency_code: invCurr,
                            amount_original: amtOrig.toFixed(2),
                            description: 'فاتورة مبيعات رقم ' + (inv.invoice_number || '') + ' — ' + (inv.distributor_name || ''),
                            actor_name: inv.distributor_name || '',
                            note: inv.notes || '',
                            created_at: inv.issued_at,
                            invoice: inv
                        });
                    }
                });

                (this.recentPayments || []).forEach(function (pay) {
                    if (Number(pay.customer_id) !== cid) {
                        return;
                    }
                    var payAccCurr = String(pay.account_currency_code || pay.currency_code || 'YER').toUpperCase();
                    if (selectedAcc && payAccCurr !== activeCurrency) {
                        return;
                    }
                    custPayments.push(pay);
                    var amtAcc = Number(pay.account_amount != null ? pay.account_amount : pay.amount_yer) || 0;
                    totalCredit += amtAcc;
                    if (typeFilter === '' || typeFilter === 'payment') {
                        items.push({
                            id: 'pay-' + pay.id,
                            entry_type: 'payment',
                            type: 'payment',
                            type_label: 'سند قبض',
                            reference_id: pay.id,
                            reference_number: pay.receipt_number,
                            debit: '0.00',
                            credit: amtAcc.toFixed(2),
                            balance_after: activeBalance.toFixed(2),
                            currency_code: String(pay.paid_currency_code || pay.currency_code || activeCurrency).toUpperCase(),
                            account_currency_code: payAccCurr,
                            amount_original: String(pay.paid_amount != null ? pay.paid_amount : (pay.amount || 0)),
                            receipt_summary: pay.receipt_summary || null,
                            description: pay.receipt_summary || ('سند قبض رقم ' + (pay.receipt_number || '')),
                            actor_name: pay.collected_by_name || pay.distributor_name || '',
                            note: pay.notes || '',
                            created_at: pay.paid_at,
                            payment: pay
                        });
                    }
                });

                items.sort(function (a, b) {
                    return new Date(b.created_at || 0).getTime() - new Date(a.created_at || 0).getTime();
                });

                return {
                    customer: cust,
                    accounts: accounts,
                    selected_account: selectedAcc,
                    summary: {
                        currency_code: activeCurrency,
                        opening_balance: selectedAcc ? Number(selectedAcc.opening_balance || 0) : 0,
                        closing_balance: activeBalance,
                        total_debit: totalDebit.toFixed(2),
                        total_credit: totalCredit.toFixed(2),
                        current_balance: activeBalance.toFixed(2),
                        entries_count: items.length,
                        invoices_count: custInvoices.length,
                        payments_count: custPayments.length,
                        returns_count: 0,
                        credit_returns_by_currency: {},
                        cash_returns_by_currency: {},
                        total_returns_by_currency: {}
                    },
                    ledger: items,
                    entries: items,
                    invoices: custInvoices,
                    payments: custPayments,
                    sales_returns: [],
                    credit_returns_by_currency: {},
                    cash_returns_by_currency: {},
                    total_returns_by_currency: {}
                };
            },

            openLedgerEntryReceiptModal: function (entry) {
                if (!entry) {
                    return;
                }
                if (entry.entry_type === 'invoice' && entry.reference_id) {
                    if (this.isOnline) {
                        this.openArchiveInvoiceModal({ id: entry.reference_id, invoice_number: entry.reference_number });
                        return;
                    }
                    if (entry.invoice) {
                        this.openArchiveInvoiceModal(entry.invoice);
                    }
                } else if (entry.entry_type === 'payment' && entry.reference_id) {
                    if (this.isOnline) {
                        this.openArchivePaymentModal({ id: entry.reference_id, receipt_number: entry.reference_number });
                        return;
                    }
                    if (entry.payment) {
                        this.openArchivePaymentModal(entry.payment);
                    }
                }
            },

            /* ---------------- Batch 3: Invoices & Payments Archive ---------------- */
            openTransactionsTab: function () {
                return this.selectTab('transactions');
            },

            switchTransactionSubTab: function (subTab) {
                this.txSubTab = subTab;
                this.applyTransactionFilters(1, { silent: false });
                this.refreshOnNavigation('transactions', { source: 'subtab' });
            },

            resetTransactionFilters: function () {
                this.txFilters = {
                    search: '',
                    distributor_id: '',
                    region_id: '',
                    payment_type: '',
                    currency_code: '',
                    reprinted_only: false,
                    date_from: '',
                    date_to: ''
                };
                this.applyTransactionFilters(1);
            },

            applyTransactionFilters: function (page, options) {
                var self = this;
                var isSilent = Boolean(options && options.silent);
                var targetPage = page || 1;
                if (!this.isOnline) {
                    this.txArchiveInvoices = null;
                    this.txArchivePayments = null;
                    this.txPagination = { current_page: 1, per_page: 40, total: 0, last_page: 1 };
                    return Promise.resolve();
                }

                var hasCachedRows = this.txSubTab === 'invoices'
                    ? (this.displayedInvoices && this.displayedInvoices.length > 0)
                    : (this.displayedPayments && this.displayedPayments.length > 0);
                if (!isSilent && !hasCachedRows) {
                    this.txLoading = true;
                }

                var params = Object.assign({}, this.txFilters, { page: targetPage, per_page: 40 });
                if (this.txSubTab === 'invoices') {
                    return window.JawasAdminApi.fetchInvoices(params).then(function (res) {
                        self.txLoading = false;
                        if (res.ok && res.data) {
                            self.txArchiveInvoices = res.data;
                            self.txPagination = res.data.pagination || { current_page: 1, per_page: 40, total: 0, last_page: 1 };
                        }
                    }).catch(function () {
                        self.txLoading = false;
                    });
                }
                return window.JawasAdminApi.fetchPayments(params).then(function (res) {
                    self.txLoading = false;
                    if (res.ok && res.data) {
                        self.txArchivePayments = res.data;
                        self.txPagination = res.data.pagination || { current_page: 1, per_page: 40, total: 0, last_page: 1 };
                    }
                }).catch(function () {
                    self.txLoading = false;
                });
            },

            get filteredOfflineInvoices() {
                var q = window.JawasAdminApi.normalizeArabicText(this.txFilters.search || '');
                var distId = String(this.txFilters.distributor_id || '');
                var regId = String(this.txFilters.region_id || '');
                var payType = String(this.txFilters.payment_type || '');
                var curr = String(this.txFilters.currency_code || '');
                var repOnly = Boolean(this.txFilters.reprinted_only);
                var dateFrom = String(this.txFilters.date_from || '');
                var dateTo = String(this.txFilters.date_to || '');

                return (this.recentInvoices || []).filter(function (inv) {
                    if (distId !== '' && distId !== 'office' && String(inv.distributor_id) !== distId) {
                        return false;
                    }
                    if (regId !== '' && String(inv.region_id || '') !== regId) {
                        return false;
                    }
                    if (payType !== '' && String(inv.payment_type) !== payType) {
                        return false;
                    }
                    if (curr !== '' && String(inv.currency_code || 'YER') !== curr) {
                        return false;
                    }
                    if (repOnly && Number(inv.print_count || 0) <= 1) {
                        return false;
                    }
                    var dayStr = String(inv.issued_at || '').slice(0, 10);
                    if (dateFrom !== '' && dayStr && dayStr < dateFrom) {
                        return false;
                    }
                    if (dateTo !== '' && dayStr && dayStr > dateTo) {
                        return false;
                    }
                    if (q !== '') {
                        var hay = window.JawasAdminApi.normalizeArabicText(
                            (inv.invoice_number || '') + ' ' + (inv.customer_name || '') + ' ' + (inv.distributor_name || '')
                        );
                        if (hay.indexOf(q) === -1) {
                            return false;
                        }
                    }
                    return true;
                });
            },

            get filteredOfflinePayments() {
                var q = window.JawasAdminApi.normalizeArabicText(this.txFilters.search || '');
                var distId = String(this.txFilters.distributor_id || '');
                var regId = String(this.txFilters.region_id || '');
                var curr = String(this.txFilters.currency_code || '');
                var repOnly = Boolean(this.txFilters.reprinted_only);
                var dateFrom = String(this.txFilters.date_from || '');
                var dateTo = String(this.txFilters.date_to || '');

                return (this.recentPayments || []).filter(function (pay) {
                    if (distId === 'office' && !pay.is_office_payment) {
                        return false;
                    }
                    if (distId !== '' && distId !== 'office' && String(pay.distributor_id || '') !== distId) {
                        return false;
                    }
                    if (regId !== '' && String(pay.region_id || '') !== regId) {
                        return false;
                    }
                    if (curr !== '' && String(pay.currency_code || 'YER') !== curr) {
                        return false;
                    }
                    if (repOnly && Number(pay.print_count || 0) <= 1) {
                        return false;
                    }
                    var dayStr = String(pay.paid_at || '').slice(0, 10);
                    if (dateFrom !== '' && dayStr && dayStr < dateFrom) {
                        return false;
                    }
                    if (dateTo !== '' && dayStr && dayStr > dateTo) {
                        return false;
                    }
                    if (q !== '') {
                        var hay = window.JawasAdminApi.normalizeArabicText(
                            (pay.receipt_number || '') + ' ' + (pay.customer_name || '') + ' ' + (pay.distributor_name || '')
                        );
                        if (hay.indexOf(q) === -1) {
                            return false;
                        }
                    }
                    return true;
                });
            },

            get displayedInvoices() {
                if (this.isOnline && this.txArchiveInvoices && Array.isArray(this.txArchiveInvoices.items)) {
                    return this.txArchiveInvoices.items;
                }
                return this.filteredOfflineInvoices;
            },

            get displayedInvoiceSummary() {
                if (this.isOnline && this.txArchiveInvoices && this.txArchiveInvoices.summary) {
                    return this.txArchiveInvoices.summary;
                }
                var list = this.filteredOfflineInvoices;
                var sales = 0;
                var paid = 0;
                var credit = 0;
                var salesByCurr = {};
                var paidByCurr = {};
                var creditByCurr = {};
                for (var i = 0; i < list.length; i++) {
                    var inv = list[i];
                    var code = String(inv.currency_code || 'SAR').toUpperCase();
                    var origTotal = inv.grand_total_original !== undefined && inv.grand_total_original !== null
                        ? Number(inv.grand_total_original)
                        : Number(inv.total_amount || 0);
                    var origPaid = inv.paid_amount_original !== undefined && inv.paid_amount_original !== null
                        ? Number(inv.paid_amount_original)
                        : Number(inv.paid_amount || 0);
                    var origRem = inv.remaining_amount_original !== undefined && inv.remaining_amount_original !== null
                        ? Number(inv.remaining_amount_original)
                        : Number(inv.remaining_amount || 0);
                    sales += Number(inv.total_amount) || 0;
                    paid += Number(inv.paid_amount) || 0;
                    credit += Number(inv.remaining_amount) || 0;
                    if (origTotal > 0.009) {
                        salesByCurr[code] = Math.round(((salesByCurr[code] || 0) + origTotal) * 100) / 100;
                    }
                    if (origPaid > 0.009) {
                        paidByCurr[code] = Math.round(((paidByCurr[code] || 0) + origPaid) * 100) / 100;
                    }
                    if (origRem > 0.009) {
                        creditByCurr[code] = Math.round(((creditByCurr[code] || 0) + origRem) * 100) / 100;
                    }
                }
                return {
                    count: list.length,
                    total_sales_yer: Math.round(sales * 100) / 100,
                    total_paid_yer: Math.round(paid * 100) / 100,
                    total_credit_yer: Math.round(credit * 100) / 100,
                    sales_by_currency: salesByCurr,
                    paid_by_currency: paidByCurr,
                    credit_by_currency: creditByCurr
                };
            },

            get displayedPayments() {
                if (this.isOnline && this.txArchivePayments && Array.isArray(this.txArchivePayments.items)) {
                    return this.txArchivePayments.items;
                }
                return this.filteredOfflinePayments;
            },

            get displayedPaymentSummary() {
                if (this.isOnline && this.txArchivePayments && this.txArchivePayments.summary) {
                    return this.txArchivePayments.summary;
                }
                var list = this.filteredOfflinePayments;
                var totalYer = 0;
                var currMap = {};
                for (var i = 0; i < list.length; i++) {
                    var amtYer = Number(list[i].amount_yer) || 0;
                    var code = String(list[i].paid_currency_code || list[i].currency_code || 'SAR').toUpperCase();
                    var orig = list[i].paid_amount !== undefined && list[i].paid_amount !== null
                        ? Number(list[i].paid_amount)
                        : (list[i].amount_original !== undefined && list[i].amount_original !== null
                            ? Number(list[i].amount_original)
                            : Number(list[i].amount || 0));
                    totalYer += amtYer;
                    if (!currMap[code]) {
                        currMap[code] = { currency_code: code, total_original: 0, total_yer: 0, count: 0 };
                    }
                    currMap[code].total_original = Math.round((currMap[code].total_original + orig) * 100) / 100;
                    currMap[code].total_yer = Math.round((currMap[code].total_yer + amtYer) * 100) / 100;
                    currMap[code].count++;
                }
                return {
                    count: list.length,
                    total_amount_yer: Math.round(totalYer * 100) / 100,
                    by_currency: Object.keys(currMap).filter(function (k) { return currMap[k].total_original > 0.009; }).map(function (k) { return currMap[k]; })
                };
            },

            openArchiveInvoiceModal: function (inv) {
                var self = this;
                this.archiveDetailType = 'invoice';
                this.archiveDetailItem = inv;
                this.archiveDetailLoading = false;
                this.archiveDetailModalOpen = true;

                if (this.isOnline && inv && inv.id && (!Array.isArray(inv.items) || inv.items.length === 0)) {
                    this.archiveDetailLoading = true;
                    window.JawasAdminApi.fetchInvoiceDetail(inv.id).then(function (res) {
                        self.archiveDetailLoading = false;
                        if (res.ok && res.data) {
                            self.archiveDetailItem = res.data;
                        }
                    });
                }
            },

            openArchivePaymentModal: function (pay) {
                var self = this;
                this.archiveDetailType = 'payment';
                this.archiveDetailItem = pay;
                this.archiveDetailLoading = false;
                this.archiveDetailModalOpen = true;

                if (this.isOnline && pay && pay.id && !pay.amount_yer) {
                    this.archiveDetailLoading = true;
                    window.JawasAdminApi.fetchPaymentDetail(pay.id).then(function (res) {
                        self.archiveDetailLoading = false;
                        if (res.ok && res.data) {
                            self.archiveDetailItem = res.data;
                        }
                    });
                }
            },

            /* ---------------- Batch 3: Audit Logs Center ---------------- */
            openAuditLogsTab: function () {
                return this.selectTab('auditLogs');
            },

            loadAuditLogsFromServer: function (page, options) {
                var self = this;
                var isSilent = Boolean(options && options.silent);
                if (!this.isOnline) {
                    this.auditArchiveItems = null;
                    this.auditPagination = { current_page: 1, per_page: 50, total: 0, last_page: 1 };
                    return Promise.resolve();
                }
                var hasCachedRows = this.displayedAuditLogs && this.displayedAuditLogs.length > 0;
                if (!isSilent && !hasCachedRows) {
                    this.auditLoading = true;
                }
                return window.JawasAdminApi.fetchAuditLogs({
                    search: this.auditFilters.search || '',
                    action: this.auditFilters.action || '',
                    severity: this.auditFilters.severity || '',
                    user_id: this.auditFilters.user_id || '',
                    date_from: this.auditFilters.date_from || '',
                    date_to: this.auditFilters.date_to || '',
                    page: page || 1,
                    per_page: 50
                }).then(function (res) {
                    self.auditLoading = false;
                    if (res.ok && res.data) {
                        self.auditArchiveItems = res.data.items || [];
                        if (Array.isArray(res.data.action_types)) {
                            self.auditActionTypes = res.data.action_types;
                        }
                        self.auditPagination = res.data.pagination || { current_page: 1, per_page: 50, total: 0, last_page: 1 };
                    }
                }).catch(function () {
                    self.auditLoading = false;
                });
            },

            get availableAuditActions() {
                if (Array.isArray(this.auditActionTypes) && this.auditActionTypes.length > 0) {
                    return this.auditActionTypes;
                }
                var map = {};
                (this.auditLogs || []).forEach(function (l) {
                    if (l.action && !map[l.action]) {
                        map[l.action] = { value: l.action, label: l.action_label || l.action };
                    }
                });
                return Object.keys(map).map(function (k) { return map[k]; });
            },

            get displayedAuditLogs() {
                if (this.isOnline && Array.isArray(this.auditArchiveItems)) {
                    return this.auditArchiveItems;
                }
                var q = window.JawasAdminApi.normalizeArabicText(this.auditFilters.search || '');
                var act = String(this.auditFilters.action || '');
                var sev = String(this.auditFilters.severity || '');
                var dateFrom = String(this.auditFilters.date_from || '');
                var dateTo = String(this.auditFilters.date_to || '');

                return (this.auditLogs || []).filter(function (log) {
                    if (act !== '' && String(log.action) !== act) {
                        return false;
                    }
                    var logSev = log.severity || (log.is_red_flag ? 'danger' : 'normal');
                    if (sev !== '' && logSev !== sev) {
                        return false;
                    }
                    var dayStr = String(log.created_at || '').slice(0, 10);
                    if (dateFrom !== '' && dayStr && dayStr < dateFrom) {
                        return false;
                    }
                    if (dateTo !== '' && dayStr && dayStr > dateTo) {
                        return false;
                    }
                    if (q !== '') {
                        var hay = window.JawasAdminApi.normalizeArabicText(
                            (log.action_label || '') + ' ' + (log.summary || '') + ' ' + (log.actor_name || '') + ' ' + (log.entity_type || '')
                        );
                        if (hay.indexOf(q) === -1) {
                            return false;
                        }
                    }
                    return true;
                });
            },

            /* ---------------- Batch 3: UTF-8 BOM CSV Exports & Official Print ---------------- */
            exportCustomersCsv: function () {
                var self = this;
                var rows = (this.filteredCustomers || []).map(function (c) {
                    return [
                        c.id,
                        c.name || '',
                        c.region_name || '',
                        c.phone_local || c.phone || '',
                        c.address || '',
                        self.formatBalanceLabel(c.current_balance),
                        Number(c.invoices_count || 0),
                        Number(c.payments_count || 0),
                        c.is_active ? 'مفعلة' : 'معطلة'
                    ];
                });
                window.JawasAdminApi.exportCsv(
                    'jawas-customers.csv',
                    ['المعرف', 'اسم البقالة', 'المنطقة', 'الهاتف', 'العنوان', 'الرصيد', 'الفواتير', 'السندات', 'الحالة'],
                    rows
                );
            },

            exportCustomerStatementCsv: function () {
                var self = this;
                if (!this.statementCustomer || !this.statementData) {
                    return;
                }
                var currCode = (this.statementData.summary && this.statementData.summary.currency_code)
                    ? String(this.statementData.summary.currency_code).toUpperCase()
                    : 'YER';
                var sym = this.currencySymbol(currCode);
                var rows = (this.statementData.entries || []).map(function (e) {
                    return [
                        self.formatDateTime(e.device_created_at || e.created_at),
                        e.type_label || '',
                        e.reference_number || '',
                        Number(e.debit || 0),
                        Number(e.credit || 0),
                        self.formatBalanceLabel(e.balance_after, e.account_currency_code || e.currency_code || currCode),
                        e.receipt_summary || e.note || ''
                    ];
                });
                window.JawasAdminApi.exportCsv(
                    'jawas-statement-' + this.statementCustomer.id + '-' + currCode + '.csv',
                    ['التاريخ', 'النوع', 'المرجع', 'عليه (' + sym + ')', 'له (' + sym + ')', 'الرصيد بعد الحركة', 'ملاحظات'],
                    rows
                );
            },

            exportTransactionsCsv: function () {
                var self = this;
                if (this.txSubTab === 'invoices') {
                    var invRows = (this.displayedInvoices || []).map(function (inv) {
                        return [
                            inv.invoice_number,
                            inv.customer_name || '',
                            inv.region_name || '',
                            inv.distributor_name || '',
                            inv.payment_type === 'cash' ? 'نقدي' : (inv.payment_type === 'partial' ? 'دفع جزئي' : 'آجل'),
                            inv.account_currency_code || inv.currency_code || 'SAR',
                            Number(inv.grand_total_original != null ? inv.grand_total_original : (inv.total_amount || 0)),
                            Number(inv.paid_amount_original != null ? inv.paid_amount_original : (inv.paid_amount || 0)),
                            Number(inv.remaining_amount_original != null ? inv.remaining_amount_original : Math.max(0, (Number(inv.grand_total_original || 0) - Number(inv.paid_amount_original || 0)))),
                            Number(inv.print_count || 0),
                            self.formatDateTime(inv.issued_at)
                        ];
                    });
                    window.JawasAdminApi.exportCsv(
                        'jawas-invoices.csv',
                        ['رقم الفاتورة', 'البقالة', 'المنطقة', 'الموزع', 'طريقة الدفع', 'العملة', 'الإجمالي', 'المدفوع', 'المتبقي', 'عدد الطباعات', 'التاريخ'],
                        invRows
                    );
                } else {
                    var payRows = (this.displayedPayments || []).map(function (pay) {
                        return [
                            pay.receipt_number,
                            pay.customer_name || '',
                            pay.region_name || '',
                            pay.distributor_name || '',
                            pay.paid_currency_code || pay.currency_code || 'YER',
                            Number(pay.paid_amount != null ? pay.paid_amount : (pay.amount || 0)),
                            self.formatExchangeRate(pay.exchange_rate || 1),
                            (pay.account_currency_code || pay.currency_code || 'YER'),
                            Number(pay.account_amount != null ? pay.account_amount : (pay.amount_yer || 0)),
                            pay.receipt_summary || pay.notes || '',
                            self.formatDateTime(pay.paid_at)
                        ];
                    });
                    window.JawasAdminApi.exportCsv(
                        'jawas-payments.csv',
                        ['رقم السند', 'البقالة', 'المنطقة', 'جهة التحصيل', 'العملة المستلمة', 'المبلغ المستلم', 'سعر الصرف', 'عملة الحساب', 'المقيّد بالحساب', 'ملاحظات', 'التاريخ'],
                        payRows
                    );
                }
            },

            exportAuditLogsCsv: function () {
                var self = this;
                var rows = (this.displayedAuditLogs || []).map(function (log) {
                    return [
                        log.id,
                        log.severity_label || (log.is_red_flag ? 'حرج' : 'عادي'),
                        log.action_label || log.action || '',
                        log.summary || '',
                        log.actor_name || 'النظام',
                        (log.entity_type || '') + (log.entity_id ? ' #' + log.entity_id : ''),
                        self.formatDateTime(log.created_at)
                    ];
                });
                window.JawasAdminApi.exportCsv(
                    'jawas-audit-logs.csv',
                    ['المعرف', 'الدرجة', 'الحدث', 'التفاصيل', 'المنفذ', 'الكيان', 'التاريخ'],
                    rows
                );
            },

            isCartonOnlyItem: function (item) {
                if (!item) {
                    return false;
                }
                if (item.is_carton_only !== undefined && item.is_carton_only !== null) {
                    if (Boolean(item.is_carton_only)) {
                        return true;
                    }
                }
                if (item.units_per_carton !== undefined && item.units_per_carton !== null) {
                    if (Number(item.units_per_carton) === 1) {
                        return true;
                    }
                }
                if (item.product_id && Array.isArray(this.products)) {
                    var prod = this.products.find(function (p) {
                        return Number(p.id) === Number(item.product_id);
                    });
                    if (prod) {
                        return Boolean(prod.is_carton_only) || Number(prod.units_per_carton) === 1;
                    }
                }
                return false;
            },

            formatSmallUnitsCell: function (item) {
                if (!item) {
                    return '—';
                }
                var s = Number(item.small_units_qty) || 0;
                if (s === 0) {
                    return '—';
                }
                return s + ' ' + (item.small_unit_name || 'باكت');
            },

            formatVanStockQty: function (item) {
                if (!item) {
                    return '0';
                }
                var upc = Math.max(1, Number(item.units_per_carton) || 1);
                var base = item.quantity_base_units != null
                    ? Math.max(0, Number(item.quantity_base_units) || 0)
                    : (item.total_small_units != null ? Math.max(0, Number(item.total_small_units) || 0) : null);
                var c = base !== null ? Math.floor(base / upc) : (Number(item.cartons_qty) || 0);
                var s = base !== null ? (base % upc) : (Number(item.small_units_qty) || 0);
                var largeName = item.major_unit_name || item.large_unit_name || 'كرتون';
                var smallName = item.small_unit_name || 'باكت';
                var parts = [];
                if (c > 0) {
                    parts.push(c + ' ' + largeName);
                }
                if (s > 0) {
                    parts.push(s + ' ' + smallName);
                }
                if (parts.length > 0) {
                    return parts.join(' + ');
                }
                return '0 ' + largeName;
            },

            formatRemainingStockAction: function (cycleOrDetail) {
                if (!cycleOrDetail) {
                    return '—';
                }
                var cycle = cycleOrDetail.cycle ? cycleOrDetail.cycle : cycleOrDetail;
                var status = cycle.status || 'closed';
                var action = cycleOrDetail.remaining_stock_action || cycle.remaining_stock_action || 'none';
                var toId = cycleOrDetail.carried_over_to_cycle_id || cycle.carried_over_to_cycle_id || null;
                var itemsCount = Array.isArray(cycleOrDetail.van_stocks)
                    ? cycleOrDetail.van_stocks.length
                    : (Array.isArray(cycleOrDetail.remaining_stock_snapshot) ? cycleOrDetail.remaining_stock_snapshot.length : 0);
                var recVal = (cycleOrDetail.inventory_reconciliation && cycleOrDetail.inventory_reconciliation.remaining_van_stock_value_yer != null)
                    ? Number(cycleOrDetail.inventory_reconciliation.remaining_van_stock_value_yer)
                    : Number(cycleOrDetail.remaining_stock_value_yer || cycle.remaining_stock_value_yer || 0);

                if (status === 'open') {
                    if (itemsCount > 0 || recVal > 0.009) {
                        return 'في السيارة (الدورة مفتوحة)';
                    }
                    return 'لا يوجد مخزون متبقٍ (الدورة مفتوحة)';
                }
                if (action === 'return_to_warehouse') {
                    return 'مرتجع للمستودع';
                }
                if (action === 'carry_over') {
                    return toId ? ('مُرحّل إلى الدورة #' + toId) : 'مرحّل للدورة القادمة';
                }
                return 'مصفّر بالكامل';
            },

            remainingStockBadgeClass: function (cycleOrDetail) {
                if (!cycleOrDetail) {
                    return 'bg-slate-100 dark:bg-[#313D4A] text-[#64748B] dark:text-slate-300';
                }
                var cycle = cycleOrDetail.cycle ? cycleOrDetail.cycle : cycleOrDetail;
                if ((cycle.status || 'closed') === 'open') {
                    return 'bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300';
                }
                var action = cycleOrDetail.remaining_stock_action || cycle.remaining_stock_action || 'none';
                if (action === 'carry_over') {
                    return 'bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-300';
                }
                if (action === 'return_to_warehouse') {
                    return 'bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300';
                }
                return 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]';
            },

            printCycleBadgeTitle: function (detail) {
                if (!detail) {
                    return 'كشف تصفية دورة ومرتجع بضاعة';
                }
                var cycle = detail.cycle ? detail.cycle : detail;
                if ((cycle.status || 'closed') === 'open') {
                    return 'كشف جرد ومراجعة دورة مفتوحة';
                }
                var action = detail.remaining_stock_action || cycle.remaining_stock_action || 'none';
                if (action === 'carry_over') {
                    return 'كشف تصفية دورة وترحيل مخزون';
                }
                return 'كشف تصفية دورة ومرتجع بضاعة';
            },

            formatCycleStockActionLabel: function (detail) {
                return this.formatRemainingStockAction(detail);
            },

            openDistributorProfile: function (dist) {
                var self = this;
                if (!dist) {
                    return;
                }
                this.distributorProfileTarget = dist;
                this.distributorProfileTab = 'stocks';
                this.distributorProfileOfflineMode = false;
                this.distributorProfileData = this.buildOfflineDistributorProfile(dist);
                this.activeTab = 'distributor-profile';
                this.sidebarOpen = false;
                this.lastAutoRefreshedTab = 'distributor-profile';

                if (!this.isOnline || String(dist.id).indexOf('offline_') === 0) {
                    this.distributorProfileOfflineMode = true;
                    this.distributorProfileLoading = false;
                    return;
                }

                this.distributorProfileLoading = true;
                window.JawasAdminApi.fetchDistributorProfile(dist.id).then(function (res) {
                    self.distributorProfileLoading = false;
                    if (res.ok && res.data) {
                        self.distributorProfileData = res.data;
                        self.distributorProfileOfflineMode = false;
                    } else if (res.isNetworkError) {
                        self.distributorProfileOfflineMode = true;
                    }
                }).catch(function () {
                    self.distributorProfileLoading = false;
                });
            },

            buildOfflineDistributorProfile: function (dist) {
                var did = Number(dist.id);
                var cycles = (this.settlementCycles || []).filter(function (c) {
                    return Number(c.distributor_id) === did;
                });
                var activeCycle = cycles.find(function (c) { return c.status === 'open'; }) || null;
                var recentInvoices = (this.recentInvoices || []).filter(function (i) {
                    return Number(i.distributor_id) === did;
                });
                var recentPayments = (this.recentPayments || []).filter(function (p) {
                    return !p.is_office_payment && Number(p.distributor_id) === did;
                });
                var regIds = (dist.assigned_regions || []).map(function (r) { return Number(r.id); });
                var routeCustomers = (this.customers || []).filter(function (c) {
                    return regIds.indexOf(Number(c.region_id)) !== -1;
                });
                var routeDebtByCurr = {};
                routeCustomers.forEach(function (rc) {
                    if (Array.isArray(rc.accounts) && rc.accounts.length > 0) {
                        rc.accounts.forEach(function (acc) {
                            var b = Math.round((Number(acc.current_balance) || 0) * 100) / 100;
                            if (b > 0.009) {
                                var c = String(acc.currency_code || 'SAR').toUpperCase();
                                routeDebtByCurr[c] = Math.round(((routeDebtByCurr[c] || 0) + b) * 100) / 100;
                            }
                        });
                    } else {
                        var lb = Number(rc.current_balance) || 0;
                        if (lb > 0.009) {
                            routeDebtByCurr.YER = Math.round(((routeDebtByCurr.YER || 0) + lb) * 100) / 100;
                        }
                    }
                });
                var lifeSalesByCurr = {};
                recentInvoices.forEach(function (inv) {
                    var c = String(inv.currency_code || 'SAR').toUpperCase();
                    var amt = inv.grand_total_original !== undefined && inv.grand_total_original !== null
                        ? Number(inv.grand_total_original)
                        : Number(inv.total_amount || 0);
                    if (amt > 0.009) {
                        lifeSalesByCurr[c] = Math.round(((lifeSalesByCurr[c] || 0) + amt) * 100) / 100;
                    }
                });
                var lifeCollByCurr = {};
                recentPayments.forEach(function (pay) {
                    var c = String(pay.paid_currency_code || pay.currency_code || 'SAR').toUpperCase();
                    var amt = pay.paid_amount !== undefined && pay.paid_amount !== null
                        ? Number(pay.paid_amount)
                        : Number(pay.amount_original || pay.amount || 0);
                    if (amt > 0.009) {
                        lifeCollByCurr[c] = Math.round(((lifeCollByCurr[c] || 0) + amt) * 100) / 100;
                    }
                });
                var cycleSalesByCurr = activeCycle && activeCycle.sales_by_currency ? activeCycle.sales_by_currency : {};
                var cycleExpByCurr = activeCycle && activeCycle.expected_cash_by_currency ? activeCycle.expected_cash_by_currency : {};
                return {
                    distributor: dist,
                    active_cycle: activeCycle,
                    pending_carryover: null,
                    van_stocks: [],
                    total_van_stock_value_yer: 0,
                    remaining_stock_value_by_currency: {},
                    market_debt_by_currency: routeDebtByCurr,
                    expected_cash_by_currency: cycleExpByCurr,
                    sales_by_currency: cycleSalesByCurr,
                    collections_by_currency: activeCycle && activeCycle.collections_by_currency ? activeCycle.collections_by_currency : {},
                    credit_returns_by_currency: activeCycle && activeCycle.credit_returns_by_currency ? activeCycle.credit_returns_by_currency : {},
                    cash_returns_by_currency: activeCycle && activeCycle.cash_returns_by_currency ? activeCycle.cash_returns_by_currency : {},
                    total_returns_by_currency: activeCycle && activeCycle.total_returns_by_currency ? activeCycle.total_returns_by_currency : {},
                    stats: {
                        current_cycle: {
                            total_custodies_yer: activeCycle ? Number(activeCycle.total_custodies_value_yer || 0) : 0,
                            carried_over_value_yer: 0,
                            total_sales_yer: activeCycle ? Number(activeCycle.total_sales_yer || 0) : 0,
                            cash_sales_yer: 0,
                            credit_sales_yer: 0,
                            payments_collected_yer: activeCycle ? Number(activeCycle.total_collections_yer || 0) : 0,
                            expected_cash_yer: activeCycle ? Number(activeCycle.expected_cash_yer || 0) : 0,
                            invoices_count: activeCycle ? Number(activeCycle.invoices_count || 0) : 0,
                            payments_count: activeCycle ? Number(activeCycle.payments_count || 0) : 0,
                            returns_count: activeCycle ? Number(activeCycle.returns_count || 0) : 0,
                            custodies_by_currency: activeCycle && activeCycle.custodies_by_currency ? activeCycle.custodies_by_currency : {},
                            sales_by_currency: cycleSalesByCurr,
                            collections_by_currency: activeCycle && activeCycle.collections_by_currency ? activeCycle.collections_by_currency : {},
                            credit_returns_by_currency: activeCycle && activeCycle.credit_returns_by_currency ? activeCycle.credit_returns_by_currency : {},
                            cash_returns_by_currency: activeCycle && activeCycle.cash_returns_by_currency ? activeCycle.cash_returns_by_currency : {},
                            total_returns_by_currency: activeCycle && activeCycle.total_returns_by_currency ? activeCycle.total_returns_by_currency : {},
                            expected_cash_by_currency: cycleExpByCurr,
                            currency_breakdown: []
                        },
                        lifetime: {
                            total_sales_yer: recentInvoices.reduce(function (s, i) { return s + (Number(i.total_amount) || 0); }, 0),
                            total_collections_yer: recentPayments.reduce(function (s, p) { return s + (Number(p.amount_yer) || 0); }, 0),
                            sales_by_currency: lifeSalesByCurr,
                            collections_by_currency: lifeCollByCurr,
                            total_invoices_count: recentInvoices.length,
                            total_payments_count: recentPayments.length,
                            total_cycles_count: cycles.length,
                            closed_cycles_count: cycles.filter(function (c) { return c.status === 'closed'; }).length
                        }
                    },
                    recent_custodies: [],
                    recent_invoices: recentInvoices,
                    recent_payments: recentPayments,
                    recent_sales_returns: [],
                    cycles_history: cycles,
                    route_customers: routeCustomers
                };
            },

            triggerAdminPrint: function (type, data) {
                if (!type || !data) {
                    return;
                }
                this.printDocument = {
                    type: type,
                    data: data,
                    printedAt: this.formatDateTime(new Date().toISOString())
                };
                this.$nextTick(function () {
                    var runPrint = function () {
                        try {
                            window.print();
                        } catch (err) {}
                    };
                    if (typeof window.requestAnimationFrame === 'function') {
                        window.requestAnimationFrame(runPrint);
                    } else {
                        setTimeout(runPrint, 30);
                    }
                });
            },

            printAdminDocument: function (target) {
                if (target === 'statement') {
                    this.triggerAdminPrint('statement', {
                        customer: this.statementCustomer,
                        summary: this.statementData ? this.statementData.summary : {},
                        entries: this.statementLedgerEntries,
                        filters: this.statementFilters
                    });
                    return;
                }
                if (target === 'transaction') {
                    this.triggerAdminPrint(this.archiveDetailType, this.archiveDetailItem);
                }
            },

            hasAnyVanStock: function (stock) {
                if (!stock) {
                    return false;
                }
                var base = Number(
                    stock.quantity_in_base_units != null
                        ? stock.quantity_in_base_units
                        : (stock.quantity_base_units != null ? stock.quantity_base_units : stock.total_small_units)
                ) || 0;
                var cartons = Number(
                    stock.cartons !== undefined
                        ? stock.cartons
                        : (stock.whole_cartons !== undefined ? stock.whole_cartons : stock.cartons_qty)
                ) || 0;
                var units = Number(
                    stock.units !== undefined
                        ? stock.units
                        : stock.small_units_qty
                ) || 0;
                return base > 0 || cartons > 0 || units > 0;
            },

            formatAdminClearanceQuota: function (cartonsPart, unitsPart, majorUnit, smallUnit, isCartonOnly) {
                var c = Math.max(0, Math.floor(Number(cartonsPart) || 0));
                var u = isCartonOnly ? 0 : Math.max(0, Math.floor(Number(unitsPart) || 0));
                var lName = majorUnit || 'كرتون';
                var sName = smallUnit || 'باكت';
                if (c > 0 && u > 0) {
                    return c + ' ' + lName + ' و ' + u + ' ' + sName;
                }
                if (c > 0) {
                    return c + ' ' + lName;
                }
                if (u > 0) {
                    return u + ' ' + sName;
                }
                return '0 ' + (isCartonOnly ? lName : sName);
            },

            formatAdminClearanceBadge: function (stock) {
                if (!stock || !stock.active_clearance) {
                    return '';
                }
                var clr = stock.active_clearance;
                var sym = this.currencySymbol(stock.currency_code || 'SAR');
                var majorUnit = stock.major_unit_name || stock.large_unit_name || 'كرتون';
                var smallUnit = stock.small_unit_name || 'باكت';
                var upc = Math.max(1, Number(stock.units_per_carton) || 1);
                var isCartonOnly = this.isCartonOnlyItem(stock);

                var remCartons = clr.remaining_cartons_part !== undefined && clr.remaining_cartons_part !== null
                    ? Number(clr.remaining_cartons_part)
                    : (clr.remaining_base_units !== undefined && clr.remaining_base_units !== null
                        ? Math.floor(Number(clr.remaining_base_units) / upc)
                        : Number(clr.remaining_cartons || 0));
                var remUnits = isCartonOnly
                    ? 0
                    : (clr.remaining_units_part !== undefined && clr.remaining_units_part !== null
                        ? Number(clr.remaining_units_part)
                        : (clr.remaining_base_units !== undefined && clr.remaining_base_units !== null
                            ? (Number(clr.remaining_base_units) % upc)
                            : 0));
                var remText = this.formatAdminClearanceQuota(remCartons, remUnits, majorUnit, smallUnit, isCartonOnly);

                var priceText = '';
                if (isCartonOnly) {
                    priceText = 'تصفية: ' + this.formatMoney(clr.clearance_price || 0) + ' ' + sym + '/' + majorUnit;
                } else {
                    var hasUnitPrice = clr.clearance_unit_price !== null && clr.clearance_unit_price !== undefined && Number(clr.clearance_unit_price) > 0;
                    var stockCartons = Number(stock.whole_cartons !== undefined ? stock.whole_cartons : (stock.cartons_qty !== undefined ? stock.cartons_qty : stock.cartons)) || 0;
                    if ((remCartons <= 0 && remUnits > 0) || (stockCartons <= 0 && hasUnitPrice)) {
                        var effUnit = hasUnitPrice ? Number(clr.clearance_unit_price) : (Math.round(((Number(clr.clearance_price || 0)) / upc) * 100) / 100);
                        priceText = 'تصفية: ' + this.formatMoney(effUnit) + ' ' + sym + '/' + smallUnit;
                    } else {
                        priceText = 'تصفية: ' + this.formatMoney(clr.clearance_price || 0) + ' ' + sym + '/' + majorUnit;
                        if (hasUnitPrice) {
                            priceText += ' • ' + this.formatMoney(clr.clearance_unit_price) + ' ' + sym + '/' + smallUnit;
                        }
                    }
                }

                return priceText + ' • متبقي ' + remText;
            },

            onClearanceCartonPriceInput: function (rawValue) {
                this.distributorClearanceForm.clearance_price = rawValue;
                var target = this.distributorClearanceTargetStock;
                if (!target || target.is_carton_only) {
                    return;
                }
                var num = parseFloat(rawValue);
                if (Number.isFinite(num) && num > 0) {
                    var upc = Math.max(1, Number(target.units_per_carton) || 1);
                    this.distributorClearanceForm.clearance_unit_price = (Math.round((num / upc) * 100) / 100).toFixed(2);
                } else if (String(rawValue || '').trim() === '') {
                    this.distributorClearanceForm.clearance_unit_price = '';
                }
            },

            onClearanceUnitPriceInput: function (rawValue) {
                this.distributorClearanceForm.clearance_unit_price = rawValue;
                var target = this.distributorClearanceTargetStock;
                if (!target || target.is_carton_only) {
                    return;
                }
                var num = parseFloat(rawValue);
                if (Number.isFinite(num) && num > 0) {
                    var upc = Math.max(1, Number(target.units_per_carton) || 1);
                    this.distributorClearanceForm.clearance_price = (Math.round((num * upc) * 100) / 100).toFixed(2);
                } else if (String(rawValue || '').trim() === '') {
                    this.distributorClearanceForm.clearance_price = '';
                }
            },

            fillFullAvailableClearanceQuota: function () {
                var target = this.distributorClearanceTargetStock;
                if (!target) {
                    return;
                }
                this.distributorClearanceForm.max_cartons = Number(target.available_cartons || 0);
                this.distributorClearanceForm.max_units = target.is_carton_only ? 0 : Number(target.available_units || 0);
            },

            openDistributorClearanceModal: function (stock) {
                var self = this;
                if (!stock) {
                    return;
                }
                var prod = (this.products || []).find(function (p) {
                    return Number(p.id) === Number(stock.product_id);
                });
                var isCartonOnly = this.isCartonOnlyItem(stock);
                var upc = isCartonOnly ? 1 : Math.max(1, Number(stock.units_per_carton || (prod && prod.units_per_carton)) || 1);
                var rawBase = stock.quantity_in_base_units != null
                    ? Number(stock.quantity_in_base_units)
                    : (stock.quantity_base_units != null ? Number(stock.quantity_base_units) : (stock.total_small_units != null ? Number(stock.total_small_units) : null));
                var rawCartons = Number(stock.whole_cartons !== undefined ? stock.whole_cartons : (stock.cartons_qty !== undefined ? stock.cartons_qty : stock.cartons)) || 0;
                var rawUnits = isCartonOnly ? 0 : (Number(stock.small_units_qty !== undefined ? stock.small_units_qty : stock.units) || 0);
                var availableBase = (rawBase !== null && Number.isFinite(rawBase))
                    ? Math.max(0, Math.floor(rawBase))
                    : Math.max(0, (Math.floor(rawCartons) * upc) + Math.floor(rawUnits));

                if (availableBase < 1) {
                    this.notify('لا توجد كمية متاحة في سيارة الموزع لهذا الصنف.', 'warning');
                    return;
                }

                var availableCartons = Math.floor(availableBase / upc);
                var availableUnits = isCartonOnly ? 0 : (availableBase % upc);
                var majorUnit = stock.major_unit_name || stock.large_unit_name || (prod && (prod.major_unit_name || prod.large_unit_name)) || 'كرتون';
                var smallUnit = stock.small_unit_name || (prod && prod.small_unit_name) || 'باكت';
                var currCode = String(stock.currency_code || (prod && prod.currency_code) || 'SAR').trim().toUpperCase();
                var standardCartonPrice = Number(stock.carton_price || (prod && prod.carton_price) || 0);
                var standardUnitPrice = isCartonOnly ? standardCartonPrice : Number(stock.small_unit_price || (prod && prod.small_unit_price) || 0);
                var existing = stock.active_clearance || null;

                var initialMaxCartons = availableCartons;
                var initialMaxUnits = availableUnits;
                if (existing) {
                    var existingMaxBase = existing.max_base_units != null
                        ? Number(existing.max_base_units)
                        : (Number(existing.max_cartons || 0) * upc);
                    var clampedBase = Math.min(availableBase, Math.max(1, existingMaxBase));
                    initialMaxCartons = Math.floor(clampedBase / upc);
                    initialMaxUnits = isCartonOnly ? 0 : (clampedBase % upc);
                }

                this.distributorClearanceError = '';
                this.distributorClearanceTargetStock = {
                    product_id: Number(stock.product_id),
                    product_name: stock.product_name || (prod && prod.name) || '',
                    currency_code: currCode,
                    major_unit_name: majorUnit,
                    small_unit_name: smallUnit,
                    units_per_carton: upc,
                    is_carton_only: isCartonOnly,
                    whole_cartons: availableCartons,
                    available_cartons: availableCartons,
                    available_units: availableUnits,
                    available_base_units: availableBase,
                    standard_carton_price: standardCartonPrice,
                    standard_unit_price: standardUnitPrice,
                    active_clearance: existing
                };
                this.distributorClearanceForm = {
                    clearance_price: existing && existing.clearance_price != null ? String(existing.clearance_price) : '',
                    clearance_unit_price: !isCartonOnly && existing && existing.clearance_unit_price != null ? String(existing.clearance_unit_price) : '',
                    max_cartons: initialMaxCartons,
                    max_units: initialMaxUnits,
                    reason: existing && existing.reason ? String(existing.reason) : ''
                };
                this.distributorClearanceModalOpen = true;

                if (!isCartonOnly && availableCartons === 0) {
                    this.$nextTick(function () {
                        if (self.$refs && self.$refs.clearanceUnitPriceInput) {
                            self.$refs.clearanceUnitPriceInput.focus();
                        }
                    });
                }
            },

            submitDistributorClearance: function () {
                var self = this;
                if (!this.isOnline) {
                    this.distributorClearanceError = 'تخصيص سعر التصفية يتطلب اتصالاً مباشراً بالإنترنت.';
                    return;
                }
                var distId = (this.distributorProfileData && this.distributorProfileData.distributor && this.distributorProfileData.distributor.id)
                    || (this.distributorProfileTarget && this.distributorProfileTarget.id);
                var target = this.distributorClearanceTargetStock;
                if (!distId || !target) {
                    return;
                }

                var sym = this.currencySymbol(target.currency_code || 'SAR');
                var reasonVal = String(this.distributorClearanceForm.reason || '').trim() || null;
                var payload = null;

                if (target.is_carton_only) {
                    var price = Number(this.distributorClearanceForm.clearance_price) || 0;
                    var maxCartons = Math.floor(Number(this.distributorClearanceForm.max_cartons) || 0);
                    if (price <= 0) {
                        this.distributorClearanceError = 'سعر التصفية يجب أن يكون أكبر من صفر.';
                        return;
                    }
                    if (target.standard_carton_price > 0 && price >= target.standard_carton_price) {
                        this.distributorClearanceError = 'سعر التصفية يجب أن يكون أقل من السعر الأساسي (' + this.formatMoney(target.standard_carton_price) + ' ' + sym + ').';
                        return;
                    }
                    if (maxCartons < 1 || maxCartons > Number(target.available_cartons || 0)) {
                        this.distributorClearanceError = 'الحد الأقصى للكمية يجب أن يكون بين 1 و ' + target.available_cartons + ' ' + target.major_unit_name + '.';
                        return;
                    }
                    payload = {
                        product_id: target.product_id,
                        clearance_price: price,
                        max_cartons: maxCartons,
                        max_base_units: maxCartons,
                        reason: reasonVal
                    };
                } else {
                    var upc = Math.max(1, Number(target.units_per_carton) || 1);
                    var cartonRaw = String(this.distributorClearanceForm.clearance_price ?? '').trim();
                    var unitRaw = String(this.distributorClearanceForm.clearance_unit_price ?? '').trim();
                    var cartonPrice = cartonRaw !== '' ? (Number(cartonRaw) || 0) : 0;
                    var unitPrice = unitRaw !== '' ? (Number(unitRaw) || 0) : 0;

                    if (cartonPrice <= 0 && unitPrice <= 0) {
                        this.distributorClearanceError = 'يرجى إدخال سعر تصفية ' + target.major_unit_name + ' أو سعر تصفية ' + target.small_unit_name + '.';
                        return;
                    }

                    if (cartonRaw !== '' && unitRaw !== '') {
                        if (cartonPrice <= 0 || (target.standard_carton_price > 0 && cartonPrice > target.standard_carton_price)) {
                            this.distributorClearanceError = 'سعر تصفية ' + target.major_unit_name + ' يجب أن يكون أكبر من صفر ولا يتجاوز ' + this.formatMoney(target.standard_carton_price) + ' ' + sym + '.';
                            return;
                        }
                        if (unitPrice <= 0 || (target.standard_unit_price > 0 && unitPrice > target.standard_unit_price)) {
                            this.distributorClearanceError = 'سعر تصفية ' + target.small_unit_name + ' يجب أن يكون أكبر من صفر ولا يتجاوز ' + this.formatMoney(target.standard_unit_price) + ' ' + sym + '.';
                            return;
                        }
                        var isCartonDisc = target.standard_carton_price <= 0 || cartonPrice < target.standard_carton_price;
                        var isUnitDisc = target.standard_unit_price > 0 && unitPrice < target.standard_unit_price;
                        if (!isCartonDisc && !isUnitDisc) {
                            this.distributorClearanceError = 'يجب أن يكون سعر التصفية أقل من السعر الأساسي للوحدة الكبرى أو الصغرى على الأقل.';
                            return;
                        }
                    } else if (unitRaw !== '') {
                        if (target.standard_unit_price > 0 && unitPrice >= target.standard_unit_price) {
                            this.distributorClearanceError = 'سعر تصفية ' + target.small_unit_name + ' يجب أن يكون أقل من السعر الأساسي (' + this.formatMoney(target.standard_unit_price) + ' ' + sym + ').';
                            return;
                        }
                    } else if (target.standard_carton_price > 0 && cartonPrice >= target.standard_carton_price) {
                        this.distributorClearanceError = 'سعر تصفية ' + target.major_unit_name + ' يجب أن يكون أقل من السعر الأساسي (' + this.formatMoney(target.standard_carton_price) + ' ' + sym + ').';
                        return;
                    }

                    var maxC = Math.max(0, Math.floor(Number(this.distributorClearanceForm.max_cartons) || 0));
                    var maxU = Math.max(0, Math.floor(Number(this.distributorClearanceForm.max_units) || 0));
                    var totalBase = (maxC * upc) + maxU;
                    if (totalBase < 1) {
                        this.distributorClearanceError = 'الحد الأقصى للكمية يجب أن يكون وحدة واحدة على الأقل.';
                        return;
                    }
                    if (totalBase > Number(target.available_base_units || 0)) {
                        this.distributorClearanceError = 'الكمية المطلوبة تتجاوز المتاح بالسيارة (' + this.formatAdminClearanceQuota(target.available_cartons, target.available_units, target.major_unit_name, target.small_unit_name, false) + ').';
                        return;
                    }

                    var usedBase = target.active_clearance ? (Number(target.active_clearance.used_base_units) || 0) : 0;
                    if (usedBase > 0 && totalBase < usedBase) {
                        this.distributorClearanceError = 'الحد الأقصى الجديد لا يمكن أن يقل عن الكمية المستهلكة بالفعل (' + this.formatAdminClearanceQuota(Math.floor(usedBase / upc), usedBase % upc, target.major_unit_name, target.small_unit_name, false) + ').';
                        return;
                    }

                    payload = {
                        product_id: target.product_id,
                        clearance_price: cartonRaw !== '' ? cartonPrice : null,
                        clearance_unit_price: unitRaw !== '' ? unitPrice : null,
                        max_cartons: maxC,
                        max_units: maxU,
                        max_base_units: totalBase,
                        reason: reasonVal
                    };
                }

                this.distributorClearanceSubmitting = true;
                this.distributorClearanceError = '';
                window.JawasAdminApi.createDistributorClearance(distId, payload).then(function (res) {
                    self.distributorClearanceSubmitting = false;
                    if (!res.ok) {
                        self.distributorClearanceError = res.message || 'تعذر حفظ سعر التصفية للموزع.';
                        return;
                    }
                    self.distributorClearanceModalOpen = false;
                    self.notify('تم اعتماد سعر التصفية الخاص للموزع بنجاح ✓', 'success');
                    self.refreshOpenDistributorProfileSilently();
                    self.refreshBootstrap(false);
                });
            },

            openConfirm: function (options) {
                var opts = options || {};
                _adminConfirmCallback = typeof opts.onConfirm === 'function' ? opts.onConfirm : null;
                this.confirmModal = {
                    open: true,
                    title: opts.title || 'تأكيد الإجراء',
                    message: opts.message || 'هل أنت متأكد من المتابعة في هذا الإجراء؟',
                    targetLabel: opts.targetLabel || '',
                    targetMeta: opts.targetMeta || '',
                    confirmText: opts.confirmText || 'تأكيد',
                    cancelText: opts.cancelText || 'إلغاء',
                    variant: opts.variant || 'danger',
                    busy: false
                };
            },

            closeConfirm: function (force) {
                if (this.confirmModal.busy && !force) {
                    return;
                }
                _adminConfirmCallback = null;
                this.confirmModal.open = false;
                this.confirmModal.busy = false;
            },

            executeConfirm: function () {
                var self = this;
                if (this.confirmModal.busy) {
                    return;
                }
                var callback = _adminConfirmCallback;
                if (typeof callback !== 'function') {
                    this.closeConfirm(true);
                    return;
                }
                this.confirmModal.busy = true;
                Promise.resolve().then(function () {
                    return callback();
                }).finally(function () {
                    self.confirmModal.busy = false;
                    self.closeConfirm(true);
                });
            },

            cancelDistributorClearance: function (stock) {
                var self = this;
                if (!this.isOnline) {
                    this.notify('إلغاء سعر التصفية يتطلب اتصالاً مباشراً بالإنترنت.', 'warning');
                    return;
                }
                var distId = (this.distributorProfileData && this.distributorProfileData.distributor && this.distributorProfileData.distributor.id)
                    || (this.distributorProfileTarget && this.distributorProfileTarget.id);
                var clearance = stock && stock.active_clearance ? stock.active_clearance : null;
                if (!distId || !clearance || !clearance.id) {
                    return;
                }
                this.openConfirm({
                    title: 'إلغاء سعر التصفية للموزع',
                    message: 'سيعود بيع الصنف بالسعر الرسمي المعتاد عند إتمام الإلغاء.',
                    targetLabel: stock.product_name || 'الصنف المحدد',
                    targetMeta: 'السعر المخصوم الحالي: ' + this.formatMoney(clearance.clearance_price || 0) + ' ' + this.currencySymbol(stock.currency_code || 'SAR'),
                    confirmText: 'إلغاء التصفية',
                    variant: 'danger',
                    onConfirm: function () {
                        return window.JawasAdminApi.deleteDistributorClearance(distId, clearance.id).then(function (res) {
                            if (!res.ok) {
                                self.notify(res.message || 'تعذر إلغاء سعر التصفية.', 'error');
                                return;
                            }
                            self.notify('تم إلغاء سعر التصفية الخاص للموزع ✓', 'success');
                            self.refreshOpenDistributorProfileSilently();
                            self.refreshBootstrap(false);
                        });
                    }
                });
            },

            formatMoney: function (val) {
                var n = Number(val) || 0;
                return n.toLocaleString('en-US', { maximumFractionDigits: 2 });
            },

            formatExchangeRate: function (rate) {
                if (window.JawasAdminApi && typeof window.JawasAdminApi.formatExchangeRate === 'function') {
                    return window.JawasAdminApi.formatExchangeRate(rate);
                }
                var n = Number(rate);
                return isFinite(n) ? n.toFixed(2) : '0.00';
            },

            formatDateTime: function (isoStr) {
                if (window.JawasAdminApi && typeof window.JawasAdminApi.formatDateTime === 'function') {
                    return window.JawasAdminApi.formatDateTime(isoStr);
                }
                return isoStr ? String(isoStr) : '';
            }
        };
    });
});
