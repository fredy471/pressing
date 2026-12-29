<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Http\Requests\Admin\StoreUserRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\Admin\UpdateUserRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $allowedRoles = ['agent', 'user'];
        $role = $request->string('role')->toString();

        $users = User::with('roles')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->trim();

                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when(in_array($role, $allowedRoles, true), function ($query) use ($role) {
                $query->whereHas('roles', fn($q) => $q->where('name', $role));
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('admin.users.create');
    }



    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $role = $data['role'] ?? 'agent';

        $email = $data['email'];

        // Vérifier si l'adresse email existe déjà.
        if (User::where('email', $email)->exists()) {
            return back()
                ->withInput()
                ->withErrors([
                    'email' => 'Impossible d\'utiliser cet adresse.',
                ]);
        }

        $data['password'] = Hash::make(Str::random(64));
        $data['created_by'] = auth()->id();

        unset($data['role']);

        try {
            $user = DB::transaction(function () use ($data, $role) {
                Log::info('DEBUG: début création utilisateur', [
                    'email' => $data['email'],
                    'role' => $role,
                ]);

                $user = User::create($data);

                Log::info('DEBUG: utilisateur créé', [
                    'user_id' => $user->id,
                ]);

                $user->assignRole($role);

                Log::info('DEBUG: rôle attribué', [
                    'user_id' => $user->id,
                    'role' => $role,
                ]);

                return $user;
            });
        } catch (\Throwable $e) {
            Log::error('DEBUG: échec création agent', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->withInput()->withErrors([
                'error' => 'Impossible de créer cet agent. Consultez les logs.',
            ]);
        }

        try {
            $status = Password::sendResetLink([
                'email' => $user->email,
            ]);

            if ($status === Password::RESET_LINK_SENT) {
                return redirect()
                    ->route('admin.users.index')
                    ->with('success', 'Agent créé avec succès. Un lien de définition du mot de passe a été envoyé par email.');
            }

            Log::warning('Échec de génération du lien de réinitialisation', [
                'user_id' => $user->id,
                'status' => $status,
            ]);
        } catch (\Throwable $e) {
            Log::error('Erreur lors de l’envoi du lien de définition du mot de passe', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('warning', 'Agent créé, mais le lien de définition du mot de passe n’a pas pu être envoyé. Vous pourrez réessayer.');
    }


    /**
     * Display the specified resource.
     */
    public function show(User $user): View
    {
        if ($user->hasRole('agent')) {
            $user->loadCount([
                'orders',
                'assignedOrders as treated_orders_count' => fn($query) => $query
                    ->whereIn('status', ['recue', 'en_lavage', 'terminee', 'livree']),
                'assignedOrders as pending_orders_count' => fn($query) => $query
                    ->where('status', 'en_attente'),
            ]);
        } else {
            $user->loadCount('orders');
        }

        $orders = $user->hasRole('client')
            ? $user->orders()
            ->with('items.service')
            ->latest()
            ->paginate(10)
            : null;

        return view('admin.users.show', compact('user', 'orders'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $user->update($data);
        return redirect()->route('admin.users.index')->with('success', 'Utilisateur mis à jour.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function delete(User $user): RedirectResponse
    {
        if (auth()->id() === $user->id()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Impossible de supprimer votre propre compte.');
        }

        if (! $user->hasRole('agent')) {
            return back()->with('error', 'Seuls les comptes agents peuvent être supprimés.');
        }
        $role = $user->getRoleNames()->first() ?? 'Aucun rôle';
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', "Le compte de l'utilisateur (Rôle : {$role}) a été supprimé avec succès.");
    }
}
