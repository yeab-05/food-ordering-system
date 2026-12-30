
<?php
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'CampusEats | Food Ordering System';
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo e($pageTitle); ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="<?php echo e(url('assets/css/style.css')); ?>">

    <link rel="stylesheet" href="<?php echo e(url('assets/css/components.css')); ?>">

    <link rel="stylesheet" href="<?php echo e(url('assets/css/responsive.css')); ?>">

    <script>
        try {
            const savedTheme = localStorage.getItem("food-theme");
            const preferredTheme = savedTheme ||
                (window.matchMedia("(prefers-color-scheme: dark)").matches
                    ? "dark" : "light");

            document.documentElement.setAttribute(
                "data-theme",
                preferredTheme
            );
        } catch (error) {
            document.documentElement.setAttribute("data-theme", "light");
        }
    </script>
</head>

<body>

<?php require __DIR__ . '/navbar.php'; ?>

<main class="page-content">
    <div class="container">
