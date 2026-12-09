@extends('layouts.app')
@section('title', 'Vérification du paiement')
@section('content')
<div class="mx-auto max-w-lg px-6 py-20 text-center">
    <div class="bg-content rounded-2xl border border-muted/10 p-8 shadow-sm space-y-6">

        <div class="relative w-16 h-16 mx-auto flex items-center justify-center">
            <div class="absolute inset-0 rounded-full border-4 border-accent/20 animate-pulse"></div>
            <i id="payment-spinner" class="fa-solid fa-spinner animate-spin text-accent text-2xl"></i>
        </div>

        <div class="space-y-2">
            <h1 id="payment-title" class="font-display text-xl font-bold text-text">
                Vérification de votre paiement
            </h1>


            <p id="payment-status-message"
                class="text-xs text-muted"
                aria-live="polite">
                Vérification du paiement...
            </p>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const statusUrl = @json(route('client.payments.status', $pendingOrder->reference));
        const orderUrl = @json(route('client.orders.index', [], false));
        const messageEl = document.getElementById('payment-status-message');
        const titleEl = document.getElementById('payment-title');
        const spinnerEl = document.getElementById('payment-spinner');

        const startedAt = Date.now();
        let stopped = false;

        function showMessage(message) {
            messageEl.textContent = message;
        }

        function getPollingInterval() {
            const elapsed = (Date.now() - startedAt) / 1000;

            if (elapsed < 30) return 3000;
            if (elapsed < 90) return 5000;

            return 10000;
        }

        function stopPolling() {
            stopped = true;
        }

        function handleSuccess(redirectUrl) {
            stopPolling();

            titleEl.textContent = 'Paiement confirmé !';
            showMessage('Votre commande a bien été enregistrée.');

            spinnerEl.className =
                'fa-solid fa-circle-check text-green-500 text-3xl';

            setTimeout(() => {
                window.location.href = redirectUrl || orderUrl;
            }, 1500);
        }

        function handleFailure() {
            stopPolling();

            titleEl.textContent = 'Paiement non confirmé';
            showMessage(
                'Le paiement a été annulé ou refusé. Vous pouvez réessayer.'
            );

            spinnerEl.className =
                'fa-solid fa-circle-xmark text-danger text-3xl';
        }

        async function pollPaymentStatus() {
            if (stopped) return;

            try {
                const response = await fetch(statusUrl, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                    },
                    credentials: 'same-origin',
                    cache: 'no-store',
                });

                if ([401, 403, 404].includes(response.status)) {
                    stopPolling();
                    showMessage(
                        'Impossible de vérifier ce paiement. Veuillez actualiser la page.'
                    );
                    return;
                }

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const data = await response.json();

                if (data.status === 'confirmed') {
                    handleSuccess(data.redirect_url);
                    return;
                }

                if (data.status === 'annulee') {
                    handleFailure();
                    return;
                }

                showMessage(
                    'Nous attendons la confirmation de votre paiement...'
                );

            } catch (error) {
                console.error('Erreur de vérification du paiement :', error);

                showMessage(
                    'Vérification temporairement indisponible. Nouvelle tentative...'
                );
            }

            if (!stopped) {
                setTimeout(pollPaymentStatus, getPollingInterval());
            }
        }

        showMessage('Vérification de votre paiement...');
        pollPaymentStatus();
    });
</script>

@endsection