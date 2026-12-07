<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

class CsaUploadLimits
{
    public const MAX_FILES = 30;

    public const MAX_FILE_KIB = 5120;

    public const EXTENSIONS = 'pdf,doc,docx,xls,xlsx,png,jpg,jpeg,webp,zip';

    public function bytes(string $value): int
    {
        return max(0, (int) ini_parse_quantity($value));
    }

    public function current(): array
    {
        $file = $this->bytes((string) ini_get('upload_max_filesize'));
        $post = $this->bytes((string) ini_get('post_max_size'));
        $count = (int) ini_get('max_file_uploads');

        return [
            'file_bytes' => min(self::MAX_FILE_KIB * 1024, $file ?: PHP_INT_MAX),
            'post_bytes' => $post,
            'files' => min(self::MAX_FILES, $count),
        ];
    }

    public function diagnostics(): array
    {
        $temporary = ini_get('upload_tmp_dir') ?: sys_get_temp_dir();

        return [
            'sapi' => PHP_SAPI, 'loaded_ini' => php_ini_loaded_file(),
            'file_uploads' => ini_get('file_uploads'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'max_file_uploads' => ini_get('max_file_uploads'),
            'upload_tmp_dir' => $temporary, 'temporary_directory_writable' => is_writable($temporary),
            'memory_limit' => ini_get('memory_limit'), 'max_input_time' => ini_get('max_input_time'),
        ];
    }

    public function label(int $bytes): string
    {
        return rtrim(rtrim(number_format($bytes / 1048576, 2, '.', ''), '0'), '.').' MB';
    }

    public function failure(UploadedFile $file): string
    {
        return match ($file->getError()) {
            UPLOAD_ERR_INI_SIZE => 'The selected file failed to upload: it exceeds the server per-file limit ('.ini_get('upload_max_filesize').').',
            UPLOAD_ERR_FORM_SIZE => 'The selected file failed to upload: it exceeds the upload limit declared by the form.',
            UPLOAD_ERR_PARTIAL => 'The selected file failed to upload: the server received only part of the file. Select it again and retry.',
            UPLOAD_ERR_NO_FILE => 'The selected file did not reach the server. Select it again and retry.',
            UPLOAD_ERR_NO_TMP_DIR => 'The selected file failed to upload: the server upload temporary folder is unavailable. Contact an administrator.',
            UPLOAD_ERR_CANT_WRITE => 'The selected file failed to upload: the server could not write the temporary upload. Contact an administrator.',
            UPLOAD_ERR_EXTENSION => 'The selected file failed to upload: a server PHP extension stopped the upload. Contact an administrator.',
            default => 'The selected file failed to upload (PHP error '.$file->getError().'). Select it again and retry.',
        };
    }
}
