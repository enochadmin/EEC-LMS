<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\LearningHistoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $learning = app(LearningHistoryService::class);

        return view('profile.edit', [
            'user' => $user,
            // A short history sits on the profile itself; the full record has
            // its own page.
            'history' => $learning->summary($user, 5),
            'timePerCourse' => $learning->timePerCourse($user),
            'weeklyActivity' => $learning->weeklyActivity($user),
            'certificates' => $learning->certificates($user),
        ]);
    }

    /**
     * The learner's full learning history: completed courses, the courses in
     * progress and the enrolment requests still waiting on an instructor.
     */
    public function history(Request $request): View
    {
        return view('profile.history', [
            'user' => $request->user(),
            'history' => app(LearningHistoryService::class)->summary($request->user()),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
