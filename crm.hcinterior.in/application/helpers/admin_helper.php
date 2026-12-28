<?php
define('UPDATE_URL', 'https://update.uniquecoder.com/');
define('TEMP_FOLDER', FCPATH . 'uploads/temp' . '/');
define('PurchaseitemID', '16292398');


/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */


/*function config_item($key)
{
    $CI =& get_instance();
    return $CI->db->query("SELECT value FROM tbl_config WHERE config_key = '$key'")->row()->value;
    return $config_items[$key];
}*/




function send_user_notification($user_id, $title, $body, $data = [])
{
    $user = $this->db->get_where('tbl_users', ['user_id' => $user_id])->row();

    if (!$user || empty($user->fcm_token)) {
        return ['status' => false, 'message' => 'FCM token not found for user'];
    }

    $url = 'https://fcm.googleapis.com/fcm/send';
    $serverKey = 'YOUR_FCM_SERVER_KEY'; // 🔑 Replace with your Firebase server key

    $payload = [
        'to' => $user->fcm_token,
        'notification' => [
            'title' => $title,
            'body'  => $body,
            'sound' => 'default'
        ],
        'data' => $data,
        'priority' => 'high'
    ];

    $headers = [
        'Authorization: key=' . $serverKey,
        'Content-Type: application/json'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    $result = curl_exec($ch);
    curl_close($ch);

    return ['status' => true, 'response' => $result];
}



function btn_edit($uri)
{
    return anchor($uri, '<i class="fa fa-pencil-square-o"></i>', array('class' => "btn btn-primary btn-xs", 'title' => 'Edit', 'data-toggle' => 'tooltip', 'data-placement' => 'top'));
}

function btn_update()
{
    return "<button data-toggle='tooltip' title=" . lang('update') . " data-placement='top' type='submit'  class='btn btn-xs btn-success'><i class='fa fa-check'></i></button>";
}

function btn_cancel($uri)
{
    return anchor($uri, '<i class="fa fa-times"></i>', array('class' => "btn btn-danger btn-xs", 'title' => lang('cancel'), 'data-toggle' => 'tooltip', 'data-placement' => 'top'));
}

function btn_edit_disable($uri)
{
    return anchor($uri, '<span class="fa fa-pencil-square-o"></span>', array('class' => "btn btn-primary btn-xs disabled", 'title' => 'Edit', 'data-toggle' => 'tooltip', 'data-placement' => 'top'));
}

function btn_edit_modal($uri)
{
    return anchor($uri, '<span class="fa fa-pencil-square-o"></span>', array('class' => "btn btn-primary btn-xs", 'title' => 'Edit', 'data-toggle' => 'tooltip', 'data-placement' => 'top', 'data-toggle' => 'modal', 'data-target' => '#myModal'));
}


function btn_banned_modal($uri)
{
    return anchor($uri, '<span class="fa fa-close"></span>', array('class' => "btn btn-danger btn-xs", 'title' => 'Edit', 'data-toggle' => 'tooltip', 'data-placement' => 'top', 'data-toggle' => 'modal', 'data-target' => '#myModal'));
}

function btn_delete($uri, $text = null, $icon = null)
{
    $icons = '<i class="fa fa-trash-o"></i>';
    $title = lang('delete');
    $btn = 'btn';
    if (!empty($text) && empty($icon)) {
        $icons = '';
        $title = $text;
        $btn = 'text';
    }
    if (!empty($icon) && empty($text)) {
        $title = '';
    }
    return anchor($uri, $icons . ' ' . $title, array(
        'class' => "btn $btn-danger btn-xs deleteBtn",
        'title' => $text,
        'data-toggle' => 'tooltip',
        'data-placement' => 'top',
        'onclick' => "return confirm('" . lang('delete_alert') . "');"
    ));
}

function btn_delete_disable($uri)
{
    return anchor($uri, '<i class="fa fa-trash-o"></i>', array(
        'class' => "btn btn-danger btn-xs disabled",
        'title' => 'Delete',
        'data-toggle' => 'tooltip',
        'data-placement' => 'top',
        'onclick' => "return confirm('You are about to delete a record. This cannot be undone. Are you sure?');"
    ));
}

function btn_active($uri)
{
    return anchor($uri, '<i class="fa fa-check"></i>', array(
        'class' => "btn btn-success btn-xs",
        'title' => 'Active',
        'data-toggle' => 'tooltip',
        'data-placement' => 'top',
        'onclick' => "return confirm('You are about to active new sesion . This cannot be undone. Are you sure?');"
    ));
}

function btn_print()
{
    return anchor('', '<span class="glyphicon glyphicon-print"></i></span>', array('class' => "btn btn-primary btn-xs", 'title' => 'Print', 'data-toggle' => 'tooltip', 'data-placement' => 'top', 'onclick' => 'printDiv("printableArea")'));
}

function btn_atndc_print()
{
    return anchor('', '<span class="glyphicon glyphicon-print"></i></span>', array('class' => "btn btn-customs btn-xs", 'title' => 'Print', 'data-toggle' => 'tooltip', 'data-placement' => 'top', 'onclick' => 'printDiv("printableArea")'));
}

function btn_pdf($uri)
{
    return anchor($uri, '<span <i class="fa fa-file-pdf-o"></i></span>', array('class' => "btn btn-info btn-xs", 'data-toggle' => 'tooltip', 'data-placement' => 'top', 'title' => 'PDF'));
}

function btn_make_pdf($uri)
{
    return anchor($uri, '<span <i class="fa fa-file-pdf-o""></i></span>', array('class' => "btn btn-primary btn-xs", 'data-toggle' => 'tooltip', 'data-placement' => 'top', 'title' => 'Generate&nbsp;PDF'));
}

function btn_excel($uri)
{
    return anchor($uri, '<span <i class="fa fa-file-excel-o"></i></span>', array('class' => "btn btn-primary btn-xs", 'data-toggle' => 'tooltip', 'data-placement' => 'top', 'title' => 'Excel'));
}

function btn_view($uri)
{
    return anchor($uri, '<span class="fa fa-list-alt"></span>', array('class' => "btn btn-info btn-xs", 'data-toggle' => 'tooltip', 'data-placement' => 'top', 'title' => 'View'));
}

function btn_view_modal($uri)
{
    return anchor($uri, '<span class="fa fa-list-alt"></span>', array('class' => "btn btn-info btn-xs", 'title' => 'View', 'data-toggle' => 'modal', 'data-target' => '#myModal_lg'));
}

function btn_save($uri)
{
    return anchor($uri, '<span <i class="fa fa-plus-circle"></i></span>', array('class' => "btn btn-success btn-xs", 'title' => 'Save', 'data-toggle' => 'tooltip', 'data-placement' => 'top'));
}

function btn_add()
{
    return "<button type='submit' name='add' value='1' class='btn btn-info'>" . lang('add') . "</button>";
}

function btn_publish($uri)
{
    return anchor($uri, '<i class="fa fa-check"></i>', array(
        'class' => "btn btn-success btn-xs",
        'title' => lang('click_to_published'),
        'data-toggle' => 'tooltip',
        'data-placement' => 'top',
        'onclick' => "return confirm('You are about to unpublish this data. Are you sure?');"
    ));
}

function btn_unpublish($uri)
{
    return anchor($uri, '<i class="fa fa-times"></i>', array(
        'class' => "btn btn-danger btn-xs",
        'title' => lang('click_to_unpublished'),
        'data-toggle' => 'tooltip',
        'data-placement' => 'top',
        'onclick' => "return confirm('You are about to publish this data. Are you sure?');"
    ));
}

function btn_approve($uri)
{
    return anchor($uri, '<i class="fa fa-times"></i>', array(
        'class' => "btn btn-danger btn-xs",
        'title' => 'Click to Reject',
        'data-toggle' => 'tooltip',
        'data-placement' => 'top',
        'onclick' => "return confirm('You are about to unpublish this data. Are you sure?');"
    ));
}

function btn_reject($uri)
{
    return anchor($uri, '<i class="fa fa-check"></i>', array(
        'class' => "btn btn-success btn-xs",
        'title' => 'Click to Approve',
        'data-toggle' => 'tooltip',
        'data-placement' => 'top',
        'onclick' => "return confirm('You are about to publish this data. Are you sure?');"
    ));
}

if (!function_exists('mb_convert_encoding')) {

    function mb_convert_encoding($string, $to, $from)
    {
        return $string;
    }
}

if (!function_exists('mb_list_encodings')) {

    function mb_list_encodings()
    {
        return array('UTF-8');
    }
}
if (!function_exists('mb_strtolower')) {

    function mb_strtolower($string)
    {
        // convert to lowercase and remove all non-ASCII characters from the string (leaving accented characters)
        $string = strtolower(preg_replace('/[^a-zA-Z0-9\s]/', '', $string));
        return $string;
    }
}


function slug_it($str, $options = array())
{
    // Make sure string is in UTF-8 and strip invalid UTF-8 characters
    $str = mb_convert_encoding((string)$str, 'UTF-8', mb_list_encodings());
    $defaults = array(
        'delimiter' => '_',
        'limit' => null,
        'lowercase' => true,
        'replacements' => array(
            '
            /\b(ѓ)\b/i' => 'gj',
            '/\b(ч)\b/i' => 'ch',
            '/\b(ш)\b/i' => 'sh',
            '/\b(љ)\b/i' => 'lj'
        ),
        'transliterate' => true
    );
    // Merge options
    if (!is_array($options)) {
        $options = array($options);
    }
    $options = array_merge($defaults, $options);
    $char_map = array(
        // Latin
        'À' => 'A',
        'Á' => 'A',
        'Â' => 'A',
        'Ã' => 'A',
        'Ä' => 'A',
        'Å' => 'A',
        'Æ' => 'AE',
        'Ç' => 'C',
        'È' => 'E',
        'É' => 'E',
        'Ê' => 'E',
        'Ë' => 'E',
        'Ì' => 'I',
        'Í' => 'I',
        'Î' => 'I',
        'Ï' => 'I',
        'Ð' => 'D',
        'Ñ' => 'N',
        'Ò' => 'O',
        'Ó' => 'O',
        'Ô' => 'O',
        'Õ' => 'O',
        'Ö' => 'O',
        'Ő' => 'O',
        'Ø' => 'O',
        'Ù' => 'U',
        'Ú' => 'U',
        'Û' => 'U',
        'Ü' => 'U',
        'Ű' => 'U',
        'Ý' => 'Y',
        'Þ' => 'TH',
        'ß' => 'ss',
        'à' => 'a',
        'á' => 'a',
        'â' => 'a',
        'ã' => 'a',
        'ä' => 'a',
        'å' => 'a',
        'æ' => 'ae',
        'ç' => 'c',
        'è' => 'e',
        'é' => 'e',
        'ê' => 'e',
        'ë' => 'e',
        'ì' => 'i',
        'í' => 'i',
        'î' => 'i',
        'ï' => 'i',
        'ð' => 'd',
        'ñ' => 'n',
        'ò' => 'o',
        'ó' => 'o',
        'ô' => 'o',
        'õ' => 'o',
        'ö' => 'o',
        'ő' => 'o',
        'ø' => 'o',
        'ù' => 'u',
        'ú' => 'u',
        'û' => 'u',
        'ü' => 'u',
        'ű' => 'u',
        'ý' => 'y',
        'þ' => 'th',
        'ÿ' => 'y',
        // Latin symbols
        '©' => '(c)',
        // Greek
        'Α' => 'A',
        'Β' => 'B',
        'Γ' => 'G',
        'Δ' => 'D',
        'Ε' => 'E',
        'Ζ' => 'Z',
        'Η' => 'H',
        'Θ' => '8',
        'Ι' => 'I',
        'Κ' => 'K',
        'Λ' => 'L',
        'Μ' => 'M',
        'Ν' => 'N',
        'Ξ' => '3',
        'Ο' => 'O',
        'Π' => 'P',
        'Ρ' => 'R',
        'Σ' => 'S',
        'Τ' => 'T',
        'Υ' => 'Y',
        'Φ' => 'F',
        'Χ' => 'X',
        'Ψ' => 'PS',
        'Ω' => 'W',
        'Ά' => 'A',
        'Έ' => 'E',
        'Ί' => 'I',
        'Ό' => 'O',
        'Ύ' => 'Y',
        'Ή' => 'H',
        'Ώ' => 'W',
        'Ϊ' => 'I',
        'Ϋ' => 'Y',
        'α' => 'a',
        'β' => 'b',
        'γ' => 'g',
        'δ' => 'd',
        'ε' => 'e',
        'ζ' => 'z',
        'η' => 'h',
        'θ' => '8',
        'ι' => 'i',
        'κ' => 'k',
        'λ' => 'l',
        'μ' => 'm',
        'ν' => 'n',
        'ξ' => '3',
        'ο' => 'o',
        'π' => 'p',
        'ρ' => 'r',
        'σ' => 's',
        'τ' => 't',
        'υ' => 'y',
        'φ' => 'f',
        'χ' => 'x',
        'ψ' => 'ps',
        'ω' => 'w',
        'ά' => 'a',
        'έ' => 'e',
        'ί' => 'i',
        'ό' => 'o',
        'ύ' => 'y',
        'ή' => 'h',
        'ώ' => 'w',
        'ς' => 's',
        'ϊ' => 'i',
        'ΰ' => 'y',
        'ϋ' => 'y',
        'ΐ' => 'i',
        // Turkish
        'Ş' => 'S',
        'İ' => 'I',
        'Ç' => 'C',
        'Ü' => 'U',
        'Ö' => 'O',
        'Ğ' => 'G',
        'ş' => 's',
        'ı' => 'i',
        'ç' => 'c',
        'ü' => 'u',
        'ö' => 'o',
        'ğ' => 'g',
        // Russian
        'А' => 'A',
        'Б' => 'B',
        'В' => 'V',
        'Г' => 'G',
        'Д' => 'D',
        'Е' => 'E',
        'Ё' => 'Yo',
        'Ж' => 'Zh',
        'З' => 'Z',
        'И' => 'I',
        'Й' => 'J',
        'К' => 'K',
        'Л' => 'L',
        'М' => 'M',
        'Н' => 'N',
        'О' => 'O',
        'П' => 'P',
        'Р' => 'R',
        'С' => 'S',
        'Т' => 'T',
        'У' => 'U',
        'Ф' => 'F',
        'Х' => 'H',
        'Ц' => 'C',
        'Ч' => 'Ch',
        'Ш' => 'Sh',
        'Щ' => 'Sh',
        'Ъ' => '',
        'Ы' => 'Y',
        'Ь' => '',
        'Э' => 'E',
        'Ю' => 'Yu',
        'Я' => 'Ya',
        'а' => 'a',
        'б' => 'b',
        'в' => 'v',
        'г' => 'g',
        'д' => 'd',
        'е' => 'e',
        'ё' => 'yo',
        'ж' => 'zh',
        'з' => 'z',
        'и' => 'i',
        'й' => 'j',
        'к' => 'k',
        'л' => 'l',
        'м' => 'm',
        'н' => 'n',
        'о' => 'o',
        'п' => 'p',
        'р' => 'r',
        'с' => 's',
        'т' => 't',
        'у' => 'u',
        'ф' => 'f',
        'х' => 'h',
        'ц' => 'c',
        'ч' => 'ch',
        'ш' => 'sh',
        'щ' => 'sh',
        'ъ' => '',
        'ы' => 'y',
        'ь' => '',
        'э' => 'e',
        'ю' => 'yu',
        'я' => 'ya',
        // Ukrainian
        'Є' => 'Ye',
        'І' => 'I',
        'Ї' => 'Yi',
        'Ґ' => 'G',
        'є' => 'ye',
        'і' => 'i',
        'ї' => 'yi',
        'ґ' => 'g',
        // Czech
        'Č' => 'C',
        'Ď' => 'D',
        'Ě' => 'E',
        'Ň' => 'N',
        'Ř' => 'R',
        'Š' => 'S',
        'Ť' => 'T',
        'Ů' => 'U',
        'Ž' => 'Z',
        'č' => 'c',
        'ď' => 'd',
        'ě' => 'e',
        'ň' => 'n',
        'ř' => 'r',
        'š' => 's',
        'ť' => 't',
        'ů' => 'u',
        'ž' => 'z',
        // Polish
        'Ą' => 'A',
        'Ć' => 'C',
        'Ę' => 'e',
        'Ł' => 'L',
        'Ń' => 'N',
        'Ó' => 'o',
        'Ś' => 'S',
        'Ź' => 'Z',
        'Ż' => 'Z',
        'ą' => 'a',
        'ć' => 'c',
        'ę' => 'e',
        'ł' => 'l',
        'ń' => 'n',
        'ó' => 'o',
        'ś' => 's',
        'ź' => 'z',
        'ż' => 'z',
        // Latvian
        'Ā' => 'A',
        'Č' => 'C',
        'Ē' => 'E',
        'Ģ' => 'G',
        'Ī' => 'i',
        'Ķ' => 'k',
        'Ļ' => 'L',
        'Ņ' => 'N',
        'Š' => 'S',
        'Ū' => 'u',
        'Ž' => 'Z',
        'ā' => 'a',
        'č' => 'c',
        'ē' => 'e',
        'ģ' => 'g',
        'ī' => 'i',
        'ķ' => 'k',
        'ļ' => 'l',
        'ņ' => 'n',
        'š' => 's',
        'ū' => 'u',
        'ž' => 'z',
    );

    // Make custom replacements
    $str = preg_replace(array_keys($options['replacements']), $options['replacements'], $str);
    // Transliterate characters to ASCII
    if ($options['transliterate']) {
        $str = str_replace(array_keys($char_map), $char_map, $str);
    }
    // Replace non-alphanumeric characters with our delimiter
    $str = preg_replace('/[^\p{L}\p{Nd}]+/u', $options['delimiter'], $str);
    // Remove duplicate delimiters
    $str = preg_replace('/(' . preg_quote($options['delimiter'], '/') . '){2,}/', '$1', $str);
    // Truncate slug to max. characters
    $str = mb_substr($str, 0, ($options['limit'] ? $options['limit'] : mb_strlen($str, 'UTF-8')), 'UTF-8');
    // Remove delimiter from ends
    $str = trim($str, $options['delimiter']);
    return $options['lowercase'] ? mb_strtolower($str, 'UTF-8') : $str;
}

function display_money($value, $currency = false, $decimal = 2)
{
    if (!empty(config_item('decimal_separator'))) {
        $decimal = config_item('decimal_separator');
    }
    switch (config_item('money_format')) {
        case 1:
            $value = number_format($value, $decimal, '.', ',');
            break;
        case 2:
            $value = number_format($value, $decimal, ',', '.');
            break;
        case 3:
            $value = number_format($value, $decimal, '.', '');
            break;
        case 4:
            $value = number_format($value, $decimal, ',', '');
            break;
        case 5:
            $value = number_format($value, $decimal, ".", "'");
            break;
        case 6:
            $value = number_format($value, $decimal, ".", " ");
            break;
        case 7:
            $value = number_format($value, $decimal, ",", " ");
            break;
        case 8:
            $value = number_format($value, $decimal, "'", " ");
            break;
        default:
            $value = number_format($value, $decimal, '.', ',');
            break;
    }
    switch (config_item('currency_position')) {
        case 1:
            $return = $currency . ' ' . $value;
            break;
        case 2:
            $return = $value . ' ' . $currency;
            break;
        case false:
            $return = $value;
            break;
        default:
            $return = $currency . ' ' . $value;
            break;
    }

    return $return;
}

function display_time($value, $no_str = null)
{
    if (!empty($no_str)) {
        $time = $value;
    } else {
        $time = strtotime($value);
    }
    return date(config_item('time_format'), $time);
}

function display_date($value)
{
    return strftime(config_item('date_format'), strtotime($value));
}

function display_datetime($value, $no_str = null)
{
    if (!empty($no_str)) {
        $datetime = $value;
    } else {
        $datetime = strtotime($value);
    }
    return strftime(config_item('date_format'), $datetime) . ' ' . date(config_item('time_format'), $datetime);
}

function custom_form_Fields($id, $edit_id = null, $col_sm = null)
{
    $CI = &get_instance();
    $all_field = $CI->db->where(array('form_id' => $id, 'status' => 'active'))->get('tbl_custom_field')->result();
    $form = $CI->db->where('form_id', $id)->get('tbl_form')->row();
    $table = $form->tbl_name;
    $filed_id = $form->table_id;
    $html = null;

    if (!empty($all_field)) {
        foreach ($all_field as $v_fileds) {
            if (!empty($v_fileds->visible_for_admin) && empty(client())) {
                if (!empty(admin())) {
                    $name = slug_it($v_fileds->field_label);
                    if (!empty($edit_id)) {
                        $showValue = $CI->db->where($filed_id, $edit_id)->get($table)->row($name);
                    }
                    if (!empty($showValue)) {
                        $value = $showValue;
                    } else {
                        $val = json_decode($v_fileds->default_value);
                        $value = $val[0];
                    }
                    if (!empty($col_sm)) {
                        $col = 'col-lg-2';
                    } else {
                        $col = 'col-lg-3';
                    }
                    if ($v_fileds->required == 'on') {
                        $required = 'required';
                        $l_required = '<span class="required">*</span>';
                    } else {
                        $required = null;
                        $l_required = null;
                    }
                    if (!empty($v_fileds->help_text)) {
                        $help_text = '<i title="' . $v_fileds->help_text . '" class="fa fa-question-circle" data-toggle="tooltip" data-placement="top"></i>';
                    } else {
                        $help_text = null;
                    }

                    if ($v_fileds->field_type == 'text' && $v_fileds->status == 'active') {

                        $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">
                <input type="text" name="' . $name . '" class="form-control" ' . $required . ' value="' . $value . '">
                </div>
                </div>';
                    }
                    if ($v_fileds->field_type == 'email' && $v_fileds->status == 'active') {

                        $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">
                <input type="email" name="' . $name . '" class="form-control" ' . $required . ' value="' . $value . '">
                </div>
                </div>';
                    }
                    if ($v_fileds->field_type == 'textarea' && $v_fileds->status == 'active') {

                        $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">
                <textarea name="' . $name . '" class="form-control" ' . $required . '>' . $value . '</textarea>
                </div>
                </div>';
                    }
                    if ($v_fileds->field_type == 'dropdown' && $v_fileds->status == 'active') {

                        $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">
                <select name="' . $name . '" class="form-control select_box" style="width:100%" ' . $required . '>
                ' . dropdownField($v_fileds->default_value, $value) . '

                </select>
                </div>
                </div>';
                    }
                    if ($v_fileds->field_type == 'date' && $v_fileds->status == 'active') {

                        $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">
                <div class="input-group">
                <input type="text" name="' . $name . '" class="form-control datepicker" value="' . (!empty($value) ? $value : date('Y-m-d')) . '">
                <div class="input-group-addon">
                <a href="#"><i class="fa fa-calendar"></i></a>
                </div>
                </div>
                </div>
                </div>';
                    }
                    if ($v_fileds->field_type == 'checkbox' && $v_fileds->status == 'active') {
                        $vals = json_decode($v_fileds->default_value);
                        $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">';
                        foreach (json_decode($v_fileds->default_value) as $checkV) {
                            $html .= '<div class="checkbox c-checkbox">
                   <label class="needsclick">
                   <input type="checkbox" name="' . $name . '" ' . (!empty($value) && $value == 'on' ? 'checked' : $value = $checkV) . ' ' . $required . '>
                   <span class="fa fa-check"></span>' . $checkV . '
                   </label>
                </div>';
                        }
                        $html .= '</div></div>';
                    }
                    if ($v_fileds->field_type == 'numeric' && $v_fileds->status == 'active') {

                        $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">
                <input type="number" name="' . $name . '" class="form-control" ' . $required . ' value="' . $value . '">
                </div>
                </div>';
                    }
                }
            } else if (!empty($v_fileds->visible_for_client) && !empty(client())) {
                $name = slug_it($v_fileds->field_label);
                if (!empty($edit_id)) {
                    $showValue = $CI->db->where($filed_id, $edit_id)->get($table)->row($name);
                }
                if (!empty($showValue)) {
                    $value = $showValue;
                } else {
                    $val = json_decode($v_fileds->default_value);
                    $value = $val[0];
                }
                if (!empty($col_sm)) {
                    $col = 'col-lg-2';
                } else {
                    $col = 'col-lg-3';
                }
                if ($v_fileds->required == 'on') {
                    $required = 'required';
                    $l_required = '<span class="required">*</span>';
                } else {
                    $required = null;
                    $l_required = null;
                }
                if (!empty($v_fileds->help_text)) {
                    $help_text = '<i title="' . $v_fileds->help_text . '" class="fa fa-question-circle" data-toggle="tooltip" data-placement="top"></i>';
                } else {
                    $help_text = null;
                }

                if ($v_fileds->field_type == 'text' && $v_fileds->status == 'active') {

                    $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">
                <input type="text" name="' . $name . '" class="form-control" ' . $required . ' value="' . $value . '">
                </div>
                </div>';
                }
                if ($v_fileds->field_type == 'email' && $v_fileds->status == 'active') {

                    $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">
                <input type="email" name="' . $name . '" class="form-control" ' . $required . ' value="' . $value . '">
                </div>
                </div>';
                }
                if ($v_fileds->field_type == 'textarea' && $v_fileds->status == 'active') {

                    $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">
                <textarea name="' . $name . '" class="form-control" ' . $required . '>' . $value . '</textarea>
                </div>
                </div>';
                }
                if ($v_fileds->field_type == 'dropdown' && $v_fileds->status == 'active') {

                    $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">
                <select name="' . $name . '" class="form-control select_box" style="width:100%" ' . $required . '>
                ' . dropdownField($v_fileds->default_value, $value) . '

                </select>
                </div>
                </div>';
                }
                if ($v_fileds->field_type == 'date' && $v_fileds->status == 'active') {

                    $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">
                <div class="input-group">
                <input type="text" name="' . $name . '" class="form-control datepicker" value="' . (!empty($value) ? $value : date('Y-m-d')) . '">
                <div class="input-group-addon">
                <a href="#"><i class="fa fa-calendar"></i></a>
                </div>
                </div>
                </div>
                </div>';
                }
                if ($v_fileds->field_type == 'checkbox' && $v_fileds->status == 'active') {
                    $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">';
                    foreach (json_decode($v_fileds->default_value) as $checkV) {
                        $html .= '<div class="checkbox c-checkbox">
                   <label class="needsclick">
                   <input type="checkbox" name="' . $checkV . '" ' . (!empty($value) && $value == 'on' ? 'checked' : $value = $checkV) . ' ' . $required . '>
                   <span class="fa fa-check"></span>' . $checkV . '
                   </label>
                </div>';
                    }
                    $html .= '</div></div>';
                }
                if ($v_fileds->field_type == 'numeric' && $v_fileds->status == 'active') {

                    $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">
                <input type="number" name="' . $name . '" class="form-control" ' . $required . ' value="' . $value . '">
                </div>
                </div>';
                }
            } else if (empty(client())) {
                $name = slug_it($v_fileds->field_label);
                if (!empty($edit_id)) {
                    $showValue = $CI->db->where($filed_id, $edit_id)->get($table)->row($name);
                }
                if (!empty($showValue)) {
                    $value = $showValue;
                } else {
                    $val = json_decode($v_fileds->default_value);
                    $value = $val[0];
                }
                if (!empty($col_sm)) {
                    $col = 'col-lg-2';
                } else {
                    $col = 'col-lg-3';
                }
                if ($v_fileds->required == 'on') {
                    $required = 'required';
                    $l_required = '<span class="required">*</span>';
                } else {
                    $required = null;
                    $l_required = null;
                }
                if (!empty($v_fileds->help_text)) {
                    $help_text = '<i title="' . $v_fileds->help_text . '" class="fa fa-question-circle" data-toggle="tooltip" data-placement="top"></i>';
                } else {
                    $help_text = null;
                }

                if ($v_fileds->field_type == 'text' && $v_fileds->status == 'active') {

                    $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">
                <input type="text" name="' . $name . '" class="form-control" ' . $required . ' value="' . $value . '">
                </div>
                </div>';
                }
                if ($v_fileds->field_type == 'textarea' && $v_fileds->status == 'active') {

                    $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">
                <textarea name="' . $name . '" class="form-control" ' . $required . '>' . $value . '</textarea>
                </div>
                </div>';
                }
                if ($v_fileds->field_type == 'dropdown' && $v_fileds->status == 'active') {

                    $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">
                <select name="' . $name . '" class="form-control select_box" style="width:100%" ' . $required . '>
                ' . dropdownField($v_fileds->default_value, $value) . '

                </select>
                </div>
                </div>';
                }
                if ($v_fileds->field_type == 'date' && $v_fileds->status == 'active') {

                    $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">
                <div class="input-group">
                <input type="text" name="' . $name . '" class="form-control datepicker" value="' . (!empty($value) ? $value : date('Y-m-d')) . '">
                <div class="input-group-addon">
                <a href="#"><i class="fa fa-calendar"></i></a>
                </div>
                </div>
                </div>
                </div>';
                }
                if ($v_fileds->field_type == 'checkbox' && $v_fileds->status == 'active') {
                    $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">';
                    foreach (json_decode($v_fileds->default_value) as $checkV) {
                        $hh = json_decode($value);
                        $checked = ' ';
                        if (!empty($hh) && in_array($checkV, $hh)) {
                            $checked = 'checked';
                        }

                        $html .= '<div class="checkbox c-checkbox">
                   <label class="needsclick">
                   <input type="checkbox" value="' . $checkV . '" name="' . $name . '[]" ' . $checked . ' ' . $required . '>
                   <span class="fa fa-check"></span>' . $checkV . '
                   </label>
                </div>';
                    }
                    $html .= '</div></div>';
                }
                if ($v_fileds->field_type == 'numeric' && $v_fileds->status == 'active') {

                    $html .= '<div class="form-group">
                <label class="' . $col . ' control-label">' . $v_fileds->field_label . ' ' . $l_required . '  ' . $help_text . '</label>
                <div class="col-lg-5">
                <input type="number" name="' . $name . '" class="form-control" ' . $required . ' value="' . $value . '">
                </div>
                </div>';
                }
            }
        }
    }
    return $html;
}

function get_permission($colL, $col, $permission_user, $permissionL = null, $text = null)
{
    $CI = &get_instance();
    if (empty($text)) {
        $text = lang('permission');
    }

    $allow_permission = config_item('allow_custom_permission');

    $html = '';
    $html .= '<div class="form-group">
        <label class="col-lg-' . $colL . ' control-label">' . $text . '</label>
          <div class="col-lg-' . $col . '">
            <div class="checkbox c-radio needsclick everyone">
                <label class="needsclick">
    <input type="radio" name="permission" value="everyone"';
    if (!empty($permissionL) && $permissionL == 'all') {
        $html .= ' checked';
    } elseif (empty($allow_permission) && empty($permissionL)) {
        $html .= ' checked';
    }
    $html .= '> <span class="fa fa-circle"></span>' . lang('everyone') . '
                    <i title="' . lang('permission_for_all') . '" class="fa fa-question-circle" data-toggle="tooltip" data-placement="top"></i>
                </label>
            </div>';

    $html .= '<div class="checkbox c-radio needsclick">
                <label class="needsclick">
                    <input type="radio" name="permission" value="custom_permission"';
    if (!empty($permissionL) && $permissionL != 'all') {
        $html .= ' checked';
    } elseif (!empty($allow_permission) && empty($permissionL)) {
        $html .= ' checked';
    }
    $html .= '> <span class="fa fa-circle"></span>' . lang('custom_permission') . '
                    <i title="' . lang('permission_for_customization') . '" class="fa fa-question-circle" data-toggle="tooltip" data-placement="top"></i>
                </label>
            </div>
        </div>
    </div>';

    if (!empty($permissionL) && $permissionL != 'all') {
        $user_id = json_decode($permissionL, true);
    }

    $html .= '<div class="form-group ';
    if (!empty($permissionL) && $permissionL != 'all') {
        $html .= 'show';
    } elseif (!empty($allow_permission) && empty($permissionL)) {
        $html .= 'show';
    }
    $html .= '" id="permission_user">
        <label class="col-sm-' . $colL . ' control-label">' . lang('select') . ' ' . lang('users') . '<span class="required">*</span></label>
        <div class="col-lg-' . $col . '">
            <input type="text" id="myInput" class="form-control m-b" placeholder="Search user...">
            <div id="myUL" style="display: none;">';

    if (!empty($permission_user)) {
        foreach ($permission_user as $v_user) {
            if ($v_user->role_id == 1) {
                $disable = true;
                $role = '<strong class="badge btn-danger">' . lang('admin') . '</strong>';
            } else {
                $disable = false;
                $role = '<strong class="badge btn-primary">' . lang('staff') . '</strong>';
            }

            $html .= '<section class="user-section">';
            $html .= '<div class="checkbox c-checkbox needsclick">
                <label class="needsclick">
                    <input class="needsclick assigned_to_modal" type="checkbox" name="assigned_to[]" value="' . $v_user->user_id . '"';

            if (!empty($permissionL) && $permissionL != 'all' && array_key_exists($v_user->user_id, $user_id)) {
                $html .= ' checked';
            } elseif (!empty($allow_permission) && empty($permissionL) && my_id() == $v_user->user_id) {
                $html .= ' checked';
            }

            $html .= '> <span class="fa fa-check"></span>' . $v_user->username . ' ' . $role . '
                </label>
            </div>';

            $showClass = '';
            if (!empty($permissionL) && $permissionL != 'all' && array_key_exists($v_user->user_id, $user_id)) {
                $showClass = 'show';
            } elseif (!empty($allow_permission) && empty($permissionL) && my_id() == $v_user->user_id) {
                $showClass = 'show';
            }

            $html .= '<div class="action_1 p ' . $showClass . '" id="action_1' . $v_user->user_id . '">';

            // View (always checked, hidden field too)
            $html .= '<label class="checkbox-inline c-checkbox">
                <input id="' . $v_user->user_id . '" checked type="checkbox" name="action_1' . $v_user->user_id . '[]" disabled value="view">
                <span class="fa fa-check"></span>' . lang('can') . ' ' . lang('view') . '
            </label>';

            // Edit
            $checkedEdit = '';
            if (!empty($permissionL) && $permissionL != 'all') {
                if (isset($user_id[$v_user->user_id]) && in_array('edit', $user_id[$v_user->user_id])) {
                    $checkedEdit = 'checked';
                }
            } elseif (!empty($allow_permission) && empty($permissionL) && my_id() == $v_user->user_id) {
                $checkedEdit = 'checked';
            }

            $html .= '<label class="checkbox-inline c-checkbox">
                <input ' . ($disable ? 'disabled checked' : '') . ' id="' . $v_user->user_id . '" type="checkbox" name="action_' . $v_user->user_id . '[]" value="edit" ' . $checkedEdit . '>
                <span class="fa fa-check"></span>' . lang('can') . ' ' . lang('edit') . '
            </label>';

            // Delete
            $checkedDelete = '';
            if (!empty($permissionL) && $permissionL != 'all') {
                if (isset($user_id[$v_user->user_id]) && in_array('delete', $user_id[$v_user->user_id])) {
                    $checkedDelete = 'checked';
                }
            } elseif (!empty($allow_permission) && empty($permissionL) && my_id() == $v_user->user_id) {
                $checkedDelete = 'checked';
            }

            $html .= '<label class="checkbox-inline c-checkbox">
                <input ' . ($disable ? 'disabled checked' : '') . ' id="' . $v_user->user_id . '" type="checkbox" name="action_' . $v_user->user_id . '[]" value="delete" ' . $checkedDelete . '>
                <span class="fa fa-check"></span>' . lang('can') . ' ' . lang('delete') . '
            </label>';

            $html .= '<input id="' . $v_user->user_id . '" type="hidden" name="action_' . $v_user->user_id . '[]" value="view">
            </div>'; // action_1

            $html .= '</section>';
        }
    }

    $html .= '</div></div></div>';

    // JavaScript: user filter
    $html .= '<script>
        document.addEventListener("DOMContentLoaded", function () {
            const input = document.getElementById("myInput");
            const sections = document.querySelectorAll("#myUL .user-section");

            input.addEventListener("input", function () {
                const filter = this.value.toLowerCase();
                sections.forEach(function (section) {
                    const text = section.textContent.toLowerCase();
                    section.style.display = text.includes(filter) ? "" : "none";
                });
            });
        });
    </script>';

    return $html;
}



function get_permission_modal($colL, $col, $permission_user, $permissionL = null, $text = null)
{
    if (empty($text)) {
        $text = lang('permission');
    }
    $allow_permission = config_item('allow_custom_permission');

    $html = '';
    $html .= '<div class="form-group">
                <label class="col-lg-' . $colL . ' control-label">' . $text . '</label>
                <div class="col-lg-' . $col . '">
                <div class="checkbox c-radio needsclick"><label class="needsclick">
                <input class="permission_user_modal" type="radio" name="permission" value="everyone"';
    if (!empty($permissionL) && $permissionL == 'all') {
        $html .= 'checked';
    } elseif (empty($allow_permission) && empty($permissionL)) {
        $html .= 'checked';
    }

    $html .= ' ><span class="fa fa-circle"></span>' . lang('everyone') . '<i title="' . lang('permission_for_all') . '" class="fa fa-question-circle" data-toggle="tooltip data-placement="top"></i></label></div>';

    $html .= '<div class="form-group">
    <input type="text" id="userSearchInput" class="form-control" placeholder="Search user...">
</div>';
    if (!empty($permissionL) && $permissionL != 'all') {
        $html .= 'checked';
    } elseif (!empty($allow_permission) && empty($permissionL)) {
        $html .= 'checked';
    }
    $html .= ' ><span class="fa fa-circle"></span>' . lang('custom_permission') . '<i title="' . lang('permission_for_customization') . '" class="fa fa-question-circle" data-toggle="tooltip data-placement="top"></i></label></div>';
    $html .= '</div></div>';
    if (!empty($permissionL) && $permissionL != 'all') {
        $user_id = json_decode($permissionL, true);
    }
    $html .= '<div class="form-group ';
    if (!empty($permissionL) && $permissionL != 'all') {
        $html .= 'show';
    } elseif (!empty($allow_permission) && empty($permissionL)) {
        $html .= 'show';
    }
    $html .= '" id="permission_user_modal"><label for="field-1" class="col-sm-' . $colL . ' control-label">' . lang('select') . ' ' . lang('users') . '<span class="required">*</span></label>
<div class="col-lg-' . $col . '">';
    if (!empty($permission_user)) {
        foreach ($permission_user as $key => $v_user) {
            if ($v_user->role_id == 1) {
                $disable = true;
                $role = '<strong class="badge btn-danger">' . lang('admin') . '</strong>';
            } else {
                $disable = false;
                $role = '<strong class="badge btn-primary">' . lang('staff') . '</strong>';
            }
            $html .= '<div class="checkbox c-checkbox needsclick"><label class="needsclick">
                <input class="needsclick assigned_to_modal" type="checkbox" name="assigned_to[]" value="' . $v_user->user_id . '"';
            if (!empty($permissionL) && $permissionL != 'all') {
                if (array_key_exists($v_user->user_id, $user_id)) {
                    $html .= 'checked';
                }
            } elseif (!empty($allow_permission) && empty($permissionL)) {
                if (my_id() == $v_user->user_id) {
                    $html .= 'checked';
                }
            }
            $html .= ' ><span class="fa fa-check"></span>' . $v_user->username . ' ' . $role . ' </label></div>
            <div class="action_modal p ';
            if (!empty($permissionL) && $permissionL != 'all') {
                if (array_key_exists($v_user->user_id, $user_id)) {
                    $html .= 'show';
                }
            } elseif (!empty($allow_permission) && empty($permissionL)) {
                if (my_id() == $v_user->user_id) {
                    $html .= 'show';
                }
            }
            $html .= ' " id="action_u_modal_' . $v_user->user_id . '"><label class="checkbox-inline c-checkbox"><input id="' . $v_user->user_id . '" checked type="checkbox" name="action_' . $v_user->user_id . '[]" disabled value="view"> <span class="fa fa-check"></span>' . lang('can') . ' ' . lang('view') . '</label>';
            $html .= '<label class="checkbox-inline c-checkbox"><input ' . (!empty($disable) ? 'disabled' . ' ' . 'checked' : ' ') . ' id="' . $v_user->user_id . '"  type="checkbox" name="action_' . $v_user->user_id . '[]" value="edit"';
            if (!empty($permissionL) && $permissionL != 'all') {
                foreach ($user_id as $uid => $v_permission) {
                    if ($uid == $v_user->user_id) {
                        if (in_array('edit', $v_permission)) {
                            $html .= 'checked';
                        };
                    }
                }
            } elseif (!empty($allow_permission) && empty($permissionL)) {
                if (my_id() == $v_user->user_id) {
                    $html .= 'checked';
                }
            }
            $html .= '> <span class="fa fa-check"></span>' . lang('can') . ' ' . lang('edit') . '</label>';
            $html .= '<label class="checkbox-inline c-checkbox"><input ' . (!empty($disable) ? 'disabled' . ' ' . 'checked' : ' ') . ' id="' . $v_user->user_id . '"  type="checkbox" name="action_' . $v_user->user_id . '[]" value="delete"';
            if (!empty($permissionL) && $permissionL != 'all') {
                foreach ($user_id as $uid => $v_permission) {
                    if ($uid == $v_user->user_id) {
                        if (in_array('delete', $v_permission)) {
                            $html .= 'checked';
                        };
                    }
                }
            } elseif (!empty($allow_permission) && empty($permissionL)) {
                if (my_id() == $v_user->user_id) {
                    $html .= 'checked';
                }
            }
            $html .= '> <span class="fa fa-check"></span>' . lang('can') . ' ' . lang('delete') . '</label><input id="' . $v_user->user_id . '" type="hidden" name="action_' . $v_user->user_id . '[]" value="view"> </div>';
        }
    }
    $html .= '</div></div>';

    return $html;
}

function dropdownField($value, $editValue = null)
{
    $html = null;
    foreach (json_decode($value) as $optionValue) {
        $html .= '<option value="' . $optionValue . '" ' . (!empty($editValue) && $editValue == $optionValue ? "selected" : null) . '>' . $optionValue . '</option>';
    }
    return $html;
}

function save_custom_field($id, $edit_id = null)
{
    $CI = &get_instance();
    $CI->load->model('admin_model');

    $all_field = $CI->db->where(array('form_id' => $id, 'status' => 'active'))->get('tbl_custom_field')->result();
    $form = $CI->db->where('form_id', $id)->get('tbl_form')->row();
    $table = $form->tbl_name;
    $table_id = $form->table_id;
    $custom = array();
    if (!empty($all_field)) {
        foreach ($all_field as $v_fileds) {
            $name = slug_it($v_fileds->field_label);
            $post = $CI->input->post($name, true);
            if (is_array($post)) {
                $post = json_encode($post);
            }

            if (!empty($v_fileds->visible_for_admin) && empty(client())) {
                if (!empty(admin())) {
                    $custom[$name] = $post;
                }
            } else if (!empty($v_fileds->visible_for_client) && !empty(client())) {
                if (!empty(client())) {
                    $custom[$name] = $post;
                }
            } else if (empty(client())) {
                $custom[$name] = $post;
            }
        }

        $CI->admin_model->_table_name = $table; //table name
        $CI->admin_model->_primary_key = $table_id;
        $rr = $CI->admin_model->save($custom, $edit_id);
    }
}

function custom_form_label($id, $show_id)
{
    $CI = &get_instance();
    $CI->load->model('admin_model');
    $all_field = $CI->db->where(array('form_id' => $id, 'status' => 'active'))->get('tbl_custom_field')->result();
    $form = $CI->db->where('form_id', $id)->get('tbl_form')->row();
    $table = $form->tbl_name;
    $table_id = $form->table_id;

    $showValue = array();
    if (!empty($all_field)) {
        foreach ($all_field as $v_fileds) {
            if (!empty($v_fileds->visible_for_admin) && empty(client())) {
                if (!empty(admin())) {
                    $name = slug_it($v_fileds->field_label);
                    $showValue[$v_fileds->field_label] = $CI->db->where($table_id, $show_id)->get($table)->row($name);
                }
            } else if (!empty($v_fileds->visible_for_client) && !empty(client())) {
                if (!empty(client())) {
                    $name = slug_it($v_fileds->field_label);
                    $showValue[$v_fileds->field_label] = $CI->db->where($table_id, $show_id)->get($table)->row($name);
                }
            } else if (empty(client())) {
                $name = slug_it($v_fileds->field_label);
                $showValue[$v_fileds->field_label] = $CI->db->where($table_id, $show_id)->get($table)->row($name);
            }
        }
    }
    return $showValue;
}

function custom_form_table($id, $show_id)
{
    $CI = &get_instance();
    $CI->load->model('admin_model');
    $all_field = $CI->db->where(array('form_id' => $id, 'status' => 'active'))->get('tbl_custom_field')->result();
    $form = $CI->db->where('form_id', $id)->get('tbl_form')->row();
    $table = $form->tbl_name;
    $table_id = $form->table_id;

    $showValue = array();
    if (!empty($all_field)) {
        foreach ($all_field as $v_fileds) {
            if (!empty($v_fileds->visible_for_admin) && empty(client())) {
                if (!empty(admin())) {
                    if ($v_fileds->show_on_table == 'on') {
                        $name = slug_it($v_fileds->field_label);
                        $showValue[$v_fileds->field_label] = $CI->db->where($table_id, $show_id)->get($table)->row($name);
                    }
                }
            } else if (!empty($v_fileds->visible_for_client) && !empty(client())) {
                if (!empty(client())) {
                    if ($v_fileds->show_on_table == 'on') {
                        $name = slug_it($v_fileds->field_label);
                        $showValue[$v_fileds->field_label] = $CI->db->where($table_id, $show_id)->get($table)->row($name);
                    }
                }
            } else if (empty(client())) {
                if ($v_fileds->show_on_table == 'on') {
                    $name = slug_it($v_fileds->field_label);
                    $showValue[$v_fileds->field_label] = $CI->db->where($table_id, $show_id)->get($table)->row($name);
                }
            }
        }
    }
    return $showValue;
}

function custom_form_cron($id, $show_id)
{
    $CI = &get_instance();
    $CI->load->model('admin_model');
    $all_field = $CI->db->where(array('form_id' => $id, 'status' => 'active'))->get('tbl_custom_field')->result();
    $form = $CI->db->where('form_id', $id)->get('tbl_form')->row();
    $table = $form->tbl_name;
    $table_id = $form->table_id;

    $showValue = array();
    if (!empty($all_field)) {
        foreach ($all_field as $v_fileds) {
            if (!empty($v_fileds->visible_for_admin) && empty(client())) {
                if (!empty(admin())) {
                    $name = slug_it($v_fileds->field_label);
                    $showValue[$name] = $CI->db->where($table_id, $show_id)->get($table)->row($name);
                }
            } else if (!empty($v_fileds->visible_for_client) && !empty(client())) {
                if (!empty(client())) {
                    $name = slug_it($v_fileds->field_label);
                    $showValue[$name] = $CI->db->where($table_id, $show_id)->get($table)->row($name);
                }
            } else if (empty(client())) {
                $name = slug_it($v_fileds->field_label);
                $showValue[$name] = $CI->db->where($table_id, $show_id)->get($table)->row($name);
            }
        }
    }
    return $showValue;
}

function form_custom_fields($id)
{
    $cfields = array();

    $CI = &get_instance();
    $CI->load->model('admin_model');
    $all_field = $CI->db->where(array('form_id' => $id, 'status' => 'active'))->get('tbl_custom_field')->result();

    $form = $CI->db->where('form_id', $id)->get('tbl_form')->row();
    $table = $form->tbl_name;
    $table_id = $form->table_id;

    foreach ($all_field as $f) {

        $_field_object = new stdClass();
        $type = $f->field_type;

        $subtype = '';
        $className = 'form-control';

        if ($f->field_type == 'date') {
            $type = 'date';
        } elseif ($f->field_type == 'checkbox') {
            $type = 'checkbox';
            $className = '';
            //            if ($f['display_inline'] == 1) {
            $className .= 'form-inline-checkbox';
            //            }
        } elseif ($f->field_type == 'input') {
            $type = 'text';
        } elseif ($f->field_type == 'email') {
            $type = 'text';
        } elseif ($f->field_type == 'numeric') {
            $type = 'number';
        } elseif ($f->field_type == 'dropdown') {
            $type = 'select';
        }
        $field_array = [
            'subtype' => $subtype,
            'type' => $type,
            'label' => $f->field_label,
            'className' => $className,
            'name' => slug_it($f->field_label),
        ];

        if ($f->required == 'on') {
            $field_array['required'] = true;
        }
        if (!empty($f->help_text)) {
            $field_array['description'] = $f->help_text;
        }
        if (!empty($f->default_value)) {
            $default_value = json_decode($f->default_value);
            $field_array['value'] = $default_value[0];
        }

        if ($f->field_type == 'dropdown') {
            $field_array['values'] = [];
            $options = json_decode($f->default_value);
            // leave first field blank
            if ($f->field_type == 'dropdown') {
                array_push($field_array['values'], [
                    'label' => '',
                    'value' => '',
                ]);


                foreach ($options as $option) {
                    $option = trim($option);
                    if ($option != '') {
                        array_push($field_array['values'], [
                            'label' => $option,
                            'value' => $option,
                        ]);
                    }
                }
            }
        }

        $_field_object->label = $f->field_label;
        $_field_object->name = slug_it($f->field_label);
        $_field_object->fields = [];
        $_field_object->fields[] = $field_array;
        $cfields[] = $_field_object;
    }

    return $cfields;
}

function url_encode($data)
{
    return base64_encode(serialize($data));
}

function url_decode($data)
{
    return unserialize(base64_decode($data));
}

function encrypt($data)
{
    return get_instance()->cencryption->mencrypt($data);
}

function decrypt($data)
{
    return get_instance()->cencryption->mdecrypt($data);
}

function can_action($menu_id, $action)
{
    $CI = &get_instance();
    $designations_id = $CI->session->userdata('designations_id');
    $where = array('designations_id' => $designations_id, $action => $menu_id);
    $user_type = $CI->session->userdata('user_type');
    if ($user_type == 1) {
        return true;
    } else {
        $can_do = $CI->db->where($where)->get('tbl_user_role')->row();
        if (!empty($can_do)) {
            return true;
        }
    }
}

function can_action_by_label($label, $action)
{
    $CI = &get_instance();
    $menu_id = get_any_field('tbl_menu', array('label' => $label), 'menu_id');
    $designations_id = $CI->session->userdata('designations_id');
    $where = array('designations_id' => $designations_id, $action => $menu_id);
    $user_type = $CI->session->userdata('user_type');
    if ($user_type == 1) {
        return true;
    } else {
        $can_do = $CI->db->where($where)->get('tbl_user_role')->row();
        if (!empty($can_do)) {
            return true;
        }
    }
}

function can_do($menu_id)
{
    $CI = &get_instance();
    $designations_id = $CI->session->userdata('designations_id');
    $user_type = $CI->session->userdata('user_type');
    if ($user_type == 1) {
        return true;
    } else {
        $can_do = $CI->db->where(array('designations_id' => $designations_id, 'menu_id' => $menu_id))->get('tbl_user_role')->result();
        if (!empty($can_do)) {
            return true;
        }
    }
}

function value_exists_in_array_by_key($array, $key, $val)
{
    foreach ($array as $item) {
        if (isset($item[$key]) && $item[$key] == $val) {
            return true;
        }
    }
    return false;
}

function clear_textarea_breaks($text)
{
    $_text = '';
    $_text = $text;
    $breaks = array(
        "<br />",
        "<br>",
        "<br/>",
        "'",
        '"',
        "-",
        "^",
        "/",
        "%",
    );
    $_text = str_ireplace($breaks, "", $_text);
    $_text = trim($_text);
    return $_text;
}

function set_mysql_timezone($timezone)
{
    $offset = timezone_offset_get(new DateTimeZone($timezone), new DateTime());
    $sign = ($offset > 0) ? '+' : '-';
    $offset = gmdate('H:i', abs($offset));
    $zone = $sign . $offset;
    $CI = &get_instance();
    $CI->db->query("SET time_zone='$zone'");
    return true;
}

function access_denied($permission = '', $module = null)
{
    $CI = &get_instance();
    set_message('danger', lang('access_denied'));
    $activity = array(
        'user' => $CI->session->userdata('user_id'),
        'module' => $module,
        'module_field_id' => $CI->session->userdata('user_id'),
        'activity' => 'access_denied',
        'value1' => 'Tried to access page where don\'t have permission [' . $permission . ']',
    );


    $CI->load->model('admin_model');
    $CI->admin_model->_table_name = 'tbl_activities';
    $CI->admin_model->_primary_key = 'activities_id';
    $CI->admin_model->save($activity);

    if (isset($_SERVER['HTTP_REFERER']) && !empty($_SERVER['HTTP_REFERER'])) {
        redirect($_SERVER['HTTP_REFERER']);
    } else {
        redirect('404');
    }
}

function check_installation()
{
    if (is_dir(FCPATH . 'install')) {
        echo '<h3>Delete the install folder</h3>';
        die;
    }
}

/**
 * Function that will replace the dropbox link size for the images
 * This function is used to preview dropbox image attachments
 * @param string $url
 * @param string $bounding_box
 * @return string
 */
function optimize_dropbox_thumbnail($url, $bounding_box = '800')
{
    $url = str_replace('bounding_box=75', 'bounding_box=' . $bounding_box, $url);

    return $url;
}

function protected_file_url_by_path($path)
{
    return str_replace(FCPATH, '', $path);
}

function _mime_content_type($filename)
{
    if (function_exists('mime_content_type'))
        return mime_content_type($filename);
    else if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME);
        $mimetype = finfo_file($finfo, $filename);
        return $mimetype;
    } else
        return get_mime_by_extension($filename);
}

