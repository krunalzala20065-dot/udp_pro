document.addEventListener('DOMContentLoaded', () => {
    // Mobile sidebar toggle
    const sidebar = document.getElementById('bpSidebar');
    const toggleBtn = document.getElementById('bpMobileToggle');
    if (sidebar && toggleBtn) {
        toggleBtn.addEventListener('click', () => sidebar.classList.toggle('open'));
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 860 && sidebar.classList.contains('open')
                && !sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });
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
                                    <div style="font-weight:600;color:#0f172a;">${escapeHtml(item.title)}</div>
                                    <div style="font-size:12px;color:#64748b;">${escapeHtml(item.subtitle || '')}</div>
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
            const price = tr.querySelector('.bp-line-price');
            const qty = tr.querySelector('.bp-line-qty');
            const removeBtn = tr.querySelector('.bp-remove-line');

            if (select) {
                select.addEventListener('change', () => {
                    const opt = select.options[select.selectedIndex];
                    if (opt && opt.dataset.price) {
                        if (price) price.value = opt.dataset.price;
                        if (desc && opt.dataset.name) desc.value = opt.dataset.name;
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
                    appendBubble('assistant', data.assistant_message.message, data.assistant_message.action_payload);
                }
            } catch {
                appendBubble('assistant', 'Sorry, I encountered a connection error. Please try again.');
            } finally {
                sendBtn.disabled = false;
                input.focus();
            }
        });

        function appendBubble(sender, text, payload = null) {
            const div = document.createElement('div');
            div.className = `bp-msg ${sender === 'user' ? 'bp-msg-user' : 'bp-msg-assistant'}`;
            div.innerHTML = formatAiMarkdown(text);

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
