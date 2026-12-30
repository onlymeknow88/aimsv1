<?php

namespace Modules\Audit\Enums;

enum ScheduleActivityType: string
{
    case Opening = 'pembukaan';
    case Activity = 'aktivitas';
    case Isoma = 'isoma';
    case FreeText = 'keterangan bebas';
    case Closing = 'penutupan';
}
