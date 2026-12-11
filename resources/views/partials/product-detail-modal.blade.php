@php
    $sym = $sym ?? ($profile->currency_symbol ?? '₹');
    $catalogPayload = $products->map(function ($p) {
        $reviews = $p->relationLoaded('approvedReviews') ? $p->approvedReviews : collect();
        $avg = isset($p->approved_rating_avg) ? round((float) $p->approved_rating_avg, 1) : ($reviews->count() ? round((float) $reviews->avg('rating'), 1) : 0);
        $count = isset($p->approved_reviews_count) ? (int) $p->approved_reviews_count : $reviews->count();

        return [
            'id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku,
            'brand' => $p->brand ?: ($profile->business_name ?? 'BizPilot'),
            'category' => $p->category ?: 'General',
            'type' => $p->type ?: 'product',
            'hsn_sac' => $p->hsn_sac ?: '—',
            'gst_rate' => number_format((float) ($p->gst_rate ?? ($profile->default_tax_rate ?? 18)), 0),
            'warranty_months' => (int) ($p->warranty_months ?? 0),
            'price' => (float) $p->selling_price,
            'stock' => (int) $p->stock_quantity,
            'unit' => $p->unit ?: 'pcs',
            'image' => $p->imageUrl(),
            'description' => $p->description ?: '',
            'highlights' => method_exists($p, 'highlightList') ? $p->highlightList() : [],
            'avg_rating' => $avg,
            'reviews_count' => $count,
            'reviews' => $reviews->map(fn ($r) => [
                'name' => $r->reviewer_name,
                'rating' => (int) $r->rating,
                'title' => $r->title,
                'comment' => $r->comment,
                'verified' => (bool) $r->is_verified_purchase,
                'date' => $r->created_at?->format('M d, Y') ?? 'Recent',
            ])->values()->all(),
        ];
    })->keyBy('id');
    $canSubmitReview = auth()->check() && auth()->user()->isPortalUser();
@endphp

