<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (! Schema::hasColumn('products', 'brand')) {
                    $table->string('brand', 80)->nullable()->after('category');
                }
                if (! Schema::hasColumn('products', 'warranty_months')) {
                    $table->unsignedSmallInteger('warranty_months')->nullable()->default(12)->after('gst_rate');
                }
                if (! Schema::hasColumn('products', 'highlights')) {
                    $table->text('highlights')->nullable()->after('description');
                }
            });
        }

        if (Schema::hasTable('sales')) {
            Schema::table('sales', function (Blueprint $table) {
                if (! Schema::hasColumn('sales', 'fulfillment_status')) {
                    $table->string('fulfillment_status', 30)->default('placed')->after('status');
                }
                if (! Schema::hasColumn('sales', 'courier_name')) {
                    $table->string('courier_name', 100)->nullable()->after('fulfillment_status');
                }
                if (! Schema::hasColumn('sales', 'tracking_number')) {
                    $table->string('tracking_number', 100)->nullable()->after('courier_name');
                }
                if (! Schema::hasColumn('sales', 'estimated_delivery_date')) {
                    $table->date('estimated_delivery_date')->nullable()->after('tracking_number');
                }
                if (! Schema::hasColumn('sales', 'packed_at')) {
                    $table->timestamp('packed_at')->nullable()->after('estimated_delivery_date');
                }
                if (! Schema::hasColumn('sales', 'shipped_at')) {
                    $table->timestamp('shipped_at')->nullable()->after('packed_at');
                }
                if (! Schema::hasColumn('sales', 'delivered_at')) {
                    $table->timestamp('delivered_at')->nullable()->after('shipped_at');
                }
            });
        }

        if (! Schema::hasTable('product_reviews')) {
            Schema::create('product_reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->nullable()->constrained('business_profiles')->nullOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
                $table->string('reviewer_name', 120);
                $table->unsignedTinyInteger('rating');
                $table->string('title', 140)->nullable();
                $table->text('comment')->nullable();
                $table->boolean('is_verified_purchase')->default(false);
                $table->boolean('is_approved')->default(true);
                $table->timestamps();

                $table->index(['product_id', 'is_approved']);
            });
        }

        // Enrich existing Electronics SKUs with brand, warranty & key specs cleanly
        if (Schema::hasTable('products')) {
            $meta = [
                'BP-1001' => ['brand' => 'ProSound Audio', 'warranty_months' => 12, 'highlights' => "42dB Active Noise Cancellation\n40 Hours Total Battery + Fast Charge\nBluetooth 5.3 Low-Latency Mode\nIPX5 Sweat & Splash Resistant"],
                'BP-1002' => ['brand' => 'AmoFit Labs', 'warranty_months' => 12, 'highlights' => "1.96\" Always-On AMOLED Display\nHD Bluetooth Calling & Mic\nSpO2, Heart Rate & Sleep Tracking\nUp to 7 Days Battery Life"],
                'BP-1003' => ['brand' => 'VoltMax Power', 'warranty_months' => 18, 'highlights' => "20,000mAh High-Density Li-Poly\n22.5W Dual USB-C PD + USB-A Fast Out\nSmart LED Digital Charge Indicator\nMulti-Layer Surge & Thermal Safety"],
                'BP-1004' => ['brand' => 'VoltMax Power', 'warranty_months' => 24, 'highlights' => "65W GaN (Gallium Nitride) Chipset\nDual Type-C + USB-A Simultaneous Charge\nSupports MacBook, Tablets & Phones\nCompact Travel-Ready Foldable Design"],
                'BP-1005' => ['brand' => 'SonicBoom', 'warranty_months' => 12, 'highlights' => "20W Deep Bass Stereo Driver\nIPX6 Waterproof Rugged Shell\n15 Hours Continuous Party Playback\nTWS Wireless Dual-Speaker Pairing"],
                'BP-1006' => ['brand' => 'ArmorGuard', 'warranty_months' => 6, 'highlights' => "N52 Strong MagSafe Magnetic Ring\nMilitary-Grade Shockproof Bumper\nIncludes 9H Tempered Edge-to-Edge Glass\nAnti-Fingerprint Matte Kevlar Back"],
                'BP-1007' => ['brand' => 'VoltMax Power', 'warranty_months' => 12, 'highlights' => "100W E-Marker Smart Chip USB-C PD\n2-Meter Tangle-Free Double Braided Nylon\n25,000+ Bend Tested Reinforced Tips\nSupports High-Speed Data + Fast Charge"],
                'BP-1008' => ['brand' => 'BizPilot Care', 'warranty_months' => 12, 'highlights' => "Zero-Deductible Screen Replacement\nAccidental & Liquid Spill Coverage\nFree Doorstep Pickup & Drop Service\n48-Hour Express Turnaround SLA"],
            ];

            foreach ($meta as $sku => $fields) {
                DB::table('products')->where('sku', $sku)->update($fields);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_reviews');

        if (Schema::hasTable('sales')) {
            Schema::table('sales', function (Blueprint $table) {
                $cols = array_filter([
                    'fulfillment_status',
                    'courier_name',
                    'tracking_number',
                    'estimated_delivery_date',
                    'packed_at',
                    'shipped_at',
                    'delivered_at',
                ], fn ($col) => Schema::hasColumn('sales', $col));

                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                $cols = array_filter(['brand', 'warranty_months', 'highlights'], fn ($col) => Schema::hasColumn('products', $col));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
