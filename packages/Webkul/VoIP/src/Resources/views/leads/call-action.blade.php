@php
    $contactNumbers = collect($lead->person?->contact_numbers ?? [])->pluck('value')->filter()->values();
    $primaryPhone = $contactNumbers->first() ?? '';
    $leadTitle = $lead->title ?? 'Lead #' . ($lead->id ?? '');
    $leadId = $lead->id ?? null;
@endphp

<!-- VoIP Call Action Button -->
<button
    type="button"
    onclick="window.dispatchEvent(new CustomEvent('voip:dial', { detail: { phone: '{{ $primaryPhone }}', leadId: {{ $leadId ? $leadId : 'null' }}, leadTitle: '{{ addslashes($leadTitle) }}' } }))"
    class="flex h-[60px] w-[72px] text-xs flex-col items-center justify-center gap-1 rounded-lg border border-transparent bg-cyan-200 font-medium text-cyan-800 transition-all hover:border-cyan-400"
    title="Make a VoIP Phone Call"
>
    <span class="icon-call text-xl dark:!text-cyan-800"></span>

    <span>Call</span>
</button>