/**
 * Add user notifications
 * @param array $values array of values [description,from_user_id,to_user_id,is_read]
 */
function add_notification($values)
{
    $CI = &get_instance();
    foreach ($values as $key => $value) {
        $data[$key] = $value;
    }
    if (!empty($data['from_user_id'])) {
        $user_id = $CI->session->userdata('user_id') ? $CI->session->userdata('user_id') : $data['from_user_id'];
        $data['from_user_id'] = $user_id;
        $user_row = $CI->db->where('user_id', $user_id)->get('tbl_account_details')->row();
        $data['name'] = !empty($user_row->fullname) ? $user_row->fullname : 'System';
    }
    // Prevent sending notification to non active users.
    if (isset($data['to_user_id']) && $data['to_user_id'] != 0) {
        $CI->db->where('user_id', $data['to_user_id']);
        $user = $CI->db->get('tbl_users')->row();
        if (!$user) {
            return false;
        }
        if ($user) {
            if ($user->activated == 0) {
                return false;
            }
        }
    }
    $data['date'] = date('Y-m-d H:i:s');
    $CI->db->insert('tbl_notifications', $data);
    return true;
}

function profile($id = null)
{
    $CI = &get_instance();
    if (empty($id)) {
        $id = $CI->session->userdata('user_id');
    }
    if (!empty($id)) {
        return $CI->db
            ->where("tbl_users.user_id", $id)
            ->join("tbl_account_details", "tbl_account_details.user_id = tbl_users.user_id")
            ->get("tbl_users")->row();
    } else {
        return false;
    }
}

function my_id()
{
    $CI = &get_instance();
    return $CI->session->userdata('user_id');
}

function admin($user_id = null)
{
    $CI = &get_instance();
    if (empty($user_id)) {
        $user_id = $CI->session->userdata('user_id');
    }
    $role_id = get_any_field('tbl_users', array('user_id' => $user_id), 'role_id');
    if ($role_id == 1) {
        return true;
    } else {
        return false;
    }
}

function staff($user_id = null)
{
    $CI = &get_instance();
    if (empty($user_id)) {
        $user_id = $CI->session->userdata('user_id');
    }
    $role_id = get_any_field('tbl_users', array('user_id' => $user_id), 'role_id');
    if ($role_id == 3) {
        return true;
    } else {
        return false;
    }
}

function client($user_id = null)
{
    $CI = &get_instance();
    if (empty($user_id)) {
        $user_id = $CI->session->userdata('user_id');
    }
    $role_id = get_any_field('tbl_users', array('user_id' => $user_id), 'role_id');
    if ($role_id == 2) {
        return true;
    } else {
        return false;
    }
}

function all_admin()
{
    $CI = &get_instance();
    $all_admin = $CI->db->where('role_id', 1)->get('tbl_users')->result();
    if (!empty($all_admin)) {
        return $all_admin;
    } else {
        return false;
    }
}

function get_admin_number()
{
    $CI = &get_instance();
    $admin = $CI->db
        ->where("tbl_users.role_id", 1)
        ->join("tbl_account_details", "tbl_account_details.user_id = tbl_users.user_id")
        ->get("tbl_users")->row();
    if (!empty($admin)) {
        return $admin->mobile;
    } else {
        return false;
    }
}

function department_head()
{
    $CI = &get_instance();
    $designations_id = $CI->session->userdata('designations_id');
    //    get_row('tbl_designations',array());
    $designation = $CI->db->where('designations_id', $designations_id)->get('tbl_designations')->row();
    if (!empty($designation)) {
        $department = $CI->db->where('departments_id', $designation->departments_id)->get('tbl_departments')->row();
    }
    if (!empty($department->department_head_id) && $department->department_head_id == my_id()) {
        return true;
    } else {
        return false;
    }
}

function total_rows($table, $where = [])
{
    $CI = &get_instance();
    if (is_array($where)) {
        if (sizeof($where) > 0) {
            $CI->db->where($where);
        }
    } elseif (strlen($where) > 0) {
        $CI->db->where($where);
    }

    return $CI->db->count_all_results($table);
}

function staffImage($user_id = null)
{
    $CI = &get_instance();
    if (empty($user_id)) {
        $user_id = $CI->session->userdata('user_id');
    }
    $userInfo = $CI->db->where('user_id', $user_id)->get('tbl_account_details')->row();
    if (!empty($userInfo) && file_exists($userInfo->avatar)) {
        return $userInfo->avatar;
    } else {
        return 'assets/img/user/default_avatar.jpg';
    }
}

function fullname($user_id = null)
{
    $CI = &get_instance();
    if (empty($user_id)) {
        $user_id = $CI->session->userdata('user_id');
    }
    $userInfo = $CI->db->where('user_id', $user_id)->get('tbl_account_details')->row();
    if (!empty($userInfo)) {
        return $userInfo->fullname;
    } else {
        return 'Undefined user';
    }
}

function client_contact_email($client_id = null)
{
    $client = get_row('tbl_client', array('client_id' => $client_id));
    if (!empty($client)) {
        $userInfo = get_staff_details($client->primary_contact);
        if (!empty($userInfo) && is_object($userInfo)) {
            return $userInfo->email;
        } else {
            return $client->email;
        }
    }
}

function timer_status($module, $id, $status, $get_id = null)
{
    $CI = &get_instance();
    $user_id = $CI->session->userdata('user_id');
    if ($module == 'tasks') {
        $where = array('task_id' => $id, 'user_id' => $user_id, 'timer_status' => $status);
    } else {
        $where = array('project_id' => $id, 'user_id' => $user_id, 'timer_status' => $status);
    }
    $result = $CI->db->where($where)->get('tbl_tasks_timer')->row();
    if (!empty($result)) {
        if (!empty($get_id)) {
            return $result->tasks_timer_id;
        } else {
            return $result->timer_status;
        }
    } else {
        return false;
    }
}

function client_name($client_id = null)
{
    $CI = &get_instance();
    if (empty($client_id)) {
        $client_id = $CI->session->userdata('client_id');
    }
    if (is_numeric($client_id)) {
        $clientInfo = $CI->db->where('client_id', $client_id)->get('tbl_client')->row();
    }
    if (!empty($clientInfo)) {
        return $clientInfo->name;
    } else {
        return lang('undefined_client');
    }
}

function client_id()
{
    $CI = &get_instance();
    $client_id = $CI->session->userdata('client_id');
    return $client_id;
}

function is_department_head($id = null)
{
    $CI = &get_instance();
    if (empty($id)) {
        $id = $CI->session->userdata('user_id');
    }
    $department_head_id = $CI->db->where('department_head_id', $id)->get('tbl_departments')->row();
    if (!empty($department_head_id)) {
        return true;
    }
    return false;
}

function designation($id = null)
{
    $CI = &get_instance();
    if (empty($id)) {
        $id = $CI->session->userdata('user_id');
    }
    $userInfo = $CI->db->where('user_id', $id)->get('tbl_account_details')->row();
    if (!empty($userInfo->designations_id)) {
        $designation = $CI->db->where('designations_id', $userInfo->designations_id)->get('tbl_designations')->row()->designations;
    } else {
        $designation = '-';
    }
    return $designation;
}

/**
 *
 * @param  $array - data
 * @param  $key - value you want to pluck from array
 *
 * @return plucked array only with key data
 */
if (!function_exists('array_pluck')) {
    function array_pluck($array, $key)
    {
        return array_map(function ($v) use ($key) {
            return is_object($v) ? $v->$key : $v[$key];
        }, $array);
    }
}

/**
 * Short Time ago function
 * @param datetime $time_ago
 * @return mixed
 */
function time_ago($time_ago)
{
    if (is_numeric($time_ago) && (int)$time_ago == $time_ago) {
        $time_ago = $time_ago;
    } else {
        $time_ago = strtotime($time_ago);
    }
    $cur_time = time();
    $time_elapsed = $cur_time - $time_ago;
    $seconds = $time_elapsed;
    $minutes = round($time_elapsed / 60);
    $hours = round($time_elapsed / 3600);
    $days = round($time_elapsed / 86400);
    $weeks = round($time_elapsed / 604800);
    $months = round($time_elapsed / 2600640);
    $years = round($time_elapsed / 31207680);
    // Seconds
    if ($seconds <= 60) {
        return lang('time_ago_just_now');
    } //Minutes
    elseif ($minutes <= 60) {
        if ($minutes == 1) {
            return lang('time_ago_minute');
        } else {
            return lang('time_ago_minutes', $minutes);
        }
    } //Hours
    elseif ($hours <= 24) {
        if ($hours == 1) {
            return lang('time_ago_hour');
        } else {
            return lang('time_ago_hours', $hours);
        }
    } //Days
    elseif ($days <= 7) {
        if ($days == 1) {
            return lang('time_ago_yesterday');
        } else {
            return lang('time_ago_days', $days);
        }
    } //Weeks
    elseif ($weeks <= 4.3) {
        if ($weeks == 1) {
            return lang('time_ago_week');
        } else {
            return lang('time_ago_weeks', $weeks);
        }
    } //Months
    elseif ($months <= 12) {
        if ($months == 1) {
            return lang('time_ago_month');
        } else {
            return lang('time_ago_months', $months);
        }
    } //Years
    else {
        if ($years == 1) {
            return lang('time_ago_year');
        } else {
            return lang('time_ago_years', $years);
        }
    }
}

function daysleft($time)
{
    $result = null;
    $to_date = strtotime($time); //Future date.
    $cur_date = strtotime(date('Y-m-d'));
    $timeleft = $to_date - $cur_date;
    $daysleft = round((($timeleft / 24) / 60) / 60);
    if ($daysleft == 1) {
        $result = $daysleft . ' ' . lang('day') . ' ' . lang('left');
    } else if ($daysleft > 1) {
        $result = $daysleft . ' ' . lang('days') . ' ' . lang('left');
    } else if ($daysleft == -1) {
        $result = $daysleft . ' ' . lang('day') . ' ' . lang('gone');
    } else if ($daysleft > -1) {
        $result = $daysleft . ' ' . lang('days') . ' ' . lang('gone');
    }
    return $result;
}

/**
 * check post file is valid or not
 *
 * @param string $file_name
 * @return json data of success or error message
 */
if (!function_exists('validate_post_file')) {

    function validate_post_file($file_name = "")
    {
        if (is_valid_file_to_upload($file_name)) {
            echo json_encode(array("success" => true));
            exit();
        } else {
            echo json_encode(array("success" => false, 'message' => lang('invalid_file_type') . " ($file_name)"));
            exit();
        }
    }
}

/**
 * this method process 3 types of files
 * 1. direct upload
 * 2. move a uploaded file which has been uploaded in temp folder
 * 3. copy a text based image
 *
 * @param string $file_name
 * @param string $target_path
 * @param string $source_path
 * @param string $static_file_name
 * @return filename
 */
if (!function_exists('move_temp_file')) {

    function move_temp_file($file_name, $target_path, $related_to = "", $source_path = NULL, $static_file_name = "")
    {
        $new_filename = unique_filename($target_path, $file_name);
        //if not provide any source path we'll fi   nd the default path
        if (!$source_path) {
            $source_path = getcwd() . "/uploads/temp/" . $file_name;
        }

        //check destination directory. if not found try to create a new one
        if (!is_dir($target_path)) {
            if (!mkdir($target_path, 0777, true)) {
                die('Failed to create file folders.');
            }
        }

        //overwrite extisting logic and use static file name
        if ($static_file_name) {
            $new_filename = $static_file_name;
        }

        //check the file type is data or file. then copy to destination and remove temp file
        if (starts_with($source_path, "data")) {
            copy_text_based_image($source_path, $target_path . $new_filename);
            return $new_filename;
        } else {
            if (file_exists($source_path)) {
                copy($source_path, $target_path . $new_filename);
                unlink($source_path);
                return $new_filename;
            }
        }
        return false;
    }
}
/**
 * Convert to a file from text based image
 *
 * @param string $source_path
 * @param string $target_path
 * @return file size
 */
if (!function_exists('copy_text_based_image')) {

    function copy_text_based_image($source_path, $target_path)
    {
        $buffer_size = 3145728;
        $byte_number = 0;
        $file_open = fopen($source_path, "rb");
        $file_wirte = fopen($target_path, "w");
        while (!feof($file_open)) {
            $byte_number += fwrite($file_wirte, fread($file_open, $buffer_size));
        }
        fclose($file_open);
        fclose($file_wirte);
        return $byte_number;
    }
}
/**
 * check if a string starts with a specified sting
 *
 * @param string $string
 * @param string $needle
 * @return true/false
 */
if (!function_exists('starts_with')) {

    function starts_with($string, $needle)
    {
        $string = $string;
        return $needle === "" || strrpos($string, $needle, -strlen($string)) !== false;
    }
}

/**
 * check the file type is valid for upload
 *
 * @param string $file_name
 * @return true/false
 */
if (!function_exists('is_valid_file_to_upload')) {

    function is_valid_file_to_upload($file_name = "")
    {

        if (!$file_name)
            return false;

        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        $file_formates = explode('|', config_item('allowed_files'));
        if (in_array($file_ext, $file_formates)) {
            return true;
        }
    }
}
/**
 * Validate the image
 *
 * @return    bool
 */
function check_image_extension($image)
{
    $images_extentions = array("jpg", "JPG", "jpeg", "JPEG", "png", "PNG", "gif", "GIF", "bmp", "BMP");
    $image_parts = explode(".", $image);
    $image_end_part = end($image_parts);

    if (in_array($image_end_part, $images_extentions) == true) {
        return 1;
    } else {
        return 0;
    }
}


