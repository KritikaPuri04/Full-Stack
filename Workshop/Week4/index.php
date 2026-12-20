<?php

require_once 'connect.php';
require_once 'functions.php';

$errors = [];
$success = '';

$title = '';
$description = '';
$lengthWeeks = '';
$categoryId = '';


// Get categories
$categoryQuery = $pdo->query(
    "SELECT CategoryID, CategoryType, Level FROM Categories ORDER BY CategoryID ASC"
);

$categoryOptions = $categoryQuery->fetchAll();


// Handle ADD, EDIT and DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // DELETE COURSE
    if ($action === 'delete') {

        $courseId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if (!$courseId || $courseId < 1) {
            $errors[] = "Invalid course ID.";
        } else {

            $stmt = $pdo->prepare(
                "SELECT Image FROM Courses WHERE CourseID = ?"
            );
            $stmt->execute([$courseId]);
            $course = $stmt->fetch();

            if (!$course) {
                $errors[] = "Course not found.";
            } else {

                $stmt = $pdo->prepare(
                    "DELETE FROM Courses WHERE CourseID = ?"
                );

                $stmt->execute([$courseId]);

                // Delete uploaded image, but keep original website images
                if (
                    !empty($course['Image']) &&
                    strpos($course['Image'], 'uploads/') === 0 &&
                    file_exists($course['Image'])
                ) {
                    unlink($course['Image']);
                }

                header("Location: index.php#explore");
                exit;
            }
        }
    }


    // ADD OR UPDATE COURSE
    if ($action === 'add' || $action === 'update') {

        $courseId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $lengthWeeks = $_POST['lengthWeeks'] ?? '';
        $categoryId = filter_var(
            $_POST['categoryId'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($title === '') {
            $errors[] = "Please enter a course title.";
        }

        if ($description === '') {
            $errors[] = "Please enter a course description.";
        }

        if (
            filter_var($lengthWeeks, FILTER_VALIDATE_INT) === false ||
            (int)$lengthWeeks < 1
        ) {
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


        // Check whether an image was uploaded
        $uploadedImage = null;

        if (
            isset($_FILES['image']) &&
            $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                $errors[] = "There was a problem uploading the image.";
            } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
                $errors[] = "Image must be smaller than 2MB.";
            } else {

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($_FILES['image']['tmp_name']);

                $allowedTypes = [
                    'image/jpeg' => '.jpg',
                    'image/png' => '.png',
                    'image/webp' => '.webp'
                ];

                if (!array_key_exists($mimeType, $allowedTypes)) {
                    $errors[] = "Only JPG, PNG and WEBP images are allowed.";
                } else {

                    $uploadDirectory = 'uploads/';

                    if (!is_dir($uploadDirectory)) {
                        mkdir($uploadDirectory, 0755, true);
                    }

                    $fileName = uniqid('course_', true) . $allowedTypes[$mimeType];

                    $uploadedImage = $uploadDirectory . $fileName;
                }
            }
        }


        // UPDATE COURSE
        if ($action === 'update') {

            if (!$courseId || $courseId < 1) {
                $errors[] = "Invalid course ID.";
            }

            $stmt = $pdo->prepare(
                "SELECT Image FROM Courses WHERE CourseID = ?"
            );
            $stmt->execute([$courseId]);
            $existingCourse = $stmt->fetch();

            if (!$existingCourse) {
                $errors[] = "Course not found.";
            }

            if (empty($errors)) {

                $oldImage = $existingCourse['Image'];
                $image = $oldImage;

                if ($uploadedImage !== null) {

                    if (
                        move_uploaded_file(
                            $_FILES['image']['tmp_name'],
                            $uploadedImage
                        )
                    ) {
                        $image = $uploadedImage;
                    } else {
                        $errors[] = "Could not save the uploaded image.";
                    }
                }

                if (empty($errors)) {

                    try {

                        $stmt = $pdo->prepare(
                            "UPDATE Courses
                             SET Title = ?,
                                 Description = ?,
                                 LengthWeeks = ?,
                                 Image = ?,
                                 CategoryID = ?
                             WHERE CourseID = ?"
                        );

                        $stmt->execute([
                            $title,
                            $description,
                            $lengthWeeks,
                            $image,
                            $categoryId,
                            $courseId
                        ]);

                        // Remove old uploaded image if a new one was saved
                        if (
                            $image !== $oldImage &&
                            strpos($oldImage, 'uploads/') === 0 &&
                            file_exists($oldImage)
                        ) {
                            unlink($oldImage);
                        }

                        header("Location: index.php#explore");
                        exit;

                    } catch (PDOException $e) {

                        if (
                            $uploadedImage !== null &&
                            file_exists($uploadedImage)
                        ) {
                            unlink($uploadedImage);
                        }

                        $errors[] = "Could not update the course.";
                    }
                }
            }
        }


        // ADD COURSE
        if ($action === 'add' && empty($errors)) {

            if ($uploadedImage === null) {
                $errors[] = "Please upload a course image.";
            } elseif (
                !move_uploaded_file(
                    $_FILES['image']['tmp_name'],
                    $uploadedImage
                )
            ) {
                $errors[] = "Could not save the uploaded image.";
            } else {

                try {

                    $stmt = $pdo->prepare(
                        "INSERT INTO Courses
                         (Title, Description, LengthWeeks, Image, CategoryID)
                         VALUES (?, ?, ?, ?, ?)"
                    );

                    $stmt->execute([
                        $title,
                        $description,
                        $lengthWeeks,
                        $uploadedImage,
                        $categoryId
                    ]);

                    header("Location: index.php#explore");
                    exit;

                } catch (PDOException $e) {

                    if (file_exists($uploadedImage)) {
                        unlink($uploadedImage);
                    }

                    $errors[] = "Could not add the course.";
                }
            }
        }
    }
}


