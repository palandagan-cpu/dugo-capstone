<?php declare(strict_types=1) ?>
<?php
$validationErrors = $errors ?? session('errors');
$formValues = is_array($formValues ?? null) ? $formValues : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? "Register - DUGO") ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= esc(base_url("assets/css/main.css"), 'attr') ?>">
</head>
<body class="bg-white">
    <div class="container-fluid p-0">
        <div class="row g-0 min-vh-100">
            <!-- Left Side: Red Branding Block (col-lg-6) -->
            <?= $this->include("auth/partials/_branding") ?>

            <!-- Right Side: Form Block -->
            <div class="col-12 col-lg-6 bg-light bg-opacity-25 d-flex align-items-center justify-content-center p-4 p-md-5 position-relative">

                <!-- Back Link -->
                <a href="<?= esc(base_url(
                    "/",
                ), 'attr') ?>" class="position-absolute top-0 start-0 m-4 m-md-5 link-primary small fw-medium">
                  <span class="d-inline-flex align-items-center">
                    <i class="fa-solid fa-arrow-left me-2"></i> Back to home
                  </span>
                </a>

                <div class="max-w-520 w-100">

                    <!-- Mobile Logo Header (visible only on smaller screens) -->
                    <div class="d-flex align-items-center d-lg-none mb-4 justify-content-center">
                        <span class="icon-shape icon-sm text-bg-primary rounded-circle d-inline-flex align-items-center justify-content-center me-2 flex-shrink-0">
                            <i class="fa-solid fa-droplet"></i>
                        </span>
                        <div class="lh-1 text-start">
                            <span class="d-block h6 mb-0 fw-bold text-dark" style="letter-spacing: 0.05em;">DUGO</span>
                            <span class="brand-caption text-muted" style="font-size: 0.7rem;">Red Cross &bull; Camarines Sur</span>
                        </div>
                    </div>

                    <!-- Header -->
                    <div class="text-center text-lg-start mb-4">
                        <h2 class="fw-extrabold text-dark mb-1.5 h3" style="letter-spacing: -0.02em;">Create your account</h2>
                        <p class="text-muted small">Join the Red Cross blood network in Camarines Sur.</p>
                    </div>

                    <?php if (session("message") !== null): ?>
                        <div class="alert alert-success rounded-4 border-0 shadow-sm p-3 mb-4 small" role="alert">
                            <i class="fa-solid fa-circle-check text-success me-1.5"></i><?= esc(
                                session("message"),
                            ) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (session("error") !== null): ?>
                        <div class="alert alert-danger rounded-4 border-0 shadow-sm p-3 mb-4 small" role="alert">
                            <i class="fa-solid fa-triangle-exclamation text-danger me-1.5"></i><?= esc(
                                session("error"),
                            ) ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($validationErrors !== null): ?>
                        <div class="alert alert-danger rounded-4 border-0 shadow-sm p-3 mb-4 small" role="alert">
                            <i class="fa-solid fa-triangle-exclamation text-danger me-1.5"></i>
                            <ul class="mb-0 ps-3 mt-1">
                            <?php foreach ($validationErrors as $error): ?>
                                <li><?= esc($error) ?></li>
                            <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <!-- Form Card -->
                    <div class="card border-0 shadow-sm rounded-4 p-3.5 p-md-4 mb-3">
                        <form action="<?= esc(base_url(
                            "register",
                        ), 'attr') ?>" method="post">
                            <?= csrf_field() ?>





                            <!-- Name Row -->
                            <div class="row g-3 mb-3">
                                <div class="col-12 col-sm-6">
                                    <label for="first_name" class="form-label text-muted small fw-medium mb-1">First name</label>
                                    <input type="text" class="form-control" id="first_name" name="first_name" value="<?= esc(old('first_name') ?: ($formValues['first_name'] ?? '')) ?>" placeholder="Maria" required>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label for="last_name" class="form-label text-muted small fw-medium mb-1">Last name</label>
                                    <input type="text" class="form-control" id="last_name" name="last_name" value="<?= esc(old('last_name') ?: ($formValues['last_name'] ?? '')) ?>" placeholder="Santos" required>
                                </div>
                            </div>

                            <!-- Email -->
                            <div class="mb-3">
                                <label for="email" class="form-label text-muted small fw-medium mb-1">Email</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?= esc(old('email') ?: ($formValues['email'] ?? '')) ?>" placeholder="maria@example.com" required>
                            </div>

                            <!-- Contact and Blood Type Row -->
                            <div class="row g-3 mb-3">
                                <div class="col-12 col-sm-6">
                                    <label for="contact" class="form-label text-muted small fw-medium mb-1">Contact</label>
                                    <input type="text" class="form-control" id="contact" name="contact" value="<?= esc(old('contact') ?: ($formValues['contact'] ?? '')) ?>" placeholder="+63 917 555 0142" required>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label for="blood_type" class="form-label text-muted small fw-medium mb-1">Blood type</label>
                                    <select class="form-select" id="blood_type" name="blood_type" required>
                                        <?php $selectedBloodType = old('blood_type') ?: ($formValues['blood_type'] ?? 'O+'); ?>
                                        <?php foreach (blood_types_with_unknown() as $bloodType): ?>
                                            <option value="<?= esc($bloodType, 'attr') ?>" <?= $selectedBloodType === $bloodType ? 'selected' : '' ?>>
                                                <?= $bloodType === 'Unknown' ? "I don't know" : esc($bloodType) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Address -->
                            <div class="mb-3">
                                <label for="address" class="form-label text-muted small fw-medium mb-1">Address</label>
                                <input type="text" class="form-control" id="address" name="address" value="<?= esc(old('address') ?: ($formValues['address'] ?? '')) ?>" placeholder="Naga City, Camarines Sur" required>
                            </div>

                            <!-- Password Row -->
                            <div class="row g-3 mb-4">
                                <div class="col-12 col-sm-6">
                                    <label for="password" class="form-label text-muted small fw-medium mb-1">Password</label>
                                    <div class="input-group password-input-group">
                                        <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" autocomplete="new-password" required>
                                        <button class="btn btn-outline-secondary" type="button" data-password-toggle="password" aria-label="Show password" aria-pressed="false">
                                            <i class="fa-regular fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label for="password_confirm" class="form-label text-muted small fw-medium mb-1">Confirm</label>
                                    <div class="input-group password-input-group">
                                        <input type="password" class="form-control" id="password_confirm" name="password_confirm" placeholder="••••••••" autocomplete="new-password" required>
                                        <button class="btn btn-outline-secondary" type="button" data-password-toggle="password_confirm" aria-label="Show password confirmation" aria-pressed="false">
                                            <i class="fa-regular fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Anti-spam -->
                            <div class="form-extra" aria-hidden="true">
                                <input type="text" name="website_url" value="" tabindex="-1" autocomplete="off">
                            </div>

                            <!-- Turnstile -->
                            <?= turnstile_render() ?>

                            <!-- Submit Button -->
                                <button type="submit" class="btn btn-primary w-100 mb-3 shadow-sm" data-loading-text="Creating account..." data-loading-spinner="fa-solid fa-spinner fa-spin ms-1.5">
                                Create account <i class="fa-solid fa-arrow-right ms-1.5"></i>
                            </button>

                            <!-- Footer Link -->
                            <div class="text-center small">
                                <span class="text-muted">Already a member?</span>
                                <a href="<?= esc(base_url(
                                    "login",
                                ), 'attr') ?>" class="text-primary text-decoration-none fw-bold ms-1">Sign in</a>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </div>
    <script src="<?= esc(base_url("assets/js/auth.js"), "attr") ?>"></script>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
</body>
</html>
