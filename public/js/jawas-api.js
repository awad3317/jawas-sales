(function (window) {
    'use strict';

    var TOKEN_KEY = 'jawas_token';
    var BOOTSTRAP_KEY = 'jawas_bootstrap';
    var DOC_SEQ_META_KEY = 'jawas_doc_seq_meta';
    var STATEMENT_CACHE_PREFIX = 'jawas_statement_v1_';
    var DEVICE_ID_KEY = 'jawas_device_id';
    var LAST_SYNC_KEY = 'jawas_last_sync_label';
    var LOGIN_PATH = '/app/login';
    var HOME_PATH = '/app';
    var API_BASE = '/api/v1/distributor';
    var READ_TIMEOUT_MS = 5000;
    var WRITE_TIMEOUT_MS = 15000;
    var UPLOAD_TIMEOUT_MS = 25000;
    var SLOW_COOLDOWN_MS = 25000;

    var networkQuality = (typeof navigator !== 'undefined' && navigator.onLine === false) ? 'offline' : 'online';
    var slowUntil = 0;
    var consecutiveSlowFailures = 0;

    function dispatchNetworkQuality() {
        try {
            window.dispatchEvent(new CustomEvent('jawas:network-quality-changed', {
                detail: {
                    quality: getNetworkQuality(),
                    slowUntil: slowUntil
                }
            }));
        } catch (err) {}
    }

    function isSlowCooldown() {
        if (typeof navigator !== 'undefined' && navigator.onLine === false) {
            return false;
        }
        if (slowUntil > 0 && Date.now() >= slowUntil) {
            slowUntil = 0;
            if (networkQuality === 'slow') {
                networkQuality = 'online';
                dispatchNetworkQuality();
            }
            return false;
        }
        return slowUntil > Date.now();
    }

    function getNetworkQuality() {
        if (typeof navigator !== 'undefined' && navigator.onLine === false) {
            return 'offline';
        }
        if (isSlowCooldown()) {
            return 'slow';
        }
        return 'online';
    }

    function clearSlowCooldown(silent) {
        var changed = (slowUntil > 0 || networkQuality === 'slow');
        slowUntil = 0;
        consecutiveSlowFailures = 0;
        networkQuality = (typeof navigator !== 'undefined' && navigator.onLine === false) ? 'offline' : 'online';
        if (changed && !silent) {
            dispatchNetworkQuality();
        }
    }

    function markNetworkSuccess(elapsedMs, wasBypass) {
        if (wasBypass || elapsedMs < 3500) {
            clearSlowCooldown(false);
        } else {
            consecutiveSlowFailures = 0;
        }
    }

    function markNetworkFailure(isTimeout, isRead) {
        if (typeof navigator !== 'undefined' && navigator.onLine === false) {
            networkQuality = 'offline';
            dispatchNetworkQuality();
            return;
        }
        consecutiveSlowFailures += 1;
        if ((isTimeout && isRead) || consecutiveSlowFailures >= 2) {
            slowUntil = Date.now() + SLOW_COOLDOWN_MS;
            networkQuality = 'slow';
            dispatchNetworkQuality();
        }
    }

    window.addEventListener('offline', function () {
        networkQuality = 'offline';
        dispatchNetworkQuality();
    });

    window.addEventListener('online', function () {
        clearSlowCooldown(true);
        networkQuality = 'online';
        dispatchNetworkQuality();
    });

    /**
     * Execute fetch with strict AbortController timeout and optional caller cancellation signal.
     */
    function fetchWithTimeout(url, fetchOptions, timeoutMs, externalSignal) {
        var ms = Number(timeoutMs) > 0 ? Number(timeoutMs) : READ_TIMEOUT_MS;
        if (typeof AbortController === 'undefined') {
            return window.fetch(url, fetchOptions);
        }

        var controller = new AbortController();
        var timedOut = false;
        var callerAborted = false;

        var onExternalAbort = function () {
            callerAborted = true;
            controller.abort();
        };

        if (externalSignal) {
            if (externalSignal.aborted) {
                var preErr = new Error('تم إلغاء الطلب.');
                preErr.name = 'AbortError';
                preErr.isAborted = true;
                preErr.isTimeout = false;
                preErr.isNetworkError = false;
                return Promise.reject(preErr);
            }
            externalSignal.addEventListener('abort', onExternalAbort, { once: true });
        }

        var timer = setTimeout(function () {
            timedOut = true;
            controller.abort();
        }, ms);

        var opts = Object.assign({}, fetchOptions || {}, { signal: controller.signal });

        return window.fetch(url, opts)
            .catch(function (err) {
                if (timedOut) {
                    var timeoutErr = new Error('انتهت مهلة الاتصال بالخادم (الشبكة بطيئة جداً).');
                    timeoutErr.name = 'TimeoutError';
                    timeoutErr.isTimeout = true;
                    timeoutErr.isAborted = false;
                    timeoutErr.isNetworkError = true;
                    throw timeoutErr;
                }
                if (callerAborted || (err && err.name === 'AbortError')) {
                    var abortErr = new Error('تم إلغاء الطلب.');
                    abortErr.name = 'AbortError';
                    abortErr.isAborted = true;
                    abortErr.isTimeout = false;
                    abortErr.isNetworkError = false;
                    throw abortErr;
                }
                if (err && typeof err === 'object') {
                    err.isTimeout = false;
                    err.isAborted = false;
                    err.isNetworkError = true;
                }
                throw err;
            })
            .finally(function () {
                clearTimeout(timer);
                if (externalSignal) {
                    externalSignal.removeEventListener('abort', onExternalAbort);
                }
            });
    }

    var ARABIC_INDIC = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    var EASTERN_ARABIC = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

    function toWesternDigits(value) {
        var str = String(value == null ? '' : value);
        for (var i = 0; i < 10; i++) {
            str = str.split(ARABIC_INDIC[i]).join(String(i));
            str = str.split(EASTERN_ARABIC[i]).join(String(i));
        }
        return str;
    }

    /**
     * Sanitize pasted/typed Yemeni phone input into at most 9 local digits (strips +967, 00967, 967, or leading 0).
     */
    function sanitizeLocalPhoneInput(raw) {
        var digits = toWesternDigits(raw).replace(/[^0-9]/g, '');
        if (!digits) {
            return '';
        }
        if (digits.indexOf('00967') === 0 && digits.length > 5) {
            digits = digits.slice(5);
        } else if (digits.indexOf('967') === 0 && digits.length >= 11) {
            digits = digits.slice(3);
        } else if (digits.charAt(0) === '0' && digits.length >= 10) {
            digits = digits.slice(1);
        }
        return digits.slice(0, 9);
    }

    /**
     * Normalize a Yemeni phone string to 967XXXXXXXXX when 9 valid local digits exist.
     */
    function normalizeYemeniPhone(raw) {
        var trimmed = toWesternDigits(raw)
            .replace(/[\u200B-\u200F\u202A-\u202E\u2066-\u2069\uFEFF]/g, '')
            .trim();
        if (!trimmed) {
            return null;
        }
        var cleaned = trimmed.replace(/[\s\-\u2010-\u2015\+\(\)\.]+/g, '');
        if (!cleaned) {
            return null;
        }
        if (!/^\d+$/.test(cleaned)) {
            return cleaned;
        }
        if (cleaned.length === 14 && cleaned.indexOf('00967') === 0) {
            cleaned = cleaned.slice(5);
        } else if (cleaned.length === 12 && cleaned.indexOf('967') === 0) {
            cleaned = cleaned.slice(3);
        } else if (cleaned.length === 10 && cleaned.charAt(0) === '0') {
            cleaned = cleaned.slice(1);
        }
        if (cleaned.length === 9) {
            return '967' + cleaned;
        }
        return cleaned;
    }

    /**
     * Format stored 967XXXXXXXXX phone into 9-digit local phone for UI display.
     */
    function formatLocalPhone(phone) {
        if (!phone) {
            return '';
        }
        var norm = normalizeYemeniPhone(phone) || String(phone).trim();
        if (norm.length === 12 && norm.indexOf('967') === 0) {
            return norm.slice(3);
        }
        return norm;
    }

    function safeGet(key) {
        try {
            return window.localStorage.getItem(key);
        } catch (err) {
            return null;
        }
    }

    function safeSet(key, value) {
        try {
            window.localStorage.setItem(key, value);
        } catch (err) {}
    }

    function safeRemove(key) {
        try {
            window.localStorage.removeItem(key);
        } catch (err) {}
    }

    function generateUuid() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }

        if (window.crypto && typeof window.crypto.getRandomValues === 'function') {
            var buf = new Uint8Array(16);
            window.crypto.getRandomValues(buf);
            buf[6] = (buf[6] & 0x0f) | 0x40;
            buf[8] = (buf[8] & 0x3f) | 0x80;
            var hex = Array.from(buf, function (b) {
                return b.toString(16).padStart(2, '0');
            }).join('');

            return (
                hex.slice(0, 8) + '-' +
                hex.slice(8, 12) + '-' +
                hex.slice(12, 16) + '-' +
                hex.slice(16, 20) + '-' +
                hex.slice(20, 32)
            );
        }

        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
            var r = (Math.random() * 16) | 0;
            var v = c === 'x' ? r : (r & 0x3) | 0x8;
            return v.toString(16);
        });
    }

    function nowTimestamp() {
        return new Date().toISOString();
    }

    function formatArabicTimeLabel(dateObj) {
        var d = dateObj || new Date();
        try {
            return new Intl.DateTimeFormat('ar-YE', {
                timeZone: 'Asia/Aden',
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            }).format(d);
        } catch (err) {
            var hours = d.getHours();
            var mins = String(d.getMinutes()).padStart(2, '0');
            var suffix = hours >= 12 ? 'م' : 'ص';
            var h12 = hours % 12 || 12;
            return h12 + ':' + mins + ' ' + suffix;
        }
    }

    function currencySymbol(code) {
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
    }

    function roundYerCashHalfDown(exactYer) {
        var val = Number(exactYer) || 0;
        if (val <= 0) {
            return 0;
        }
        return Math.floor((val + 49.9999) / 100) * 100;
    }

    function getCurrenciesList(currenciesList) {
        if (Array.isArray(currenciesList) && currenciesList.length > 0) {
            return currenciesList;
        }
        var snap = getBootstrap();
        if (snap && Array.isArray(snap.currencies) && snap.currencies.length > 0) {
            return snap.currencies;
        }
        return [
            { code: 'SAR', name_ar: 'ريال سعودي', symbol: 'ر.س', is_base: false, exchange_rate: '530.0000' },
            { code: 'YER', name_ar: 'ريال يمني', symbol: 'ر.ي', is_base: true, exchange_rate: '1.0000' }
        ];
    }

    function getBaseRate(currencyCode, currenciesList) {
        var target = String(currencyCode || 'YER').trim().toUpperCase();
        var list = getCurrenciesList(currenciesList);
        var match = list.find(function (c) {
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
    }

    function getRate(fromCurrency, toCurrency, currenciesList) {
        var from = String(fromCurrency || 'SAR').trim().toUpperCase();
        var to = String(toCurrency || 'SAR').trim().toUpperCase();
        if (from === to) {
            return 1;
        }
        return getBaseRate(from, currenciesList) / getBaseRate(to, currenciesList);
    }

    function resolveStoredExchangeRate(paidCurrency, accountCurrency, currenciesList) {
        var from = String(paidCurrency || 'SAR').trim().toUpperCase();
        var to = String(accountCurrency || 'SAR').trim().toUpperCase();
        if (from === to) {
            return 1;
        }
        var direct = getRate(from, to, currenciesList);
        return direct >= 1 ? direct : (1 / direct);
    }

    function convertCurrency(amount, fromCurrency, toCurrency, currenciesList) {
        var num = Number(amount) || 0;
        if (num <= 0) {
            return 0;
        }
        var rate = getRate(fromCurrency, toCurrency, currenciesList);
        return Math.round(num * rate * 100) / 100;
    }

    function getToken() {
        return safeGet(TOKEN_KEY) || '';
    }

    function setToken(token) {
        if (token) {
            safeSet(TOKEN_KEY, token);
        } else {
            safeRemove(TOKEN_KEY);
        }
    }

    function getDeviceId() {
        var existing = safeGet(DEVICE_ID_KEY);
        if (existing) {
            return existing;
        }
        var created = 'PWA-' + generateUuid().replace(/-/g, '').slice(0, 12).toUpperCase();
        safeSet(DEVICE_ID_KEY, created);
        return created;
    }

    function getBootstrap() {
        var raw = safeGet(BOOTSTRAP_KEY);
        if (!raw) {
            return null;
        }
        try {
            return JSON.parse(raw);
        } catch (err) {
            return null;
        }
    }

    function getStatementCacheKey(customerId, accountKey) {
        var baseKey = STATEMENT_CACHE_PREFIX + String(customerId);
        if (accountKey !== undefined && accountKey !== null && String(accountKey).trim() !== '') {
            return baseKey + '_acc_' + String(accountKey).trim().toUpperCase();
        }
        return baseKey;
    }

    function getCachedCustomerStatement(customerId, accountKey) {
        if (customerId === undefined || customerId === null || customerId === '') {
            return null;
        }
        var raw = safeGet(getStatementCacheKey(customerId, accountKey));
        if (!raw && accountKey !== undefined && accountKey !== null && String(accountKey).trim() !== '') {
            raw = safeGet(getStatementCacheKey(customerId, null));
        }
        if (!raw) {
            return null;
        }
        try {
            return JSON.parse(raw);
        } catch (err) {
            return null;
        }
    }

    function setCachedCustomerStatement(customerId, payload, accountKey) {
        if (customerId === undefined || customerId === null || customerId === '') {
            return;
        }
        var key = getStatementCacheKey(customerId, accountKey);
        if (!payload) {
            safeRemove(key);
            return;
        }
        try {
            safeSet(key, JSON.stringify(payload));
        } catch (err) {}
    }

    function buildStatementFromBootstrapCustomer(c, regionsList, filters) {
        if (!c || c.id === undefined || c.id === null) {
            return null;
        }
        var regionName = c.region_name || c.region || '';
        if (!regionName && Array.isArray(regionsList) && c.region_id) {
            var matchReg = regionsList.find(function (r) {
                return Number(r.id) === Number(c.region_id);
            });
            if (matchReg) {
                regionName = matchReg.name;
            }
        }
        var accountsPayload = Array.isArray(c.accounts) ? c.accounts.slice() : [];
        var reqAccountId = filters && filters.customer_account_id ? Number(filters.customer_account_id) : null;
        var reqCurrency = filters && filters.currency_code ? String(filters.currency_code).trim().toUpperCase() : null;
        var selectedAccount = null;

        if (reqAccountId) {
            selectedAccount = accountsPayload.find(function (a) {
                return Number(a.id) === reqAccountId;
            }) || null;
        } else if (reqCurrency) {
            selectedAccount = accountsPayload.find(function (a) {
                return String(a.currency_code || '').toUpperCase() === reqCurrency;
            }) || null;
        }

        var rawEntries = Array.isArray(c.recent_ledger_entries) ? c.recent_ledger_entries.slice() : [];
        if (selectedAccount) {
            var selAccId = Number(selectedAccount.id);
            var selCurr = String(selectedAccount.currency_code || '').toUpperCase();
            rawEntries = rawEntries.filter(function (e) {
                if (!e) {
                    return false;
                }
                if (e.customer_account_id !== undefined && e.customer_account_id !== null) {
                    return Number(e.customer_account_id) === selAccId;
                }
                return String(e.currency_code || 'YER').toUpperCase() === selCurr;
            });
        }

        rawEntries.sort(function (a, b) {
            var aOpen = a && a.entry_type === 'opening_balance' ? 0 : 1;
            var bOpen = b && b.entry_type === 'opening_balance' ? 0 : 1;
            if (aOpen !== bOpen) {
                return aOpen - bOpen;
            }
            return (Number(a && a.id) || 0) - (Number(b && b.id) || 0);
        });

        var totalDebit = 0;
        var totalCredit = 0;
        if (selectedAccount) {
            rawEntries.forEach(function (e) {
                totalDebit += Number(e && e.debit) || 0;
                totalCredit += Number(e && e.credit) || 0;
            });
        } else {
            totalDebit = Number(c.total_debit != null ? c.total_debit : 0) || 0;
            totalCredit = Number(c.total_credit != null ? c.total_credit : 0) || 0;
        }

        var summaryBalance = selectedAccount
            ? (selectedAccount.current_balance || '0.00')
            : (c.current_balance || '0.00');

        return {
            customer: {
                id: c.id,
                client_uuid: c.client_uuid || null,
                name: c.name || 'عميل',
                phone: c.phone || null,
                phone_local: c.phone_local || formatLocalPhone(c.phone),
                address: c.address || null,
                region_id: c.region_id || null,
                region: regionName || null,
                current_balance: c.current_balance || '0.00',
                credit_limit: c.credit_limit || '0.00',
                accounts: accountsPayload
            },
            accounts: accountsPayload,
            selected_account: selectedAccount,
            summary: {
                currency_code: selectedAccount ? selectedAccount.currency_code : null,
                total_debit: totalDebit.toFixed(2),
                total_credit: totalCredit.toFixed(2),
                current_balance: summaryBalance,
                entries_count: rawEntries.length
            },
            entries: rawEntries,
            pagination: {
                current_page: 1,
                per_page: 100,
                total: rawEntries.length,
                last_page: 1
            },
            cached_from_bootstrap: true
        };
    }

    function seedStatementCachesFromBootstrap(payload) {
        if (!payload || !Array.isArray(payload.customers)) {
            return;
        }
        var regionsList = Array.isArray(payload.regions) ? payload.regions : [];
        payload.customers.forEach(function (c) {
            if (!c || c.id === undefined || c.id === null) {
                return;
            }
            if (Array.isArray(c.recent_ledger_entries) || c.total_debit !== undefined || c.total_credit !== undefined || Array.isArray(c.accounts)) {
                var built = buildStatementFromBootstrapCustomer(c, regionsList, null);
                if (built) {
                    setCachedCustomerStatement(c.id, built);
                }
                if (Array.isArray(c.accounts)) {
                    c.accounts.forEach(function (acc) {
                        var builtAcc = buildStatementFromBootstrapCustomer(c, regionsList, {
                            customer_account_id: acc.id,
                            currency_code: acc.currency_code
                        });
                        if (builtAcc) {
                            setCachedCustomerStatement(c.id, builtAcc, acc.id);
                            setCachedCustomerStatement(c.id, builtAcc, acc.currency_code);
                        }
                    });
                }
            }
        });
    }

    function parseDistributorIdFromCode(code) {
        if (typeof code !== 'string') {
            return 0;
        }
        var m = code.trim().match(/^D0*(\d+)$/i);
        return m ? (parseInt(m[1], 10) || 0) : 0;
    }

    function persistDocSeqMetaFromPayload(payload) {
        if (!payload || typeof payload !== 'object') {
            return;
        }
        var distCode = '';
        if (payload.document_sequences && typeof payload.document_sequences.distributor_code === 'string') {
            var trimmedCode = payload.document_sequences.distributor_code.trim().toUpperCase();
            if (/^D\d{2,}$/.test(trimmedCode)) {
                distCode = trimmedCode;
            }
        }
        var distId = 0;
        if (payload.distributor && Number(payload.distributor.id) > 0) {
            distId = Math.floor(Number(payload.distributor.id));
        } else if (payload.user && Number(payload.user.distributor_id) > 0) {
            distId = Math.floor(Number(payload.user.distributor_id));
        } else if (payload.user && Number(payload.user.id) > 0) {
            distId = Math.floor(Number(payload.user.id));
        } else if (Number(payload.distributor_id) > 0) {
            distId = Math.floor(Number(payload.distributor_id));
        } else if (distCode) {
            distId = parseDistributorIdFromCode(distCode);
        }

        if (distId > 0 && !distCode) {
            var rawId = String(distId);
            distCode = 'D' + (rawId.length < 2 ? ('0' + rawId) : rawId);
        }
        if (distId > 0 || distCode) {
            safeSet(DOC_SEQ_META_KEY, JSON.stringify({
                distributor_id: distId > 0 ? distId : null,
                distributor_code: distCode || null
            }));
        }
    }

    function setBootstrap(payload) {
        if (!payload) {
            safeRemove(BOOTSTRAP_KEY);
            return;
        }
        safeSet(BOOTSTRAP_KEY, JSON.stringify(payload));
        persistDocSeqMetaFromPayload(payload);
        seedStatementCachesFromBootstrap(payload);
        var timeLabel = formatArabicTimeLabel(new Date());
        safeSet(LAST_SYNC_KEY, timeLabel);
        window.dispatchEvent(new CustomEvent('jawas:bootstrap-updated', { detail: payload }));
    }

    function getLastSyncLabel() {
        return safeGet(LAST_SYNC_KEY) || 'الآن';
    }

    function clearAuth() {
        safeRemove(TOKEN_KEY);
        safeRemove(BOOTSTRAP_KEY);
        safeRemove(DOC_SEQ_META_KEY);
        safeRemove(LAST_SYNC_KEY);
        try {
            var toRemove = [];
            for (var i = 0; i < window.localStorage.length; i++) {
                var k = window.localStorage.key(i);
                if (k && k.indexOf(STATEMENT_CACHE_PREFIX) === 0) {
                    toRemove.push(k);
                }
            }
            toRemove.forEach(safeRemove);
        } catch (err) {}
    }

    function extractValidationMessages(payload) {
        var list = [];
        if (payload && payload.errors && typeof payload.errors === 'object') {
            Object.keys(payload.errors).forEach(function (field) {
                var val = payload.errors[field];
                if (Array.isArray(val)) {
                    val.forEach(function (msg) {
                        if (msg && list.indexOf(msg) === -1) {
                            list.push(String(msg));
                        }
                    });
                } else if (val) {
                    list.push(String(val));
                }
            });
        }
        return list;
    }

    function extractErrorMessage(payload, status) {
        if (payload && payload.message && payload.message !== 'بيانات الإدخال غير صالحة.') {
            return String(payload.message);
        }
        var validationList = extractValidationMessages(payload);
        if (status === 422 && validationList.length > 0) {
            return validationList.join(' • ');
        }
        if (payload && payload.message) {
            return String(payload.message);
        }
        if (validationList.length > 0) {
            return validationList.join(' • ');
        }
        if (status === 401) {
            return 'انتهت الجلسة، يرجى تسجيل الدخول مجدداً.';
        }
        if (status === 403) {
            return 'غير مصرح لهذا الحساب بتنفيذ العملية.';
        }
        return 'تعذر الاتصال بالخادم، يرجى التحقق من الشبكة والمحاولة مجدداً.';
    }

    function redirectToLogin() {
        if (window.location.pathname !== LOGIN_PATH) {
            window.location.replace(LOGIN_PATH);
        }
    }

    function requireAuth() {
        if (!getToken()) {
            redirectToLogin();
            return false;
        }
        return true;
    }

    function request(path, options) {
        var opts = options || {};
        var method = (opts.method || 'GET').toUpperCase();
        var isRead = (method === 'GET' || method === 'HEAD');
        var headers = Object.assign({
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }, opts.headers || {});

        var token = getToken();
        if (token) {
            headers['Authorization'] = 'Bearer ' + token;
        }

        var body = opts.body;
        var isFormData = typeof FormData !== 'undefined' && body instanceof FormData;

        if (body !== undefined && body !== null && !isFormData && typeof body !== 'string') {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(body);
        }

        var url = path.indexOf('http') === 0 || path.indexOf('/api/') === 0
            ? path
            : API_BASE + (path.charAt(0) === '/' ? path : '/' + path);

        var timeoutMs = Number(opts.timeoutMs) > 0
            ? Number(opts.timeoutMs)
            : (isRead ? READ_TIMEOUT_MS : (isFormData ? UPLOAD_TIMEOUT_MS : WRITE_TIMEOUT_MS));
        var startedAt = Date.now();

        return fetchWithTimeout(
            url,
            {
                method: method,
                headers: headers,
                body: isRead ? undefined : body
            },
            timeoutMs,
            opts.signal || null
        ).then(function (response) {
            return response.text().then(function (rawText) {
                var elapsedMs = Date.now() - startedAt;
                markNetworkSuccess(elapsedMs, Boolean(opts.bypassSlowCooldown));

                var json = null;
                if (rawText) {
                    try {
                        json = JSON.parse(rawText);
                    } catch (err) {
                        json = null;
                    }
                }

                if (response.status === 401 && !opts.skipAuthRedirect) {
                    clearAuth();
                    redirectToLogin();
                }

                var validationList = extractValidationMessages(json);

                return {
                    ok: response.ok && (!json || json.success !== false),
                    isNetworkError: false,
                    isTimeout: false,
                    isAborted: false,
                    status: response.status,
                    payload: json,
                    data: json && json.data !== undefined ? json.data : null,
                    meta: (json && json.meta && typeof json.meta === 'object') ? json.meta : null,
                    message: response.ok
                        ? ((json && json.message) || '')
                        : extractErrorMessage(json, response.status),
                    errors: (json && json.errors) || {},
                    errorList: validationList
                };
            });
        }).catch(function (err) {
            var isAborted = Boolean(err && err.isAborted);
            var isTimeout = Boolean(err && err.isTimeout);

            if (!isAborted) {
                markNetworkFailure(isTimeout, isRead);
            }

            return {
                ok: false,
                isNetworkError: !isAborted,
                isTimeout: isTimeout,
                isAborted: isAborted,
                status: 0,
                payload: null,
                data: null,
                meta: null,
                message: isTimeout
                    ? 'انتهت مهلة الاتصال بالخادم (اتصال ضعيف). تم الاحتفاظ ببياناتك بأمان.'
                    : (isAborted ? 'تم إلغاء الطلب.' : 'تعذر الاتصال بالخادم. تحقق من اتصال الإنترنت وحاول مرة أخرى.'),
                errors: {},
                errorList: []
            };
        });
    }

    function refreshBootstrap(opts) {
        var reqOpts = { method: 'GET' };
        if (opts && opts.bypassSlowCooldown) {
            reqOpts.bypassSlowCooldown = true;
        }
        if (opts && opts.timeoutMs) {
            reqOpts.timeoutMs = opts.timeoutMs;
        }
        return request('/bootstrap', reqOpts).then(function (res) {
            if (res.ok && res.data) {
                setBootstrap(res.data);
            }
            return res;
        });
    }

    function login(phone, password) {
        var normalizedPhone = normalizeYemeniPhone(phone) || String(phone || '').trim();

        return request('/auth/login', {
            method: 'POST',
            skipAuthRedirect: true,
            body: {
                phone: normalizedPhone,
                password: String(password || ''),
                device_id: getDeviceId()
            }
        }).then(function (res) {
            if (res.ok && res.data && res.data.token) {
                setToken(res.data.token);
                persistDocSeqMetaFromPayload(res.data);
                try {
                    window.dispatchEvent(new CustomEvent('jawas:auth-login', { detail: res.data }));
                } catch (err) {}
                return refreshBootstrap().then(function () {
                    return res;
                });
            }
            return res;
        });
    }

    function logout() {
        return request('/auth/logout', {
            method: 'POST',
            skipAuthRedirect: true
        }).finally(function () {
            clearAuth();
            window.location.replace(LOGIN_PATH);
        });
    }

    function buildQueryString(filters, allowedKeys) {
        var params = new URLSearchParams();
        var f = filters || {};

        (allowedKeys || []).forEach(function (key) {
            var val = f[key];
            if (val === undefined || val === null || String(val).trim() === '') {
                return;
            }
            if (typeof val === 'boolean') {
                if (val) {
                    params.set(key, '1');
                }
                return;
            }
            params.set(key, String(val).trim());
        });

        var qs = params.toString();
        return qs ? ('?' + qs) : '';
    }

    function getCustomers(filters, opts) {
        var qs = buildQueryString(filters, ['region_id', 'search', 'has_debt']);
        var reqOpts = { method: 'GET' };
        if (opts && opts.signal) {
            reqOpts.signal = opts.signal;
        }
        if (opts && opts.bypassSlowCooldown) {
            reqOpts.bypassSlowCooldown = true;
        }
        if (opts && opts.timeoutMs) {
            reqOpts.timeoutMs = opts.timeoutMs;
        }
        return request('/customers' + qs, reqOpts).then(function (res) {
            if (res.ok && Array.isArray(res.data) && !qs) {
                var snap = getBootstrap();
                if (snap) {
                    var prevById = {};
                    if (Array.isArray(snap.customers)) {
                        snap.customers.forEach(function (pc) {
                            if (pc && pc.id !== undefined) {
                                prevById[Number(pc.id)] = pc;
                            }
                        });
                    }
                    snap.customers = res.data.map(function (nc) {
                        var prev = prevById[Number(nc.id)];
                        if (!prev) {
                            return nc;
                        }
                        var merged = Object.assign({}, nc);
                        if (merged.total_debit === undefined && prev.total_debit !== undefined) {
                            merged.total_debit = prev.total_debit;
                        }
                        if (merged.total_credit === undefined && prev.total_credit !== undefined) {
                            merged.total_credit = prev.total_credit;
                        }
                        if (merged.recent_ledger_entries === undefined && Array.isArray(prev.recent_ledger_entries)) {
                            merged.recent_ledger_entries = prev.recent_ledger_entries;
                        }
                        return merged;
                    });
                    setBootstrap(snap);
                }
            }
            return res;
        });
    }

    function createCustomer(customerPayload) {
        return request('/customers', {
            method: 'POST',
            body: customerPayload
        }).then(function (res) {
            if (res.ok && res.data) {
                var snap = getBootstrap();
                if (snap && Array.isArray(snap.customers)) {
                    var existsIdx = snap.customers.findIndex(function (c) {
                        return Number(c.id) === Number(res.data.id) || c.client_uuid === res.data.client_uuid;
                    });
                    if (existsIdx >= 0) {
                        snap.customers[existsIdx] = res.data;
                    } else {
                        snap.customers.unshift(res.data);
                    }
                    if (typeof window.sortCustomersArabic === 'function') {
                        snap.customers = window.sortCustomersArabic(snap.customers);
                    }
                    setBootstrap(snap);
                }
            }
            return res;
        });
    }

    function updateCustomer(customerId, customerPayload) {
        return request('/customers/' + encodeURIComponent(String(customerId)), {
            method: 'PUT',
            body: customerPayload
        }).then(function (res) {
            if (res.ok && res.data) {
                var snap = getBootstrap();
                if (snap && Array.isArray(snap.customers)) {
                    var idx = snap.customers.findIndex(function (c) {
                        return Number(c.id) === Number(res.data.id) || (res.data.client_uuid && c.client_uuid === res.data.client_uuid);
                    });
                    if (idx >= 0) {
                        snap.customers[idx] = res.data;
                    } else {
                        snap.customers.unshift(res.data);
                    }
                    if (typeof window.sortCustomersArabic === 'function') {
                        snap.customers = window.sortCustomersArabic(snap.customers);
                    }
                    setBootstrap(snap);
                }
            }
            return res;
        });
    }

    function applyStatementTypeFilter(statementPayload, filters) {
        if (!statementPayload) {
            return null;
        }
        var result = Object.assign({}, statementPayload);
        var entries = Array.isArray(statementPayload.entries) ? statementPayload.entries.slice() : [];
        var accountsList = Array.isArray(statementPayload.accounts)
            ? statementPayload.accounts
            : (statementPayload.customer && Array.isArray(statementPayload.customer.accounts) ? statementPayload.customer.accounts : []);

        var reqAccId = filters && filters.customer_account_id ? Number(filters.customer_account_id) : null;
        var reqCurr = filters && filters.currency_code ? String(filters.currency_code).trim().toUpperCase() : null;

        if (reqAccId || reqCurr) {
            var matchedAcc = accountsList.find(function (a) {
                if (reqAccId && Number(a.id) === reqAccId) {
                    return true;
                }
                if (!reqAccId && reqCurr && String(a.currency_code || '').toUpperCase() === reqCurr) {
                    return true;
                }
                return false;
            }) || null;

            entries = entries.filter(function (e) {
                if (!e) {
                    return false;
                }
                if (reqAccId && e.customer_account_id !== undefined && e.customer_account_id !== null) {
                    return Number(e.customer_account_id) === reqAccId;
                }
                var targetCurr = matchedAcc ? String(matchedAcc.currency_code || '').toUpperCase() : reqCurr;
                if (targetCurr) {
                    return String(e.currency_code || 'YER').toUpperCase() === targetCurr;
                }
                return true;
            });

            if (matchedAcc) {
                result.selected_account = matchedAcc;
                var dSum = 0;
                var cSum = 0;
                entries.forEach(function (e) {
                    dSum += Number(e && e.debit) || 0;
                    cSum += Number(e && e.credit) || 0;
                });
                result.summary = Object.assign({}, result.summary || {}, {
                    currency_code: matchedAcc.currency_code,
                    current_balance: matchedAcc.current_balance,
                    total_debit: statementPayload.selected_account && Number(statementPayload.selected_account.id) === Number(matchedAcc.id)
                        ? statementPayload.summary.total_debit
                        : dSum.toFixed(2),
                    total_credit: statementPayload.selected_account && Number(statementPayload.selected_account.id) === Number(matchedAcc.id)
                        ? statementPayload.summary.total_credit
                        : cSum.toFixed(2)
                });
            }
        }

        var filterType = filters && filters.type ? String(filters.type).trim().toLowerCase() : '';
        if (filterType) {
            entries = entries.filter(function (e) {
                var et = String(e && e.entry_type || '').toLowerCase();
                if (filterType === 'debit') {
                    return (Number(e && e.debit) || 0) > 0;
                }
                if (filterType === 'credit') {
                    return (Number(e && e.credit) || 0) > 0;
                }
                return et === filterType;
            });
        }

        result.entries = entries;
        return result;
    }

    function resolveOfflineStatementFallback(customerId, filters) {
        var accountKey = (filters && filters.customer_account_id) || (filters && filters.currency_code) || null;
        var cached = getCachedCustomerStatement(customerId, accountKey);
        if (!cached) {
            var snap = getBootstrap();
            if (snap && Array.isArray(snap.customers)) {
                var found = snap.customers.find(function (c) {
                    return Number(c.id) === Number(customerId);
                });
                if (found) {
                    cached = buildStatementFromBootstrapCustomer(found, snap.regions, filters);
                }
            }
        }
        if (!cached) {
            return null;
        }
        return applyStatementTypeFilter(cached, filters);
    }

    function fetchCustomerStatement(customerId, filters) {
        var qs = buildQueryString(filters, ['customer_account_id', 'currency_code', 'type', 'from_date', 'to_date', 'per_page', 'page']);
        var cacheAccKey = (filters && filters.customer_account_id) || (filters && filters.currency_code) || null;
        var bypassCooldown = Boolean(filters && filters.bypassSlowCooldown);

        if ((typeof navigator !== 'undefined' && navigator.onLine === false) || (!bypassCooldown && isSlowCooldown())) {
            var offlinePayload = resolveOfflineStatementFallback(customerId, filters);
            if (offlinePayload) {
                return Promise.resolve({
                    ok: true,
                    isNetworkError: false,
                    isOfflineFallback: true,
                    isSlowFallback: isSlowCooldown(),
                    fromCache: true,
                    status: 200,
                    data: offlinePayload,
                    message: ''
                });
            }
        }

        var reqOpts = { method: 'GET', bypassSlowCooldown: bypassCooldown };
        if (filters && filters.signal) {
            reqOpts.signal = filters.signal;
        }
        if (filters && filters.timeoutMs) {
            reqOpts.timeoutMs = filters.timeoutMs;
        }

        return request('/customers/' + encodeURIComponent(String(customerId)) + '/statement' + qs, reqOpts).then(function (res) {
            if (res.ok && res.data) {
                if (!filters || (!filters.type && !filters.from_date && !filters.to_date)) {
                    setCachedCustomerStatement(customerId, res.data, cacheAccKey);
                    if (res.data.selected_account) {
                        setCachedCustomerStatement(customerId, res.data, res.data.selected_account.id);
                        setCachedCustomerStatement(customerId, res.data, res.data.selected_account.currency_code);
                    }
                }
                var snap = getBootstrap();
                if (snap && Array.isArray(snap.customers) && res.data.customer) {
                    var cid = Number(res.data.customer.id);
                    snap.customers = snap.customers.map(function (c) {
                        if (Number(c.id) !== cid) {
                            return c;
                        }
                        var nextCust = Object.assign({}, c, {
                            current_balance: res.data.customer.current_balance
                        });
                        if (Array.isArray(res.data.customer.accounts)) {
                            nextCust.accounts = res.data.customer.accounts;
                        } else if (Array.isArray(res.data.accounts)) {
                            nextCust.accounts = res.data.accounts;
                        }
                        if (!cacheAccKey && (!filters || !filters.type)) {
                            nextCust.total_debit = res.data.summary ? Number(res.data.summary.total_debit) : c.total_debit;
                            nextCust.total_credit = res.data.summary ? Number(res.data.summary.total_credit) : c.total_credit;
                            if (Array.isArray(res.data.entries)) {
                                nextCust.recent_ledger_entries = res.data.entries.slice(-30).reverse();
                            }
                        }
                        return nextCust;
                    });
                    safeSet(BOOTSTRAP_KEY, JSON.stringify(snap));
                }
                return res;
            }

            if (res.isNetworkError && !res.isAborted) {
                var fallbackData = resolveOfflineStatementFallback(customerId, filters);
                if (fallbackData) {
                    return {
                        ok: true,
                        isNetworkError: false,
                        isOfflineFallback: true,
                        isSlowFallback: Boolean(res.isTimeout || isSlowCooldown()),
                        fromCache: true,
                        status: 200,
                        data: fallbackData,
                        message: ''
                    };
                }
            }

            return res;
        });
    }

    function getCustomerStatement(customerId, filters) {
        return fetchCustomerStatement(customerId, filters);
    }

    function getCustodies() {
        return request('/custodies', { method: 'GET' });
    }

    function getCustodyPhotoBlob(custodyId) {
        var headers = {
            'Accept': 'image/*, application/json',
            'X-Requested-With': 'XMLHttpRequest'
        };
        var token = getToken();
        if (token) {
            headers['Authorization'] = 'Bearer ' + token;
        }

        return fetchWithTimeout(
            API_BASE + '/custodies/' + encodeURIComponent(String(custodyId)) + '/photo',
            {
                method: 'GET',
                headers: headers
            },
            WRITE_TIMEOUT_MS,
            null
        ).then(function (response) {
            if (!response.ok) {
                var err = new Error('تعذر تحميل صورة السند.');
                err.status = response.status;
                err.isNetworkError = false;
                throw err;
            }
            return response.blob();
        }).catch(function (err) {
            if (err && typeof err.status === 'number') {
                throw err;
            }
            var netErr = new Error('تعذر تحميل الصورة في وضع عدم الاتصال — يرجى الاتصال بالإنترنت والمحاولة مجدداً');
            netErr.isNetworkError = true;
            throw netErr;
        });
    }

    function createCustody(formDataOrJson) {
        return request('/custodies', {
            method: 'POST',
            body: formDataOrJson
        });
    }

    function getInvoices(filters) {
        var qs = buildQueryString(filters, ['customer_id', 'settlement_cycle_id', 'payment_type', 'current_cycle_only']);
        return request('/invoices' + qs, { method: 'GET' });
    }

    function getInvoice(invoiceId, opts) {
        var reqOpts = { method: 'GET' };
        if (opts && opts.timeoutMs) {
            reqOpts.timeoutMs = opts.timeoutMs;
        }
        if (opts && opts.signal) {
            reqOpts.signal = opts.signal;
        }
        if (opts && opts.bypassSlowCooldown) {
            reqOpts.bypassSlowCooldown = true;
        }
        return request('/invoices/' + encodeURIComponent(String(invoiceId)), reqOpts);
    }

    function createInvoice(invoicePayload) {
        return request('/invoices', {
            method: 'POST',
            body: invoicePayload
        });
    }

    function recordInvoicePrint(invoiceId) {
        return request('/invoices/' + encodeURIComponent(String(invoiceId)) + '/print', {
            method: 'POST'
        });
    }

    function getPayments(filters) {
        var qs = buildQueryString(filters, ['customer_id', 'settlement_cycle_id', 'invoice_id', 'current_cycle_only']);
        return request('/payments' + qs, { method: 'GET' });
    }

    function createPayment(paymentPayload) {
        return request('/payments', {
            method: 'POST',
            body: paymentPayload
        });
    }

    function recordPaymentPrint(paymentId) {
        return request('/payments/' + encodeURIComponent(String(paymentId)) + '/print', {
            method: 'POST'
        });
    }

    function getCustomerReturnableInvoices(customerId, params, opts) {
        var qs = buildQueryString(params || {}, ['q', 'only_returnable', 'currency', 'days', 'page', 'per_page', 'limit']);
        var reqOpts = { method: 'GET' };
        if (opts && opts.timeoutMs) {
            reqOpts.timeoutMs = opts.timeoutMs;
        }
        if (opts && opts.signal) {
            reqOpts.signal = opts.signal;
        }
        if (opts && opts.bypassSlowCooldown) {
            reqOpts.bypassSlowCooldown = true;
        }
        return request('/customers/' + encodeURIComponent(String(customerId)) + '/returnable-invoices' + qs, reqOpts);
    }

    function getReturns(filters) {
        var qs = buildQueryString(filters, ['customer_id', 'invoice_id', 'cycle_id', 'settlement_cycle_id', 'settlement_type', 'current_cycle_only']);
        return request('/returns' + qs, { method: 'GET' });
    }

    function createReturn(returnPayload) {
        return request('/returns', {
            method: 'POST',
            body: returnPayload
        });
    }

    function syncBatch(batchPayload) {
        return request('/sync', {
            method: 'POST',
            body: batchPayload
        }).then(function (res) {
            if (res.ok && res.data && res.data.bootstrap) {
                setBootstrap(res.data.bootstrap);
            }
            return res;
        });
    }

    window.JawasApi = {
        LOGIN_PATH: LOGIN_PATH,
        HOME_PATH: HOME_PATH,
        READ_TIMEOUT_MS: READ_TIMEOUT_MS,
        WRITE_TIMEOUT_MS: WRITE_TIMEOUT_MS,
        UPLOAD_TIMEOUT_MS: UPLOAD_TIMEOUT_MS,
        SLOW_COOLDOWN_MS: SLOW_COOLDOWN_MS,
        fetchWithTimeout: fetchWithTimeout,
        getNetworkQuality: getNetworkQuality,
        isSlowCooldown: isSlowCooldown,
        clearSlowCooldown: clearSlowCooldown,
        toWesternDigits: toWesternDigits,
        sanitizeLocalPhoneInput: sanitizeLocalPhoneInput,
        normalizeYemeniPhone: normalizeYemeniPhone,
        formatLocalPhone: formatLocalPhone,
        getToken: getToken,
        setToken: setToken,
        clearAuth: clearAuth,
        requireAuth: requireAuth,
        getDeviceId: getDeviceId,
        getBootstrap: getBootstrap,
        setBootstrap: setBootstrap,
        getCachedCustomerStatement: getCachedCustomerStatement,
        setCachedCustomerStatement: setCachedCustomerStatement,
        getLastSyncLabel: getLastSyncLabel,
        generateUuid: generateUuid,
        nowTimestamp: nowTimestamp,
        currencySymbol: currencySymbol,
        roundYerCashHalfDown: roundYerCashHalfDown,
        getBaseRate: getBaseRate,
        getRate: getRate,
        resolveStoredExchangeRate: resolveStoredExchangeRate,
        convertCurrency: convertCurrency,
        request: request,
        login: login,
        logout: logout,
        refreshBootstrap: refreshBootstrap,
        getCustomers: getCustomers,
        createCustomer: createCustomer,
        updateCustomer: updateCustomer,
        fetchCustomerStatement: fetchCustomerStatement,
        getCustomerStatement: getCustomerStatement,
        getCustodies: getCustodies,
        getCustodyPhotoBlob: getCustodyPhotoBlob,
        createCustody: createCustody,
        getInvoices: getInvoices,
        getInvoice: getInvoice,
        createInvoice: createInvoice,
        recordInvoicePrint: recordInvoicePrint,
        getPayments: getPayments,
        createPayment: createPayment,
        recordPaymentPrint: recordPaymentPrint,
        getCustomerReturnableInvoices: getCustomerReturnableInvoices,
        getReturns: getReturns,
        createReturn: createReturn,
        syncBatch: syncBatch
    };
})(window);
