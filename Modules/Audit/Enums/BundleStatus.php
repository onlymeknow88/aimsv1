<?php

namespace Modules\Audit\Enums;

enum BundleStatus: string
{
    case Draft = 'Draft';
    case OnProgress = 'On Progress';
    case NeedReview = 'Need Review';
    case InReview = 'In Review';
    case Approved = 'Approved';
    case Rejected = 'Rejected';
    case RejectedWithNotes = 'Rejected With Notes';
    case OnGoing = 'ON_GOING';
}
