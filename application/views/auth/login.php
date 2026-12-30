<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Printer - <?= html_escape($eventName ?? 'Digital Pencak Silat') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/css/fonts.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/admin/admin.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/admin/auth.css') ?>">
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/logo-digital-pencak-silat.png') ?>">
    <style>
        .logo-img-printer{
            height:110px;
            width:auto;
            margin-bottom:14px;
            filter: drop-shadow(0 6px 14px rgba(0,0,0,0.12));
            object-fit:contain;
        }
    </style>
</head>
<body class="admin-auth-body admin-auth-centered">
    <main class="admin-login-wrap">
        <div class="login-card">
            <div class="card-body-custom">
                <div class="text-center mb-4">
                    <img src="<?= base_url('assets/img/logo-digital-pencak-silat.png') ?>" alt="DPS Logo" class="logo-img-printer">
                    <h1 class="app-title">PRINTER PANEL</h1>
                    <p class="app-subtitle"><?= html_escape($eventName ?? 'Digital Pencak Silat') ?></p>
                </div>

                <?php if($this->session->flashdata('message')): ?>
                    <div class="alert alert-<?= $this->session->flashdata('status')===false?'danger':'success' ?> small"><?= html_escape($this->session->flashdata('message')) ?></div>
                <?php endif; ?>

                <?php echo form_open("login/process", ["id"=>"loginForm"]); ?>
                    <div class="mb-4">
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><i class="far fa-user"></i></span>
                            <input type="text" name="username" class="form-control" placeholder="Username" required autofocus style="font-size:0.95rem;" value="<?= html_escape(set_value('username')) ?>">
                        </div>
                    </div>
                    <div class="mb-4">
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" name="password" class="form-control" placeholder="Password" required style="font-size:0.95rem;">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-brand-login w-100">Masuk Printer <i class="fas fa-arrow-right ms-2"></i></button>
                <?php echo form_close(); ?>

                <div class="text-center mt-3"><small class="text-muted">Akses khusus akun Printer • DPS Printer</small></div>
            </div>
        </div>
        <footer class="text-center mt-4 text-muted small">
            <span class="fw-bold text-admin-brand">DIGITAL PENCAK SILAT</span> &copy; <?= date('Y') ?>
        </footer>
    </main>
    <script src="<?= base_url('assets/vendor/js/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
