<?php
/**
 * FileUpload Helper Class
 * Handles file upload with validation and security
 * 
 * @package SIMBIM
 */

class FileUpload {
    
    /**
     * @var array Upload errors
     */
    private static $errors = [];
    
    /**
     * @var array Uploaded file info
     */
    private static $uploadedFile = [];
    
    /**
     * Upload a file with validation
     * 
     * @param array $file $_FILES array element
     * @param string $destination Destination folder path
     * @param array $options Upload options
     * @return array|false Returns file info array on success, false on failure
     */
    public static function upload($file, $destination, $options = []) {
        self::$errors = [];
        self::$uploadedFile = [];
        
        // Default options
        $defaults = [
            'max_size' => MAX_FILE_SIZE,
            'allowed_extensions' => ALLOWED_EXTENSIONS,
            'allowed_mimes' => ALLOWED_MIME_TYPES,
            'prefix' => '',
            'rename' => true,
            'create_dir' => true
        ];
        
        $options = array_merge($defaults, $options);
        
        // Basic validation
        if (!isset($file) || !is_array($file)) {
            self::$errors[] = 'File tidak valid';
            return false;
        }
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            self::$errors[] = self::getUploadErrorMessage($file['error']);
            return false;
        }
        
        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            self::$errors[] = 'File tidak ditemukan atau bukan file upload yang valid';
            return false;
        }
        
        // Get file info
        $originalName = $file['name'];
        $tmpName = $file['tmp_name'];
        $fileSize = $file['size'];
        $mimeType = $file['type'];
        
        // Get extension
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        
        // Verify MIME type using finfo (more secure)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $realMimeType = finfo_file($finfo, $tmpName);
        
        // Validate file size
        if ($fileSize > $options['max_size']) {
            $maxSizeMB = $options['max_size'] / 1024 / 1024;
            self::$errors[] = "Ukuran file melebihi batas maksimal {$maxSizeMB}MB";
            return false;
        }
        
        // Validate extension
        if (!in_array($extension, $options['allowed_extensions'])) {
            $allowed = implode(', ', $options['allowed_extensions']);
            self::$errors[] = "Ekstensi file tidak diizinkan. Hanya boleh: {$allowed}";
            return false;
        }
        
        // Validate MIME type
        if (!in_array($realMimeType, $options['allowed_mimes'])) {
            self::$errors[] = 'Tipe file tidak diizinkan';
            return false;
        }
        
        // Additional security for images - verify it's a real image
        if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {
            $imageInfo = @getimagesize($tmpName);
            if ($imageInfo === false) {
                self::$errors[] = 'File gambar tidak valid atau rusak';
                return false;
            }
        }
        
        // Additional security for PDF - check magic bytes
        if ($extension === 'pdf') {
            $handle = fopen($tmpName, 'rb');
            $header = fread($handle, 4);
            fclose($handle);
            
            if ($header !== '%PDF') {
                self::$errors[] = 'File PDF tidak valid';
                return false;
            }
        }
        
        // Create destination directory if needed
        if ($options['create_dir'] && !is_dir($destination)) {
            if (!mkdir($destination, 0755, true)) {
                self::$errors[] = 'Gagal membuat direktori upload';
                return false;
            }
        }
        
        // Generate new filename
        if ($options['rename']) {
            $newName = $options['prefix'] . self::generateFilename() . '.' . $extension;
        } else {
            // Sanitize original filename
            $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
            $newName = $options['prefix'] . $safeName . '_' . time() . '.' . $extension;
        }
        
        // Full destination path
        $destinationPath = rtrim($destination, '/\\') . DIRECTORY_SEPARATOR . $newName;
        
        // Move file
        if (!move_uploaded_file($tmpName, $destinationPath)) {
            self::$errors[] = 'Gagal menyimpan file. Periksa permission folder';
            return false;
        }
        
        // Build result
        self::$uploadedFile = [
            'original_name' => $originalName,
            'saved_name' => $newName,
            'extension' => $extension,
            'mime_type' => $realMimeType,
            'size' => $fileSize,
            'size_formatted' => self::formatFileSize($fileSize),
            'path' => $destinationPath,
            'relative_path' => 'logbooks/' . $newName
        ];
        
        return self::$uploadedFile;
    }
    
    /**
     * Delete a file
     * 
     * @param string $filePath Full path to file
     * @return bool
     */
    public static function delete($filePath) {
        if (file_exists($filePath) && is_file($filePath)) {
            return @unlink($filePath);
        }
        return false;
    }
    
    /**
     * Get upload errors
     * 
     * @return array
     */
    public static function getErrors() {
        return self::$errors;
    }
    
    /**
     * Get first error message
     * 
     * @return string|null
     */
    public static function getError() {
        return self::$errors[0] ?? null;
    }
    
    /**
     * Check if there are errors
     * 
     * @return bool
     */
    public static function hasErrors() {
        return !empty(self::$errors);
    }
    
    /**
     * Get uploaded file info
     * 
     * @return array
     */
    public static function getUploadedFile() {
        return self::$uploadedFile;
    }
    
    /**
     * Generate unique filename
     * 
     * @return string
     */
    private static function generateFilename() {
        return date('Ymd_His') . '_' . bin2hex(random_bytes(8));
    }
    
    /**
     * Format file size to human readable
     * 
     * @param int $bytes
     * @return string
     */
    public static function formatFileSize($bytes) {
        $units = ['B', 'KB', 'MB', 'GB'];
        $unitIndex = 0;
        
        while ($bytes >= 1024 && $unitIndex < count($units) - 1) {
            $bytes /= 1024;
            $unitIndex++;
        }
        
        return round($bytes, 2) . ' ' . $units[$unitIndex];
    }
    
    /**
     * Get file icon class based on extension
     * 
     * @param string $filename
     * @return string FontAwesome icon class
     */
    public static function getFileIcon($filename) {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        $icons = [
            'pdf' => 'fa-file-pdf-o text-danger',
            'doc' => 'fa-file-word-o text-primary',
            'docx' => 'fa-file-word-o text-primary',
            'xls' => 'fa-file-excel-o text-success',
            'xlsx' => 'fa-file-excel-o text-success',
            'ppt' => 'fa-file-powerpoint-o text-warning',
            'pptx' => 'fa-file-powerpoint-o text-warning',
            'jpg' => 'fa-file-image-o text-info',
            'jpeg' => 'fa-file-image-o text-info',
            'png' => 'fa-file-image-o text-info',
            'gif' => 'fa-file-image-o text-info',
            'zip' => 'fa-file-archive-o text-secondary',
            'rar' => 'fa-file-archive-o text-secondary',
            'txt' => 'fa-file-text-o text-muted'
        ];
        
        return $icons[$extension] ?? 'fa-file-o text-muted';
    }
    
    /**
     * Check if file is an image
     * 
     * @param string $filename
     * @return bool
     */
    public static function isImage($filename) {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
    }
    
    /**
     * Check if file is a PDF
     * 
     * @param string $filename
     * @return bool
     */
    public static function isPdf($filename) {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return $extension === 'pdf';
    }
    
    /**
     * Get upload error message
     * 
     * @param int $errorCode
     * @return string
     */
    private static function getUploadErrorMessage($errorCode) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'File terlalu besar (melebihi limit server)',
            UPLOAD_ERR_FORM_SIZE => 'File terlalu besar (melebihi limit form)',
            UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diupload',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary tidak ditemukan',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menyimpan file ke disk',
            UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh PHP extension'
        ];
        
        return $messages[$errorCode] ?? 'Error upload tidak diketahui';
    }
    
    /**
     * Validate file without uploading
     * 
     * @param array $file $_FILES array element
     * @param array $options Validation options
     * @return bool
     */
    public static function validate($file, $options = []) {
        self::$errors = [];
        
        $defaults = [
            'max_size' => MAX_FILE_SIZE,
            'allowed_extensions' => ALLOWED_EXTENSIONS,
            'allowed_mimes' => ALLOWED_MIME_TYPES
        ];
        
        $options = array_merge($defaults, $options);
        
        if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
            if (isset($file['error'])) {
                self::$errors[] = self::getUploadErrorMessage($file['error']);
            } else {
                self::$errors[] = 'File tidak valid';
            }
            return false;
        }
        
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if ($file['size'] > $options['max_size']) {
            $maxSizeMB = $options['max_size'] / 1024 / 1024;
            self::$errors[] = "Ukuran file melebihi batas maksimal {$maxSizeMB}MB";
            return false;
        }
        
        if (!in_array($extension, $options['allowed_extensions'])) {
            $allowed = implode(', ', $options['allowed_extensions']);
            self::$errors[] = "Ekstensi file tidak diizinkan. Hanya boleh: {$allowed}";
            return false;
        }
        
        return true;
    }
}
