<form data-parsley-validate="" novalidate="" action="<?php echo base_url() ?>login/forgot_password" method="post">
    <div style="text-align: center; margin-bottom: 20px;">
        <h4 style="font-weight: 700; color: #0f172a; margin: 0 0 6px 0;"><?= lang('password_reset') ?></h4>
        <p style="font-size: 13px; color: #64748b; margin: 0;"><?= lang('fill_up_your_mail_to_recieve_instruction') ?></p>
    </div>

    <div class="form-group-modern">
        <label for="resetInputEmail1" class="form-label-modern"><?= lang('email') ?> / <?= lang('username') ?> <span class="text-danger">*</span></label>
        <div class="input-group-modern">
            <input type="text" 
                   id="resetInputEmail1" 
                   name="email_or_username" 
                   required="true" 
                   class="input-modern"
                   placeholder="Enter your registered email or username"
                   autocomplete="username"
                   autocorrect="off"
                   autocapitalize="none">
            <i class="fa fa-envelope-o input-icon"></i>
        </div>
    </div>

    <div style="margin-top: 22px;">
        <button type="submit" name="flag" value="1" class="btn-login-submit" style="margin-bottom: 12px;">
            <i class="fa fa-paper-plane-o"></i> <span><?= lang('submit') ?></span>
        </button>
        <div style="text-align: center;">
            <a href="<?= base_url() ?>login" class="forgot-link" style="font-size: 13px;">
                <i class="fa fa-arrow-left"></i> <?= lang('remember_password') ?>
            </a>
        </div>
    </div>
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
