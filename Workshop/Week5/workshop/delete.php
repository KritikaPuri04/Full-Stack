<?php
require_once 'auth_check.php';
require_once 'connect.php';
require_once 'course_helpers.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: index.php#explore");
    exit;
}

$stmt = $pdo->prepare(
    "SELECT CourseID, Title, Image FROM Courses WHERE CourseID = ?"
);

$stmt->execute([$id]);
$course = $stmt->fetch();

if (!$course) {
    header("Location: index.php#explore");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $stmt = $pdo->prepare(
        "DELETE FROM Courses WHERE CourseID = ?"
    );

    $stmt->execute([$id]);

    removeUploadedCourseImage($course['Image']);

    header("Location: index.php#explore");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Delete Course | ARTELIER</title>

    <link rel="stylesheet" href="style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=DM+Sans:wght@400;500;600;700;800&family=Permanent+Marker&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body>

<?php require __DIR__ . '/includes/page-header.php'; ?>

<main class="management-page">

    <section class="management-heading">

        <p class="eyebrow">THE CREATIVE TOOLKIT / REMOVE ENTRY</p>

        <h1>DELETE A<br><span>COURSE?</span></h1>

        <p>This action cannot be undone.</p>

    </section>

    <section class="management-card delete-card">

        <div class="management-card-top">
            <span>CONFIRM DELETION</span>
            <span>DELETE / <?php echo (int)$id; ?></span>
        </div>

        <p>
            Are you sure you want to delete
            <strong><?php echo htmlspecialchars($course['Title']); ?></strong>?
        </p>

        <div class="management-form-actions">

            <form method="POST">

                <button type="submit" class="delete-confirm-button">
                    YES, DELETE COURSE
                </button>

            </form>

            <a href="index.php#explore" class="text-link">
                NO, GO BACK
            </a>

        </div>

    </section>

</main>

<?php require __DIR__ . '/includes/page-footer.php'; ?>

</body>
</html>