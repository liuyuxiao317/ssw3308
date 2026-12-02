<?php $__env->startSection('title', 'Registration received'); ?>

<?php $__env->startSection('content'); ?>
    <div class="container mt-4">
        <h1>Registration Received</h1>

        <div class="alert alert-success" role="status">
            Thank you, <?php echo e($registration['name']); ?>. Your interest has been recorded.
        </div>

        <dl class="row">
            <dt class="col-sm-3">Email</dt>
            <dd class="col-sm-9"><?php echo e($registration['email']); ?></dd>

            <dt class="col-sm-3">Event ID</dt>
            <dd class="col-sm-9"><?php echo e($registration['event_id']); ?></dd>

            <dt class="col-sm-3">Attendance</dt>
            <dd class="col-sm-9"><?php echo e($registration['attendance_mode']); ?></dd>
        </dl>

        <a class="btn btn-primary" href="<?php echo e(route('events.index')); ?>">Back to Home</a>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\xampp\htdocs\lab3\resources\views/registrations/success.blade.php ENDPATH**/ ?>