// Get course being edited
$editCourse = null;

if (isset($_GET['edit'])) {

    $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);

    if ($editId && $editId > 0) {

        $stmt = $pdo->prepare(
            "SELECT * FROM Courses WHERE CourseID = ?"
        );

        $stmt->execute([$editId]);
        $editCourse = $stmt->fetch();

        if ($editCourse) {
            $title = $editCourse['Title'];
            $description = $editCourse['Description'];
            $lengthWeeks = $editCourse['LengthWeeks'];
            $categoryId = $editCourse['CategoryID'];
        }
    }
}


// Get courses and category details
$sql = "SELECT
            Courses.CourseID,
            Courses.Title,
            Courses.Description,
            Courses.LengthWeeks,
            Courses.Image,
            Courses.CategoryID,
            Categories.CategoryType,
            Categories.Level
        FROM Courses
        INNER JOIN Categories
            ON Courses.CategoryID = Categories.CategoryID
        ORDER BY Courses.CourseID ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$databaseCourses = $stmt->fetchAll();


// Keep existing ARTELIER card design
$cardDetails = [
    1 => [
        "cardClass" => "materials-card",
        "link" => "#lessons",
        "linkText" => "EXPLORE MATERIALS ↗"
    ],
    2 => [
        "cardClass" => "colour-card",
        "link" => "#experiments",
        "linkText" => "DISCOVER COLOUR ↗"
    ],
    3 => [
        "cardClass" => "research-card",
        "link" => "#gallery",
        "linkText" => "VIEW IDEAS ↗"
    ]
];


// Convert database rows into the structure used by the website
$featuredCourses = [];

foreach ($databaseCourses as $course) {

    $details = $cardDetails[$course["CategoryID"]] ?? [
        "cardClass" => "",
        "link" => "#lessons",
        "linkText" => "EXPLORE COURSE ↗"
    ];

    $featuredCourses[] = [
        "id" => $course["CourseID"],
        "title" => $course["Title"],
        "description" => $course["Description"],
        "image" => $course["Image"],
        "alt" => $course["Title"],
        "category" => [
            "Type" => $course["CategoryType"],
            "Level" => $course["Level"],
            "Length" => $course["LengthWeeks"] . " weeks"
        ],
        "cardClass" => $details["cardClass"],
        "cardTitle" => $course["Title"],
        "link" => $details["link"],
        "linkText" => $details["linkText"]
    ];
}


// Existing PHP functions
$beginnerCourses = getCoursesByLevel($featuredCourses, "Beginner");
$courseSummaries = getCourseSummaries($featuredCourses);
$totalWeeks = getTotalWeeks($featuredCourses);


// Search and category filter
$searchTerm = trim($_GET['search'] ?? '');
$selectedCategory = trim($_GET['category'] ?? '');


// Get available categories
$categories = [];

