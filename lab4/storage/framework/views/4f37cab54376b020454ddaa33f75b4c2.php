<?php $__env->startSection('title', 'Page not found'); ?>

<?php $__env->startSection('content'); ?>
    <div class="container my-5">
        <h1 class="mb-3">404 — Page not found</h1>
        <p>The event you asked for does not exist, or it has been removed.</p>
        <a class="btn btn-primary" href="<?php echo e(route('events.index')); ?>">Back to the event list</a>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\xampp\htdocs\lab3\resources\views/errors/404.blade.php ENDPATH**/ ?>