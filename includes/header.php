<?php

$user = current_user();
$pageTitle = $pageTitle ?? APP_NAME;

// Sidebar menu per role: [file => label]
$menus = [
    'admin' => [
        'index.php'      => 'Dashboard',
        'users.php'      => 'Accounts',
        'categories.php' => 'Skills & Services',
        'projects.php'   => 'Projects',
        'proposals.php'  => 'Proposals',
        'payments.php'   => 'Payments',
        'disputes.php'   => 'Disputes',
    ],
    'freelancer' => [
        'index.php'       => 'Dashboard',
        'projects.php'    => 'Find Projects',
        'proposals.php'   => 'My Proposals',
        'assignments.php' => 'My Work',
        'payments.php'    => 'Earnings',
        'reviews.php'     => 'Reviews',
        'skills.php'      => 'Skills & Services',
        'profile.php'     => 'Profile',
    ],
    'client' => [
        'index.php'        => 'Dashboard',
        'post_project.php' => 'Post a Project',
        'projects.php'     => 'My Projects',
        'payments.php'     => 'Payments',
        'reviews.php'      => 'Reviews',
        'disputes.php'     => 'Disputes',
        'profile.php'      => 'Profile',
    ],
    'manager' => [
        'index.php'   => 'Overview',
        'reports.php' => 'Reports',
        'revenue.php' => 'Revenue Trends',
    ],
];
$currentFile = basename($_SERVER['SCRIPT_NAME']);
$currentDir  = basename(dirname($_SERVER['SCRIPT_NAME']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="<?= $user ? 'has-sidebar' : 'public' ?>">

<header class="topbar">
    <a class="brand" href="<?= BASE_URL ?>/index.php"><span class="brand-mark">AI</span> <?= e(APP_NAME) ?></a>
    <nav class="top-links">
        <?php if ($user): ?>
            <span class="who"><?= e($user['name']) ?> <small class="role-tag"><?= e($user['role']) ?></small></span>
            <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/logout.php">Log out</a>
        <?php else: ?>
            <a href="<?= BASE_URL ?>/index.php#projects">Projects</a>
            <a href="<?= BASE_URL ?>/login.php">Log in</a>
            <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/register.php">Join now</a>
        <?php endif; ?>
    </nav>
</header>

<div class="layout">
<?php if ($user && isset($menus[$user['role']])): ?>
    <aside class="sidebar">
        <?php foreach ($menus[$user['role']] as $file => $label):
            $active = ($currentDir === $user['role'] && $currentFile === $file) ? 'active' : ''; ?>
            <a class="<?= $active ?>" href="<?= BASE_URL . '/' . $user['role'] . '/' . $file ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </aside>
<?php endif; ?>
<main class="content">
    <?= render_flash() ?>
