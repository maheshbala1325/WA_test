<x-admin::layouts>
    <!-- Page title -->
    <x-slot:title>
        @lang('admin::app.account.edit.title')
    </x-slot>

    {!! view_render_event('admin.user.account.form.before', ['user' => $user]) !!}

    <!-- Input Form -->
    <x-admin::form
        :action="route('admin.user.account.update')"
        enctype="multipart/form-data"
        method="PUT"
    >
        <!-- Breadcrumbs -->
        {!! view_render_event('admin.user.account.breadcrumbs.before', ['user' => $user]) !!}

        <x-admin::breadcrumbs
            name="dashboard.account.edit"
            :entity="$user"
        />

        {!! view_render_event('admin.user.account.breadcrumbs.after', ['user' => $user]) !!}

        <!-- Page Header -->
        <div class="mb-4 mt-1 flex items-center justify-between gap-4 max-sm:flex-wrap">
            <div>
                <h1 class="attio-page-title">
                    {!! view_render_event('admin.user.account.title.before', ['user' => $user]) !!}

                    @lang('admin::app.account.edit.title')

                    {!! view_render_event('admin.user.account.title.after', ['user' => $user]) !!}
                </h1>

                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Manage your profile details, avatar, and account password.
                </p>
            </div>

            <div class="flex items-center gap-2">
                {!! view_render_event('admin.user.account.save_btn.before', ['user' => $user]) !!}

                <button
                    type="submit"
                    class="attio-btn-primary"
                >
                    @lang('admin::app.account.edit.save-btn')
                </button>

                {!! view_render_event('admin.user.account.save_btn.after', ['user' => $user]) !!}
            </div>
        </div>

        <!-- Side-by-Side Attio Cards (Fits Above Fold Without Blank Space) -->
        <div class="flex items-start gap-4 max-xl:flex-wrap">
            {!! view_render_event('admin.user.account.left.before', ['user' => $user]) !!}

            <!-- General Card -->
            <div class="attio-grid-card attio-form-card flex-1 p-5 max-md:w-full">
                <div class="mb-4 border-b border-gray-200 pb-3 dark:border-gray-800">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">
                        @lang('admin::app.account.edit.general')
                    </h2>

                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Update your profile photo and display name. Your email cannot be changed.
                    </p>
                </div>

                <!-- Image -->
                <div class="mb-4 flex items-center gap-4 max-sm:flex-wrap">
                    <x-admin::form.control-group class="!mb-0">
                        <x-admin::media.images
                            name="image"
                            :uploaded-images="$user->image ? [['id' => 'image', 'url' => $user->image_url]] : []"
                        />
                    </x-admin::form.control-group>

                    <p class="text-xs leading-relaxed text-gray-500 dark:text-gray-400">
                        @lang('admin::app.account.edit.upload-image-info')
                    </p>
                </div>

                <!-- Name -->
                <x-admin::form.control-group>
                    <x-admin::form.control-group.label class="required">
                        @lang('admin::app.account.edit.name')
                    </x-admin::form.control-group.label>

                    <x-admin::form.control-group.control
                        type="text"
                        name="name"
                        rules="required"
                        :value="old('name') ?: $user->name"
                        :label="trans('admin::app.account.edit.name')"
                        :placeholder="trans('admin::app.account.edit.name')"
                    />

                    <x-admin::form.control-group.error control-name="name" />
                </x-admin::form.control-group>

                <!-- Email (Non-editable) -->
                <x-admin::form.control-group class="!mb-0">
                    <x-admin::form.control-group.label>
                        @lang('admin::app.account.edit.email')
                    </x-admin::form.control-group.label>

                    <div
                        class="flex w-full cursor-not-allowed items-center justify-between gap-2 border border-gray-200 bg-gray-50 px-3 text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400"
                        style="height: 36px; border-radius: 7px; font-size: 13px;"
                        title="Email address cannot be edited"
                    >
                        <span class="truncate select-all">{{ $user->email }}</span>

                        <svg class="h-3.5 w-3.5 shrink-0 text-gray-400 dark:text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                            <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                        </svg>
                    </div>

                    <p class="mt-1.5 text-xs text-gray-400 dark:text-gray-500">
                        Account email cannot be changed.
                    </p>
                </x-admin::form.control-group>
            </div>

            {!! view_render_event('admin.user.account.left.after', ['user' => $user]) !!}

            {!! view_render_event('admin.user.account.right.before', ['user' => $user]) !!}

            <!-- Change Password Card -->
            <div class="attio-grid-card attio-form-card w-[400px] max-w-full p-5 max-xl:w-full">
                <div class="mb-4 border-b border-gray-200 pb-3 dark:border-gray-800">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">
                        @lang('admin::app.account.edit.change-password')
                    </h2>

                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Enter your current password to save changes.
                    </p>
                </div>

                {!! view_render_event('admin.user.current_password.before', ['user' => $user]) !!}

                <!-- Current Password -->
                <x-admin::form.control-group>
                    <x-admin::form.control-group.label class="required">
                        @lang('admin::app.account.edit.current-password')
                    </x-admin::form.control-group.label>

                    <x-admin::form.control-group.control
                        type="password"
                        name="current_password"
                        rules="required|min:6"
                        :label="trans('admin::app.account.edit.current-password')"
                        :placeholder="trans('admin::app.account.edit.current-password')"
                    />

                    <x-admin::form.control-group.error control-name="current_password" />
                </x-admin::form.control-group>

                {!! view_render_event('admin.user.current_password.after', ['user' => $user]) !!}

                {!! view_render_event('admin.user.password.before', ['user' => $user]) !!}

                <!-- Password -->
                <x-admin::form.control-group>
                    <x-admin::form.control-group.label>
                        @lang('admin::app.account.edit.password')
                    </x-admin::form.control-group.label>

                    <x-admin::form.control-group.control
                        type="password"
                        name="password"
                        rules="min:6"
                        :placeholder="trans('admin::app.account.edit.password')"
                        ref="password"
                    />

                    <x-admin::form.control-group.error control-name="password" />
                </x-admin::form.control-group>

                {!! view_render_event('admin.user.password.after', ['user' => $user]) !!}

                {!! view_render_event('admin.user.confirm-password.before', ['user' => $user]) !!}

                <!-- Confirm Password -->
                <x-admin::form.control-group class="!mb-0">
                    <x-admin::form.control-group.label>
                        @lang('admin::app.account.edit.confirm-password')
                    </x-admin::form.control-group.label>

                    <x-admin::form.control-group.control
                        type="password"
                        name="password_confirmation"
                        rules="confirmed:@password"
                        :label="trans('admin::app.account.edit.confirm-password')"
                        :placeholder="trans('admin::app.account.edit.confirm-password')"
                    />

                    <x-admin::form.control-group.error control-name="password_confirmation" />
                </x-admin::form.control-group>

                {!! view_render_event('admin.user.confirm-password.after', ['user' => $user]) !!}
            </div>

            {!! view_render_event('admin.user.account.right.after', ['user' => $user]) !!}
        </div>
    </x-admin::form>

    {!! view_render_event('admin.user.account.form.after') !!}
</x-admin::layouts>
