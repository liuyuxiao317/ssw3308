<?php $__env->startSection('title', 'Campus Events Portal'); ?>

<?php $__env->startSection('content'); ?>
    <div class="container mt-4">
        <h1>Campus Events Portal</h1>
        <p class="lead">Welcome to the Campus Events Portal. Here you can discover upcoming events on campus.</p>
    </div>

    <section id="about" class="container my-5">
        <h2>About</h2>
        <p>This portal lists fictional campus events for students and staff.</p>
        <p>
            Visit the
            <a href="https://www.upm.edu.my/" target="_blank" rel="noopener">UPM website</a>
            to learn more about us.
        </p>
        <img src="<?php echo e(asset('images/campus.jpg')); ?>"
             alt="Students gathering at the campus main hall"
             class="img-fluid rounded mt-3 campus-photo">
    </section>

    <section id="featured-events" class="container my-5">
        <h2 class="mb-4">Featured Events</h2>

        <div class="row g-4">
            <?php $__currentLoopData = $events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card event-card h-100">
                        <div class="card-body">
                            <h3 class="card-title h5"><?php echo e($event['title']); ?></h3>
                            <span class="badge bg-primary mb-2"><?php echo e($event['category']); ?></span>
                            <span class="badge bg-secondary mb-2"><?php echo e($event['status']); ?></span>
                            <p class="card-text"><?php echo e($event['summary']); ?></p>
                            <a class="btn btn-outline-primary btn-sm"
                               href="<?php echo e(route('events.show', ['event' => $event['id']])); ?>">
                                View and register
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </section>

    <section id="schedule" class="container my-5">
        <h2 class="mb-3">Event Schedule</h2>
        <div class="table-wrapper">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Event</th>
                        <th scope="col">Venue</th>
                        <th scope="col">Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            [$date, $time] = explode(' ', $event['starts_at']);
                        ?>
                        <tr>
                            <td><?php echo e($date); ?></td>
                            <td><?php echo e($event['title']); ?></td>
                            <td><?php echo e($event['venue']); ?></td>
                            <td><?php echo e($time); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
    </section>

    <section id="register" class="container my-5">
        <h2 class="mb-3">Register Your Interest</h2>
        <p>Choose an event to open its registration form.</p>

        <div class="list-group">
            <?php $__currentLoopData = $events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                   href="<?php echo e(route('events.show', ['event' => $event['id']])); ?>">
                    <span>
                        <strong><?php echo e($event['title']); ?></strong>
                        <span class="text-muted small d-block"><?php echo e($event['starts_at']); ?> &middot; <?php echo e($event['venue']); ?></span>
                    </span>
                    <span class="badge bg-secondary">Register</span>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\xampp\htdocs\lab3\resources\views/events/index.blade.php ENDPATH**/ ?>