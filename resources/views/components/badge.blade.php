@props([
    'danger' => null
])
<span {{ $attributes->class([
    'inline-block rounded-md w-fit border px-2 py-1 text-xs font-medium text-slate-100 dark:text-slate-100',
    'border-red-700 bg-red-700 dark:border-red-600 dark:bg-red-600' => $danger,
    'border-slate-800 bg-slate-800 dark:border-slate-700 dark:bg-slate-700' => ! $danger,
    ]) }} >
    {{ $slot }}
</span>
