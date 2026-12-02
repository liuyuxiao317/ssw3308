<?php $__env->startSection('title', $event->title.' — Campus Events Portal'); ?>

<?php $__env->startSection('content'); ?>
    <div class="container mt-4">
        <h1><?php echo e($event->title); ?></h1>
        <p class="lead"><?php echo e($event->description); ?></p>
        <p class="text-muted">
            <?php echo e($event->starts_at->format('Y-m-d H:i')); ?> &middot; <?php echo e($event->venue); ?>

            &middot; <span class="badge bg-primary"><?php echo e($event->category); ?></span>
            <span class="badge bg-secondary"><?php echo e($event->status); ?></span>
        </p>
        <p class="text-muted">
            <?php echo e($event->registrations_count); ?> / <?php echo e($event->capacity); ?> registered
            &middot; <?php echo e(max(0, $event->capacity - $event->registrations_count)); ?> seats left
        </p>

        <div class="d-flex flex-wrap gap-2 mb-2">
            <a class="btn btn-outline-secondary btn-sm" href="<?php echo e(route('events.edit', $event)); ?>">Edit this event</a>
            <form method="POST" action="<?php echo e(route('events.destroy', $event)); ?>"
                  onsubmit="return confirm('Delete this event and all of its registrations?')">
                <?php echo csrf_field(); ?>
                <?php echo method_field('DELETE'); ?>
                <button class="btn btn-outline-danger btn-sm" type="submit">Delete this event</button>
            </form>
            <a class="btn btn-link btn-sm" href="<?php echo e(route('events.index')); ?>#featured-events">&larr; Back to all events</a>
        </div>
    </div>

    <section id="register" class="container my-5">
        <h2 class="mb-3">Register Your Interest</h2>

        <?php if($event->status !== 'open'): ?>
            <div class="alert alert-warning" role="alert">
                This event is not open for registration right now.
            </div>
        <?php endif; ?>

        <?php if($event->capacity <= $event->registrations_count): ?>
            <div class="alert alert-warning" role="alert">
                This event is full. No further registrations can be accepted.
            </div>
        <?php endif; ?>

        <?php if($errors->any()): ?>
            <div class="alert alert-danger" role="alert">
                <p class="mb-1">Please correct the following fields:</p>
                <ul class="mb-0">
                    <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $message): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li><?php echo e($message); ?></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </div>
        <?php endif; ?>

        <form class="row g-3 needs-validation" method="POST"
              action="<?php echo e(route('registrations.store')); ?>" novalidate>
            <?php echo csrf_field(); ?>
            <input type="hidden" name="event_id" value="<?php echo e($event->id); ?>">

            <div class="col-md-6">
                <label for="name" class="form-label">Name</label>
                <input id="name" name="name" type="text" value="<?php echo e(old('name')); ?>"
                       class="form-control <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required>
                <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                    <div class="invalid-feedback"><?php echo e($message); ?></div>
                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <div class="col-md-6">
                <label for="email" class="form-label">Email</label>
                <input id="email" name="email" type="email" value="<?php echo e(old('email')); ?>"
                       class="form-control <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required>
                <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                    <div class="invalid-feedback"><?php echo e($message); ?></div>
                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <div class="col-md-6">
                <label for="attendance_mode" class="form-label">Attendance</label>
                <select id="attendance_mode" name="attendance_mode"
                        class="form-select <?php $__errorArgs = ['attendance_mode'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required>
                    <option value="" selected disabled>Choose an option</option>
                    <option value="physical" <?php if(old('attendance_mode') === 'physical'): echo 'selected'; endif; ?>>On campus</option>
                    <option value="online" <?php if(old('attendance_mode') === 'online'): echo 'selected'; endif; ?>>Online</option>
                </select>
                <?php $__errorArgs = ['attendance_mode'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                    <div class="invalid-feedback"><?php echo e($message); ?></div>
                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <div class="col-12">
                <div class="form-check">
                    <input id="terms" name="terms" type="checkbox" value="1"
                           class="form-check-input <?php $__errorArgs = ['terms'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                           <?php if(old('terms')): echo 'checked'; endif; ?> required>
                    <label for="terms" class="form-check-label">I accept the registration terms.</label>
                    <?php $__errorArgs = ['terms'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <div class="invalid-feedback"><?php echo e($message); ?></div>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
            </div>

            <div class="col-12">
                <button class="btn btn-primary" type="submit"
                        <?php if($event->status !== 'open' || $event->capacity <= $event->registrations_count): echo 'disabled'; endif; ?>>
                    Submit registration
                </button>
            </div>
        </form>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\xampp\htdocs\lab3\resources\views/events/show.blade.php ENDPATH**/ ?>