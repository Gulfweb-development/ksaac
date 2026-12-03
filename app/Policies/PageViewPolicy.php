<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PageView;
use Illuminate\Foundation\Auth\User as AuthUser;

/** Tracking log: read-only in the admin (rows are written by the public site). */
class PageViewPolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PageView');
    }

    public function view(AuthUser $authUser, PageView $pageView): bool
    {
        return $authUser->can('View:PageView');
    }
}
