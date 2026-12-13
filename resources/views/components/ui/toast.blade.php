<div
    x-data="{
        messages: [],
        add(detail) {
            const id = Date.now();
            this.messages.push({ id, type: detail.type || 'success', text: detail.text });
            setTimeout(() => this.remove(id), 4500);
        },
        remove(id) {
            this.messages = this.messages.filter(m => m.id !== id);
        }
    }"
    x-on:notify.window="add($event.detail)"
    class="fixed top-4 right-4 z-50 flex flex-col gap-2 w-full max-w-sm px-4 sm:px-0 pointer-events-none"
>
    @if (session('status'))
        <div x-init="add({ type: 'success', text: @js(session('status')) })"></div>
    @endif

    <template x-for="msg in messages" :key="msg.id">
        <div
            x-transition
            class="pointer-events-auto flex items-center justify-between gap-3 rounded-xl border px-4 py-3 text-sm shadow-lg backdrop-blur-md"
            :class="msg.type === 'error'
                ? 'border-rose-500/30 bg-rose-950/90 text-rose-100'
                : 'border-emerald-500/30 bg-slate-900/95 text-slate-100'"
        >
            <span x-text="msg.text"></span>
            <button @click="remove(msg.id)" class="text-slate-400 hover:text-white">&times;</button>
        </div>
    </template>
</div>