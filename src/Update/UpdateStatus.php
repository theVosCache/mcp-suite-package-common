<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Update;

enum UpdateStatus: string
{
    case Updated = 'updated';
    case UpToDate = 'up_to_date';
    case LocalNewer = 'local_newer';
    case NoRelease = 'no_release';
    case Failed = 'failed';
}
