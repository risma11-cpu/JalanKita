<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($request->user()->id)],
            // Akun admin dari seeder belum punya nomor, jadi boleh kosong untuk admin.
            'phone' => [$request->user()->isAdmin() ? 'nullable' : 'required', 'string', 'regex:/^[0-9+\-\s]{9,20}$/'],
        ]);

        $request->user()->update($data);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);

        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();

        return back()->with('success', 'Kata sandi berhasil diganti.');
    }

    /** Menampilkan foto milik akun yang sedang login saja. */
    public function photo(Request $request)
    {
        abort_unless($request->user()->hasAvatar(), 404);

        return Storage::disk('local')->response($request->user()->avatarPath(), null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function updatePhoto(Request $request)
    {
        $maxKb = config('jalankita.photo.max_kb');

        $request->validate(
            ['avatar' => ['required', 'image', 'mimes:jpg,jpeg,png', "max:{$maxKb}"]],
            [],
            ['avatar' => 'foto profil'],
        );

        // Nama berkas tetap, jadi foto lama otomatis tertimpa.
        $saved = $request->file('avatar')->storeAs('profil', (string) $request->user()->id, 'local');

        if ($saved === false) {
            return back()->withErrors(['avatar' => 'Foto profil gagal disimpan.']);
        }

        return back()->with('success', 'Foto profil berhasil diganti.');
    }

    public function destroyPhoto(Request $request)
    {
        Storage::disk('local')->delete($request->user()->avatarPath());

        return back()->with('success', 'Foto profil dihapus.');
    }
}