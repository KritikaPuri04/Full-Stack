<?php
require_once 'auth_check.php';
require_once 'connect.php';
require_once 'course_helpers.php';

$errors = [];

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: index.php#explore");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM Courses WHERE CourseID = ?");
$stmt->execute([$id]);
$course = $stmt->fetch();

if (!$course) {
    header("Location: index.php#explore");
    exit;
}

$title = $course['Title'];
$description = $course['Description'];
$lengthWeeks = $course['LengthWeeks'];
$categoryId = $course['CategoryID'];

$categoryOptions = $pdo->query(
    "SELECT CategoryID, CategoryType, Level FROM Categories ORDER BY CategoryID ASC"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $lengthWeeks = $_POST['lengthWeeks'] ?? '';
    $categoryId = filter_var($_POST['categoryId'] ?? '', FILTER_VALIDATE_INT);

    if ($title === '') {
        $errors[] = "Please enter a course title.";
    }

    if ($description === '') {
        $errors[] = "Please enter a course description.";
    }

    if (filter_var($lengthWeeks, FILTER_VALIDATE_INT) === false || (int)$lengthWeeks < 1) {
        $errors[] = "Duration must be at least 1 week.";
    }

    $validCategory = false;

    foreach ($categoryOptions as $category) {
        if ((int)$category['CategoryID'] === (int)$categoryId) {
            $validCategory = true;
            break;
        }
    }

    if (!$validCategory) {
        $errors[] = "Please select a valid category.";
    }

    $newImage = null;

    if (empty($errors)) {
        $newImage = saveCourseImage($_FILES['image'] ?? null, $errors, false);
    }

    if (empty($errors)) {

        $imagePath = $newImage ?: $course['Image'];

        try {
            $stmt = $pdo->prepare(
                "UPDATE Courses
                SET Title = ?, Description = ?, LengthWeeks = ?, Image = ?, CategoryID = ?
                WHERE CourseID = ?"
            );

            $stmt->execute([
                $title,
                $description,
                $lengthWeeks,
                $imagePath,
                $categoryId,
                $id
            ]);

            if ($newImage) {
                removeUploadedCourseImage($course['Image']);
            }

            header("Location: index.php#explore");
            exit;

        } catch (PDOException $e) {

            if ($newImage) {
                removeUploadedCourseImage($newImage);
            }

            $errors[] = "Could not update the course. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Course | ARTELIER</title>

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
        <p class="eyebrow">THE CREATIVE TOOLKIT / UPDATE ENTRY</p>

        <h1>EDIT YOUR<br><span>COURSE.</span></h1>

        <p>Make changes to this course in your ARTELIER studio.</p>
    </section>

    <section class="management-card">

        <div class="management-card-top">
            <span>COURSE DETAILS</span>
            <span>EDIT / <?php echo (int)$id; ?></span>
        </div>

        <?php if ($errors): ?>
            <div class="form-errors" role="alert">

                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>

            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="management-form">

            <div class="form-field">
                <label for="title">Course title</label>

                <input
                    type="text"
                    id="title"
                    name="title"
                    value="<?php echo htmlspecialchars($title); ?>"
                    required
                >
            </div>

            <div class="form-field">
                <label for="description">Description</label>

                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    required
                ><?php echo htmlspecialchars($description); ?></textarea>
            </div>

            <div class="form-two-columns">

                <div class="form-field">
                    <label for="lengthWeeks">Duration (weeks)</label>

                    <input
                        type="number"
                        id="lengthWeeks"
                        name="lengthWeeks"
                        min="1"
                        value="<?php echo htmlspecialchars((string)$lengthWeeks); ?>"
                        required
                    >
                </div>

                <div class="form-field">
                    <label for="categoryId">Category</label>

                    <select id="categoryId" name="categoryId" required>

                        <option value="">Choose a category</option>

                        <?php foreach ($categoryOptions as $category): ?>

                            <option
                                value="<?php echo (int)$category['CategoryID']; ?>"
                                <?php echo ((string)$categoryId === (string)$category['CategoryID']) ? 'selected' : ''; ?>
                            >
                                <?php echo htmlspecialchars($category['CategoryType'] . ' — ' . $category['Level']); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

            </div>

            <div class="current-course-image">
                <p>CURRENT IMAGE</p>

                <img
                    src="<?php echo htmlspecialchars($course['Image']); ?>"
                    alt="Current course image"
                >
            </div>

            <div class="form-field">
                <label for="image">
                    Replace image
                    <span>Optional · JPG, PNG or WEBP · max 2 MB</span>
                </label>

                <input
                    type="file"
                    id="image"
                    name="image"
                    accept="image/jpeg,image/png,image/webp"
                >
            </div>

            <div class="management-form-actions">

                <button type="submit" class="dark-button">
                    SAVE CHANGES
                    <i class="fa-solid fa-arrow-right"></i>
                </button>

                <a href="index.php#explore" class="text-link">
                    CANCEL
                </a>

            </div>

        </form>

    </section>

</main>

<?php require __DIR__ . '/includes/page-footer.php'; ?>

</body>
</html>