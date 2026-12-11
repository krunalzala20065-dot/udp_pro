<?php

use App\Models\BusinessProfile;
use App\Models\User;
use App\Services\DefaultCatalogService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $profile = BusinessProfile::query()->orderBy('id')->first();
        if (! $profile) {
            return;
        }

        $adminId = User::where('role', 'admin')->value('id');
        DefaultCatalogService::applyStorefrontCatalogAndOffers($profile->id, $adminId);
    }

    public function down(): void
    {
        // Preserve customer & order history safely on rollback.
    }
};
