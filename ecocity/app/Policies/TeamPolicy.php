<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Team $team): bool
    {
        if ($team->isDisbanded() && ! $user->isAdmin()) {
            return false;
        }

        return true;
    }

    public function create(User $user): bool
    {
        if ($user->isAdmin()) {
            return false;
        }

        return ! $user->activeMembership()->exists();
    }

    public function update(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $team->captain_id === $user->id;
    }

    public function disband(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $team->captain_id === $user->id;
    }

    public function manageMembers(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $team->captain_id === $user->id;
    }

    public function manageInvitations(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $team->captain_id === $user->id;
    }

    public function sendJoinRequest(User $user, Team $team): bool
    {
        if ($user->isAdmin() || $team->isDisbanded()) {
            return false;
        }

        return ! $user->activeMembership()->exists();
    }

    public function leave(User $user, Team $team): bool
    {
        if ($team->isDisbanded()) {
            return false;
        }

        return $team->activeMembers()->where('user_id', $user->id)->exists();
    }
}
