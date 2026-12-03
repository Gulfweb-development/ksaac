<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Download;
use Illuminate\Foundation\Auth\User as AuthUser;

/** Tracking log: read-only in the admin (rows are written by the public site). */
class DownloadPolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Download');
    }

    public function view(AuthUser $authUser, Download $download): bool
    {
        return $authUser->can('View:Download');
    }
}
