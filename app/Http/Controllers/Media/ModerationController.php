<?php

namespace App\Http\Controllers\Media;

use App\Enums\MediaStatus;
use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModerationController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $status = MediaStatus::tryFrom((string) $request->query('status')) ?? MediaStatus::Pending;

        $media = Media::where('status', $status)
            ->with('user:id,name,email')
            ->oldest()
            ->paginate((int) config('media.per_page'))
            ->withQueryString();

        // Moderating the last item on a later page empties it; go to the last page that has items.
        if ($media->isEmpty() && $media->currentPage() > 1) {
            return redirect($media->url($media->lastPage()));
        }

        return view('media.moderation', [
            'status' => $status,
            'statuses' => MediaStatus::cases(),
            'media' => $media,
        ]);
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(MediaStatus::class)->only([MediaStatus::Approved, MediaStatus::Rejected])],
            'revision' => ['required', 'string'],
        ]);

        // The moderator decided on the version they saw; if the uploader edited it since, review it again.
        if (! hash_equals($this->revision($media), $validated['revision'])) {
            return back()->with('error', "\"{$media->title}\" was changed after you opened this page. Review the latest version and try again.");
        }

        $media->forceFill(['status' => $validated['status']])->save();

        return back()->with('status', "\"{$media->title}\" was {$media->status->value}.");
    }

    public static function revision(Media $media): string
    {
        return (string) $media->updated_at?->getTimestamp();
    }
}
