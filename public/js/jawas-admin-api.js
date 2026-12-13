(function (window) {
    'use strict';

    var TOKEN_KEY = 'jawas_admin_token';
    var PROFILE_KEY = 'jawas_admin_profile';
    var API_BASE = '/api/v1/admin';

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

    function normalizeArabicText(text) {
        return toWesternDigits(text)
            .trim()
            .replace(/[\u064B-\u065F\u0670]/g, '')
            .replace(/[أإآ]/g, 'ا')
            .replace(/ة/g, 'ه')
            .replace(/ى/g, 'ي')
            .replace(/\s+/g, ' ')
            .toLowerCase();
    }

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
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
            var r = (Math.random() * 16) | 0;
            var v = c === 'x' ? r : (r & 0x3) | 0x8;
            return v.toString(16);
        });
    }

    /**
     * Format current timestamp in Asia/Aden (+03:00).
     */
    function nowAdenIso() {
        var now = new Date();
        var utcMs = now.getTime() + (now.getTimezoneOffset() * 60000);
        var aden = new Date(utcMs + (3 * 3600000));
        var pad = function (n) {
            return String(n).padStart(2, '0');
        };
        return aden.getUTCFullYear() + '-' +
            pad(aden.getUTCMonth() + 1) + '-' +
            pad(aden.getUTCDate()) + 'T' +
            pad(aden.getUTCHours()) + ':' +
            pad(aden.getUTCMinutes()) + ':' +
            pad(aden.getUTCSeconds()) + '+03:00';
    }

    /**
     * Format an ISO timestamp in Asia/Aden 12-hour Arabic format (DD/MM/YYYY • hh:mm صباحاً/مساءً).
     */
    function formatDateTime12h(isoStr) {
        if (!isoStr) {
            return '';
        }
        try {
            var d = new Date(isoStr);
            if (isNaN(d.getTime())) {
                return String(isoStr);
            }
            var parts = new Intl.DateTimeFormat('en-GB', {
                timeZone: 'Asia/Aden',
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                hourCycle: 'h23'
            }).formatToParts(d);
            var map = {};
            parts.forEach(function (p) {
                map[p.type] = p.value;
            });
            var h24 = Number(map.hour || '0');
            var period = h24 >= 12 ? 'مساءً' : 'صباحاً';
            var h12Num = h24 % 12;
            if (h12Num === 0) {
                h12Num = 12;
            }
            var h12 = String(h12Num).padStart(2, '0');
            return map.day + '/' + map.month + '/' + map.year + ' • ' + h12 + ':' + map.minute + ' ' + period;
        } catch (err) {
            return String(isoStr);
        }
    }

    function formatExchangeRate(rate) {
        var n = Number(rate);
        if (!isFinite(n)) {
            return '0.00';
        }
        return n.toFixed(2);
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

    function getStoredProfile() {
        try {
            var raw = safeGet(PROFILE_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch (err) {
            return null;
        }
    }

    function setStoredProfile(profile) {
        if (profile) {
            safeSet(PROFILE_KEY, JSON.stringify(profile));
        } else {
            safeRemove(PROFILE_KEY);
        }
    }

    function clearAuth() {
        safeRemove(TOKEN_KEY);
        safeRemove(PROFILE_KEY);
    }

    function extractFirstErrorMessage(payload, fallback) {
        if (payload && typeof payload.message === 'string' && payload.message.trim() !== '') {
            if (payload.errors && typeof payload.errors === 'object') {
                var keys = Object.keys(payload.errors);
                for (var i = 0; i < keys.length; i++) {
                    var arr = payload.errors[keys[i]];
                    if (Array.isArray(arr) && arr.length > 0 && typeof arr[0] === 'string') {
                        return arr[0];
                    }
                }
            }
            return payload.message;
        }
        return fallback || 'تعذر تنفيذ الطلب، يرجى التحقق والمحاولة مرة أخرى.';
    }

    function request(method, path, body, options) {
        options = options || {};
        var headers = {
            'Accept': 'application/json'
        };

        var token = getToken();
        if (token && !options.skipAuth) {
            headers['Authorization'] = 'Bearer ' + token;
        }

        var fetchOpts = {
            method: method,
            headers: headers
        };

        if (body !== undefined && body !== null) {
            headers['Content-Type'] = 'application/json';
            fetchOpts.body = JSON.stringify(body);
        }

        return fetch(API_BASE + path, fetchOpts)
            .then(function (response) {
                return response.text().then(function (text) {
                    var json = null;
                    try {
                        json = text ? JSON.parse(text) : null;
                    } catch (err) {
                        json = null;
                    }

                    if ((response.status === 401 || response.status === 403) && !options.skipAuthRedirect) {
                        if (response.status === 401 || (json && json.message && String(json.message).indexOf('موقوف') !== -1)) {
                            clearAuth();
                            window.dispatchEvent(new CustomEvent('jawas-admin:auth-expired', {
                                detail: { message: json ? json.message : 'انتهت صلاحية الجلسة.' }
                            }));
                        }
                    }

                    var ok = response.ok && json && json.success !== false;
                    return {
                        ok: Boolean(ok),
                        status: response.status,
                        isNetworkError: false,
                        message: extractFirstErrorMessage(json, response.ok ? '' : 'تعذر تنفيذ العملية.'),
                        errors: (json && json.errors) ? json.errors : {},
                        data: json && json.data !== undefined ? json.data : null,
                        raw: json
                    };
                });
            })
            .catch(function () {
                return {
                    ok: false,
                    status: 0,
                    isNetworkError: true,
                    message: 'أنت غير متصل بالإنترنت حالياً.',
                    errors: {},
                    data: null
                };
            });
    }

    window.JawasAdminApi = {
        getToken: getToken,
        setToken: setToken,
        clearAuth: clearAuth,
        getStoredProfile: getStoredProfile,
        setStoredProfile: setStoredProfile,
        toWesternDigits: toWesternDigits,
        normalizeArabicText: normalizeArabicText,
        sanitizeLocalPhoneInput: sanitizeLocalPhoneInput,
        normalizeYemeniPhone: normalizeYemeniPhone,
        formatLocalPhone: formatLocalPhone,
        generateUuid: generateUuid,
        nowAdenIso: nowAdenIso,
        formatDateTime: formatDateTime12h,

        login: function (identifier, password) {
            return request('POST', '/auth/login', {
                identifier: identifier,
                password: password,
                device_name: 'admin-pwa'
            }, { skipAuth: true, skipAuthRedirect: true }).then(function (res) {
                if (res.ok && res.data && res.data.token) {
                    setToken(res.data.token);
                    if (res.data.admin) {
                        setStoredProfile(res.data.admin);
                    }
                }
                return res;
            });
        },

        logout: function () {
            return request('POST', '/auth/logout', {}).then(function (res) {
                clearAuth();
                return res;
            }).catch(function () {
                clearAuth();
                return { ok: true, status: 200 };
            });
        },

        me: function () {
            return request('GET', '/auth/me');
        },

        fetchBootstrap: function () {
            return request('GET', '/bootstrap');
        },

        createRegion: function (payload) {
            return request('POST', '/regions', payload);
        },

        updateRegion: function (regionId, payload) {
            return request('PUT', '/regions/' + encodeURIComponent(String(regionId)), payload);
        },

        toggleRegion: function (regionId) {
            return request('PATCH', '/regions/' + encodeURIComponent(String(regionId)) + '/toggle', {
                device_created_at: nowAdenIso()
            });
        },

        createDistributor: function (payload) {
            return request('POST', '/distributors', payload);
        },

        fetchDistributorProfile: function (distId) {
            return request('GET', '/distributors/' + encodeURIComponent(String(distId)) + '/profile');
        },

        updateDistributor: function (distId, payload) {
            return request('PUT', '/distributors/' + encodeURIComponent(String(distId)), payload);
        },

        toggleDistributor: function (distId) {
            return request('PATCH', '/distributors/' + encodeURIComponent(String(distId)) + '/toggle', {
                device_created_at: nowAdenIso()
            });
        },

        assignDistributorRegions: function (distId, regionIds) {
            return request('PUT', '/distributors/' + encodeURIComponent(String(distId)) + '/regions', {
                region_ids: regionIds,
                device_created_at: nowAdenIso()
            });
        },

        resetDistributorDevice: function (distId) {
            return request('POST', '/distributors/' + encodeURIComponent(String(distId)) + '/reset-device', {
                device_created_at: nowAdenIso()
            });
        },

        fetchProducts: function () {
            return request('GET', '/products');
        },

        createProduct: function (payload) {
            return request('POST', '/products', payload);
        },

        updateProduct: function (productId, payload) {
            return request('PUT', '/products/' + encodeURIComponent(String(productId)), payload);
        },

        toggleProduct: function (productId) {
            return request('PATCH', '/products/' + encodeURIComponent(String(productId)) + '/toggle', {
                device_created_at: nowAdenIso()
            });
        },

        fetchCurrencies: function () {
            return request('GET', '/currencies');
        },

        updateCurrency: function (currencyCode, payload) {
            return request('PUT', '/currencies/' + encodeURIComponent(String(currencyCode)), payload);
        },

        fetchCycles: function (params) {
            var q = [];
            if (params && params.status) {
                q.push('status=' + encodeURIComponent(String(params.status)));
            }
            if (params && params.distributor_id) {
                q.push('distributor_id=' + encodeURIComponent(String(params.distributor_id)));
            }
            var suffix = q.length > 0 ? '?' + q.join('&') : '';
            return request('GET', '/cycles' + suffix);
        },

        fetchCycleDetail: function (cycleId) {
            return request('GET', '/cycles/' + encodeURIComponent(String(cycleId)));
        },

        openCycle: function (payload) {
            return request('POST', '/cycles/open', payload);
        },

        closeCycle: function (cycleId, payload) {
            return request('POST', '/cycles/' + encodeURIComponent(String(cycleId)) + '/close', payload);
        },

        fetchCustodyPhotoBlobUrl: function (custodyId) {
            var headers = { 'Accept': 'image/*, application/json' };
            var token = getToken();
            if (token) {
                headers['Authorization'] = 'Bearer ' + token;
            }
            return fetch(API_BASE + '/custodies/' + encodeURIComponent(String(custodyId)) + '/photo', {
                method: 'GET',
                headers: headers
            }).then(function (response) {
                if (!response.ok) {
                    return { ok: false, status: response.status, message: 'صورة الفاتورة غير متوفرة حالياً.' };
                }
                return response.blob().then(function (blob) {
                    return { ok: true, objectUrl: URL.createObjectURL(blob) };
                });
            }).catch(function () {
                return { ok: false, isNetworkError: true, message: 'تعذر تحميل الصورة في وضع عدم الاتصال.' };
            });
        },

        fetchCustomers: function (params) {
            var q = [];
            if (params) {
                ['search', 'region_id', 'balance_status', 'is_active'].forEach(function (k) {
                    if (params[k] !== undefined && params[k] !== null && String(params[k]).trim() !== '') {
                        q.push(k + '=' + encodeURIComponent(String(params[k])));
                    }
                });
            }
            return request('GET', '/customers' + (q.length > 0 ? '?' + q.join('&') : ''));
        },

        createCustomer: function (payload) {
            return request('POST', '/customers', payload);
        },

        updateCustomer: function (customerId, payload) {
            return request('PUT', '/customers/' + encodeURIComponent(String(customerId)), payload);
        },

        toggleCustomer: function (customerId, payload) {
            return request('PATCH', '/customers/' + encodeURIComponent(String(customerId)) + '/toggle', payload || {});
        },

        fetchCustomerStatement: function (customerId, params) {
            var q = [];
            if (params) {
                ['customer_account_id', 'currency_code', 'from_date', 'to_date', 'type', 'per_page', 'page'].forEach(function (k) {
                    if (params[k] !== undefined && params[k] !== null && String(params[k]).trim() !== '') {
                        q.push(k + '=' + encodeURIComponent(String(params[k])));
                    }
                });
            }
            return request('GET', '/customers/' + encodeURIComponent(String(customerId)) + '/statement' + (q.length > 0 ? '?' + q.join('&') : ''));
        },

        openCustomerAccount: function (customerId, payload) {
            return request('POST', '/customers/' + encodeURIComponent(String(customerId)) + '/accounts', payload);
        },

        recordOfficePayment: function (customerId, payload) {
            return request('POST', '/customers/' + encodeURIComponent(String(customerId)) + '/office-payment', payload);
        },

        fetchInvoices: function (params) {
            var q = [];
            if (params) {
                ['distributor_id', 'region_id', 'payment_type', 'currency_code', 'reprinted_only', 'date_from', 'date_to', 'search', 'per_page', 'page'].forEach(function (k) {
                    if (params[k] !== undefined && params[k] !== null && String(params[k]).trim() !== '' && params[k] !== false) {
                        q.push(k + '=' + encodeURIComponent(String(params[k])));
                    }
                });
            }
            return request('GET', '/invoices' + (q.length > 0 ? '?' + q.join('&') : ''));
        },

        fetchInvoiceDetail: function (invoiceId) {
            return request('GET', '/invoices/' + encodeURIComponent(String(invoiceId)));
        },

        fetchPayments: function (params) {
            var q = [];
            if (params) {
                ['distributor_id', 'region_id', 'currency_code', 'reprinted_only', 'date_from', 'date_to', 'search', 'per_page', 'page'].forEach(function (k) {
                    if (params[k] !== undefined && params[k] !== null && String(params[k]).trim() !== '' && params[k] !== false) {
                        q.push(k + '=' + encodeURIComponent(String(params[k])));
                    }
                });
            }
            return request('GET', '/payments' + (q.length > 0 ? '?' + q.join('&') : ''));
        },

        fetchPaymentDetail: function (paymentId) {
            return request('GET', '/payments/' + encodeURIComponent(String(paymentId)));
        },

        fetchAuditLogs: function (params) {
            var q = [];
            if (params) {
                ['search', 'action', 'severity', 'user_id', 'date_from', 'date_to', 'per_page', 'page'].forEach(function (k) {
                    if (params[k] !== undefined && params[k] !== null && String(params[k]).trim() !== '') {
                        q.push(k + '=' + encodeURIComponent(String(params[k])));
                    }
                });
            }
            return request('GET', '/audit-logs' + (q.length > 0 ? '?' + q.join('&') : ''));
        },

        exportCsv: function (filename, headers, rows) {
            var escapeCell = function (val) {
                if (val === null || val === undefined) {
                    return '""';
                }
                var s = String(val).replace(/\r\n|\r|\n/g, ' ');
                return '"' + s.replace(/"/g, '""') + '"';
            };
            var lines = [];
            lines.push(headers.map(escapeCell).join(','));
            (rows || []).forEach(function (row) {
                lines.push((row || []).map(escapeCell).join(','));
            });
            var csvContent = '\uFEFF' + lines.join('\r\n');
            var blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            var url = URL.createObjectURL(blob);
            var link = document.createElement('a');
            link.href = url;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            setTimeout(function () {
                URL.revokeObjectURL(url);
            }, 1000);
        },

        syncBatch: function (operations, includeBootstrap) {
            return request('POST', '/sync', {
                include_bootstrap: includeBootstrap !== false,
                operations: operations || []
            });
        },

        createDistributorClearance: function (distributorId, payload) {
            return request('POST', '/distributors/' + encodeURIComponent(String(distributorId)) + '/clearances', payload);
        },

        deleteDistributorClearance: function (distributorId, clearanceId) {
            return request('DELETE', '/distributors/' + encodeURIComponent(String(distributorId)) + '/clearances/' + encodeURIComponent(String(clearanceId)));
        },

        formatDateTime12h: formatDateTime12h,
        formatExchangeRate: formatExchangeRate
    };
})(window);
