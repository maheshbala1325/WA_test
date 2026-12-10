<x-admin::layouts>
    <x-slot:title>
        {{ $person->name }} - Contact Details
    </x-slot>

    <!-- Page Header & Actions Bar -->
    <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-col gap-1">
            <div class="flex items-center gap-2">
                <x-admin::breadcrumbs
                    name="contacts.persons.view"
                    :entity="$person"
                />
            </div>

            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                    {{ $person->name }}
                </h1>

                @if ($person->contact_code)
                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                        {{ $person->contact_code }}
                    </span>
                @else
                    <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-blue-800 dark:bg-blue-950 dark:text-blue-300">
                        C_{{ $person->id }}
                    </span>
                @endif
            </div>
        </div>

        <!-- Header Quick Action Buttons -->
        <div class="flex items-center gap-2">
            <a
                href="{{ route('admin.contacts.persons.edit', $person->id) }}"
                class="secondary-button flex items-center gap-1.5"
            >
                <span class="icon-edit text-base"></span>
                Edit Contact
            </a>

            <a
                href="{{ route('admin.contacts.persons.index') }}"
                class="secondary-button"
            >
                Back to Contacts
            </a>
        </div>
    </div>

    <!-- Main Content 2-Column Grid -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        
        <!-- Left Column: Contact Profile & Details (1 col) -->
        <div class="flex flex-col gap-6 lg:col-span-1">
            
            <!-- Contact Card -->
            <div class="rounded-lg border border-gray-300 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center gap-4 border-b border-gray-200 pb-4 dark:border-gray-800">
                    <div class="flex h-14 w-14 items-center justify-center rounded-full bg-brandColor/10 text-xl font-bold text-brandColor">
                        {{ strtoupper(substr($person->name, 0, 2)) }}
                    </div>

                    <div class="flex flex-col">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                            {{ $person->name }}
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Added on {{ $person->created_at?->format('d M Y, h:i A') }}
                        </p>
                    </div>
                </div>

                <div class="mt-4 flex flex-col gap-3.5 text-sm">
                    <!-- Contact Numbers -->
                    <div class="flex items-start justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Contact Number:</span>
                        <div class="flex flex-col items-end gap-1 font-medium text-gray-900 dark:text-white">
                            @php
                                $numbers = collect($person->contact_numbers ?? []);
                            @endphp
                            @forelse ($numbers as $num)
                                @php
                                    $val = is_array($num) ? ($num['value'] ?? '') : (string) $num;
                                    $clean = ltrim(preg_replace('/\D/', '', $val), '0');
                                    $phone10 = null;
                                    if (preg_match('/^(?:91)*([6-9]\d{9})$/', $clean, $m)) {
                                        $phone10 = $m[1];
                                    } elseif (strlen($clean) === 10) {
                                        $phone10 = $clean;
                                    }
                                    $display = $phone10 ? ('+91 ' . substr($phone10, 0, 5) . ' ' . substr($phone10, 5)) : (str_starts_with($val, '+') ? $val : ($val ? '+91 ' . $val : ''));
                                    $tel = $phone10 ? ('+91' . $phone10) : $val;
                                @endphp
                                <a href="tel:{{ $tel }}" class="text-brandColor hover:underline">
                                    {{ $display }}
                                </a>
                            @empty
                                <span class="text-gray-400">No phone number</span>
                            @endforelse
                        </div>
                    </div>

                    <!-- Email Addresses -->
                    <div class="flex items-start justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Email:</span>
                        <div class="flex flex-col items-end gap-1 font-medium text-gray-900 dark:text-white">
                            @php
                                $emails = collect($person->emails ?? []);
                            @endphp
                            @forelse ($emails as $email)
                                <a href="mailto:{{ is_array($email) ? ($email['value'] ?? '') : $email }}" class="text-brandColor hover:underline">
                                    {{ is_array($email) ? ($email['value'] ?? '') : $email }}
                                </a>
                            @empty
                                <span class="text-gray-400">No email</span>
                            @endforelse
                        </div>
                    </div>

                    <!-- Location / City -->
                    <div class="flex items-start justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Location / City:</span>
                        <div class="flex flex-col items-end gap-1 font-medium text-gray-900 dark:text-white">
                            @if ($person->city_pincode)
                                <span>{{ $person->city_pincode }}</span>
                            @else
                                <span class="text-gray-400">Not specified</span>
                            @endif
                        </div>
                    </div>

                    <!-- Job Title / Org -->
                    @if ($person->job_title)
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500 dark:text-gray-400">Job Title:</span>
                            <span class="font-medium text-gray-900 dark:text-white">{{ $person->job_title }}</span>
                        </div>
                    @endif

                    @if ($person->organization)
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500 dark:text-gray-400">Organization (Partner/Agency name):</span>
                            <span class="font-medium text-gray-900 dark:text-white">{{ $person->organization->name }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Tags Card -->
            <div class="rounded-lg border border-gray-300 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <h4 class="mb-3 font-semibold text-gray-900 dark:text-white">Tags</h4>
                <x-admin::tags
                    :attach-endpoint="route('admin.contacts.persons.tags.attach', $person->id)"
                    :detach-endpoint="route('admin.contacts.persons.tags.detach', $person->id)"
                    :added-tags="$person->tags"
                />
            </div>
        </div>

        <!-- Right Column: Connected Pipeline Leads & Activity (2 cols) -->
        <div class="flex flex-col gap-6 lg:col-span-2">
            
            <!-- Connected Pipeline Leads Card -->
            <div class="rounded-lg border border-gray-300 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-200 pb-3 dark:border-gray-800">
                    <div class="flex items-center gap-2">
                        <span class="icon-leads text-xl text-brandColor"></span>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                            Connected Pipeline Leads ({{ $person->leads->count() }})
                        </h3>
                    </div>

                    <a
                        href="{{ route('admin.leads.create', ['person_id' => $person->id]) }}"
                        class="secondary-button text-xs"
                    >
                        + Create New Lead
                    </a>
                </div>

                <!-- Leads List -->
                <div class="mt-4 flex flex-col gap-3">
                    @forelse ($person->leads as $lead)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-gray-200 bg-gray-50/70 p-3.5 transition-all hover:bg-gray-100/70 dark:border-gray-800 dark:bg-gray-800/40 dark:hover:bg-gray-800/80">
                            <div class="flex flex-col gap-1">
                                <div class="flex items-center gap-2">
                                    <a
                                        href="{{ route('admin.leads.view', $lead->id) }}"
                                        class="font-semibold text-brandColor hover:underline"
                                    >
                                        #{{ $lead->id }} {{ $lead->title }}
                                    </a>

                                    @if ($lead->pipeline)
                                        <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium text-indigo-800 dark:bg-indigo-950 dark:text-indigo-300">
                                            {{ $lead->pipeline->name }}
                                        </span>
                                    @endif

                                    @if ($lead->stage)
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                                            {{ $lead->stage->name }}
                                        </span>
                                    @endif
                                </div>

                                <div class="flex items-center gap-3 text-xs text-gray-500 dark:text-gray-400">
                                    <span>Owner: <strong>{{ $lead->user?->name ?? 'Unassigned' }}</strong></span>
                                    <span>•</span>
                                    <span>Created: {{ $lead->created_at?->format('d M Y') }}</span>
                                    @if ($lead->description)
                                        <span>•</span>
                                        <span>{{ Str::limit($lead->description, 40) }}</span>
                                    @endif
                                </div>
                            </div>

                            <a
                                href="{{ route('admin.leads.view', $lead->id) }}"
                                class="primary-button text-xs"
                            >
                                Open Lead &rarr;
                            </a>
                        </div>
                    @empty
                        <div class="flex flex-col items-center justify-center py-8 text-center">
                            <span class="icon-leads text-4xl text-gray-300 dark:text-gray-600"></span>
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                No leads have been created in the pipelines for this contact yet.
                            </p>
                            <a
                                href="{{ route('admin.leads.create', ['person_id' => $person->id]) }}"
                                class="primary-button mt-3 text-xs"
                            >
                                + Add to Pipeline
                            </a>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-admin::layouts>
