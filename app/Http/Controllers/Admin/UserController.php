<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search   = trim((string) $request->input('search', ''));
        $role     = trim((string) $request->input('role', ''));
        $surveyId = $request->input('survey_id', '');
        $perPage  = (int) $request->input('per_page', 15);

        if (!in_array($perPage, [15, 30, 50, 100], true)) {
            $perPage = 15;
        }

        $users = User::with('roles')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($role !== '', function ($query) use ($role) {
                $query->whereHas('roles', fn($q) => $q->where('name', $role));
            })
            ->when($surveyId !== '' && $surveyId !== null, function ($query) use ($surveyId) {
                $query->where(function ($q) use ($surveyId) {
                    // 1. Creador de la campaña (surveys.user_id)
                    if (\Illuminate\Support\Facades\Schema::hasColumn('surveys', 'user_id')) {
                        $q->whereIn('id', function ($sub) use ($surveyId) {
                            $sub->select('user_id')
                                ->from('surveys')
                                ->where('id', $surveyId)
                                ->whereNotNull('user_id');
                        });
                    }

                    // 2. Encuestadores con planillas en esa campaña (survey_sheets.surveyor_id)
                    if (
                        \Illuminate\Support\Facades\Schema::hasTable('survey_sheets') &&
                        \Illuminate\Support\Facades\Schema::hasColumn('survey_sheets', 'surveyor_id')
                    ) {
                        $q->orWhereIn('id', function ($sub) use ($surveyId) {
                            $sub->select('surveyor_id')
                                ->from('survey_sheets')
                                ->where('survey_id', $surveyId)
                                ->whereNotNull('surveyor_id');
                        });
                    }

                    // 3. Supervisores de tropas en esa campaña (troops.supervisor_id)
                    if (
                        \Illuminate\Support\Facades\Schema::hasTable('troops') &&
                        \Illuminate\Support\Facades\Schema::hasColumn('troops', 'supervisor_id')
                    ) {
                        $q->orWhereIn('id', function ($sub) use ($surveyId) {
                            $sub->select('supervisor_id')
                                ->from('troops')
                                ->where('survey_id', $surveyId)
                                ->whereNotNull('supervisor_id');
                        });
                    }

                    // 4. Encuestadores asignados a tropas de esa campaña (tabla pivote troop_user)
                    if (\Illuminate\Support\Facades\Schema::hasTable('troop_user')) {
                        $q->orWhereIn('id', function ($sub) use ($surveyId) {
                            $sub->select('troop_user.user_id')
                                ->from('troop_user')
                                ->join('troops', 'troops.id', '=', 'troop_user.troop_id')
                                ->where('troops.survey_id', $surveyId);
                        });
                    }

                    // 5. Coordinadores o clientes asignados a la campaña (tabla pivote survey_user)
                    if (\Illuminate\Support\Facades\Schema::hasTable('survey_user')) {
                        $q->orWhereIn('id', function ($sub) use ($surveyId) {
                            $sub->select('user_id')
                                ->from('survey_user')
                                ->where('survey_id', $surveyId);
                        });
                    }
                });
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('Admin/Users/Index', [
            'users'   => $users,
            'roles'   => \Spatie\Permission\Models\Role::orderBy('name')->get(['id', 'name']),
            'surveys' => \App\Models\Survey::orderByDesc('id')->get(['id', 'title']),
            'filters' => [
                'search'    => $search,
                'role'      => $role,
                'survey_id' => $surveyId,
                'per_page'  => $perPage,
            ],
        ]);
    }

    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:users,id'],
        ]);

        // Excluir al usuario autenticado actual y a Super Administradores por seguridad
        $deletableIds = User::whereIn('id', $validated['ids'])
            ->where('id', '!=', $request->user()->id)
            ->whereDoesntHave('roles', fn($q) => $q->where('name', 'Super Administrador'))
            ->pluck('id');

        $deletedCount = $deletableIds->count();

        if ($deletedCount > 0) {
            User::whereIn('id', $deletableIds)->delete();
        }

        return back()->with('success', "Se eliminaron {$deletedCount} usuario(s) correctamente.");
    }

    // Registrar un nuevo usuario desde el panel
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|exists:roles,name',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $user->assignRole($request->role);

        return redirect()->back()->with('success', 'Usuario creado exitosamente.');
    }

    // Actualizar datos o rol de un usuario existente
    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'role' => 'required|exists:roles,name',
            'password' => 'nullable|string|min:8',
        ]);

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
        ]);

        if ($request->filled('password')) {
            $user->update([
                'password' => Hash::make($request->password),
            ]);
        }

        // Sincronizar el rol
        $user->syncRoles([$request->role]);

        return redirect()->back()->with('success', 'Usuario actualizado correctamente.');
    }

    // Eliminar usuario
    public function destroy(User $user)
    {
        // Evitar que el usuario se elimine a sí mismo
        if ($user->id === auth()->id()) {
            return redirect()->back()->with('error', 'No puedes eliminar tu propia cuenta de administrador.');
        }

        $user->delete();

        return redirect()->back()->with('success', 'Usuario eliminado correctamente.');
    }
}
