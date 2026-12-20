(function (window) {
    'use strict';

    var MAX_ROWS = 40;
    var LOGICAL_WIDTH = 720;
    var RENDER_SCALE = 2;

    function safeFilePart(name) {
        var cleaned = String(name || 'عميل')
            .trim()
            .replace(/[\\/:*?"<>|]+/g, '')
            .replace(/\s+/g, '-')
            .slice(0, 40);
        return cleaned || 'عميل';
    }

    function todayAdenDateString() {
        try {
            var parts = new Intl.DateTimeFormat('en-CA', {
                timeZone: 'Asia/Aden',
                year: 'numeric',
                month: '2-digit',
                day: '2-digit'
            }).formatToParts(new Date());
            var map = {};
            parts.forEach(function (p) { map[p.type] = p.value; });
            if (map.year && map.month && map.day) {
                return map.year + '-' + map.month + '-' + map.day;
            }
        } catch (err) {}
        return new Date().toISOString().slice(0, 10);
    }

    function formatMoney(val) {
        var num = Number(val) || 0;
        var hasDecimals = Math.abs(num - Math.round(num)) > 0.001;
        return num.toLocaleString('en-US', {
            minimumFractionDigits: hasDecimals ? 2 : 0,
            maximumFractionDigits: 2
        });
    }

    function currencySymbol(code) {
        if (window.JawasApi && typeof window.JawasApi.currencySymbol === 'function') {
            return window.JawasApi.currencySymbol(code);
        }
        var upper = String(code || 'SAR').toUpperCase();
        if (upper === 'SAR') { return 'ر.س'; }
        if (upper === 'YER') { return 'ر.ي'; }
        if (upper === 'USD') { return '$'; }
        return upper;
    }

    function currencyArabicName(code) {
        var upper = String(code || 'SAR').toUpperCase();
        if (upper === 'SAR') { return 'الريال السعودي (SAR)'; }
        if (upper === 'YER') { return 'الريال اليمني (YER)'; }
        if (upper === 'USD') { return 'الدولار الأمريكي (USD)'; }
        return upper;
    }

    function balanceDisplay(balanceVal, code) {
        var num = Math.round((Number(balanceVal) || 0) * 100) / 100;
        var sym = currencySymbol(code);
        if (window.JawasBalance && typeof window.JawasBalance.text === 'function') {
            return {
                text: window.JawasBalance.text(num, code),
                color: num > 0.009 ? '#b91c1c' : (num < -0.009 ? '#047857' : '#334155')
            };
        }
        if (Math.abs(num) <= 0.009) {
            return { text: 'خالص 0 ' + sym, color: '#334155' };
        }
        if (num > 0) {
            return { text: 'عليه ' + formatMoney(num) + ' ' + sym, color: '#b91c1c' };
        }
        return { text: 'له ' + formatMoney(Math.abs(num)) + ' ' + sym, color: '#047857' };
    }

    function waitForFonts() {
        if (typeof document === 'undefined' || !document.fonts || !document.fonts.ready) {
            return Promise.resolve();
        }
        return Promise.race([
            document.fonts.ready,
            new Promise(function (resolve) { setTimeout(resolve, 600); })
        ]).catch(function () { return undefined; });
    }

    function truncateText(ctx, text, maxWidth) {
        var str = String(text || '');
        if (!str || ctx.measureText(str).width <= maxWidth) {
            return str;
        }
        var ellipsis = '…';
        var len = str.length;
        while (len > 0 && ctx.measureText(str.slice(0, len) + ellipsis).width > maxWidth) {
            len -= 1;
        }
        return str.slice(0, len) + ellipsis;
    }

    function drawRoundedRect(ctx, x, y, w, h, r) {
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.lineTo(x + w - r, y);
        ctx.quadraticCurveTo(x + w, y, x + w, y + r);
        ctx.lineTo(x + w, y + h - r);
        ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
        ctx.lineTo(x + r, y + h);
        ctx.quadraticCurveTo(x, y + h, x, y + h - r);
        ctx.lineTo(x, y + r);
        ctx.quadraticCurveTo(x, y, x + r, y);
        ctx.closePath();
    }

    function movementAccentColor(type) {
        if (type === 'invoice') { return '#dc2626'; }
        if (type === 'payment') { return '#059669'; }
        if (type === 'return') { return '#d97706'; }
        return '#64748b';
    }

    function generateStatementPng(data) {
        var payload = data || {};
        var summaries = Array.isArray(payload.summaries) ? payload.summaries : [];
        var allRows = Array.isArray(payload.rows) ? payload.rows : [];
        var rows = allRows.slice(0, MAX_ROWS);
        var extraCount = Math.max(0, allRows.length - rows.length);
        var fontFamily = 'Cairo, Tahoma, Arial, sans-serif';

        return waitForFonts().then(function () {
            var padX = 28;
            var contentW = LOGICAL_WIDTH - (padX * 2);

            // Compute dynamic logical height cleanly
            var headerH = 148;
            var customerBoxH = payload.customer_meta ? 96 : 74;
            var summarySectionH = 26;
            summaries.forEach(function (sum) {
                var lines = 3; // sales, payments, balance
                if ((Number(sum.returns_credit) || 0) > 0.009) {
                    lines += 1;
                }
                summarySectionH += (42 + (lines * 28) + 18);
            });
            if (summaries.length === 0) {
                summarySectionH += 64;
            }

            var tableHeaderH = 38;
            var rowH = 54;
            var rowsH = rows.length > 0 ? (rows.length * rowH) : 64;
            var extraH = extraCount > 0 ? 34 : 0;
            var footerH = 74;

            var totalH = 20 + headerH + 14 + customerBoxH + 16 + summarySectionH + 14 + tableHeaderH + rowsH + extraH + 20 + footerH + 20;

            var canvas = document.createElement('canvas');
            canvas.width = LOGICAL_WIDTH * RENDER_SCALE;
            canvas.height = totalH * RENDER_SCALE;
            var ctx = canvas.getContext('2d');
            if (!ctx) {
                throw new Error('CANVAS_UNAVAILABLE');
            }

            ctx.scale(RENDER_SCALE, RENDER_SCALE);
            ctx.direction = 'rtl';
            ctx.textBaseline = 'middle';

            // Outer white paper background
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, LOGICAL_WIDTH, totalH);

            // Outer subtle border
            ctx.strokeStyle = '#cbd5e1';
            ctx.lineWidth = 2;
            ctx.strokeRect(10, 10, LOGICAL_WIDTH - 20, totalH - 20);

            // Emerald brand top bar
            ctx.fillStyle = '#065f46';
            ctx.fillRect(10, 10, LOGICAL_WIDTH - 20, 10);

            var y = 36;

            // Brand header
            ctx.textAlign = 'center';
            ctx.fillStyle = '#0f172a';
            ctx.font = '800 28px ' + fontFamily;
            ctx.fillText('شركة جواس', LOGICAL_WIDTH / 2, y + 18);

            ctx.fillStyle = '#065f46';
            ctx.font = '700 18px ' + fontFamily;
            ctx.fillText('سند كشف حساب عميل', LOGICAL_WIDTH / 2, y + 50);

            // Dashed meta bar
            ctx.strokeStyle = '#cbd5e1';
            ctx.lineWidth = 1.5;
            ctx.setLineDash([6, 4]);
            ctx.beginPath();
            ctx.moveTo(padX, y + 76);
            ctx.lineTo(LOGICAL_WIDTH - padX, y + 76);
            ctx.stroke();
            ctx.setLineDash([]);

            ctx.fillStyle = '#475569';
            ctx.font = '700 13px ' + fontFamily;
            ctx.textAlign = 'right';
            ctx.fillText('تاريخ الإصدار: ' + (payload.issued_at_label || ''), LOGICAL_WIDTH - padX, y + 98);
            ctx.textAlign = 'left';
            ctx.fillText('الفترة: ' + (payload.period_label || 'الكل'), padX, y + 98);

            ctx.textAlign = 'right';
            ctx.fillText('الموزع: ' + (payload.distributor_name || ''), LOGICAL_WIDTH - padX, y + 122);

            y += headerH;

            // Customer box
            drawRoundedRect(ctx, padX, y, contentW, customerBoxH, 12);
            ctx.fillStyle = '#f8fafc';
            ctx.fill();
            ctx.strokeStyle = '#cbd5e1';
            ctx.lineWidth = 1.5;
            ctx.stroke();

            ctx.textAlign = 'right';
            ctx.fillStyle = '#64748b';
            ctx.font = '700 12px ' + fontFamily;
            ctx.fillText('العميل / البقالة', LOGICAL_WIDTH - padX - 16, y + 20);

            ctx.fillStyle = '#0f172a';
            ctx.font = '800 20px ' + fontFamily;
            ctx.fillText(truncateText(ctx, payload.customer_name || 'عميل', contentW - 32), LOGICAL_WIDTH - padX - 16, y + 48);

            if (payload.customer_meta) {
                ctx.fillStyle = '#475569';
                ctx.font = '600 13px ' + fontFamily;
                ctx.fillText(truncateText(ctx, payload.customer_meta, contentW - 32), LOGICAL_WIDTH - padX - 16, y + 74);
            }

            y += customerBoxH + 18;

            // Per-currency financial summaries (never mixing currencies)
            ctx.textAlign = 'right';
            ctx.fillStyle = '#0f172a';
            ctx.font = '800 15px ' + fontFamily;
            ctx.fillText('الملخص المالي حسب العملة', LOGICAL_WIDTH - padX, y + 8);
            y += 26;

            if (summaries.length === 0) {
                drawRoundedRect(ctx, padX, y, contentW, 52, 10);
                ctx.fillStyle = '#f8fafc';
                ctx.fill();
                ctx.strokeStyle = '#e2e8f0';
                ctx.stroke();
                ctx.textAlign = 'center';
                ctx.fillStyle = '#64748b';
                ctx.font = '700 14px ' + fontFamily;
                ctx.fillText('لا توجد أرصدة أو حركات للعرض', LOGICAL_WIDTH / 2, y + 26);
                y += 64;
            } else {
                summaries.forEach(function (sum) {
                    var hasReturns = (Number(sum.returns_credit) || 0) > 0.009;
                    var boxH = 42 + ((hasReturns ? 4 : 3) * 28) + 8;
                    var sym = sum.symbol || currencySymbol(sum.currency_code);

                    drawRoundedRect(ctx, padX, y, contentW, boxH, 12);
                    ctx.fillStyle = '#ffffff';
                    ctx.fill();
                    ctx.strokeStyle = '#94a3b8';
                    ctx.lineWidth = 1.5;
                    ctx.stroke();

                    // Box title strip
                    drawRoundedRect(ctx, padX + 1, y + 1, contentW - 2, 34, 11);
                    ctx.fillStyle = '#ecfdf5';
                    ctx.fill();
                    ctx.fillRect(padX + 1, y + 20, contentW - 2, 15);

                    ctx.textAlign = 'right';
                    ctx.fillStyle = '#065f46';
                    ctx.font = '800 14px ' + fontFamily;
                    ctx.fillText('حساب ' + currencyArabicName(sum.currency_code), LOGICAL_WIDTH - padX - 14, y + 18);

                    var ry = y + 52;
                    var drawSummaryLine = function (label, valText, valColor, bold) {
                        ctx.textAlign = 'right';
                        ctx.fillStyle = bold ? '#0f172a' : '#334155';
                        ctx.font = (bold ? '800 15px ' : '700 13px ') + fontFamily;
                        ctx.fillText(label, LOGICAL_WIDTH - padX - 16, ry);

                        ctx.textAlign = 'left';
                        ctx.fillStyle = valColor;
                        ctx.font = (bold ? '800 16px ' : '800 14px ') + fontFamily;
                        ctx.fillText(valText, padX + 16, ry);
                        ry += 28;
                    };

                    drawSummaryLine('إجمالي المبيعات (عليه):', formatMoney(sum.sales_debit || 0) + ' ' + sym, '#b91c1c', false);
                    drawSummaryLine('إجمالي التحصيلات (له):', formatMoney(sum.payments_credit || 0) + ' ' + sym, '#047857', false);
                    if (hasReturns) {
                        drawSummaryLine('إجمالي المرتجعات (خصم مديونية):', formatMoney(sum.returns_credit || 0) + ' ' + sym, '#b45309', false);
                    }

                    // Divider before current balance
                    ctx.strokeStyle = '#cbd5e1';
                    ctx.lineWidth = 1;
                    ctx.beginPath();
                    ctx.moveTo(padX + 12, ry - 14);
                    ctx.lineTo(LOGICAL_WIDTH - padX - 12, ry - 14);
                    ctx.stroke();

                    var bal = balanceDisplay(sum.current_balance, sum.currency_code);
                    drawSummaryLine('الرصيد الحالي:', bal.text, bal.color, true);

                    y += boxH + 12;
                });
            }

            y += 6;

            // Movements table header
            ctx.fillStyle = '#0f172a';
            drawRoundedRect(ctx, padX, y, contentW, tableHeaderH, 8);
            ctx.fill();

            ctx.fillStyle = '#ffffff';
            ctx.font = '800 13px ' + fontFamily;
            ctx.textAlign = 'right';
            ctx.fillText('البيان / الحركة', LOGICAL_WIDTH - padX - 14, y + (tableHeaderH / 2));
            ctx.textAlign = 'center';
            ctx.fillText('التاريخ', padX + 200, y + (tableHeaderH / 2));
            ctx.textAlign = 'left';
            ctx.fillText('المبلغ', padX + 14, y + (tableHeaderH / 2));
            y += tableHeaderH;

            if (rows.length === 0) {
                ctx.fillStyle = '#f8fafc';
                ctx.fillRect(padX, y, contentW, 64);
                ctx.strokeStyle = '#e2e8f0';
                ctx.strokeRect(padX, y, contentW, 64);
                ctx.textAlign = 'center';
                ctx.fillStyle = '#64748b';
                ctx.font = '700 13px ' + fontFamily;
                ctx.fillText('لا توجد حركات مسجلة ضمن الفترة المحددة', LOGICAL_WIDTH / 2, y + 32);
                y += 64;
            } else {
                rows.forEach(function (row, idx) {
                    ctx.fillStyle = idx % 2 === 0 ? '#ffffff' : '#f8fafc';
                    ctx.fillRect(padX, y, contentW, rowH);

                    ctx.strokeStyle = '#e2e8f0';
                    ctx.lineWidth = 1;
                    ctx.beginPath();
                    ctx.moveTo(padX, y + rowH);
                    ctx.lineTo(LOGICAL_WIDTH - padX, y + rowH);
                    ctx.stroke();

                    // Right accent bar
                    ctx.fillStyle = movementAccentColor(row.entry_type);
                    ctx.fillRect(LOGICAL_WIDTH - padX - 4, y + 6, 4, rowH - 12);

                    // Movement title + subtitle
                    ctx.textAlign = 'right';
                    ctx.fillStyle = '#0f172a';
                    ctx.font = '800 13px ' + fontFamily;
                    ctx.fillText(truncateText(ctx, row.label || '', 260), LOGICAL_WIDTH - padX - 14, y + 19);

                    if (row.sublabel) {
                        ctx.fillStyle = '#64748b';
                        ctx.font = '600 11px ' + fontFamily;
                        ctx.fillText(truncateText(ctx, row.sublabel, 260), LOGICAL_WIDTH - padX - 14, y + 38);
                    }

                    // Date
                    ctx.textAlign = 'center';
                    ctx.fillStyle = '#475569';
                    ctx.font = '700 11px ' + fontFamily;
                    ctx.fillText(truncateText(ctx, row.date_label || '', 130), padX + 200, y + (rowH / 2));

                    // Amount
                    ctx.textAlign = 'left';
                    ctx.fillStyle = movementAccentColor(row.entry_type);
                    ctx.font = '800 13px ' + fontFamily;
                    ctx.fillText(row.amount_text || '', padX + 14, y + (rowH / 2));

                    y += rowH;
                });
            }

            if (extraCount > 0) {
                ctx.fillStyle = '#f1f5f9';
                ctx.fillRect(padX, y, contentW, 34);
                ctx.textAlign = 'center';
                ctx.fillStyle = '#475569';
                ctx.font = '700 12px ' + fontFamily;
                ctx.fillText('+ ' + extraCount + ' حركة إضافية', LOGICAL_WIDTH / 2, y + 17);
                y += 34;
            }

            y += 18;

            // Footer
            ctx.strokeStyle = '#cbd5e1';
            ctx.lineWidth = 1.5;
            ctx.setLineDash([6, 4]);
            ctx.beginPath();
            ctx.moveTo(padX, y);
            ctx.lineTo(LOGICAL_WIDTH - padX, y);
            ctx.stroke();
            ctx.setLineDash([]);

            ctx.textAlign = 'center';
            ctx.fillStyle = '#0f172a';
            ctx.font = '800 13px ' + fontFamily;
            ctx.fillText('شكراً لتعاملكم مع شركة جواس — كشف حساب للمراجعة والمطابقة', LOGICAL_WIDTH / 2, y + 28);

            ctx.fillStyle = '#64748b';
            ctx.font = '600 11px ' + fontFamily;
            ctx.fillText('تم إنشاء هذا السند إلكترونياً من نظام الموزعين الميداني', LOGICAL_WIDTH / 2, y + 50);

            var filename = 'كشف-حساب-' + safeFilePart(payload.customer_name) + '-' + todayAdenDateString() + '.png';

            return new Promise(function (resolve, reject) {
                canvas.toBlob(function (blob) {
                    if (!blob) {
                        reject(new Error('PNG_EXPORT_FAILED'));
                        return;
                    }
                    var file = null;
                    try {
                        file = new File([blob], filename, { type: 'image/png' });
                    } catch (err) {
                        file = null;
                    }
                    resolve({
                        blob: blob,
                        file: file,
                        filename: filename
                    });
                }, 'image/png');
            });
        });
    }

    function downloadPng(blobOrFile, filename) {
        if (!blobOrFile) {
            return false;
        }
        var url = URL.createObjectURL(blobOrFile);
        var link = document.createElement('a');
        link.href = url;
        link.download = filename || 'jawas-statement.png';
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        setTimeout(function () {
            try {
                if (link.parentNode) {
                    link.parentNode.removeChild(link);
                }
                URL.revokeObjectURL(url);
            } catch (err) {}
        }, 1500);
        return true;
    }

    window.JawasStatementImage = {
        MAX_ROWS: MAX_ROWS,
        generateStatementPng: generateStatementPng,
        downloadPng: downloadPng
    };
})(window);
