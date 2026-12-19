<?php

require_once 'connect.php';
require_once 'functions.php';

// Get courses and their category details from the database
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

// Keep the existing ARTELIER card design and link settings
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

// Convert database rows into the structure used by the existing HTML
$featuredCourses = [];

foreach ($databaseCourses as $course) {
    $details = $cardDetails[$course["CategoryID"]] ?? [
        "cardClass" => "",
        "link" => "#lessons",
        "linkText" => "EXPLORE COURSE ↗"
    ];

    $featuredCourses[] = [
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

// Filter courses using search and category
$displayCourses = array_filter($featuredCourses, function ($course) use ($searchTerm, $selectedCategory) {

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
});

// Pagination
$totalCourses = count($displayCourses);
$coursesPerPage = 10;

$totalPages = max(1, (int) ceil($totalCourses / $coursesPerPage));

$currentPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if ($currentPage === false || $currentPage === null || $currentPage < 1) {
    $currentPage = 1;
}

if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}

$offset = ($currentPage - 1) * $coursesPerPage;

// Display only 10 courses per page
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

    <!-- HEADER -->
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


            <!-- COURSE SEARCH AND CATEGORY FILTER -->
            <form method="GET" action="#explore" style="margin-bottom: 25px; display: flex; gap: 10px; flex-wrap: wrap;">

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

                <!-- BEGINNER COURSES -->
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


                <!-- COURSE SUMMARIES -->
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


                <!-- TOTAL COURSE DURATION -->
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
