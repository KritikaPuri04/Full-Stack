<?php

// Format the duration of a course
function formatDuration($weeks) {

    return $weeks === 1 ? "1 week" : $weeks . " weeks";

}


// Filter courses according to their level
function getCoursesByLevel($courses, $level) {

    return array_filter(
        $courses,
        fn($course) => $course["category"]["Level"] === $level
    );

}


// Create a summary of each course
function getCourseSummaries($courses) {

    return array_map(
        fn($course) => $course["title"] . " (" .
            $course["category"]["Length"] . ")",
        $courses
    );

}


// Calculate the total duration of all courses
function getTotalWeeks($courses) {

    return array_reduce(
        $courses,
        fn($total, $course) =>
            $total + (int) $course["category"]["Length"],
        0
    );

}

?>
