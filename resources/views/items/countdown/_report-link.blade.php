{{-- "Report this download": opens the report form for this link. Shows the thank-you after sending. --}}
@if (session('report_status'))
    <p class="flex items-center gap-1.5 text-sm text-brand" role="status"><x-ui-icon name="check" class="size-4"/>{{ session('report_status') }}</p>
@else
    <button type="button" data-open-dialog="report-dialog" class="inline-flex items-center gap-1.5 text-sm text-muted underline-offset-2 hover:text-ink hover:underline {{ $class ?? '' }}">
        <x-ui-icon name="flag" class="size-4"/> Report this download
    </button>
@endif
