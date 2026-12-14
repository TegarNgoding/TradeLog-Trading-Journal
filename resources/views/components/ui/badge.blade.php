@props(['variant' => 'neutral'])

@php
$classes = match ($variant) {
    'profit', 'success' => 'bg-emerald-500/10 text-emerald-600 ring-emerald-500/20 dark:text-emerald-400',
    'loss', 'danger' => 'bg-rose-500/10 text-rose-600 ring-rose-500/20 dark:text-rose-400',
    'warning' => 'bg-amber-500/10 text-amber-600 ring-amber-500/20 dark:text-amber-400',
    'info' => 'bg-indigo-500/10 text-indigo-600 ring-indigo-500/20 dark:text-indigo-400',
    default => 'bg-slate-500/10 text-slate-600 ring-slate-500/20 dark:text-slate-400',
};
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {$classes}"]) }}>
    {{ $slot }}
</span> 