/**
 * Get all files/folder from dir in an array
 * @param string $dir directory full path
 * @param array  &$results
 * @return array
 */
function get_dir_contents($dir, &$results = [])
{
    $files = scandir($dir);

    foreach ($files as $key => $value) {
        $path = realpath($dir . DIRECTORY_SEPARATOR . $value);
        if (!is_dir($path)) {
            $results[] = $path;
        } elseif ($value != '.' && $value != '..') {
            get_dir_contents($path, $results);
            $results[] = $path;
        }
    }

    return $results;
}

/**
 * upload a file to temp folder when using dropzone autoque=true
 *
 * @param file $_FILES
 * @return void
 */
if (!function_exists('upload_file_to_temp')) {

    function upload_file_to_temp()
    {
        if (!empty($_FILES)) {
            $temp_file = $_FILES['file']['tmp_name'];
            $file_name = $_FILES['file']['name'];

            if (!is_valid_file_to_upload($file_name))
                return false;

            $target_path = getcwd() . '/uploads/temp/';
            if (!is_dir($target_path)) {
                if (!mkdir($target_path, 0777, true)) {
                    die('Failed to create file folders.');
                }
            }
            $target_file = $target_path . $file_name;
            copy($temp_file, $target_file);
        }
    }
}
/**
 * Supported html5 video extensions
 * @return array
 */
function get_html5_video_extensions()
{
    return array(
        'mp4',
        'm4v',
        'webm',
        'ogv',
        'ogg',
        'flv'
    );
}

/**
 * Check if filename/path is video file
 * @param string $path
 * @return boolean
 */
function is_html5_video($path)
{
    $ext = _get_file_extension($path);
    if (in_array($ext, get_html5_video_extensions())) {
        return true;
    }
    return false;
}

/**
 * Get file extension by filename
 * @param string $file_name file name
 * @return mixed
 */
function _get_file_extension($file_name)
{
    return substr(strrchr($file_name, '.'), 1);
}

/**
 * Function used to validate all recaptcha from google reCAPTCHA feature
 * @param string $str
 * @return boolean
 */
function do_recaptcha_validation($str = '')
{
    $CI = &get_instance();
    $CI->load->library('form_validation');
    $google_url = "https://www.google.com/recaptcha/api/siteverify";
    $secret = config_item('recaptcha_secret_key');
    $ip = $CI->input->ip_address();
    $url = $google_url . "?secret=" . $secret . "&response=" . $str . "&remoteip=" . $ip;
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($curl, CURLOPT_TIMEOUT, 10);
    $res = curl_exec($curl);
    curl_close($curl);
    $res = json_decode($res, true);
    //reCaptcha success check
    if ($res['success']) {
        return true;
    } else {
        $CI->form_validation->set_message('recaptcha', lang('recaptcha_error'));
        return false;
    }
}

function MyDetails($user_id = null)
{
    $CI = &get_instance();
    $CI->db->select('tbl_users.*', FALSE);
    $CI->db->select('tbl_account_details.*', FALSE);
    $CI->db->select('tbl_designations.departments_id', FALSE);
    $CI->db->from('tbl_users');
    $CI->db->join('tbl_account_details', 'tbl_users.user_id = tbl_account_details.user_id', 'left');
    $CI->db->join('tbl_designations', 'tbl_designations.designations_id = tbl_account_details.designations_id', 'left');
    if (empty($user_id)) {
        $user_id = $CI->session->userdata('user_id');
    }
    $CI->db->where('tbl_users.user_id', $user_id);
    //    $CI->db->where('tbl_users.role_id !=', 2);
    //    $CI->db->where('tbl_users.activated', 1);
    $query_result = $CI->db->get();
    return $query_result->row();
}

function get_staff_details($user_id = null, $type = null, $where = null)
{
    $CI = &get_instance();
    $CI->db->select('tbl_users.*', FALSE);
    $CI->db->select('tbl_account_details.*', FALSE);
    $CI->db->from('tbl_users');
    $CI->db->join('tbl_account_details', 'tbl_users.user_id = tbl_account_details.user_id', 'left');
    if (!empty($where)) {
        $CI->db->where($where);
    }
    if (!empty($user_id)) {
        $CI->db->where('tbl_users.user_id', $user_id);
        $query_result = $CI->db->get();
        $result = $query_result->row();
    } else {
        $CI->db->where('tbl_users.role_id !=', 2);
        $CI->db->where('tbl_users.activated', 1);
        $query_result = $CI->db->get();
        if (!empty($type)) {
            $result = $query_result->result_array();
        } else {
            $result = $query_result->result();
        }
    }
    return $result;
}


/**
 * prepare a anchor tag for ajax request
 *
 * @param string $url
 * @param string $title
 * @param array $attributes
 * @return html link of anchor tag
 */
if (!function_exists('ajax_anchor')) {

    function ajax_anchor($url, $title = '', $attributes = '')
    {
        $attributes["data-act"] = "ajax-request";
        $attributes["data-action-url"] = $url;
        return js_anchor($title, $attributes);
    }
}

/**
 * prepare a anchor tag for any js request
 *
 * @param string $title
 * @param array $attributes
 * @return html link of anchor tag
 */
if (!function_exists('js_anchor')) {

    function js_anchor($title = '', $attributes = '')
    {
        $title = (string)$title;

        $html_attributes = "";
        if (is_array($attributes)) {
            foreach ($attributes as $key => $value) {
                $html_attributes .= ' ' . $key . '="' . $value . '"';
            }
        }
        return '<strong data-toggle="tooltip" data-placement="top" style="cursor:pointer"' . $html_attributes . '>' . $title . '</strong>';
    }
}
/**
 * prepare a anchor tag for any js request
 *
 * @param string $title
 * @param array $attributes
 * @return html link of anchor tag
 */
if (!function_exists('remove_files')) {

    function remove_files($fileName, $dir = null)
    {
        //Delete the file
        if (empty($dir)) {
            $dir = 'uploads/';
        }
        if (is_file($dir . $fileName)) {
            unlink($dir . $fileName);
        }
        return true;
    }
}
function get_result($tbl, $where = null, $type = null)
{
    $CI = &get_instance();
    $CI->db->select('*');
    $CI->db->from($tbl);
    if (!empty($where) && $where != 0) {
        $CI->db->where($where);
    }
    if (!empty($_POST["length"]) && $_POST["length"] != -1) {
        $CI->db->limit($_POST['length'], $_POST['start']);
    }
    $query_result = $CI->db->get();
    if (!empty($type) && $type == 'array') {
        $result = $query_result->result_array();
    } else if (!empty($type)) {
        $result = $query_result->row();
    } else {
        $result = $query_result->result();
    }
    return $result;
}

function get_order_by($tbl, $where = null, $order_by = null, $ASC = null, $limit = null)
{

    $CI = &get_instance();
    $CI->db->from($tbl);
    if (!empty($where) && $where != 0) {
        $CI->db->where($where);
    }
    if (!empty($ASC)) {
        $order = 'ASC';
    } else {
        $order = 'DESC';
    }
    $CI->db->order_by($order_by, $order);
    if (!empty($limit)) {
        $CI->db->limit($limit);
    }
    $query_result = $CI->db->get();
    $result = $query_result->result();
    return $result;
}


function read_more($str, $limit, $url, $attachment = null)
{
    // strip tags to avoid breaking any html
    $string = strip_html_tags($str, true);
    if (strlen($string) > $limit) {
        // truncate string
        $stringCut = substr($string, 0, $limit);
        // make sure it ends in a word so assassinate doesn't become ass...
        $string = substr($stringCut, 0, strrpos($stringCut, ' ')) . '... <a href="' . base_url($url) . '">' . lang('read_more') . '</a>';
    } elseif (!empty($attachment)) {
        $string = $string . '... <a href="' . base_url($url) . '">' . lang('read_more') . '</a>';
    } else {
        $string = $str;
    }
    return $string;
}


if (!function_exists('cal_days_in_month')) {
    function cal_days_in_month($calendar, $month, $year)
    {
        return date('t', mktime(0, 0, 0, $month, 1, $year));
    }
}
if (!defined('CAL_GREGORIAN'))
    define('CAL_GREGORIAN', 1);


function calculate_taken_leave($token_leave)
{
    $CI = &get_instance();
    $office_hours = config_item('office_hours');
    $total_taken = 0;
    $total_hourly = 0;
    $allow_weekend_excluded_from_leave = config_item('allow_weekend_excluded_from_leave');
    if ($allow_weekend_excluded_from_leave == 'TRUE') {
        $holidays = $CI->common_model->get_holidays(); // get weekends column day
        foreach ($token_leave as $key => $v_leave) {
            if ($v_leave->leave_type != 'hours') {
                if (empty($v_leave->leave_end_date)) {
                    $v_leave->leave_end_date = $v_leave->leave_start_date;
                }
                $allDates = $CI->common_model->GetDays($v_leave->leave_start_date, $v_leave->leave_end_date);
                foreach ($allDates as $key => $value) {
                    $dayName = date("l", strtotime($value));
                    if (!in_array($dayName, array_column($holidays, 'day'))) {
                        $total_taken++;
                    }
                }
            } else {
                $dayName = date("l", strtotime($v_leave->leave_start_date));
                if (!in_array($dayName, array_column($holidays, 'day'))) {
                    $total_hourly += ($v_leave->hours / $office_hours);
                }
            }
        }
    } else {
        foreach ($token_leave as $key => $v_leave) {
            if ($v_leave->leave_type != 'hours') {
                if (empty($v_leave->leave_end_date)) {
                    $v_leave->leave_end_date = $v_leave->leave_start_date;
                }
                $allDates = $CI->common_model->GetDays($v_leave->leave_start_date, $v_leave->leave_end_date);
                foreach ($allDates as $key => $value) {
                    $total_taken++;
                }
            } else {
                $total_hourly += ($v_leave->hours / $office_hours);
            }
        }
    }
    $data['total_taken'] = $total_taken;
    $data['total_hourly'] = $total_hourly;
    return $data;
}

function leave_report($id = null)
{
    $CI = &get_instance();
    $office_hours = config_item('office_hours');
    $all_category = $CI->db->get('tbl_leave_category')->result();
    $result = array();
    foreach ($all_category as $v_category) {
        if (!empty($id)) {
            $where = array('user_id' => $id, 'YEAR(`leave_start_date`)' => date('Y'), 'leave_category_id' => $v_category->leave_category_id, 'application_status' => 2);
        } else {
            $where = array('YEAR(`leave_start_date`)' => date('Y'), 'leave_category_id' => $v_category->leave_category_id, 'application_status' => 2);
        }
        $all_leave_info = $CI->db->where($where)->get('tbl_leave_application')->result();

        $total_days = 0;
        $total_hours = 0;
        if (!empty($all_leave_info)) {
            $res = calculate_taken_leave($all_leave_info);

            $total_days = $res['total_taken'];
            $total_hours = $res['total_hourly'];

            if (empty($total_days)) {
                $total_days = 0;
            }
            if (empty($total_hours)) {
                $total_hours = 0;
            } else {
                $total_hours = number_format($total_hours, 2);
            }
        }
        $quota = $v_category->leave_quota;
        if (!empty($id)) {
            $user_cr = $CI->db->select_sum('credits')
                ->where('user_id', $id)
                ->group_start()
                ->where('leave_category_id', $v_category->leave_category_id)
                ->or_where('leave_type', strtoupper(trim($v_category->leave_category)))
                ->group_end()
                ->get('tbl_user_leave_credits')->row();
            if (!empty($user_cr) && $user_cr->credits !== null) {
                $quota = floatval($user_cr->credits);
            }
        }
        $result['leave_category'][] = $v_category->leave_category;
        $result['leave_quota'][] = $quota;
        $result['leave_taken'][] = $total_days + $total_hours;
    }
    return $result;
}

function get_user_leave_balance_details($user_id, $year = null)
{
    $CI = &get_instance();
    if (empty($year)) {
        $year = date('Y');
    }

    $all_category = $CI->db->get('tbl_leave_category')->result();
    $result = array();

    foreach ($all_category as $v_category) {
        $cat_key = strtoupper(trim($v_category->leave_category));
        $cat_id = $v_category->leave_category_id;
        $quota = floatval($v_category->leave_quota);

        // Fetch sum of credits from tbl_user_leave_credits
        $CI->db->select_sum('credits');
        $CI->db->where('user_id', $user_id);
        $CI->db->group_start();
        $CI->db->where('leave_category_id', $cat_id);
        $CI->db->or_where('leave_type', $cat_key);
        $CI->db->group_end();
        $credit_row = $CI->db->get('tbl_user_leave_credits')->row();

        $CI->db->where('user_id', $user_id);
        $CI->db->group_start();
        $CI->db->where('leave_category_id', $cat_id);
        $CI->db->or_where('leave_type', $cat_key);
        $CI->db->group_end();
        $credit_count = $CI->db->count_all_results('tbl_user_leave_credits');

        $total_credited = (!empty($credit_row) && $credit_row->credits !== null) ? floatval($credit_row->credits) : 0;

        // If user has monthly credits added, use total_credited as allocated, otherwise quota
        $total_allocated = ($credit_count > 0) ? $total_credited : $quota;

        // Calculate taken leaves in tbl_leave_application for current year
        $where_taken = array(
            'user_id' => $user_id,
            'leave_category_id' => $cat_id,
            'YEAR(`leave_start_date`)' => $year,
            'application_status' => 2
        );
        $taken_list = $CI->db->where($where_taken)->get('tbl_leave_application')->result();
        $taken_days = 0;
        $taken_hours = 0;
        if (!empty($taken_list)) {
            $taken_res = calculate_taken_leave($taken_list);
            $taken_days = floatval($taken_res['total_taken']);
            $taken_hours = floatval($taken_res['total_hourly']);
        }
        $total_taken = $taken_days + $taken_hours;
        $balance = $total_allocated - $total_taken;

        $result[$cat_key] = array(
            'category_id' => $cat_id,
            'category_name' => $v_category->leave_category,
            'credit_count' => $credit_count,
            'is_configured' => ($credit_count > 0),
            'credited' => $total_credited,
            'quota' => $quota,
            'allocated' => $total_allocated,
            'taken' => $total_taken,
            'balance' => $balance
        );
    }

    return $result;
}


function get_any_field($table, $where, $table_field, $result = null)
{
    $CI = &get_instance();
    $query = $CI->db->select($table_field)->where($where)->get($table);
    if ($query->num_rows() > 0) {
        if (!empty($result)) {
            return $query->result_array();
        } else {
            $row = $query->row();
            return $row->$table_field;
        }
    }
}

function get_row($table, $where, $fields = null)
{
    $CI = &get_instance();
    $query = $CI->db->where($where)->get($table);
    if ($query->num_rows() > 0) {
        $row = $query->row();
        if (!empty($fields)) {
            return $row->$fields;
        } else {
            return $row;
        }
    }
}

function update($table, $where, $data)
{
    $CI = &get_instance();
    $CI->db->where($where);
    $CI->db->update($table, $data);
}

function delete($table, $where)
{
    $CI = &get_instance();
    $CI->db->where($where);
    $CI->db->delete($table);
}

function convert_currency($currency, $amount)
{
    if (empty($currency)) {
        return $amount;
    }
    if ($currency == config_item('default_currency')) {
        return $amount;
    }
    $CI = &get_instance();
    $currency_info = $CI->db->where('code', config_item('default_currency'))->get('tbl_currencies')->row();
    if ($currency_info->xrate > 0) {
        $in_local_cur = $amount * $currency_info->xrate;
        $convert_currency = $CI->db->where('code', $currency)->get('currencies')->row();
        $in_local = $in_local_cur / $convert_currency->xrate;
        return $in_local;
    } else {
        return $amount;
    }
}

function make_datatables($where = null, $where_in = null)
{
    $CI = &get_instance();
    $CI->load->model('datatables');
    $CI->datatables->make_query();

    if (!empty($where)) {
        $CI->db->where($where);
    }
    if (!empty($where_in)) {
        $CI->db->where_in($where_in[0], $where_in[1]);
    }
    if ($_POST["length"] != -1) {
        $CI->db->limit($_POST['length'], $_POST['start']);
    }
    $query = $CI->db->get();
    return $query->result();
}

function render_table($data, $where = null, $where_in = null)
{

    $CI = &get_instance();
    $CI->load->model('datatables');
    $output = array(
        "draw" => intval($_POST["draw"]),
        "recordsTotal" => $CI->datatables->get_all_data($where, $where_in),
        "recordsFiltered" => $CI->datatables->get_filtered_data($where, $where_in),
        "data" => $data
    );
    echo json_encode($output);
    exit();
}

function render_table_lead($data, $recordsTotal = 0, $recordsFiltered = 0)
{
    echo json_encode([
        "draw" => intval($_POST["draw"]),
        "recordsTotal" => $recordsTotal,
        "recordsFiltered" => $recordsFiltered,
        "data" => $data
    ]);
    exit();
}

function default_currency()
{
    $CI = &get_instance();
    $currency_info = $CI->db->where('code', config_item('default_currency'))->get('tbl_currencies')->row();
    if (empty($currency_info)) {
        return '$';
    } else {
        return $currency_info->symbol;
    }
}

function get_all_currencies()
{
    $_CI = &get_instance();
    $_CI->load->database();
    $currencies_res = $_CI->db->query("SELECT tbl_client.client_id, tbl_currencies.symbol
    FROM tbl_client
    LEFT JOIN tbl_currencies ON tbl_currencies.code = tbl_client.currency")->result_array();
    return (array_column($currencies_res, 'symbol', 'client_id'));
}


function client_currency($id)
{
    $currencies = get_all_currencies();
    if (!isset($currencies[$id])) {
        return default_currency();
    } else {
        return $currencies[$id];
    }
}


/*function client_currency($id)
{
    $CI =& get_instance();
    $CI->load->model('invoice_model');
    $currency_info = $CI->invoice_model->client_currency_symbol($id);
    if (empty($currency_info)) {
        return default_currency();
    } else {
        return $currency_info->symbol;
    }
}*/

// ip_in_range
// This function takes 2 arguments, an IP address and a "range" in several
// different formats.
// Network ranges can be specified as:
// 1. Wildcard format:     1.2.3.*
// 2. CIDR format:         1.2.3/24  OR  1.2.3.4/255.255.255.0
// 3. Start-End IP format: 1.2.3.0-1.2.3.255
// The function will return true if the supplied IP is within the range.
// Note little validation is done on the range inputs - it expects you to
// use one of the above 3 formats.
function iPINRange($ip, $range)
{
    if (strpos($range, '/') !== false) {
        // $range is in IP/NETMASK format
        list($range, $netmask) = explode('/', $range, 2);
        if (strpos($netmask, '.') !== false) {
            // $netmask is a 255.255.0.0 format
            $netmask = str_replace('*', '0', $netmask);
            $netmask_dec = ip2long($netmask);

            return ((ip2long($ip) & $netmask_dec) == (ip2long($range) & $netmask_dec));
        } else {
            // $netmask is a CIDR size block
            // fix the range argument
            $x = explode('.', $range);
            while (count(array($x)) < 4) {
                $x[] = '0';
            }
            list($a, $b, $c, $d) = $x;
            $range = sprintf("%u.%u.%u.%u", empty($a) ? '0' : $a, empty($b) ? '0' : $b, empty($c) ? '0' : $c, empty($d) ? '0' : $d);
            $range_dec = ip2long($range);
            $ip_dec = ip2long($ip);

            # Strategy 1 - Create the netmask with 'netmask' 1s and then fill it to 32 with 0s
            #$netmask_dec = bindec(str_pad('', $netmask, '1') . str_pad('', 32-$netmask, '0'));

            # Strategy 2 - Use math to create it
            $wildcard_dec = pow(2, (32 - $netmask)) - 1;
            $netmask_dec = ~$wildcard_dec;

            return (($ip_dec & $netmask_dec) == ($range_dec & $netmask_dec));
        }
    } else {
        // range might be 255.255.*.* or 1.2.3.0-1.2.3.255
        if (strpos($range, '*') !== false) { // a.b.*.* format
            // Just convert to A-B format by setting * to 0 for A and 255 for B
            $lower = str_replace('*', '0', $range);
            $upper = str_replace('*', '255', $range);
            $range = "$lower-$upper";
        }

        if (strpos($range, '-') !== false) { // A-B format
            list($lower, $upper) = explode('-', $range, 2);
            $lower_dec = (float)sprintf("%u", ip2long($lower));
            $upper_dec = (float)sprintf("%u", ip2long($upper));
            $ip_dec = (float)sprintf("%u", ip2long($ip));

            return (($ip_dec >= $lower_dec) && ($ip_dec <= $upper_dec));
        }
        echo 'Range argument is not in 1.2.3.4/24 or 1.2.3.4/255.255.255.0 format';
        return false;
    }
}

/**
 * Generate md5 hash
 * @return string
 */
function app_generate_hash()
{
    return md5(rand() . microtime() . time() . uniqid());
}

function send_later($params)
{
    $emails = array(
        'sent_to' => $params['recipient'],
        // 'sent_cc' => $params['cc'],
        'sent_from' => config_item('company_email') . ' ' . config_item('company_name'),
        'subject' => $params['subject'],
        'message' => $params['message']
    );
    $CI = &get_instance();
    $CI->db->insert('tbl_outgoing_emails', $emails);
    return TRUE;
}

/**
 * Return server temporary directory
 * @return string
 */
function get_temp_dir()
{
    $temp = TEMP_FOLDER;
    if (is_dir($temp) && is_writable($temp)) {
        return $temp;
    }

    if (function_exists('sys_get_temp_dir')) {
        $temp = sys_get_temp_dir();
        if (@is_dir($temp) && is_writable($temp)) {
            return rtrim($temp, '/\\') . '/';
        }
    }

    $temp = ini_get('upload_tmp_dir');
    if (@is_dir($temp) && is_writable($temp)) {
        return rtrim($temp, '/\\') . '/';
    }


    return '/tmp/';
}


/**
 * Function that strip all html tags from string/text/html
 * @param string $str
 * @param string $allowed prevent specific tags to be stripped
 * @return string
 */
function strip_html_tags($str, $allowed = '')
{
    if (!empty($allowed) && $allowed == 1) {
        $allowed = "<p>,<br>,<strong>";
    }
    $str = preg_replace('/^(?=.*\d)(?=.*[-_+=*&]).{3,}$/', '', $str);
    $str = preg_replace(array(
        // Remove invisible content
        '@<head[^>]*?>.*?</head>@siu',
        '@<style[^>]*?>.*?</style>@siu',
        '@<script[^>]*?.*?</script>@siu',
        '@<object[^>]*?.*?</object>@siu',
        '@<embed[^>]*?.*?</embed>@siu',
        '@<applet[^>]*?.*?</applet>@siu',
        '@<noframes[^>]*?.*?</noframes>@siu',
        '@<noscript[^>]*?.*?</noscript>@siu',
        '@<noembed[^>]*?.*?</noembed>@siu',
        // Add line breaks before and after blocks
        '@</?((address)|(blockquote)|(center)|(del))@iu',
        '@</?((div)|(h[1-9])|(ins)|(isindex)|(p)|(pre))@iu',
        '@</?((dir)|(dl)|(dt)|(dd)|(li)|(menu)|(ol)|(ul))@iu',
        '@</?((table)|(th)|(td)|(caption))@iu',
        '@</?((form)|(button)|(fieldset)|(legend)|(input))@iu',
        '@</?((label)|(select)|(optgroup)|(option)|(textarea))@iu',
        '@</?((frameset)|(frame)|(iframe))@iu'
    ), array(
        ' ',
        ' ',
        ' ',
        ' ',
        ' ',
        ' ',
        ' ',
        ' ',
        ' ',
        "\n\$0",
        "\n\$0",
        "\n\$0",
        "\n\$0",
        "\n\$0",
        "\n\$0",
        "\n\$0",
        "\n\$0"
    ), $str);

    $str = strip_tags($str, $allowed);

    // Remove on events from attributes
    $re = '/\bon[a-z]+\s*=\s*(?:([\'"]).+?\1|(?:\S+?\(.*?\)(?=[\s>])))/i';
    $str = preg_replace($re, '', $str);

    return $str;
}

function update_config($name, $value)
{
    $CI = &get_instance();
    $CI->db->where('config_key', $name);
    $data = [
        'value' => $value,
    ];
    $CI->db->update('tbl_config', $data);
    if ($CI->db->affected_rows() > 0) {
        return true;
    }
    return false;
}

function activity_log($data)
{
    $CI = &get_instance();
    $activity = array(
        'user' => $CI->session->userdata('user_id'),
        'module' => (!empty($data['module']) ? $data['module'] : '-'),
        'module_field_id' => (!empty($data['id']) ? $data['id'] : ''),
        'activity' => (!empty($data['activity']) ? $data['activity'] : '-'),
        'icon' => (!empty($data['icon']) ? $data['icon'] : ''),
        'link' => (!empty($data['url']) ? $data['url'] : ''),
        'value1' => (!empty($data['value1']) ? $data['value1'] : ''),
        'value2' => (!empty($data['value2']) ? $data['value2'] : '')
    );
    $CI->db->insert('tbl_activities', $activity);
}

/**
 * String starts with
 * @param string $haystack
 * @param string $needle
 * @return boolean
 */
if (!function_exists('_startsWith')) {
    function _startsWith($haystack, $needle)
    {
        // search backwards starting from haystack length characters from the end
        return $needle === "" || strrpos($haystack, $needle, -strlen($haystack)) !== false;
    }
}
/**
 * String ends with
 * @param string $haystack
 * @param string $needle
 * @return boolean
 */
if (!function_exists('endsWith')) {
    function endsWith($haystack, $needle)
    {
        // search forward starting from end minus needle length characters
        return $needle === "" || (($temp = strlen($haystack) - strlen($needle)) >= 0 && strpos($haystack, $needle, $temp) !== false);
    }
}
/**
 * Check if there is html in string
 */
if (!function_exists('is_html')) {
    function is_html($string)
    {
        return preg_match("/<[^<]+>/", $string, $m) != 0;
    }
}
function admin_head($user_id = null)
{
    if (!empty(admin($user_id))) {
        return true;
    } elseif (!empty(is_department_head($user_id))) {
        return true;
    } else {
        return false;
    }
}

function custom_form_table_search($id)
{

    $CI = &get_instance();
    $CI->load->model('admin_model');

    $all_field = $CI->db->where(array('form_id' => $id, 'status' => 'active', 'show_on_table' => 'on'))->get('tbl_custom_field')->result();
    $form = $CI->db->where('form_id', $id)->get('tbl_form')->row();
    $table = $form->tbl_name;
    $filed_id = $form->table_id;
    $showValue = array();
    if (!empty($all_field)) {
        foreach ($all_field as $v_fileds) {
            if (!empty($v_fileds->visible_for_admin) && empty(client())) {
                if (!empty(admin())) {
                    array_push($showValue, $table . '.' . slug_it($v_fileds->field_label));
                }
            } else if (!empty($v_fileds->visible_for_client) && !empty(client())) {
                array_push($showValue, $table . '.' . slug_it($v_fileds->field_label));
            } else if (empty(client())) {
                array_push($showValue, $table . '.' . slug_it($v_fileds->field_label));
            }
        }
    }
    return $showValue;
}

function attendance_access()
{
    $CI = &get_instance();
    $IP = $CI->input->ip_address();
    $only_allowed_ip_can_clock = config_item('only_allowed_ip_can_clock');
    if ($only_allowed_ip_can_clock == 'TRUE') {
        $IP_info = $CI->db->where(array('allowed_ip' => $IP))->get('tbl_allowed_ip')->row();
        if (!empty($IP_info)) {
            if ($IP_info->status == 'active') {
                return true;
            }
        } else {

            $CI->load->model('settings_model');
            $CI->settings_model->_table_name = 'tbl_allowed_ip';
            $CI->settings_model->_primary_key = 'allowed_ip_id';
            // input data
            $cate_data['allowed_ip'] = $IP;
            $cate_data['status'] = 'pending';
            $allowed_ip_id = null;

            // check check_allowed_ip by where
            // if not empty show alert message else save data
            $check_allowed_ip = $CI->settings_model->check_update('tbl_allowed_ip', $where = array('allowed_ip' => $cate_data['allowed_ip']), $allowed_ip_id);
            if (empty($check_allowed_ip)) { // if input data already exist show error alert
                $id = $CI->settings_model->save($cate_data);

                send_clock_email('trying_clock_email');

                $activity = array(
                    'user' => $CI->session->userdata('user_id'),
                    'module' => 'settings',
                    'module_field_id' => $id,
                    'activity' => ('activity_added_a_allowed_ip'),
                    'value1' => $cate_data['allowed_ip']
                );
                $CI->settings_model->_table_name = 'tbl_activities';
                $CI->settings_model->_primary_key = 'activities_id';
                $CI->settings_model->save($activity);
            }
            return false;
        }
    } else {
        return true;
    }
}

function send_clock_email($type)
{
    if (!empty(config_item('send_clock_email'))) {
        $CI = &get_instance();
        $IP = $CI->input->ip_address();
        $CI->load->model('settings_model');
        $email_template = email_templates(array('email_group' => $type), my_id(), true);
        $message = $email_template->template_body;
        $staff_info = profile();
        $subject = str_replace("{NAME}", $staff_info->fullname . '(' . $staff_info->employment_id . ')', $email_template->subject);
        $name = str_replace("{NAME}", $staff_info->fullname . '(' . $staff_info->employment_id . ')', $message);
        $allowed_ip = str_replace("{IP}", $IP, $name);
        $time = str_replace("{TIME}", display_datetime(date('Y-m-d H:i:s')), $allowed_ip);
        if ($type == 'trying_clock_email') {
            $url = 'admin/attendance/time_history';
        } else {
            $url = 'admin/attendance/time_history';
        }
        $site_url = str_replace("{URL}", base_url($url), $time);
        $message = str_replace("{SITE_NAME}", config_item('company_name'), $site_url);

        $params['subject'] = '[ ' . config_item('company_name') . ' ]' . ' ' . $subject;
        $params['message'] = $message;
        $params['resourceed_file'] = '';
        $all_admin = all_admin();
        if (!empty($all_admin)) {
            foreach ($all_admin as $v_user) {
                $params['recipient'] = $v_user->email;
                $CI->settings_model->send_email($params);
            }
        }
        return true;
    }
    return true;
}

function number_to_word($client_id = null, $amount = null)
{
    $ci = &get_instance();
    if (!empty($client_id)) {
        if (is_numeric($client_id)) {
            $client_id = ['client_id' => $client_id];
        } else {
            $client_id = ['currency' => $client_id];
        }
    } else {
        $client_id = '';
    }
    $ci->load->library('number_to_word', $client_id, 'numberword');
    return $ci->numberword->convert($amount);
}

function twilio_send_sms($number, $message)
{

    // Using composer
    require_once(APPPATH . '/third_party/twilio/Twilio/autoload.php');

    // Account SID from twilio.com/console
    static $sid;
    // Auth Token from twilio.com/console
    static $token;
    // Twilio Phone Number
    static $mobile;

    if (!$sid) {
        $sid = config_item('twilio_account_sid');
    }

    if (!$token) {
        $token = config_item('twilio_auth_token');;
    }

    if (!$mobile) {
        $mobile = config_item('twilio_phone_number');
    }
    try {
        $client = new Twilio\Rest\Client($sid, $token);
    } catch (Exception $e) {
        $GLOBALS['sms_error'] = $e->getMessage();
        return false;
    }

    try {
        $client->messages->create(
            // The number to send the SMS
            $number,
            [
                // A Twilio phone number you purchased at twilio.com/console
                'from' => $mobile,
                'body' => $message,
            ]
        );
    } catch (Exception $e) {
        $error = $e->getMessage();
        $GLOBALS['sms_error'] = $error;
        return false;
    }

    return true;
}


function clickatell_send_sms($number, $message)
{
    static $api_key;

    if (!$api_key) {
        $api_key = config_item('clickatell_api_key');
    }
    // No from number, in clickatell from is used only in 2 way messaging
    $url = 'https://platform.clickatell.com/messages/http/send?' . http_build_query([
        'apiKey' => $api_key,
        'to' => $number,
        'content' => $message,
    ]);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'X-Version: 1',
        'Content-Type: application/json',
        'Accept: application/json',
    ]);

    $result = curl_exec($ch);

    $error = false;

    if (!$result) {
        $error = curl_error($ch);
    } elseif ($result) {
        $result = json_decode($result);

        if (isset($result->messages[0]->accepted) && $result->messages[0]->accepted == true) {
            //            logActivity('SMS to send via Clickatell to ' . $number . ', Message: ' . $message);

            return true;
        } elseif (isset($result->messages) && isset($result->error)) {
            $error = $result->error;
        } elseif (isset($result->messages[0]->error) && $result->messages[0]->error != null) {
            $error = $result->messages[0]->error;
        }
    }

    if ($error !== false && $error !== null) {
        $GLOBALS['sms_error'] = $error;
    }

    return false;
}


function can_send_sms_by_created_date($data_date_created)
{
    $now = time();
    $your_date = strtotime($data_date_created);
    $datediff = $now - $your_date;

    $days_diff = floor($datediff / (60 * 60 * 24));
    return $days_diff < 45 || $days_diff == 45;
}

function can_received_sms($type)
{
    $number = config_item($type);
    if (!empty($number) && is_numeric($number)) {
        return $number;
    }
    return false;
}

function client_can_received_sms($client_id)
{
    $client = get_row('tbl_client', array('client_id' => $client_id));
    if (!empty($client) && $client->sms_notification == 1) {
        $user_info = get_staff_details($client->primary_contact);
        if (!empty($user_info->mobile)) {
            return $user_info->mobile;
        } elseif ($client->mobile) {
            return $client->mobile;
        }
    }
    return false;
}


