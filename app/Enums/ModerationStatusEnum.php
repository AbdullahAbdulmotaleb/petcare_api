<?php

namespace App\Enums;

enum ModerationStatusEnum: string
{
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case ESCALATED = 'escalated';

    public static function values()
    {
        return array_column(self::cases(), 'value');
    }

}