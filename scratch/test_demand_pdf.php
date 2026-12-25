<?php
function getIndianCurrencyWords(float $number) {
    $number = round($number, 2);
    $no = (int)$number;
    $point = (int)round(($number - $no) * 100);
    $words = array(
        0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five',
        6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten',
        11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen', 15 => 'Fifteen',
        16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen', 20 => 'Twenty',
        30 => 'Thirty', 40 => 'Forty', 50 => 'Fifty', 60 => 'Sixty', 70 => 'Seventy',
        80 => 'Eighty', 90 => 'Ninety'
    );
    
    $convert_below_thousand = function($num) use ($words) {
        $str = '';
        if ($num >= 100) {
            $hundreds = (int)($num / 100);
            $str .= $words[$hundreds] . ' Hundred ';
            $num %= 100;
        }
        if ($num > 0) {
            if ($num < 20) {
                $str .= $words[$num] . ' ';
            } else {
                $tens = (int)($num / 10) * 10;
                $units = $num % 10;
                $str .= $words[$tens] . ' ' . $words[$units] . ' ';
            }
        }
        return trim($str);
    };

    $crores = (int)($no / 10000000);
    $no %= 10000000;
    $lakhs = (int)($no / 100000);
    $no %= 100000;
    $thousands = (int)($no / 1000);
    $hundreds_part = $no % 1000;

    $result = '';
    if ($crores > 0) {
        $result .= $convert_below_thousand($crores) . ' Crore ';
    }
    if ($lakhs > 0) {
        $result .= $convert_below_thousand($lakhs) . ' Lakh ';
    }
    if ($thousands > 0) {
        $result .= $convert_below_thousand($thousands) . ' Thousand ';
    }
    if ($hundreds_part > 0) {
        $result .= $convert_below_thousand($hundreds_part) . ' ';
    }
    $result = trim($result);
    if (empty($result)) {
        $result = 'Zero';
    }

    $paise_str = '';
    if ($point > 0) {
        $paise_str = ' and ' . $convert_below_thousand($point) . ' Paise';
    }

    return 'Rupees ' . $result . $paise_str . ' Only';
}

echo getIndianCurrencyWords(113129.54) . "\n";
echo getIndianCurrencyWords(452659.10) . "\n";
echo getIndianCurrencyWords(113164.77) . "\n";