<div id="bpProductModalBackdrop" class="bp-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="bpPmTitle">
    <div class="bp-modal" style="max-width:720px;max-height:90vh;display:flex;flex-direction:column;">
        <div class="bp-card-head" style="flex-shrink:0;">
            <div style="min-width:0;">
                <div id="bpPmBrandSku" style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--bp-primary);"></div>
                <h2 id="bpPmTitle" class="bp-card-title" style="font-size:17px;">Product Details</h2>
            </div>
            <button type="button" id="bpPmCloseBtn" class="bp-btn bp-btn-sm bp-btn-outline" aria-label="Close product modal">✕</button>
        </div>

        <div style="padding:20px;overflow-y:auto;display:flex;flex-direction:column;gap:18px;flex:1;">
            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(230px, 1fr));gap:18px;align-items:start;">
                <div style="border-radius:12px;overflow:hidden;border:1px solid var(--bp-border);background:var(--bp-surface-alt);height:210px;display:flex;align-items:center;justify-content:center;">
                    <img id="bpPmImage" src="" alt="" style="width:100%;height:100%;object-fit:cover;display:none;">
                    <span id="bpPmIcon" style="font-size:48px;display:none;">📦</span>
                </div>

                <div style="display:flex;flex-direction:column;gap:10px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                        <span id="bpPmPrice" style="font-size:24px;font-weight:800;color:var(--bp-primary);"></span>
                        <span id="bpPmRatingPill" class="bp-badge bp-badge-amber"></span>
                    </div>

                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                        <span id="bpPmWarrantyBadge" class="bp-badge bp-badge-indigo"></span>
                        <span id="bpPmTaxBadge" class="bp-badge bp-badge-slate"></span>
                        <span id="bpPmStockBadge" class="bp-badge bp-badge-emerald"></span>
                    </div>

                    <p id="bpPmDesc" style="margin:2px 0 0;font-size:13.5px;color:var(--bp-text-muted);line-height:1.55;"></p>

                    <div style="display:flex;align-items:center;gap:10px;padding-top:6px;flex-wrap:wrap;">
                        <button type="button" id="bpPmAddBtn" class="bp-btn bp-btn-emerald" style="flex:1;min-width:150px;">+ Add to Cart</button>
                        <button type="button" id="bpPmCheckoutBtn" class="bp-btn bp-btn-outline">Open Cart →</button>
                    </div>
                </div>
            </div>

            <div id="bpPmSpecsWrap" style="padding:14px 16px;border-radius:12px;background:var(--bp-surface-alt);border:1px solid var(--bp-border);display:none;">
                <div style="font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--bp-text-muted);margin-bottom:8px;">Key Specifications</div>
                <ul id="bpPmSpecsList" style="margin:0;padding-left:18px;display:grid;grid-template-columns:repeat(auto-fit, minmax(210px, 1fr));gap:6px 16px;font-size:13px;color:var(--bp-text);"></ul>
            </div>

            <div style="border-top:1px solid var(--bp-border);padding-top:16px;display:flex;flex-direction:column;gap:12px;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                    <h3 style="margin:0;font-size:15px;font-weight:700;">Customer Ratings &amp; Reviews</h3>
                    <span id="bpPmReviewSummary" style="font-size:12.5px;color:var(--bp-text-muted);"></span>
                </div>

                <div id="bpPmReviewsList" style="display:flex;flex-direction:column;gap:10px;"></div>

                @if($canSubmitReview)
                    <form id="bpPmReviewForm" method="POST" action="" style="padding:14px;border-radius:12px;background:var(--bp-surface-alt);border:1px solid var(--bp-border);display:flex;flex-direction:column;gap:10px;">
                        @csrf
                        <div style="font-size:13px;font-weight:700;">Write or Update Your Review</div>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(150px, 1fr));gap:10px;">
                            <select name="rating" class="bp-select" required>
                                <option value="5">★★★★★ (5/5)</option>
                                <option value="4">★★★★☆ (4/5)</option>
                                <option value="3">★★★☆☆ (3/5)</option>
                                <option value="2">★★☆☆☆ (2/5)</option>
                                <option value="1">★☆☆☆☆ (1/5)</option>
                            </select>
                            <input type="text" name="title" placeholder="Headline (e.g. Awesome ANC sound!)" class="bp-input" maxlength="140">
                        </div>
                        <textarea name="comment" rows="2" placeholder="Share your experience with build quality, battery, or delivery..." class="bp-textarea" maxlength="1000"></textarea>
                        <div style="display:flex;justify-content:flex-end;">
                            <button type="submit" class="bp-btn bp-btn-sm bp-btn-primary">Submit Review</button>
                        </div>
                    </form>
                @else
                    <div style="padding:12px 14px;border-radius:10px;background:var(--bp-primary-soft);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                        <span style="font-size:12.5px;font-weight:600;color:var(--bp-text);">Purchased an item? Sign in to post a verified star rating &amp; review.</span>
                        <a href="{{ route('user.login') }}" class="bp-btn bp-btn-sm bp-btn-primary">Sign In to Review</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const productsMap = @json($catalogPayload);
    const sym = @json($sym);
    const reviewActionTpl = @json(route('user.products.review', ['product' => '__PID__']));
    const backdrop = document.getElementById('bpProductModalBackdrop');
    if (!backdrop) return;

    let currentProductId = null;

    function esc(v) {
        return String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function renderStars(avg) {
        const n = Math.round(avg || 0);
        return '★'.repeat(Math.max(0, Math.min(5, n))) + '☆'.repeat(Math.max(0, 5 - n));
    }

    function openProductModal(id) {
        const p = productsMap[id];
        if (!p) return;
        currentProductId = id;

        document.getElementById('bpPmBrandSku').textContent = `${p.brand} · ${p.category} · ${p.sku}`;
        document.getElementById('bpPmTitle').textContent = p.name;
        document.getElementById('bpPmPrice').textContent = sym + Number(p.price).toFixed(2);
        document.getElementById('bpPmDesc').textContent = p.description || 'Genuine certified hardware billed with instant GST invoice.';

        const imgEl = document.getElementById('bpPmImage');
        const iconEl = document.getElementById('bpPmIcon');
        if (p.image) {
            imgEl.src = p.image;
            imgEl.alt = p.name;
            imgEl.style.display = 'block';
            iconEl.style.display = 'none';
        } else {
            imgEl.style.display = 'none';
            iconEl.textContent = p.type === 'service' ? '⚡' : '📦';
            iconEl.style.display = 'inline';
        }

        const warrantyBadge = document.getElementById('bpPmWarrantyBadge');
        warrantyBadge.style.display = p.warranty_months > 0 ? 'inline-flex' : 'none';
        warrantyBadge.textContent = p.warranty_months > 0 ? `🛡️ ${p.warranty_months}M Warranty` : '';

        document.getElementById('bpPmTaxBadge').textContent = `GST ${p.gst_rate}% · HSN ${p.hsn_sac}`;
        document.getElementById('bpPmStockBadge').textContent = p.stock > 0 ? (p.stock <= 10 ? `Only ${p.stock} left in stock` : 'In Stock · Ready to Ship') : 'Out of Stock';

        const ratingPill = document.getElementById('bpPmRatingPill');
        ratingPill.textContent = p.reviews_count > 0 ? `★ ${p.avg_rating} (${p.reviews_count})` : '★ New Release';

        const specsWrap = document.getElementById('bpPmSpecsWrap');
        const specsList = document.getElementById('bpPmSpecsList');
        specsList.innerHTML = '';
        if (Array.isArray(p.highlights) && p.highlights.length > 0) {
            p.highlights.forEach(line => {
                const li = document.createElement('li');
                li.textContent = line;
                specsList.appendChild(li);
            });
            specsWrap.style.display = 'block';
        } else {
            specsWrap.style.display = 'none';
        }

        const reviewsList = document.getElementById('bpPmReviewsList');
        const reviewSummary = document.getElementById('bpPmReviewSummary');
        reviewsList.innerHTML = '';
        if (p.reviews_count > 0 && Array.isArray(p.reviews) && p.reviews.length > 0) {
            reviewSummary.textContent = `${p.avg_rating} out of 5 (${p.reviews_count} review${p.reviews_count === 1 ? '' : 's'})`;
            p.reviews.forEach(r => {
                const box = document.createElement('div');
                box.style.cssText = 'padding:11px 13px;border-radius:10px;border:1px solid var(--bp-border);background:var(--bp-surface);';
                box.innerHTML = `
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                            <span style="color:var(--bp-amber);font-weight:700;letter-spacing:1px;">${renderStars(r.rating)}</span>
                            <strong style="font-size:13px;">${esc(r.title || 'Customer Review')}</strong>
                            ${r.verified ? '<span class="bp-badge bp-badge-emerald" style="font-size:10px;padding:1px 7px;">Verified Buyer</span>' : ''}
                        </div>
                        <span style="font-size:11.5px;color:var(--bp-text-muted);">${esc(r.name)} · ${esc(r.date)}</span>
                    </div>
                    ${r.comment ? `<p style="margin:6px 0 0;font-size:12.5px;color:var(--bp-text-muted);line-height:1.45;">${esc(r.comment)}</p>` : ''}
                `;
                reviewsList.appendChild(box);
            });
        } else {
            reviewSummary.textContent = 'No reviews yet';
            reviewsList.innerHTML = '<div style="padding:12px;border-radius:10px;border:1px dashed var(--bp-border);font-size:12.5px;color:var(--bp-text-muted);text-align:center;">No customer reviews yet. Be the first to rate this product!</div>';
        }

        const reviewForm = document.getElementById('bpPmReviewForm');
        if (reviewForm) {
            reviewForm.action = reviewActionTpl.replace('__PID__', String(id));
        }

        backdrop.classList.add('open');
    }

    function closeProductModal() {
        backdrop.classList.remove('open');
    }

    document.querySelectorAll('[data-product-open]').forEach(el => {
        el.addEventListener('click', (e) => {
            if (e.target.closest('button, a, input, form')) return;
            openProductModal(el.dataset.productOpen);
        });
    });

    document.querySelectorAll('[data-product-btn]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            openProductModal(btn.dataset.productBtn);
        });
    });

    document.getElementById('bpPmCloseBtn')?.addEventListener('click', closeProductModal);
    backdrop.addEventListener('click', (e) => {
        if (e.target === backdrop) closeProductModal();
    });

    document.getElementById('bpPmAddBtn')?.addEventListener('click', () => {
        if (!currentProductId) return;
        const inp = document.querySelector(`input[name="quantities[${currentProductId}]"]`);
        if (!inp) return;
        const max = parseInt(inp.getAttribute('max') || '9999', 10);
        inp.value = Math.min(max, Math.max(1, (parseInt(inp.value || '0', 10) || 0) + 1));
        inp.dispatchEvent(new Event('input'));
        closeProductModal();
    });

    document.getElementById('bpPmCheckoutBtn')?.addEventListener('click', () => {
        closeProductModal();
        document.querySelector('[data-cart-open]')?.click();
    });
});
</script>
