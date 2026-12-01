<?php

namespace App\Enums;

enum RequestStatus: string
{
    case Pending = 'pending';
    case NeedsInformation = 'needs_information';
    case Approved = 'approved';
    case Scheduled = 'scheduled';
    case Assigned = 'assigned';
    case Collecting = 'collecting';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
