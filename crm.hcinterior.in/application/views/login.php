<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title><?php echo $title; ?></title>
    <?php if (config_item('favicon') != '') : ?>
        <link rel="icon" href="<?php echo base_url() . config_item('favicon'); ?>" type="image/png">
    <?php else: ?>
        <link rel="icon" href="<?php echo base_url('assets/img/favicon.ico'); ?>" type="image/png">
    <?php endif; ?>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- FONT AWESOME-->
    <link rel="stylesheet" href="<?php echo base_url(); ?>assets/plugins/fontawesome/css/font-awesome.min.css">
    <!-- Toastr-->
    <link rel="stylesheet" href="<?php echo base_url(); ?>assets/css/toastr.min.css">
    <!-- BOOTSTRAP STYLES-->
    <link rel="stylesheet" href="<?php echo base_url(); ?>assets/css/bootstrap.min.css" id="bscss">
    <!-- APP STYLES-->
    <link rel="stylesheet" href="<?php echo base_url(); ?>assets/css/app.min.css" id="maincss">

    <!-- JQUERY-->
    <script src="<?php echo base_url(); ?>assets/plugins/jquery/dist/jquery.min.js"></script>

    <?php if (config_item('recaptcha_secret_key') != '' && config_item('recaptcha_site_key') != '') { ?>
        <script src='https://www.google.com/recaptcha/api.js'></script>
    <?php } ?>

    <?php
    $lbg = config_item('login_background');
    $back_img = '';
    if (!empty($lbg) && file_exists(FCPATH . $lbg)) {
        $back_img = base_url() . $lbg;
    }
    ?>

    <style type="text/css">
        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #0f172a;
            position: relative;
            overflow-x: hidden;
            color: #1e293b;
        }

        /* Ambient Background Layers */
        .login-bg-image {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            <?php if (!empty($back_img)) { ?>
            background-image: url('<?= $back_img ?>');
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            filter: brightness(0.35) blur(4px);
            transform: scale(1.04);
            <?php } else { ?>
            background: #0f172a;
            <?php } ?>
            z-index: 0;
        }

        .login-bg-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 50% 10%, rgba(37, 99, 235, 0.22) 0%, transparent 60%),
                        linear-gradient(180deg, rgba(15, 23, 42, 0.65) 0%, rgba(15, 23, 42, 0.92) 100%);
            z-index: 1;
        }

        /* Top Bar Nav (Languages / Apply Job) */
        .login-top-bar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            padding: 16px 24px;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 16px;
            z-index: 20;
        }

        .login-top-bar a.top-link {
            color: rgba(255, 255, 255, 0.8);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            padding: 6px 14px;
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 20px;
            transition: all 0.2s ease;
        }

        .login-top-bar a.top-link:hover {
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
        }

        /* Main Centered Container */
        .login-main-container {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 440px;
            padding: 24px 16px;
            margin: auto;
        }

        /* Modern Elevated Card */
        .login-card {
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.45), 0 0 0 1px rgba(255, 255, 255, 0.15);
            overflow: hidden;
            position: relative;
        }

        /* Top Brand Gradient Ribbon */
        .login-card-ribbon {
            height: 5px;
            width: 100%;
            background: linear-gradient(90deg, #1e40af 0%, #2563eb 35%, #38bdf8 70%, #7c3aed 100%);
        }

        .login-card-content {
            padding: 34px 32px 28px 32px;
        }

        /* Brand Header */
        .brand-header {
            text-align: center;
            margin-bottom: 24px;
        }

        .brand-logo-wrap {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            max-width: 240px;
            max-height: 60px;
            margin-bottom: 14px;
        }

        .brand-logo-img {
            max-width: 100%;
            max-height: 58px;
            object-fit: contain;
        }

        .brand-title {
            font-size: 21px;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 4px 0;
            letter-spacing: -0.4px;
        }

        .brand-subtitle {
            font-size: 13px;
            color: #64748b;
            margin: 0;
            font-weight: 500;
        }

        /* Modern Form Styling */
        .form-group-modern {
            margin-bottom: 18px;
        }

        .form-label-modern {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }

        .input-group-modern {
            position: relative;
            display: flex;
            align-items: center;
            width: 100%;
        }

        .input-group-modern .input-icon {
            position: absolute;
            left: 14px;
            color: #94a3b8;
            font-size: 15px;
            pointer-events: none;
            transition: color 0.15s ease;
            z-index: 2;
        }

        .input-modern {
            width: 100%;
            min-height: 46px;
            padding: 10px 14px 10px 42px;
            font-size: 14px;
            color: #0f172a;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 8px;
            transition: all 0.2s ease;
            font-family: inherit;
            box-sizing: border-box;
        }

        .input-modern:focus {
            outline: none;
            background: #ffffff;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .input-modern:focus ~ .input-icon {
            color: #2563eb;
        }

        .toggle-password-btn {
            position: absolute;
            right: 12px;
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 6px;
            font-size: 14px;
            transition: color 0.15s ease;
            z-index: 2;
        }

        .toggle-password-btn:hover {
            color: #1e293b;
        }

        /* Checkbox & Options */
        .login-options-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 16px 0 22px 0;
            font-size: 13px;
        }

        .checkbox-modern {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            user-select: none;
            color: #475569;
            font-weight: 500;
            margin: 0;
        }

        .checkbox-modern input[type="checkbox"] {
            width: 16px;
            height: 16px;
            border-radius: 4px;
            accent-color: #2563eb;
            cursor: pointer;
            margin: 0;
        }

        .forgot-link {
            color: #2563eb;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.15s ease;
        }

        .forgot-link:hover {
            color: #1d4ed8;
            text-decoration: underline;
        }

        /* Button CTA */
        .btn-login-submit {
            width: 100%;
            min-height: 46px;
            background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%);
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            letter-spacing: 0.2px;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.35);
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 20px;
        }

        .btn-login-submit:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.45);
            transform: translateY(-1px);
            color: #ffffff;
        }

        .btn-login-submit:active {
            transform: translateY(0);
        }

        /* Alert notifications */
        .alert-modern {
            border-radius: 8px;
            padding: 11px 14px;
            font-size: 13px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
            line-height: 1.4;
        }

        .alert-modern-danger {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        .alert-modern-success {
            background: #f0fdf4;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }

        /* Footer & Badge */
        .login-footer-wrap {
            margin-top: 22px;
            text-align: center;
        }

        .security-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(8px);
            padding: 5px 14px;
            border-radius: 20px;
            color: #cbd5e1;
            font-size: 11.5px;
            font-weight: 600;
            margin-bottom: 10px;
            border: 1px solid rgba(255, 255, 255, 0.12);
        }

        .security-badge i {
            color: #22c55e;
        }

        .login-copyright-text {
            color: rgba(255, 255, 255, 0.65);
            font-size: 12px;
            margin: 0;
        }

        .login-copyright-text a {
            color: #93c5fd;
            text-decoration: none;
            font-weight: 600;
        }

        .login-copyright-text a:hover {
            text-decoration: underline;
        }

        .login-version-pill {
            display: inline-block;
            background: rgba(255, 255, 255, 0.1);
            color: #94a3b8;
            font-size: 10px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 10px;
            margin-top: 4px;
        }

        @media (max-width: 480px) {
            .login-card-content {
                padding: 24px 20px;
            }
            .brand-title {
                font-size: 19px;
            }
        }
    </style>
</head>

<body>
    <!-- Background Layers -->
    <div class="login-bg-image"></div>
    <div class="login-bg-overlay"></div>

    <!-- Top Right Bar (Apply for job commented out & language removed) -->
    <!--
    <?php /* if (!empty(config_item('allow_apply_job_from_login'))) { ?>
    <div class="login-top-bar">
        <a href="<?= base_url() ?>career" class="top-link">
            <i class="fa fa-briefcase"></i> <?= lang('apply_for_a_job') ?>
        </a>
    </div>
    <?php } */ ?>
    -->

    <!-- Main Centered Content -->
    <div class="login-main-container">
        <div class="login-card">
            <!-- Top Gradient Accent -->
            <div class="login-card-ribbon"></div>

            <div class="login-card-content">
                <!-- Branding Header -->
                <div class="brand-header">
                    <?php $company_logo = config_item('company_logo'); ?>
                    <?php if (!empty($company_logo)) { ?>
                        <div class="brand-logo-wrap">
                            <img src="<?= base_url() . $company_logo ?>" alt="<?= htmlspecialchars(config_item('company_name')) ?>" class="brand-logo-img">
                        </div>
                    <?php } ?>
                    <h2 class="brand-title"><?= htmlspecialchars(config_item('company_name') ?: 'High Creation Interior') ?></h2>
                    <p class="brand-subtitle">Enterprise CRM & Site Management Portal</p>
                </div>

                <!-- Alert Messages -->
                <?php
                $val_errors = validation_errors();
                $flash_err = $this->session->flashdata('error');
                $flash_suc = $this->session->flashdata('success');
                ?>

                <?php if (!empty($val_errors)) { ?>
                    <div class="alert-modern alert-modern-danger">
                        <i class="fa fa-exclamation-circle text-danger" style="font-size:16px;"></i>
                        <div><?= $val_errors ?></div>
                    </div>
                <?php } ?>

                <?php if (!empty($flash_err)) { ?>
                    <div class="alert-modern alert-modern-danger">
                        <i class="fa fa-exclamation-circle text-danger" style="font-size:16px;"></i>
                        <div><?= $flash_err ?></div>
                    </div>
                <?php } ?>

                <?php if (!empty($flash_suc)) { ?>
                    <div class="alert-modern alert-modern-success">
                        <i class="fa fa-check-circle text-success" style="font-size:16px;"></i>
                        <div><?= $flash_suc ?></div>
                    </div>
                <?php } ?>

                <!-- Form View Content -->
                <?= $subview; ?>
            </div>
        </div>

        <!-- Footer & Security Badge -->
        <div class="login-footer-wrap">
            <div class="security-badge">
                <i class="fa fa-shield"></i> Secure SSL Encrypted Access
            </div>
            <?php if (config_item('version')) { ?>
                <span class="login-version-pill">v<?= config_item('version') ?></span>
            <?php } ?>
        </div>
    </div>

    <!-- Scripts -->
    <script src="<?= base_url() ?>assets/js/toastr.min.js"></script>
    <script src="<?= base_url() ?>assets/plugins/bootstrap/dist/js/bootstrap.min.js"></script>
    <script src="<?= base_url() ?>assets/plugins/jQuery-Storage-API/jquery.storageapi.min.js"></script>
    <script src="<?= base_url() ?>assets/plugins/parsleyjs/parsley.min.js"></script>

    <?php 
    $c_message = $this->session->userdata('c_message');
    if (!empty($c_message)) { ?>
        <script>
            $(document).ready(function () {
                toastr.success('<?= lang($c_message) ?>');
            });
        </script>
        <?php $this->session->unset_userdata('c_message'); ?>
    <?php } ?>
</body>

</html>
