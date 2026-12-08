(function (window) {
    'use strict';

    var TOKEN_KEY = 'jawas_token';
    var BOOTSTRAP_KEY = 'jawas_bootstrap';
    var DEVICE_ID_KEY = 'jawas_device_id';
    var LAST_SYNC_KEY = 'jawas_last_sync_label';
    var LOGIN_PATH = '/app/login';
    var HOME_PATH = '/app';
    var API_BASE = '/api/v1/distributor';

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

    function setBootstrap(payload) {
        if (!payload) {
            safeRemove(BOOTSTRAP_KEY);
            return;
        }
        safeSet(BOOTSTRAP_KEY, JSON.stringify(payload));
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
        safeRemove(LAST_SYNC_KEY);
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

        return window.fetch(url, {
            method: method,
            headers: headers,
            body: method === 'GET' || method === 'HEAD' ? undefined : body
        }).then(function (response) {
            return response.text().then(function (rawText) {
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
                    status: response.status,
                    payload: json,
                    data: json && json.data !== undefined ? json.data : null,
                    message: response.ok
                        ? ((json && json.message) || '')
                        : extractErrorMessage(json, response.status),
                    errors: (json && json.errors) || {},
                    errorList: validationList
                };
            });
        }).catch(function () {
            return {
                ok: false,
                isNetworkError: true,
                status: 0,
                payload: null,
                data: null,
                message: 'تعذر الاتصال بالخادم. تحقق من اتصال الإنترنت وحاول مرة أخرى.',
                errors: {},
                errorList: []
            };
        });
    }

    function refreshBootstrap() {
        return request('/bootstrap', { method: 'GET' }).then(function (res) {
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

    function getCustomers(filters) {
        var qs = buildQueryString(filters, ['region_id', 'search', 'has_debt']);
        return request('/customers' + qs, { method: 'GET' }).then(function (res) {
            if (res.ok && Array.isArray(res.data) && !qs) {
                var snap = getBootstrap();
                if (snap) {
                    snap.customers = res.data;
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

    function getCustomerStatement(customerId, filters) {
        var qs = buildQueryString(filters, ['type', 'from_date', 'to_date', 'per_page', 'page']);
        return request('/customers/' + encodeURIComponent(String(customerId)) + '/statement' + qs, {
            method: 'GET'
        });
    }

    function getCustodies() {
        return request('/custodies', { method: 'GET' });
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

    function getInvoice(invoiceId) {
        return request('/invoices/' + encodeURIComponent(String(invoiceId)), { method: 'GET' });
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
        getLastSyncLabel: getLastSyncLabel,
        generateUuid: generateUuid,
        nowTimestamp: nowTimestamp,
        request: request,
        login: login,
        logout: logout,
        refreshBootstrap: refreshBootstrap,
        getCustomers: getCustomers,
        createCustomer: createCustomer,
        updateCustomer: updateCustomer,
        getCustomerStatement: getCustomerStatement,
        getCustodies: getCustodies,
        createCustody: createCustody,
        getInvoices: getInvoices,
        getInvoice: getInvoice,
        createInvoice: createInvoice,
        recordInvoicePrint: recordInvoicePrint,
        getPayments: getPayments,
        createPayment: createPayment,
        recordPaymentPrint: recordPaymentPrint,
        syncBatch: syncBatch
    };
})(window);
