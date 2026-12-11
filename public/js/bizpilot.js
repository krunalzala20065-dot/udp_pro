document.addEventListener('DOMContentLoaded', () => {
    // Dark / Light Theme Toggle
    const themeToggle = document.getElementById('bpThemeToggle');
    const syncThemeLabel = () => {
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        document.querySelectorAll('#bpThemeToggle, .bp-theme-toggle-btn').forEach(btn => {
            btn.textContent = isDark ? '☀️ Light' : '🌙 Dark';
        });
    };
    syncThemeLabel();
    const toggleTheme = () => {
        const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
        const next = current === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        try { localStorage.setItem('bp_theme', next); } catch {}
        syncThemeLabel();
    };
    if (themeToggle) {
        themeToggle.addEventListener('click', toggleTheme);
    }
    document.querySelectorAll('.bp-theme-toggle-btn').forEach(btn => {
        if (btn !== themeToggle) btn.addEventListener('click', toggleTheme);
    });

    // Password Visibility Eye Toggle across all password fields
    const eyeOpenSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
    const eyeClosedSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

    document.querySelectorAll('input[type="password"]:not([data-no-eye])').forEach(input => {
        if (input.parentElement?.classList.contains('bp-password-wrap')) return;
        const wrap = document.createElement('div');
        wrap.className = 'bp-password-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'bp-eye-btn';
        btn.setAttribute('aria-label', 'Show password');
        btn.title = 'Show / Hide password';
        btn.innerHTML = eyeOpenSvg;

        btn.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = show ? eyeClosedSvg : eyeOpenSvg;
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });

        wrap.appendChild(btn);
    });

    // Form submit feedback spinner without breaking native validation
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"]:not([data-no-loading])');
            if (btn && !btn.classList.contains('is-loading')) {
                btn.classList.add('is-loading');
            }
        });
    });

    // Mobile sidebar & drawer toggle
    const sidebar = document.getElementById('bpSidebar');
    const toggleBtn = document.getElementById('bpMobileToggle');
    if (sidebar && toggleBtn) {
        toggleBtn.addEventListener('click', () => sidebar.classList.toggle('open'));
        document.querySelectorAll('[data-sidebar-open]').forEach(btn => {
            btn.addEventListener('click', () => sidebar.classList.add('open'));
        });
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 860 && sidebar.classList.contains('open')
                && !sidebar.contains(e.target) && !toggleBtn.contains(e.target)
                && !e.target.closest('[data-sidebar-open]')) {
                sidebar.classList.remove('open');
            }
        });
    }

    const mobileDrawer = document.getElementById('bpMobileDrawer');
    const drawerBackdrop = document.getElementById('bpDrawerBackdrop');
    if (mobileDrawer && drawerBackdrop) {
        const closeDrawer = () => {
            mobileDrawer.classList.remove('open');
            drawerBackdrop.classList.remove('open');
        };
        document.querySelectorAll('[data-drawer-open]').forEach(btn => {
            btn.addEventListener('click', () => {
                mobileDrawer.classList.add('open');
                drawerBackdrop.classList.add('open');
            });
        });
        document.querySelectorAll('[data-drawer-close]').forEach(btn => btn.addEventListener('click', closeDrawer));
        drawerBackdrop.addEventListener('click', closeDrawer);
    }

    // Notification popover
    const notifBtn = document.getElementById('bpNotifBtn');
    const notifPopover = document.getElementById('bpNotifPopover');
    if (notifBtn && notifPopover) {
        notifBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            notifPopover.classList.toggle('open');
        });
        document.addEventListener('click', (e) => {
            if (!notifPopover.contains(e.target) && e.target !== notifBtn) {
                notifPopover.classList.remove('open');
            }
        });
    }

    // Global Search (Ctrl+K)
    const searchInput = document.getElementById('bpGlobalSearch');
    const searchDropdown = document.getElementById('bpSearchDropdown');
    if (searchInput && searchDropdown) {
        let timer = null;
        const searchUrl = searchInput.dataset.url;

        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                searchInput.focus();
            }
        });

        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && searchInput.dataset.resultsUrl && searchInput.value.trim().length >= 2) {
                e.preventDefault();
                window.location.href = `${searchInput.dataset.resultsUrl}?q=${encodeURIComponent(searchInput.value.trim())}`;
            }
        });

        searchInput.addEventListener('input', () => {
            clearTimeout(timer);
            const q = searchInput.value.trim();
            if (q.length < 2) {
                searchDropdown.style.display = 'none';
                searchDropdown.innerHTML = '';
                return;
            }

            timer = setTimeout(async () => {
                try {
                    const res = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (!data.results || data.results.length === 0) {
                        searchDropdown.innerHTML = '<div style="padding:14px;color:#64748b;text-align:center;">No matching records found.</div>';
                    } else {
                        searchDropdown.innerHTML = data.results.map(item => `
                            <a href="${item.url}" class="bp-search-item">
                                <div>
                                    <div style="font-weight:600;color:var(--bp-text);">${escapeHtml(item.title)}</div>
                                    <div style="font-size:12px;color:var(--bp-text-muted);">${escapeHtml(item.subtitle || '')}</div>
                                </div>
                                <span class="bp-badge bp-badge-indigo">${escapeHtml(item.type)}</span>
                            </a>
                        `).join('');
                    }
                    searchDropdown.style.display = 'block';
                } catch {
                    searchDropdown.style.display = 'none';
                }
            }, 220);
        });

        document.addEventListener('click', (e) => {
            if (!searchDropdown.contains(e.target) && e.target !== searchInput) {
                searchDropdown.style.display = 'none';
            }
        });
    }

    // Modal triggers
    document.querySelectorAll('[data-modal-open]').forEach(btn => {
        btn.addEventListener('click', () => {
            const modal = document.getElementById(btn.dataset.modalOpen);
            if (modal) modal.classList.add('open');
        });
    });
    document.querySelectorAll('[data-modal-close]').forEach(btn => {
        btn.addEventListener('click', () => {
            const modal = btn.closest('.bp-modal-backdrop');
            if (modal) modal.classList.remove('open');
        });
    });
    document.querySelectorAll('.bp-modal-backdrop').forEach(backdrop => {
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) backdrop.classList.remove('open');
        });
    });

    // Dynamic Line Items Builder (Sales & Invoices)
    const lineBuilder = document.getElementById('bpLineItemsBuilder');
    if (lineBuilder) {
        const tbody = lineBuilder.querySelector('tbody');
        const templateHtml = document.getElementById('bpLineTemplate')?.innerHTML || '';
        const addBtn = document.getElementById('bpAddLineBtn');
        const taxInput = document.getElementById('bpTaxRate');
        const discountInput = document.getElementById('bpDiscount');
        let rowIdx = tbody.querySelectorAll('tr').length;

        function recalcTotals() {
            let subtotal = 0;
            tbody.querySelectorAll('tr').forEach(tr => {
                const qty = parseFloat(tr.querySelector('.bp-line-qty')?.value || 0);
                const price = parseFloat(tr.querySelector('.bp-line-price')?.value || 0);
                const total = Math.max(0, qty * price);
                const totalEl = tr.querySelector('.bp-line-total');
                if (totalEl) totalEl.textContent = total.toFixed(2);
                subtotal += total;
            });

            const discount = Math.min(subtotal, Math.max(0, parseFloat(discountInput?.value || 0)));
            const taxRate = Math.max(0, parseFloat(taxInput?.value || 0));
            const tax = Math.max(0, subtotal - discount) * (taxRate / 100);
            const grand = Math.max(0, subtotal - discount + tax);

            const subEl = document.getElementById('bpSumSubtotal');
            const taxEl = document.getElementById('bpSumTax');
            const grandEl = document.getElementById('bpSumGrand');
            if (subEl) subEl.textContent = subtotal.toFixed(2);
            if (taxEl) taxEl.textContent = tax.toFixed(2);
            if (grandEl) grandEl.textContent = grand.toFixed(2);
        }

        function bindRowEvents(tr) {
            const select = tr.querySelector('.bp-line-product');
            const desc = tr.querySelector('.bp-line-desc');
            const hsn = tr.querySelector('.bp-line-hsn');
            const price = tr.querySelector('.bp-line-price');
            const qty = tr.querySelector('.bp-line-qty');
            const removeBtn = tr.querySelector('.bp-remove-line');

            if (select) {
                select.addEventListener('change', () => {
                    const opt = select.options[select.selectedIndex];
                    if (opt && opt.dataset.price) {
                        if (price) price.value = opt.dataset.price;
                        if (desc && opt.dataset.name) desc.value = opt.dataset.name;
                        if (hsn) hsn.value = opt.dataset.hsn || '';
                    }
                    recalcTotals();
                });
            }
            if (qty) qty.addEventListener('input', recalcTotals);
            if (price) price.addEventListener('input', recalcTotals);
            if (removeBtn) {
                removeBtn.addEventListener('click', () => {
                    if (tbody.querySelectorAll('tr').length > 1) {
                        tr.remove();
                        recalcTotals();
                    }
                });
            }
        }

        tbody.querySelectorAll('tr').forEach(bindRowEvents);

        if (addBtn && templateHtml) {
            addBtn.addEventListener('click', () => {
                const html = templateHtml.replaceAll('__INDEX__', String(rowIdx++));
                const temp = document.createElement('tbody');
                temp.innerHTML = html.trim();
                const tr = temp.firstElementChild;
                tbody.appendChild(tr);
                bindRowEvents(tr);
                recalcTotals();
            });
        }

        if (taxInput) taxInput.addEventListener('input', recalcTotals);
        if (discountInput) discountInput.addEventListener('input', recalcTotals);
        recalcTotals();
    }

    // AI Assistant live chat submit
    const aiForm = document.getElementById('bpAiChatForm');
    const aiMessages = document.getElementById('bpAiMessages');
    if (aiForm && aiMessages) {
        aiMessages.scrollTop = aiMessages.scrollHeight;

        document.querySelectorAll('.bp-chip[data-prompt]').forEach(chip => {
            chip.addEventListener('click', () => {
                const input = aiForm.querySelector('input[name="message"]');
                if (input) {
                    input.value = chip.dataset.prompt;
                    aiForm.requestSubmit();
                }
            });
        });

        aiForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const input = aiForm.querySelector('input[name="message"]');
            const sendBtn = aiForm.querySelector('button[type="submit"]');
            const msgText = input.value.trim();
            if (!msgText) return;

            appendBubble('user', msgText);
            input.value = '';
            sendBtn.disabled = true;

            try {
                const formData = new FormData(aiForm);
                formData.set('message', msgText);
                const res = await fetch(aiForm.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                const data = await res.json();
                if (data.conversation_id) {
                    const convInput = aiForm.querySelector('input[name="conversation_id"]');
                    if (convInput) convInput.value = data.conversation_id;
                }
                if (data.assistant_message) {
                    appendBubble(
                        'assistant',
                        data.assistant_message.message,
                        data.assistant_message.action_payload,
                        data.assistant_message
                    );
                }
            } catch {
                appendBubble('assistant', 'Sorry, I encountered a connection error. Please try again.');
            } finally {
                sendBtn.disabled = false;
                input.focus();
            }
        });

        function appendBubble(sender, text, payload = null, msgObj = null) {
            const div = document.createElement('div');
            div.className = `bp-msg ${sender === 'user' ? 'bp-msg-user' : 'bp-msg-assistant'}`;
            div.innerHTML = formatAiMarkdown(text);

            if (msgObj && msgObj.action_status === 'pending_confirmation' && msgObj.id) {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const confirmUrl = aiForm.dataset.confirmTemplate.replace('__ID__', msgObj.id);
                const cancelUrl = aiForm.dataset.cancelTemplate.replace('__ID__', msgObj.id);
                const box = document.createElement('div');
                box.style.cssText = 'margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;';
                box.innerHTML = `
                    <form method="POST" action="${confirmUrl}" style="display:inline;">
                        <input type="hidden" name="_token" value="${csrf}">
                        <button type="submit" class="bp-btn bp-btn-sm bp-btn-emerald">Confirm & Execute</button>
                    </form>
                    <form method="POST" action="${cancelUrl}" style="display:inline;">
                        <input type="hidden" name="_token" value="${csrf}">
                        <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline">Cancel</button>
                    </form>
                `;
                div.appendChild(box);
            }

            if (payload && payload.url) {
                const link = document.createElement('div');
                link.style.marginTop = '10px';
                link.innerHTML = `<a href="${payload.url}" class="bp-btn bp-btn-sm bp-btn-soft">${escapeHtml(payload.label || 'Open')} →</a>`;
                div.appendChild(link);
            }

            aiMessages.appendChild(div);
            aiMessages.scrollTop = aiMessages.scrollHeight;
        }
    }
});

