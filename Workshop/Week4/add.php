<?php

require_once 'connect.php';

$errors = [];

$title = '';
$description = '';
$lengthWeeks = '';
$categoryId = '';

$categories = $pdo->query(
    "SELECT CategoryID, CategoryType, Level
     FROM Categories
     ORDER BY CategoryID ASC"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $lengthWeeks = $_POST['lengthWeeks'] ?? '';
    $categoryId = filter_var(
        $_POST['categoryId'] ?? '',
        FILTER_VALIDATE_INT
    );

    if ($title === '') {
        $errors[] = "Course title is required.";
    }

    if ($description === '') {
        $errors[] = "Course description is required.";
    }

    if (
        filter_var($lengthWeeks, FILTER_VALIDATE_INT) === false ||
        (int)$lengthWeeks < 1
    ) {
        $errors[] = "Please enter a valid duration.";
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

    // Validate uploaded image
    $imageName = '';

    if (
        !isset($_FILES['image']) ||
        $_FILES['image']['error'] !== UPLOAD_ERR_OK
    ) {
        $errors[] = "Please select an image.";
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

        if (!array_key_exists($mimeType, $allowedTypes)) {
            $errors[] = "Only JPG, PNG and WEBP images are allowed.";
        }

        if (empty($errors)) {

            $imageName = uniqid('course_', true) . '.' .
                $allowedTypes[$mimeType];
        }
    }

    // Save image and course
    if (empty($errors)) {

        $uploadDirectory = __DIR__ . '/uploads/';

        if (!is_dir($uploadDirectory)) {
            mkdir($uploadDirectory, 0755, true);
        }

        $imagePath = $uploadDirectory . $imageName;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $imagePath)) {

            try {

                $sql = "INSERT INTO Courses
                        (Title, Description, LengthWeeks, Image, CategoryID)
                        VALUES
                        (:title, :description, :lengthWeeks, :image, :categoryId)";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    'title' => $title,
                    'description' => $description,
                    'lengthWeeks' => (int)$lengthWeeks,
                    'image' => 'uploads/' . $imageName,
                    'categoryId' => $categoryId
                ]);

                header('Location: index.php');
                exit;

            } catch (PDOException $e) {

                if (file_exists($imagePath)) {
                    unlink($imagePath);
                }

                $errors[] = "Could not save the course.";
            }

        } else {
            $errors[] = "Image upload failed. Please try again.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Course - ARTELIER</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <main>

        <h1>Add a New Course</h1>

        <p>Enter the details below to add a course to ARTELIER.</p>

        <?php if (!empty($errors)): ?>
            <div>
                <?php foreach ($errors as $error): ?>
                    <p><?= htmlspecialchars($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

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

                <option value="">Select a category</option>

                <?php foreach ($categories as $category): ?>

                    <option
                        value="<?= (int)$category['CategoryID'] ?>"
                        <?= $categoryId === (int)$category['CategoryID'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($category['CategoryType']) ?>
                        (<?= htmlspecialchars($category['Level']) ?>)
                    </option>

                <?php endforeach; ?>

            </select>

            <br><br>

            <label for="image">Upload Course Image (JPG, PNG, WEBP - Max 2 MB)</label>

            <input
                type="file"
                id="image"
                name="image"
                accept=".jpg,.jpeg,.png,.webp"
                required
            >

            <br><br>

            <button type="submit">Add Course</button>

        </form>

        <p><a href="index.php">Back to ARTELIER</a></p>

    </main>

</body>
</html>