function merge_transactions_template($type, $transaction_id)
{
    $fields = [];
    if (!empty($transaction_id)) {
        $transaction_info = get_row('tbl_transactions', array('transactions_id' => $transaction_id));
        if (!$transaction_info) {
            return $fields;
        }
        $client_name = '';
        $accounts_info = get_row('tbl_accounts', array('account_id' => $transaction_info->account_id));
        if (!empty($transaction_info->paid_by)) {
            $client = get_row('tbl_client', array('client_id' => $transaction_info->paid_by));
            if (!empty($client)) {
                $client_name = $client->name;
            }
        }
        $fields['{transaction_paid_by}'] = $client_name;
        if (!empty($accounts_info)) {
            $account_name = $accounts_info->account_name;
        } else {
            $account_name = '';
        }
        $fields['{transaction_type}'] = lang($type);
        $fields['{transaction_title}'] = $transaction_info->name;
        $fields['{transaction_link}'] = base_url('admin/transactions/view_details/' . $transaction_id);
        $fields['{transaction_date}'] = display_date($transaction_info->date);
        $fields['{transaction_amount}'] = display_money($transaction_info->amount);
        $fields['{transaction_account}'] = $account_name;
        $fields['{transaction_balance}'] = display_money($transaction_info->total_balance, default_currency());
        $fields['{site_name}'] = config_item('company_name');
    }
    return $fields;
}

function merge_purchase_template($purchase_id = null, $payment_id = null)
{
    $fields = [];
    if (!empty($purchase_id)) {
        $purchase_info = get_row('tbl_purchases', array('purchase_id' => $purchase_id));
        if (!$purchase_info) {
            return $fields;
        }
        $CI = &get_instance();
        $CI->load->model('purchase_model');
        $payment_status = $CI->purchase_model->get_payment_status($purchase_info->purchase_id);
        $supplier_info = get_row('tbl_suppliers', array('supplier_id' => $purchase_info->supplier_id));
        if (!empty($supplier_info)) {
            $client_name = $supplier_info->name;
            $email = $supplier_info->email;
        } else {
            $client_name = '-';
            $email = '-';
        }
        $fields['{supplier_name}'] = $client_name;
        $fields['{supplier_email}'] = $email;
        $fields['{purchase_link}'] = base_url('admin/purchase/purchase_details/' . $purchase_id);
        $fields['{purchase_ref}'] = $purchase_info->reference_no;
        $fields['{purchase_date}'] = display_date($purchase_info->purchase_date);
        $fields['{purchase_due_date}'] = display_date($purchase_info->due_date);
        $fields['{purchase_status}'] = lang($payment_status);
        $fields['{purchase_subtotal}'] = display_money($CI->purchase_model->calculate_to('purchase_cost', $purchase_id));
        $fields['{purchase_total}'] = display_money($CI->purchase_model->calculate_to('total', $purchase_id), default_currency());
        $fields['{site_name}'] = config_item('company_name');
        if (!empty($payment_id)) {
            $payments_info = get_row('tbl_purchase_payments', array('payments_id' => $payment_id));
            $fields['{payment_amount}'] = display_money($payments_info->amount, $payments_info->currency);
            $fields['{payment_date}'] = display_date($payments_info->payment_date);
        }
    }
    return $fields;
}

function merge_return_stock_template($return_stock_id = null, $payment_id = null)
{
    $fields = [];
    if (!empty($return_stock_id)) {
        $return_stock_info = get_row('tbl_return_stock', array('return_stock_id' => $return_stock_id));
        if (!$return_stock_info) {
            return $fields;
        }
        $CI = &get_instance();
        $CI->load->model('return_stock_model');
        if ($return_stock_info->module == 'client') {
            $client_info = $CI->return_stock_model->check_by(array('client_id' => $return_stock_info->module_id), 'tbl_client');
            $fields['{full_name}'] = fullname($client_info->primary_contact);
            $fields['{client_name}'] = $client_info->name;
            $fields['{contact_email}'] = $client_info->email;
        } else if ($return_stock_info->module == 'supplier') {
            $client_info = $CI->return_stock_model->check_by(array('supplier_id' => $return_stock_info->module_id), 'tbl_suppliers');
            $fields['{supplier_name}'] = $client_info->name;
            $fields['{supplier_email}'] = $client_info->email;
        }
        $fields['{return_stock_link}'] = base_url('admin/return_stock/return_stock_details/' . $return_stock_id);
        $fields['{return_stock_ref}'] = $return_stock_info->reference_no;
        $fields['{return_stock_date}'] = display_date($return_stock_info->return_stock_date);
        $fields['{return_stock_due_date}'] = display_date($return_stock_info->due_date);
        $fields['{return_stock_status}'] = lang($return_stock_info->status);
        $fields['{return_stock_subtotal}'] = display_money($CI->return_stock_model->calculate_to('return_stock_cost', $return_stock_id));
        $fields['{return_stock_total}'] = display_money($CI->return_stock_model->calculate_to('total', $return_stock_id), default_currency());
        $fields['{site_name}'] = config_item('company_name');
        if (!empty($payment_id)) {
            $payments_info = get_row('tbl_return_stock_payments', array('payments_id' => $payment_id));
            $fields['{payment_amount}'] = display_money($payments_info->amount, $payments_info->currency);
            $fields['{payment_date}'] = display_date($payments_info->payment_date);
        }
    }
    return $fields;
}

function merge_reminder_template($reminder_id = null, $name = null, $related_link = null)
{
    $fields = [];
    if (!empty($reminder_id)) {
        $reminder_info = get_row('tbl_reminders', array('reminder_id' => $reminder_id));
        if (!$reminder_info) {
            return $fields;
        }
        $fields['{name}'] = $name;
        $fields['{reminder_description}'] = $reminder_info->description;
        $fields['{reminder_date}'] = display_date($reminder_info->date);
        $fields['{reminder_related}'] = $reminder_info->module;
        $fields['{reminder_related_link}'] = base_url($related_link);
        $fields['{site_name}'] = config_item('company_name');
    }
    return $fields;
}


function merge_proposal_template($proposals_id = null)
{
    $fields = [];
    $CI = &get_instance();
    if (!empty($proposals_id)) {
        $inv_info = get_row('tbl_proposals', array('proposals_id' => $proposals_id));
        if (!$inv_info) {
            return $fields;
        }
        $CI->load->model('proposal_model');
        $client_info = $CI->proposal_model->check_by(array('client_id' => $inv_info->module_id), 'tbl_client');
        if (!empty($client_info)) {
            $currency = $CI->proposal_model->client_currency_symbol($client_info->client_id);
        } else {
            $currency = $CI->proposal_model->check_by(array('code' => config_item('default_currency')), 'tbl_currencies');
        }
        $currency = $currency->symbol;
        $fields['{proposal_link}'] = base_url('client/proposals/index/proposals_details/' . $proposals_id);
        $fields['{proposal_ref}'] = $inv_info->reference_no;
        $fields['{proposal_date}'] = display_date($inv_info->proposal_date);
        $fields['{proposal_due_date}'] = display_date($inv_info->due_date);
        $fields['{proposal_status}'] = lang($inv_info->status);
        $fields['{proposal_subtotal}'] = display_money($CI->proposal_model->proposal_calculation('proposal_cost', $inv_info->proposals_id));
        $fields['{proposal_total}'] = display_money($CI->proposal_model->proposal_calculation('total', $inv_info->proposals_id), $currency);
        $fields['{proposal_related_to}'] = $inv_info->module;
        $fields['{site_name}'] = config_item('company_name');
    }
    return $fields;
}

function merge_estimate_template($estimates_id = null)
{
    $fields = [];
    $CI = &get_instance();
    if (!empty($estimates_id)) {
        $inv_info = get_row('tbl_estimates', array('estimates_id' => $estimates_id));
        if (!$inv_info) {
            return $fields;
        }
        $CI->load->model('estimates_model');
        $client_info = $CI->estimates_model->check_by(array('client_id' => $inv_info->client_id), 'tbl_client');
        if (!empty($client_info)) {
            $currency = $CI->estimates_model->client_currency_symbol($client_info->client_id);
        } else {
            $currency = $CI->estimates_model->check_by(array('code' => config_item('default_currency')), 'tbl_currencies');
        }
        $currency = $currency->symbol;
        $fields['{estimate_link}'] = base_url('client/estimates/index/estimates_details/' . $estimates_id);
        $fields['{estimate_ref}'] = $inv_info->reference_no;
        $fields['{estimate_date}'] = display_date($inv_info->estimate_date);
        $fields['{estimate_due_date}'] = display_date($inv_info->due_date);
        $fields['{estimate_status}'] = lang($inv_info->status);
        $fields['{estimate_subtotal}'] = display_money($CI->estimates_model->estimate_calculation('estimate_amount', $inv_info->estimates_id));
        $fields['{estimate_total}'] = display_money($CI->estimates_model->estimate_calculation('total', $inv_info->estimates_id), $currency);
        $fields['{site_name}'] = config_item('company_name');
    }
    return $fields;
}

function merge_invoice_template($invoices_id = null, $type = null, $type_id = null)
{
    $fields = [];
    $CI = &get_instance();
    if (!empty($invoices_id)) {
        $inv_info = get_row('tbl_invoices', array('invoices_id' => $invoices_id));
        if (!$inv_info) {
            return $fields;
        }
        $CI->load->model('invoice_model');
        $client_info = $CI->invoice_model->check_by(array('client_id' => $inv_info->client_id), 'tbl_client');
        if (!empty($client_info)) {
            $currency = $CI->invoice_model->client_currency_symbol($client_info->client_id);
        } else {
            $currency = $CI->invoice_model->check_by(array('code' => config_item('default_currency')), 'tbl_currencies');
        }
        $currency = $currency->symbol;
        $payment_status = $CI->invoice_model->get_payment_status($invoices_id);
        $fields['{invoice_link}'] = base_url('client/invoice/manage_invoice/invoice_details/' . $invoices_id);
        $fields['{invoice_ref}'] = $inv_info->reference_no;
        $fields['{invoice_date}'] = display_date($inv_info->invoice_date);
        $fields['{invoice_due_date}'] = display_date($inv_info->due_date);
        $fields['{invoice_status}'] = lang($payment_status);
        $fields['{invoice_subtotal}'] = display_money($CI->invoice_model->calculate_to('invoice_cost', $invoices_id));
        $fields['{invoice_total}'] = display_money($CI->invoice_model->calculate_to('total', $invoices_id), $currency);
        $fields['{site_name}'] = config_item('company_name');
    }
    if (!empty($type) && $type == 'payment') {
        $payments_info = get_row('tbl_payments', array('payments_id' => $type_id));
        $fields['{payment_amount}'] = display_money($payments_info->amount, $currency);
        $fields['{payment_date}'] = display_date($payments_info->payment_date);
    }
    if (!empty($type) && $type == 'client') {
        $client = get_row('tbl_client', array('client_id' => $type_id));
        if (!empty($client)) {
            $fields['{full_name}'] = fullname($client->primary_contact);
            $fields['{client_name}'] = client_name($type_id);
            $fields['{contact_email}'] = client_contact_email($type_id);
        }
    }
    return $fields;
}

function _parse_template_merge_fields($template, $merge_fields)
{
    foreach ($merge_fields as $key => $val) {
        if (stripos($template->message, $key) !== false) {
            $template->message = str_ireplace($key, $val, $template->message);
        } else {
            $template->message = str_ireplace($key, '', $template->message);
        }
        if (stripos($template->subject, $key) !== false) {
            $template->subject = str_ireplace($key, $val, $template->subject);
        } else {
            $template->subject = str_ireplace($key, '', $template->subject);
        }
    }
    return $template;
}

function my_department_head($user_id = null)
{
    $CI = &get_instance();
    if (empty($user_id)) {
        $user_id = my_id();
    }
    $staff_details = MyDetails($user_id);
    if (!empty($staff_details->departments_id)) {
        $department = $CI->db->where('departments_id', $staff_details->departments_id)->get('tbl_departments')->row();
        return $department->department_head_id;
    } else {
        return false;
    }
}

function language_code($id = null, $user = null)
{
    if (!empty($id)) {
        if (!empty($user)) {
            $language = get_any_field('tbl_account_details', array('user_id' => $id), 'language');
        } else {
            $language = get_any_field('tbl_client', array('client_id' => $id), 'language');
        }
    }
    if (empty($language)) {
        $language = config_item('default_language');
    }
    $result = get_any_field('tbl_languages', array('name' => $language), 'code');
    if (empty($result)) {
        $result = 'en';
    }
    return $result;
}

function email_templates($where, $id = null, $user = null)
{
    $where['code'] = language_code($id, $user);
    $result = get_row('tbl_email_templates', $where);
    return $result;
}

function available_tags()
{
    $all_tags = get_result('tbl_tags');
    $tag_names = [];
    foreach ($all_tags as $tag) {
        if (!empty($tag)) {
            array_push($tag_names, $tag->name);
        }
    }
    return $tag_names;
}

function get_tags($tags, $view = null)
{
    $all_tags = explode(',', $tags);
    if (!empty($all_tags)) {
        $tag_names = [];
        foreach ($all_tags as $tag) {
            if (!empty($tag)) {
                $tag_row = get_row('tbl_tags', array('name' => $tag));
                if (!empty($tag_row)) {
                    array_push($tag_names, $tag_row->name);
                    if (!empty($view)) {
                        $result[] = '<span class="label tags" style="' . (!empty($tag_row->style) ? $tag_row->style : '') . '">' . $tag_row->name . '</span>';
                    }
                }
            }
        }
        if (!empty($view) && !empty($result)) {
            return implode(' ', $result);
        } else if (!empty($tag_names)) {
            return implode(',', $tag_names);
        }
    }
    return '';
}

function get_html_tags($tags, $view = null)
{

    $all_tags = explode(',', $tags);
    if (!empty($all_tags)) {
        $tag_names = [];
        foreach ($all_tags as $tag) {
            if ($tag) {
                $tag_row = get_row('tbl_tags', array('name' => $tag));
                if (!empty($tag_row)) {
                    array_push($tag_names, $tag_row->name);
                }
                if (!empty($view)) {
                    $result[] = '<span class="label tags" style="' . $tag_row->style . '">' . $tag_row->name . '</span>';
                }
            }
        }
        if (!empty($view) && !empty($result)) {
            return implode(' ', $result);
        } else if (!empty($tag_names)) {
            return implode(',', $tag_names);
        }
    }
    return '';
}

function get_style($style, $string)
{
    $style = explode(';', $style);
    $result = array_filter($style, function ($value) use ($string) {
        if (strpos($value, $string) !== false) {
            return $value;
        }
        return "";
    });
    return $result[key($result)];
}

function update_module_tags($data)
{
    $CI = &get_instance();

    $input_tags = explode(',', $data);
    $available_tags = available_tags();
    if (is_array($input_tags)) {
        $get_tags = array_diff($input_tags, $available_tags);
        if (!empty($get_tags)) {
            foreach ($get_tags as $tag) {
                $d_tag[] = array(
                    'name' => $tag,
                    'style' => 'border:1px solid #dde6e9;background:#ffffff;color:#333',
                );
            }
            if (!empty($d_tag) && is_array($d_tag)) {
                $CI->db->insert_batch('tbl_tags', $d_tag);
            }
        }
    }
    return true;
}

function already_tags($table, $id = null)
{
    $tags = get_row($table, array('project_id' => $id))->tags;
    if (!empty($tags)) {
        return explode(',', $tags);
    }
    return array();
}

if (!function_exists('render_form_builder_field')) {
    /**
     * Used for customer forms eq. leads form, builded from the form builder plugin
     * @param object $field field from database
     * @return mixed
     */
    function render_form_builder_field($field)
    {
        $type = $field->type;
        $classNameCol = 'col-md-12';
        if (isset($field->className)) {
            if (strpos($field->className, 'form-col') !== false) {
                $classNames = explode(' ', $field->className);
                if (is_array($classNames)) {
                    $classNameColArray = array_filter($classNames, function ($class) {
                        return _startsWith($class, 'form-col');
                    });

                    $classNameCol = implode(' ', $classNameColArray);
                    $classNameCol = trim($classNameCol);

                    $classNameCol = str_replace('form-col-xs', 'col-xs', $classNameCol);
                    $classNameCol = str_replace('form-col-sm', 'col-sm', $classNameCol);
                    $classNameCol = str_replace('form-col-md', 'col-md', $classNameCol);
                    $classNameCol = str_replace('form-col-lg', 'col-lg', $classNameCol);

                    // Default col-md-X
                    $classNameCol = str_replace('form-col', 'col-md', $classNameCol);
                }
            }
        }

        echo '<div class="' . $classNameCol . '">';
        if ($type == 'header' || $type == 'paragraph') {
            echo '<' . $field->subtype . ' class="' . (isset($field->className) ? $field->className : '') . '">' . (nl2br($field->label)) . '</' . $field->subtype . '>';
        } else {
            echo '<div class="form-group" data-type="' . $type . '" data-name="' . $field->name . '" data-required="' . (isset($field->required) ? true : 'false') . '">';
            echo '<label class="control-label" for="' . $field->name . '">' . (isset($field->required) ? ' <span class="text-danger">* </span> ' : '') . $field->label . '' . (isset($field->description) ? ' <i class="fa fa-question-circle" data-toggle="tooltip" data-title="' . $field->description . '" data-placement="' . 'right' . '"></i>' : '') . '</label>';
            if (isset($field->subtype) && $field->subtype == 'color') {
                echo '<div class="input-group colorpicker-input">
         <input' . (isset($field->required) ? ' required="true"' : '') . ' placeholder="' . (isset($field->placeholder) ? $field->placeholder : '') . '" type="text"' . (isset($field->value) ? ' value="' . $field->value . '"' : '') . ' name="' . $field->name . '" id="' . $field->name . '" class="' . (isset($field->className) ? $field->className : '') . '" />
             <span class="input-group-addon"><i></i></span>
         </div>';
            } elseif ($type == 'file' || $type == 'text' || $type == 'number') {
                $ftype = isset($field->subtype) ? $field->subtype : $type;
                echo '<input' . (isset($field->required) ? ' required="true"' : '') . (isset($field->placeholder) ? ' placeholder="' . $field->placeholder . '"' : '') . ' type="' . $ftype . '" name="' . $field->name . '" id="' . $field->name . '" class="' . (isset($field->className) ? $field->className : '') . '" value="' . (isset($field->value) ? $field->value : '') . '"' . ($field->type == 'file' ? ' accept="' . get_form_accepted_mimes() . '" filesize="' . file_upload_max_size() . '"' : '') . '>';
            } elseif ($type == 'textarea') {
                echo '<textarea' . (isset($field->required) ? ' required="true"' : '') . ' id="' . $field->name . '" name="' . $field->name . '" rows="' . (isset($field->rows) ? $field->rows : '4') . '" class="' . (isset($field->className) ? $field->className : '') . '" placeholder="' . (isset($field->placeholder) ? $field->placeholder : '') . '">' . (isset($field->value) ? $field->value : '') . '</textarea>';
            } elseif ($type == 'date') {
                echo '<input' . (isset($field->required) ? ' required="true"' : '') . ' placeholder="' . (isset($field->placeholder) ? $field->placeholder : '') . '" type="text" class="' . (isset($field->className) ? $field->className : '') . ' datepicker" name="' . $field->name . '" id="' . $field->name . '" value="' . (isset($field->value) ? _d($field->value) : '') . '">';
            } elseif ($type == 'datetime-local') {
                echo '<input' . (isset($field->required) ? ' required="true"' : '') . ' placeholder="' . (isset($field->placeholder) ? $field->placeholder : '') . '" type="text" class="' . (isset($field->className) ? $field->className : '') . ' datetimepicker" name="' . $field->name . '" id="' . $field->name . '" value="' . (isset($field->value) ? _dt($field->value) : '') . '">';
            } elseif ($type == 'select') {
                echo '<select' . (isset($field->required) ? ' required="true"' : '') . '' . (isset($field->multiple) ? ' multiple="true"' : '') . ' class="' . (isset($field->className) ? $field->className : '') . '" name="' . $field->name . (isset($field->multiple) ? '[]' : '') . '" id="' . $field->name . '"' . (isset($field->values) && count(array($field->values)) > 10 ? 'data-live-search="true"' : '') . 'data-none-selected-text="' . (isset($field->placeholder) ? $field->placeholder : '') . '">';
                $values = [];
                if (isset($field->values) && count(array($field->values)) > 0) {
                    foreach ($field->values as $option) {
                        echo '<option value="' . $option->value . '" ' . (isset($option->selected) ? ' selected' : '') . '>' . $option->label . '</option>';
                    }
                }
                echo '</select>';
            } elseif ($type == 'checkbox-group') {
                $values = [];
                if (isset($field->values) && count(array($field->values)) > 0) {
                    $i = 0;
                    echo '<div class="chk">';
                    foreach ($field->values as $checkbox) {
                        echo '<div class="checkbox' . ((isset($field->inline) && $field->inline == 'true') || (isset($field->className) && strpos($field->className, 'form-inline-checkbox') !== false) ? ' checkbox-inline' : '') . '">';
                        echo '<input' . (isset($field->required) ? ' required="true"' : '') . ' class="' . (isset($field->className) ? $field->className : '') . '" type="checkbox" id="chk_' . $field->name . '_' . $i . '" value="' . $checkbox->value . '" name="' . $field->name . '[]"' . (isset($checkbox->selected) ? ' checked' : '') . '>';
                        echo '<label for="chk_' . $field->name . '_' . $i . '">';
                        echo $checkbox->label;
                        echo '</label>';
                        echo '</div>';
                        $i++;
                    }
                    echo '</div>';
                }
            }
            echo '</div>';
        }
        echo '</div>';
    }
}


function module_dirPath($module, $concat = '')
{
    return MODULES_PATH . $module . '/' . $concat;
}

function module_direcoty($module, $concat = '')
{
    return 'modules/' . $module . '/' . $concat;
}

function module_dirURL($module, $segment = '')
{
    return base_url('modules/' . $module . '/' . $segment);
}

function module_languagesFiles($module, $languages = [])
{

    if (is_null($languages) || count(array($languages)) === 0) {
        $languages = [$module];
    }

    foreach ($languages as $language) {
        $CI = &get_instance();

        $path = MODULES_PATH . $module . '/language/' . $language . '/';

        //        foreach ($languages as $file_name) {
        $file_path = $path . $language . '_lang' . '.php';
        if (file_exists($file_path)) {
            $CI->lang->load($module . '/' . $language, $language);
        } elseif ($language != 'english' && !file_exists($file_path)) {
            $CI->lang->load($module . '/' . $language, 'english');
        }
        //        }
    };
}


function leave_days_hours($days)
{
    $office_hours = config_item('office_hours');

    $hours = $days * $office_hours;
    $hours_r = $hours % $office_hours;
    if ($hours_r > 0) {
        $days = (int)($hours / $office_hours);
        $days = $days . ' d ' . $hours_r . ' h ';
    }
    return $days;
}

function password_star($password)
{
    $password = strlen(decrypt($password));
    if (!empty($password)) {
        return str_repeat("*", ($password));
    }
    return false;
}

function get_form_field($field, $data = '')
{
    $colLabel = 'col-lg-3';
    $col = 'col-lg-7';

    $value = explode('|', $field);
    $cfields = '';
    if (!empty($value[0])) {
        if ($data != '') {
            $value[0] = $data . '_' . $value[0];
        }
        $cfields .= '<div class="form-group">';
        $cfields .= '<label class="' . $colLabel . ' control-label">' . lang($value[0]) . ' <span class="text-danger">*</span></label>';
        if (!empty($value[1])) {
            if ($value[1] == 'password') {
                $cfields .= '<div class="' . $col . '">';
                $password = password_star(config_item($value[0]));
                $cfields .= '<input type="' . $value[1] . '" name="' . $value[0] . '" class="form-control" placeholder="' . $password . '" ' . (!empty($password) ? '' : 'required') . '>';
                $cfields .= '<strong id="show_password" class="required"></strong>';
                $cfields .= '</div>';
                $cfields .= '<div class="col-lg-2">';
                $cfields .= '<a data-toggle="modal" data-target="#myModal" href="' . base_url('admin/client/see_password/' . $value[0]) . '" id="see_password">' . lang('see_password') . '</a>';
                $cfields .= '<strong id="hosting_password_" class="required"></strong>';
                $cfields .= '</div>';
            } elseif ($value[1] == 'checkbox') {
                $cfields .= '<div class="' . $col . '">';
                $cfields .= '<div class="checkbox c-checkbox"><label class="needsclick"><input type="checkbox" ' . (config_item($value[0]) == 'TRUE' ? 'checked' : '') . ' name="' . $value[0] . '"> <span class="fa fa-check"></span></label></div>';
                $cfields .= '</div>';
            } elseif ($value[1] == 'textarea') {
                $cfields .= '<div class="' . $col . '">';
                $cfields .= '<textarea  class="form-control" name="' . $value[0] . '">' . config_item($value[0]) . '</textarea>';
                $cfields .= '</div>';
            }
        } else {
            $cfields .= '<div class="' . $col . '">';
            $cfields .= '<input  class="form-control"  type="text" value="' . config_item($value[0]) . '" name="' . $value[0] . '">';
            $cfields .= '</div>';
        }
        $cfields .= '</div>';
    }


    return $cfields;
}

function is_active_module($module)
{
    $active = get_any_field('tbl_modules', array('module_name' => $module), 'active');
    if (!empty($active) && $active == 1) {
        return true;
    } else {
        set_message('error', 'you need to install/active the ' . $module . '  module to run');
        if (empty($_SERVER['HTTP_REFERER'])) {
            redirect('login');
        } else {
            redirect($_SERVER['HTTP_REFERER']);
        }
    }
}

function short_text($string = FALSE, $from_start = 16, $from_end = 8, $limit = FALSE)
{
    if (!$string) {
        return FALSE;
    }
    if (mb_strlen($string) < $from_start) {
        return $string;
    }
    return mb_substr($string, 0, $from_start - 1) . "..." . ($from_end > 0 ? mb_substr($string, -$from_end) : '');
}

// function vincentyGreatCircleDistance($latitudeFrom, $longitudeFrom, $latitudeTo, $longitudeTo, $earthRadius = 6371000)
// {
//     // convert from degrees to radians
//     $latFrom = deg2rad($latitudeFrom);
//     $lonFrom = deg2rad($longitudeFrom);
//     $latTo = deg2rad($latitudeTo);
//     $lonTo = deg2rad($longitudeTo);

//     $lonDelta = $lonTo - $lonFrom;
//     $a = pow(cos($latTo) * sin($lonDelta), 2) +
//         pow(cos($latFrom) * sin($latTo) - sin($latFrom) * cos($latTo) * cos($lonDelta), 2);
//     $b = sin($latFrom) * sin($latTo) + cos($latFrom) * cos($latTo) * cos($lonDelta);

//     $angle = atan2(sqrt($a), $b);
//     return $angle * $earthRadius;
// }
function vincentyGreatCircleDistance($latitudeFrom, $longitudeFrom, $latitudeTo, $longitudeTo, $earthRadius = 6371000)
{
    // convert from degrees to radians
    $latFrom = deg2rad($latitudeFrom);
    $lonFrom = deg2rad($longitudeFrom);
    $latTo = deg2rad($latitudeTo);
    $lonTo = deg2rad($longitudeTo);

    $lonDelta = $lonTo - $lonFrom;
    $a = pow(cos($latTo) * sin($lonDelta), 2) + pow(cos($latFrom) * sin($latTo) - sin($latFrom) * cos($latTo) * cos($lonDelta), 2);
    $b = sin($latFrom) * sin($latTo) + cos($latFrom) * cos($latTo) * cos($lonDelta);

    $angle = atan2(sqrt($a), $b);
    // distance / 1000 = distance in km
    return ($angle * $earthRadius) / 1000;
}

function bugs_details_tabs($id)
{
    $url = 'admin/bugs/details/';

    $tabs = array(
        'details' => [
            'position' => 1,
            'name' => 'details',
            'url' => $url . $id,
            'count' => '',
            'view' => $url . 'index'
        ],
        'comments' => [
            'position' => 2,
            'name' => 'comments',
            'url' => $url . $id . '/comments',
            'count' => total_rows('tbl_task_comment', array('module' => 'bugs', 'module_field_id' => $id)),
            'view' => 'admin/common/comments'
        ],
        'attachments' => [
            'position' => 3,
            'name' => 'attachments',
            'url' => $url . $id . '/attachments',
            'count' => total_rows('tbl_attachments', array('module' => 'bugs', 'module_field_id' => $id)),
            'view' => 'admin/common/attachments'
        ],
        'tasks' => [
            'position' => 4,
            'name' => 'tasks',
            'url' => $url . $id . '/tasks',
            'count' => total_rows('tbl_task', array('bug_id' => $id)),
            'view' => $url . 'tasks'
        ],
        'notes' => [
            'position' => 5,
            'name' => 'notes',
            'url' => $url . $id . '/notes',
            'count' => '',
            'view' => 'admin/common/notes'
        ],
        'activities' => [
            'position' => 6,
            'name' => 'activities',
            'url' => $url . $id . '/activities',
            'count' => total_rows('tbl_activities', array('module' => 'bugs', 'module_field_id' => $id)),
            'view' => 'admin/common/activites'
        ],


    );
    return apply_filters('bugs_details_tabs', $tabs);
}

function opportunities_details_tabs($id)
{
    $url = 'admin/opportunities/opportunity_details/';

    $tabs = array(
        'details' => [
            'position' => 1,
            'name' => 'details',
            'url' => $url . $id,
            'count' => '',
            'view' => $url . 'index'
        ],
        'call' => [
            'position' => 2,
            'name' => 'call',
            'url' => $url . $id . '/call',
            'count' => total_rows('tbl_calls', array('opportunities_id' => $id)),
            'view' => $url . 'call'
        ],
        'mettings' => array(
            'position' => 3,
            'name' => 'mettings',
            'url' => $url . $id . '/mettings',
            'count' => total_rows('tbl_mettings', array('opportunities_id' => $id)),
            'view' => $url . 'mettings',
        ),
        'comments' => [
            'position' => 4,
            'name' => 'comments',
            'url' => $url . $id . '/comments',
            'count' => total_rows('tbl_task_comment', array('module' => 'opportunities', 'module_field_id' => $id)),
            'view' => 'admin/common/comments'
        ],
        'attachments' => [
            'position' => 5,
            'name' => 'attachments',
            'url' => $url . $id . '/attachments',
            'count' => total_rows('tbl_attachments', array('module' => 'opportunities', 'module_field_id' => $id)),
            'view' => 'admin/common/attachments'
        ],
        'tasks' => [
            'position' => 6,
            'name' => 'tasks',
            'url' => $url . $id . '/tasks',
            'count' => total_rows('tbl_task', array('opportunities_id' => $id)),
            'view' => $url . 'task'
        ],
        'bugs' => [
            'position' => 7,
            'name' => 'bugs',
            'url' => $url . $id . '/bugs',
            'count' => total_rows('tbl_bug', array('opportunities_id' => $id)),
            'view' => $url . 'bugs'
        ],
        'activities' => [
            'position' => 8,
            'name' => 'activities',
            'url' => $url . $id . '/activities',
            'count' => total_rows('tbl_activities', array('module' => 'opportunities', 'module_field_id' => $id)),
            'view' => 'admin/common/activites'
        ],


    );
    return apply_filters('opportunities_details_tabs', $tabs);
}

function leads_details_tabs($id)
{
    $url = 'admin/leads/leads_details/';

    $tabs = array(
        'leads_details' => [
            'position' => 1,
            'name' => 'leads_details',
            'url' => $url . $id,
            'count' => '',
            'view' => 'admin/leads/leads_details/index'
        ],
        'call' => [
            'position' => 2,
            'name' => 'call',
            'url' => $url . $id . '/call',
            'count' => '',
            'view' => $url . 'call'
        ],
        'mettings' => [
            'position' => 3,
            'name' => 'mettings',
            'url' => $url . $id . '/mettings',
            'count' => total_rows('tbl_mettings', array('leads_id' => $id)),
            'view' => $url . 'mettings'
        ],
        'comments' => [
            'position' => 4,
            'name' => 'comments',
            'url' => $url . $id . '/comments',
            'count' => total_rows('tbl_task_comment', array('module' => 'leads', 'module_field_id' => $id)),
            'view' => 'admin/common/comments'
        ],
        'attachments' => [
            'position' => 5,
            'name' => 'attachments',
            'url' => $url . $id . '/attachments',
            'count' => total_rows('tbl_attachments', array('module' => 'leads', 'module_field_id' => $id)),
            'view' => 'admin/common/attachments'
        ],
        'tasks' => [
            'position' => 6,
            'name' => 'tasks',
            'url' => $url . $id . '/tasks',
            'count' => total_rows('tbl_task', array('leads_id' => $id)),
            'view' => $url . 'tasks'
        ],
        'proposals' => [
            'position' => 7,
            'name' => 'proposals',
            'url' => $url . $id . '/proposals',
            'count' => total_rows('tbl_proposals', array('module_id' => $id)),
            'view' => $url . 'proposals'
        ],
        'reminder' => [
            'position' => 8,
            'name' => 'reminder',
            'url' => $url . $id . '/reminder',
            'count' => total_rows('tbl_reminders', array('module_id' => $id)),
            'view' => $url . 'reminder'
        ],
        'notes' => [
            'position' => 9,
            'name' => 'notes',
            'url' => $url . $id . '/notes',
            'count' => '',
            'view' => 'admin/common/notes'
        ],
        'activities' => [
            'position' => 10,
            'name' => 'activities',
            'url' => $url . $id . '/activities',
            'count' => total_rows('tbl_activities', array('module' => 'leads', 'module_field_id' => $id)),
            'view' => 'admin/common/activites'
        ],
        'payment' => [
            'position' => 11,
            'name' => 'payment',
            'tab_name' => 'payment',
            'icon' => 'fa fa-money',
            'url' => $url . $id . '/payment',
            'count' => total_rows('tbl_client_lead_payment', array('lead_id' => $id)),
            'view' => 'admin/leads/leads_details/payment'
        ],
    );
    return apply_filters('leads_details_tabs', $tabs);
}

