<?php

// Upload a new course image
function uploadCourseImage($file)
{
    if (
        !isset($file) ||
        $file['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Image upload failed.");
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        throw new Exception("Image must be smaller than 2 MB.");
    }

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($fileInfo, $file['tmp_name']);

    if (!isset($allowedTypes[$mimeType])) {
        throw new Exception("Only JPG, PNG and WEBP images are allowed.");
    }

    if (!is_dir('uploads')) {
        mkdir('uploads', 0755, true);
    }

    $fileName = uniqid('course_', true) . '.' . $allowedTypes[$mimeType];
    $destination = 'uploads/' . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception("Could not save the uploaded image.");
    }

    return $destination;
}


// Save a course image when editing
function saveCourseImage($file, &$errors, $required = false)
{
    if (
        !isset($file) ||
        $file['error'] === UPLOAD_ERR_NO_FILE
    ) {
        if ($required) {
            $errors[] = "Please select a course image.";
        }

        return null;
    }

    try {
        return uploadCourseImage($file);
    } catch (Exception $e) {
        $errors[] = $e->getMessage();
        return null;
    }
}


// Remove an uploaded course image
function removeUploadedCourseImage($image)
{
    if (
        !empty($image) &&
        strpos($image, 'uploads/') === 0 &&
        file_exists($image)
    ) {
        unlink($image);
    }
}

?>
