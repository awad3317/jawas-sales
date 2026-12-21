(function (window) {
    'use strict';

    var DB_NAME = 'jawas_sales_db';
    var DB_VERSION = 1;
    var STORE_NAME = 'outbox';
    var MAX_PER_GROUP = 100;
    var DOC_SEQ_STORAGE_PREFIX = 'jawas_doc_seq_v1_';
    var DOC_SEQ_META_KEY = 'jawas_doc_seq_meta';
    var DOC_PREFIX_MAP = {
        invoice: 'INV',
        payment: 'PAY',
        return: 'RET'
    };
    var DOC_SEQ_KEY_MAP = {
        invoice: 'invoice_seq',
        payment: 'payment_seq',
        return: 'return_seq'
    };
    var memDocSeq = {};
    var ENTITY_PRIORITY = {
        customer: 1,
        customer_update: 2,
        custody: 3,
        invoice: 4,
        payment: 5,
        return: 6,
        print: 7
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

    function isOfflineId(id) {
        if (id === undefined || id === null || id === '') {
            return true;
        }
        var str = String(id).trim();
        if (str.indexOf('offline_') === 0) {
            return true;
        }
        return !/^\d+$/.test(str);
    }

    function extractClientUuid(entityOrId) {
        if (!entityOrId) {
            return null;
        }
        if (typeof entityOrId === 'object') {
            if (entityOrId.client_uuid) {
                return String(entityOrId.client_uuid).trim().toLowerCase();
            }
            if (entityOrId.id && String(entityOrId.id).indexOf('offline_') === 0) {
                return String(entityOrId.id).slice('offline_'.length).trim().toLowerCase();
            }
            return null;
        }
        var str = String(entityOrId).trim();
        if (str.indexOf('offline_') === 0) {
            return str.slice('offline_'.length).trim().toLowerCase();
        }
        return str.toLowerCase();
    }

    /**
     * Build customer cross-reference fields for online (/invoices, /payments) and offline (/sync) payloads.
     */
    function buildCustomerReference(customer) {
        if (!customer) {
            return {
                customer_id: null,
                customer_client_uuid: null,
                is_offline_customer: true
            };
        }

        var offline = isOfflineId(customer.id);
        var uuid = extractClientUuid(customer);

        return {
            customer_id: offline ? null : Number(customer.id),
            customer_client_uuid: uuid || null,
            is_offline_customer: offline
        };
    }

    /**
     * Build optional invoice cross-reference fields when linking a payment to an online or offline invoice.
     */
    function buildInvoiceReference(invoice) {
        if (!invoice) {
            return {
                invoice_id: null,
                invoice_client_uuid: null,
                is_offline_invoice: false
            };
        }

        var offline = isOfflineId(invoice.id);
        var uuid = extractClientUuid(invoice);

        return {
            invoice_id: offline ? null : Number(invoice.id),
            invoice_client_uuid: uuid || null,
            is_offline_invoice: offline
        };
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

    function hasOpenSettlementCycle() {
        if (!window.JawasApi || typeof window.JawasApi.getBootstrap !== 'function') {
            return false;
        }
        var snap = window.JawasApi.getBootstrap();
        return Boolean(snap && snap.settlement_cycle && snap.settlement_cycle.status === 'open');
    }

    function enqueue(entityType, clientUuid, payload, meta) {
        if (entityType === 'custody' || entityType === 'invoice' || entityType === 'payment' || entityType === 'return') {
            if (!hasOpenSettlementCycle()) {
                var cycleErr = new Error('لا توجد دورة تصفية مفتوحة للموزع حالياً.');
                cycleErr.code = 'NO_OPEN_SETTLEMENT_CYCLE';
                return Promise.reject(cycleErr);
            }
        }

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

    /**
     * Queue or coalesce an offline print event without colliding with the target invoice/payment outbox key.
     */
    function enqueuePrint(targetEntityType, ref, meta) {
        var info = ref || {};
        var cleanUuid = info.client_uuid ? String(info.client_uuid).trim().toLowerCase() : null;
        var serverId = info.server_id && !isOfflineId(info.server_id) ? Number(info.server_id) : null;

        if (!cleanUuid && !serverId) {
            return Promise.resolve(null);
        }

        var outboxKey = 'print_' + targetEntityType + '_' + (cleanUuid || ('srv_' + serverId));

        return openDb().then(function (db) {
            if (!db) {
                return null;
            }

            return new Promise(function (resolve) {
                try {
                    var tx = db.transaction(STORE_NAME, 'readwrite');
                    var store = tx.objectStore(STORE_NAME);
                    var getReq = store.get(outboxKey);
                    var savedRecord = null;

                    getReq.onsuccess = function () {
                        var existing = getReq.result;
                        if (existing && existing.status === 'pending' && existing.payload) {
                            var nextCount = Math.min(20, (Number(existing.payload.prints_count) || 1) + 1);
                            existing.payload.prints_count = nextCount;
                            if (serverId && !existing.payload.server_id) {
                                existing.payload.server_id = serverId;
                            }
                            if (cleanUuid && !existing.payload.client_uuid) {
                                existing.payload.client_uuid = cleanUuid;
                            }
                            savedRecord = existing;
                            store.put(existing);
                            return;
                        }

                        var payload = {
                            entity_type: targetEntityType,
                            prints_count: 1
                        };
                        if (cleanUuid) {
                            payload.client_uuid = cleanUuid;
                        }
                        if (serverId) {
                            payload.server_id = serverId;
                        }

                        savedRecord = {
                            client_uuid: outboxKey,
                            entity_type: 'print',
                            payload: payload,
                            meta: meta || {},
                            status: 'pending',
                            error_message: null,
                            created_at: new Date().toISOString()
                        };
                        store.put(savedRecord);
                    };

                    tx.oncomplete = function () {
                        notifyOutboxChanged();
                        resolve(savedRecord);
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

    function applyBatchOutcome(toDeleteKeys, toFailEntries) {
        return openDb().then(function (db) {
            if (!db) {
                return;
            }

            return new Promise(function (resolve) {
                try {
                    var tx = db.transaction(STORE_NAME, 'readwrite');
                    var store = tx.objectStore(STORE_NAME);

                    (toDeleteKeys || []).forEach(function (key) {
                        store.delete(key);
                    });

                    (toFailEntries || []).forEach(function (entry) {
                        var getReq = store.get(entry.key);
                        getReq.onsuccess = function () {
                            var rec = getReq.result;
                            if (rec) {
                                rec.status = 'failed';
                                rec.error_message = entry.message || 'رفض الخادم البيانات بسبب خطأ في التحقق.';
                                store.put(rec);
                            }
                        };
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
                    resolve();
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
     * Compress an image File to a WebP/JPEG Base64 data URI for safe IndexedDB persistence.
     * Delegates to window.JawasImage.compressToBase64 when available (skipping double-compression
     * automatically if the file was already compressed on selection).
     */
    function fileToCompressedBase64(file, maxWidth, quality) {
        var targetMaxWidth = maxWidth || 1280;
        var targetQuality = quality || 0.75;

        if (!file) {
            return Promise.reject(new Error('لم يتم اختيار صورة.'));
        }

        if (window.JawasImage && typeof window.JawasImage.compressToBase64 === 'function') {
            return window.JawasImage.compressToBase64(file, {
                maxDimension: targetMaxWidth
            });
        }

        return new Promise(function (resolve, reject) {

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

    function flushSingleBatchPass() {
        return getAll().then(function (allItems) {
            var pending = allItems.filter(function (item) {
                return item.status === 'pending' && ENTITY_PRIORITY[item.entity_type] !== undefined;
            });

            if (pending.length === 0) {
                return { synced: 0, duplicate: 0, failed: 0, hasMore: false };
            }

            var groups = {
                customers: [],
                customer_updates: [],
                custodies: [],
                invoices: [],
                payments: [],
                returns: [],
                prints: []
            };

            var keyMapping = {
                customer: 'customers',
                customer_update: 'customer_updates',
                custody: 'custodies',
                invoice: 'invoices',
                payment: 'payments',
                return: 'returns',
                print: 'prints'
            };

            var totalQueued = pending.length;
            var sentCount = 0;

            pending.forEach(function (item) {
                var groupName = keyMapping[item.entity_type];
                if (groupName && groups[groupName].length < MAX_PER_GROUP) {
                    groups[groupName].push(item);
                    sentCount += 1;
                }
            });

            var batchPayload = {
                batch_uuid: window.JawasApi.generateUuid(),
                include_bootstrap: true,
                customers: groups.customers.map(function (r) { return r.payload; }),
                customer_updates: groups.customer_updates.map(function (r) { return r.payload; }),
                custodies: groups.custodies.map(function (r) { return r.payload; }),
                invoices: groups.invoices.map(function (r) { return r.payload; }),
                payments: groups.payments.map(function (r) { return r.payload; }),
                returns: groups.returns.map(function (r) { return r.payload; }),
                prints: groups.prints.map(function (r) { return r.payload; })
            };

            return window.JawasApi.syncBatch(batchPayload).then(function (res) {
                if (!res || !res.ok || !res.data || !res.data.results) {
                    return {
                        synced: 0,
                        duplicate: 0,
                        failed: 0,
                        hasMore: false,
                        networkAborted: Boolean(!res || res.isNetworkError)
                    };
                }

                var results = res.data.results;
                var toDeleteKeys = [];
                var toFailEntries = [];
                var syncedCount = 0;
                var duplicateCount = 0;
                var failedCount = 0;
                var renamedDocs = [];

                ['customers', 'customer_updates', 'custodies', 'invoices', 'payments', 'returns', 'prints'].forEach(function (groupName) {
                    var sentGroup = groups[groupName];
                    var resGroup = Array.isArray(results[groupName]) ? results[groupName] : [];

                    sentGroup.forEach(function (sentRecord, index) {
                        var outcome = resGroup[index];
                        if (!outcome && sentRecord.entity_type !== 'print') {
                            outcome = resGroup.find(function (r) {
                                var rKey = String((r && (r.client_uuid || r.update_uuid)) || '').toLowerCase();
                                return r && rKey !== '' && rKey === String(sentRecord.client_uuid || '').toLowerCase();
                            });
                        }

                        if (!outcome) {
                            return;
                        }

                        if (outcome.status === 'synced') {
                            syncedCount += 1;
                            toDeleteKeys.push(sentRecord.client_uuid);
                        } else if (outcome.status === 'duplicate') {
                            duplicateCount += 1;
                            toDeleteKeys.push(sentRecord.client_uuid);
                        } else if (outcome.status === 'failed') {
                            failedCount += 1;
                            toFailEntries.push({
                                key: sentRecord.client_uuid,
                                message: outcome.message || 'رفض الخادم هذه العملية (خطأ في التحقق).'
                            });
                        }

                        if (outcome.status === 'synced' || outcome.status === 'duplicate') {
                            if (groupName === 'invoices') {
                                if (outcome.is_split && Array.isArray(outcome.invoices)) {
                                    outcome.invoices.forEach(function (si) {
                                        if (si && si.offline_reference && si.invoice_number) {
                                            renamedDocs.push({
                                                entity_type: 'invoice',
                                                client_uuid: sentRecord.client_uuid,
                                                currency_code: si.currency_code,
                                                offline_reference: si.offline_reference,
                                                new_number: si.invoice_number
                                            });
                                        }
                                    });
                                } else if (outcome.offline_reference && outcome.invoice_number) {
                                    renamedDocs.push({
                                        entity_type: 'invoice',
                                        client_uuid: sentRecord.client_uuid,
                                        offline_reference: outcome.offline_reference,
                                        new_number: outcome.invoice_number
                                    });
                                }
                            } else if (groupName === 'payments' && outcome.offline_reference && outcome.receipt_number) {
                                renamedDocs.push({
                                    entity_type: 'payment',
                                    client_uuid: sentRecord.client_uuid,
                                    offline_reference: outcome.offline_reference,
                                    new_number: outcome.receipt_number
                                });
                            } else if (groupName === 'returns' && outcome.offline_reference && outcome.return_number) {
                                renamedDocs.push({
                                    entity_type: 'return',
                                    client_uuid: sentRecord.client_uuid,
                                    offline_reference: outcome.offline_reference,
                                    new_number: outcome.return_number
                                });
                            }
                        }
                    });
                });

                return applyBatchOutcome(toDeleteKeys, toFailEntries).then(function () {
                    return {
                        synced: syncedCount,
                        duplicate: duplicateCount,
                        failed: failedCount,
                        renamedDocs: renamedDocs,
                        hasMore: totalQueued > sentCount && (syncedCount + duplicateCount) > 0
                    };
                });
            });
        });
    }

    var SYNC_BACKOFF_STEPS_MS = [15000, 30000, 60000];
    var consecutiveSyncFailures = 0;
    var nextSyncAllowedAt = 0;
    var wasOffline = (typeof navigator !== 'undefined' && navigator.onLine === false);

    function resetSyncBackoff() {
        consecutiveSyncFailures = 0;
        nextSyncAllowedAt = 0;
    }

    function scheduleSyncBackoff() {
        var idx = Math.min(consecutiveSyncFailures, SYNC_BACKOFF_STEPS_MS.length - 1);
        var delay = SYNC_BACKOFF_STEPS_MS[idx];
        consecutiveSyncFailures += 1;
        nextSyncAllowedAt = Date.now() + delay;
    }

    /**
     * Flush all pending outbox items in a single POST /api/v1/distributor/sync batch request
     * with single-flight locking and exponential backoff (15s -> 30s -> 60s) on Lie-Fi timeouts.
     */
    function syncOutbox(forceManual) {
        if (activeSyncPromise) {
            return activeSyncPromise;
        }

        if (typeof navigator !== 'undefined' && navigator.onLine === false) {
            return Promise.resolve({ synced: 0, duplicate: 0, failed: 0, offline: true });
        }

        if (!window.JawasApi || !window.JawasApi.getToken()) {
            return Promise.resolve({ synced: 0, duplicate: 0, failed: 0, unauthenticated: true });
        }

        if (forceManual) {
            resetSyncBackoff();
        } else if (nextSyncAllowedAt > Date.now()) {
            return Promise.resolve({
                synced: 0,
                duplicate: 0,
                failed: 0,
                backoff: true,
                retryAfterMs: nextSyncAllowedAt - Date.now()
            });
        }

        window.dispatchEvent(new CustomEvent('jawas:outbox-sync-start'));

        var aggregate = {
            synced: 0,
            duplicate: 0,
            failed: 0,
            renamedDocs: [],
            networkAborted: false
        };

        function runLoop() {
            return flushSingleBatchPass().then(function (passSummary) {
                aggregate.synced += passSummary.synced || 0;
                aggregate.duplicate += passSummary.duplicate || 0;
                aggregate.failed += passSummary.failed || 0;
                if (Array.isArray(passSummary.renamedDocs) && passSummary.renamedDocs.length > 0) {
                    aggregate.renamedDocs = aggregate.renamedDocs.concat(passSummary.renamedDocs);
                }
                if (passSummary.networkAborted) {
                    aggregate.networkAborted = true;
                }

                if (passSummary.hasMore) {
                    return runLoop();
                }

                return aggregate;
            });
        }

        activeSyncPromise = runLoop()
            .then(function (summary) {
                activeSyncPromise = null;
                if (summary && summary.networkAborted) {
                    scheduleSyncBackoff();
                } else {
                    resetSyncBackoff();
                }
                notifyOutboxChanged();
                window.dispatchEvent(new CustomEvent('jawas:outbox-synced', { detail: summary }));
                return summary;
            })
            .catch(function () {
                activeSyncPromise = null;
                scheduleSyncBackoff();
                notifyOutboxChanged();
                return { synced: 0, duplicate: 0, failed: 0, networkAborted: true };
            });

        return activeSyncPromise;
    }

    window.addEventListener('offline', function () {
        wasOffline = true;
    });

    window.addEventListener('online', function () {
        if (wasOffline) {
            wasOffline = false;
            resetSyncBackoff();
        }
        if (window.JawasApi && window.JawasApi.getToken()) {
            syncOutbox(false);
        }
    });

    function formatAdenYmd(dateInput) {
        var baseMs = (dateInput instanceof Date) ? dateInput.getTime() : Date.now();
        var aden = new Date(baseMs + (3 * 3600 * 1000));
        var yy = String(aden.getUTCFullYear()).slice(-2);
        var mm = String(aden.getUTCMonth() + 1).padStart(2, '0');
        var dd = String(aden.getUTCDate()).padStart(2, '0');
        return yy + mm + dd;
    }

    function parseDistributorIdFromCode(code) {
        if (typeof code !== 'string') {
            return 0;
        }
        var m = code.trim().match(/^D0*(\d+)$/i);
        return m ? (parseInt(m[1], 10) || 0) : 0;
    }

    function extractDistributorIdFromObject(obj) {
        if (!obj || typeof obj !== 'object') {
            return 0;
        }
        if (obj.distributor && Number(obj.distributor.id) > 0) {
            return Math.floor(Number(obj.distributor.id));
        }
        if (obj.user && Number(obj.user.distributor_id) > 0) {
            return Math.floor(Number(obj.user.distributor_id));
        }
        if (obj.user && Number(obj.user.id) > 0) {
            return Math.floor(Number(obj.user.id));
        }
        if (Number(obj.distributor_id) > 0) {
            return Math.floor(Number(obj.distributor_id));
        }
        if (obj.document_sequences && typeof obj.document_sequences.distributor_code === 'string') {
            return parseDistributorIdFromCode(obj.document_sequences.distributor_code);
        }
        return 0;
    }

    function formatDistributorCodeFromId(id) {
        var clean = String(Math.max(0, Math.floor(Number(id) || 0)));
        return 'D' + (clean.length < 2 ? ('0' + clean) : clean);
    }

    function persistDistributorMeta(distributorId, distributorCode) {
        var id = Number(distributorId) > 0 ? Math.floor(Number(distributorId)) : parseDistributorIdFromCode(distributorCode);
        var code = (typeof distributorCode === 'string' && /^D\d{2,}$/i.test(distributorCode.trim()))
            ? distributorCode.trim().toUpperCase()
            : (id > 0 ? formatDistributorCodeFromId(id) : '');
        if (id > 0 || code) {
            writeDocSeqRecord(DOC_SEQ_META_KEY, {
                distributor_id: id > 0 ? id : null,
                distributor_code: code || null
            });
        }
    }

    /**
     * Resolve the active distributor ID deterministically online and on cold offline boot:
     * 1) explicit argument
     * 2) live bootstrap (distributor.id / user.distributor_id / user.id / distributor_id / document_sequences.distributor_code)
     * 3) persisted localStorage jawas_doc_seq_meta (distributor_id / distributor_code)
     * 4) raw localStorage jawas_bootstrap snapshot fallback
     */
    function resolveCurrentDistributorId(explicitId) {
        var argNum = Number(explicitId);
        if (isFinite(argNum) && argNum > 0) {
            return Math.floor(argNum);
        }
        if (typeof explicitId === 'string') {
            var argFromCode = parseDistributorIdFromCode(explicitId);
            if (argFromCode > 0) {
                return argFromCode;
            }
        }

        var snap = (window.JawasApi && typeof window.JawasApi.getBootstrap === 'function')
            ? window.JawasApi.getBootstrap()
            : null;
        var fromSnap = extractDistributorIdFromObject(snap);
        if (fromSnap > 0) {
            return fromSnap;
        }

        var meta = readDocSeqRecord(DOC_SEQ_META_KEY);
        if (meta) {
            if (Number(meta.distributor_id) > 0) {
                return Math.floor(Number(meta.distributor_id));
            }
            var fromMetaCode = parseDistributorIdFromCode(meta.distributor_code);
            if (fromMetaCode > 0) {
                return fromMetaCode;
            }
        }

        try {
            if (window.localStorage) {
                var rawBoot = window.localStorage.getItem('jawas_bootstrap');
                if (rawBoot) {
                    var parsedBoot = JSON.parse(rawBoot);
                    var fromRaw = extractDistributorIdFromObject(parsedBoot);
                    if (fromRaw > 0) {
                        return fromRaw;
                    }
                }
            }
        } catch (err) {}

        return 0;
    }

    function resolveDistributorId(distributorId) {
        return resolveCurrentDistributorId(distributorId);
    }

    function formatDistributorCode(distributorId) {
        var id = resolveCurrentDistributorId(distributorId);
        return id > 0 ? formatDistributorCodeFromId(id) : 'D00';
    }

    function readDocSeqRecord(key) {
        try {
            if (window.localStorage) {
                var raw = window.localStorage.getItem(key);
                if (!raw) {
                    return null;
                }
                var parsed = JSON.parse(raw);
                return (parsed && typeof parsed === 'object') ? parsed : null;
            }
        } catch (err) {
            return memDocSeq[key] || null;
        }
        return memDocSeq[key] || null;
    }

    function writeDocSeqRecord(key, value) {
        memDocSeq[key] = value;
        try {
            if (window.localStorage) {
                window.localStorage.setItem(key, JSON.stringify(value));
            }
        } catch (err) {}
    }

    /**
     * Monotonically sync local per-distributor document sequences upward from bootstrap.document_sequences.
     * Never decreases the local counter so offline receipts can never re-issue an already-printed number.
     */
    function syncDocumentSequences(sequences, distributorId) {
        if (!sequences || typeof sequences !== 'object') {
            var fallbackIdOnly = resolveCurrentDistributorId(distributorId);
            if (fallbackIdOnly > 0) {
                persistDistributorMeta(fallbackIdOnly, formatDistributorCodeFromId(fallbackIdOnly));
            }
            return;
        }
        var rawDistCode = typeof sequences.distributor_code === 'string' && /^D\d{2,}$/i.test(sequences.distributor_code.trim())
            ? sequences.distributor_code.trim().toUpperCase()
            : '';
        var resolvedId = resolveCurrentDistributorId(distributorId || rawDistCode);
        if (!rawDistCode && resolvedId > 0) {
            rawDistCode = formatDistributorCodeFromId(resolvedId);
        }
        if (!rawDistCode || rawDistCode === 'D00') {
            return;
        }

        persistDistributorMeta(resolvedId, rawDistCode);

        var serverDate = typeof sequences.date === 'string' && /^\d{6}$/.test(sequences.date.trim())
            ? sequences.date.trim()
            : formatAdenYmd();

        var serverDateKey = DOC_SEQ_STORAGE_PREFIX + rawDistCode + '_last_date';
        var storedDateRec = readDocSeqRecord(serverDateKey);
        if (!storedDateRec || !storedDateRec.date || serverDate >= String(storedDateRec.date)) {
            writeDocSeqRecord(serverDateKey, { date: serverDate });
        }

        ['invoice', 'payment', 'return'].forEach(function (docType) {
            var serverSeq = Math.max(0, Math.floor(Number(sequences[DOC_SEQ_KEY_MAP[docType]]) || 0));
            var key = DOC_SEQ_STORAGE_PREFIX + rawDistCode + '_' + docType;
            var stored = readDocSeqRecord(key);
            var storedDate = stored && typeof stored.date === 'string' ? stored.date : '';
            var storedSeq = stored ? Math.max(0, Math.floor(Number(stored.seq) || 0)) : 0;

            if (!storedDate || serverDate > storedDate) {
                writeDocSeqRecord(key, { date: serverDate, seq: serverSeq });
            } else if (serverDate === storedDate) {
                writeDocSeqRecord(key, { date: serverDate, seq: Math.max(storedSeq, serverSeq) });
            }
        });
    }

    /**
     * Allocate and immediately persist the next monotonic distributor-scoped document number.
     * Format: {INV|PAY|RET}-D{pad2}-{YYMMDD}-{pad3..5}
     */
    function nextDocumentNumber(type, distributorId) {
        var docType = DOC_PREFIX_MAP[type] ? type : 'invoice';
        var prefix = DOC_PREFIX_MAP[docType];
        var resolvedId = resolveCurrentDistributorId(distributorId);
        if (resolvedId <= 0) {
            return null;
        }
        var distCode = formatDistributorCodeFromId(resolvedId);
        persistDistributorMeta(resolvedId, distCode);
        var key = DOC_SEQ_STORAGE_PREFIX + distCode + '_' + docType;
        var serverDateRec = readDocSeqRecord(DOC_SEQ_STORAGE_PREFIX + distCode + '_last_date');
        var targetDate = formatAdenYmd();
        if (serverDateRec && typeof serverDateRec.date === 'string' && serverDateRec.date > targetDate) {
            targetDate = serverDateRec.date;
        }

        var stored = readDocSeqRecord(key);
        var storedDate = stored && typeof stored.date === 'string' ? stored.date : '';
        var storedSeq = stored ? Math.max(0, Math.floor(Number(stored.seq) || 0)) : 0;

        if (storedDate && storedDate > targetDate) {
            targetDate = storedDate;
        }

        var nextSeq = (storedDate === targetDate ? storedSeq : 0) + 1;
        writeDocSeqRecord(key, { date: targetDate, seq: nextSeq });

        return prefix + '-' + distCode + '-' + targetDate + '-' + String(nextSeq).padStart(3, '0');
    }

    function buildShortOfflineRef(prefix, uuid) {
        var clean = String(uuid || '').replace(/[^a-zA-Z0-9]/g, '').toUpperCase();
        return prefix + '-' + (clean.slice(0, 6) || 'LOCAL');
    }

    function enrichOfflineInvoiceItems(rawItems) {
        var snap = window.JawasApi ? window.JawasApi.getBootstrap() : null;
        var products = (snap && Array.isArray(snap.products)) ? snap.products : [];
        return (Array.isArray(rawItems) ? rawItems : []).map(function (it) {
            var prod = products.find(function (p) {
                return Number(p.id) === Number(it.product_id);
            }) || {};
            var cartonsQty = Number(it.cartons_qty) || 0;
            var smallQty = Number(it.small_units_qty) || 0;
            var cartonPrice = Number(it.carton_price != null ? it.carton_price : (it.carton_price_snapshot != null ? it.carton_price_snapshot : prod.carton_price)) || 0;
            var smallPrice = Number(it.small_unit_price != null ? it.small_unit_price : (it.small_unit_price_snapshot != null ? it.small_unit_price_snapshot : prod.small_unit_price)) || 0;
            var prodCurrency = String(it.currency_code || prod.currency_code || 'SAR').trim().toUpperCase();
            return Object.assign({}, it, {
                product_name: it.product_name || it.name || prod.name || ('صنف #' + it.product_id),
                currency_code: prodCurrency,
                major_unit_name: it.major_unit_name || prod.major_unit_name || it.large_unit_name || prod.large_unit_name || 'كرتون',
                large_unit_name: it.major_unit_name || it.large_unit_name || prod.major_unit_name || prod.large_unit_name || 'كرتون',
                small_unit_name: it.small_unit_name || prod.small_unit_name || 'حبة',
                units_per_carton: Number(it.units_per_carton || prod.units_per_carton) || 12,
                is_carton_only: Boolean(it.is_carton_only !== undefined ? it.is_carton_only : prod.is_carton_only) || Number(it.units_per_carton || prod.units_per_carton) === 1,
                cartons_qty: cartonsQty,
                small_units_qty: smallQty,
                carton_price: cartonPrice,
                small_unit_price: smallPrice
            });
        });
    }

    function getPendingCustomerEntries(customerId, customerClientUuid, filterOptions) {
        var targetId = customerId && !isOfflineId(customerId) ? Number(customerId) : null;
        var targetUuid = customerClientUuid
            ? String(customerClientUuid).trim().toLowerCase()
            : (isOfflineId(customerId) ? extractClientUuid(customerId) : null);
        var filterAccId = filterOptions && filterOptions.customer_account_id ? Number(filterOptions.customer_account_id) : null;
        var filterCurrency = filterOptions && filterOptions.currency_code ? String(filterOptions.currency_code).trim().toUpperCase() : null;

        function matchesAccountFilter(accId, accCurrency) {
            if (filterAccId && accId !== undefined && accId !== null) {
                return Number(accId) === filterAccId;
            }
            if (filterCurrency && accCurrency) {
                return String(accCurrency).trim().toUpperCase() === filterCurrency;
            }
            return true;
        }

        return getAll().then(function (items) {
            var entries = [];
            (items || []).forEach(function (item) {
                if (item.entity_type !== 'invoice' && item.entity_type !== 'payment' && item.entity_type !== 'return') {
                    return;
                }
                var p = item.payload || {};
                var meta = item.meta || {};
                var matchesId = targetId && Number(p.customer_id || meta.customer_id) === targetId;
                var matchesUuid = targetUuid && String(p.customer_client_uuid || meta.customer_client_uuid || '').trim().toLowerCase() === targetUuid;

                if (!matchesId && !matchesUuid) {
                    return;
                }

                if (item.entity_type === 'invoice') {
                    if (Array.isArray(meta.split_receipts) && meta.split_receipts.length > 0) {
                        meta.split_receipts.forEach(function (splitRec, splitIdx) {
                            var recCurr = String((splitRec && (splitRec.account_currency_code || splitRec.currency_code)) || 'SAR').toUpperCase();
                            var recAccId = splitRec && splitRec.customer_account_id ? Number(splitRec.customer_account_id) : null;
                            if (!matchesAccountFilter(recAccId, recCurr)) {
                                return;
                            }
                            var recGrand = Number(splitRec.grand_total_original != null ? splitRec.grand_total_original : (splitRec.grand_total_base || 0)) || 0;
                            var recPaid = Number(splitRec.paid_amount_original != null ? splitRec.paid_amount_original : (splitRec.paid_amount_base || 0)) || 0;
                            var recPaidAcc = Number(splitRec.paid_amount_account != null ? splitRec.paid_amount_account : recPaid) || 0;
                            var sym = window.JawasApi && window.JawasApi.currencySymbol ? window.JawasApi.currencySymbol(recCurr) : recCurr;
                            entries.push({
                                id: 'offline-' + item.client_uuid + '-' + splitIdx,
                                client_uuid: item.client_uuid,
                                customer_account_id: recAccId,
                                account_currency_code: recCurr,
                                entry_type: 'invoice',
                                type_label: 'فاتورة مبيعات (محلية)',
                                reference_id: null,
                                reference_number: (p.invoice_numbers_by_currency && p.invoice_numbers_by_currency[recCurr]) || splitRec.invoice_number || p.invoice_number || meta.offline_number || buildShortOfflineRef('OFF-INV', item.client_uuid),
                                currency_code: recCurr,
                                debit: recGrand,
                                credit: recPaidAcc,
                                running_balance: null,
                                is_pending_sync: true,
                                pending_sync: item.status === 'pending',
                                sync_failed: item.status === 'failed',
                                sync_error: item.error_message || null,
                                note: recPaidAcc > 0 ? ('مدفوع فوري: ' + recPaidAcc.toLocaleString('en-US') + ' ' + sym) : ('فاتورة آجلة (' + recCurr + ')'),
                                device_created_at: p.device_created_at || meta.device_created_at || item.created_at,
                                created_at: p.device_created_at || meta.device_created_at || item.created_at,
                                is_printable: true,
                                has_receipt: true,
                                invoice: splitRec,
                                offline_receipt: splitRec
                            });
                        });
                        return;
                    }

                    var invCurr = String(meta.invoice_currency_code || (meta.receipt && meta.receipt.currency_code) || p.currency_code || 'SAR').toUpperCase();
                    var invAccId = meta.customer_account_id || (meta.receipt && meta.receipt.customer_account_id) || null;
                    if (!matchesAccountFilter(invAccId, invCurr)) {
                        return;
                    }
                    var grand = Number(meta.grand_total_original != null ? meta.grand_total_original : (meta.grand_total_base || 0)) || 0;
                    var paidAcc = Number(meta.paid_amount_account != null ? meta.paid_amount_account : (meta.paid_amount_base || 0)) || 0;
                    var symInv = window.JawasApi && window.JawasApi.currencySymbol ? window.JawasApi.currencySymbol(invCurr) : invCurr;
                    var receiptObj = meta.receipt ? Object.assign({}, meta.receipt) : {
                        id: 'offline_' + item.client_uuid,
                        client_uuid: item.client_uuid,
                        is_offline: true,
                        invoice_number: (p.invoice_numbers_by_currency && p.invoice_numbers_by_currency[invCurr]) || p.invoice_number || p.offline_number || meta.offline_number || (meta.receipt && meta.receipt.invoice_number) || buildShortOfflineRef('OFF-INV', item.client_uuid),
                        customer_id: p.customer_id || meta.customer_id,
                        customer_account_id: invAccId,
                        account_currency_code: invCurr,
                        customer_client_uuid: p.customer_client_uuid || meta.customer_client_uuid,
                        customer_name: meta.customer_name || '',
                        payment_type: meta.payment_type || 'credit',
                        currency_code: invCurr,
                        paid_currency_code: meta.paid_currency_code || p.currency_code || invCurr,
                        exchange_rate: p.client_exchange_rate || 1,
                        grand_total_original: grand,
                        grand_total_base: Number(meta.grand_total_base != null ? meta.grand_total_base : grand) || 0,
                        paid_amount_original: p.paid_amount || paidAcc,
                        paid_amount_base: Number(meta.paid_amount_base != null ? meta.paid_amount_base : paidAcc) || 0,
                        remaining_amount_original: Math.max(0, grand - paidAcc),
                        remaining_credit_base: Math.max(0, (Number(meta.grand_total_base) || grand) - (Number(meta.paid_amount_base) || paidAcc)),
                        device_created_at: p.device_created_at || meta.device_created_at || item.created_at,
                        items: enrichOfflineInvoiceItems(p.items)
                    };
                    if (!Array.isArray(receiptObj.items) || receiptObj.items.length === 0) {
                        receiptObj.items = enrichOfflineInvoiceItems(p.items);
                    }
                    entries.push({
                        id: 'offline-' + item.client_uuid,
                        client_uuid: item.client_uuid,
                        customer_account_id: invAccId,
                        account_currency_code: invCurr,
                        entry_type: 'invoice',
                        type_label: 'فاتورة بيع (محلية)',
                        reference_id: null,
                        reference_number: (p.invoice_numbers_by_currency && p.invoice_numbers_by_currency[invCurr]) || p.invoice_number || p.offline_number || meta.offline_number || receiptObj.invoice_number || 'مسودة أوفلاين',
                        currency_code: invCurr,
                        debit: grand,
                        credit: paidAcc,
                        running_balance: null,
                        is_pending_sync: true,
                        pending_sync: item.status === 'pending',
                        sync_failed: item.status === 'failed',
                        sync_error: item.error_message || null,
                        note: paidAcc > 0 ? ('مدفوع فوري: ' + paidAcc.toLocaleString('en-US') + ' ' + symInv) : ('فاتورة آجلة (' + invCurr + ')'),
                        device_created_at: p.device_created_at || meta.device_created_at || item.created_at,
                        created_at: p.device_created_at || meta.device_created_at || item.created_at,
                        is_printable: true,
                        has_receipt: true,
                        invoice: receiptObj,
                        offline_receipt: receiptObj
                    });
                } else if (item.entity_type === 'payment') {
                    var payAccId = p.customer_account_id || meta.customer_account_id || null;
                    var payAccCurr = String(p.account_currency_code || meta.account_currency_code || meta.currency_code || p.paid_currency_code || p.currency_code || 'SAR').toUpperCase();
                    if (!matchesAccountFilter(payAccId, payAccCurr)) {
                        return;
                    }
                    var paidCurr = String(p.paid_currency_code || p.currency_code || payAccCurr).toUpperCase();
                    var paidAmt = Number(p.paid_amount != null ? p.paid_amount : (p.amount != null ? p.amount : 0)) || 0;
                    var accAmt = Number(meta.account_amount != null ? meta.account_amount : (meta.amount_base != null ? meta.amount_base : paidAmt)) || 0;
                    var amtBase = Number(meta.amount_base != null ? meta.amount_base : accAmt) || 0;
                    var payReceipt = meta.receipt ? Object.assign({}, meta.receipt) : {
                        id: 'offline_' + item.client_uuid,
                        client_uuid: item.client_uuid,
                        is_offline: true,
                        receipt_number: p.receipt_number || p.offline_number || meta.offline_number || buildShortOfflineRef('OFF-PAY', item.client_uuid),
                        customer_id: p.customer_id || meta.customer_id,
                        customer_account_id: payAccId,
                        account_currency_code: payAccCurr,
                        customer_client_uuid: p.customer_client_uuid || meta.customer_client_uuid,
                        currency_code: paidCurr,
                        paid_currency_code: paidCurr,
                        exchange_rate: p.client_exchange_rate || 1,
                        paid_amount: paidAmt,
                        amount_original: paidAmt,
                        account_amount: accAmt,
                        amount_base: amtBase,
                        receipt_summary: meta.receipt_summary || '',
                        note: p.note || meta.note || '',
                        device_created_at: p.device_created_at || meta.device_created_at || item.created_at
                    };
                    entries.push({
                        id: 'offline-' + item.client_uuid,
                        client_uuid: item.client_uuid,
                        customer_account_id: payAccId,
                        account_currency_code: payAccCurr,
                        entry_type: 'payment',
                        type_label: 'سند قبض (محلي)',
                        reference_id: null,
                        reference_number: p.receipt_number || p.offline_number || meta.offline_number || payReceipt.receipt_number || 'مسودة أوفلاين',
                        currency_code: paidCurr,
                        paid_currency_code: paidCurr,
                        paid_amount: paidAmt,
                        account_amount: accAmt,
                        amount_original: paidAmt,
                        debit: 0,
                        credit: accAmt,
                        running_balance: null,
                        is_pending_sync: true,
                        pending_sync: item.status === 'pending',
                        sync_failed: item.status === 'failed',
                        sync_error: item.error_message || null,
                        receipt_summary: meta.receipt_summary || '',
                        note: p.note || meta.note || meta.receipt_summary || '',
                        device_created_at: p.device_created_at || meta.device_created_at || item.created_at,
                        created_at: p.device_created_at || meta.device_created_at || item.created_at,
                        is_printable: true,
                        has_receipt: true,
                        payment: payReceipt,
                        offline_receipt: payReceipt
                    });
                } else if (item.entity_type === 'return') {
                    var retCurr = String(meta.currency_code || 'SAR').toUpperCase();
                    var retAccId = meta.customer_account_id || null;
                    if (!matchesAccountFilter(retAccId, retCurr)) {
                        return;
                    }
                    var retTotal = Number(meta.total_amount || 0) || 0;
                    var retType = String(p.settlement_type || meta.settlement_type || 'credit').toLowerCase();
                    var retObj = meta.return_record ? Object.assign({}, meta.return_record) : {
                        id: 'offline_' + item.client_uuid,
                        client_uuid: item.client_uuid,
                        return_number: p.return_number || meta.offline_number || buildShortOfflineRef('OFF-RET', item.client_uuid),
                        invoice_id: p.invoice_id || meta.invoice_id || null,
                        invoice_number: meta.invoice_number || null,
                        customer_id: meta.customer_id || null,
                        customer_name: meta.customer_name || '',
                        settlement_type: retType,
                        currency_code: retCurr,
                        total_amount: retTotal.toFixed(2),
                        notes: p.notes || meta.notes || null,
                        returned_at: p.device_created_at || meta.device_created_at || item.created_at,
                        items: Array.isArray(meta.display_items) ? meta.display_items : []
                    };
                    entries.push({
                        id: 'offline-' + item.client_uuid,
                        client_uuid: item.client_uuid,
                        customer_account_id: retAccId,
                        account_currency_code: retCurr,
                        entry_type: 'return',
                        type_label: 'مرتجع مبيعات (محلي)',
                        reference_id: null,
                        reference_number: p.return_number || meta.offline_number || retObj.return_number || buildShortOfflineRef('OFF-RET', item.client_uuid),
                        currency_code: retCurr,
                        amount_original: retTotal.toFixed(2),
                        debit: 0,
                        credit: retType === 'credit' ? retTotal : 0,
                        running_balance: null,
                        is_pending_sync: true,
                        pending_sync: item.status === 'pending',
                        sync_failed: item.status === 'failed',
                        sync_error: item.error_message || null,
                        note: (retType === 'cash' ? 'رد نقدي (كاش)' : 'خصم من المديونية')
                            + (retObj.invoice_number ? (' — فاتورة ' + retObj.invoice_number) : '')
                            + (retObj.notes ? (' • ' + retObj.notes) : ''),
                        device_created_at: p.device_created_at || meta.device_created_at || item.created_at,
                        created_at: p.device_created_at || meta.device_created_at || item.created_at,
                        is_printable: false,
                        has_receipt: false,
                        sales_return: retObj
                    });
                }
            });
            return entries;
        });
    }

    window.addEventListener('jawas:auth-login', function (e) {
        var detail = e && e.detail;
        if (detail) {
            var loginDistId = extractDistributorIdFromObject(detail);
            if (loginDistId > 0) {
                persistDistributorMeta(loginDistId, formatDistributorCodeFromId(loginDistId));
            }
        }
    });

    window.addEventListener('jawas:bootstrap-updated', function (e) {
        var detail = e && e.detail;
        if (!detail) {
            return;
        }
        var bootDistId = extractDistributorIdFromObject(detail);
        var bootDistCode = detail.document_sequences && detail.document_sequences.distributor_code;
        if (bootDistId > 0 || bootDistCode) {
            persistDistributorMeta(bootDistId, bootDistCode);
        }
        if (detail.document_sequences) {
            syncDocumentSequences(detail.document_sequences, bootDistId);
        }
    });

    if (window.JawasApi && typeof window.JawasApi.getBootstrap === 'function') {
        var initialBoot = window.JawasApi.getBootstrap();
        if (initialBoot) {
            var initDistId = extractDistributorIdFromObject(initialBoot);
            var initDistCode = initialBoot.document_sequences && initialBoot.document_sequences.distributor_code;
            if (initDistId > 0 || initDistCode) {
                persistDistributorMeta(initDistId, initDistCode);
            }
            if (initialBoot.document_sequences) {
                syncDocumentSequences(initialBoot.document_sequences, initDistId);
            }
        }
    }

    window.JawasOffline = {
        openDb: openDb,
        getAll: getAll,
        hasOpenSettlementCycle: hasOpenSettlementCycle,
        getPendingCustomerEntries: getPendingCustomerEntries,
        enqueue: enqueue,
        enqueuePrint: enqueuePrint,
        updateStatus: updateStatus,
        remove: remove,
        retryItem: retryItem,
        isOfflineId: isOfflineId,
        extractClientUuid: extractClientUuid,
        buildCustomerReference: buildCustomerReference,
        buildInvoiceReference: buildInvoiceReference,
        fileToCompressedBase64: fileToCompressedBase64,
        syncOutbox: syncOutbox,
        resolveCurrentDistributorId: resolveCurrentDistributorId,
        nextDocumentNumber: nextDocumentNumber,
        syncDocumentSequences: syncDocumentSequences
    };
})(window);
