<?php
// Session start is now included here as requested.
// This should be the first thing in your PHP file.
session_start();

// Set a default page title if one is not provided.
// The main script should define a $page_title variable before including this file.
$page_title = $page_title ?? 'Admin Dashboard';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- The page title is now dynamic, using the $page_title variable -->
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .sidebar { min-width: 256px; }
        .content { min-height: 100vh; }
        .icon-small { width: 40px; height: 40px; }
    </style>
</head>
<body class="bg-gray-100 flex">

<?php include 'sidebar.php'; ?>

<div class="flex-1 p-8 content">
    <!-- Main content will be included here -->
