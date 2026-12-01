@if (session('status'))
    <div role="status" class="mb-6 flex items-start gap-3 rounded-xl border border-success/30 bg-success/10 px-4 py-3 text-sm text-success">
        <x-icon name="circle-check" class="mt-0.5 size-4 shrink-0" />
        <p>{{ session('status') }}</p>
    </div>
@endif

@if (session('error'))
    <div role="alert" class="mb-6 flex items-start gap-3 rounded-xl border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm text-destructive">
        <x-icon name="triangle-alert" class="mt-0.5 size-4 shrink-0" />
        <p>{{ session('error') }}</p>
    </div>
@endif
