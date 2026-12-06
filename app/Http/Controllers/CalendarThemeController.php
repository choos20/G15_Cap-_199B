<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CalendarThemeController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate([
            'theme' => ['required', Rule::in(['auto', 'christmas', 'newyear', 'spring', 'summer', 'rainy', 'autumn', 'standard', 'custom'])],
            'accent' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'crop_x' => ['nullable', 'numeric', 'between:0,100'],
            'crop_y' => ['nullable', 'numeric', 'between:0,100'],
            'crop_zoom' => ['nullable', 'numeric', 'between:1,3'],
        ]);
        $id = $request->user()->id;
        if ($request->hasFile('photo') && @getimagesize($request->file('photo')->getRealPath()) === false) {
            throw ValidationException::withMessages(['photo' => 'Choose a valid JPG, PNG, or WebP image.']);
        }
        $old = DB::table('calendar_theme_preferences')->where('user_id', $id)->first();
        if ($data['theme'] === 'custom' && ! $request->hasFile('photo') && ! $old?->photo_path) {
            throw ValidationException::withMessages(['photo' => 'Choose a banner photo for your theme.']);
        }
        $path = $request->hasFile('photo') ? $request->file('photo')->store('calendar-themes/'.$id, 'local') : null;
        if ($request->hasFile('photo') && ! $path) {
            throw ValidationException::withMessages(['photo' => 'The photo could not be saved. Please try again.']);
        }
        try {
            DB::table('calendar_theme_preferences')->updateOrInsert(['user_id' => $id], [
                'theme' => $data['theme'], 'accent' => $data['accent'] ?? $old?->accent ?? '#24553c',
                'photo_path' => $path ?? $old?->photo_path, 'updated_at' => now(), 'created_at' => $old?->created_at ?? now(),
                'crop_x' => $data['crop_x'] ?? $old?->crop_x ?? 50,
                'crop_y' => $data['crop_y'] ?? $old?->crop_y ?? 50,
                'crop_zoom' => $data['crop_zoom'] ?? $old?->crop_zoom ?? 1,
            ]);
        } catch (\Throwable $e) {
            if ($path) Storage::disk('local')->delete($path);
            throw $e;
        }
        if ($path && $old?->photo_path) Storage::disk('local')->delete($old->photo_path);
        return response()->json(['theme' => $data['theme'], 'accent' => $data['accent'] ?? $old?->accent ?? '#24553c', 'has_photo' => (bool) ($path ?? $old?->photo_path)]);
    }

    public function photo(Request $request)
    {
        $path = DB::table('calendar_theme_preferences')->where('user_id', $request->user()->id)->value('photo_path');
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
