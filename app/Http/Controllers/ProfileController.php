<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Sale;
use App\Services\SpreadsheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function show(): View
    {
        $user = auth()->user();

        $mySalesCount = Sale::where('user_id', $user->id)->where('status', '!=', 'cancelled')->count();
        $mySalesTotal = (float) Sale::where('user_id', $user->id)->where('status', '!=', 'cancelled')->sum('total_amount');
        $myInvoicesCount = Invoice::where('user_id', $user->id)->count();
        $myCustomersCount = Customer::where('created_by', $user->id)->count();

        $myRecentSales = Sale::with('customer')
            ->where('user_id', $user->id)
            ->latest('sale_date')
            ->latest('id')
            ->limit(6)
            ->get();

        $myActivity = ActivityLog::where('user_id', $user->id)
            ->latest()
            ->limit(10)
            ->get();

        return view('profile.show', compact(
            'user',
            'mySalesCount',
            'mySalesTotal',
            'myInvoicesCount',
            'myCustomersCount',
            'myRecentSales',
            'myActivity'
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'job_title' => ['nullable', 'string', 'max:80'],
            'avatar_color' => ['required', 'string', 'max:20'],
            'avatar_preset' => ['nullable', 'string', 'max:40'],
            'avatar_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $avatarPath = $user->avatar_path;

        if ($request->hasFile('avatar_file')) {
            $dir = public_path('uploads/avatars');
            File::ensureDirectoryExists($dir);
            if ($avatarPath && ! str_starts_with($avatarPath, 'preset:') && File::exists(public_path($avatarPath))) {
                File::delete(public_path($avatarPath));
            }
            $file = $request->file('avatar_file');
            $filename = 'avatar_'.$user->id.'_'.time().'.'.$file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $avatarPath = 'uploads/avatars/'.$filename;
        } elseif (! empty($data['avatar_preset'])) {
            $allowed = ['preset:rocket', 'preset:briefcase', 'preset:crown', 'preset:fox', 'preset:owl', 'preset:star', 'preset:gem', 'preset:spark'];
            if (in_array($data['avatar_preset'], $allowed, true)) {
                $avatarPath = $data['avatar_preset'];
            } elseif ($data['avatar_preset'] === 'initials') {
                $avatarPath = null;
            }
        }

        $user->update([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'job_title' => $data['job_title'] ?? null,
            'avatar_color' => $data['avatar_color'],
            'avatar_path' => $avatarPath,
        ]);

        ActivityLog::record('profile', 'updated', 'Updated personal account profile & avatar.');

        return back()->with('success', 'Your profile & avatar have been updated.');
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
        ]);

        $oldEmail = $user->email;
        $newEmail = trim($data['email']);

        $user->update(['email' => $newEmail]);
        ActivityLog::record('profile', 'email_changed', "Changed login email from {$oldEmail} to {$newEmail}.");

        return back()->with('success', "Your login email has been updated to {$newEmail}.");
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        auth()->user()->update([
            'password' => Hash::make($data['password']),
        ]);

        ActivityLog::record('profile', 'password_changed', 'User updated account password.');

        return back()->with('success', 'Your password has been changed securely.');
    }

    public function exportActivity(SpreadsheetService $sheets): StreamedResponse
    {
        $user = auth()->user();
        $rows = ActivityLog::where('user_id', $user->id)
            ->latest()
            ->limit(250)
            ->get()
            ->map(fn (ActivityLog $log) => [
                $log->created_at?->toDateTimeString(),
                $log->module,
                $log->action,
                $log->description,
            ])
            ->all();

        return $sheets->streamCsv(
            'my_activity_'.date('Ymd_His').'.csv',
            ['Timestamp', 'Module', 'Action', 'Description'],
            $rows
        );
    }
}
