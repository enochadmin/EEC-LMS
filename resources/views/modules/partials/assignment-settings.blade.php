<div class="rounded-xl border border-gray-200 bg-gray-50 p-4 space-y-3">
    <h3 class="font-medium text-gray-900">{{ __('Assignment and peer feedback') }}</h3>
    <label class="flex items-center gap-3 text-sm text-gray-700">
        <input type="checkbox" name="assignment_submission_required" value="1" @checked(old('assignment_submission_required', $module->assignment_submission_required ?? false)) class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
        <span class="font-medium">{{ __('Require assignment submissions') }}</span>
        <x-field-help :text="__('Learners submit PDF, Word, Excel, or PowerPoint files for instructor pass/fail review.')" />
    </label>
    <label class="flex items-center gap-3 text-sm text-gray-700">
        <input type="checkbox" name="peer_feedback_required" value="1" @checked(old('peer_feedback_required', $module->peer_feedback_required ?? false)) class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
        <span class="font-medium">{{ __('Require peer feedback') }}</span>
        <x-field-help :text="__('Learners review classmates’ submissions and discuss assignment work. Instructors can review peer feedback.')" />
    </label>
</div>
