<x-admin::emails.layout>
    <div style="margin-bottom: 24px;">
        <h2 style="font-size: 20px; font-weight: 700; color: #111827; margin-bottom: 8px;">
            🚀 New Lead Created in CRM
        </h2>
        <p style="font-size: 14px; color: #6B7280; margin: 0;">
            A new lead has been recorded and is ready for triage/assignment.
        </p>
    </div>

    <!-- Lead Info Card -->
    <div style="background-color: #F9FAFB; border: 1px solid #E5E7EB; border-radius: 8px; padding: 20px; margin-bottom: 24px;">
        <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
            <tr>
                <td style="padding: 6px 0; color: #6B7280; width: 140px; font-weight: 500;">Lead Title:</td>
                <td style="padding: 6px 0; color: #111827; font-weight: 700;">{{ $lead->title }}</td>
            </tr>
            @if ($lead->person)
                <tr>
                    <td style="padding: 6px 0; color: #6B7280; font-weight: 500;">Contact Name:</td>
                    <td style="padding: 6px 0; color: #111827; font-weight: 600;">{{ $lead->person->name }}</td>
                </tr>
                @php
                    $emails = is_array($lead->person->emails) ? $lead->person->emails : (is_iterable($lead->person->emails) ? $lead->person->emails->toArray() : []);
                    $firstEmail = $emails[0]['value'] ?? (is_string($emails[0] ?? null) ? $emails[0] : null);
                    $numbers = is_array($lead->person->contact_numbers) ? $lead->person->contact_numbers : (is_iterable($lead->person->contact_numbers) ? $lead->person->contact_numbers->toArray() : []);
                    $firstNumber = $numbers[0]['value'] ?? (is_string($numbers[0] ?? null) ? $numbers[0] : null);
                @endphp
                @if ($firstEmail)
                    <tr>
                        <td style="padding: 6px 0; color: #6B7280; font-weight: 500;">Email:</td>
                        <td style="padding: 6px 0; color: #2563EB;">{{ $firstEmail }}</td>
                    </tr>
                @endif
                @if ($firstNumber)
                    <tr>
                        <td style="padding: 6px 0; color: #6B7280; font-weight: 500;">Phone Number:</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600;">{{ $firstNumber }}</td>
                    </tr>
                @endif
            @endif
            <tr>
                <td style="padding: 6px 0; color: #6B7280; font-weight: 500;">Lead Source:</td>
                <td style="padding: 6px 0; color: #111827;">{{ $lead->source?->name ?? 'Direct' }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #6B7280; font-weight: 500;">Pipeline / Stage:</td>
                <td style="padding: 6px 0; color: #111827;">{{ $lead->pipeline?->name ?? 'Default' }} ➔ <strong>{{ $lead->stage?->name ?? 'New' }}</strong></td>
            </tr>
            @if ($lead->lead_value > 0)
                <tr>
                    <td style="padding: 6px 0; color: #6B7280; font-weight: 500;">Lead Value:</td>
                    <td style="padding: 6px 0; color: #059669; font-weight: 700;">{{ core()->formatBasePrice($lead->lead_value) }}</td>
                </tr>
            @endif
        </table>
    </div>

    <!-- CTA Button -->
    <div style="margin-bottom: 30px; text-align: center;">
        <a 
            href="{{ route('admin.leads.view', $lead->id) }}"
            style="display: inline-block; background-color: #2563EB; color: #FFFFFF; font-weight: 600; font-size: 14px; padding: 12px 28px; border-radius: 6px; text-decoration: none; box-shadow: 0 2px 4px rgba(37, 99, 235, 0.2);"
            target="_blank"
        >
            View Lead in {{ config('app.name', 'CRM') }} ➔
        </a>
    </div>
</x-admin::emails.layout>
