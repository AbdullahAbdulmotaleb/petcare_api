<?php

namespace App\Http\Controllers\API\V1;

use App\Enums\ModerationStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Filters\V1\ReportFilter;
use App\Http\Requests\API\V1\ModerateReportRequest;
use App\Http\Requests\API\V1\StoreReportRequest;
use App\Http\Requests\API\V1\UpdateReportRequest;
use App\Http\Resources\API\V1\ReportResource;
use App\Models\Report;
use App\Services\ImageService;
use App\Services\NotificationService;
use App\Traits\ApiResponses;
use Illuminate\Http\Request;
use Log;

class ReportController extends Controller
{
    use ApiResponses;


    protected ImageService $imageService;

    public function __construct(ImageService $imageService, protected NotificationService $notificationService)
    {
        $this->imageService = $imageService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, ReportFilter $filters)
    {
        $user = $request->user();

        $query = Report::query()
            ->visibleFor($user)
            ->filter($filters)
            ->with(['reporter'])
            ->latest();

        return ReportResource::collection($query->paginate(10));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreReportRequest $request)
    {
        $this->authorize('create', Report::class);

        $validated = $request->validated();
        $validated['user_id'] = $request->user()->id;

        if ($request->hasFile('image')) {
            $paths = $this->imageService->uploadImages($request->file('image'), 'report/images');
            $validated['image'] = $paths;

        }

        $report = Report::create($validated);

        // notify moderators: user created report (pending)
        $this->notificationService->notifyModeratorsOnNewReport($report);

        return $this->success(new ReportResource($report->load('reporter')), 'Report created successfully', 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Report $report)
    {
        $this->authorize('view', $report);
        $report->load(['reporter']);

        return new ReportResource($report);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateReportRequest $request, Report $report)
    {
        $this->authorize('update', $report);
        $validated = $request->validated();

        if ($request->hasFile('image')) {
            // delete existing images
            $this->imageService->deleteImages($report->image ?? []);

            // upload new ones
            $paths = $this->imageService->uploadImages($request->file('image'), 'report/images');
            $validated['image'] = $paths;
        }

        $report->update($validated);

        return $this->success(new ReportResource($report->load('reporter')), 'Report updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Report $report)
    {
        $this->authorize('delete', $report);

        $report->delete();

        Log::info('Report deleted successfully', [
            'report_id' => $report->id,
        ]);

        return $this->success(
            'Report deleted successfully',
            []
        );


    }

    public function restore(string $reportId)
    {

        $report = Report::withTrashed()->findOrFail($reportId);


        $this->authorize('restore', $report);

        $report->restore();

        return $this->success(
            'Report restored successfully',
            new ReportResource($report->load('reporter'))
        );


    }

    public function forceDelete(string $reportId)
    {
        $report = Report::withTrashed()->findOrFail($reportId);
        $this->authorize('forceDelete', $report);

        $report->forceDelete();

        return $this->success(
            'Report force deleted successfully',
            []
        );

    }

    public function moderate(ModerateReportRequest $request, Report $report)
    {
        $this->authorize('moderate', $report);
        $validated = $request->validated();
        $report->moderator_id = $request->user()->id;

        $report->moderation_status = $validated['moderation_status'];
        $report->moderation_reason = $validated['moderation_reason'] ?? null;
        $report->moderation_date = now();

        if ($validated['moderation_status'] === 'escalated') {
            $report->escalated_at = now();
            $report->escalated_to = $validated['escalated_to'];
        } else {
            $report->escalated_at = null;
            $report->escalated_to = null;
        }

        $report->save();

        // notify user about decision (approved / rejected / escalated)
        $this->notificationService->notifyUserOnReportModerated($report);

        // if escalated → notify admin
        if ($report->moderation_status === ModerationStatusEnum::ESCALATED->value) {
            $this->notificationService->notifyAdminOnEscalatedReport($report);
        }

        return $this->success(
            new ReportResource($report->load('reporter')),
            'Report moderated successfully'
        );
    }

    public function pending(Request $request)
    {
        $this->authorize('viewAny', Report::class);

        $query = Report::query()
            ->where('moderation_status', 'pending')
            ->with('reporter')
            ->latest();

        return ReportResource::collection($query->paginate(10));
    }

    /**
     * Get all reports created by the authenticated user
     * (regardless of moderation status)
     */
    public function myReports(Request $request)
    {
        $user = $request->user();

        $query = Report::query()
            ->where('user_id', $user->id)
            ->with(['reporter'])
            ->latest();

        return ReportResource::collection($query->paginate(10));
    }

}
