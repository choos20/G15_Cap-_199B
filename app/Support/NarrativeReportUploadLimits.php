<?php

namespace App\Support;

final class NarrativeReportUploadLimits
{
    public const MAX_FILES = 5;

    public const MAX_FILE_KIB = 10240;

    public const EXTENSIONS = 'pdf,doc,docx,xls,xlsx,png,jpg,jpeg,webp,zip';

    public const ACCEPT = '.pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.webp,.zip';
}
