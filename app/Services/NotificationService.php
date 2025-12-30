<?php

namespace App\Services;

use App\Enums\ModerationStatusEnum;
use App\Enums\RolesEnum;
use App\Models\Adoption;
use App\Models\Clinic;
use App\Models\Notification;
use App\Models\Report;
use App\Models\Shelter;
use App\Models\User;

class NotificationService
{
    protected function createNotification(int $userId, string $title, string $type, string $body, array $data = []): Notification
    {
        return Notification::create([
            'user_id' => $userId,
            'title' => $title,
            'type' => $type,
            'body' => $body,
            'data' => $data,
        ]);
    }

    /**
     * When user uploads post (Adoption / Report) → notify all moderators
     */
    public function notifyModeratorsOnNewAdoption(Adoption $adoption): void
    {
        $recipients = User::whereIn('role', [RolesEnum::MODERATOR->value, RolesEnum::ADMIN->value])->get();

        foreach ($recipients as $recipient) {
            $this->createNotification(
                userId: $recipient->id,
                title: 'New adoption post pending review',
                type: 'adoption_pending',
                body: "A new adoption post '{$adoption->title}' is waiting for your review.",
                data: [
                    'adoption_id' => $adoption->id,
                    'user_id' => $adoption->user_id,
                    'title' => $adoption->title,
                ]
            );
        }
    }

    public function notifyModeratorsOnNewReport(Report $report): void
    {
        $recipients = User::whereIn('role', [RolesEnum::MODERATOR->value, RolesEnum::ADMIN->value])->get();

        foreach ($recipients as $recipient) {
            $this->createNotification(
                userId: $recipient->id,
                title: 'New report pending review',
                type: 'report_pending',
                body: "A new report '{$report->title}' is waiting for your review.",
                data: [
                    'report_id' => $report->id,
                    'user_id' => $report->user_id,
                    'title' => $report->title,
                    'type' => $report->type,
                ]
            );
        }
    }

    /**
     * When moderator escalates post → notify admin
     * (using escalated_to to target a specific admin if present,
     * otherwise all admins)
     */
    public function notifyAdminOnEscalatedAdoption(Adoption $adoption): void
    {
        $adminsQuery = User::where('role', RolesEnum::ADMIN->value);

        if ($adoption->escalated_to) {
            $adminsQuery->where('id', $adoption->escalated_to);
        }

        $admins = $adminsQuery->get();

        foreach ($admins as $admin) {
            $this->createNotification(
                userId: $admin->id,
                title: 'Adoption post escalated',
                type: 'adoption_escalated',
                body: "Adoption post '{$adoption->title}' has been escalated for your review.",
                data: [
                    'adoption_id' => $adoption->id,
                    'moderation_status' => $adoption->moderation_status,
                    'moderation_reason' => $adoption->moderation_reason,
                    'escalated_at' => $adoption->escalated_at,
                    'escalated_to' => $adoption->escalated_to,
                ]
            );
        }
    }

    public function notifyAdminOnEscalatedReport(Report $report): void
    {
        $adminsQuery = User::where('role', RolesEnum::ADMIN->value);

        if ($report->escalated_to) {
            $adminsQuery->where('id', $report->escalated_to);
        }

        $admins = $adminsQuery->get();

        foreach ($admins as $admin) {
            $this->createNotification(
                userId: $admin->id,
                title: 'Report escalated',
                type: 'report_escalated',
                body: "Report '{$report->title}' has been escalated for your review.",
                data: [
                    'report_id' => $report->id,
                    'moderation_status' => $report->moderation_status,
                    'moderation_reason' => $report->moderation_reason,
                    'escalated_at' => $report->escalated_at,
                    'escalated_to' => $report->escalated_to,
                ]
            );
        }
    }

    /**
     * When post approved / rejected / escalated → notify the original user
     * with moderation_reason attached.
     */
    public function notifyUserOnAdoptionModerated(Adoption $adoption): void
    {
        $status = $adoption->moderation_status;

        $titleMap = [
            ModerationStatusEnum::APPROVED->value => 'Your adoption post was approved',
            ModerationStatusEnum::REJECTED->value => 'Your adoption post was rejected',
            ModerationStatusEnum::ESCALATED->value => 'Your adoption post was escalated',
            ModerationStatusEnum::PENDING->value => 'Your adoption post is pending',
        ];

        $body = match ($status) {
            ModerationStatusEnum::APPROVED->value => "Your adoption post '{$adoption->title}' has been approved.",
            ModerationStatusEnum::REJECTED->value => "Your adoption post '{$adoption->title}' was rejected. Reason: {$adoption->moderation_reason}",
            ModerationStatusEnum::ESCALATED->value => "Your adoption post '{$adoption->title}' was escalated for further review. Reason: {$adoption->moderation_reason}",
            default => "Your adoption post '{$adoption->title}' status is now {$status}.",
        };

        $this->createNotification(
            userId: $adoption->user_id,
            title: $titleMap[$status] ?? 'Adoption moderation update',
            type: 'adoption_moderated',
            body: $body,
            data: [
                'adoption_id' => $adoption->id,
                'moderation_status' => $status,
                'moderation_reason' => $adoption->moderation_reason,
                'moderation_date' => $adoption->moderation_date,
            ]
        );
    }