function projects_details_tabs($id)
{
    // make details tab array and assign order,name,url,count
    $url = 'admin/projects/project_details/';
    $tabs = array(
        'project_details' => array(
            'position' => 1,
            'name' => 'project_details',
            'url' => $url . $id,
            'count' => '',
            'view' => 'admin/projects/project_details/details'
        ),
        'comments' => [
            'position' => 2,
            'name' => 'comments',
            'url' => $url . $id . '/comments',
            'count' => total_rows('tbl_task_comment', array('module' => 'projects', 'module_field_id' => $id)),
            'view' => 'admin/common/comments'
        ],
        'attachments' => [
            'position' => 3,
            'name' => 'attachments',
            'url' => $url . $id . '/attachments',
            'count' => total_rows('tbl_attachments', array('module' => 'projects', 'module_field_id' => $id)),
            'view' => 'admin/common/attachments'
        ],
        'calender' => array(
            'position' => 4,
            'name' => 'calender',
            'url' => $url . $id . '/calender',
            'count' => '',
            'view' => $url . 'calender',
        ),
        'milestones' => array(
            'position' => 5,
            'name' => 'milestones',
            'url' => $url . $id . '/milestones',
            'count' => total_rows('tbl_milestones', array('project_id' => $id)),
            'view' => $url . 'milestones',
        ),
        'tasks' => array(
            'position' => 6,
            'name' => 'tasks',
            'url' => $url . $id . '/tasks',
            'count' => total_rows('tbl_task', array('project_id' => $id)),
            'view' => $url . 'tasks',
        ),
        'bugs' => array(
            'position' => 7,
            'name' => 'bugs',
            'url' => $url . $id . '/bugs',
            'count' => total_rows('tbl_bug', array('project_id' => $id)),
            'view' => $url . 'bugs',
        ),
        'gantt' => array(
            'position' => 8,
            'name' => 'gantt',
            'url' => $url . $id . '/gantt',
            'count' => '',
            'view' => $url . 'gantt',
        ),
        'notes' => [
            'position' => 9,
            'name' => 'notes',
            'url' => $url . $id . '/notes',
            'count' => '',
            'view' => $url . 'notes'
        ],
        'timesheet' => array(
            'position' => 10,
            'name' => 'timesheet',
            'url' => $url . $id . '/timesheet',
            'count' => total_rows('tbl_tasks_timer', array('project_id' => $id)),
            'view' => $url . 'timesheet',
        ),
        'tickets' => array(
            'position' => 11,
            'name' => 'tickets',
            'url' => $url . $id . '/tickets',
            'count' => total_rows('tbl_tickets', array('project_id' => $id)),
            'view' => $url . 'tickets',
        ),
        'invoice' => array(
            'position' => 12,
            'name' => 'invoice',
            'url' => $url . $id . '/invoice',
            'count' => total_rows('tbl_invoices', array('project_id' => $id)),
            'view' => $url . 'invoice',
        ),
        'credit_note' => array(
            'position' => 13,
            'name' => 'credit_note',
            'url' => $url . $id . '/credit_note',
            'count' => total_rows('tbl_credit_note', array('project_id' => $id)),
            'view' => $url . 'credit_note',
        ),
        'estimates' => array(
            'position' => 14,
            'name' => 'estimates',
            'url' => $url . $id . '/estimates',
            'count' => total_rows('tbl_estimates', array('project_id' => $id)),
            'view' => $url . 'estimates',
        ),
        'expense' => array(
            'position' => 15,
            'name' => 'expense',
            'url' => $url . $id . '/expense',
            'count' => total_rows('tbl_transactions', array('project_id' => $id)),
            'view' => $url . 'expense',
        ),
        'project_settings' => array(
            'position' => 16,
            'name' => 'project_settings',
            'url' => $url . $id . '/project_settings',
            'count' => '',
            'view' => $url . 'project_settings',
        ),
        'activities' => [
            'position' => 17,
            'name' => 'activities',
            'url' => $url . $id . '/activities',
            'count' => total_rows('tbl_activities', array('module' => 'projects', 'module_field_id' => $id)),
            'view' => 'admin/common/activites'
        ],

    );
    return apply_filters('projects_details_tabs', $tabs);
}

function client_details_tabs_old($id)
{
    // make details tab array and assign order,name,url,count
    $url = 'admin/client/details/';
    $tabs = array(
        'details' => [
            'position' => 1,
            'name' => 'details',
            'tab_name' => 'details',
            'url' => $url . $id,
            'count' => '',
            'view' => 'admin/client/details'
        ],
        'timelines' => [   // 🔴 lowercase key
            'position' => 2,
            'name' => 'timelines', // 🔴 lowercase name
            'tab_name' => 'Designing TimeLine',
            'url' => $url . $id . '/timelines',
            'view' => 'admin/client/details/timelines'
        ],
        'project_timeline' => [   // 🔴 lowercase key
            'position' => 3,
            'name' => 'project_timeline', // 🔴 lowercase name
            'tab_name' => 'Execution TimeLine',
            'url' => $url . $id . '/project_timeline',
            'view' => 'admin/client/details/project_timeline'
        ],
        'boq' => [
            'position' => 3,
            'name' => 'boq',
            'tab_name' => 'BOQ',
            'url' => $url . $id . '/boq',
            'count' => total_rows('tbl_proposals', array('module' => 'client', 'module_id' => $id)),
            'view' => $url . 'proposals',
        ],
        'job_order' => [
            'position' => 3.5,
            'name' => 'job_order',
            'tab_name' => 'Job Order',
            'url' => $url . $id . '/job_order',
            'count' => total_rows('job_orders', array('client_id' => $id)),
            'view' => $url . 'job_order',
        ],


        'payment_history' => [
            'position' => 5,
            'name' => 'payment_history',
            'tab_name' => 'Payment History',
            'url' => $url . $id . '/payment_history',
            'count' => '',
            'view' => $url . 'payment_history'
        ],
        'assigned_team' => [
            'position' => 6,
            'name' => 'assigned_team',
            'tab_name' => 'Assinged Team',
            'url' => $url . $id . '/assigned_team',
            'count' => '',
            'view' => $url . 'assigned_team'
        ],
        '2ddesign' => [
            'position' => 7,
            'name' => '2ddesign',
            'tab_name' => '2D Design',
            'url' => $url . $id . '/2ddesign',
            'count' => '',
            'view' => $url . '2ddesign'
        ],
        '3ddesign' => [
            'position' => 8,
            'name' => '3ddesign',
            'tab_name' => '3D Desing',
            'url' => $url . $id . '/3ddesign',
            'count' => '',
            'view' => $url . '3ddesign'
        ],
        'mom' => [
            'position' => 9,
            'name' => 'mom',
            'tab_name' => 'MOM',
            'url' => $url . $id . '/mom',
            'count' => '',
            'view' => $url . 'mom'
        ],
        'kt' => [
            'position' => 10,
            'name' => 'kt',
            'tab_name' => 'KT',
            'url' => $url . $id . '/kt',
            'count' => '',
            'view' => $url . 'kt'
        ],
        'filemanager' => [
            'position' => 12,
            'name' => 'filemanager',
            'tab_name' => 'Attachment',
            'url' => $url . $id . '/filemanager',
            'count' => '',
            'view' => $url . 'filemanager',
            'hidden' => true
        ],
        'notes' => [
            'position' => 13,
            'name' => 'notes',
            'tab_name' => 'Notes',
            'url' => $url . $id . '/notes',
            'count' => '',
            'view' => $url . 'notes',
            'hidden' => true
        ],


    );
    return apply_filters('client_details_tabs', $tabs);
}




function client_details_tabs($id)
{

    $url = 'admin/client/details/';
    $tabs = array(
        'details' => [
            'position' => 1,
            'name' => 'details',
            'tab_name' => 'details',
            'url' => $url . $id,
            'count' => '',
            'view' => 'admin/client/details'
        ],
        'timelines' => [   // 🔴 lowercase key
            'position' => 2,
            'name' => 'timelines', // 🔴 lowercase name
            'tab_name' => 'Designing TimeLine',
            'url' => $url . $id . '/timelines',
            'view' => 'admin/client/details/timelines'
        ],
        'project_timeline' => [   // 🔴 lowercase key
            'position' => 9,
            'name' => 'project_timeline', // 🔴 lowercase name
            'tab_name' => 'Execution TimeLine',
            'url' => $url . $id . '/project_timeline',
            'view' => 'admin/client/details/project_timeline'
        ],
        'boq' => [
            'position' => 4,
            'name' => 'boq',
            'tab_name' => 'BOQ',
            'url' => $url . $id . '/boq',
            'count' => total_rows('tbl_proposals', array('module' => 'client', 'module_id' => $id)),
            'view' => $url . 'proposals',
        ],
        'job_order' => [
            'position' => 4.5,
            'name' => 'job_order',
            'tab_name' => 'Job Order',
            'url' => $url . $id . '/job_order',
            'count' => total_rows('job_orders', array('client_id' => $id)),
            'view' => $url . 'job_order',
        ],

        'assigned_team' => [
            'position' => 3,
            'name' => 'assigned_team',
            'tab_name' => 'Assinged Team',
            'url' => $url . $id . '/assigned_team',
            'count' => '',
            'view' => $url . 'assigned_team'
        ],
        '2ddesign' => [
            'position' => 7,
            'name' => '2ddesign',
            'tab_name' => 'Civil Drawing',
            'url' => $url . $id . '/2ddesign',
            'count' => '',
            'view' => $url . '2ddesign'
        ],
        '3ddesign' => [
            'position' => 10,
            'name' => '3ddesign',
            'tab_name' => 'CNC Preview Design',
            'url' => $url . $id . '/3ddesign',
            'count' => '',
            'view' => $url . '3ddesign'
        ],

        'validation' => [
            'position' => 10,
            'name' => 'validation',
            'tab_name' => 'validation',
            'url' => $url . $id . '/validation',
            'count' => '',
            'view' => $url . 'validation'
        ],

        'final_design' => [
            'position' => 10,
            'name' => 'validation_final',
            'tab_name' => 'Final Production Drawing ',
            'url' => $url . $id . '/validation_final',
            'count' => '',
            'view' => $url . 'validation_final'
        ],

        'bom' => [
            'position' => 11,
            'name' => 'bom',
            'tab_name' => 'Bill Of Material (BOM)',
            'url' => $url . $id . '/bom',
            'count' => '',
            'view' => $url . 'bom'
        ],
        'bom3_dispatch' => [
            'position' => 11.2,
            'name' => 'bom3_dispatch',
            'tab_name' => 'BOM 3 Dispatch',
            'url' => $url . $id . '/bom3_dispatch',
            'count' => '',
            'view' => $url . 'bom3_dispatch'
        ],
        'production_tracker' => [
            'position' => 11.5,
            'name' => 'production_tracker',
            'tab_name' => 'Production Tracker',
            'url' => $url . $id . '/production_tracker',
            'count' => '',
            'view' => $url . 'production_tracker'
        ],

        'mom' => [
            'position' => 5,
            'name' => 'mom',
            'tab_name' => 'MOM',
            'url' => $url . $id . '/mom',
            'count' => '',
            'view' => $url . 'mom'
        ],
        'kt' => [
            'position' => 8,
            'name' => 'kt',
            'tab_name' => 'KT',
            'url' => $url . $id . '/kt',
            'count' => '',
            'view' => $url . 'kt'
        ],

        'purchase_request' => [
            'position' => 12,
            'name' => 'purchase_request',
            'tab_name' => 'Purchase Request',
            'url' => $url . $id . '/purchase_request',
            'count' => '',
            'view' => $url . 'purchase_request'
        ],
        'on_site_purchase_request' => [
            'position' => 13,
            'name' => 'on_site_purchase_request',
            'tab_name' => 'On Site Purchase Request',
            'url' => $url . $id . '/on_site_purchase_request',
            'count' => '',
            'view' => $url . 'on_site_purchase_request_new'
        ],
        'on_site_purchase_request_new' => [
            'position' => 13.5,
            'name' => 'on_site_purchase_request_new',
            'tab_name' => 'On Site Purchase Request (New)',
            'url' => $url . $id . '/on_site_purchase_request_new',
            'count' => '',
            'view' => $url . 'on_site_purchase_request',
            'hidden' => true
        ],

        'dispatch' => [
            'position' => 14,
            'name' => 'dispatch',
            'tab_name' => 'Modular Dispatch',
            'url' => $url . $id . '/dispatch',
            'count' => '',
            'view' => $url . 'dispatch'
        ],


        'loose_furniture' => [
            'position' => 15,
            'name' => 'loose_furniture',
            'tab_name' => 'Loose Furniture',
            'url' => $url . $id . '/loose_furniture',
            'count' => '',
            'view' => $url . 'loose_furniture'
        ],



        'filemanager' => [
            'position' => 16,
            'name' => 'filemanager',
            'tab_name' => 'Attachment',
            'url' => $url . $id . '/filemanager',
            'count' => '',
            'view' => $url . 'filemanager',
            'hidden' => true
        ],
        'notes' => [
            'position' => 17,
            'name' => 'notes',
            'tab_name' => 'Notes',
            'url' => $url . $id . '/notes',
            'count' => '',
            'view' => $url . 'notes',
            'hidden' => true
        ],

        'payment_record' => [
            'position' => 18,
            'name' => 'payment_record',
            'tab_name' => 'Payment Records',
            'url' => $url . $id . '/payment_record',
            'count' => '',
            'view' => $url . 'payment_record'
        ],

        'completion_file' => [
            'position' => 19,
            'name' => 'completion_file',
            'tab_name' => 'Handover Attachment',
            'url' => $url . $id . '/completion_file',
            'count' => '',
            'view' => $url . 'completion_file'
        ],






    );

    $CI = &get_instance();


    // 🔥 Tab → Table + condition mapping
    $tab_tables = [

        'timelines' => [
            'table' => 'timelines',
            'where' => []
        ],

        'mom' => [
            'table' => 'tbl_client_mom',
            'where' => []
        ],

        'bom' => [
            'table' => 'tbl_client_bom',
            'where' => []
        ],
        'production_tracker' => [
            'table' => 'production_tracker',
            'where' => []
        ],

        '2ddesign' => [
            'table' => 'tbl_client_two_d_design',
            'where' => []
        ],
        'final_design' => [
            'table' => 'tbl_client_two_d_design',
            'where' => [
                'design_type' => 'Modular Design',
                'is_final' => 1
            ]
        ],

        '3ddesign' => [
            'table' => 'tbl_client_service_request',
            'where' => ['request_type' => '3d Design']
        ],

        'project_timeline' => [
            'table' => 'tbl_client_timeline',
            'where' => []
        ],

        'on_site_purchase_request' => [
            'table' => 'tbl_client_on_site_purchase_request',
            'where' => []
        ],

        'on_site_purchase_request_new' => [
            'table' => 'tbl_client_on_site_purchase_request',
            'where' => []
        ],

        'kt' => [
            'table' => 'tbl_client_service_request',
            'where' => ['request_type' => 'KT1']
        ],
        'assigned_team' => [
            'table' => 'tbl_client_assign_team',
            'where' => ['member_profile' => 'Designer']
        ],

        'purchase_request' => [
            'table' => 'tbl_client_purchase',
            'where' => []
        ],

        'loose_furniture' => [
            'table' => 'tbl_client_service_request',
            'where' => ['request_type' => 'Loose Furniture']
        ],
        'dispatch' => [
            'table' => 'tbl_client_service_request',
            'where' => ['request_type' => 'dispatch']
        ],
        'validation' => [
            'table' => 'tbl_client_remarks',
            'where' => ['module' => 'validation']
        ],
        'completion_file' => [
            'table' => 'tbl_client_completion_file',
            'where' => []
        ],
    ];

    foreach ($tab_tables as $tab_key => $config) {

        if (isset($tabs[$tab_key])) {

            $CI->db->where('client_id', $id);

            // 🔥 Extra conditions (important)
            if (!empty($config['where'])) {
                foreach ($config['where'] as $k => $v) {
                    $CI->db->where($k, $v);
                }
            }

            $count = $CI->db->count_all_results($config['table']);

            if ($count > 0) {
                $tabs[$tab_key]['badge'] = '✔';
            }
        }
    }

    $default_tick_tabs = ['boq', 'timelines'];

    foreach ($default_tick_tabs as $tab) {
        if (isset($tabs[$tab])) {
            $tabs[$tab]['badge'] = '✔';
        }
    }

    $CI->load->helper('permission_helper');

    // Permission check: Payment Records
    $can_view_payment = (
        $CI->session->userdata('user_type') == 1 ||
        $CI->session->userdata('user_id') == 86 ||
        check_permission('payment_record') ||
        check_permission('payment_records_only_view') ||
        check_permission('payment_records_edit') ||
        check_permission('generate_demand_action')
    );
    if (!$can_view_payment) {
        unset($tabs['payment_record']);
    }

    // Permission check: Final Production Drawing
    $can_view_final_design = (
        $CI->session->userdata('user_type') == 1 ||
        check_permission('final_production_drawing')
    );
    if (!$can_view_final_design) {
        unset($tabs['final_design']);
    }

    // Permission check: Completion File
    $can_view_completion = (
        $CI->session->userdata('user_type') == 1 ||
        check_permission('completion_file')
    );
    if (!$can_view_completion) {
        unset($tabs['completion_file']);
    }

    // Permission check: Production Tracker
    $can_view_production_tracker = (
        $CI->session->userdata('user_type') == 1 ||
        in_array($desig_id, [45, 71, 72, 76, 111, 112, 113, 114, 116]) ||
        in_array($op_role, [1, 2, 3, 7, 8]) ||
        check_permission('production_tracker') ||
        check_permission('production_tracker_view') ||
        check_permission('production_tracker_edit') ||
        has_client_permission($id, 'production_tracker')
    );
    if (!$can_view_production_tracker) {
        unset($tabs['production_tracker']);
    }

    // Permission check: BOM 3 Dispatch (visible if Admin or has any BOM 3 Dispatch flow permission)
    $can_view_bom3_dispatch = (
        $CI->session->userdata('user_type') == 1 ||
        check_permission('dispatch_bom3') ||
        check_permission('dispatch_bom3_accept_verify') ||
        check_permission('dispatch_bom3_field_dispatch') ||
        check_permission('bom3_report_pendency') ||
        check_permission('bom3_display_pendency_list')
    );
    if (!$can_view_bom3_dispatch) {
        unset($tabs['bom3_dispatch']);
    }

    $user_type = $CI->session->userdata('user_type');
    $desig_id  = $CI->session->userdata('designations_id');
    $op_role   = $CI->session->userdata('operation_role_id');

    if (empty($op_role) && !empty($desig_id) && function_exists('resolve_operation_role_from_designation')) {
        $op_role = resolve_operation_role_from_designation($desig_id);
    }

    // Only Super Admin, Sr Project Coordinator (45 / role 1), SPM/Operation Manager (71, 72 / role 2), Design Manager (76 / role 3) get full bypass
    if ($user_type == 1 || in_array($desig_id, [45, 71, 72, 76]) || in_array($op_role, [1, 2, 3])) {
        $tabs = array_values($tabs);

        usort($tabs, function ($a, $b) {
            return $a['position'] <=> $b['position'];
        });

        return apply_filters('client_details_tabs', $tabs);
    }

    $designation_id = $CI->session->userdata('designations_id');

    if ($designation_id == 112 ||  $designation_id == 113 ||  $designation_id == 114 ||  $designation_id == 116 ||  $designation_id == 111) {

        $allowed_tabs = [
            'details',
            'boq',
            'bom',
            'production_tracker',
            'purchase_request',
            'on_site_purchase_request',
            'on_site_purchase_request_new',
            'dispatch',
            'loose_furniture',
        ];

        if ($can_view_final_design) {
            $allowed_tabs[] = 'final_design';
        }
        if ($can_view_completion) {
            $allowed_tabs[] = 'completion_file';
        }
        if ($can_view_payment) {
            $allowed_tabs[] = 'payment_record';
        }
        if ($can_view_bom3_dispatch) {
            $allowed_tabs[] = 'bom3_dispatch';
        }

        $can_view_timelines = (
            check_permission('design_timeline_view') ||
            check_permission('design_timeline_date_edit') ||
            check_permission('timeline_mark_done') ||
            has_client_permission($id, 'designing_timeline')
        );
        if ($can_view_timelines) {
            $allowed_tabs[] = 'timelines';
        }

        foreach ($tabs as $key => $tab) {

            if (!in_array($key, $allowed_tabs)) {
                unset($tabs[$key]);
            }
        }


        $tabs = array_values($tabs);

        usort($tabs, function ($a, $b) {
            return $a['position'] <=> $b['position'];
        });


        return apply_filters(
            'client_details_tabs',
            $tabs
        );
    }


    // Tab -> [role operation permissions] + [client-specific operation permissions]
    $tab_permission_rules = [
        'timelines' => [
            'role_perms'   => ['design_timeline_view', 'design_timeline_date_edit', 'timeline_mark_done'],
            'client_perms' => ['designing_timeline']
        ],
        'project_timeline' => [
            'role_perms'   => ['execution_timeline_only_view', 'execution_timeline_edit'],
            'client_perms' => ['execution_timeline']
        ],
        'boq' => [
            'role_perms'   => ['boq_with_price_view', 'boq_with_price_edit', 'boq_without_price_view_pdf', 'old_boq'],
            'client_perms' => ['boq', 'boq_with_price', 'without_price']
        ],
        'job_order' => [
            'role_perms'   => ['job_order_view', 'job_order_create'],
            'client_perms' => ['job_order']
        ],
        'mom' => [
            'role_perms'   => ['mom_only_view', 'mom_edit'],
            'client_perms' => ['mom']
        ],
        'kt' => [
            'role_perms'   => ['kt_only_view', 'kt_request', 'kt_done'],
            'client_perms' => ['kt']
        ],
        '2ddesign' => [
            'role_perms'   => ['civil_drawing_only_view', 'civil_drawing_add_edit'],
            'client_perms' => ['drawing']
        ],
        '3ddesign' => [
            'role_perms'   => ['3d_design_only_view', '3d_design_edit'],
            'client_perms' => ['three_d', '3d']
        ],
        'assigned_team' => [
            'role_perms'   => ['assign_team_view', 'assign_team_add'],
            'client_perms' => ['assigned_team']
        ],
        'dispatch' => [
            'role_perms'   => [
                'tab_dispatch_items_photos',
                'ready_for_dispatch',
                'dispatch_date_request',
                'dispatch_date_approval',
                'dispatch_edit',
                'dispatch_accept_reject',
                'dispatch_item_photos_add_edit',
                'dispatch_item_approve_request',
                'dispatch_item_field_check',
                'dispatch_item_status',
                'dispatch_item_query_add',
                'dispatch_item_query_resolve',
                'site_dispatch',
                'field_dispatch'
            ],
            'client_perms' => ['dispatch']
        ],
        'loose_furniture' => [
            'role_perms'   => ['loose_furniture_date_request', 'loose_furniture_edit'],
            'client_perms' => ['loose_furniture']
        ],
        'purchase_request' => [
            'role_perms'   => ['purchase_request_only_view', 'purchase_request_edit'],
            'client_perms' => ['purchase_request']
        ],
        'on_site_purchase_request' => [
            'role_perms'   => ['onsite_purchase_request_only_view', 'onsite_purchase_request_edit', 'create_on_site_purchase_request', 'on_site_request_accept_reject', 'item_received_approved', 'on_site_purchase_request_list'],
            'client_perms' => ['on_site_purchase_request']
        ],
        'on_site_purchase_request_new' => [
            'role_perms'   => ['onsite_purchase_request_only_view', 'onsite_purchase_request_edit', 'create_on_site_purchase_request', 'on_site_request_accept_reject', 'item_received_approved', 'on_site_purchase_request_list'],
            'client_perms' => ['on_site_purchase_request']
        ],
        'bom' => [
            'role_perms'   => ['bom_only_view', 'bom_edit', 'bom3_cutting_list_only_view', 'cutting_list', 'bom_list'],
            'client_perms' => ['bom']
        ],
        'production_tracker' => [
            'role_perms'   => ['production_tracker_view', 'production_tracker_edit', 'production_tracker'],
            'client_perms' => ['production_tracker']
        ],
        'validation' => [
            'role_perms'   => ['validation_only_view', 'validation_edit', 'modular_drawing_approval_reject', 'final_design_done'],
            'client_perms' => ['validation']
        ],
        'bom3_dispatch' => [
            'role_perms'   => [
                'dispatch_bom3',
                'dispatch_bom3_accept_verify',
                'dispatch_bom3_field_dispatch',
                'bom3_report_pendency',
                'bom3_display_pendency_list'
            ],
            'client_perms' => []
        ],
    ];

    foreach ($tab_permission_rules as $tab_key => $rule) {

        if (isset($tabs[$tab_key])) {

            $hasPermission = false;

            // 1. Role-based Operation Permissions (from hc_role_permissions)
            if (!empty($rule['role_perms'])) {
                foreach ($rule['role_perms'] as $rp) {
                    if (check_permission($rp)) {
                        $hasPermission = true;
                        break;
                    }
                }
            }

            // 2. Client-assigned Operation Permissions (from operation_permissions table)
            if (!$hasPermission && !empty($rule['client_perms'])) {
                foreach ($rule['client_perms'] as $cp) {
                    if (has_client_permission($id, $cp)) {
                        $hasPermission = true;
                        break;
                    }
                }
            }

            // 3. Extra logic for sales (MOM only)
            if (!$hasPermission && $tab_key == 'mom') {

                $CI->db->select('leads_id');
                $CI->db->where('client_id', $id);
                $client = $CI->db->get('tbl_client')->row();

                if ($client && !empty($client->leads_id)) {

                    $lead = $CI->db->select('permission')
                        ->where('leads_id', $client->leads_id)
                        ->get('tbl_leads')
                        ->row();

                    if ($lead && !empty($lead->permission)) {
                        $perm = json_decode($lead->permission, true);

                        if (is_array($perm) && array_key_exists($CI->session->userdata('user_id'), $perm)) {
                            $hasPermission = true; // Sales access
                        }
                    }
                }
            }

            if (!$hasPermission) {
                unset($tabs[$tab_key]);
            }
        }
    }





    $tabs = array_values($tabs);

    usort($tabs, function ($a, $b) {
        return $a['position'] <=> $b['position'];
    });

    return apply_filters('client_details_tabs', $tabs);
}





function get_client_team_members($client_id)
{
    $CI = &get_instance();

    return $CI->db
        ->select('t.user_id,t.member_profile,a.fullname,a.designations_id')
        ->from('tbl_client_assign_team t')
        ->join('tbl_account_details a', 'a.user_id=t.user_id', 'left')
        ->where('t.client_id', $client_id)
        ->where('t.status !=', 'disabled')
        ->get()
        ->result();
}


function has_client_permission($client_id, $permission_key)
{
    $CI = &get_instance();

    if ($CI->session->userdata('user_type') == 1) {
        return true;
    }

    $user_id = $CI->session->userdata('user_id');

    // If member has been disabled for this client and has no active assignment, revoke client-specific permission
    $disabled_check = $CI->db
        ->where('client_id', $client_id)
        ->where('user_id', $user_id)
        ->where('status', 'disabled')
        ->get('tbl_client_assign_team')
        ->row();
    if (!empty($disabled_check)) {
        $active_check = $CI->db
            ->where('client_id', $client_id)
            ->where('user_id', $user_id)
            ->where('status !=', 'disabled')
            ->get('tbl_client_assign_team')
            ->row();
        if (empty($active_check)) {
            return false;
        }
    }

    $check = $CI->db
        ->where([
            'client_id'     => $client_id,
            'user_id'       => $user_id,
            'permission_key' => $permission_key
        ])
        ->get('operation_permissions')
        ->row();

    return !empty($check);
}


function get_order_by_with_user($table, $where = [], $order_by = '', $join = [])
{
    $CI = &get_instance();

    $CI->db->from($table);

    // 🔗 JOIN support
    if (!empty($join)) {
        foreach ($join as $j) {
            $CI->db->join($j['table'], $j['condition'], $j['type']);
        }
    }

    if (!empty($where)) {
        $CI->db->where($where);
    }

    if (!empty($order_by)) {
        $CI->db->order_by($order_by, 'DESC');
    }

    return $CI->db->get()->result();
}

function get_module_remarks($client_id, $module, $module_id = null)
{
    $CI = &get_instance();

    $CI->db
        ->select('r.*, a.fullname')
        ->from('tbl_client_remarks r')
        ->join('tbl_account_details a', 'a.user_id = r.user_id', 'left')
        ->where([
            'r.client_id' => $client_id,
            'r.module'    => $module
        ]);


    return $CI->db
        ->order_by('r.id', 'DESC')
        ->get()
        ->result();
}

function tab_load_view($all_tab, $active)
{
    foreach ($all_tab as $key => $tab) {
        if ($tab['name'] === $active) {
            return $tab['view'];
        }
    }
    return false;
}

function tasks_details_tabs($id)
{
    // make details tab array and assign order,name,url,count
    $url = 'admin/tasks/details/';
    $tabs = array(
        'details' => [
            'position' => 1,
            'name' => 'details',
            'url' => $url . $id,
            'count' => '',
            'view' => 'admin/tasks/details/index'
        ],
        'comments' => [
            'position' => 2,
            'name' => 'comments',
            'url' => $url . $id . '/comments',
            'count' => total_rows('tbl_task_comment', array('module' => 'tasks', 'module_field_id' => $id)),
            'view' => 'admin/common/comments'
        ],
        'attachments' => [
            'position' => 3,
            'name' => 'attachments',
            'url' => $url . $id . '/attachments',
            'count' => total_rows('tbl_attachments', array('module' => 'tasks', 'module_field_id' => $id)),
            'view' => 'admin/common/attachments'
        ],
        'timesheets' => [
            'position' => 4,
            'name' => 'timesheets',
            'url' => $url . $id . '/timesheets',
            'count' => total_rows('tbl_tasks_timer', array('task_id' => $id, 'start_time !=' => 0, 'end_time !=' => 0)),
            'view' => $url . 'timesheets'
        ],
        'notes' => [
            'position' => 5,
            'name' => 'notes',
            'url' => $url . $id . '/notes',
            'count' => '',
            'view' => $url . 'notes'
        ],
        'sub_tasks' => [
            'position' => 6,
            'name' => 'sub_tasks',
            'url' => $url . $id . '/sub_tasks',
            'count' => total_rows('tbl_task', array('sub_task_id' => $id)),
            'view' => $url . 'sub_tasks'
        ],
        'activites' => [
            'position' => 7,
            'name' => 'activites',
            'url' => $url . $id . '/activites',
            'count' => total_rows('tbl_activities', array('module' => 'tasks', 'module_field_id' => $id)),
            'view' => 'admin/common/activites'
        ],
    );
    return apply_filters('tasks_details_tabs', $tabs);
}

function user_details_tabs($id)
{
    // make details tab array and assign order,name,url,count
    $url = 'admin/user/user_details/';
    $tabs = array(
        'user_details' => [
            'position' => 1,
            'name' => 'user_details',
            'url' => $url . $id,
            'count' => '',
            'view' => 'admin/user/user_details/index'
        ],
        'bank' => [
            'position' => 2,
            'name' => 'bank',
            'url' => $url . $id . '/bank',
            'count' => total_rows('tbl_employee_bank', array('user_id' => $id)),
            'view' => $url . 'bank_details'
        ],
        'document_details' => [
            'position' => 3,
            'name' => 'document_details',
            'url' => $url . $id . '/document_details',
            'count' => total_rows('tbl_employee_document', array('user_id' => $id)),
            'view' => $url . 'document_details'
        ],
        'employment_application' => [
            'position' => 4,
            'name' => 'employment_application',
            'url' => $url . $id . '/employment_application',
            'count' => '',
            'view' => 'admin/user/user_details/employment_application'
        ],
        'salary_details' => [
            'position' => 4,
            'name' => 'salary_details',
            'url' => $url . $id . '/salary_details',
            'count' => '',
            'view' => 'admin/user/salary_details'
        ],
        'timecard_details' => [
            'position' => 5,
            'name' => 'timecard_details',
            'url' => $url . $id . '/timecard_details',
            'count' => '',
            'view' => 'admin/user/timecard_details'
        ],
        'leave_details' => [
            'position' => 6,
            'name' => 'leave_details',
            'url' => $url . $id . '/leave_details',
            'count' => '',
            'view' => 'admin/user/leave_details'
        ],
        'provident_found' => [
            'position' => 7,
            'name' => 'provident_found',
            'url' => $url . $id . '/provident_found',
            'count' => '',
            'view' => 'admin/user/provident_found'
        ],
        'Overtime_details' => [
            'position' => 8,
            'name' => 'Overtime_details',
            'url' => $url . $id . '/Overtime_details',
            'count' => '',
            'view' => 'admin/user/Overtime_details'
        ],
        'tasks' => [
            'position' => 9,
            'name' => 'tasks',
            'url' => $url . $id . '/tasks',
            'count' => '',
            'view' => 'admin/user/tasks_details'
        ],
        'projects' => [
            'position' => 10,
            'name' => 'projects',
            'url' => $url . $id . '/projects',
            'count' => '',
            'view' => 'admin/user/projects_details'
        ],
        'bugs' => [
            'position' => 11,
            'name' => 'bugs',
            'url' => $url . $id . '/bugs',
            'count' => '',
            'view' => 'admin/user/bugs_details'
        ],
        'user' => [
            'position' => 12,
            'name' => 'user',
            'url' => $url . $id . '/user',
            'count' => '',
            'view' => 'admin/user/user_awardpoints'
        ],
        'notifications' => [
            'position' => 13,
            'name' => 'notifications',
            'url' => $url . $id . '/notifications',
            'count' => '',
            'view' => $url . 'notifications'
        ],
        'activities' => [
            'position' => 14,
            'name' => 'activities',
            'url' => $url . $id . '/activities',
            'count' => total_rows('tbl_activities', array('module' => 'user', 'module_field_id' => $id)),
            'view' => 'admin/common/activites'
        ],

    );
    return apply_filters('user_details_tabs', $tabs);
}

