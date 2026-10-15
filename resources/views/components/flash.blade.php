@if (session('success'))
    <div class="mb-4 flex items-start gap-3 rounded-md border border-success/30 bg-success-soft px-4 py-3 text-sm text-success-ink" role="status">
        <x-icon name="circle-check" class="mt-0.5" />
        <span>{{ session('success') }}</span>
    </div>
@endif
@if (session('warning'))
    <div class="mb-4 flex items-start gap-3 rounded-md border border-warning/30 bg-warning-soft px-4 py-3 text-sm text-warning-ink" role="status">
        <x-icon name="circle-alert" class="mt-0.5" />
        <span>{{ session('warning') }}</span>
    </div>
@endif
@if (session('error'))
    <div class="mb-4 flex items-start gap-3 rounded-md border border-danger/30 bg-danger-soft px-4 py-3 text-sm text-danger-ink" role="alert">
        <x-icon name="circle-alert" class="mt-0.5" />
        <span>{{ session('error') }}</span>
    </div>
@endif
