<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $__env->yieldContent('title', 'Campus Events Portal'); ?></title>

    <link href="<?php echo e(asset('css/bootstrap.min.css')); ?>" rel="stylesheet">
    <link href="<?php echo e(asset('css/custom.css')); ?>" rel="stylesheet">
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark navbar-campus">
        <div class="container">
            <a class="navbar-brand" href="<?php echo e(route('events.index')); ?>">Campus Events Portal</a>
            <button class="navbar-toggler" type="button"
                    data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false"
                    aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo e(route('events.index')); ?>#about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo e(route('events.index')); ?>#featured-events">Events</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo e(route('events.index')); ?>#schedule">Schedule</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo e(route('events.index')); ?>#register">Register</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <?php if(session('status')): ?>
        <div class="container mt-4">
            <div class="alert alert-success" role="status"><?php echo e(session('status')); ?></div>
        </div>
    <?php endif; ?>

    <main>
        <?php echo $__env->yieldContent('content'); ?>
    </main>

    <footer class="text-center text-muted py-4">
        <p class="mb-0">&copy; 2026 Campus Events Portal (fictional).</p>
    </footer>

    <script src="<?php echo e(asset('js/bootstrap.bundle.min.js')); ?>"></script>
    <script>
        (() => {
            'use strict';
            const forms = document.querySelectorAll('.needs-validation');
            Array.from(forms).forEach(form => {
                form.addEventListener('submit', event => {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                }, false);
            });
        })();
    </script>
</body>
</html>
<?php /**PATH D:\xampp\htdocs\lab3\resources\views/layouts/app.blade.php ENDPATH**/ ?>