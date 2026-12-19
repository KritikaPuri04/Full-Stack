<?php

require_once 'connect.php';

$courseId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Accept ID from confirmation form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $courseId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

if (!$courseId || $courseId < 1) {
    die("Invalid course ID.");
}

// Find the course
$stmt = $pdo->prepare(
    "SELECT * FROM Courses WHERE CourseID = :id"
);
$stmt->execute(['id' => $courseId]);

$course = $stmt->fetch();

if (!$course) {
    die("Course not found.");
}

// Delete after confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        $stmt = $pdo->prepare(
            "DELETE FROM Courses WHERE CourseID = :id"
        );

        $stmt->execute(['id' => $courseId]);

        // Delete uploaded image if it exists
        $image = $course['Image'];

        if (
            !empty($image) &&
            strpos($image, 'uploads/') === 0
        ) {
            $imagePath = __DIR__ . '/' . $image;

            if (is_file($imagePath)) {
                unlink($imagePath);
            }
        }

        header('Location: index.php');
        exit;

    } catch (PDOException $e) {
        die("Could not delete course: " . $e->getMessage());
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Course - ARTELIER</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <main>

        <h1>Delete Course</h1>

        <p>Are you sure you want to delete this course?</p>

        <h2><?= htmlspecialchars($course['Title']) ?></h2>

        <p>This action cannot be undone.</p>

        <form method="POST">

            <input
                type="hidden"
                name="id"
                value="<?= (int)$courseId ?>"
            >

            <button type="submit">Yes, Delete Course</button>

        </form>

        <p><a href="index.php">Cancel and Go Back</a></p>

    </main>

</body>
</html>
