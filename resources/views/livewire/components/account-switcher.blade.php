{{-- resources/views/livewire/components/account-switcher.blade.php --}}
<div>
    <label for="global-account-filter" class="sr-only">Filter Akun Trading</label>
    <select
        id="global-account-filter"
        wire:model.live="selectedAccountId"
        class="rounded-xl border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-indigo-500 focus:outline-none dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 max-w-[180px] sm:max-w-[240px]"
    >
        <option value="">Semua Akun ({{ $accounts->count() }})</option>
        @foreach ($accounts as $account)
            <option value="{{ $account->id }}">
                {{ $account->name }} ({{ $account->platform }} · {{ $account->currency }})
            </option>
        @endforeach
    </select>
</div>