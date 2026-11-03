@php($values = $module ?? null)
<section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
    <div class="border-b border-gray-100 px-6 py-5 sm:px-8">
        <h2 class="text-lg font-semibold text-gray-900">{{ __('Course information for learners') }}</h2>
        <p class="mt-1 text-sm text-gray-500">{{ __('Add details learners need to understand the training. All fields are optional.') }}</p>
    </div>
    <div class="grid gap-5 px-6 py-6 sm:grid-cols-2 sm:px-8">
        <div>
            <label for="modality" class="mb-1.5 block text-sm font-medium text-gray-700">{{ __('Modality') }}</label>
            <select id="modality" name="modality" class="block w-full rounded-xl border-gray-300 px-3 py-3 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">{{ __('Select modality') }}</option>
                @foreach (['Instructor-led / Online', 'Instructor-led / In person', 'Online self-paced', 'Hybrid'] as $option)
                    <option value="{{ $option }}" @selected(old('modality', data_get($values, 'modality')) === $option)>{{ __($option) }}</option>
                @endforeach
            </select>
            @error('modality')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="start_date_description" class="mb-1.5 block text-sm font-medium text-gray-700">{{ __('Start date or schedule') }}</label>
            <input id="start_date_description" name="start_date_description" maxlength="255" value="{{ old('start_date_description', data_get($values, 'start_date_description')) }}" placeholder="{{ __('For example: first Saturday of each month') }}" class="block w-full rounded-xl border-gray-300 px-4 py-3 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @error('start_date_description')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="difficulty_level" class="mb-1.5 block text-sm font-medium text-gray-700">{{ __('Level') }}</label>
            <select id="difficulty_level" name="difficulty_level" class="block w-full rounded-xl border-gray-300 px-3 py-3 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">{{ __('Select level') }}</option>
                @foreach (['Beginner', 'Intermediate', 'Advanced'] as $option)
                    <option value="{{ $option }}" @selected(old('difficulty_level', data_get($values, 'difficulty_level')) === $option)>{{ __( $option) }}</option>
                @endforeach
            </select>
            @error('difficulty_level')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="provider_name" class="mb-1.5 block text-sm font-medium text-gray-700">{{ __('Training provider') }}</label>
            <input id="provider_name" name="provider_name" maxlength="255" value="{{ old('provider_name', data_get($values, 'provider_name')) }}" class="block w-full rounded-xl border-gray-300 px-4 py-3 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @error('provider_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="sm:col-span-2">
            <label for="training_topics" class="mb-1.5 block text-sm font-medium text-gray-700">{{ __('Training topics') }}</label>
            <textarea id="training_topics" name="training_topics" rows="5" placeholder="{{ __('Enter one topic per line') }}" class="block w-full rounded-xl border-gray-300 px-4 py-3 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('training_topics', data_get($values, 'training_topics')) }}</textarea>
            @error('training_topics')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="sm:col-span-2">
            <label for="learning_outcomes" class="mb-1.5 block text-sm font-medium text-gray-700">{{ __('Learning outcomes') }}</label>
            <textarea id="learning_outcomes" name="learning_outcomes" rows="5" placeholder="{{ __('Enter one outcome per line') }}" class="block w-full rounded-xl border-gray-300 px-4 py-3 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('learning_outcomes', data_get($values, 'learning_outcomes')) }}</textarea>
            @error('learning_outcomes')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="methodology" class="mb-1.5 block text-sm font-medium text-gray-700">{{ __('Methodology') }}</label>
            <textarea id="methodology" name="methodology" rows="4" class="block w-full rounded-xl border-gray-300 px-4 py-3 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('methodology', data_get($values, 'methodology')) }}</textarea>
            @error('methodology')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="target_audience" class="mb-1.5 block text-sm font-medium text-gray-700">{{ __('Target learners') }}</label>
            <textarea id="target_audience" name="target_audience" rows="4" class="block w-full rounded-xl border-gray-300 px-4 py-3 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('target_audience', data_get($values, 'target_audience')) }}</textarea>
            @error('target_audience')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="sm:col-span-2">
            <label for="certificate_description" class="mb-1.5 block text-sm font-medium text-gray-700">{{ __('Certificate or completion recognition') }}</label>
            <input id="certificate_description" name="certificate_description" maxlength="255" value="{{ old('certificate_description', data_get($values, 'certificate_description')) }}" placeholder="{{ __('For example: Certificate of completion') }}" class="block w-full rounded-xl border-gray-300 px-4 py-3 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @error('certificate_description')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>
</section>