    public function notifyUserOnReportModerated(Report $report): void
    {
        $status = $report->moderation_status;

        $titleMap = [
            ModerationStatusEnum::APPROVED->value => 'Your report was approved',
            ModerationStatusEnum::REJECTED->value => 'Your report was rejected',
            ModerationStatusEnum::ESCALATED->value => 'Your report was escalated',
            ModerationStatusEnum::PENDING->value => 'Your report is pending',
        ];

        $body = match ($status) {
            ModerationStatusEnum::APPROVED->value =>
            "Your report '{$report->title}' has been approved.",
            ModerationStatusEnum::REJECTED->value =>
            "Your report '{$report->title}' was rejected. Reason: {$report->moderation_reason}",
            ModerationStatusEnum::ESCALATED->value =>
            "Your report '{$report->title}' was escalated for further review. Reason: {$report->moderation_reason}",
            default =>
            "Your report '{$report->title}' status is now {$status}.",
        };

        $this->createNotification(
            userId: $report->user_id,
            title: $titleMap[$status] ?? 'Report moderation update',
            type: 'report_moderated',
            body: $body,
            data: [
                'report_id' => $report->id,
                'moderation_status' => $status,
                'moderation_reason' => $report->moderation_reason,
                'moderation_date' => $report->moderation_date,
            ]
        );
    }

    public function notifyUserOnClinicModerated(Clinic $clinic): void
    {
        $status = $clinic->moderation_status;

        $titleMap = [
            ModerationStatusEnum::APPROVED->value => 'Your clinic was approved',
            ModerationStatusEnum::REJECTED->value => 'Your clinic was rejected',
            ModerationStatusEnum::ESCALATED->value => 'Your clinic was escalated',
            ModerationStatusEnum::PENDING->value => 'Your clinic is pending',
        ];

        $body = match ($status) {
            ModerationStatusEnum::APPROVED->value => "Your clinic '{$clinic->name}' has been approved.",
            ModerationStatusEnum::REJECTED->value => "Your clinic '{$clinic->name}' was rejected. Reason: {$clinic->moderation_reason}",
            ModerationStatusEnum::ESCALATED->value => "Your clinic '{$clinic->name}' was escalated for further review. Reason: {$clinic->moderation_reason}",
            default => "Your clinic '{$clinic->name}' status is now {$status}.",
        };

        $this->createNotification(
            userId: $clinic->user_id,
            title: $titleMap[$status] ?? 'Clinic moderation update',
            type: 'clinic_moderated',
            body: $body,
            data: [
                'clinic_id' => $clinic->id,
                'moderation_status' => $status,
                'moderation_reason' => $clinic->moderation_reason,
                'moderation_date' => $clinic->moderation_date,
            ]
        );
    }

    public function notifyUserOnShelterModerated(Shelter $shelter): void
    {
        $status = $shelter->moderation_status;

        $titleMap = [
            ModerationStatusEnum::APPROVED->value => 'Your shelter was approved',
            ModerationStatusEnum::REJECTED->value => 'Your shelter was rejected',
            ModerationStatusEnum::ESCALATED->value => 'Your shelter was escalated',
            ModerationStatusEnum::PENDING->value => 'Your shelter is pending',
        ];

        $body = match ($status) {
            ModerationStatusEnum::APPROVED->value => "Your shelter '{$shelter->name}' has been approved.",
            ModerationStatusEnum::REJECTED->value => "Your shelter '{$shelter->name}' was rejected. Reason: {$shelter->moderation_reason}",
            ModerationStatusEnum::ESCALATED->value => "Your shelter '{$shelter->name}' was escalated for further review. Reason: {$shelter->moderation_reason}",
            default => "Your shelter '{$shelter->name}' status is now {$status}.",
        };

        $this->createNotification(
            userId: $shelter->user_id,
            title: $titleMap[$status] ?? 'Shelter moderation update',
            type: 'shelter_moderated',
            body: $body,
            data: [
                'shelter_id' => $shelter->id,
                'moderation_status' => $status,
                'moderation_reason' => $shelter->moderation_reason,
                'moderation_date' => $shelter->moderation_date,
            ]
        );
    }
}