<?php

namespace App\Enums;

enum WasteCondition: string
{
    case Normal = 'normal';
    case LargeItem = 'large_item';
    case Hazardous = 'hazardous';
    case Recyclable = 'recyclable';
    case Organic = 'organic';
}
