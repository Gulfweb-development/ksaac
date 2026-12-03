<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Download;
use App\Models\Issue;
use App\Support\Visitor;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;

/** Every public file link goes through here so downloads are counted. */
class DownloadController extends Controller
{
    public function __invoke(Request $request, Media $media): Response
    {
        abort_unless($this->isPublic($media), 404);

        if (! Visitor::isBot($request)) {
            Download::record($request, $media);
        }

        return $media->toInlineResponse($request);
    }

    private function isPublic(Media $media): bool
    {
        $owner = $media->model;

        if (! $owner || ($owner->is_published ?? true) === false) {
            return false;
        }

        if ($media->disk === 'public') {
            return true;
        }

        // Private journal PDFs: the current issue is subscriber-only while subscriptions are switched on.
        $issue = $owner instanceof Article ? $owner->issue : ($owner instanceof Issue ? $owner : null);

        return $issue !== null && ! ($issue->is_current && config('app.jac_subscriptions'));
    }
}