function transactions_details_tabs($id)
{
    // make details tab array and assign order,name,url,count
    $url = 'admin/transactions/view_details/';
    $tabs = array(
        'details' => [
            'position' => 1,
            'name' => 'details',
            'url' => $url . $id,
            'count' => '',
            'view' => $url . 'details'
        ],
        'tasks' => [
            'position' => 2,
            'name' => 'tasks',
            'url' => $url . $id . '/tasks',
            'count' => total_rows('tbl_task', array('transactions_id' => $id)),
            'view' => $url . 'tasks'
        ],
        'reminder' => [
            'position' => 3,
            'name' => 'reminder',
            'url' => $url . $id . '/reminder',
            'count' => total_rows('tbl_reminders', array('module_id' => $id)),
            'view' => $url . 'reminder'
        ],


    );
    return apply_filters('transactions_details_tabs', $tabs);
}

function goal_details_tabs($id)
{
    // make details tab array and assign order,name,url,count
    $url = 'admin/goal_tracking/goal_details/';
    $tabs = array(
        'details' => [
            'position' => 1,
            'name' => 'details',
            'url' => $url . $id,
            'count' => '',
            'view' => $url . 'details'
        ],
        'tasks' => [
            'position' => 2,
            'name' => 'tasks',
            'url' => $url . $id . '/tasks',
            'count' => total_rows('tbl_task', array('goal_tracking_id' => $id)),
            'view' => $url . 'task'
        ],
        'comments' => [
            'position' => 3,
            'name' => 'comments',
            'url' => $url . $id . '/comments',
            'count' => total_rows('tbl_task_comment', array('module' => 'goal_tracking', 'module_field_id' => $id)),
            'view' => 'admin/common/comments'
        ],
        'activities' => [
            'position' => 4,
            'name' => 'activities',
            'url' => $url . $id . '/activities',
            'count' => total_rows('tbl_activities', array('module' => 'goal_tracking', 'module_field_id' => $id)),
            'view' => 'admin/common/activites'
        ],


    );
    return apply_filters('goal_details_tabs', $tabs);
}

function client_project_details_tabs($id)
{
    $url = 'client/projects/project_details/';
    $tabs = array(
        'project_details' => array(
            'position' => 1,
            'name' => 'project_details',
            'url' => $url . $id,
            'count' => '',
            'view' => $url . 'details'
        ),
        'calender' => array(
            'position' => 2,
            'name' => 'calender',
            'url' => $url . $id . '/calender',
            'count' => '',
            'view' => $url . 'calender',
        ),

        'comments' => [
            'position' => 3,
            'name' => 'comments',
            'url' => $url . $id . '/comments',
            'count' => total_rows('tbl_task_comment', array('module' => 'projects', 'module_field_id' => $id)),
            'view' => $url . 'comments'
        ],
        'attachments' => [
            'position' => 4,
            'name' => 'attachments',
            'url' => $url . $id . '/attachments',
            'count' => total_rows('tbl_attachments', array('module' => 'projects', 'module_field_id' => $id)),
            'view' => $url . 'attachments'
        ],
        'timesheet' => [
            'position' => 5,
            'name' => 'timesheet',
            'url' => $url . $id . '/timesheet',
            'count' => '',
            'view' => $url . 'timesheet'
        ],
        'milestones' => [
            'position' => 6,
            'name' => 'milestones',
            'url' => $url . $id . '/milestones',
            'count' => total_rows('tbl_milestones', array('project_id' => $id)),
            'view' => $url . 'milestones'
        ],
        'tasks' => [
            'position' => 7,
            'name' => 'tasks',
            'url' => $url . $id . '/tasks',
            'count' => total_rows('tbl_task', array('project_id' => $id)),
            'view' => $url . 'task'
        ],
        'bugs' => [
            'position' => 8,
            'name' => 'bugs',
            'url' => $url . $id . '/bugs',
            'count' => total_rows('tbl_bug', array('project_id' => $id)),
            'view' => $url . 'bugs'
        ],
        'gantt' => [
            'position' => 9,
            'name' => 'gantt',
            'url' => $url . $id . '/gantt',
            'count' => '',
            'view' => $url . 'gantt_chart'
        ],
        'tickets' => [
            'position' => 10,
            'name' => 'tickets',
            'url' => $url . $id . '/tickets',
            'count' => total_rows('tbl_tickets', array('project_id' => $id)),
            'view' => $url . 'tickets'
        ],
        'invoice' => [
            'position' => 11,
            'name' => 'invoice',
            'url' => $url . $id . '/invoice',
            'count' => total_rows('tbl_invoices', array('project_id' => $id)),
            'view' => $url . 'invoice'
        ],
        'estimates' => [
            'position' => 12,
            'name' => 'estimates',
            'url' => $url . $id . '/estimates',
            'count' => total_rows('tbl_estimates', array('project_id' => $id)),
            'view' => $url . 'estimates'
        ],
        'activities' => [
            'position' => 13,
            'name' => 'activities',
            'url' => $url . $id . '/activities',
            'count' => total_rows('tbl_activities', array('module' => 'projects', 'module_field_id' => $id)),
            'view' => $url . 'activities'
        ],


    );
    return apply_filters('client_project_details_tabs', $tabs);
}

function join_data($table, $select = '*', $where = null, $join = null, $row = null)
{
    $CI = &get_instance();
    if ($select == '*') {
        $CI->db->select('*', false);
    } else {
        $CI->db->select("$select", false);
    }
    $CI->db->from($table);
    if (!empty($join)) {
        foreach ($join as $tbl => $wh) {
            $CI->db->join($tbl, $wh, 'left');
        }
    }
    if (!empty($where)) {
        $CI->db->where($where);
    }
    $CI->admin_model->staff_query($table);
    $query = $CI->db->get();
    if (!empty($row) && $row === 'array') {
        $result = $query->result_array();
    } else if (!empty($row) && $row === 'object') {
        $result = $query->result();
    } else {
        $result = $query->row();
    }
    return $result;
}

function get_sales_currency($sales_info)
{
    if (!empty($sales_info->system_currency)) {
        $currency = get_row('tbl_currencies', array('code' => $sales_info->system_currency));
    } else {
        $currency = get_row('tbl_currencies', array('code' => config_item('default_currency')));
    }
    if (!empty($currency)) {
        $sales_info->main_currency_code = $currency->code;
        $sales_info->symbol = $currency->symbol;
    } else {
        $sales_info->main_currency_code = 'USD';
        $sales_info->symbol = '$';
    }
    $currency = apply_filters('sales_currency', $sales_info);
    return $currency;
}

function generate_qrcode($data, $number = 6)
{
    $CI = &get_instance();
    $CI->load->library('qrcode');
    $qr = new QRCode();
    // create QR Code with image
    $qr->setErrorCorrectLevel(QR_ERROR_CORRECT_LEVEL_L);
    $qr->setTypeNumber($number);
    $qr->addData($data);
    $qr->make();
    // create image string code and return as img src
    $image = $qr->createImage(2, 4);
    ob_start();
    imagegif($image);
    $image_string = base64_encode(ob_get_contents());
    ob_end_clean();
    return '<img src="data:image/gif;base64,' . $image_string . '" />';
}

if (!function_exists('strtolower')) {
    function strtolower($str) {}
}

if (!function_exists('generate_on_site_purchase_no')) {
    function generate_on_site_purchase_no($client_id, $exclude_purchase_id = null)
    {
        $ci = &get_instance();
        $client_row = $ci->db->select('client_sr_id')->where('client_id', $client_id)->get('tbl_client')->row();
        $client_code = (!empty($client_row) && !empty($client_row->client_sr_id)) ? trim($client_row->client_sr_id) : ('HC' . $client_id);

        $ci->db->select('purchase_no')->where('client_id', $client_id);
        if (!empty($exclude_purchase_id)) {
            $ci->db->where('id !=', $exclude_purchase_id);
        }
        $existing = $ci->db->get('tbl_client_on_site_purchase')->result();

        $max_seq = 0;
        foreach ($existing as $ep) {
            if (!empty($ep->purchase_no)) {
                $parts = explode('-', $ep->purchase_no);
                $last_part = end($parts);
                if (is_numeric($last_part)) {
                    $num = (int)$last_part;
                    if ($num > $max_seq) {
                        $max_seq = $num;
                    }
                }
            }
        }
        if ($max_seq === 0) {
            $max_seq = count($existing);
        }

        $next_seq = sprintf('%02d', $max_seq + 1);
        return 'OSPR-' . $client_code . '-' . $next_seq;
    }
}

if (!function_exists('get_client_list_tabs_config')) {
    /**
     * Top navigation tabs configuration shared across manage_client and client sub-tabs.
     */
    function get_client_list_tabs_config()
    {
        $CI = &get_instance();
        $CI->load->helper('permission_helper');
        $user_type = $CI->session->userdata('user_type');
        $can = function ($key) {
            return function_exists('check_permission') && check_permission($key);
        };

        return [
            ['active_id' => 1,  'label' => lang('client_list'),                   'url' => base_url('admin/client/manage_client'),         'permission' => true],
            ['active_id' => 17, 'label' => 'Job Order',                           'url' => base_url('admin/client/job_order_list'),        'permission' => ($user_type == 1 || $can('job_order_view') || $can('tab_job_order'))],
            ['active_id' => 19, 'label' => 'BOM 3 Dispatch File',                 'url' => base_url('admin/client/bom3_dispatch_list'),       'permission' => ($user_type == 1 || $can('tab_bom3_dispatch_list'))],
            ['active_id' => 20, 'label' => 'Site Challenge & Response',           'url' => base_url('admin/client/site_challenge_response'),  'permission' => ($user_type == 1 || $can('tab_site_challenge_response'))],
            ['active_id' => 2,  'label' => lang('Esclation'),                     'url' => base_url('admin/client/esclation'),                'permission' => ($user_type == 1 || $can('tab_escalation'))],
            ['active_id' => 3,  'label' => lang('Pending Esclation'),             'url' => base_url('admin/client/esclation_pending'),     'permission' => ($user_type == 1 || $can('tab_pending_escalation'))],
            ['active_id' => 4,  'label' => lang('QC Design'),                     'url' => base_url('admin/client/qc_design'),             'permission' => ($user_type == 1 || $can('tab_qc_design'))],
            ['active_id' => 5,  'label' => lang('Production Drawing'),            'url' => base_url('admin/client/final_validation_design'), 'permission' => ($user_type == 1 || $can('tab_final_validation_design'))],
            ['active_id' => 6,  'label' => lang('MOM / Checklist List'),          'url' => base_url('admin/client/mom_checklist'),         'permission' => ($user_type == 1 || $can('tab_mom_checklist_list'))],
            ['active_id' => 7,  'label' => lang('Civil Drawing'),                 'url' => base_url('admin/client/civil_drawing_list'),    'permission' => ($user_type == 1 || $can('tab_civil_drawing'))],
            ['active_id' => 8,  'label' => lang('KT Request List'),               'url' => base_url('admin/client/kt_request_list'),        'permission' => ($user_type == 1 || $can('tab_kt_request_list'))],
            ['active_id' => 9,  'label' => lang('3D Design List'),                'url' => base_url('admin/client/three_d_design_list'),    'permission' => ($user_type == 1 || $can('tab_design_3d_list'))],
            ['active_id' => 10, 'label' => lang('BOM / Cutting List'),            'url' => base_url('admin/client/bom_list'),               'permission' => ($user_type == 1 || $can('tab_bom_checklist_list'))],
            ['active_id' => 11, 'label' => lang('Purchase Request List'),         'url' => base_url('admin/client/purchase_request_list'),  'permission' => ($user_type == 1 || $can('tab_purchase_request_list'))],
            ['active_id' => 12, 'label' => lang('On Site Purchase Request List'), 'url' => base_url('admin/client/on_site_purchase_list'),  'permission' => ($user_type == 1 || $can('tab_onsite_purchase_request_list') || $can('site_dispatch') || $can('field_dispatch'))],
            ['active_id' => 13, 'label' => 'Modular Dispatch',                    'url' => base_url('admin/client/dispatch_list'),          'permission' => ($user_type == 1 || $can('tab_dispatch_items_photos'))],
            ['active_id' => 14, 'label' => lang('Loose Furniture List'),          'url' => base_url('admin/client/loose_furniture_list'),   'permission' => ($user_type == 1 || $can('tab_loose_furniture_list'))],
            ['active_id' => 15, 'label' => 'Monthly Payment Plan',                'url' => base_url('admin/client/monthly_payment_plan'),   'permission' => ($user_type == 1 || $can('tab_monthly_payment_plan'))],
            ['active_id' => 16, 'label' => 'Payment Section',                     'url' => base_url('admin/client/payment_section'),        'permission' => ($user_type == 1 || $can('tab_payment_section'))],
        ];
    }
}

if (!function_exists('get_client_dispatch_payment_summary')) {
    /**
     * Compute client BOQ total, paid amount, balance, and 100% payment verification status.
     */
    function get_client_dispatch_payment_summary($client_id, $client_details = null)
    {
        $CI = &get_instance();
        $CI->load->database();
        $client_id = (int) $client_id;

        if (empty($client_details) && $client_id > 0) {
            $client_details = $CI->db
                ->select('client_id, leads_id, freeze_boq_amount')
                ->where('client_id', $client_id)
                ->get('tbl_client')
                ->row();
        }

        $latest_proposal = $CI->db
            ->where('client_id', $client_id)
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('proposals')
            ->row();

        if (empty($latest_proposal) && !empty($client_details->leads_id)) {
            $latest_proposal = $CI->db
                ->where('lead_id', $client_details->leads_id)
                ->order_by('id', 'DESC')
                ->limit(1)
                ->get('proposals')
                ->row();
        }

        $total_amount = !empty($latest_proposal) ? (float) $latest_proposal->totalToBePaid : 0.0;
        if ($total_amount <= 0 && !empty($client_details->freeze_boq_amount)) {
            $total_amount = (float) $client_details->freeze_boq_amount;
        }

        $paid_row = $CI->db
            ->select_sum('paid_amount')
            ->where('client_id', $client_id)
            ->get('tbl_client_payment_record')
            ->row();
        $total_paid = !empty($paid_row->paid_amount) ? (float) $paid_row->paid_amount : 0.0;

        $balance = $total_amount - $total_paid;
        $is_full_payment_received = ($total_amount > 0 && $balance <= 1.0);

        return [
            'total_amount'             => $total_amount,
            'total_paid'               => $total_paid,
            'balance'                  => $balance,
            'is_full_payment_received' => $is_full_payment_received,
        ];
    }
}

