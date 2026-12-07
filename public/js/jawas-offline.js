(function (window) {
    'use strict';

    var DB_NAME = 'jawas_sales_db';
    var DB_VERSION = 1;
    var STORE_NAME = 'outbox';
    var ENTITY_PRIORITY = {
        customer: 1,
        custody: 2,
        invoice: 3,
        payment: 4
    };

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
                    var store;

                    if (!db.objectStoreNames.contains(STORE_NAME)) {
                        store = db.createObjectStore(STORE_NAME, { keyPath: 'client_uuid' });
                    } else {
                        store = event.target.transaction.objectStore(STORE_NAME);
                    }

                    if (!store.indexNames.contains('created_at')) {
                        store.createIndex('created_at', 'created_at', { unique: false });
                    }
                    if (!store.indexNames.contains('status')) {
                        store.createIndex('status', 'status', { unique: false });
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

    function notifyOutboxChanged() {
        window.dispatchEvent(new CustomEvent('jawas:outbox-changed'));
    }

    function sortOutboxItems(items) {
        return (items || []).slice().sort(function (a, b) {
            var rankA = ENTITY_PRIORITY[a.entity_type] || 99;
            var rankB = ENTITY_PRIORITY[b.entity_type] || 99;

            if (rankA !== rankB) {
                return rankA - rankB;
            }

            return String(a.created_at || '').localeCompare(String(b.created_at || ''));
        });
    }

    function getAll() {
        return openDb().then(function (db) {
            if (!db) {
                return [];
            }

            return new Promise(function (resolve) {
                try {
                    var tx = db.transaction(STORE_NAME, 'readonly');
                    var req = tx.objectStore(STORE_NAME).getAll();
                    req.onsuccess = function () {
                        resolve(sortOutboxItems(req.result || []));
                    };
                    req.onerror = function () {
                        resolve([]);
                    };
                } catch (err) {
                    resolve([]);
                }
            });
        });
    }

    function enqueue(entityType, clientUuid, payload, meta) {
        var record = {
            client_uuid: clientUuid,
            entity_type: entityType,
            payload: payload,
            meta: meta || {},
            status: 'pending',
            error_message: null,
            created_at: new Date().toISOString()
        };

        return openDb().then(function (db) {
            if (!db) {
                return record;
            }

            return new Promise(function (resolve, reject) {
                try {
                    var tx = db.transaction(STORE_NAME, 'readwrite');
                    tx.objectStore(STORE_NAME).put(record);
                    tx.oncomplete = function () {
                        notifyOutboxChanged();
                        resolve(record);
                    };
                    tx.onerror = function (err) {
                        reject(err);
                    };
                } catch (err) {
                    reject(err);
                }
            });
        });
    }

    function updateStatus(clientUuid, status, errorMessage) {
        return openDb().then(function (db) {
            if (!db) {
                return null;
            }

            return new Promise(function (resolve) {
                try {
                    var tx = db.transaction(STORE_NAME, 'readwrite');
                    var store = tx.objectStore(STORE_NAME);
                    var getReq = store.get(clientUuid);

                    getReq.onsuccess = function () {
                        var existing = getReq.result;
                        if (!existing) {
                            resolve(null);
                            return;
                        }
                        existing.status = status;
                        existing.error_message = errorMessage || null;
                        store.put(existing);
                    };

                    tx.oncomplete = function () {
                        notifyOutboxChanged();
                        resolve(true);
                    };
                    tx.onerror = function () {
                        resolve(null);
                    };
                } catch (err) {
                    resolve(null);
                }
            });
        });
    }

    function remove(clientUuid) {
        return openDb().then(function (db) {
            if (!db) {
                return false;
            }

            return new Promise(function (resolve) {
                try {
                    var tx = db.transaction(STORE_NAME, 'readwrite');
                    tx.objectStore(STORE_NAME).delete(clientUuid);
                    tx.oncomplete = function () {
                        notifyOutboxChanged();
                        resolve(true);
                    };
                    tx.onerror = function () {
                        resolve(false);
                    };
                } catch (err) {
                    resolve(false);
                }
            });
        });
    }

    function retryItem(clientUuid) {
        return updateStatus(clientUuid, 'pending', null).then(function () {
            return syncOutbox();
        });
    }

    /**
     * Compress an image File to a JPEG Base64 data URI using <canvas> for safe IndexedDB persistence.
     */
    function fileToCompressedBase64(file, maxWidth, quality) {
        var targetMaxWidth = maxWidth || 1280;
        var targetQuality = quality || 0.78;

        return new Promise(function (resolve, reject) {
            if (!file) {
                reject(new Error('لم يتم اختيار صورة.'));
                return;
            }

            var reader = new FileReader();
            reader.onerror = function () {
                reject(new Error('تعذر قراءة ملف الصورة.'));
            };
            reader.onload = function (readerEvent) {
                var rawDataUrl = readerEvent.target.result;
                var img = new Image();

                img.onload = function () {
                    try {
                        var width = img.naturalWidth || img.width || targetMaxWidth;
                        var height = img.naturalHeight || img.height || targetMaxWidth;

                        if (width > targetMaxWidth) {
                            height = Math.round((height * targetMaxWidth) / width);
                            width = targetMaxWidth;
                        }

                        var canvas = document.createElement('canvas');
                        canvas.width = width;
                        canvas.height = height;

                        var ctx = canvas.getContext('2d');
                        if (!ctx) {
                            resolve(rawDataUrl);
                            return;
                        }

                        ctx.drawImage(img, 0, 0, width, height);
                        var compressed = canvas.toDataURL('image/jpeg', targetQuality);
                        resolve(compressed || rawDataUrl);
                    } catch (err) {
                        resolve(rawDataUrl);
                    }
                };

                img.onerror = function () {
                    resolve(rawDataUrl);
                };

                img.src = rawDataUrl;
            };

            reader.readAsDataURL(file);
        });
    }

    function dispatchSingleOutboxRecord(item) {
        if (!window.JawasApi) {
            return Promise.resolve({ ok: false, isNetworkError: true, status: 0 });
        }

        if (item.entity_type === 'customer') {
            return window.JawasApi.createCustomer(item.payload);
        }

        if (item.entity_type === 'custody') {
            return window.JawasApi.createCustody(item.payload);
        }

        // Future Phase 3 entities ('invoice', 'payment') remain safely queued
        return Promise.resolve({ ok: false, skipped: true, status: 0 });
    }

    function syncOutbox() {
        if (activeSyncPromise) {
            return activeSyncPromise;
        }

        if (typeof navigator !== 'undefined' && navigator.onLine === false) {
            return Promise.resolve({ synced: 0, failed: 0, offline: true });
        }

        if (!window.JawasApi || !window.JawasApi.getToken()) {
            return Promise.resolve({ synced: 0, failed: 0, unauthenticated: true });
        }

        window.dispatchEvent(new CustomEvent('jawas:outbox-sync-start'));

        activeSyncPromise = getAll()
            .then(function (allItems) {
                var pendingItems = allItems.filter(function (item) {
                    return item.status === 'pending' && (item.entity_type === 'customer' || item.entity_type === 'custody');
                });

                if (pendingItems.length === 0) {
                    return { synced: 0, failed: 0 };
                }

                var syncedCount = 0;
                var failedCount = 0;
                var abortedByNetwork = false;

                var chain = Promise.resolve();

                pendingItems.forEach(function (item) {
                    chain = chain.then(function () {
                        if (abortedByNetwork) {
                            return;
                        }

                        return dispatchSingleOutboxRecord(item).then(function (res) {
                            if (res && res.skipped) {
                                return;
                            }

                            if (res && res.ok) {
                                syncedCount += 1;
                                return remove(item.client_uuid);
                            }

                            if (res && res.status === 422) {
                                failedCount += 1;
                                return updateStatus(
                                    item.client_uuid,
                                    'failed',
                                    res.message || 'رفض الخادم البيانات بسبب خطأ في التحقق (422).'
                                );
                            }

                            // Network error or transient 5xx: stop cleanly leaving remaining items pending
                            abortedByNetwork = true;
                        });
                    });
                });

                return chain.then(function () {
                    if (syncedCount > 0) {
                        return window.JawasApi.refreshBootstrap().then(function () {
                            return { synced: syncedCount, failed: failedCount };
                        });
                    }
                    return { synced: syncedCount, failed: failedCount };
                });
            })
            .then(function (summary) {
                activeSyncPromise = null;
                notifyOutboxChanged();
                window.dispatchEvent(new CustomEvent('jawas:outbox-synced', { detail: summary }));
                return summary;
            })
            .catch(function () {
                activeSyncPromise = null;
                notifyOutboxChanged();
                return { synced: 0, failed: 0 };
            });

        return activeSyncPromise;
    }

    window.addEventListener('online', function () {
        if (window.JawasApi && window.JawasApi.getToken()) {
            syncOutbox();
        }
    });

    window.JawasOffline = {
        openDb: openDb,
        getAll: getAll,
        enqueue: enqueue,
        updateStatus: updateStatus,
        remove: remove,
        retryItem: retryItem,
        fileToCompressedBase64: fileToCompressedBase64,
        syncOutbox: syncOutbox
    };
})(window);