function escapeHtml(str) {
    return String(str).replace(/[&<>"']/g, m => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
}

function formatAiMarkdown(text) {
    return escapeHtml(text)
        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
        .replace(/`([^`]+)`/g, '<code>$1</code>');
}

// Smooth KPI Counter Animation (with tabular-nums alignment)
document.addEventListener('DOMContentLoaded', () => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.querySelectorAll('.bp-kpi-val').forEach(el => {
        const raw = el.textContent.trim();
        const match = raw.match(/^([+\-\u2212₹$€£\s]*)(\d[\d,]*(?:\.\d+)?)(%?)$/);
        if (!match) return;

        const prefix = match[1] || '';
        const numStr = match[2];
        const suffix = match[3] || '';
        const target = parseFloat(numStr.replace(/,/g, ''));
        if (!isFinite(target) || target <= 0) return;

        const decMatch = numStr.match(/\.(\d+)$/);
        const decimals = decMatch ? decMatch[1].length : 0;
        const hasCommas = numStr.includes(',');
        const formatter = hasCommas
            ? new Intl.NumberFormat('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals })
            : new Intl.NumberFormat('en-US', { useGrouping: false, minimumFractionDigits: decimals, maximumFractionDigits: decimals });

        const duration = 720;
        const start = performance.now();
        el.classList.add('is-counting');

        const step = now => {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            const current = target * eased;
            el.textContent = prefix + formatter.format(current) + suffix;
            if (progress < 1) {
                requestAnimationFrame(step);
            } else {
                el.textContent = raw;
                el.classList.remove('is-counting');
            }
        };
        requestAnimationFrame(step);
    });
});

// Live Ambient Aurora Waves + Interactive Particles across Workspace & User Panel
(function () {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.querySelectorAll('.bp-live-canvas').forEach(canvas => {
        const ctx = canvas.getContext('2d');
        if (!ctx) return;
        let w = 0, h = 0, pts = [], mx = -999, my = -999, t = 0;

        const resize = () => {
            w = canvas.width = window.innerWidth;
            h = canvas.height = window.innerHeight;
            const count = Math.min(48, Math.max(22, Math.floor((w * h) / 30000)));
            pts = Array.from({ length: count }, () => ({
                x: Math.random() * w,
                y: Math.random() * h,
                vx: (Math.random() - 0.5) * 0.45,
                vy: (Math.random() - 0.5) * 0.45,
                r: Math.random() * 2.4 + 1.4,
            }));
        };

        window.addEventListener('resize', resize);
        window.addEventListener('mousemove', e => {
            const r = canvas.getBoundingClientRect();
            mx = e.clientX - r.left;
            my = e.clientY - r.top;
        }, { passive: true });
        window.addEventListener('mouseleave', () => { mx = -999; my = -999; });
        resize();

        const drawWave = (amp, freq, speed, yOffset, colorTop, colorBottom) => {
            ctx.beginPath();
            ctx.moveTo(0, h);
            for (let x = 0; x <= w; x += 24) {
                const y = h * yOffset + Math.sin(x * freq + t * speed) * amp + Math.cos(x * freq * 0.6 - t * speed * 0.7) * (amp * 0.5);
                ctx.lineTo(x, y);
            }
            ctx.lineTo(w, h);
            ctx.closePath();
            const g = ctx.createLinearGradient(0, h * (yOffset - 0.3), 0, h);
            g.addColorStop(0, colorTop);
            g.addColorStop(1, colorBottom);
            ctx.fillStyle = g;
            ctx.fill();
        };

        const draw = () => {
            t += 0.012;
            ctx.clearRect(0, 0, w, h);
            const dark = document.documentElement.getAttribute('data-theme') === 'dark';
            const isAdmin = document.body.classList.contains('bp-admin-body');

            // Subtle ambient horizon waves in Admin Carbon/Gold or Portal Indigo
            if (isAdmin) {
                drawWave(24, 0.0022, 0.75, 0.84,
                    dark ? 'rgba(217, 119, 6, 0.10)' : 'rgba(180, 83, 9, 0.07)',
                    'transparent');
                drawWave(18, 0.0030, -0.55, 0.90,
                    dark ? 'rgba(161, 161, 170, 0.06)' : 'rgba(24, 24, 27, 0.04)',
                    'transparent');
            }

            // Subtle Cursor Halo
            if (mx > 0 && my > 0) {
                const rg = ctx.createRadialGradient(mx, my, 2, mx, my, 56);
                if (isAdmin) {
                    rg.addColorStop(0, dark ? 'rgba(217, 119, 6, 0.16)' : 'rgba(180, 83, 9, 0.11)');
                } else {
                    rg.addColorStop(0, dark ? 'rgba(99, 102, 241, 0.12)' : 'rgba(79, 70, 229, 0.08)');
                }
                rg.addColorStop(1, 'transparent');
                ctx.fillStyle = rg;
                ctx.fillRect(mx - 56, my - 56, 112, 112);
            }

            const dotColor = isAdmin
                ? (dark ? 'rgba(245, 158, 11, 0.36)' : 'rgba(180, 83, 9, 0.28)')
                : (dark ? 'rgba(148, 163, 184, 0.32)' : 'rgba(79, 70, 229, 0.22)');
            const lineBase = isAdmin
                ? (dark ? '245, 158, 11' : '180, 83, 9')
                : (dark ? '148, 163, 184' : '79, 70, 229');
            const alphaScale = isAdmin
                ? (dark ? 0.19 : 0.14)
                : (dark ? 0.14 : 0.10);

            for (let i = 0; i < pts.length; i++) {
                const p = pts[i];
                p.x += p.vx;
                p.y += p.vy;
                if (p.x < 0 || p.x > w) p.vx *= -1;
                if (p.y < 0 || p.y > h) p.vy *= -1;

                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fillStyle = dotColor;
                ctx.fill();

                for (let j = i + 1; j < pts.length; j++) {
                    const q = pts[j];
                    const d = Math.hypot(p.x - q.x, p.y - q.y);
                    if (d < 135) {
                        ctx.beginPath();
                        ctx.moveTo(p.x, p.y);
                        ctx.lineTo(q.x, q.y);
                        ctx.strokeStyle = `rgba(${lineBase}, ${(alphaScale * (1 - d / 135)).toFixed(3)})`;
                        ctx.lineWidth = 1;
                        ctx.stroke();
                    }
                }
            }
            requestAnimationFrame(draw);
        };
        draw();
    });
})();
