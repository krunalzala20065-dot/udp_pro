<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\BusinessProfile;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;

class DefaultCatalogService
{
    /**
     * Curated Electronics & Mobile Gadgets Store catalog items.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function electronicsItems(): array
    {
        return [
            [
                'sku' => 'BP-1001',
                'type' => 'product',
                'hsn_sac' => '85183000',
                'gst_rate' => 18,
                'name' => 'ProSound ANC Wireless Earbuds',
                'category' => 'Audio',
                'brand' => 'ProSound Audio',
                'warranty_months' => 12,
                'unit' => 'pcs',
                'cost_price' => 1150,
                'selling_price' => 1999,
                'stock_quantity' => 45,
                'low_stock_threshold' => 10,
                'image_path' => 'images/catalog/earbuds.svg',
                'description' => 'Active Noise Cancellation, 40h battery life & USB-C fast charging case.',
                'highlights' => "42dB Active Noise Cancellation\n40 Hours Total Battery + Fast Charge\nBluetooth 5.3 Low-Latency Mode\nIPX5 Sweat & Splash Resistant",
            ],
            [
                'sku' => 'BP-1002',
                'type' => 'product',
                'hsn_sac' => '85176290',
                'gst_rate' => 18,
                'name' => 'AmoFit Ultra Smartwatch (AMOLED)',
                'category' => 'Wearables',
                'brand' => 'AmoFit Labs',
                'warranty_months' => 12,
                'unit' => 'pcs',
                'cost_price' => 1900,
                'selling_price' => 3499,
                'stock_quantity' => 28,
                'low_stock_threshold' => 8,
                'image_path' => 'images/catalog/smartwatch.svg',
                'description' => '1.96" AMOLED display, Bluetooth calling, SpO2 & 7-day battery backup.',
                'highlights' => "1.96\" Always-On AMOLED Display\nHD Bluetooth Calling & Mic\nSpO2, Heart Rate & Sleep Tracking\nUp to 7 Days Battery Life",
            ],
            [
                'sku' => 'BP-1003',
                'type' => 'product',
                'hsn_sac' => '85076000',
                'gst_rate' => 18,
                'name' => 'VoltMax 20000mAh Fast Power Bank',
                'category' => 'Charging & Power',
                'brand' => 'VoltMax Power',
                'warranty_months' => 18,
                'unit' => 'pcs',
                'cost_price' => 850,
                'selling_price' => 1499,
                'stock_quantity' => 60,
                'low_stock_threshold' => 12,
                'image_path' => 'images/catalog/powerbank.svg',
                'description' => '22.5W dual USB-C & USB-A PD output with smart digital LED percentage meter.',
                'highlights' => "20,000mAh High-Density Li-Poly\n22.5W Dual USB-C PD + USB-A Fast Out\nSmart LED Digital Charge Indicator\nMulti-Layer Surge & Thermal Safety",
            ],
            [
                'sku' => 'BP-1004',
                'type' => 'product',
                'hsn_sac' => '85044090',
                'gst_rate' => 18,
                'name' => 'TurboCharge 65W GaN Type-C Charger',
                'category' => 'Charging & Power',
                'brand' => 'VoltMax Power',
                'warranty_months' => 24,
                'unit' => 'pcs',
                'cost_price' => 650,
                'selling_price' => 1299,
                'stock_quantity' => 50,
                'low_stock_threshold' => 10,
                'image_path' => 'images/catalog/charger.svg',
                'description' => 'Compact GaN 65W multi-port adapter for phones, tablets & Type-C laptops.',
                'highlights' => "65W GaN (Gallium Nitride) Chipset\nDual Type-C + USB-A Simultaneous Charge\nSupports MacBook, Tablets & Phones\nCompact Travel-Ready Foldable Design",
            ],
            [
                'sku' => 'BP-1005',
                'type' => 'product',
                'hsn_sac' => '85182200',
                'gst_rate' => 18,
                'name' => 'SonicBoom 20W Bluetooth Speaker',
                'category' => 'Audio',
                'brand' => 'SonicBoom',
                'warranty_months' => 12,
                'unit' => 'pcs',
                'cost_price' => 1100,
                'selling_price' => 2199,
                'stock_quantity' => 32,
                'low_stock_threshold' => 8,
                'image_path' => 'images/catalog/speaker.svg',
                'description' => 'Deep bass stereo driver, IPX6 splash proof & 15-hour party playback.',
                'highlights' => "20W Deep Bass Stereo Driver\nIPX6 Waterproof Rugged Shell\n15 Hours Continuous Party Playback\nTWS Wireless Dual-Speaker Pairing",
            ],
            [
                'sku' => 'BP-1006',
                'type' => 'product',
                'hsn_sac' => '39269099',
                'gst_rate' => 18,
                'name' => 'MagSafe Kevlar Case + 9H Glass',
                'category' => 'Mobile Accessories',
                'brand' => 'ArmorGuard',
                'warranty_months' => 6,
                'unit' => 'pcs',
                'cost_price' => 220,
                'selling_price' => 599,
                'stock_quantity' => 120,
                'low_stock_threshold' => 20,
                'image_path' => 'images/catalog/case.svg',
                'description' => 'Magnetic ring shockproof bumper bundle with edge-to-edge 9H screen guard.',
                'highlights' => "N52 Strong MagSafe Magnetic Ring\nMilitary-Grade Shockproof Bumper\nIncludes 9H Tempered Edge-to-Edge Glass\nAnti-Fingerprint Matte Kevlar Back",
            ],
            [
                'sku' => 'BP-1007',
                'type' => 'product',
                'hsn_sac' => '85444299',
                'gst_rate' => 18,
                'name' => 'Braided USB-C 100W PD Fast Cable (2m)',
                'category' => 'Mobile Accessories',
                'brand' => 'VoltMax Power',
                'warranty_months' => 12,
                'unit' => 'pcs',
                'cost_price' => 140,
                'selling_price' => 399,
                'stock_quantity' => 150,
                'low_stock_threshold' => 25,
                'image_path' => 'images/catalog/cable.svg',
                'description' => 'Heavy-duty nylon braided E-Marker cable supporting 100W rapid charging.',
                'highlights' => "100W E-Marker Smart Chip USB-C PD\n2-Meter Tangle-Free Double Braided Nylon\n25,000+ Bend Tested Reinforced Tips\nSupports High-Speed Data + Fast Charge",
            ],
            [
                'sku' => 'BP-1008',
                'type' => 'service',
                'hsn_sac' => '998729',
                'gst_rate' => 18,
                'name' => '1-Year Accidental & Screen Care Plan',
                'category' => 'Care & Warranty',
                'brand' => 'BizPilot Care',
                'warranty_months' => 12,
                'unit' => 'plan',
                'cost_price' => 350,
                'selling_price' => 799,
                'stock_quantity' => 200,
                'low_stock_threshold' => 25,
                'image_path' => 'images/catalog/warranty.svg',
                'description' => '12-month priority screen replacement, liquid damage & pick-drop support.',
                'highlights' => "Zero-Deductible Screen Replacement\nAccidental & Liquid Spill Coverage\nFree Doorstep Pickup & Drop Service\n48-Hour Express Turnaround SLA",
            ],
        ];
    }

    /**
     * Apply Electronics & Mobile Gadgets Store catalog + offers for a given business safely.
     */
    public static function applyStorefrontCatalogAndOffers(int $businessId, ?int $adminUserId = null): void
    {
        foreach (self::electronicsItems() as $item) {
            Product::withoutGlobalScope('business')->updateOrCreate(
                ['business_id' => $businessId, 'sku' => $item['sku']],
                [...$item, 'status' => 'active']
            );
        }

        Coupon::withoutGlobalScope('business')->firstOrCreate(
            ['business_id' => $businessId, 'code' => 'WELCOME10'],
            [
                'description' => '10% OFF on Electronics & Mobile Gadgets (Min order ₹499)',
                'discount_type' => 'percent',
                'discount_value' => 10.00,
                'min_order_amount' => 499.00,
                'max_uses' => 500,
                'used_count' => 0,
                'expires_at' => now()->addYear()->toDateString(),
                'is_active' => true,
                'created_by' => $adminUserId,
            ]
        );

        Coupon::withoutGlobalScope('business')->firstOrCreate(
            ['business_id' => $businessId, 'code' => 'FESTIVE200'],
            [
                'description' => 'Flat ₹200 OFF on Gadget Orders above ₹1,499',
                'discount_type' => 'fixed',
                'discount_value' => 200.00,
                'min_order_amount' => 1499.00,
                'max_uses' => 300,
                'used_count' => 0,
                'expires_at' => now()->addYear()->toDateString(),
                'is_active' => true,
                'created_by' => $adminUserId,
            ]
        );

        Announcement::withoutGlobalScope('business')->firstOrCreate(
            ['business_id' => $businessId, 'title' => 'Mega Gadget Launch Sale Live!'],
            [
                'message' => 'Use WELCOME10 for 10% OFF (min ₹499) or FESTIVE200 for ₹200 OFF on orders above ₹1,499 — instant GST invoice & UPI QR checkout!',
                'target' => 'portal',
                'type' => 'success',
                'is_active' => true,
                'created_by' => $adminUserId,
            ]
        );

        $profile = BusinessProfile::find($businessId);
        if ($profile && $profile->industry === 'B2B Commerce & Software Solutions') {
            $profile->update([
                'industry' => 'Electronics & Mobile Gadgets Store',
                'tagline' => 'Smart Audio, Wearables, Fast Charging & Genuine Accessories',
            ]);
        }
    }
}