foreach ($featuredCourses as $course) {
    $categories[] = $course['category']['Type'];
}

$categories = array_unique($categories);


// Filter courses
$displayCourses = array_filter(
    $featuredCourses,
    function ($course) use ($searchTerm, $selectedCategory) {

        $matchesSearch = (
            $searchTerm === '' ||
            stripos($course['title'], $searchTerm) !== false ||
            stripos($course['description'], $searchTerm) !== false ||
            stripos($course['category']['Type'], $searchTerm) !== false ||
            stripos($course['category']['Level'], $searchTerm) !== false
        );

        $matchesCategory = (
            $selectedCategory === '' ||
            $course['category']['Type'] === $selectedCategory
        );

        return $matchesSearch && $matchesCategory;
    }
);


// Pagination
$totalCourses = count($displayCourses);

// Display 3 courses on each page
$coursesPerPage = 3;

$totalPages = max(1, (int)ceil($totalCourses / $coursesPerPage));

$currentPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if ($currentPage === false || $currentPage === null || $currentPage < 1) {
    $currentPage = 1;
}

if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}

$offset = ($currentPage - 1) * $coursesPerPage;

$displayCourses = array_slice(
    $displayCourses,
    $offset,
    $coursesPerPage,
    true
);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>ARTELIER — A Space for Art Students</title>

    <link rel="stylesheet" href="style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=DM+Sans:wght@400;500;600;700;800&family=Permanent+Marker&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body>

<header class="header">

    <a href="#home" class="logo">ARTELIER<span>®</span></a>

    <nav>
        <a href="#explore">Explore</a>
        <a href="#lessons">Lessons</a>
        <a href="#practice">Practice</a>
        <a href="#resources">Resources</a>
    </nav>

    <a href="#practice" class="header-button">START CREATING ↗</a>

</header>


