<?php
/**
 * File Upload Handler
 * Secure file upload with validation
 */

declare(strict_types=1);

namespace Core;

class FileUpload
{
    private array $errors = [];
    private array $allowedTypes;
    private int $maxSize;
    private string $uploadPath;

    public function __construct(string $type = 'document')
    {
        $config = App::config('upload');
        $this->allowedTypes = $config['allowed_types'][$type] ?? [];
        $this->maxSize = $config['max_size'];
        $this->uploadPath = $config['path'];
    }

    /**
     * Upload single file
     */
    public function upload(array $file, string $subFolder = '', ?string $customName = null): ?string
    {
        $this->errors = [];

        // Validate file
        if (!$this->validate($file)) {
            return null;
        }

        // Create upload directory
        $targetDir = $this->uploadPath . ($subFolder ? trim($subFolder, '/') . '/' : '');
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        // Generate filename
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = $customName ?? $this->generateFilename($extension);
        $targetPath = $targetDir . $filename;

        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            return ($subFolder ? trim($subFolder, '/') . '/' : '') . $filename;
        }

        $this->errors[] = 'Gagal memuat naik fail.';
        return null;
    }

    /**
     * Validate uploaded file
     */
    private function validate(array $file): bool
    {
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->errors[] = $this->getUploadError($file['error']);
            return false;
        }

        // Check file size
        if ($file['size'] > $this->maxSize) {
            $this->errors[] = 'Saiz fail melebihi had maksimum (' . $this->formatSize($this->maxSize) . ').';
            return false;
        }

        // Check extension
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $this->allowedTypes)) {
            $this->errors[] = 'Jenis fail tidak dibenarkan. Jenis yang dibenarkan: ' . implode(', ', $this->allowedTypes);
            return false;
        }

        // Additional security check for images
        if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {
            $imageInfo = @getimagesize($file['tmp_name']);
            if ($imageInfo === false) {
                $this->errors[] = 'Fail imej tidak sah.';
                return false;
            }
        }

        return true;
    }

    /**
     * Generate unique filename
     */
    private function generateFilename(string $extension): string
    {
        return date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    }

    /**
     * Get upload error message
     */
    private function getUploadError(int $errorCode): string
    {
        $errors = [
            UPLOAD_ERR_INI_SIZE   => 'Saiz fail melebihi had yang ditetapkan server.',
            UPLOAD_ERR_FORM_SIZE  => 'Saiz fail melebihi had yang ditetapkan borang.',
            UPLOAD_ERR_PARTIAL    => 'Fail tidak dimuat naik sepenuhnya.',
            UPLOAD_ERR_NO_FILE    => 'Tiada fail dipilih.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara tidak dijumpai.',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis fail ke disk.',
            UPLOAD_ERR_EXTENSION  => 'Muat naik dihentikan oleh extension.',
        ];
        return $errors[$errorCode] ?? 'Ralat tidak diketahui semasa muat naik.';
    }

    /**
     * Format file size
     */
    private function formatSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * Get errors
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Delete file
     */
    public static function delete(string $filePath): bool
    {
        $config = App::config('upload');
        $fullPath = $config['path'] . $filePath;

        if (file_exists($fullPath) && is_file($fullPath)) {
            return unlink($fullPath);
        }
        return false;
    }
}
