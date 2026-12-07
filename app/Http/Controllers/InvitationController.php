<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatus;
use App\Http\Requests\StoreInvitationRequest;
use App\Models\Invitation;
use App\Models\Project;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function __construct(public InvitationService $invitationService) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $pendingInvitations = Invitation::query()
            ->where('invitee_id', $user->id)
            ->where('status', InvitationStatus::Pending->value)
            ->with(['project.owner:id,name,public_id', 'inviter:id,name,public_id'])
            ->latest()
            ->get();

        $historyInvitations = Invitation::query()
            ->where('invitee_id', $user->id)
            ->where('status', '!=', InvitationStatus::Pending->value)
            ->with(['project:id,name,status', 'inviter:id,name'])
            ->latest('responded_at')
            ->limit(20)
            ->get();

        return view('invitations.index', [
            'pendingInvitations' => $pendingInvitations,
            'historyInvitations' => $historyInvitations,
        ]);
    }

    public function store(StoreInvitationRequest $request, Project $project): RedirectResponse
    {
        $invitation = $this->invitationService->inviteByPublicId(
            $project,
            $request->user(),
            $request->validated('public_id')
        );

        $invitation->load('invitee:id,name,public_id');

        return back()->with('status', "Invitation sent to {$invitation->invitee->name} ({$invitation->invitee->public_id}).");
    }

    public function accept(Request $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('respond', $invitation);

        $this->invitationService->accept($invitation, $request->user());

        return redirect()->route('projects.show', $invitation->project_id)
            ->with('status', 'You have joined the project!');
    }

    public function decline(Request $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('respond', $invitation);

        $this->invitationService->decline($invitation, $request->user());

        return redirect()->route('invitations.index')
            ->with('status', 'Invitation declined.');
    }

    public function cancel(Request $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('cancel', $invitation);

        $this->invitationService->cancel($invitation, $request->user());

        return back()->with('status', 'Invitation cancelled.');
    }
}
