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
        $data['password'] = Hash::make(Str::random(64));
        $data['created_by'] = auth()->id();
        unset($data['role']);


        $user = DB::transaction(function () use ($data, $role) {
            $user = User::create($data);
            $user->assignRole($role);

            return $user;
        });

        $status = Password::sendResetLink([
            'email' => $user->email,
        ]);

        if ($status === Password::RESET_LINK_SENT) {
            return redirect()
                ->route('admin.users.index')
                ->with('success', 'Agent créé avec succès. Un lien de définition du mot de passe a été envoyé par email.');
        }

        return redirect()
            ->route('admin.users.index')
            ->with('warning', 'Agent créé, mais le lien de définition du mot de passe n’a pas pu être envoyé.');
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
