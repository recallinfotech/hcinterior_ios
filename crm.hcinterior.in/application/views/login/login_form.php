<form data-parsley-validate="" novalidate="" action="<?php echo base_url() ?>login" method="post" id="form_login_main">
    <?php do_action('before_login_form') ?>

    <!-- Username / Email Field -->
    <div class="form-group-modern">
        <label for="login_user_name" class="form-label-modern">
            <?= lang('username') ?> / <?= lang('email') ?> <span class="text-danger">*</span>
        </label>
        <div class="input-group-modern">
            <input type="text" 
                   id="login_user_name" 
                   name="user_name" 
                   value="" 
                   required="true" 
                   class="input-modern"
                   placeholder="Enter your username or email"
                   autocomplete="username" 
                   autocorrect="off" 
                   autocapitalize="none" 
                   spellcheck="false" 
                   enterkeyhint="next">
            <i class="fa fa-envelope-o input-icon"></i>
        </div>
    </div>

    <!-- Password Field with Show/Hide Toggle -->
    <div class="form-group-modern">
        <label for="login_password" class="form-label-modern">
            <?= lang('password') ?> <span class="text-danger">*</span>
        </label>
        <div class="input-group-modern">
            <input type="password" 
                   id="login_password" 
                   name="password" 
                   value="" 
                   required="true" 
                   class="input-modern"
                   placeholder="Enter your password"
                   autocomplete="current-password" 
                   enterkeyhint="done"
                   style="padding-right: 42px;">
            <i class="fa fa-lock input-icon"></i>
            <button type="button" class="toggle-password-btn" id="btn_toggle_password" aria-label="Show password" title="Toggle password visibility">
                <i class="fa fa-eye"></i>
            </button>
        </div>
    </div>

    <!-- Remember Me & Forgot Password -->
    <div class="login-options-row">
        <label class="checkbox-modern">
            <input type="checkbox" value="1" name="remember" id="remember_me">
            <span><?= lang('remember_me') ?></span>
        </label>
        <a href="<?= base_url() ?>login/forgot_password" class="forgot-link">
            <?= lang('forgot_password') ?>
        </a>
    </div>

    <!-- ReCaptcha (if enabled) -->
    <?php if (config_item('recaptcha_secret_key') != '' && config_item('recaptcha_site_key') != '') { ?>
        <div class="g-recaptcha mb-lg mt-lg" data-sitekey="<?php echo config_item('recaptcha_site_key'); ?>"></div>
    <?php } ?>

    <!-- Submit Button -->
    <button type="submit" class="btn-login-submit" id="btn_login_submit">
        <span><?= lang('sign_in') ?></span> 
        <i class="fa fa-arrow-right"></i>
    </button>
</form>

<?php /* if (config_item('allow_client_registration') == 'TRUE') { ?>
    <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid #e2e8f0; text-align: center;">
        <span style="font-size: 13px; color: #64748b;"><?= lang('do_not_have_an_account') ?></span>
        <div style="margin-top: 8px;">
            <a href="<?= base_url() ?>login/register" class="btn btn-default btn-block" style="border-radius: 8px; font-weight: 600; padding: 9px;">
                <i class="fa fa-user-plus text-info"></i> <?= lang('get_your_account') ?>
            </a>
        </div>
    </div>
<?php } */ ?>

<?php do_action('login_form_oauth'); ?>

<script type="text/javascript">
$(document).ready(function() {
    // Show / Hide Password Toggle
    $('#btn_toggle_password').on('click', function() {
        var input = $('#login_password');
        var icon = $(this).find('i');
        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
            $(this).attr('aria-label', 'Hide password');
        } else {
            input.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
            $(this).attr('aria-label', 'Show password');
        }
    });

    // Button loading state on submit
    $('#form_login_main').on('submit', function() {
        if ($(this).parsley().isValid()) {
            var btn = $('#btn_login_submit');
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> <span>Authenticating...</span>');
        }
    });
});

// Geolocation Attendance Support
$("#mark_attendance").on("click", function (e) {
    e.preventDefault();
    get_geo_data(success_action);
});

function get_geo_data(success_action) {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(success_action, handle_errors);
    } else {
        alert("Geolocation is not supported by this browser.");
    }
}

function success_action(position) {
    var input = $("<input/>")
        .attr("type", "hidden")
        .attr("name", "lat")
        .attr("value", position.coords.latitude);

    var input2 = $("<input>")
        .attr("type", "hidden")
        .attr("name", "long")
        .attr("value", position.coords.longitude);

    $('form').append(input);
    $('form').append(input2);
    $('form').append('<input type="hidden" name="mark_attendance" value="1" /> ');
    $('form').submit();
}

function handle_errors(error) {
    switch (error.code) {
        case error.PERMISSION_DENIED:
            alert("To mark attendance, you must allow location access.");
            break;
        case error.POSITION_UNAVAILABLE:
            alert("Could not detect current position.");
            break;
        case error.TIMEOUT:
            alert("Retrieving position timed out.");
            break;
        default:
            alert("Unknown location error.");
            break;
    }
}
</script>
