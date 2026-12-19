<?php

require_once 'connect.php';

$errors = [];

$courseId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $courseId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

if (!$courseId || $courseId < 1) {
    die("Invalid course ID.");
}

// Get existing course
$stmt = $pdo->prepare("SELECT * FROM Courses WHERE CourseID = :id");
$stmt->execute(['id' => $courseId]);
$course = $stmt->fetch();

if (!$course) {
    die("Course not found.");
}

// Get categories
$categories = $pdo->query(
    "SELECT * FROM Categories ORDER BY CategoryID ASC"
)->fetchAll();

$title = $course['Title'];
$description = $course['Description'];
$lengthWeeks = $course['LengthWeeks'];
$categoryId = $course['CategoryID'];
$image = $course['Image'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $lengthWeeks = $_POST['lengthWeeks'] ?? '';
    $categoryId = filter_var($_POST['categoryId'] ?? '', FILTER_VALIDATE_INT);

    if ($title === '') {
        $errors[] = "Course title is required.";
    }

    if ($description === '') {
        $errors[] = "Description is required.";
    }

    if (
        filter_var($lengthWeeks, FILTER_VALIDATE_INT) === false ||
        (int)$lengthWeeks < 1
    ) {
        $errors[] = "Enter a valid duration.";
    }

    $validCategory = false;

    foreach ($categories as $category) {
        if ($categoryId === (int)$category['CategoryID']) {
            $validCategory = true;
            break;
        }
    }

    if (!$validCategory) {
        $errors[] = "Please select a valid category.";
    }

    $newImage = $image;
    $uploadedImagePath = null;

    // Check image upload
    if (
        isset($_FILES['image']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {

            $errors[] = "Image upload failed. Error code: " .
                $_FILES['image']['error'];

        } else {

            $file = $_FILES['image'];

            if ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = "Image must not exceed 2 MB.";
            }

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $fileInfo->file($file['tmp_name']);

            if (!isset($allowedTypes[$mimeType])) {
                $errors[] = "Only JPG, PNG and WEBP images are allowed.";
            }

            if (empty($errors)) {

                $newImageName = uniqid('course_', true) . '.' .
                    $allowedTypes[$mimeType];

                $uploadDirectory = __DIR__ . '/uploads/';

                if (!is_dir($uploadDirectory)) {
                    mkdir($uploadDirectory, 0755, true);
                }

                $uploadedImagePath = $uploadDirectory . $newImageName;

                if (!move_uploaded_file(
                    $file['tmp_name'],
                    $uploadedImagePath
                )) {

                    $errors[] = "Could not save the uploaded image.";
                    $uploadedImagePath = null;

                } else {

                    $newImage = 'uploads/' . $newImageName;

                }
            }
        }
    }

    // Update database
    if (empty($errors)) {

        try {

            $sql = "UPDATE Courses
                    SET Title = :title,
                        Description = :description,
                        LengthWeeks = :lengthWeeks,
                        Image = :image,
                        CategoryID = :categoryId
                    WHERE CourseID = :id";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'title' => $title,
                'description' => $description,
                'lengthWeeks' => (int)$lengthWeeks,
                'image' => $newImage,
                'categoryId' => $categoryId,
                'id' => $courseId
            ]);

            // Delete old uploaded image
            if ($uploadedImagePath !== null) {

                $oldImagePath = __DIR__ . '/' . $image;

                if (
                    strpos($image, 'uploads/') === 0 &&
                    is_file($oldImagePath) &&
                    realpath($oldImagePath) !== realpath($uploadedImagePath)
                ) {
                    unlink($oldImagePath);
                }
            }

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {

            if (
                $uploadedImagePath !== null &&
                is_file($uploadedImagePath)
            ) {
                unlink($uploadedImagePath);
            }

            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Course - ARTELIER</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <main>

        <h1>Edit Course</h1>

        <p>Update the course details below.</p>

        <?php if (!empty($errors)): ?>
            <div>
                <?php foreach ($errors as $error): ?>
                    <p><?= htmlspecialchars($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <input type="hidden" name="id" value="<?= (int)$courseId ?>">

            <label for="title">Course Title</label>
            <input
                type="text"
                id="title"
                name="title"
                value="<?= htmlspecialchars($title) ?>"
                required
            >

            <br><br>

            <label for="description">Description</label>
            <textarea
                id="description"
                name="description"
                required
            ><?= htmlspecialchars($description) ?></textarea>

            <br><br>

            <label for="lengthWeeks">Duration (weeks)</label>
            <input
                type="number"
                id="lengthWeeks"
                name="lengthWeeks"
                min="1"
                value="<?= htmlspecialchars((string)$lengthWeeks) ?>"
                required
            >

            <br><br>

            <label for="categoryId">Category</label>
            <select id="categoryId" name="categoryId" required>

                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= (int)$category['CategoryID'] ?>"
                        <?= $categoryId == $category['CategoryID'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($category['CategoryType']) ?>
                        (<?= htmlspecialchars($category['Level']) ?>)
                    </option>
                <?php endforeach; ?>

            </select>

            <br><br>

            <p>Current Image:</p>

            <?php if (!empty($image)): ?>
                <img
                    src="<?= htmlspecialchars($image) ?>"
                    alt="Current course image"
                    width="200"
                >
            <?php endif; ?>

            <br><br>

            <label for="image">Upload New Image (Optional - Max 2 MB)</label>
            <input
                type="file"
                id="image"
                name="image"
                accept=".jpg,.jpeg,.png,.webp"
            >

            <br><br>

            <button type="submit">Update Course</button>

        </form>

        <p><a href="index.php">Back to ARTELIER</a></p>

    </main>

</body>
</html>
