<?php

namespace App\Enums;

enum UserRole: string
{
    case Resident = 'resident';
    case Staff = 'staff';
    case Admin = 'admin';
}
