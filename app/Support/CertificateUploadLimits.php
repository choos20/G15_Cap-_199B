<?php

namespace App\Support;

final class CertificateUploadLimits
{
    public const MAX_FILES = 5;

    public const MAX_FILE_KIB = 10240;

    public const EXTENSIONS = 'pdf,docx,png,jpg,jpeg,webp';

    public const ACCEPT = '.pdf,.docx,.png,.jpg,.jpeg,.webp';
}