<main>

    <!-- HERO -->
    <section class="hero" id="home">

        <div class="hero-left">

            <p class="eyebrow">
                A CREATIVE SPACE FOR CURIOUS MINDS — VOL. 01
            </p>

            <h1>
                MAKE<br>
                SOMETHING<br>
                <span>MATTERS.</span>
            </h1>

            <p class="hero-description">
                A place for art students to explore techniques,
                collect inspiration and develop their own creative style.
                Start with an idea. See where it takes you.
            </p>

            <a href="#explore" class="dark-button">
                EXPLORE THE STUDIO
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </div>

        <div class="hero-right">

            <div class="hero-note">
                ART IS A PROCESS, NOT A FINISH LINE.
            </div>

            <img src="home.jpg" alt="Creative artwork and inspiration">

            <div class="hero-sticker">
                KEEP<br>MAKING!
            </div>

            <p class="image-caption">
                FIG. 01 — COLLECT IDEAS. EXPERIMENT. REPEAT.
            </p>

        </div>

    </section>


    <!-- TICKER -->
    <div class="ticker">
        <span>DRAW</span>
        <span>✳</span>
        <span>OBSERVE</span>
        <span>✳</span>
        <span>EXPERIMENT</span>
        <span>✳</span>
        <span>CREATE</span>
        <span>✳</span>
        <span>REPEAT</span>
    </div>


    <!-- EXPLORE -->
    <section class="section" id="explore">

        <div class="section-heading">

            <div>
                <p class="eyebrow">01 / THE CREATIVE TOOLKIT</p>
                <h2>EXPLORE THE<br>STUDIO.</h2>
            </div>

            <p class="section-intro">
                Every artist starts somewhere. Find the materials,
                ideas and techniques that help you get started.
            </p>

        </div>


        <!-- ADD OR EDIT COURSE FORM -->
        <div style="margin-bottom: 35px; padding: 25px; border: 1px solid #222;">

            <h3>
                <?php echo $editCourse ? 'EDIT COURSE' : 'ADD A NEW COURSE'; ?>
            </h3>

            <?php if (!empty($errors)): ?>

                <div style="color: #b00020; margin-bottom: 15px;">

                    <?php foreach ($errors as $error): ?>

                        <p><?php echo htmlspecialchars($error); ?></p>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>


            <form
                method="POST"
                action="index.php<?php echo $editCourse ? '?edit=' . (int)$editCourse['CourseID'] : ''; ?>#explore"
                enctype="multipart/form-data"
            >

                <input
                    type="hidden"
                    name="action"
                    value="<?php echo $editCourse ? 'update' : 'add'; ?>"
                >

                <?php if ($editCourse): ?>

                    <input
                        type="hidden"
                        name="id"
                        value="<?php echo (int)$editCourse['CourseID']; ?>"
                    >

                <?php endif; ?>


                <div style="margin-bottom: 15px;">

                    <label for="title">Course Title</label><br>

                    <input
                        type="text"
                        id="title"
                        name="title"
                        value="<?php echo htmlspecialchars($title); ?>"
                        required
                        style="padding: 12px; width: 100%; margin-top: 5px;"
                    >

                </div>


                <div style="margin-bottom: 15px;">

                    <label for="description">Description</label><br>

                    <textarea
                        id="description"
                        name="description"
                        required
                        style="padding: 12px; width: 100%; margin-top: 5px; min-height: 90px;"
                    ><?php echo htmlspecialchars($description); ?></textarea>

                </div>


                <div style="margin-bottom: 15px;">

                    <label for="lengthWeeks">Duration (Weeks)</label><br>

                    <input
                        type="number"
                        id="lengthWeeks"
                        name="lengthWeeks"
                        min="1"
                        value="<?php echo htmlspecialchars((string)$lengthWeeks); ?>"
                        required
                        style="padding: 12px; width: 100%; margin-top: 5px;"
                    >

                </div>


                <div style="margin-bottom: 15px;">

                    <label for="categoryId">Category</label><br>

                    <select
                        id="categoryId"
                        name="categoryId"
                        required
                        style="padding: 12px; width: 100%; margin-top: 5px;"
                    >

                        <option value="">Select a category</option>

                        <?php foreach ($categoryOptions as $category): ?>

                            <option
                                value="<?php echo (int)$category['CategoryID']; ?>"
                                <?php echo ((string)$categoryId === (string)$category['CategoryID']) ? 'selected' : ''; ?>
                            >
                                <?php
                                echo htmlspecialchars(
                                    $category['CategoryType'] . ' - ' . $category['Level']
                                );
                                ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div style="margin-bottom: 15px;">

                    <label for="image">
                        Course Image
                        <?php echo $editCourse ? '(Optional - choose only if replacing the image)' : ''; ?>
                    </label><br>

                    <input
                        type="file"
                        id="image"
                        name="image"
                        accept=".jpg,.jpeg,.png,.webp"
                        <?php echo $editCourse ? '' : 'required'; ?>
                        style="margin-top: 8px;"
                    >

                    <?php if ($editCourse): ?>

                        <p style="margin-top: 10px;">Current image:</p>

                        <img
                            src="<?php echo htmlspecialchars($editCourse['Image']); ?>"
                            alt="Current course image"
                            style="width: 120px; margin-top: 5px;"
                        >

                    <?php endif; ?>

                </div>


                <button
                    type="submit"
                    style="padding: 12px 22px; cursor: pointer;"
                >
                    <?php echo $editCourse ? 'UPDATE COURSE' : 'ADD COURSE'; ?>
                </button>


                <?php if ($editCourse): ?>

                    <a
                        href="index.php#explore"
                        style="padding: 12px; display: inline-block;"
                    >
                        CANCEL
                    </a>

                <?php endif; ?>

            </form>

        </div>


        <!-- COURSE SEARCH AND CATEGORY FILTER -->
        <form
            method="GET"
            action="index.php#explore"
            style="margin-bottom: 25px; display: flex; gap: 10px; flex-wrap: wrap;"
        >

            <input
                type="text"
                name="search"
                placeholder="Search courses..."
                value="<?php echo htmlspecialchars($searchTerm); ?>"
                style="padding: 12px; flex: 1; min-width: 200px;"
            >

            <select
                name="category"
                style="padding: 12px; min-width: 180px;"
            >

                <option value="">All Categories</option>

                <?php foreach ($categories as $category): ?>

                    <option
                        value="<?php echo htmlspecialchars($category); ?>"
                        <?php echo ($selectedCategory === $category) ? 'selected' : ''; ?>
                    >
                        <?php echo htmlspecialchars($category); ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" style="padding: 12px 22px; cursor: pointer;">
                SEARCH
            </button>

            <a href="index.php#explore" style="padding: 12px;">
                CLEAR
            </a>

        </form>


        <!-- COURSE CARDS -->
        <div class="explore-grid">

            <?php foreach (array_values($displayCourses) as $cardNumber => $course): ?>

                <article class="explore-card <?php echo htmlspecialchars($course['cardClass']); ?>">

                    <img
                        src="<?php echo htmlspecialchars($course['image']); ?>"
                        alt="<?php echo htmlspecialchars($course['alt']); ?>"
                    >

                    <div class="card-number">
                        <?php echo str_pad($offset + $cardNumber + 1, 2, "0", STR_PAD_LEFT); ?>
                    </div>

                    <div class="card-content">

                        <p>
                            <?php echo htmlspecialchars($course['category']['Type']); ?>
                        </p>

                        <h3>
                            <?php echo htmlspecialchars($course['cardTitle']); ?>
                        </h3>

                        <a href="<?php echo htmlspecialchars($course['link']); ?>">
                            <?php echo htmlspecialchars($course['linkText']); ?>
                        </a>


                        <!-- EDIT AND DELETE BUTTONS -->
                        <div style="margin-top: 15px; display: flex; gap: 10px; flex-wrap: wrap;">

                            <a
                                href="index.php?edit=<?php echo (int)$course['id']; ?>#explore"
                                style="padding: 9px 14px; background: #222; color: white; text-decoration: none;"
                            >
                                EDIT
                            </a>


                            <form
                                method="POST"
                                action="index.php#explore"
                                onsubmit="return confirm('Are you sure you want to delete this course?');"
                            >

                                <input type="hidden" name="action" value="delete">

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?php echo (int)$course['id']; ?>"
                                >

                                <button
                                    type="submit"
                                    style="padding: 9px 14px; cursor: pointer;"
                                >
                                    DELETE
                                </button>

                            </form>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>


        <?php if (empty($displayCourses)): ?>

            <p>No courses found. Try another search or category.</p>

        <?php endif; ?>


        <!-- PAGINATION -->
        <?php if ($totalPages > 1): ?>

            <div style="margin-top: 30px; display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">

                <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>

                    <a
                        href="?<?php echo htmlspecialchars(http_build_query([
                            'search' => $searchTerm,
                            'category' => $selectedCategory,
                            'page' => $pageNumber
                        ])); ?>#explore"

                        style="padding: 10px 16px; border: 1px solid #222; text-decoration: none; <?php echo ($currentPage === $pageNumber) ? 'background: #222; color: white;' : 'color: #222;'; ?>"
                    >
                        <?php echo $pageNumber; ?>
                    </a>

                <?php endfor; ?>

            </div>

        <?php endif; ?>

    </section>


    <!-- PHP COURSE OVERVIEW -->
    <section class="section" id="course-overview">

        <div class="section-heading">

            <div>
                <p class="eyebrow">PHP / COURSE OVERVIEW</p>
                <h2>THE NUMBERS<br>BEHIND LEARNING.</h2>
            </div>

            <p class="section-intro">
                Explore our featured courses, their levels
                and the total time needed to complete them.
            </p>

        </div>


        <div class="course-overview">

            <section class="beginner">

                <h2 class="hd">
                    <i class="fa-solid fa-signal"></i>
                    Beginner Courses
                </h2>

                <ul>

                    <?php foreach ($beginnerCourses as $course): ?>

                        <li>
                            <?php echo htmlspecialchars($course["title"]); ?>
                        </li>

                    <?php endforeach; ?>

                </ul>

            </section>


            <section class="summaries">

                <h2 class="hd">
                    <i class="fa-solid fa-list"></i>
                    Course Summaries
                </h2>

                <ul>

                    <?php foreach ($courseSummaries as $summary): ?>

                        <li>
                            <?php echo htmlspecialchars($summary); ?>
                        </li>

                    <?php endforeach; ?>

                </ul>

            </section>


            <section class="total">

                <h2 class="hd">
                    <i class="fa-regular fa-clock"></i>
                    Total Course Duration
                </h2>

                <span>
                    <p><?php echo $totalWeeks; ?></p>
                    <small class="weeks">weeks</small>
                </span>

            </section>

        </div>

    </section>


    <!-- LESSONS -->
    <section class="lessons-section" id="lessons">

        <div class="section-heading">

            <div>
                <p class="eyebrow">02 / LEARN BY DOING</p>
                <h2>THE ART<br>CLASSROOM.</h2>
            </div>

            <p class="section-intro">
                Build your creative skills one small lesson at a time.
                No experience needed, just a willingness to try.
            </p>

        </div>


        <div class="lesson-list">

            <a href="#practice" class="lesson-row">
                <span class="lesson-number">01</span>
                <span class="lesson-title">Drawing & Sketching</span>
                <span class="lesson-description">Lines, shapes and observation</span>
                <span class="lesson-arrow">↗</span>
            </a>

            <a href="#experiments" class="lesson-row">
                <span class="lesson-number">02</span>
                <span class="lesson-title">Painting & Colour</span>
                <span class="lesson-description">Mixing, shading and colour theory</span>
                <span class="lesson-arrow">↗</span>
            </a>

            <a href="#gallery" class="lesson-row">
                <span class="lesson-number">03</span>
                <span class="lesson-title">Craft & Mixed Media</span>
                <span class="lesson-description">Combine materials and textures</span>
                <span class="lesson-arrow">↗</span>
            </a>

            <a href="#resources" class="lesson-row">
                <span class="lesson-number">04</span>
                <span class="lesson-title">Digital Illustration</span>
                <span class="lesson-description">Explore digital art techniques</span>
                <span class="lesson-arrow">↗</span>
            </a>

        </div>

    </section>


    <!-- PRACTICE -->
    <section class="practice-section" id="practice">

        <div class="practice-top">

            <div>
                <p class="eyebrow">03 / YOUR PRACTICE DESK</p>
                <h2>
                    LESS THINKING.<br>
                    <span>MORE MAKING.</span>
                </h2>
            </div>

            <div class="practice-note">
                <span>✳</span>
                You don't have to be good at it.<br>
                You just have to begin.
            </div>

        </div>


        <div class="practice-grid">

            <article class="practice-item">
                <span class="task-label">QUICK EXERCISE / 01</span>
                <h3>One-Minute<br>Sketch</h3>
                <p>Choose an object near you and draw it without lifting your pencil.</p>
                <span class="task-time">01 MINUTE</span>
            </article>

            <article class="practice-item">
                <span class="task-label">QUICK EXERCISE / 02</span>
                <h3>Colour<br>Collection</h3>
                <p>Find five colours around you and create a small colour palette.</p>
                <span class="task-time">05 MINUTES</span>
            </article>

            <article class="practice-item">
                <span class="task-label">QUICK EXERCISE / 03</span>
                <h3>Texture<br>Hunt</h3>
                <p>Draw three different textures using only lines and dots.</p>
                <span class="task-time">05 MINUTES</span>
            </article>

        </div>


        <div class="challenge">

            <div>
                <p class="eyebrow">TODAY'S CREATIVE CHALLENGE</p>
                <h3>Draw something ordinary in an unusual way.</h3>
            </div>

            <span class="challenge-star">✳</span>

        </div>

    </section>


    <!-- EXPERIMENTS -->
    <section class="section experiments-section" id="experiments">

        <div class="section-heading">

            <div>
                <p class="eyebrow">04 / PLAY WITH IDEAS</p>
                <h2>THE EXPERIMENT<br>TABLE.</h2>
            </div>

            <p class="section-intro">
                There are no wrong answers here. Try something new,
                make a mess and see what happens.
            </p>

        </div>


        <div class="experiment-grid">

            <div class="experiment experiment-one">
                <div class="shape-circle"></div>
                <p>01 — SHAPES</p>
                <h3>Build with<br>basic forms.</h3>
            </div>

            <div class="experiment experiment-two">
                <div class="colour-dots">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
                <p>02 — COLOUR</p>
                <h3>Mix something<br>unexpected.</h3>
            </div>

            <div class="experiment experiment-three">
                <div class="texture-lines">/////</div>
                <p>03 — TEXTURE</p>
                <h3>Look closer.<br>Notice details.</h3>
            </div>

        </div>

    </section>


    <!-- GALLERY -->
    <section class="gallery-section" id="gallery">

        <div class="section-heading">

            <div>
                <p class="eyebrow">05 / VISUAL INSPIRATION</p>
                <h2>COLLECT WHAT<br>YOU LOVE.</h2>
            </div>

            <p class="section-intro">
                Inspiration can come from anywhere.
                Keep looking, collecting and observing.
            </p>

        </div>


        <div class="gallery-text-grid">

            <article class="gallery-note gallery-note-one">
                <span class="gallery-note-number">01</span>
                <p>LOOK CLOSER</p>
                <h3>Notice the little things.</h3>
                <span class="gallery-note-detail">
                    Shapes, shadows, patterns and everyday objects
                    can become the beginning of an idea.
                </span>
                <span class="gallery-note-symbol">✳</span>
            </article>

            <article class="gallery-note gallery-note-two">
                <span class="gallery-note-number">02</span>
                <p>KEEP COLLECTING</p>
                <h3>Save what catches your eye.</h3>
                <span class="gallery-note-detail">
                    Colours, photographs, textures and designs
                    can help you build your own visual collection.
                </span>
                <span class="gallery-note-symbol">↗</span>
            </article>

            <article class="gallery-note gallery-note-three">
                <span class="gallery-note-number">03</span>
                <p>MAKE IT YOURS</p>
                <h3>Turn inspiration into something new.</h3>
                <span class="gallery-note-detail">
                    Experiment with the things you collect
                    and let your own style develop over time.
                </span>
                <span class="gallery-note-symbol">✳</span>
            </article>

        </div>

    </section>


    <!-- RESOURCE ROOM -->
    <section class="resources-section" id="resources">

        <div class="section-heading">

            <div>
                <p class="eyebrow">06 / WATCH, LISTEN & LEARN</p>
                <h2>THE RESOURCE<br>ROOM.</h2>
            </div>

            <p class="section-intro">
                Take a break, watch a demonstration or put on
                something to listen to while you create.
            </p>

        </div>


        <div class="media-grid">

            <div class="media-box video-box">

                <div class="media-heading">
                    <span>WATCH / 01</span>
                    <span>VIDEO LESSON</span>
                </div>

                <video controls preload="metadata">
                    <source src="video.mp4" type="video/mp4">
                    Your browser does not support this video.
                </video>

                <h3>Watch. Learn. Try it yourself.</h3>

                <p>
                    A visual learning resource to help you
                    explore and practise creative techniques.
                </p>

            </div>


            <div class="media-box audio-box">

                <div class="media-heading">
                    <span>LISTEN / 02</span>
                    <span>AUDIO RESOURCE</span>
                </div>

                <div class="audio-artwork">
                    <i class="fa-solid fa-headphones"></i>
                    <p>STUDIO SOUNDS</p>
                </div>

                <h3>A little background sound.</h3>

                <p>
                    Listen while you sketch, paint or work
                    on your next creative idea.
                </p>

                <audio controls preload="metadata">
                    <source src="audio.mp3" type="audio/mpeg">
                    Your browser does not support this audio.
                </audio>

            </div>

        </div>

    </section>


    <!-- NOTEBOOK -->
    <section class="notebook-section">

        <div class="notebook-content">

            <p class="eyebrow">07 / A NOTE TO YOURSELF</p>

            <h2>
                MAKE ROOM<br>
                FOR <span>IDEAS.</span>
            </h2>

            <p>
                Keep a sketchbook. Save references.
                Write down the strange ideas. Your creative
                journey is made up of all the little things you try.
            </p>

            <a href="#home" class="dark-button">
                BACK TO THE TOP
                <i class="fa-solid fa-arrow-up"></i>
            </a>

        </div>


        <div class="notebook-mark">
            <span>IDEAS</span>
            <span>GROW</span>
            <span>HERE.</span>
        </div>

    </section>

</main>


<!-- FOOTER -->
<footer class="footer">

    <div class="footer-top">

        <div class="footer-left">
            <a href="#home" class="logo footer-logo">
                ARTELIER<span>®</span>
            </a>
        </div>


        <div class="footer-centre">
            <span class="footer-line"></span>
            <p>A CREATIVE SPACE FOR THE ARTISTS IN PROGRESS.</p>
            <span class="footer-line"></span>
        </div>


        <div class="footer-social">

            <a href="https://www.youtube.com/"
               target="_blank"
               aria-label="YouTube">
                <i class="fa-brands fa-youtube"></i>
            </a>

            <a href="https://discord.com/"
               target="_blank"
               aria-label="Discord">
                <i class="fa-brands fa-discord"></i>
            </a>

        </div>

    </div>


    <div class="footer-bottom">

        <p>© 2026 ARTELIER. ALL RIGHTS RESERVED.</p>

        <p>MADE FOR THE LOVE OF MAKING.</p>

    </div>

</footer>

</body>
</html>
