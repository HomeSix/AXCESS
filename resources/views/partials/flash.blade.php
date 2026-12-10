@if (session('status'))
    <div class="mb-6 border-l-2 border-success bg-success/10 px-4 py-2.5 text-sm text-fg">
        <span class="mr-2 font-mono text-[10px] font-medium uppercase tracking-[0.14em] text-success">Done</span>
        {{ session('status') }}
    </div>
@endif

@if (session('error'))
    <div class="mb-6 border-l-2 border-danger bg-danger/10 px-4 py-2.5 text-sm text-fg">
        <span class="mr-2 font-mono text-[10px] font-medium uppercase tracking-[0.14em] text-danger">Error</span>
        {{ session('error') }}
    </div>
@endif
