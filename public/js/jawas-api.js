(function (window) {
    'use strict';

    var TOKEN_KEY = 'jawas_token';
    var BOOTSTRAP_KEY = 'jawas_bootstrap';
    var DEVICE_ID_KEY = 'jawas_device_id';
    var LAST_SYNC_KEY = 'jawas_last_sync_label';
    var LOGIN_PATH = '/app/login';
    var HOME_PATH = '/app';
    var API_BASE = '/api/v1/distributor';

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
        var d = new Date();
        var pad = function (n) {
            return String(n).padStart(2, '0');
        };

        return (
            d.getFullYear() + '-' +
            pad(d.getMonth() + 1) + '-' +
            pad(d.getDate()) + ' ' +
            pad(d.getHours()) + ':' +
            pad(d.getMinutes()) + ':' +
            pad(d.getSeconds())
        );
    }

    function formatArabicTimeLabel(dateObj) {
        var d = dateObj || new Date();
        var hours = d.getHours();
        var mins = String(d.getMinutes()).padStart(2, '0');
        var suffix = hours >= 12 ? 'م' : 'ص';
        var h12 = hours % 12 || 12;
        return h12 + ':' + mins + ' ' + suffix;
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
        return request('/auth/login', {
            method: 'POST',
            skipAuthRedirect: true,
            body: {
                phone: String(phone || '').trim(),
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

    function getCustomers(filters) {
        var params = new URLSearchParams();
        var f = filters || {};

        if (f.region_id !== undefined && f.region_id !== null && String(f.region_id) !== '') {
            params.set('region_id', String(f.region_id));
        }
        if (f.search !== undefined && f.search !== null && String(f.search).trim() !== '') {
            params.set('search', String(f.search).trim());
        }
        if (f.has_debt) {
            params.set('has_debt', '1');
        }

        var qs = params.toString();
        return request('/customers' + (qs ? '?' + qs : ''), { method: 'GET' }).then(function (res) {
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
                    setBootstrap(snap);
                }
            }
            return res;
        });
    }

    function getCustodies() {
        return request('/custodies', { method: 'GET' });
    }

    function createCustody(formData) {
        return request('/custodies', {
            method: 'POST',
            body: formData
        });
    }

    window.JawasApi = {
        LOGIN_PATH: LOGIN_PATH,
        HOME_PATH: HOME_PATH,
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
        getCustodies: getCustodies,
        createCustody: createCustody
    };
})(window);
