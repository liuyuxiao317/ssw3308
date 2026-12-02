<?php $__env->startSection('title', 'Edit — '.$event->title); ?>

<?php $__env->startSection('content'); ?>
    <div class="container my-5">
        <h1 class="mb-2">Edit event</h1>
        <p class="text-muted"><?php echo e($event->title); ?></p>

        <?php echo $__env->make('events._form', [
            'event' => $event,
            'action' => route('events.update', $event),
            'method' => 'PUT',
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\xampp\htdocs\lab3\resources\views/events/edit.blade.php ENDPATH**/ ?>