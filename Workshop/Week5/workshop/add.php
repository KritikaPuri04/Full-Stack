<?php

require_once 'auth_check.php';
require_once 'connect.php';
require_once 'course_helpers.php';

$message = '';
$errors = [];

$categories = $pdo->query(
    "SELECT CategoryID, CategoryType, Level
     FROM Categories
     ORDER BY CategoryID"
)->fetchAll();


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $length = filter_var(
        $_POST['length'] ?? '',
        FILTER_VALIDATE_INT
    );
    $categoryID = filter_var(
        $_POST['category'] ?? '',
        FILTER_VALIDATE_INT
    );

    if ($title === '') {
        $errors[] = "Please enter a course title.";
    }

    if ($description === '') {
        $errors[] = "Please enter a description.";
    }

    if ($length === false || $length < 1) {
        $errors[] = "Please enter a valid course duration.";
    }

    if ($categoryID === false || $categoryID < 1) {
        $errors[] = "Please select a category.";
    }

    if (empty($errors)) {

        try {

            $image = uploadCourseImage($_FILES['image'] ?? null);

            $stmt = $pdo->prepare(
                "INSERT INTO Courses
                (Title, Description, LengthWeeks, Image, CategoryID)
                VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $title,
                $description,
                $length,
                $image,
                $categoryID
            ]);

            header("Location: index.php?added=1");
            exit;

        } catch (Exception $e) {

            $errors[] = $e->getMessage();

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

    <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=DM+Sans:wght@400;500;600;700;800&family=Permanent+Marker&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

</head>

<body>

<?php include 'includes/page-header.php'; ?>

<main class="management-page">

    <p class="eyebrow">THE CREATIVE TOOLKIT / NEW ENTRY</p>

    <h1>ADD A NEW<br>COURSE.</h1>

    <p class="management-intro">
        Add something new to the creative studio.
    </p>

    <?php if (!empty($errors)): ?>

        <div class="form-errors">

            <?php foreach ($errors as $error): ?>

                <p><?php echo htmlspecialchars($error); ?></p>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="management-form">

        <label for="title">Course Title</label>

        <input
            type="text"
            id="title"
            name="title"
            value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>"
            required
        >

        <label for="description">Description</label>

        <textarea
            id="description"
            name="description"
            required
        ><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>

        <label for="length">Duration (weeks)</label>

        <input
            type="number"
            id="length"
            name="length"
            min="1"
            value="<?php echo htmlspecialchars($_POST['length'] ?? ''); ?>"
            required
        >

        <label for="category">Category</label>

        <select id="category" name="category" required>

            <option value="">Choose a category</option>

            <?php foreach ($categories as $category): ?>

                <option
                    value="<?php echo (int)$category['CategoryID']; ?>"
                    <?php echo (($_POST['category'] ?? '') == $category['CategoryID']) ? 'selected' : ''; ?>
                >

                    <?php
                    echo htmlspecialchars(
                        $category['CategoryType'] . ' - ' . $category['Level']
                    );
                    ?>

                </option>

            <?php endforeach; ?>

        </select>

        <label for="image">Course Image (JPG, PNG or WEBP, max 2 MB)</label>

        <input
            type="file"
            id="image"
            name="image"
            accept="image/jpeg,image/png,image/webp"
        >

        <div class="management-actions">

            <button type="submit" class="dark-button">
                ADD COURSE ↗
            </button>

            <a href="index.php#explore" class="cancel-button">
                CANCEL
            </a>

        </div>

    </form>

</main>

<?php include 'includes/page-footer.php'; ?>

</body>
</html>