<?php

namespace App\Services;

use App\Models\BusinessProfile;
use Illuminate\Support\Facades\Schema;

class BusinessContext
{
    public static function activeBusinessId(): ?int
    {
        try {
            if (! Schema::hasTable('business_profiles')) {
                return null;
            }

            if (app()->bound('request') && request()->hasSession()) {
                $sessionId = request()->session()->get('active_business_id');
                if ($sessionId && BusinessProfile::where('id', $sessionId)->exists()) {
                    return (int) $sessionId;
                }
            }

            if (auth()->check() && auth()->user()->current_business_id) {
                $uid = (int) auth()->user()->current_business_id;
                if (BusinessProfile::where('id', $uid)->exists()) {
                    return $uid;
                }
            }

            $firstId = BusinessProfile::query()->where('status', 'active')->orderBy('id')->value('id')
                ?? BusinessProfile::query()->orderBy('id')->value('id');

            return $firstId ? (int) $firstId : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function activeBusiness(): ?BusinessProfile
    {
        $id = static::activeBusinessId();

        return $id ? BusinessProfile::find($id) : null;
    }

    public static function setActiveBusinessId(?int $businessId): void
    {
        if (app()->bound('request') && request()->hasSession()) {
            if ($businessId === null) {
                request()->session()->forget('active_business_id');
            } else {
                request()->session()->put('active_business_id', $businessId);
            }
            request()->attributes->remove('bp_shared_view_data');
        }

        if (auth()->check() && $businessId !== null) {
            auth()->user()->update(['current_business_id' => $businessId]);
        }
    }

    public static function accessibleBusinesses()
    {
        if (! Schema::hasTable('business_profiles')) {
            return collect();
        }

        $user = auth()->user();
        if (! $user) {
            return BusinessProfile::where('status', 'active')->orderBy('id')->get();
        }

        if ($user->isSuperAdmin()) {
            return BusinessProfile::orderBy('id')->get();
        }

        $memberIds = $user->businesses()->pluck('business_profiles.id')->all();
        $ownedIds = BusinessProfile::where('user_id', $user->id)->pluck('id')->all();
        $ids = array_unique(array_merge($memberIds, $ownedIds, array_filter([$user->current_business_id])));

        if ($ids === []) {
            return BusinessProfile::where('status', 'active')->orderBy('id')->limit(1)->get();
        }

        return BusinessProfile::whereIn('id', $ids)->orderBy('id')->get();
    }
}
