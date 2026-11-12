<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Quiz Result') }} — {{ $quiz->title }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6 text-center space-y-4">
                <div
                    class="inline-flex items-center px-4 py-2 rounded-full text-sm font-semibold {{ $passed ? 'bg-green-100 text-green-800' : (($pendingGradingPoints ?? 0) > 0 ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-700') }}">
                    @if ($passed)
                        {{ __('Passed') }}
                    @elseif (($pendingGradingPoints ?? 0) > 0)
                        {{ __('Pending instructor grading') }}
                    @else
                        {{ __('Needs improvement') }}
                    @endif
                </div>
                <p class="text-4xl font-bold text-gray-900">
                    {{ $percentage ?? 0 }}%
                </p>
                @if (($pendingGradingPoints ?? 0) > 0)
                    <p class="text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-4 py-2">
                        {{ __(':points written-answer point(s) are awaiting instructor review. Your final score and course progress will update once graded.', ['points' => $pendingGradingPoints]) }}
                    </p>
                @endif
                <p class="text-gray-500">
                    {{ __('Passing score required: :score%', ['score' => $quiz->passing_score]) }}
                </p>
                <div class="flex items-center justify-center gap-4 text-sm">
                    @if(!$passed && ($pendingGradingPoints ?? 0) === 0)
                        <a href="{{ route('quizzes.take', $quiz) }}" class="text-indigo-600 hover:underline">
                            {{ __('Retake Quiz') }}
                        </a>
                    @endif
                    @if($quiz->lesson && $quiz->module)
                        <a href="{{ route('modules.lessons.show', [$quiz->module, $quiz->lesson]) }}" class="text-indigo-600 hover:underline">
                            {{ __('Back to lesson') }}
                        </a>
                    @elseif($quiz->module)
                        <a href="{{ route('modules.show', $quiz->module) }}" class="text-gray-600 hover:underline">
                            {{ __('Back to module') }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

