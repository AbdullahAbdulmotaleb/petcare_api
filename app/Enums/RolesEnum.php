<?php

namespace App\Enums;

enum RolesEnum: string
{
    case ADMIN = 'admin';

    case MODERATOR = 'moderator';

    case OWNER = 'owner';

    case VET = 'vet';

    case SHELTER = 'shelter';

    case GUEST = 'guest';

    public function values(): array
    {
        return array_column(self::cases(), 'value');
    }


}