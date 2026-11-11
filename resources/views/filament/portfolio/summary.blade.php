<div wire:loading.delay.short class="portfolio-linear-loading" role="status" aria-live="polite">
    <span class="fi-sr-only">Cargando cartera...</span>
</div>

<div class="grid gap-4 p-4 md:grid-cols-3">
    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Saldo filtrado</p>
        <p class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">USD {{ number_format($summary['total_balance'], 2) }}</p>
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $summary['documents'] }} documentos</p>
    </div>
    <div class="rounded-xl border border-danger-200 bg-danger-50 p-4 shadow-sm dark:border-danger-500/30 dark:bg-danger-950/30">
        <p class="text-sm font-medium text-danger-700 dark:text-danger-300">Vencido para gestionar</p>
        <p class="mt-1 text-2xl font-semibold text-danger-700 dark:text-danger-300">USD {{ number_format($summary['overdue_balance'], 2) }}</p>
        <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">Saldo exigible segun vencimiento</p>
    </div>
    <div class="rounded-xl border border-success-200 bg-success-50 p-4 shadow-sm dark:border-success-500/30 dark:bg-success-950/30">
        <p class="text-sm font-medium text-success-700 dark:text-success-300">Por vencer</p>
        <p class="mt-1 text-2xl font-semibold text-success-700 dark:text-success-300">USD {{ number_format($summary['not_due_balance'], 2) }}</p>
        <p class="mt-1 text-xs text-success-600 dark:text-success-400">Todavia dentro del plazo de credito</p>
    </div>
</div>
