<?php

namespace App\Http\Controllers;

use App\Enums\Area;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Benutzerverwaltung (nur Vollzugriff, Absicherung über die Route "can:admin").
 * Den eigenen Zugang verwaltet jeder unter "Mein Zugang" (AccountController).
 * Benutzer werden nicht gelöscht, sondern deaktiviert.
 */
class UserController extends Controller
{
    public function index(): View
    {
        $users = User::orderByDesc('is_active')->orderBy('name')->get();

        return view('benutzer.index', compact('users'));
    }

    public function create(): View
    {
        return view('benutzer.create', ['user' => new User(['role' => Role::ReadOnly, 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeUsername($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username'],
            'role' => ['required', new Enum(Role::class)],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create($data + $this->areas($request) + ['is_active' => true]);

        return redirect()->route('benutzer.index')
            ->with('status', "Benutzer „{$user->username}“ wurde angelegt.");
    }

    public function edit(User $user): View
    {
        return view('benutzer.edit', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->normalizeUsername($request);
        $isSelf = $request->user()->is($user);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'role' => ['required', new Enum(Role::class)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data += $this->areas($request);

        // Schutz: Man kann sich nicht selbst aussperren
        if ($isSelf && ($data['role'] !== Role::Full->value || ! $data['is_active'])) {
            return back()->withInput()->withErrors([
                'role' => 'Du kannst dir selbst den Vollzugriff nicht entziehen und dich nicht selbst deaktivieren.',
            ]);
        }
        $current = Area::current();
        if ($isSelf && ! $data[$current->column()]) {
            return back()->withInput()->withErrors([
                'areas' => "Du kannst dir selbst den Zugang zu {$current->label()} nicht entziehen – du arbeitest gerade darin.",
            ]);
        }

        $passwordChanged = filled($data['password'] ?? null);
        if (! $passwordChanged) {
            unset($data['password']);
        }

        $user->update($data);

        // Bei neuem Passwort oder Deaktivierung: offene Anmeldungen dieses Benutzers beenden
        if (! $isSelf && ($passwordChanged || ! $user->is_active)) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $message = "Benutzer „{$user->username}“ wurde gespeichert.";
        if ($passwordChanged) {
            $message .= ' Das Passwort wurde neu gesetzt.';
        }

        return redirect()->route('benutzer.index')->with('status', $message);
    }

    /**
     * Bereiche aus den Häkchen (Mike, 25.11.2026): mindestens einer muss gewählt sein.
     *
     * @return array<string, bool>
     */
    private function areas(Request $request): array
    {
        $request->validate(
            ['areas' => ['required', 'array', 'min:1'], 'areas.*' => [Rule::enum(Area::class)]],
            ['areas.required' => 'Bitte mindestens einen Bereich ankreuzen (Stoffstrom und/oder Verfülltagebuch).'],
        );
        $chosen = $request->input('areas', []);

        $result = [];
        foreach (Area::cases() as $area) {
            $result[$area->column()] = in_array($area->value, $chosen, true);
        }

        return $result;
    }

    /** Benutzernamen immer klein und ohne Leerzeichen speichern */
    private function normalizeUsername(Request $request): void
    {
        if ($request->filled('username')) {
            $request->merge(['username' => Str::lower(trim($request->input('username')))]);
        }
    }
}
