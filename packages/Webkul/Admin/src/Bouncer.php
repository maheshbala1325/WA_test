<?php

namespace Webkul\Admin;

use Webkul\Attribute\Models\Attribute;
use Webkul\User\Models\Group;
use Webkul\User\Repositories\UserRepository;

class Bouncer
{
    /**
     * Checks if user allowed or not for certain action
     *
     * @param  string  $permission
     * @return void
     */
    public function hasPermission($permission)
    {
        if (auth()->guard('user')->check() && auth()->guard('user')->user()->role->permission_type == 'all') {
            return true;
        } else {
            if (! auth()->guard('user')->check() || ! auth()->guard('user')->user()->hasPermission($permission)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Checks if user allowed or not for certain action
     *
     * @param  string  $permission
     * @param  string|null  $message
     * @return void
     */
    public static function allow($permission, $message = null)
    {
        if (! auth()->guard('user')->check() || ! auth()->guard('user')->user()->hasPermission($permission)) {
            $defaultMessage = $permission === 'mail.delete'
                ? trans('admin::app.mail.permission-denied')
                : trans('admin::app.errors.unauthorized');

            abort(401, $message ?: $defaultMessage);
        }
    }

    /**
     * This function will return user ids of current user's groups
     *
     * @return array|null
     */
    public function getAuthorizedUserIds()
    {
        $user = auth()->guard('user')->user();

        if (! $user || $user->view_permission == 'global' || $user->role?->permission_type == 'all') {
            return null;
        }

        if ($user->view_permission == 'group') {
            return app(UserRepository::class)->getCurrentUserGroupsUserIds();
        } else {
            return [$user->id];
        }
    }

    /**
     * Get branch identifiers belonging to other branch groups (to exclude from unassigned pool).
     */
    public function getOtherBranchIdentifiers(): ?array
    {
        $user = auth()->guard('user')->user();

        if (! $user || $user->view_permission === 'global' || $user->role?->permission_type === 'all') {
            return null;
        }

        $userGroups = $user->groups;
        $userGroupNames = $userGroups->pluck('name')->toArray();
        $userGroupIds = $userGroups->pluck('id')->toArray();

        $otherBranchIds = [];

        // 1. All groups not belonging to user
        $otherGroups = Group::whereNotIn('id', $userGroupIds)->get();
        foreach ($otherGroups as $g) {
            $otherBranchIds[] = (int) $g->id;
            $otherBranchIds[] = (string) $g->id;
            $otherBranchIds[] = $g->name;
        }

        // 2. All attribute options not matching user's group names
        $branchAttr = Attribute::where('entity_type', 'leads')
            ->whereIn('code', ['branch', 'branches', 'lead_branch'])
            ->first();

        if ($branchAttr) {
            foreach ($branchAttr->options as $opt) {
                $matchesUserGroup = false;
                foreach ($userGroupNames as $groupName) {
                    if (stripos($opt->name, $groupName) !== false || stripos($groupName, $opt->name) !== false) {
                        $matchesUserGroup = true;
                        break;
                    }
                }

                if (! $matchesUserGroup) {
                    $otherBranchIds[] = (int) $opt->id;
                    $otherBranchIds[] = (string) $opt->id;
                    $otherBranchIds[] = $opt->name;
                }
            }
        }

        return array_values(array_unique($otherBranchIds));
    }
}
