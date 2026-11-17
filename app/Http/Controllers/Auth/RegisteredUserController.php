<?php

namespace App\Http\Controllers\Auth;

use App\Actions\ProvisionUserWorkspace;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration form.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Create a new user and their first workspace.
     */
    public function store(RegisterRequest $request, ProvisionUserWorkspace $provisioner): RedirectResponse
    {
        [$user, $workspace] = DB::transaction(function () use ($request, $provisioner): array {
            $user = User::create($request->safe()->only(['name', 'email', 'password']));
            $workspace = $provisioner->handle($user, $request->string('business_name')->toString());

            return [$user, $workspace];
        });

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('workspace_id', $workspace->getKey());

        return redirect()->route('verification.notice');
    }
}