if (!function_exists('ensure_proposal_discount_settings_table')) {
    /**
     * Ensure tbl_proposal_category_discount_settings exists and is seeded with active main categories.
     */
    function ensure_proposal_discount_settings_table()
    {
        $CI =& get_instance();
        $CI->load->database();

        if (!$CI->db->table_exists('tbl_proposal_category_discount_settings')) {
            $CI->db->query("
                CREATE TABLE IF NOT EXISTS `tbl_proposal_category_discount_settings` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `category_id` INT(11) NULL DEFAULT NULL,
                    `category_name` VARCHAR(255) NOT NULL,
                    `regional_manager_max_discount` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                    `other_user_max_discount` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                    `updated_by` INT(11) NULL DEFAULT NULL,
                    `created_at` DATETIME NULL DEFAULT NULL,
                    `updated_at` DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_category_name` (`category_name`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        // Only seed/manage the 2 discount-eligible categories
        $allowed_categories = [
            'Wooden Work'                         => ['rm' => 30.00, 'other' => 25.00],
            'Electrical + Plumbing + Civil (EPC)' => ['rm' => 10.00, 'other' => 8.00],
        ];

        $main_cats = $CI->db
            ->select('category_id, category_name')
            ->from('tbl_category')
            ->where('main_category_id', 0)
            ->where_in('category_name', array_keys($allowed_categories))
            ->order_by('category_id', 'ASC')
            ->get()
            ->result();

        $cat_id_map = [];
        if (!empty($main_cats)) {
            foreach ($main_cats as $mc) {
                $cat_id_map[strtolower(trim((string)$mc->category_name))] = (int)$mc->category_id;
            }
        }

        // Remove any extra non-discountable categories if present
        $CI->db->where_not_in('category_name', array_keys($allowed_categories));
        $CI->db->delete('tbl_proposal_category_discount_settings');

        $now = date('Y-m-d H:i:s');
        foreach ($allowed_categories as $cat_name => $def) {
            $cid = $cat_id_map[strtolower($cat_name)] ?? null;
            $exists = $CI->db
                ->where('LOWER(TRIM(category_name)) =', strtolower($cat_name))
                ->get('tbl_proposal_category_discount_settings')
                ->row();
            if (empty($exists)) {
                $CI->db->insert('tbl_proposal_category_discount_settings', [
                    'category_id'                   => $cid,
                    'category_name'                 => $cat_name,
                    'regional_manager_max_discount' => $def['rm'],
                    'other_user_max_discount'       => $def['other'],
                    'created_at'                    => $now,
                    'updated_at'                    => $now,
                ]);
            } elseif (empty($exists->category_id) && !empty($cid)) {
                $CI->db->where('id', (int)$exists->id)->update('tbl_proposal_category_discount_settings', [
                    'category_id' => $cid,
                ]);
            }
        }
    }
}

if (!function_exists('get_proposal_category_discount_settings')) {
    /**
     * Fetch all category-wise discount settings ordered by category ID/name.
     */
    function get_proposal_category_discount_settings()
    {
        $CI =& get_instance();
        ensure_proposal_discount_settings_table();

        return $CI->db
            ->select('d.*, a.fullname AS updated_by_name')
            ->from('tbl_proposal_category_discount_settings d')
            ->join('tbl_account_details a', 'a.user_id = d.updated_by', 'left')
            ->order_by('CASE WHEN d.category_id IS NULL THEN 1 ELSE 0 END', 'ASC', false)
            ->order_by('d.category_id', 'ASC')
            ->order_by('d.category_name', 'ASC')
            ->get()
            ->result();
    }
}

if (!function_exists('get_proposal_discount_limits_context')) {
    /**
     * Resolve current user's role ('admin' | 'regional_manager' | 'other') and category discount maps.
     */
    function get_proposal_discount_limits_context($user_id = null)
    {
        $CI =& get_instance();
        $CI->load->database();
        ensure_proposal_discount_settings_table();

        $uid = !empty($user_id) ? (int)$user_id : (int)$CI->session->userdata('user_id');
        $user_type = 0;
        if (!empty($uid) && $uid === (int)$CI->session->userdata('user_id')) {
            $user_type = (int)$CI->session->userdata('user_type');
        }
        if ($user_type <= 0 && $uid > 0) {
            $urow = $CI->db->select('role_id')->where('user_id', $uid)->get('tbl_users')->row();
            $user_type = !empty($urow) ? (int)$urow->role_id : 0;
        }

        $is_admin = ($user_type === 1);
        $acc = ($uid > 0) ? $CI->db->select('regional_manager')->where('user_id', $uid)->get('tbl_account_details')->row() : null;
        $is_regional_manager = (!$is_admin && !empty($acc) && (int)$acc->regional_manager === 1);

        $rows = $CI->db->get('tbl_proposal_category_discount_settings')->result();
        $by_name = [];
        $by_id = [];

        foreach ($rows as $row) {
            if ($is_admin) {
                $allowed = 100.0;
            } elseif ($is_regional_manager) {
                $allowed = (float)$row->regional_manager_max_discount;
            } else {
                $allowed = (float)$row->other_user_max_discount;
            }
            $name_key = strtolower(trim((string)$row->category_name));
            if ($name_key !== '') {
                $by_name[$name_key] = $allowed;
            }
            if (!empty($row->category_id)) {
                $by_id[(int)$row->category_id] = $allowed;
            }
        }

        return [
            'is_admin'            => $is_admin,
            'is_regional_manager' => $is_regional_manager,
            'role_key'            => $is_admin ? 'admin' : ($is_regional_manager ? 'regional_manager' : 'other'),
            'default_max'         => $is_admin ? 100.0 : 0.0,
            'by_name'             => $by_name,
            'by_id'               => $by_id,
        ];
    }
}

if (!function_exists('get_proposal_category_max_discount')) {
    /**
     * Get max allowed discount % for a category name / ID using DB settings.
     */
    function get_proposal_category_max_discount($category_name = '', $category_id = null, $context = null)
    {
        if ($context === null) {
            $context = get_proposal_discount_limits_context();
        }
        if (!empty($context['is_admin'])) {
            return 100.0;
        }
        $name_key = strtolower(trim((string)$category_name));
        if ($name_key !== '' && array_key_exists($name_key, $context['by_name'])) {
            return (float)$context['by_name'][$name_key];
        }
        if (!empty($category_id) && array_key_exists((int)$category_id, $context['by_id'])) {
            return (float)$context['by_id'][(int)$category_id];
        }
        return (float)($context['default_max'] ?? 0.0);
    }
}

if (!function_exists('ensure_proposal_site_handling_table')) {
    /**
     * Ensure tbl_proposal_site_handling_settings exists and is seeded for Regional Manager & Other User.
     */
    function ensure_proposal_site_handling_table()
    {
        $CI =& get_instance();
        $CI->load->database();

        if (!$CI->db->table_exists('tbl_proposal_site_handling_settings')) {
            $CI->db->query("
                CREATE TABLE IF NOT EXISTS `tbl_proposal_site_handling_settings` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `role_key` VARCHAR(50) NOT NULL,
                    `role_label` VARCHAR(100) NOT NULL,
                    `min_charge_percent` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
                    `max_charge_percent` DECIMAL(6,2) NOT NULL DEFAULT 7.00,
                    `updated_by` INT(11) NULL DEFAULT NULL,
                    `created_at` DATETIME NULL DEFAULT NULL,
                    `updated_at` DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_role_key` (`role_key`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        $roles = [
            'regional_manager' => ['label' => 'Regional Manager', 'min' => 0.00, 'max' => 7.00],
            'other'            => ['label' => 'Other User',       'min' => 0.00, 'max' => 7.00],
        ];

        $now = date('Y-m-d H:i:s');
        foreach ($roles as $rkey => $def) {
            $exists = $CI->db->where('role_key', $rkey)->get('tbl_proposal_site_handling_settings')->row();
            if (empty($exists)) {
                $CI->db->insert('tbl_proposal_site_handling_settings', [
                    'role_key'           => $rkey,
                    'role_label'         => $def['label'],
                    'min_charge_percent' => $def['min'],
                    'max_charge_percent' => $def['max'],
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ]);
            }
        }
    }
}

if (!function_exists('get_proposal_site_handling_settings')) {
    /**
     * Fetch role-wise Site Handling Charges (%) settings.
     */
    function get_proposal_site_handling_settings()
    {
        $CI =& get_instance();
        ensure_proposal_site_handling_table();

        return $CI->db
            ->select('s.*, a.fullname AS updated_by_name')
            ->from('tbl_proposal_site_handling_settings s')
            ->join('tbl_account_details a', 'a.user_id = s.updated_by', 'left')
            ->order_by("CASE WHEN s.role_key = 'regional_manager' THEN 1 ELSE 2 END", 'ASC', false)
            ->get()
            ->result();
    }
}

if (!function_exists('get_proposal_site_handling_context')) {
    /**
     * Resolve current user's Site Handling Charges (%) limits.
     * Admin has NO limits (unlimited); Regional Manager & Other User read from DB.
     */
    function get_proposal_site_handling_context($user_id = null)
    {
        $CI =& get_instance();
        $CI->load->database();
        ensure_proposal_site_handling_table();

        $uid = !empty($user_id) ? (int)$user_id : (int)$CI->session->userdata('user_id');
        $user_type = 0;
        if (!empty($uid) && $uid === (int)$CI->session->userdata('user_id')) {
            $user_type = (int)$CI->session->userdata('user_type');
        }
        if ($user_type <= 0 && $uid > 0) {
            $urow = $CI->db->select('role_id')->where('user_id', $uid)->get('tbl_users')->row();
            $user_type = !empty($urow) ? (int)$urow->role_id : 0;
        }

        $is_admin = ($user_type === 1);
        if ($is_admin) {
            return [
                'is_admin'            => true,
                'is_regional_manager' => false,
                'role_key'            => 'admin',
                'min_percent'         => 0.0,
                'max_percent'         => null,
                'unlimited'           => true,
            ];
        }

        $acc = ($uid > 0) ? $CI->db->select('regional_manager')->where('user_id', $uid)->get('tbl_account_details')->row() : null;
        $is_regional_manager = (!empty($acc) && (int)$acc->regional_manager === 1);
        $role_key = $is_regional_manager ? 'regional_manager' : 'other';

        $row = $CI->db->where('role_key', $role_key)->get('tbl_proposal_site_handling_settings')->row();
        $min_pct = !empty($row) ? (float)$row->min_charge_percent : 0.0;
        $max_pct = !empty($row) ? (float)$row->max_charge_percent : 7.0;
        if ($max_pct < $min_pct) {
            $max_pct = $min_pct;
        }

        return [
            'is_admin'            => false,
            'is_regional_manager' => $is_regional_manager,
            'role_key'            => $role_key,
            'min_percent'         => $min_pct,
            'max_percent'         => $max_pct,
            'unlimited'           => false,
        ];
    }
}

if (!function_exists('ensure_proposal_category_lock_columns')) {
    /**
     * Ensure lock tracking columns exist on proposal_floor_categories so Admin-set
     * discounts remain locked across subsequent edits/versions by non-admin roles.
     */
    function ensure_proposal_category_lock_columns()
    {
        $CI =& get_instance();
        $CI->load->database();

        if (!$CI->db->table_exists('proposal_floor_categories')) {
            return;
        }
        if (!$CI->db->field_exists('is_discount_locked', 'proposal_floor_categories')) {
            $CI->db->query("ALTER TABLE `proposal_floor_categories` ADD COLUMN `is_discount_locked` TINYINT(1) NOT NULL DEFAULT 0 AFTER `total`");
        }
        if (!$CI->db->field_exists('locked_by', 'proposal_floor_categories')) {
            $CI->db->query("ALTER TABLE `proposal_floor_categories` ADD COLUMN `locked_by` INT(11) NULL DEFAULT NULL AFTER `is_discount_locked`");
        }
        if (!$CI->db->field_exists('locked_discount', 'proposal_floor_categories')) {
            $CI->db->query("ALTER TABLE `proposal_floor_categories` ADD COLUMN `locked_discount` DECIMAL(6,2) NULL DEFAULT NULL AFTER `locked_by`");
        }
    }
}

if (!function_exists('is_proposal_admin_user')) {
    /**
     * Check whether a given user_id is an Admin (role_id === 1).
     */
    function is_proposal_admin_user($user_id = 0)
    {
        $uid = (int)$user_id;
        if ($uid <= 0) {
            return false;
        }
        $CI =& get_instance();
        $CI->load->database();
        $row = $CI->db->select('role_id')->where('user_id', $uid)->get('tbl_users')->row();
        return (!empty($row) && (int)$row->role_id === 1);
    }
}

if (!function_exists('get_min_non_admin_category_discount')) {
    /**
     * Return lowest configured max discount (%) across non-admin roles for a category.
     */
    function get_min_non_admin_category_discount($category_name = '', $category_id = null)
    {
        $CI =& get_instance();
        $CI->load->database();
        ensure_proposal_discount_settings_table();

        $name_key = trim((string)$category_name);
        $row = null;
        if ($name_key !== '') {
            $row = $CI->db
                ->where('LOWER(TRIM(category_name)) =', strtolower($name_key))
                ->get('tbl_proposal_category_discount_settings')
                ->row();
        }
        if (empty($row) && !empty($category_id)) {
            $row = $CI->db
                ->where('category_id', (int)$category_id)
                ->get('tbl_proposal_category_discount_settings')
                ->row();
        }
        if (empty($row)) {
            return 0.0;
        }
        return min((float)$row->regional_manager_max_discount, (float)$row->other_user_max_discount);
    }
}

if (!function_exists('get_proposal_category_lock_state')) {
    /**
     * Determine whether a category discount row is locked by Admin and its locked value.
     * Supports both explicit per-category lock columns and legacy Admin-updated rows.
     */
    function get_proposal_category_lock_state($category_row, $proposal_row = null)
    {
        $cat = is_object($category_row) ? (array)$category_row : (is_array($category_row) ? $category_row : []);
        $saved_discount = isset($cat['discount']) ? (float)$cat['discount'] : 0.0;

        if (!empty($cat['is_discount_locked']) && (int)$cat['is_discount_locked'] === 1) {
            $locked_val = (isset($cat['locked_discount']) && $cat['locked_discount'] !== null && $cat['locked_discount'] !== '')
                ? (float)$cat['locked_discount']
                : $saved_discount;
            return [
                'is_locked'       => true,
                'locked_by'       => !empty($cat['locked_by']) ? (int)$cat['locked_by'] : null,
                'locked_discount' => $locked_val,
            ];
        }

        // Legacy compatibility: proposals previously edited by an Admin above normal limits
        $updated_by = is_object($proposal_row)
            ? (int)($proposal_row->updated_by ?? 0)
            : (is_array($proposal_row) ? (int)($proposal_row['updated_by'] ?? 0) : 0);

        if ($updated_by > 0 && is_proposal_admin_user($updated_by)) {
            $min_team_limit = get_min_non_admin_category_discount($cat['category_name'] ?? '', $cat['category_name_id'] ?? null);
            if ($saved_discount > ($min_team_limit + 0.0001)) {
                return [
                    'is_locked'       => true,
                    'locked_by'       => $updated_by,
                    'locked_discount' => $saved_discount,
                ];
            }
        }

        return [
            'is_locked'       => false,
            'locked_by'       => null,
            'locked_discount' => null,
        ];
    }
}

if (!function_exists('ensure_client_demand_milestone_table')) {
    /**
     * Ensure table for client payment demand milestone completion exists.
     */
    function ensure_client_demand_milestone_table()
    {
        static $checked = false;
        if ($checked) {
            return true;
        }

        $CI = &get_instance();
        if (!$CI->db->table_exists('tbl_client_demand_milestone_status')) {
            $CI->db->query("
                CREATE TABLE IF NOT EXISTS `tbl_client_demand_milestone_status` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `client_id` INT(11) NOT NULL,
                    `payment_plan` VARCHAR(50) NOT NULL DEFAULT '',
                    `stage_index` INT(11) NOT NULL DEFAULT 0,
                    `stage_title` VARCHAR(150) NOT NULL DEFAULT '',
                    `status` VARCHAR(20) NOT NULL DEFAULT 'Done',
                    `completed_by` INT(11) DEFAULT NULL,
                    `completed_at` DATETIME DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_client_plan_stage` (`client_id`, `payment_plan`, `stage_index`),
                    KEY `idx_client_id` (`client_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        $checked = true;
        return true;
    }
}

if (!function_exists('get_client_demand_milestones_data')) {
    /**
     * Build payment demand milestone schedule with separate:
     * - `status`: driven by Advance (`tbl_client.amount_received`) & Timeline (`timeline_task_status`)
     * - `demand_status`: driven by explicit Done actions in `tbl_client_demand_milestone_status`
     */
    function get_client_demand_milestones_data($client_details, $fallback_plan3 = false)
    {
        $client_id = is_object($client_details)
            ? (int)($client_details->client_id ?? 0)
            : (is_array($client_details) ? (int)($client_details['client_id'] ?? 0) : (int)$client_details);

        $raw_plan = is_object($client_details)
            ? trim((string)($client_details->payment_plan ?? ''))
            : (is_array($client_details) ? trim((string)($client_details['payment_plan'] ?? '')) : '');

        $amount_received = is_object($client_details)
            ? (float)($client_details->amount_received ?? 0)
            : (is_array($client_details) ? (float)($client_details['amount_received'] ?? 0) : 0.0);

        $plan_definitions = [
            'Plan 1' => [
                ['title' => 'Advance', 'percent' => 10],
                ['title' => 'After designer visit', 'percent' => 10],
                ['title' => 'Before start of site work', 'percent' => 40],
                ['title' => 'Before validation of site', 'percent' => 20],
                ['title' => 'Before Dispatch', 'percent' => 20],
            ],
            'Plan 2' => [
                ['title' => 'Advance', 'percent' => 10],
                ['title' => 'After designer visit', 'percent' => 10],
                ['title' => 'Before validation of site', 'percent' => 40],
                ['title' => 'Before Dispatch', 'percent' => 40],
            ],
            'Plan 3' => [
                ['title' => 'Advance', 'percent' => 10],
                ['title' => 'After designer visit', 'percent' => 10],
                ['title' => 'Before validation of site', 'percent' => 40],
                ['title' => 'Before start of site work', 'percent' => 20],
                ['title' => 'Before Dispatch', 'percent' => 20],
            ],
        ];

        $plan = $raw_plan;
        if (!isset($plan_definitions[$plan]) && $fallback_plan3) {
            $plan = 'Plan 3';
        }

        if (!isset($plan_definitions[$plan]) || $client_id <= 0) {
            return [
                'plan'                => $plan,
                'milestones'          => [],
                'first_pending_index' => -1,
                'required_percent'    => 0,
                'current_stage'       => 'Advance',
            ];
        }

        ensure_client_demand_milestone_table();

        $CI = &get_instance();

        // 1. Fetch timeline task statuses for STATUS column & Shortfall Alert
        $timeline_rows = $CI->db
            ->where('client_id', $client_id)
            ->get('timeline_task_status')
            ->result();

        $timeline_map = [];
        foreach ($timeline_rows as $tr) {
            if (!empty($tr->task_name)) {
                $timeline_map[$tr->task_name] = !empty($tr->status) ? $tr->status : 'Pending';
            }
        }

        $advanceStatus    = ($amount_received > 0) ? 'Done' : 'Pending';
        $designerStatus   = $timeline_map['designer_site_visit_date'] ?? 'Pending';
        $siteStartStatus  = $timeline_map['site_start_date'] ?? 'Pending';
        $validationStatus = $timeline_map['site_validation'] ?? 'Pending';
        $dispatchStatus   = $timeline_map['dispatch_date'] ?? 'Pending';

        $stage_status_by_title = [
            'Advance'                   => $advanceStatus,
            'After designer visit'      => $designerStatus,
            'Before start of site work' => $siteStartStatus,
            'Before validation of site' => $validationStatus,
            'Before Dispatch'           => $dispatchStatus,
        ];

        // Required percent & current stage remain driven by Advance + Timeline status
        $required_percent = 0;
        $current_stage = 'Advance';

        if ($advanceStatus == 'Done') {
            $required_percent = 10;
            $current_stage = 'Advance';
        }
        if ($designerStatus == 'Done') {
            $required_percent = 20;
            $current_stage = 'After designer visit';
        }
        if ($plan == 'Plan 1') {
            if ($siteStartStatus == 'Done') {
                $required_percent = 60;
                $current_stage = 'Before start of site work';
            }
            if ($validationStatus == 'Done') {
                $required_percent = 80;
                $current_stage = 'Before validation';
            }
            if ($dispatchStatus == 'Done') {
                $required_percent = 100;
                $current_stage = 'Before Dispatch';
            }
        } elseif ($plan == 'Plan 2') {
            if ($validationStatus == 'Done') {
                $required_percent = 60;
                $current_stage = 'Before validation';
            }
            if ($dispatchStatus == 'Done') {
                $required_percent = 100;
                $current_stage = 'Before Dispatch';
            }
        } elseif ($plan == 'Plan 3') {
            if ($validationStatus == 'Done') {
                $required_percent = 60;
                $current_stage = 'Before validation';
            }
            if ($siteStartStatus == 'Done') {
                $required_percent = 80;
                $current_stage = 'Before start of site work';
            }
            if ($dispatchStatus == 'Done') {
                $required_percent = 100;
                $current_stage = 'Before Dispatch';
            }
        }

        // 2. Fetch explicit demand letter Done records for ACTION / DEMAND LETTER column
        $rows = $CI->db
            ->where('client_id', $client_id)
            ->where('payment_plan', $plan)
            ->get('tbl_client_demand_milestone_status')
            ->result();

        $done_map = [];
        foreach ($rows as $r) {
            if (strcasecmp(trim((string)$r->status), 'Done') === 0) {
                $done_map[(int)$r->stage_index] = $r;
            }
        }

        $milestones = [];
        $first_pending_index = -1;

        foreach ($plan_definitions[$plan] as $idx => $def) {
            $is_demand_done = isset($done_map[$idx]);
            if (!$is_demand_done && $first_pending_index === -1) {
                $first_pending_index = $idx;
            }

            $milestones[] = [
                'title'         => $def['title'],
                'percent'       => $def['percent'],
                'status'        => $stage_status_by_title[$def['title']] ?? 'Pending',
                'demand_status' => $is_demand_done ? 'Done' : 'Pending',
                'completed_at'  => $is_demand_done ? ($done_map[$idx]->completed_at ?? null) : null,
                'completed_by'  => $is_demand_done ? ($done_map[$idx]->completed_by ?? null) : null,
            ];
        }

        return [
            'plan'                => $plan,
            'milestones'          => $milestones,
            'first_pending_index' => $first_pending_index,
            'required_percent'    => $required_percent,
            'current_stage'       => $current_stage,
        ];
    }
}

if (!function_exists('format_client_full_address')) {
    /**
     * Format full client/site address without duplicate city/zipcode fragments.
     * Prefers site_* address columns when set, falling back to primary address columns.
     */
    function format_client_full_address($row, $prefix = '')
    {
        if (empty($row)) {
            return '';
        }

        $get = function ($key) use ($row, $prefix) {
            $k = $prefix . $key;
            if (is_object($row)) {
                return isset($row->$k) ? (string)$row->$k : (isset($row->$key) ? (string)$row->$key : '');
            }
            if (is_array($row)) {
                return isset($row[$k]) ? (string)$row[$k] : (isset($row[$key]) ? (string)$row[$key] : '');
            }
            return '';
        };

        $clean = function ($val) {
            return trim(preg_replace('/\s+/', ' ', (string)$val));
        };

        $site_addr = $clean($get('site_address'));
        $addr      = $clean($get('address'));
        $street    = ($site_addr !== '') ? $site_addr : $addr;

        $city  = $clean($get('site_city') ?: $get('city'));
        $state = $clean($get('site_state') ?: $get('state'));
        $zip   = $clean($get('site_zipcode') ?: $get('zipcode'));

        $parts = [];
        if ($street !== '') {
            $parts[] = rtrim($street, ", ");
        }

        $seen = strtolower($street);
        if ($city !== '' && ($seen === '' || strpos($seen, strtolower($city)) === false)) {
            $parts[] = $city;
            $seen .= ' ' . strtolower($city);
        }
        if ($state !== '' && ($seen === '' || strpos($seen, strtolower($state)) === false)) {
            $parts[] = $state;
            $seen .= ' ' . strtolower($state);
        }

        $full = implode(', ', $parts);
        if ($zip !== '' && ($seen === '' || strpos($seen, strtolower($zip)) === false)) {
            $full = ($full !== '') ? ($full . ' - ' . $zip) : $zip;
        }

        return trim($full);
    }
}

if (!function_exists('get_clients_assigned_pm_supervisor_map')) {
    /**
     * Batch-fetch assigned Project Manager and Supervisor names per client from tbl_client_assign_team.
     *
     * @param array $client_ids
     * @return array<int, array{project_manager: string, supervisor: string}>
     */
    function get_clients_assigned_pm_supervisor_map($client_ids)
    {
        $cids = [];
        if (!empty($client_ids) && is_array($client_ids)) {
            foreach ($client_ids as $cid) {
                $cid = (int)$cid;
                if ($cid > 0) {
                    $cids[$cid] = $cid;
                }
            }
        }
        $cids = array_values($cids);
        if (empty($cids)) {
            return [];
        }

        $CI = &get_instance();
        $rows = $CI->db
            ->select('t.client_id, t.member_profile, a.fullname')
            ->from('tbl_client_assign_team t')
            ->join('tbl_account_details a', 'a.user_id = t.user_id', 'left')
            ->where_in('t.client_id', $cids)
            ->where_in('t.member_profile', ['Project Manager', 'Supervisor'])
            ->group_start()
                ->where('t.status', 'active')
                ->or_where('t.status IS NULL', null, false)
                ->or_where('t.status', '')
            ->group_end()
            ->order_by('t.id', 'ASC')
            ->get()
            ->result();

        $temp = [];
        foreach ($rows as $row) {
            $cid  = (int)$row->client_id;
            $name = trim((string)($row->fullname ?? ''));
            if ($name === '') {
                continue;
            }
            if (!isset($temp[$cid])) {
                $temp[$cid] = ['pm' => [], 'sup' => []];
            }
            $profile = trim((string)($row->member_profile ?? ''));
            if ($profile === 'Project Manager') {
                if (!in_array($name, $temp[$cid]['pm'], true)) {
                    $temp[$cid]['pm'][] = $name;
                }
            } elseif ($profile === 'Supervisor') {
                if (!in_array($name, $temp[$cid]['sup'], true)) {
                    $temp[$cid]['sup'][] = $name;
                }
            }
        }

        $result = [];
        foreach ($cids as $cid) {
            $result[$cid] = [
                'project_manager' => isset($temp[$cid]['pm']) ? implode(', ', $temp[$cid]['pm']) : '',
                'supervisor'      => isset($temp[$cid]['sup']) ? implode(', ', $temp[$cid]['sup']) : '',
            ];
        }
        return $result;
    }
}

if (!function_exists('get_crm_canonical_regions')) {
    /**
     * Canonical CRM operational regions used across dropdown filters & assignments.
     */
    function get_crm_canonical_regions()
    {
        return ['Faridabad', 'Gurugram', 'Noida'];
    }
}

if (!function_exists('normalize_crm_region')) {
    /**
     * Map spelling variants (e.g. Gurgaon -> Gurugram) to canonical region names, or return '' if non-canonical.
     */
    function normalize_crm_region($raw_region)
    {
        $clean = strtolower(trim((string)$raw_region));
        if ($clean === '') {
            return '';
        }
        $map = [
            'noida'     => 'Noida',
            'faridabad' => 'Faridabad',
            'gurugram'  => 'Gurugram',
            'gurgaon'   => 'Gurugram',
        ];
        return $map[$clean] ?? '';
    }
}

if (!function_exists('get_crm_region_sql_aliases')) {
    /**
     * Return raw DB variants matching a canonical region so SQL filters match legacy spelling too.
     */
    function get_crm_region_sql_aliases($region)
    {
        $canon = normalize_crm_region($region);
        if ($canon === 'Gurugram') {
            return ['Gurugram', 'Gurgaon', 'gurgaon'];
        }
        if ($canon !== '') {
            return [$canon];
        }
        $raw = trim((string)$region);
        return $raw !== '' ? [$raw] : [];
    }
}

if (!function_exists('get_team_leader_departments')) {
    function get_team_leader_departments($leader_user_id)
    {
        $CI = &get_instance();
        $leader_user_id = (int)$leader_user_id;
        if ($leader_user_id <= 0) {
            return [];
        }
        return $CI->db->where('department_head_id', $leader_user_id)
            ->order_by('deptname', 'ASC')
            ->get('tbl_departments')
            ->result();
    }
}

if (!function_exists('is_team_leader_user')) {
    function is_team_leader_user($user_id)
    {
        $CI = &get_instance();
        $user_id = (int)$user_id;
        if ($user_id <= 0) {
            return false;
        }
        $u = $CI->db->select('role_id')->where('user_id', $user_id)->get('tbl_users')->row();
        if (!empty($u) && (int)$u->role_id === 1) {
            return true;
        }
        if ($CI->db->where('department_head_id', $user_id)->count_all_results('tbl_departments') > 0) {
            return true;
        }
        if ($CI->db->where('user_id', $user_id)->where('team_leader', '1')->count_all_results('tbl_account_details') > 0) {
            return true;
        }
        if (
            $CI->db->where('reporting_to', $user_id)
                ->or_where('team_leader_id', $user_id)
                ->count_all_results('tbl_account_details') > 0
        ) {
            return true;
        }
        return false;
    }
}

if (!function_exists('get_team_leader_member_ids')) {
    function get_team_leader_member_ids($leader_user_id, $department_id = null, $include_self = false)
    {
        $CI = &get_instance();
        $leader_user_id = (int)$leader_user_id;
        $department_id  = (int)$department_id;
        if ($leader_user_id <= 0) {
            return [];
        }

        $ids = [];
        $dept_ids = [];
        if ($department_id > 0) {
            $dept_ids = [$department_id];
        } else {
            $dept_rows = $CI->db->select('departments_id')
                ->where('department_head_id', $leader_user_id)
                ->get('tbl_departments')
                ->result_array();
            $dept_ids = array_values(array_filter(array_map('intval', array_column($dept_rows, 'departments_id'))));
        }

        if (!empty($dept_ids)) {
            $rows = $CI->db->select('u.user_id')
                ->from('tbl_users u')
                ->join('tbl_account_details ad', 'ad.user_id = u.user_id', 'left')
                ->join('tbl_designations des', 'des.designations_id = ad.designations_id', 'left')
                ->where_in('des.departments_id', $dept_ids)
                ->where('u.activated', 1)
                ->where('u.banned', 0)
                ->where('u.role_id !=', 2)
                ->get()
                ->result_array();
            foreach ($rows as $r) {
                $ids[] = (int)$r['user_id'];
            }
        }

        // Always include direct subordinates mapped via reporting_to or team_leader_id
        $CI->db->select('u.user_id')
            ->from('tbl_users u')
            ->join('tbl_account_details ad', 'ad.user_id = u.user_id', 'inner')
            ->join('tbl_designations des', 'des.designations_id = ad.designations_id', 'left')
            ->where('u.activated', 1)
            ->where('u.banned', 0)
            ->where('u.role_id !=', 2)
            ->group_start()
                ->where('ad.reporting_to', $leader_user_id)
                ->or_where('ad.team_leader_id', $leader_user_id)
            ->group_end();
        if ($department_id > 0) {
            $CI->db->where('des.departments_id', $department_id);
        }
        $rep_rows = $CI->db->get()->result_array();
        foreach ($rep_rows as $rr) {
            $ids[] = (int)$rr['user_id'];
        }

        $ids = array_values(array_unique(array_filter($ids)));
        if (!$include_self) {
            $ids = array_values(array_filter($ids, function ($v) use ($leader_user_id) {
                return (int)$v !== $leader_user_id;
            }));
        }
        return $ids;
    }
}

if (!function_exists('get_employee_team_leader_ids')) {
    function get_employee_team_leader_ids($employee_user_id)
    {
        $CI = &get_instance();
        $employee_user_id = (int)$employee_user_id;
        if ($employee_user_id <= 0) {
            return [];
        }

        $acc = $CI->db->where('user_id', $employee_user_id)->get('tbl_account_details')->row();
        $candidate_ids = [];
        if (!empty($acc)) {
            if (!empty($acc->team_leader_id) && (int)$acc->team_leader_id > 0) {
                $candidate_ids[] = (int)$acc->team_leader_id;
            }
            if (!empty($acc->reporting_to) && (int)$acc->reporting_to > 0) {
                $candidate_ids[] = (int)$acc->reporting_to;
            }
            if (!empty($acc->designations_id)) {
                $des = $CI->db->where('designations_id', (int)$acc->designations_id)->get('tbl_designations')->row();
                if (!empty($des->departments_id)) {
                    $dept = $CI->db->where('departments_id', (int)$des->departments_id)->get('tbl_departments')->row();
                    if (!empty($dept->department_head_id) && (int)$dept->department_head_id > 0) {
                        $candidate_ids[] = (int)$dept->department_head_id;
                    }
                }
            }
        }

        $candidate_ids = array_values(array_unique(array_filter($candidate_ids, function ($uid) use ($employee_user_id) {
            return (int)$uid > 0 && (int)$uid !== $employee_user_id;
        })));
        if (empty($candidate_ids)) {
            return [];
        }

        $active = $CI->db->select('user_id')
            ->from('tbl_users')
            ->where_in('user_id', $candidate_ids)
            ->where('activated', 1)
            ->where('banned', 0)
            ->get()
            ->result_array();
        return array_values(array_unique(array_map('intval', array_column($active, 'user_id'))));
    }
}

if (!function_exists('can_leader_manage_employee')) {
    function can_leader_manage_employee($leader_user_id, $target_user_id)
    {
        $CI = &get_instance();
        $leader_user_id = (int)$leader_user_id;
        $target_user_id = (int)$target_user_id;
        if ($leader_user_id <= 0 || $target_user_id <= 0) {
            return false;
        }
        $u = $CI->db->select('role_id')->where('user_id', $leader_user_id)->get('tbl_users')->row();
        if (!empty($u) && (int)$u->role_id === 1) {
            return true;
        }
        $team_ids = get_team_leader_member_ids($leader_user_id, null, false);
        return in_array($target_user_id, $team_ids, true);
    }
}

if (!function_exists('send_leave_html_email_safe')) {
    function send_leave_html_email_safe($recipient_email, $subject, $body_html)
    {
        $CI = &get_instance();
        $recipient_email = trim((string)$recipient_email);
        if ($recipient_email === '' || !filter_var($recipient_email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        if (!isset($CI->application_model)) {
            $CI->load->model('application_model');
        }
        try {
            $wrapped_msg = $CI->load->view('email_template', ['message' => $body_html], true);
            $params = [
                'subject'         => $subject,
                'message'         => $wrapped_msg ?: $body_html,
                'resourceed_file' => '',
                'recipient'       => $recipient_email,
            ];
            return (bool)$CI->application_model->send_email($params);
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('notify_leave_request_to_team_leaders')) {
    function notify_leave_request_to_team_leaders($leave_application_id, $acting_user_id = 0)
    {
        $CI = &get_instance();
        $leave_application_id = (int)$leave_application_id;
        if ($leave_application_id <= 0) {
            return [];
        }
        $appl = $CI->db->where('leave_application_id', $leave_application_id)->get('tbl_leave_application')->row();
        if (empty($appl)) {
            return [];
        }

        $emp_id      = (int)$appl->user_id;
        $emp_acc     = $CI->db->where('user_id', $emp_id)->get('tbl_account_details')->row();
        $emp_name    = !empty($emp_acc->fullname) ? trim((string)$emp_acc->fullname) : ('Employee #' . $emp_id);
        $cat         = $CI->db->where('leave_category_id', (int)$appl->leave_category_id)->get('tbl_leave_category')->row();
        $cat_name    = !empty($cat->leave_category) ? trim((string)$cat->leave_category) : 'Leave';
        $start_fmt   = !empty($appl->leave_start_date) ? date('d M Y', strtotime($appl->leave_start_date)) : '';
        $end_fmt     = (!empty($appl->leave_end_date) && $appl->leave_end_date !== $appl->leave_start_date) ? date('d M Y', strtotime($appl->leave_end_date)) : '';
        $date_label  = $end_fmt !== '' ? ($start_fmt . ' to ' . $end_fmt) : $start_fmt;
        if ($appl->leave_type === 'hours' && !empty($appl->hours)) {
            $date_label .= ' (' . $appl->hours . ' hrs)';
        }
        $reason_clean = trim((string)($appl->reason ?? ''));

        $leader_ids = get_employee_team_leader_ids($emp_id);
        if (empty($leader_ids)) {
            return [];
        }

        $users = $CI->db->select('user_id, email, fcm_token, device_type')
            ->from('tbl_users')
            ->where_in('user_id', $leader_ids)
            ->where('activated', 1)
            ->where('banned', 0)
            ->get()
            ->result();

        if (!isset($CI->notification_lib)) {
            $CI->load->library('notification_lib');
        }

        $review_link_rel = 'admin/attendance/team_attendance?tab=leaves';
        $review_url      = base_url($review_link_rel);
        $session_uid     = (int)($CI->session->userdata('user_id') ?: 0);
        $for_label       = ($session_uid > 0 && $session_uid !== $emp_id) ? ($emp_name . ' - ' . $cat_name) : $cat_name;
        $notif_summary   = 'Leave Request (' . $for_label . '): ' . $date_label . ($reason_clean !== '' ? ' - ' . mb_strimwidth($reason_clean, 0, 75, '...') : '');
        $leave_email_on  = config_item('leave_email');
        $should_email    = ($leave_email_on === '' || $leave_email_on === null || (string)$leave_email_on === '1');
        $notified        = [];

        foreach ($users as $lu) {
            $tl_uid = (int)$lu->user_id;
            if ($tl_uid <= 0 || $tl_uid === (int)$acting_user_id && $tl_uid === $emp_id) {
                continue;
            }

            // 1. CRM In-App Notification
            add_notification([
                'to_user_id'   => $tl_uid,
                'from_user_id' => $emp_id,
                'description'  => $notif_summary,
                'icon'         => 'clock-o',
                'link'         => $review_link_rel,
                'value'        => $notif_summary,
            ]);
            show_notification([$tl_uid]);

            // 2. Mobile Push Notification (Android & iOS)
            if (!empty($lu->fcm_token)) {
                try {
                    $CI->notification_lib->send_app_notification_target(
                        'Team Leave Request: ' . $emp_name,
                        $cat_name . ' | ' . $date_label . ($reason_clean !== '' ? ' - ' . $reason_clean : ''),
                        null,
                        $lu->fcm_token,
                        $lu->device_type ?? null,
                        [
                            'type'                 => 'team_leave_request',
                            'section'              => 'teamAttendance',
                            'sub_tab'              => 'leaves',
                            'leave_application_id' => (string)$leave_application_id,
                            'user_id'              => (string)$emp_id,
                        ]
                    );
                } catch (\Throwable $e) {
                }
            }

            // 3. Email Notification
            if ($should_email && !empty($lu->email)) {
                $email_tpl = email_templates(['email_group' => 'leave_request_email'], $tl_uid, true);
                $site_name = config_item('company_name') ?: 'HC Interior';
                $details_html = '<div style="margin:12px 0;padding:12px;border:1px solid #e2e8f0;border-radius:6px;background:#f8fafc;">'
                    . '<p style="margin:4px 0;"><strong>Employee:</strong> ' . htmlspecialchars($emp_name) . '</p>'
                    . '<p style="margin:4px 0;"><strong>Leave Type:</strong> ' . htmlspecialchars($cat_name) . '</p>'
                    . '<p style="margin:4px 0;"><strong>Dates:</strong> ' . htmlspecialchars($date_label) . '</p>'
                    . ($reason_clean !== '' ? '<p style="margin:4px 0;"><strong>Reason:</strong> ' . nl2br(htmlspecialchars($reason_clean)) . '</p>' : '')
                    . '</div>';

                if (!empty($email_tpl) && !empty($email_tpl->template_body)) {
                    $subj = 'Leave Request from ' . $emp_name . ' (' . $cat_name . ' - ' . $date_label . ')';
                    $body = str_replace(
                        ['{NAME}', '{APPLICATION_LINK}', '{SITE_NAME}'],
                        [htmlspecialchars($emp_name), $review_url, htmlspecialchars($site_name)],
                        $email_tpl->template_body
                    );
                    $body .= $details_html;
                } else {
                    $subj = 'Leave Request from ' . $emp_name . ' (' . $cat_name . ')';
                    $body = '<p>Hello,</p><p><strong>' . htmlspecialchars($emp_name) . '</strong> has submitted a leave request.</p>'
                        . $details_html
                        . '<p><a href="' . $review_url . '">Review &amp; Approve Leave Request</a></p>'
                        . '<p>Regards,<br>' . htmlspecialchars($site_name) . '</p>';
                }
                send_leave_html_email_safe($lu->email, $subj, $body);
            }

            $notified[] = $tl_uid;
        }

        return $notified;
    }
}

if (!function_exists('notify_leave_status_to_employee')) {
    function notify_leave_status_to_employee($leave_application_id, $new_status, $acting_user_id = 0, $comment = '')
    {
        $CI = &get_instance();
        $leave_application_id = (int)$leave_application_id;
        $new_status           = (int)$new_status;
        if ($leave_application_id <= 0 || !in_array($new_status, [2, 3], true)) {
            return;
        }
        $appl = $CI->db->where('leave_application_id', $leave_application_id)->get('tbl_leave_application')->row();
        if (empty($appl)) {
            return;
        }
        $emp_uid = (int)$appl->user_id;
        if ($emp_uid <= 0 || $emp_uid === (int)$acting_user_id) {
            return;
        }

        $emp_user  = $CI->db->select('user_id, email, fcm_token, device_type')->where('user_id', $emp_uid)->get('tbl_users')->row();
        $act_acc   = $acting_user_id > 0 ? $CI->db->where('user_id', (int)$acting_user_id)->get('tbl_account_details')->row() : null;
        $act_name  = !empty($act_acc->fullname) ? trim((string)$act_acc->fullname) : 'Team Leader';
        $cat       = $CI->db->where('leave_category_id', (int)$appl->leave_category_id)->get('tbl_leave_category')->row();
        $cat_name  = !empty($cat->leave_category) ? trim((string)$cat->leave_category) : 'Leave';
        $start_fmt = !empty($appl->leave_start_date) ? date('d M Y', strtotime($appl->leave_start_date)) : '';
        $end_fmt   = (!empty($appl->leave_end_date) && $appl->leave_end_date !== $appl->leave_start_date) ? date('d M Y', strtotime($appl->leave_end_date)) : '';
        $date_lbl  = $end_fmt !== '' ? ($start_fmt . ' to ' . $end_fmt) : $start_fmt;
        $is_app    = ($new_status === 2);
        $status_w  = $is_app ? 'Approved' : 'Rejected';
        $cmt_clean = trim((string)$comment);

        $notif_desc = 'Leave ' . $status_w . ' (' . $cat_name . ': ' . $date_lbl . ')' . ($cmt_clean !== '' ? ' - ' . $cmt_clean : '');
        add_notification([
            'to_user_id'   => $emp_uid,
            'from_user_id' => (int)$acting_user_id,
            'description'  => $notif_desc,
            'icon'         => 'clock-o',
            'link'         => 'admin/leave_management/my_leave',
            'value'        => $notif_desc,
        ]);
        show_notification([$emp_uid]);

        if (!empty($emp_user->fcm_token)) {
            if (!isset($CI->notification_lib)) {
                $CI->load->library('notification_lib');
            }
            try {
                $CI->notification_lib->send_app_notification_target(
                    'Leave ' . $status_w . ' by ' . $act_name,
                    $cat_name . ' (' . $date_lbl . ') has been ' . strtolower($status_w) . ($cmt_clean !== '' ? '. Note: ' . $cmt_clean : '.'),
                    null,
                    $emp_user->fcm_token,
                    $emp_user->device_type ?? null,
                    [
                        'type'                 => 'my_leave_status',
                        'section'              => 'myLeaves',
                        'sub_tab'              => 'leave',
                        'leave_application_id' => (string)$leave_application_id,
                    ]
                );
            } catch (\Throwable $e) {
            }
        }

        $leave_email_on = config_item('leave_email');
        if (!empty($emp_user->email) && ($leave_email_on === '' || $leave_email_on === null || (string)$leave_email_on === '1')) {
            $tpl_group = $is_app ? 'leave_approve_email' : 'leave_reject_email';
            $email_tpl = email_templates(['email_group' => $tpl_group], $emp_uid, true);
            $site_name = config_item('company_name') ?: 'HC Interior';
            $end_date_raw = !empty($appl->leave_end_date) ? $appl->leave_end_date : $appl->leave_start_date;
            if (!empty($email_tpl) && !empty($email_tpl->template_body)) {
                $subj = $email_tpl->subject;
                $body = str_replace(
                    ['{START_DATE}', '{END_DATE}', '{SITE_NAME}'],
                    [$appl->leave_start_date, $end_date_raw, htmlspecialchars($site_name)],
                    $email_tpl->template_body
                );
            } else {
                $subj = 'Your leave request has been ' . $status_w;
                $body = '<p>Your leave request (' . htmlspecialchars($cat_name . ': ' . $date_lbl) . ') has been <strong>' . $status_w . '</strong> by ' . htmlspecialchars($act_name) . '.</p>';
            }
            if ($cmt_clean !== '') {
                $body .= '<p><strong>Remarks:</strong> ' . nl2br(htmlspecialchars($cmt_clean)) . '</p>';
            }
            send_leave_html_email_safe($emp_user->email, $subj, $body);
        }
    }
}

if (!function_exists('notify_out_of_range_attendance_to_leaders')) {
    function notify_out_of_range_attendance_to_leaders($attendance_id, $employee_user_id, $date_in, $location = '')
    {
        $CI = &get_instance();
        $attendance_id    = (int)$attendance_id;
        $employee_user_id = (int)$employee_user_id;
        if ($attendance_id <= 0 || $employee_user_id <= 0) {
            return;
        }
        $leader_ids = get_employee_team_leader_ids($employee_user_id);
        if (empty($leader_ids)) {
            return;
        }
        $emp_acc  = $CI->db->where('user_id', $employee_user_id)->get('tbl_account_details')->row();
        $emp_name = !empty($emp_acc->fullname) ? trim((string)$emp_acc->fullname) : ('Employee #' . $employee_user_id);
        $msg      = 'Out-of-Range Attendance Approval Needed (' . date('d M Y', strtotime($date_in)) . ')';
        if (trim((string)$location) !== '') {
            $msg .= ' - ' . mb_strimwidth(trim((string)$location), 0, 60, '...');
        }

        $users = $CI->db->select('user_id, fcm_token, device_type')
            ->from('tbl_users')
            ->where_in('user_id', $leader_ids)
            ->where('activated', 1)
            ->where('banned', 0)
            ->get()
            ->result();

        if (!isset($CI->notification_lib)) {
            $CI->load->library('notification_lib');
        }

        foreach ($users as $lu) {
            $tl_uid = (int)$lu->user_id;
            if ($tl_uid <= 0) {
                continue;
            }
            add_notification([
                'to_user_id'   => $tl_uid,
                'from_user_id' => $employee_user_id,
                'description'  => $msg,
                'icon'         => 'map-marker',
                'link'         => 'admin/attendance/team_attendance?tab=pending',
                'value'        => $msg,
            ]);
            show_notification([$tl_uid]);

            if (!empty($lu->fcm_token)) {
                try {
                    $CI->notification_lib->send_app_notification_target(
                        'Out-of-Range Punch: ' . $emp_name,
                        $msg,
                        null,
                        $lu->fcm_token,
                        $lu->device_type ?? null,
                        [
                            'type'          => 'team_attendance_approval',
                            'section'       => 'teamAttendance',
                            'sub_tab'       => 'pending',
                            'attendance_id' => (string)$attendance_id,
                            'user_id'       => (string)$employee_user_id,
                        ]
                    );
                } catch (\Throwable $e) {
                }
            }
        }
    }
}

if (!function_exists('validate_leave_balance_and_overlap')) {
    function validate_leave_balance_and_overlap($user_id, $start_date, $end_date, $leave_category_id, $exclude_application_id = null)
    {
        $CI = &get_instance();
        $user_id           = (int)$user_id;
        $leave_category_id = (int)$leave_category_id;
        if ($user_id <= 0 || $leave_category_id <= 0 || empty($start_date)) {
            return 'All required leave fields must be filled.';
        }
        $end_date_eff = (!empty($end_date) && $end_date !== 'null') ? $end_date : $start_date;
        if (strtotime($start_date) > strtotime($end_date_eff)) {
            return 'End date cannot be earlier than start date.';
        }

        $total_leave = $CI->db->where('leave_category_id', $leave_category_id)->get('tbl_leave_category')->row();
        if (empty($total_leave)) {
            return 'Invalid leave category selected.';
        }

        if (!isset($CI->application_model)) {
            $CI->load->model('application_model');
        }

        $office_hours = (float)(config_item('office_hours') ?: 8);
        $leave_total  = floatval($total_leave->leave_quota);

        if ($CI->db->table_exists('tbl_user_leave_credits')) {
            $cr_q = $CI->db->select_sum('credits')
                ->where('user_id', $user_id)
                ->group_start()
                    ->where('leave_category_id', $leave_category_id)
                    ->or_where('leave_type', strtoupper(trim($total_leave->leave_category)))
                ->group_end();
            $user_cr = $cr_q->get('tbl_user_leave_credits')->row();

            $cr_cnt = $CI->db->where('user_id', $user_id)
                ->group_start()
                    ->where('leave_category_id', $leave_category_id)
                    ->or_where('leave_type', strtoupper(trim($total_leave->leave_category)))
                ->group_end()
                ->count_all_results('tbl_user_leave_credits');
            if ($cr_cnt > 0 && !empty($user_cr) && $user_cr->credits !== null) {
                $leave_total = floatval($user_cr->credits);
            }
        }

        // Check date conflicts against non-rejected leaves
        $CI->db->where('user_id', $user_id)->where('application_status !=', 3);
        if (!empty($exclude_application_id)) {
            $CI->db->where('leave_application_id !=', (int)$exclude_application_id);
        }
        $existing_leaves = $CI->db->get('tbl_leave_application')->result();
        $req_dates       = $CI->application_model->GetDays($start_date, $end_date_eff);
        foreach ($existing_leaves as $lv) {
            $lv_end   = !empty($lv->leave_end_date) ? $lv->leave_end_date : $lv->leave_start_date;
            $lv_dates = $CI->application_model->GetDays($lv->leave_start_date, $lv_end);
            foreach ($req_dates as $rd) {
                if (in_array($rd, $lv_dates, true)) {
                    return 'Leave date conflict detected on ' . $rd . '.';
                }
            }
        }

        // Quota balance check (respecting accrued credits/category quota when positive)
        if ($leave_total > 0) {
            $taken_rows = $CI->db->where([
                'user_id'            => $user_id,
                'leave_category_id'  => $leave_category_id,
                'application_status' => 2,
            ])->where('YEAR(leave_start_date)', date('Y', strtotime($start_date)))->get('tbl_leave_application')->result();

            $total_taken = 0.0;
            if (!empty($taken_rows) && function_exists('calculate_taken_leave')) {
                $res_t = calculate_taken_leave($taken_rows);
                $total_taken = floatval($res_t['total_taken'] ?? 0) + floatval($res_t['total_hourly'] ?? 0);
            }
            $requested_days = max(1, count($req_dates));
            if (($total_taken + $requested_days) > $leave_total) {
                $left = max(0, $leave_total - $total_taken);
                return 'Leave limit exceeded for ' . $total_leave->leave_category . ' (Remaining: ' . round($left, 2) . ' day(s)).';
            }
        }

        return null;
    }
}

if (!function_exists('validate_and_apply_leave_status_change')) {
    function validate_and_apply_leave_status_change($leave_application_id, $target_status, $actor_user_id, $comment = '')
    {
        $CI = &get_instance();
        $leave_application_id = (int)$leave_application_id;
        $target_status        = (int)$target_status;
        $actor_user_id        = (int)$actor_user_id;

        if ($leave_application_id <= 0 || !in_array($target_status, [1, 2, 3], true)) {
            return ['ok' => false, 'message' => 'Invalid leave application or target status.'];
        }
        $appl = $CI->db->where('leave_application_id', $leave_application_id)->get('tbl_leave_application')->row();
        if (empty($appl)) {
            return ['ok' => false, 'message' => 'Leave application not found.'];
        }
        if ((int)$appl->user_id === $actor_user_id) {
            return ['ok' => false, 'http_code' => 403, 'message' => 'You cannot approve or reject your own leave application.'];
        }
        if (!can_leader_manage_employee($actor_user_id, (int)$appl->user_id)) {
            return ['ok' => false, 'http_code' => 403, 'message' => 'Permission denied. Only Admin or assigned Team Leader can manage this leave.'];
        }

        if (!isset($CI->application_model)) {
            $CI->load->model('application_model');
        }

        if ($target_status === 2) {
            $err = validate_leave_balance_and_overlap(
                $appl->user_id,
                $appl->leave_start_date,
                $appl->leave_end_date,
                $appl->leave_category_id,
                $leave_application_id
            );
            if (!empty($err)) {
                return ['ok' => false, 'message' => $err];
            }
        }

        // Clean prior attendance leave markers if changing away from approved or re-applying approved
        if ((int)$appl->application_status === 2) {
            $CI->db->where('leave_application_id', $leave_application_id)->delete('tbl_attendance');
        }

        $conflict_dates = [];
        if ($target_status === 2) {
            $start_d = $appl->leave_start_date;
            $end_d   = !empty($appl->leave_end_date) ? $appl->leave_end_date : $start_d;
            $dates   = $CI->application_model->GetDays($start_d, $end_d);
            foreach ($dates as $d) {
                $existing_att = $CI->db->where('user_id', (int)$appl->user_id)->where('date_in', $d)->get('tbl_attendance')->row();
                if (!empty($existing_att) && !empty($existing_att->leave_application_id)) {
                    $conflict_dates[] = $d;
                    continue;
                }
                $att_row = [
                    'user_id'              => (int)$appl->user_id,
                    'date_in'              => $d,
                    'date_out'             => $d,
                    'attendance_status'    => '3',
                    'leave_application_id' => $leave_application_id,
                ];
                if (!empty($existing_att) && (string)$existing_att->attendance_status === '0') {
                    $CI->db->where('attendance_id', (int)$existing_att->attendance_id)->update('tbl_attendance', $att_row);
                } elseif (empty($existing_att)) {
                    $CI->db->insert('tbl_attendance', $att_row);
                }
            }
        }

        $CI->db->where('leave_application_id', $leave_application_id)->update('tbl_leave_application', [
            'application_status' => $target_status,
            'comments'           => trim((string)$comment),
            'approve_by'         => $actor_user_id,
        ]);

        // Log activity cleanly
        $status_label = ($target_status === 2) ? 'Accepted' : (($target_status === 3) ? 'Rejected' : 'Pending');
        $end_for_log  = !empty($appl->leave_end_date) ? $appl->leave_end_date : $appl->leave_start_date;
        $CI->db->insert('tbl_activities', [
            'user'            => $actor_user_id,
            'module'          => 'leave_management',
            'module_field_id' => $leave_application_id,
            'activity'        => 'activity_leave_change',
            'icon'            => 'fa-ticket',
            'value1'          => $status_label,
            'value2'          => $appl->leave_start_date . ' TO ' . $end_for_log,
        ]);

        if ($target_status === 2 || $target_status === 3) {
            notify_leave_status_to_employee($leave_application_id, $target_status, $actor_user_id, $comment);
        }

        $emp_acc  = $CI->db->where('user_id', (int)$appl->user_id)->get('tbl_account_details')->row();
        $emp_name = !empty($emp_acc->fullname) ? trim((string)$emp_acc->fullname) : ('Employee #' . $appl->user_id);

        return [
            'ok'                 => true,
            'application_status' => $target_status,
            'status_text'        => ($target_status === 2) ? 'Approved' : (($target_status === 3) ? 'Rejected' : 'Pending'),
            'warnings'           => $conflict_dates,
            'message'            => 'Leave application for ' . $emp_name . ' has been ' . ($target_status === 2 ? 'Approved' : ($target_status === 3 ? 'Rejected' : 'updated to Pending')) . '.',
        ];
    }
}


if (!function_exists('get_user_canonical_regions')) {
    /**
     * Parse and normalize comma-separated user_region values for a staff account.
     *
     * @param string $raw_user_region
     * @return array
     */
    function get_user_canonical_regions($raw_user_region)
    {
        $parts = array_filter(array_map('trim', explode(',', (string)$raw_user_region)));
        $out = [];
        foreach ($parts as $p) {
            $canon = function_exists('normalize_crm_region') ? normalize_crm_region($p) : ucfirst(strtolower($p));
            if ($canon !== '' && !in_array($canon, $out, true)) {
                $out[] = $canon;
            }
        }
        return $out;
    }
}

if (!function_exists('get_all_regional_managers_by_region')) {
    /**
     * Return active Regional Managers mapped by canonical region name and by user_id.
     *
     * @return array
     */
    function get_all_regional_managers_by_region()
    {
        $CI = &get_instance();
        $rows = $CI->db->select("
            u.user_id,
            u.role_id,
            TRIM(ad.fullname) AS fullname,
            ad.regional_manager,
            ad.user_region,
            ad.designations_id,
            COALESCE(des.designations, '') AS designation_name,
            COALESCE(dep.deptname, '') AS deptname,
            COALESCE(dep.associate_with, 0) AS associate_with
        ", false)
            ->from('tbl_users u')
            ->join('tbl_account_details ad', 'ad.user_id = u.user_id', 'left')
            ->join('tbl_designations des', 'des.designations_id = ad.designations_id', 'left')
            ->join('tbl_departments dep', 'dep.departments_id = des.departments_id', 'left')
            ->where('u.activated', 1)
            ->where('u.banned', 0)
            ->where('u.role_id !=', 2)
            ->get()
            ->result();

        $sub_counts = [];
        $sub_rows = $CI->db->select('regional_manager_id, COUNT(*) AS cnt')
            ->where('regional_manager_id >', 0)
            ->group_by('regional_manager_id')
            ->get('tbl_account_details')
            ->result();
        foreach ($sub_rows as $sr) {
            $sub_counts[(int)$sr->regional_manager_id] = (int)$sr->cnt;
        }

        $by_region = [];
        $by_user   = [];
        foreach ($rows as $r) {
            $uid       = (int)$r->user_id;
            $desg_low  = strtolower(trim((string)$r->designation_name));
            $dept_low  = strtolower(trim((string)$r->deptname));
            $regions   = get_user_canonical_regions($r->user_region ?? '');
            $is_rm_desg = (strpos($desg_low, 'regional manager') !== false);
            $is_rm_flag = ((int)($r->regional_manager ?? 0) === 1);
            $is_sales_rm_flag = $is_rm_flag && (
                !empty($regions) ||
                !empty($sub_counts[$uid]) ||
                (int)($r->associate_with ?? 0) === 4 ||
                strpos($dept_low, 'sales') !== false
            );

            if (!$is_rm_desg && !$is_sales_rm_flag) {
                continue;
            }

            $info = [
                'user_id'          => $uid,
                'fullname'         => trim((string)$r->fullname) ?: ('User #' . $uid),
                'designation_name' => trim((string)$r->designation_name),
                'regions'          => $regions,
            ];
            $by_user[$uid] = $info;
            foreach ($regions as $reg) {
                $by_region[$reg][$uid] = $info['fullname'];
            }
        }

        return [
            'by_region' => $by_region,
            'by_user'   => $by_user,
        ];
    }
}

if (!function_exists('ensure_reports_permissions_registered')) {
    /**
     * Idempotently ensure the Reports section items exist in both `tbl_menu` (User/Designation Role Permissions)
     * and `hc_permissions` (Operation Permission Matrix).
     *
     * @return array{parent_id:int, menu_ids:array<string,int>, links:array<string,string>}
     */
    function ensure_reports_permissions_registered()
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        $CI = &get_instance();
        $CI->load->database();

        $links = [
            'client_conversion'      => 'admin/report/client_conversion',
            'team_region_conversion' => 'admin/report/team_region_conversion',
            'boq_comparison'         => 'admin/report/boq_comparison',
        ];

        $menu_ids = [];
        $parent_id = 0;

        if ($CI->db->table_exists('tbl_menu')) {
            // Check existing Reports parent menu (distinct from legacy disabled menu_id=42 'report')
            $existing_child = $CI->db->where('link', 'admin/report/client_conversion')->get('tbl_menu')->row();
            if (!empty($existing_child) && (int)$existing_child->parent > 0) {
                $parent_id = (int)$existing_child->parent;
            } else {
                $existing_parent = $CI->db->where('label', 'Reports')->where('parent', 0)->where('link', '#')->get('tbl_menu')->row();
                if (!empty($existing_parent)) {
                    $parent_id = (int)$existing_parent->menu_id;
                }
            }

            if ($parent_id <= 0) {
                $CI->db->insert('tbl_menu', [
                    'label'  => 'Reports',
                    'link'   => '#',
                    'icon'   => 'fa fa-bar-chart',
                    'parent' => 0,
                    'sort'   => 14,
                    'status' => 1,
                ]);
                $parent_id = (int)$CI->db->insert_id();
            } else {
                $CI->db->where('menu_id', $parent_id)->where('status !=', 1)->update('tbl_menu', ['status' => 1]);
            }

            $children_cfg = [
                'client_conversion' => [
                    'label' => 'Client Conversion Report',
                    'link'  => 'admin/report/client_conversion',
                    'icon'  => 'fa fa-exchange',
                    'sort'  => 1,
                ],
                'team_region_conversion' => [
                    'label' => 'Team & Region Conversion',
                    'link'  => 'admin/report/team_region_conversion',
                    'icon'  => 'fa fa-sitemap',
                    'sort'  => 2,
                ],
                'boq_comparison' => [
                    'label' => 'BOQ Comparison',
                    'link'  => 'admin/report/boq_comparison',
                    'icon'  => 'fa fa-line-chart',
                    'sort'  => 3,
                ],
            ];

            foreach ($children_cfg as $rkey => $cfg) {
                $row = $CI->db->where('link', $cfg['link'])->get('tbl_menu')->row();
                if (empty($row)) {
                    $CI->db->insert('tbl_menu', [
                        'label'  => $cfg['label'],
                        'link'   => $cfg['link'],
                        'icon'   => $cfg['icon'],
                        'parent' => $parent_id,
                        'sort'   => $cfg['sort'],
                        'status' => 1,
                    ]);
                    $menu_ids[$rkey] = (int)$CI->db->insert_id();
                } else {
                    $menu_ids[$rkey] = (int)$row->menu_id;
                    $upd = [];
                    if ((int)$row->parent !== $parent_id) {
                        $upd['parent'] = $parent_id;
                    }
                    if ((int)$row->status !== 1) {
                        $upd['status'] = 1;
                    }
                    if ($row->label !== $cfg['label']) {
                        $upd['label'] = $cfg['label'];
                    }
                    if (!empty($upd)) {
                        $CI->db->where('menu_id', (int)$row->menu_id)->update('tbl_menu', $upd);
                    }
                }
            }
        }

        if ($CI->db->table_exists('hc_permissions')) {
            $op_perms = [
                'report_client_conversion'      => 'Reports - Client Conversion Report',
                'report_team_region_conversion' => 'Reports - Team & Region Conversion',
                'report_boq_comparison'         => 'Reports - BOQ Comparison',
            ];
            foreach ($op_perms as $pkey => $pname) {
                $erow = $CI->db->get_where('hc_permissions', ['permission_key' => $pkey])->row();
                if (empty($erow)) {
                    $CI->db->insert('hc_permissions', [
                        'permission_name' => $pname,
                        'permission_key'  => $pkey,
                    ]);
                } elseif ($erow->permission_name !== $pname) {
                    $CI->db->where('id', (int)$erow->id)->update('hc_permissions', ['permission_name' => $pname]);
                }
            }
        }

        $cached = [
            'parent_id' => $parent_id,
            'menu_ids'  => $menu_ids,
            'links'     => $links,
        ];
        return $cached;
    }
}

if (!function_exists('has_explicit_report_permission')) {
    /**
     * Check whether a non-admin user has explicit access to a specific report via EITHER:
     * 1) Designation / User Role Menu Permissions (`tbl_user_role`), OR
     * 2) Operation Permission Matrix (`hc_role_permissions`).
     *
     * @param string   $report_key  client_conversion | team_region_conversion | boq_comparison
     * @param int|null $user_id
     * @return bool
     */
    function has_explicit_report_permission($report_key, $user_id = null)
    {
        static $perm_cache = [];
        $CI = &get_instance();
        $uid = (int)($user_id ?: $CI->session->userdata('user_id'));
        $report_key = trim((string)$report_key);
        if ($uid <= 0 || $report_key === '') {
            return false;
        }

        $cache_key = $uid . ':' . $report_key;
        if (array_key_exists($cache_key, $perm_cache)) {
            return $perm_cache[$cache_key];
        }

        $reg = ensure_reports_permissions_registered();
        $op_key_map = [
            'client_conversion'      => 'report_client_conversion',
            'team_region_conversion' => 'report_team_region_conversion',
            'boq_comparison'         => 'report_boq_comparison',
        ];
        $op_key  = $op_key_map[$report_key] ?? ('report_' . $report_key);
        $menu_id = (int)($reg['menu_ids'][$report_key] ?? 0);

        // 1. Check Operation Permission Matrix
        $CI->load->helper('permission_helper');
        if (function_exists('check_permission') && check_permission($op_key, $uid)) {
            $perm_cache[$cache_key] = true;
            return true;
        }

        // 2. Check User / Designation Menu Role Permissions (tbl_user_role)
        if ($menu_id > 0 && $CI->db->table_exists('tbl_user_role')) {
            $desig_id = ($uid === (int)$CI->session->userdata('user_id'))
                ? (int)$CI->session->userdata('designations_id')
                : 0;
            if ($desig_id <= 0) {
                $acc = $CI->db->select('designations_id')->where('user_id', $uid)->get('tbl_account_details')->row();
                $desig_id = !empty($acc->designations_id) ? (int)$acc->designations_id : 0;
            }
            if ($desig_id > 0) {
                $has_menu_role = $CI->db->where('designations_id', $desig_id)
                    ->where('menu_id', $menu_id)
                    ->count_all_results('tbl_user_role') > 0;
                if ($has_menu_role) {
                    $perm_cache[$cache_key] = true;
                    return true;
                }
            }
        }

        $perm_cache[$cache_key] = false;
        return false;
    }
}

if (!function_exists('can_access_report_item')) {
    /**
     * Unified authorization gate for Reports section items across sidebar, tabs, and controllers:
     * - `boq_comparison`: Admin (role_id=1) OR explicitly granted in User/Operation Permissions
     * - `client_conversion` / `team_region_conversion`: Admin OR Department Head (own team) OR Regional Manager (own area) OR explicitly granted in User/Operation Permissions
     *
     * @param string   $report_key
     * @param int|null $user_id
     * @return bool
     */
    function can_access_report_item($report_key, $user_id = null)
    {
        $CI = &get_instance();
        $uid = (int)($user_id ?: $CI->session->userdata('user_id'));
        if ($uid <= 0) {
            return false;
        }

        ensure_reports_permissions_registered();

        if ($uid === (int)$CI->session->userdata('user_id') && (int)$CI->session->userdata('user_type') === 1) {
            return true;
        }
        $urow = $CI->db->select('role_id, activated, banned')->where('user_id', $uid)->get('tbl_users')->row();
        if (empty($urow) || (int)$urow->activated !== 1 || (int)$urow->banned === 1 || (int)$urow->role_id === 2) {
            return false;
        }
        if ((int)$urow->role_id === 1) {
            return true;
        }

        if ($report_key === 'boq_comparison') {
            return has_explicit_report_permission('boq_comparison', $uid);
        }

        $ctx = get_conversion_report_access_context($uid, $report_key);
        return !empty($ctx['can_access']);
    }
}

if (!function_exists('get_conversion_report_access_context')) {
    /**
     * Determine Client Conversion Report access and data visibility scope for a user:
     * - Admin (role_id=1): Full company scope
     * - Department Head (tbl_departments.department_head_id): Scoped strictly to their headed team(s)
     * - Regional Manager (Regional Manager designation or active RM with region/subordinates): Scoped to assigned region(s)
     * - Explicitly permitted user via User Role Menu Permissions or Operation Permission Matrix
     *
     * @param int|null $user_id
     * @param string   $report_key  client_conversion | team_region_conversion
     * @return array
     */
    function get_conversion_report_access_context($user_id = null, $report_key = 'client_conversion')
    {
        $CI = &get_instance();
        $uid = (int)($user_id ?: $CI->session->userdata('user_id'));
        $base = [
            'user_id'               => $uid,
            'can_access'            => false,
            'is_admin'              => false,
            'is_dept_head'          => false,
            'is_regional_manager'   => false,
            'has_global_perm'       => false,
            'scope_mode'            => 'none', // admin | scoped | permitted_all | none
            'headed_departments'    => [],
            'headed_dept_ids'       => [],
            'headed_dept_names'     => [],
            'headed_member_ids'     => [],
            'assigned_regions'      => [],
            'rm_subordinate_ids'    => [],
            'rm_needs_region_setup' => false,
            'scope_label'           => '',
        ];
        if ($uid <= 0) {
            return $base;
        }

        ensure_reports_permissions_registered();

        $u = $CI->db->select('u.user_id, u.role_id, u.activated, u.banned, ad.fullname, ad.regional_manager, ad.user_region, ad.designations_id, COALESCE(des.designations, "") AS designation_name, COALESCE(dep.deptname, "") AS deptname, COALESCE(dep.associate_with, 0) AS associate_with', false)
            ->from('tbl_users u')
            ->join('tbl_account_details ad', 'ad.user_id = u.user_id', 'left')
            ->join('tbl_designations des', 'des.designations_id = ad.designations_id', 'left')
            ->join('tbl_departments dep', 'dep.departments_id = des.departments_id', 'left')
            ->where('u.user_id', $uid)
            ->get()
            ->row();

        if (empty($u) || (int)$u->activated !== 1 || (int)$u->banned === 1 || (int)$u->role_id === 2) {
            return $base;
        }

        if ((int)$u->role_id === 1) {
            $base['can_access']  = true;
            $base['is_admin']    = true;
            $base['scope_mode']  = 'admin';
            $base['scope_label'] = 'Admin (All Teams & Regions)';
            return $base;
        }

        $has_global_perm = has_explicit_report_permission($report_key, $uid);
        $base['has_global_perm'] = (bool)$has_global_perm;

        // 1. Sales-associated Departments headed by this user (Associated Team = "Sales", associate_with = 4)
        $headed_depts = $CI->db->where('department_head_id', $uid)
            ->where('associate_with', 4)
            ->order_by('deptname', 'ASC')
            ->get('tbl_departments')
            ->result();

        // Only users belonging to a Sales-associated team (associate_with = 4) can view Conversion Report sections
        $is_sales_associated_team = ((int)($u->associate_with ?? 0) === 4 || !empty($headed_depts));
        if (!$is_sales_associated_team) {
            return $base;
        }

        $dept_ids    = [];
        $dept_names  = [];
        $dept_regs   = [];
        foreach ($headed_depts as $hd) {
            $dept_ids[]   = (int)$hd->departments_id;
            $dept_names[] = trim((string)$hd->deptname);
            if (!empty($hd->region)) {
                foreach (get_user_canonical_regions($hd->region) as $dr) {
                    if (!in_array($dr, $dept_regs, true)) {
                        $dept_regs[] = $dr;
                    }
                }
            }
        }

        $member_ids = [];
        if (!empty($dept_ids)) {
            $m_rows = $CI->db->select('u.user_id')
                ->from('tbl_users u')
                ->join('tbl_account_details ad', 'ad.user_id = u.user_id', 'inner')
                ->join('tbl_designations des', 'des.designations_id = ad.designations_id', 'inner')
                ->where_in('des.departments_id', $dept_ids)
                ->where('u.role_id !=', 2)
                ->get()
                ->result();
            foreach ($m_rows as $mr) {
                $member_ids[] = (int)$mr->user_id;
            }
        }

        // 2. Regional Manager check & assigned regions
        $rm_subs_rows = $CI->db->select('user_id')
            ->group_start()
                ->where('regional_manager_id', $uid)
                ->or_where('team_leader_id', $uid)
                ->or_where('reporting_to', $uid)
            ->group_end()
            ->get('tbl_account_details')
            ->result();
        $rm_sub_ids = array_values(array_filter(array_map(function ($r) use ($uid) {
            $id = (int)$r->user_id;
            return ($id > 0 && $id !== $uid) ? $id : 0;
        }, $rm_subs_rows)));

        $assigned_regions = get_user_canonical_regions($u->user_region ?? '');
        if (empty($assigned_regions) && !empty($dept_regs)) {
            $assigned_regions = $dept_regs;
        }

        $desg_low = strtolower(trim((string)$u->designation_name));
        $dept_low = strtolower(trim((string)$u->deptname));
        $is_rm_desg = (strpos($desg_low, 'regional manager') !== false);
        $is_rm_flag = ((int)($u->regional_manager ?? 0) === 1);
        $is_rm = $is_rm_desg || ($is_rm_flag && (!empty($assigned_regions) || !empty($rm_sub_ids) || (int)$u->associate_with === 4 || strpos($dept_low, 'sales') !== false));

        $is_dept_head = !empty($dept_ids);

        $base['is_dept_head']        = $is_dept_head;
        $base['is_regional_manager'] = $is_rm;
        $base['headed_departments']  = $headed_depts;
        $base['headed_dept_ids']     = $dept_ids;
        $base['headed_dept_names']   = $dept_names;
        $base['headed_member_ids']   = $member_ids;
        $base['assigned_regions']    = $is_rm ? $assigned_regions : [];
        $base['rm_subordinate_ids']  = $is_rm ? $rm_sub_ids : [];

        if ($is_dept_head || $is_rm) {
            $base['can_access'] = true;
            $base['scope_mode'] = 'scoped';
            $labels = [];
            if ($is_rm) {
                if (!empty($assigned_regions)) {
                    $labels[] = 'Regional Manager (' . implode(', ', $assigned_regions) . ')';
                } else {
                    $base['rm_needs_region_setup'] = true;
                    $labels[] = 'Regional Manager (Region Not Assigned - Managed Team)';
                }
            }
            if ($is_dept_head) {
                $filtered_names = array_filter($dept_names, function ($dn) use ($is_rm) {
                    return !($is_rm && stripos($dn, 'admistrator sales') !== false);
                });
                if (!empty($filtered_names)) {
                    $labels[] = 'Department Head (' . implode(', ', $filtered_names) . ')';
                } elseif (!$is_rm) {
                    $labels[] = 'Department Head (' . implode(', ', $dept_names) . ')';
                }
            }
            $base['scope_label'] = implode(' &bull; ', $labels);
        } elseif ($has_global_perm) {
            $base['can_access']  = true;
            $base['scope_mode']  = 'permitted_all';
            $base['scope_label'] = 'Permitted Role (All Conversion Data)';
        }

        return $base;
    }
}


if (!function_exists('is_sales_department_user')) {
    /**
     * Check whether a user belongs to a Sales team/designation
     * (associate_with = 4 or sales/pre-sales designation/department).
     */
    function is_sales_department_user($user_id = null)
    {
        static $cache = array();
        $CI = &get_instance();
        $uid = $user_id !== null ? intval($user_id) : intval($CI->session->userdata('user_id'));
        if ($uid <= 0) {
            return false;
        }
        if (array_key_exists($uid, $cache)) {
            return $cache[$uid];
        }

        $row = $CI->db->select('u.role_id, COALESCE(des.designations, "") AS designation_name, COALESCE(dep.deptname, "") AS deptname, COALESCE(dep.associate_with, 0) AS associate_with', false)
            ->from('tbl_users u')
            ->join('tbl_account_details ad', 'ad.user_id = u.user_id', 'left')
            ->join('tbl_designations des', 'des.designations_id = ad.designations_id', 'left')
            ->join('tbl_departments dep', 'dep.departments_id = des.departments_id', 'left')
            ->where('u.user_id', $uid)
            ->get()
            ->row();

        if (empty($row) || (int)$row->role_id === 2) {
            $cache[$uid] = false;
            return false;
        }

        $dept_low = strtolower(trim((string)$row->deptname));
        $desg_low = strtolower(trim((string)$row->designation_name));
        $is_sales = (
            (int)$row->associate_with === 4 ||
            strpos($dept_low, 'sales') !== false ||
            strpos($desg_low, 'sales') !== false ||
            strpos($desg_low, 'bde') !== false ||
            strpos($desg_low, 'bdm') !== false ||
            strpos($desg_low, 'asm') !== false
        );

        $cache[$uid] = $is_sales;
        return $is_sales;
    }
}

if (!function_exists('get_department_head_lead_payment_scope')) {
    /**
     * Resolve whether a user is a Department Head and return their headed department names & team user IDs.
     */
    function get_department_head_lead_payment_scope($user_id = null)
    {
        static $cache = array();
        $CI = &get_instance();
        $uid = $user_id !== null ? intval($user_id) : intval($CI->session->userdata('user_id'));
        if ($uid <= 0) {
            return array('is_dept_head' => false, 'dept_names' => array(), 'user_ids' => array());
        }
        if (array_key_exists($uid, $cache)) {
            return $cache[$uid];
        }

        $headed_depts = $CI->db
            ->select('departments_id, deptname')
            ->where('department_head_id', $uid)
            ->order_by('deptname', 'ASC')
            ->get('tbl_departments')
            ->result();

        if (empty($headed_depts)) {
            $cache[$uid] = array('is_dept_head' => false, 'dept_names' => array(), 'user_ids' => array($uid));
            return $cache[$uid];
        }

        $dept_ids = array();
        $dept_names = array();
        foreach ($headed_depts as $hd) {
            $dept_ids[] = intval($hd->departments_id);
            $dept_names[] = trim((string)$hd->deptname);
        }

        $member_ids = array($uid);
        if (!empty($dept_ids)) {
            $m_rows = $CI->db->select('u.user_id')
                ->from('tbl_users u')
                ->join('tbl_account_details ad', 'ad.user_id = u.user_id', 'inner')
                ->join('tbl_designations des', 'des.designations_id = ad.designations_id', 'inner')
                ->where_in('des.departments_id', $dept_ids)
                ->where('u.role_id !=', 2)
                ->get()
                ->result();
            foreach ($m_rows as $mr) {
                $mid = intval($mr->user_id);
                if ($mid > 0 && !in_array($mid, $member_ids, true)) {
                    $member_ids[] = $mid;
                }
            }
        }

        $cache[$uid] = array(
            'is_dept_head' => true,
            'dept_names'   => $dept_names,
            'user_ids'     => $member_ids,
        );
        return $cache[$uid];
    }
}

if (!function_exists('can_access_lead_payments_section')) {
    /**
     * Allow Admin, Accounts/Approvers, Leads viewers/editors, Sales users,
     * and Department Heads to open the Lead Payments section.
     */
    function can_access_lead_payments_section($user_id = null)
    {
        $CI = &get_instance();
        $user_type = $CI->session->userdata('user_type');
        if ($user_type == 1) {
            return true;
        }
        $uid = $user_id !== null ? intval($user_id) : intval($CI->session->userdata('user_id'));
        if ($uid <= 0 || $user_type == 2) {
            return false;
        }
        $dh = get_department_head_lead_payment_scope($uid);
        return (
            !empty($dh['is_dept_head']) ||
            (function_exists('can_action') && (!empty(can_action('55', 'view')) || !empty(can_action('55', 'edited')) || !empty(can_action('55', 'created')) || !empty(can_action('226', 'view')))) ||
            (function_exists('check_permission') && check_permission('lead_payment_approve_reject')) ||
            is_sales_department_user($uid)
        );
    }
}


if (!function_exists('get_pricing_session_info')) {
    /**
     * Resolve display info for a BOQ/proposal pricing session code from tbl_pricing_sessions.
     */
    function get_pricing_session_info($session_code = null)
    {
        static $sessions_by_code = null;
        $CI = &get_instance();

        if ($sessions_by_code === null) {
            $sessions_by_code = array();
            if ($CI->db->table_exists('tbl_pricing_sessions')) {
                $rows = $CI->db->order_by('sort_order', 'ASC')->get('tbl_pricing_sessions')->result();
                foreach ($rows as $row) {
                    $code = trim((string)$row->session_code);
                    if ($code !== '') {
                        $sessions_by_code[$code] = $row;
                    }
                }
            }
        }

        $code = trim((string)$session_code);
        if ($code === '' || $code === '0') {
            return array(
                'code'           => '0',
                'label'          => 'Default / Base Price',
                'financial_year' => '',
                'is_current'     => 0,
                'badge_class'    => 'label-default',
                'is_legacy'      => true,
            );
        }

        if (isset($sessions_by_code[$code])) {
            $row = $sessions_by_code[$code];
            $is_curr = ((int)($row->is_current ?? 0) === 1);
            return array(
                'code'           => $code,
                'label'          => trim((string)$row->session_name) ?: ('Session ' . $code),
                'financial_year' => trim((string)($row->financial_year ?? '')),
                'is_current'     => $is_curr ? 1 : 0,
                'badge_class'    => $is_curr ? 'label-primary' : 'label-info',
                'is_legacy'      => false,
            );
        }

        return array(
            'code'           => $code,
            'label'          => 'Session ' . $code,
            'financial_year' => '',
            'is_current'     => 0,
            'badge_class'    => 'label-info',
            'is_legacy'      => false,
        );
    }
}

if (!function_exists('get_proposals_boq_summary_meta')) {
    /**
     * Batch-compute Modular (Wooden Work) and Civil (EPC) discounts per proposal_id.
     */
    function get_proposals_boq_summary_meta($proposal_ids = array())
    {
        $map = array();
        $ids = array_values(array_unique(array_filter(array_map('intval', (array)$proposal_ids))));
        if (empty($ids)) {
            return $map;
        }

        $empty_bucket = function () {
            return array(
                'present'         => false,
                'subtotal'        => 0.0,
                'total'           => 0.0,
                'discount_amount' => 0.0,
                'effective_pct'   => 0.0,
                'pct_display'     => '-',
                'floor_pcts'      => array(),
                'raw_discounts'   => array(),
            );
        };

        foreach ($ids as $pid) {
            $map[$pid] = array(
                'modular' => $empty_bucket(),
                'civil'   => $empty_bucket(),
            );
        }

        $CI = &get_instance();
        $rows = $CI->db
            ->select('proposal_id, category_name, subtotal, discount, total')
            ->from('proposal_floor_categories')
            ->where_in('proposal_id', $ids)
            ->get()
            ->result();

        foreach ($rows as $r) {
            $pid = (int)$r->proposal_id;
            if (!isset($map[$pid])) {
                continue;
            }
            $cat_low = strtolower(trim((string)($r->category_name ?? '')));
            $bucket_key = null;
            if (strpos($cat_low, 'wooden') !== false || strpos($cat_low, 'modular') !== false) {
                $bucket_key = 'modular';
            } elseif (strpos($cat_low, 'civil') !== false || strpos($cat_low, 'epc') !== false) {
                $bucket_key = 'civil';
            }
            if ($bucket_key === null) {
                continue;
            }

            $b = &$map[$pid][$bucket_key];
            $b['present'] = true;
            $sub = (float)($r->subtotal ?? 0);
            $tot = (float)($r->total ?? 0);
            $disc = (float)($r->discount ?? 0);
            $b['subtotal'] += $sub;
            $b['total'] += $tot;
            $b['raw_discounts'][] = $disc;
            $fmt_disc = rtrim(rtrim(number_format($disc, 2, '.', ''), '0'), '.') . '%';
            if (!in_array($fmt_disc, $b['floor_pcts'], true)) {
                $b['floor_pcts'][] = $fmt_disc;
            }
            unset($b);
        }

        foreach ($map as $pid => &$cats) {
            foreach (array('modular', 'civil') as $k) {
                $b = &$cats[$k];
                if (!$b['present']) {
                    continue;
                }
                $b['discount_amount'] = max(0.0, $b['subtotal'] - $b['total']);
                if (count($b['floor_pcts']) === 1) {
                    $b['effective_pct'] = (float)$b['raw_discounts'][0];
                    $b['pct_display'] = $b['floor_pcts'][0];
                } elseif ($b['subtotal'] > 0) {
                    $eff = round((($b['subtotal'] - $b['total']) / $b['subtotal']) * 100, 2);
                    $b['effective_pct'] = max(0.0, $eff);
                    $b['pct_display'] = rtrim(rtrim(number_format($b['effective_pct'], 2, '.', ''), '0'), '.') . '%';
                } else {
                    $avg = array_sum($b['raw_discounts']) / max(1, count($b['raw_discounts']));
                    $b['effective_pct'] = round($avg, 2);
                    $b['pct_display'] = rtrim(rtrim(number_format($b['effective_pct'], 2, '.', ''), '0'), '.') . '%';
                }
                unset($b);
            }
        }
        unset($cats);

        return $map;
    }
}
