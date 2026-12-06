/**
 * BizPilot Zero-Dependency Responsive SVG Chart Engine
 */
window.BizPilotCharts = (function () {
    function renderBarComparison(containerId, labels, seriesA, seriesB, opts = {}) {
        const el = document.getElementById(containerId);
        if (!el) return;

        const nameA = opts.nameA || 'Revenue';
        const nameB = opts.nameB || 'Expenses';
        const colorA = opts.colorA || '#4f46e5';
        const colorB = opts.colorB || '#10b981';
        const prefix = opts.prefix || '₹';

        const width = Math.max(340, el.clientWidth || 560);
        const height = opts.height || 260;
        const pad = { top: 24, right: 16, bottom: 38, left: 54 };
        const plotW = width - pad.left - pad.right;
        const plotH = height - pad.top - pad.bottom;

        const maxVal = Math.max(10, ...seriesA, ...seriesB) * 1.15;
        const count = Math.max(1, labels.length);
        const groupW = plotW / count;
        const barW = Math.min(24, Math.max(8, groupW * 0.28));

        let svg = `<svg viewBox="0 0 ${width} ${height}" width="100%" height="${height}" style="overflow:visible;">`;

        // Horizontal gridlines
        for (let i = 0; i <= 4; i++) {
            const val = (maxVal / 4) * i;
            const y = pad.top + plotH - (val / maxVal) * plotH;
            svg += `<line x1="${pad.left}" y1="${y}" x2="${width - pad.right}" y2="${y}" stroke="#e2e8f0" stroke-dasharray="3,3" />`;
            const lbl = val >= 1000 ? `${prefix}${(val / 1000).toFixed(1)}k` : `${prefix}${Math.round(val)}`;
            svg += `<text x="${pad.left - 8}" y="${y + 4}" text-anchor="end" font-size="11" fill="#64748b">${lbl}</text>`;
        }

        // Bars
        labels.forEach((label, idx) => {
            const cx = pad.left + groupW * idx + groupW / 2;
            const vA = Number(seriesA[idx] || 0);
            const vB = Number(seriesB[idx] || 0);
            const hA = (vA / maxVal) * plotH;
            const hB = (vB / maxVal) * plotH;

            const xA = cx - barW - 2;
            const yA = pad.top + plotH - hA;
            const xB = cx + 2;
            const yB = pad.top + plotH - hB;

            svg += `<rect x="${xA}" y="${yA}" width="${barW}" height="${Math.max(1, hA)}" rx="4" fill="${colorA}">
                        <title>${label} · ${nameA}: ${prefix}${vA.toLocaleString()}</title>
                    </rect>`;
            svg += `<rect x="${xB}" y="${yB}" width="${barW}" height="${Math.max(1, hB)}" rx="4" fill="${colorB}">
                        <title>${label} · ${nameB}: ${prefix}${vB.toLocaleString()}</title>
                    </rect>`;
            svg += `<text x="${cx}" y="${height - 12}" text-anchor="middle" font-size="11" fill="#64748b">${label}</text>`;
        });

        svg += `</svg>`;
        svg += `<div style="display:flex;gap:16px;justify-content:center;margin-top:6px;font-size:12px;color:#475569;">
                    <span style="display:inline-flex;align-items:center;gap:6px;"><span style="width:10px;height:10px;border-radius:3px;background:${colorA};display:inline-block;"></span>${nameA}</span>
                    <span style="display:inline-flex;align-items:center;gap:6px;"><span style="width:10px;height:10px;border-radius:3px;background:${colorB};display:inline-block;"></span>${nameB}</span>
                </div>`;

        el.innerHTML = svg;
    }

    function renderDonut(containerId, items) {
        const el = document.getElementById(containerId);
        if (!el) return;

        const total = items.reduce((sum, it) => sum + Number(it.value || 0), 0);
        if (total <= 0) {
            el.innerHTML = '<div style="padding:36px;text-align:center;color:#94a3b8;">No distribution data yet.</div>';
            return;
        }

        const size = 180;
        const r = 64;
        const cx = size / 2;
        const cy = size / 2;
        const circumference = 2 * Math.PI * r;
        let offset = 0;

        let circles = '';
        items.forEach((it) => {
            const val = Number(it.value || 0);
            if (val <= 0) return;
            const dash = (val / total) * circumference;
            circles += `<circle cx="${cx}" cy="${cy}" r="${r}" fill="none" stroke="${it.color}" stroke-width="22"
                stroke-dasharray="${dash} ${circumference}" stroke-dashoffset="${-offset}">
                <title>${it.label}: ${val}</title>
            </circle>`;
            offset += dash;
        });

        const legend = items.map((it) => `
            <div style="display:flex;align-items:center;justify-content:space-between;font-size:12.5px;padding:4px 0;">
                <span style="display:inline-flex;align-items:center;gap:7px;color:#334155;">
                    <span style="width:9px;height:9px;border-radius:99px;background:${it.color};display:inline-block;"></span>
                    ${it.label}
                </span>
                <strong style="color:#0f172a;">${it.value}</strong>
            </div>
        `).join('');

        el.innerHTML = `
            <div style="display:flex;align-items:center;justify-content:space-around;gap:18px;flex-wrap:wrap;">
                <svg width="${size}" height="${size}" viewBox="0 0 ${size} ${size}" style="transform:rotate(-90deg);">
                    <circle cx="${cx}" cy="${cy}" r="${r}" fill="none" stroke="#f1f5f9" stroke-width="22"/>
                    ${circles}
                </svg>
                <div style="flex:1;min-width:140px;">${legend}</div>
            </div>`;
    }

    return { renderBarComparison, renderDonut };
})();
