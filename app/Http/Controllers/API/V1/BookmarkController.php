<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\V1\BookmarkStoreRequest;
use App\Http\Resources\API\V1\BookmarkResource;
use App\Models\Adoption;
use App\Models\Bookmark;
use App\Models\Clinic;
use App\Models\Report;
use App\Models\Shelter;
use Illuminate\Http\Request;

class BookmarkController extends Controller
{
    private array $map = [
        'adoption' => Adoption::class,
        'report' => Report::class,
        'clinic' => Clinic::class,
        'shelter' => Shelter::class,
    ];

    public function index(Request $request)
    {
        $q = $request->user()->bookmarks()->with(['bookmarkable', 'user'])->latest();
        if ($type = $request->query('type')) {
            $q->where('bookmarkable_type', $this->map[$type] ?? null);
        }

        return BookmarkResource::collection($q->paginate(10));
    }

    public function store(BookmarkStoreRequest $request)
    {
        $type = $request->input('type');
        $id = $request->input('id');

        $class = $this->map[$type] ?? null;
        $resource = $class ? $class::findOrFail($id) : abort(422);

        $bookmark = $request->user()->bookmarks()->firstOrCreate([
            'bookmarkable_type' => $class,
            'bookmarkable_id' => $resource->getKey(),
        ]);

        return new BookmarkResource($bookmark->load('user'));
    }

    public function show(Request $request, Bookmark $bookmark)
    {
        // Only allow the owner (or admin/moderator if you add role checks)
        if ($request->user()->id !== $bookmark->user_id) {
            abort(403);
        }

        $bookmark->load('bookmarkable', 'user');

        return new BookmarkResource($bookmark);
    }

    public function destroy(Request $request, Bookmark $bookmark)
    {
        // Check ownership
        if ($request->user()->id !== $bookmark->user_id) {
            abort(403);
        }

        $bookmark->delete();

        return response()->json(['deleted' => true]);
    }
}