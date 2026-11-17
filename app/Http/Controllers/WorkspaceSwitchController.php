<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkspaceSwitchController extends Controller
{
    /**
     * Switch the active workspace for the authenticated user.
     */
    public function __invoke(Request $request, Workspace $workspace, WorkspaceContext $context): RedirectResponse
    {
        abort_unless($request->user()->can('switch', $workspace), 404);

        $request->user()->forceFill(['current_workspace_id' => $workspace->getKey()])->save();
        $request->session()->put('workspace_id', $workspace->getKey());
        $context->set($workspace, $request->user()->membershipFor($workspace));

        return redirect()
            ->route('dashboard')
            ->with('status', 'Workspace aktif diubah ke '.$workspace->name.'.');
    }
}
