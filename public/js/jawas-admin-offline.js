(function (window) {
    'use strict';

    var DB_NAME = 'jawas_admin_db_v1';
    var DB_VERSION = 1;
    var SNAPSHOT_STORE = 'snapshots';
    var OUTBOX_STORE = 'outbox';
    var LS_SNAPSHOT_KEY = 'jawas_admin_snapshot_fallback_v1';
    var LS_OUTBOX_KEY = 'jawas_admin_outbox_fallback_v1';

    var dbPromise = null;
    var activeSyncPromise = null;

    function openDb() {
        if (dbPromise) {
            return dbPromise;
        }

        dbPromise = new Promise(function (resolve) {
            if (!('indexedDB' in window)) {
                resolve(null);
                return;
            }

            try {
                var req = window.indexedDB.open(DB_NAME, DB_VERSION);

                req.onupgradeneeded = function (event) {
                    var db = event.target.result;

                    if (!db.objectStoreNames.contains(SNAPSHOT_STORE)) {
                        db.createObjectStore(SNAPSHOT_STORE, { keyPath: 'key' });
                    }

                    var outboxStore;
                    if (!db.objectStoreNames.contains(OUTBOX_STORE)) {
                        outboxStore = db.createObjectStore(OUTBOX_STORE, { keyPath: 'client_uuid' });
                    } else {
                        outboxStore = event.target.transaction.objectStore(OUTBOX_STORE);
                    }

                    if (!outboxStore.indexNames.contains('created_at')) {
                        outboxStore.createIndex('created_at', 'created_at', { unique: false });
                    }
                    if (!outboxStore.indexNames.contains('status')) {
                        outboxStore.createIndex('status', 'status', { unique: false });
                    }
                };

                req.onsuccess = function (event) {
                    resolve(event.target.result);
                };

                req.onerror = function () {
                    resolve(null);
                };
            } catch (err) {
                resolve(null);
            }
        });

        return dbPromise;
    }

    function lsRead(key, fallback) {
        try {
            var raw = window.localStorage.getItem(key);
            return raw ? JSON.parse(raw) : fallback;
        } catch (err) {
            return fallback;
        }
    }

    function lsWrite(key, value) {
        try {
            window.localStorage.setItem(key, JSON.stringify(value));
        } catch (err) {}
    }

    function notifyOutboxChanged() {
        window.dispatchEvent(new CustomEvent('jawas-admin:outbox-changed'));
    }

    function notifySnapshotChanged(snapshot) {
        window.dispatchEvent(new CustomEvent('jawas-admin:snapshot-updated', { detail: snapshot }));
    }

    function normalizeSnapshot(snapshot) {
        if (!snapshot || typeof snapshot !== 'object') {
            return null;
        }
        var charts = snapshot.charts && typeof snapshot.charts === 'object' ? snapshot.charts : {};
        var otherSummary = charts.other_debt_summary && typeof charts.other_debt_summary === 'object' ? charts.other_debt_summary : {};
        var topDebtorsByCurr = (charts.top_debtors_by_currency && typeof charts.top_debtors_by_currency === 'object' && !Array.isArray(charts.top_debtors_by_currency))
            ? charts.top_debtors_by_currency
            : ((snapshot.top_debtors_by_currency && typeof snapshot.top_debtors_by_currency === 'object' && !Array.isArray(snapshot.top_debtors_by_currency))
                ? snapshot.top_debtors_by_currency
                : {});
        var otherDebtorsByCurr = (charts.other_debtors_by_currency && typeof charts.other_debtors_by_currency === 'object' && !Array.isArray(charts.other_debtors_by_currency))
            ? charts.other_debtors_by_currency
            : ((snapshot.other_debtors_by_currency && typeof snapshot.other_debtors_by_currency === 'object' && !Array.isArray(snapshot.other_debtors_by_currency))
                ? snapshot.other_debtors_by_currency
                : {});
        var totalDebtByCurr = (charts.total_debt_by_currency && typeof charts.total_debt_by_currency === 'object' && !Array.isArray(charts.total_debt_by_currency))
            ? charts.total_debt_by_currency
            : ((snapshot.total_debt_by_currency && typeof snapshot.total_debt_by_currency === 'object' && !Array.isArray(snapshot.total_debt_by_currency))
                ? snapshot.total_debt_by_currency
                : {});
        return Object.assign({}, snapshot, {
            kpis: snapshot.kpis || {},
            top_debtors_by_currency: topDebtorsByCurr,
            other_debtors_by_currency: otherDebtorsByCurr,
            total_debt_by_currency: totalDebtByCurr,
            charts: {
                sales_vs_collections_7d: Array.isArray(charts.sales_vs_collections_7d) ? charts.sales_vs_collections_7d : [],
                debt_by_region: Array.isArray(charts.debt_by_region) ? charts.debt_by_region : [],
                top_debt_customers: Array.isArray(charts.top_debt_customers) ? charts.top_debt_customers : [],
                other_debt_summary: {
                    customers_count: Number(otherSummary.customers_count) || 0,
                    total_debt_yer: Number(otherSummary.total_debt_yer) || 0,
                    percentage: Number(otherSummary.percentage) || 0
                },
                top_debtors_by_currency: topDebtorsByCurr,
                other_debtors_by_currency: otherDebtorsByCurr,
                total_debt_by_currency: totalDebtByCurr
            },
            longest_open_cycles: Array.isArray(snapshot.longest_open_cycles) ? snapshot.longest_open_cycles : [],
            recent_invoices: Array.isArray(snapshot.recent_invoices) ? snapshot.recent_invoices : [],
            recent_payments: Array.isArray(snapshot.recent_payments) ? snapshot.recent_payments : [],
            categories: Array.isArray(snapshot.categories) ? snapshot.categories : [],
            customers: Array.isArray(snapshot.customers) ? snapshot.customers : [],
            products: Array.isArray(snapshot.products) ? snapshot.products : [],
            currencies: Array.isArray(snapshot.currencies) ? snapshot.currencies : [],
            settlement_cycles: Array.isArray(snapshot.settlement_cycles) ? snapshot.settlement_cycles : [],
            regions: Array.isArray(snapshot.regions) ? snapshot.regions : [],
            distributors: Array.isArray(snapshot.distributors) ? snapshot.distributors : [],
            recent_activity: Array.isArray(snapshot.recent_activity) ? snapshot.recent_activity : [],
            audit_logs: Array.isArray(snapshot.audit_logs) ? snapshot.audit_logs : []
        });
    }

    function saveSnapshot(snapshot) {
        snapshot = normalizeSnapshot(snapshot);
        if (!snapshot) {
            return Promise.resolve();
        }
        var record = {
            key: 'latest',
            data: snapshot,
            saved_at: new Date().toISOString()
        };
        lsWrite(LS_SNAPSHOT_KEY, snapshot);

        return openDb().then(function (db) {
            if (!db) {
                notifySnapshotChanged(snapshot);
                return;
            }
            return new Promise(function (resolve) {
                try {
                    var tx = db.transaction(SNAPSHOT_STORE, 'readwrite');
                    tx.objectStore(SNAPSHOT_STORE).put(record);
                    tx.oncomplete = function () {
                        notifySnapshotChanged(snapshot);
                        resolve();
                    };
                    tx.onerror = function () {
                        notifySnapshotChanged(snapshot);
                        resolve();
                    };
                } catch (err) {
                    resolve();
                }
            });
        });
    }

    function getSnapshot() {
        return openDb().then(function (db) {
            if (!db) {
                return normalizeSnapshot(lsRead(LS_SNAPSHOT_KEY, null));
            }
            return new Promise(function (resolve) {
                try {
                    var tx = db.transaction(SNAPSHOT_STORE, 'readonly');
                    var req = tx.objectStore(SNAPSHOT_STORE).get('latest');
                    req.onsuccess = function () {
                        var res = req.result;
                        resolve(normalizeSnapshot(res && res.data ? res.data : lsRead(LS_SNAPSHOT_KEY, null)));
                    };
                    req.onerror = function () {
                        resolve(normalizeSnapshot(lsRead(LS_SNAPSHOT_KEY, null)));
                    };
                } catch (err) {
                    resolve(normalizeSnapshot(lsRead(LS_SNAPSHOT_KEY, null)));
                }
            });
        });
    }

    function getOutbox() {
        return openDb().then(function (db) {
            if (!db) {
                return sortOutbox(lsRead(LS_OUTBOX_KEY, []));
            }
            return new Promise(function (resolve) {
                try {
                    var tx = db.transaction(OUTBOX_STORE, 'readonly');
                    var req = tx.objectStore(OUTBOX_STORE).getAll();
                    req.onsuccess = function () {
                        resolve(sortOutbox(req.result || []));
                    };
                    req.onerror = function () {
                        resolve(sortOutbox(lsRead(LS_OUTBOX_KEY, [])));
                    };
                } catch (err) {
                    resolve(sortOutbox(lsRead(LS_OUTBOX_KEY, [])));
                }
            });
        });
    }

    function sortOutbox(items) {
        return (items || []).slice().sort(function (a, b) {
            return String(a.created_at || '').localeCompare(String(b.created_at || ''));
        });
    }

    function persistOutboxList(items) {
        lsWrite(LS_OUTBOX_KEY, sortOutbox(items));
    }

    function putOutboxItem(item) {
        return openDb().then(function (db) {
            var current = lsRead(LS_OUTBOX_KEY, []).filter(function (x) {
                return x.client_uuid !== item.client_uuid;
            });
            current.push(item);
            persistOutboxList(current);

            if (!db) {
                notifyOutboxChanged();
                return item;
            }
            return new Promise(function (resolve) {
                try {
                    var tx = db.transaction(OUTBOX_STORE, 'readwrite');
                    tx.objectStore(OUTBOX_STORE).put(item);
                    tx.oncomplete = function () {
                        notifyOutboxChanged();
                        resolve(item);
                    };
                    tx.onerror = function () {
                        notifyOutboxChanged();
                        resolve(item);
                    };
                } catch (err) {
                    notifyOutboxChanged();
                    resolve(item);
                }
            });
        });
    }

    function removeOutboxItems(uuids) {
        if (!uuids || uuids.length === 0) {
            return Promise.resolve();
        }
        var set = {};
        uuids.forEach(function (u) {
            set[String(u)] = true;
        });

        var current = lsRead(LS_OUTBOX_KEY, []).filter(function (x) {
            return !set[String(x.client_uuid)];
        });
        persistOutboxList(current);

        return openDb().then(function (db) {
            if (!db) {
                notifyOutboxChanged();
                return;
            }
            return new Promise(function (resolve) {
                try {
                    var tx = db.transaction(OUTBOX_STORE, 'readwrite');
                    var store = tx.objectStore(OUTBOX_STORE);
                    uuids.forEach(function (uuid) {
                        store.delete(uuid);
                    });
                    tx.oncomplete = function () {
                        notifyOutboxChanged();
                        resolve();
                    };
                    tx.onerror = function () {
                        notifyOutboxChanged();
                        resolve();
                    };
                } catch (err) {
                    notifyOutboxChanged();
                    resolve();
                }
            });
        });
    }

    function enqueueOperation(actionType, payload, summaryLabel, existingUuid) {
        var clientUuid = existingUuid || (window.JawasAdminApi ? window.JawasAdminApi.generateUuid() : String(Date.now()));
        var deviceCreatedAt = window.JawasAdminApi ? window.JawasAdminApi.nowAdenIso() : new Date().toISOString();

        var item = {
            client_uuid: clientUuid,
            action_type: actionType,
            payload: payload || {},
            summary_label: summaryLabel || actionType,
            device_created_at: deviceCreatedAt,
            created_at: new Date().toISOString(),
            status: 'pending',
            error_message: ''
        };

        return putOutboxItem(item);
    }

    function markItemFailed(item, errorMessage) {
        var updated = Object.assign({}, item, {
            status: 'failed',
            error_message: errorMessage || 'تعذر تنفيذ العملية.'
        });
        return putOutboxItem(updated);
    }

    function retryFailedItem(clientUuid) {
        return getOutbox().then(function (items) {
            var found = items.find(function (i) {
                return i.client_uuid === clientUuid;
            });
            if (!found) {
                return null;
            }
            var reset = Object.assign({}, found, { status: 'pending', error_message: '' });
            return putOutboxItem(reset).then(function () {
                return flushOutbox();
            });
        });
    }

    function clearAllData() {
        try {
            window.localStorage.removeItem(LS_SNAPSHOT_KEY);
            window.localStorage.removeItem(LS_OUTBOX_KEY);
        } catch (err) {}

        return openDb().then(function (db) {
            if (!db) {
                notifyOutboxChanged();
                return;
            }
            return new Promise(function (resolve) {
                try {
                    var tx = db.transaction([SNAPSHOT_STORE, OUTBOX_STORE], 'readwrite');
                    tx.objectStore(SNAPSHOT_STORE).clear();
                    tx.objectStore(OUTBOX_STORE).clear();
                    tx.oncomplete = function () {
                        notifyOutboxChanged();
                        resolve();
                    };
                    tx.onerror = function () {
                        resolve();
                    };
                } catch (err) {
                    resolve();
                }
            });
        });
    }

    function flushOutbox(forceAll) {
        if (activeSyncPromise) {
            return activeSyncPromise;
        }

        if (!window.JawasAdminApi || !window.JawasAdminApi.getToken()) {
            return Promise.resolve({ ok: false, skipped: true });
        }

        if (typeof navigator !== 'undefined' && navigator.onLine === false) {
            return Promise.resolve({ ok: false, offline: true });
        }

        activeSyncPromise = getOutbox().then(function (items) {
            var toSync = forceAll
                ? items
                : items.filter(function (i) {
                    return i.status === 'pending';
                });

            if (toSync.length === 0) {
                activeSyncPromise = null;
                return { ok: true, synced: 0, duplicate: 0, failed: 0 };
            }

            var ops = toSync.map(function (i) {
                return {
                    client_uuid: i.client_uuid,
                    action_type: i.action_type,
                    payload: i.payload || {},
                    device_created_at: i.device_created_at
                };
            });

            return window.JawasAdminApi.syncBatch(ops, true).then(function (res) {
                if (!res.ok || !res.data) {
                    activeSyncPromise = null;
                    return { ok: false, isNetworkError: res.isNetworkError, message: res.message };
                }

                var results = Array.isArray(res.data.results) ? res.data.results : [];
                var removeIds = [];
                var failedUpdates = [];
                var itemMap = {};

                toSync.forEach(function (orig) {
                    itemMap[orig.client_uuid] = orig;
                });

                results.forEach(function (r) {
                    if (r.status === 'synced' || r.status === 'duplicate') {
                        removeIds.push(r.client_uuid);
                    } else if (r.status === 'failed' && itemMap[r.client_uuid]) {
                        failedUpdates.push(markItemFailed(itemMap[r.client_uuid], r.message));
                    }
                });

                return Promise.all([
                    removeOutboxItems(removeIds),
                    Promise.all(failedUpdates),
                    res.data.bootstrap ? saveSnapshot(res.data.bootstrap) : Promise.resolve()
                ]).then(function () {
                    activeSyncPromise = null;
                    var summary = res.data.summary || { synced: 0, duplicate: 0, failed: 0 };
                    window.dispatchEvent(new CustomEvent('jawas-admin:sync-completed', { detail: summary }));
                    return {
                        ok: true,
                        synced: summary.synced || 0,
                        duplicate: summary.duplicate || 0,
                        failed: summary.failed || 0,
                        bootstrap: res.data.bootstrap || null
                    };
                });
            });
        }).catch(function () {
            activeSyncPromise = null;
            return { ok: false, isNetworkError: true };
        });

        return activeSyncPromise;
    }

    window.addEventListener('online', function () {
        flushOutbox(false);
    });

    window.JawasAdminOffline = {
        DB_NAME: DB_NAME,
        saveSnapshot: saveSnapshot,
        getSnapshot: getSnapshot,
        getOutbox: getOutbox,
        enqueueOperation: enqueueOperation,
        removeOperation: function (uuid) {
            return removeOutboxItems([uuid]);
        },
        retryFailedItem: retryFailedItem,
        flushOutbox: flushOutbox,
        clearAllData: clearAllData
    };
})(window);
