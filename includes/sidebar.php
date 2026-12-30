
<?php
// The page using this file should define $sidebarItems.
$sidebarItems = $sidebarItems ?? [];
?>

<aside class="dashboard-sidebar">

    <?php foreach ($sidebarItems as $item): ?>

        <a
            class="sidebar-link <?php echo !empty($item['active']) ? 'active' : ''; ?>"
            href="<?php echo e(url($item['url'] ?? '#')); ?>"
        >
            <?php echo e($item['label'] ?? 'Page'); ?>
        </a>

    <?php endforeach; ?>

</aside>
