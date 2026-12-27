<?php

namespace App\Http\Controllers\Media;

use App\Enums\MediaStatus;
use App\Enums\MediaType;
use App\Enums\MediaVisibility;
use App\Http\Controllers\Controller;
use App\Http\Requests\Media\UpdateMediaRequest;
use App\Models\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MyMediaController extends Controller
{
    public function index(Request $request): View
    {
        $type = MediaType::tryFrom((string) $request->query('type'));

        $media = $request->user()->media()
            ->when($type, fn ($query) => $query->ofType($type))
            ->latest()
            ->paginate((int) config('media.per_page'))
            ->withQueryString();

        return view('media.index', ['media' => $media, 'type' => $type]);
    }

    public function edit(Media $media): View
    {
        Gate::authorize('update', $media);

        return view('media.edit', ['media' => $media, 'visibilities' => MediaVisibility::cases()]);
    }

    public function update(UpdateMediaRequest $request, Media $media): RedirectResponse
    {
        $media->fill($request->validated());

        // Changed text must be reviewed again before it is shown publicly.
        $needsReview = $media->isDirty(['title', 'description']) && $media->status !== MediaStatus::Pending;

        if ($needsReview) {
            $media->status = MediaStatus::Pending;
        }

        $media->save();

        return redirect()->route('media.index')->with('status', $needsReview
            ? 'Changes saved. The new title and description will be reviewed before they appear publicly.'
            : 'Changes saved.');
    }

    public function destroy(Media $media): RedirectResponse
    {
        Gate::authorize('delete', $media);

        $media->delete();

        return redirect()->route('media.index')->with('status', "\"{$media->title}\" was deleted.");
    }
}
