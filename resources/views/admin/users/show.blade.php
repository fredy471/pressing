@extends('layouts.admin')

@section('title', 'Détail utilisateur')

@section('content')
@php
$isAgent = $user->hasRole('agent');
$roleName = $user->getRoleNames()->first() ?? 'utilisateur';
$confirmMessage = "Confirmer la suppression définitive de l’agent {$user->name} ?";
@endphp

<a href="{{ route('admin.users.index') }}" class="text-sm text-muted transition hover:text-text">← Retour</a>

<div class="mt-4 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="font-display text-xl font-bold text-text md:text-2xl">{{ $user->name }}</h1>
        <p class="mt-1 text-sm text-muted">{{ $user->email }} — {{ $user->phone }}</p>
    </div>
    <span class="rounded-full bg-accent2/10 px-3 py-1.5 text-[10px] font-semibold uppercase tracking-wide text-accent2 md:text-xs">
        {{ $roleName }}
    </span>
</div>

<div class="mt-8 grid max-w-2xl grid-cols-1 gap-4 sm:grid-cols-2">
    @if ($isAgent)
    <div class="rounded-xl border border-muted/10 bg-content p-6">
        <p class="font-mono text-xs uppercase tracking-wide text-muted">Commandes traitées</p>
        <p class="mt-2 font-display text-xl font-bold text-text md:text-2xl">
            {{ $user->treated_orders_count ?? 0 }}
        </p>
    </div>

    <div class="rounded-xl border border-muted/10 bg-content p-6">
        <p class="font-mono text-xs uppercase tracking-wide text-muted">En attente</p>
        <p class="mt-2 font-display text-xl font-bold text-text md:text-2xl">
            {{ $user->pending_orders_count ?? 0 }}
        </p>
    </div>

    <div class="rounded-xl border border-muted/10 bg-content p-6">
        <p class="font-mono text-xs uppercase tracking-wide text-muted">Agent depuis</p>
        <p class="mt-2 font-display text-base font-semibold text-text md:text-lg">
            {{ $user->created_at?->translatedFormat('d M Y') ?? '—' }}
        </p>
    </div>

    @else
    <div class="rounded-xl border border-muted/10 bg-content p-6">
        <p class="font-mono text-xs uppercase tracking-wide text-muted">Commandes passées</p>
        <p class="mt-2 font-display text-xl font-bold text-text md:text-2xl">
            {{ $user->orders_count ?? 0 }}
        </p>
    </div>

    <div class="rounded-xl border border-muted/10 bg-content p-6">
        <p class="font-mono text-xs uppercase tracking-wide text-muted">Membre depuis</p>
        <p class="mt-2 font-display text-base font-semibold text-text md:text-lg">
            {{ $user->created_at?->translatedFormat('d M Y') ?? '—' }}
        </p>
    </div>
    @endif
</div>

@if ($user->hasRole('client'))
<section class="mt-8">
    <h2 class="font-display text-lg font-semibold text-text">Commandes de {{ $user->name }}</h2>

    <div class="mt-4 overflow-hidden rounded-2xl border border-muted/10 bg-content shadow-sm">
        <div class="hidden grid-cols-12 gap-4 border-b border-muted/10 bg-inverse/20 px-6 py-3.5 font-mono text-[11px] font-semibold uppercase tracking-wider text-muted lg:grid md:text-xs">
            <div class="col-span-2">Code</div>
            <div class="col-span-2">Client</div>
            <div class="col-span-3">Service</div>
            <div class="col-span-2">Statut</div>
            <div class="col-span-2 text-right">Montant</div>
            <div class="col-span-1 text-right">Action</div>
        </div>

        <div class="divide-y divide-muted/10">
        @forelse ($orders as $order)
        <div class="flex flex-col gap-4 p-5 transition-colors hover:bg-inverse/[0.02] lg:grid lg:grid-cols-12 lg:items-center lg:px-6 lg:py-4">
            <div class="flex items-center justify-between lg:col-span-2 lg:block">
                <span class="font-mono text-sm font-semibold text-text">{{ $order->tracking_code }}</span>
                <span class="text-xs text-muted lg:mt-1 lg:block">{{ $order->created_at->format('d/m/Y') }}</span>
                <div class="lg:hidden">
                    <x-status-badge :status="$order->status" />
                </div>
            </div>

            <div class="text-xs text-text md:text-sm lg:col-span-2">
                <span class="mb-0.5 block font-mono text-xs uppercase text-muted lg:hidden">Client :</span>
                {{ $user->name }}
            </div>

            <div class="text-xs text-text md:text-sm lg:col-span-3">
                <span class="mb-0.5 block font-mono text-xs uppercase text-muted lg:hidden">Service :</span>
                @if ($order->items->isNotEmpty())
                    {{ $order->items->first()->service?->name ?? 'N/A' }}
                    @if ($order->items->count() > 1)
                        <span class="text-xs font-medium text-accent">+</span>
                    @endif
                @else
                    <span class="italic text-muted">Aucun service</span>
                @endif
            </div>

            <div class="hidden lg:col-span-2 lg:block">
                <x-status-badge :status="$order->status" />
            </div>

            <div class="flex items-center justify-between font-mono text-xs font-semibold text-text md:text-sm lg:col-span-2 lg:justify-end">
                <span class="font-mono text-xs uppercase text-muted lg:hidden">Montant :</span>
                <span>{{ number_format($order->total_amount, 0, ',', ' ') }} F</span>
            </div>

            <div class="flex justify-end border-t border-muted/10 pt-2 lg:col-span-1 lg:border-t-0 lg:pt-0">
                <a href="{{ route('admin.orders.show', $order) }}"
                    class="rounded-lg bg-accent/10 px-3.5 py-1.5 text-xs font-medium text-accent transition hover:bg-accent/20">
                    Voir
                </a>
            </div>
        </div>
        @empty
        <div class="p-8 text-center">
            <p class="text-sm text-muted">Ce client n’a pas encore de commande.</p>
        </div>
        @endforelse
        </div>
    </div>

    <div class="mt-3 flex items-center justify-between gap-4 px-4 pb-4">
        <div class="text-[11px] text-muted md:text-xs">
            @if ($orders->total())
                Affichage de {{ $orders->firstItem() }} à {{ $orders->lastItem() }} sur {{ $orders->total() }} commandes
            @else
                Aucune commande
            @endif
        </div>

        @if ($orders->hasPages())
        <div class="flex justify-end">
            {{ $orders->onEachSide(1)->links('pagination::simple-tailwind') }}
        </div>
        @endif
    </div>
</section>
@endif

@if ($isAgent)
<div class="mt-8 max-w-2xl rounded-xl border border-red-500/20 bg-red-500/5 p-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-sm font-semibold text-text">Supprimer cet agent</h2>
            <p class="mt-1 text-xs text-muted">
                Cette action est définitive et retirera l'accès de {{ $user->name }} à l'espace agent.
            </p>
        </div>

        <form action="{{ route('admin.users.destroy', $user) }}" method="POST"
            onsubmit="return confirm(@json($confirmMessage));">
            @csrf
            @method('DELETE')
            <button type="submit"
                class="w-full shrink-0 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-500 hover:text-white sm:w-auto">
                Supprimer l'agent
            </button>
        </form>
    </div>
</div>
@endif
@endsection