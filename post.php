<?php
// Get form data
$title = htmlspecialchars($_POST['title']);
$content = htmlspecialchars($_POST['content']);

// Create a formatted post entry
$post = "Title: $title\nContent: $content\n-----\n";

// Append to a text file
file_put_contents("posts.txt", $post, FILE_APPEND);

// Redirect to view page
header("Location: view_posts.php");
exit();
?>
