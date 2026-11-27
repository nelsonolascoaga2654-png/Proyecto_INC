<?php
/**
 * Configuración del sistema de archivos para el módulo de psicología
 */

// Configuración de límites de subida
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('MAX_FILES_PER_UPLOAD', 5); // Máximo 5 archivos por vez

// Tipos de archivo permitidos
 $allowed_file_types = [
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'txt' => 'text/plain',
    'xls' => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
];

/**
 * Función para validar un archivo subido
 * @param array $file Archivo subido desde $_FILES
 * @return array Resultado de la validación
 */
function validateUploadedFile($file) {
    global $allowed_file_types;
    
    $result = [
        'success' => false,
        'message' => '',
        'file_name' => '',
        'file_size' => 0,
        'file_type' => ''
    ];
    
    // Verificar si hay error de subida
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $result['message'] = 'Error al subir el archivo: ' . getUploadErrorMessage($file['error']);
        return $result;
    }
    
    // Verificar tamaño del archivo
    if ($file['size'] > MAX_FILE_SIZE) {
        $result['message'] = 'El archivo excede el tamaño máximo permitido de ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB';
        return $result;
    }
    
    // Verificar tipo de archivo
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!isset($allowed_file_types[$file_extension])) {
        $result['message'] = 'Tipo de archivo no permitido. Solo se permiten: ' . implode(', ', array_keys($allowed_file_types));
        return $result;
    }
    
    // Verificar tipo MIME
    if (isset($allowed_file_types[$file_extension]) && $allowed_file_types[$file_extension] !== $file['type']) {
        $result['message'] = 'El tipo MIME del archivo no coincide con la extensión';
        return $result;
    }
    
    $result['success'] = true;
    $result['file_name'] = $file['name'];
    $result['file_size'] = $file['size'];
    $result['file_type'] = $file['type'];
    
    return $result;
}

/**
 * Función para obtener mensaje de error de subida
 * @param int $error_code Código de error de PHP
 * @return string Mensaje de error
 */
function getUploadErrorMessage($error_code) {
    switch ($error_code) {
        case UPLOAD_ERR_INI_SIZE:
            return 'El archivo subido excede la directiva upload_max_filesize en php.ini';
        case UPLOAD_ERR_FORM_SIZE:
            return 'El archivo subido excede la directiva MAX_FILE_SIZE que fue especificada en el formulario HTML';
        case UPLOAD_ERR_PARTIAL:
            return 'El archivo fue solo parcialmente subido';
        case UPLOAD_ERR_NO_FILE:
            return 'Ningún archivo fue subido';
        case UPLOAD_ERR_NO_TMP_DIR:
            return 'Falta la carpeta temporal';
        case UPLOAD_ERR_CANT_WRITE:
            return 'Error al escribir el archivo en el disco';
        case UPLOAD_ERR_EXTENSION:
            return 'Subida de archivo detenida por extensión';
        default:
            return 'Error de subida desconocido';
    }
}

/**
 * Función para crear directorios si no existen
 * @param string $dir_path Ruta del directorio
 * @return bool True si el directorio existe o fue creado exitosamente
 */
function ensureDirectoryExists($dir_path) {
    if (!file_exists($dir_path)) {
        return mkdir($dir_path, 0755, true);
    }
    return true;
}

/**
 * Función para generar un nombre de archivo único
 * @param string $original_name Nombre original del archivo
 * @param string $upload_dir Directorio de subida
 * @return string Nombre de archivo único
 */
function generateUniqueFileName($original_name, $upload_dir) {
    $file_extension = pathinfo($original_name, PATHINFO_EXTENSION);
    $file_base_name = pathinfo($original_name, PATHINFO_FILENAME);
    
    // Generar un nombre único basado en timestamp y nombre original
    $unique_name = time() . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $file_base_name) . '.' . $file_extension;
    
    // Asegurar que el nombre sea único
    $counter = 1;
    while (file_exists($upload_dir . '/' . $unique_name)) {
        $unique_name = time() . '_' . $counter . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $file_base_name) . '.' . $file_extension;
        $counter++;
    }
    
    return $unique_name;
}
?>