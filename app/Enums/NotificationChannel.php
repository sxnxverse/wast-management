<?php

namespace App\Enums;

enum NotificationChannel: string
{
    case App = 'app';
    case Email = 'email';
    case Sms = 'sms';
}
