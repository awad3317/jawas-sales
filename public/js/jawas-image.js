/**
 * Jawas Client-Side Image Compression & Optimization Utility
 *
 * Shrinks 4-8 MB mobile camera photos down to ~80-200 KB (<= 1280px WebP/JPEG)
 * while preserving crisp legibility for handwritten and printed paper invoices.
 * Zero external dependencies; memory-safe for low-RAM Android field devices.
 */
(function (window) {
    'use strict';

    var DEFAULT_MAX_DIMENSION = 1280;
    var DEFAULT_WEBP_QUALITY = 0.72;
    var DEFAULT_JPEG_QUALITY = 0.75;
    var DEFAULT_RETRY_QUALITY = 0.58;
    var RETRY_THRESHOLD_BYTES = 350 * 1024;
    var SKIP_THRESHOLD_BYTES = 180 * 1024;

    var cachedWebpSupport = null;

    /**
     * Detect whether the current browser's <canvas> supports image/webp encoding.
     */
    function supportsWebpEncoding() {
        if (cachedWebpSupport !== null) {
            return cachedWebpSupport;
        }
        try {
            if (typeof document === 'undefined') {
                cachedWebpSupport = false;
                return false;
            }
            var probe = document.createElement('canvas');
            probe.width = 2;
            probe.height = 2;
            var dataUrl = probe.toDataURL('image/webp');
            probe.width = 0;
            probe.height = 0;
            cachedWebpSupport = typeof dataUrl === 'string' && dataUrl.indexOf('data:image/webp') === 0;
        } catch (err) {
            cachedWebpSupport = false;
        }
        return cachedWebpSupport;
    }

    /**
     * Format byte size into concise Arabic KB / MB text (e.g., "135 ك.ب").
     */
    function formatSizeAr(bytes) {
        var size = Number(bytes) || 0;
        if (size <= 0) {
            return '';
        }
        if (size < 1024) {
            return Math.max(1, Math.round(size)) + ' بايت';
        }
        if (size < 1024 * 1024) {
            return Math.max(1, Math.round(size / 1024)) + ' ك.ب';
        }
        return (size / (1024 * 1024)).toFixed(2) + ' م.ب';
    }

    /**
     * Replace the file extension on an existing filename cleanly.
     */
    function buildOutputFilename(originalName, mimeType) {
        var ext = mimeType === 'image/webp' ? '.webp' : '.jpg';
        var base = String(originalName || 'invoice-photo').trim();
        if (!base) {
            base = 'invoice-photo';
        }
        base = base.replace(/\.[a-zA-Z0-9]{2,5}$/, '');
        return base + ext;
    }

    /**
     * Export a <canvas> to a Blob with safe fallback to dataURL decoding if toBlob is unavailable.
     */
    function canvasToBlobAsync(canvas, mimeType, quality) {
        return new Promise(function (resolve, reject) {
            if (typeof canvas.toBlob === 'function') {
                try {
                    canvas.toBlob(function (blob) {
                        if (blob && blob.size > 0) {
                            resolve(blob);
                        } else {
                            reject(new Error('Canvas toBlob returned an empty blob.'));
                        }
                    }, mimeType, quality);
                    return;
                } catch (err) {
                    // Fall through to toDataURL fallback below
                }
            }

            try {
                var dataUrl = canvas.toDataURL(mimeType, quality);
                var parts = dataUrl.split(',');
                if (parts.length < 2) {
                    reject(new Error('Invalid canvas dataURL output.'));
                    return;
                }
                var actualMimeMatch = parts[0].match(/data:([^;]+);base64/);
                var actualMime = actualMimeMatch ? actualMimeMatch[1] : mimeType;
                var binaryStr = atob(parts[1]);
                var len = binaryStr.length;
                var bytes = new Uint8Array(len);
                for (var i = 0; i < len; i++) {
                    bytes[i] = binaryStr.charCodeAt(i);
                }
                resolve(new Blob([bytes], { type: actualMime }));
            } catch (fallbackErr) {
                reject(fallbackErr);
            }
        });
    }

    /**
     * Decode a File/Blob into a drawable image source ({ source, width, height, cleanup }),
     * respecting EXIF orientation via createImageBitmap when supported.
     */
    function decodeDrawableSource(file) {
        if (typeof createImageBitmap === 'function') {
            var bitmapPromise;
            try {
                bitmapPromise = createImageBitmap(file, { imageOrientation: 'from-image' });
            } catch (optErr) {
                bitmapPromise = createImageBitmap(file);
            }

            return bitmapPromise.then(function (bitmap) {
                return {
                    source: bitmap,
                    width: bitmap.width,
                    height: bitmap.height,
                    cleanup: function () {
                        try {
                            if (bitmap && typeof bitmap.close === 'function') {
                                bitmap.close();
                            }
                        } catch (e) {}
                    }
                };
            }).catch(function () {
                return decodeViaImageElement(file);
            });
        }

        return decodeViaImageElement(file);
    }

    /**
     * Fallback decoder using HTMLImageElement + temporary Object URL (always revoked).
     */
    function decodeViaImageElement(file) {
        return new Promise(function (resolve, reject) {
            var objectUrl = null;
            try {
                objectUrl = URL.createObjectURL(file);
            } catch (err) {
                reject(err);
                return;
            }

            var img = new Image();
            var revoked = false;
            function revokeOnce() {
                if (!revoked && objectUrl) {
                    revoked = true;
                    try {
                        URL.revokeObjectURL(objectUrl);
                    } catch (e) {}
                }
            }

            img.onload = function () {
                var w = img.naturalWidth || img.width || 0;
                var h = img.naturalHeight || img.height || 0;
                resolve({
                    source: img,
                    width: w,
                    height: h,
                    cleanup: function () {
                        revokeOnce();
                        img.src = '';
                    }
                });
            };

            img.onerror = function () {
                revokeOnce();
                reject(new Error('Failed to decode image element.'));
            };

            img.src = objectUrl;
        });
    }

    /**
     * Convert a File or Blob into a Base64 Data URL string.
     */
    function blobToDataUrl(blobOrFile) {
        return new Promise(function (resolve, reject) {
            if (!blobOrFile) {
                reject(new Error('لم يتم اختيار صورة.'));
                return;
            }
            var reader = new FileReader();
            reader.onload = function (e) {
                resolve(e.target.result);
            };
            reader.onerror = function () {
                reject(new Error('تعذر قراءة ملف الصورة.'));
            };
            reader.readAsDataURL(blobOrFile);
        });
    }

    /**
     * Compress a File/Blob to <= 1280px WebP (0.72) or JPEG (0.75), retrying at 0.58 if > 350 KB.
     * Always resolves to a File (or original input on error / already-small image).
     */
    function compressImage(file, options) {
        var opts = options || {};
        var maxDimension = Number(opts.maxDimension) > 0 ? Number(opts.maxDimension) : DEFAULT_MAX_DIMENSION;
        var skipThresholdBytes = Number(opts.skipThresholdBytes) > 0 ? Number(opts.skipThresholdBytes) : SKIP_THRESHOLD_BYTES;
        var retryThresholdBytes = Number(opts.retryThresholdBytes) > 0 ? Number(opts.retryThresholdBytes) : RETRY_THRESHOLD_BYTES;
        var retryQuality = Number(opts.retryQuality) > 0 ? Number(opts.retryQuality) : DEFAULT_RETRY_QUALITY;

        if (!file || typeof file !== 'object' || typeof document === 'undefined') {
            return Promise.resolve(file);
        }

        var inputMime = String(file.type || '').toLowerCase();
        if (inputMime && inputMime.indexOf('image/') !== 0) {
            return Promise.resolve(file);
        }

        return decodeDrawableSource(file).then(function (decoded) {
            var srcWidth = Number(decoded.width) || 0;
            var srcHeight = Number(decoded.height) || 0;

            if (srcWidth <= 0 || srcHeight <= 0) {
                decoded.cleanup();
                return file;
            }

            // Already small & within maxDimension: avoid double compression
            var isOptimizedFormat = inputMime === 'image/webp' || inputMime === 'image/jpeg' || inputMime === 'image/jpg';
            if (
                file.size > 0 &&
                file.size <= skipThresholdBytes &&
                srcWidth <= maxDimension &&
                srcHeight <= maxDimension &&
                (isOptimizedFormat || !inputMime)
            ) {
                decoded.cleanup();
                return file;
            }

            // Proportional downscale (never upscale smaller images)
            var targetWidth = srcWidth;
            var targetHeight = srcHeight;
            var largestSide = Math.max(srcWidth, srcHeight);
            if (largestSide > maxDimension) {
                var scale = maxDimension / largestSide;
                targetWidth = Math.max(1, Math.round(srcWidth * scale));
                targetHeight = Math.max(1, Math.round(srcHeight * scale));
            }

            var useWebp = opts.mimeType
                ? opts.mimeType === 'image/webp'
                : supportsWebpEncoding();
            var outputMime = useWebp ? 'image/webp' : 'image/jpeg';
            var initialQuality = Number(opts.quality) > 0
                ? Number(opts.quality)
                : (useWebp ? DEFAULT_WEBP_QUALITY : DEFAULT_JPEG_QUALITY);

            var canvas = document.createElement('canvas');
            canvas.width = targetWidth;
            canvas.height = targetHeight;

            var ctx = canvas.getContext('2d');
            if (!ctx) {
                canvas.width = 0;
                canvas.height = 0;
                decoded.cleanup();
                return file;
            }

            // Fill crisp white backdrop so transparent PNG scans remain legible on paper receipts
            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(0, 0, targetWidth, targetHeight);
            ctx.imageSmoothingEnabled = true;
            if ('imageSmoothingQuality' in ctx) {
                ctx.imageSmoothingQuality = 'high';
            }
            ctx.drawImage(decoded.source, 0, 0, targetWidth, targetHeight);

            // Release decoded bitmap immediately before encoding
            decoded.cleanup();

            function releaseCanvas() {
                try {
                    canvas.width = 0;
                    canvas.height = 0;
                } catch (e) {}
            }

            return canvasToBlobAsync(canvas, outputMime, initialQuality).then(function (firstBlob) {
                // Verify browser didn't silently fall back to image/png when requesting image/webp
                if (outputMime === 'image/webp' && firstBlob.type && firstBlob.type !== 'image/webp') {
                    cachedWebpSupport = false;
                    outputMime = 'image/jpeg';
                    return canvasToBlobAsync(canvas, 'image/jpeg', Number(opts.quality) > 0 ? Number(opts.quality) : DEFAULT_JPEG_QUALITY);
                }
                return firstBlob;
            }).then(function (primaryBlob) {
                if (primaryBlob.size > retryThresholdBytes && retryQuality < initialQuality) {
                    return canvasToBlobAsync(canvas, outputMime, retryQuality).then(function (retryBlob) {
                        return retryBlob && retryBlob.size < primaryBlob.size ? retryBlob : primaryBlob;
                    }).catch(function () {
                        return primaryBlob;
                    });
                }
                return primaryBlob;
            }).then(function (finalBlob) {
                releaseCanvas();

                if (!finalBlob || finalBlob.size <= 0) {
                    return file;
                }

                // If input was already within dimensions and smaller than re-encoded blob, keep original
                if (
                    srcWidth <= maxDimension &&
                    srcHeight <= maxDimension &&
                    file.size > 0 &&
                    finalBlob.size >= file.size &&
                    isOptimizedFormat
                ) {
                    return file;
                }

                var finalMime = finalBlob.type || outputMime;
                var outName = buildOutputFilename(file.name, finalMime);

                try {
                    return new File([finalBlob], outName, {
                        type: finalMime,
                        lastModified: Date.now()
                    });
                } catch (fileCtorErr) {
                    // Older WebView fallback where File constructor isn't callable
                    finalBlob.name = outName;
                    return finalBlob;
                }
            }).catch(function (encodeErr) {
                releaseCanvas();
                if (typeof console !== 'undefined' && console.warn) {
                    console.warn('[JawasImage] Canvas compression fallback to original file:', encodeErr);
                }
                return file;
            });
        }).catch(function (err) {
            if (typeof console !== 'undefined' && console.warn) {
                console.warn('[JawasImage] Image decode fallback to original file:', err);
            }
            return file;
        });
    }

    /**
     * Compress an image File and encode the optimized output directly as a Base64 Data URL
     * for IndexedDB offline outbox queuing without double compression.
     */
    function compressToBase64(file, options) {
        return compressImage(file, options).then(function (optimizedFile) {
            return blobToDataUrl(optimizedFile);
        });
    }

    window.JawasImage = {
        compressImage: compressImage,
        compressToBase64: compressToBase64,
        blobToDataUrl: blobToDataUrl,
        formatSizeAr: formatSizeAr,
        supportsWebpEncoding: supportsWebpEncoding
    };
})(window);
