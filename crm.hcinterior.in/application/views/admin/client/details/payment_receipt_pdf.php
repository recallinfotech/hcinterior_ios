<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Payment Receipt - <?= htmlspecialchars($client_details->client_sr_id ?: $payment->id) ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 6mm 12mm 5mm 12mm;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8.5pt;
            color: #1e293b;
            line-height: 1.32;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 5px;
            margin-bottom: 8px;
        }
        .header-table td {
            border: none;
            padding: 0;
            vertical-align: top;
        }
        .company-title {
            font-size: 13pt;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0 0 2px 0;
        }
        .company-sub {
            font-size: 8pt;
            color: #475569;
            line-height: 1.3;
        }
        .doc-meta {
            text-align: right;
            font-size: 8.5pt;
            color: #334155;
            line-height: 1.35;
        }
        .doc-meta-badge {
            display: inline-block;
            background: #15803d;
            color: #ffffff;
            font-weight: bold;
            font-size: 8pt;
            padding: 2px 8px;
            border-radius: 3px;
            margin-bottom: 3px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .document-title {
            text-align: center;
            font-size: 12pt;
            font-weight: bold;
            color: #0f172a;
            margin: 6px 0 10px 0;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            border-bottom: 1px dashed #cbd5e1;
            padding-bottom: 3px;
        }
        .receipt-summary-box {
            background: #f0fdf4;
            border: 1.5px solid #86efac;
            border-radius: 4px;
            padding: 8px 12px;
            margin-bottom: 10px;
            text-align: center;
        }
        .receipt-amount-title {
            font-size: 8.5pt;
            text-transform: uppercase;
            font-weight: 700;
            color: #166534;
            letter-spacing: 0.5px;
            margin-bottom: 1px;
        }
        .receipt-amount-val {
            font-size: 19pt;
            font-weight: 800;
            color: #15803d;
            letter-spacing: 0.5px;
        }
        .amount-words {
            font-size: 8.5pt;
            font-weight: 600;
            color: #14532d;
            margin-top: 2px;
        }
        .info-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 3.5px solid #2563eb;
            border-radius: 4px;
            padding: 8px 12px;
            margin-bottom: 10px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }
        .info-table td {
            border: none;
            padding: 2px 3px;
            vertical-align: top;
        }
        .td-lbl {
            width: 22%;
            font-weight: bold;
            color: #64748b;
        }
        .td-val {
            width: 28%;
            font-weight: 600;
            color: #0f172a;
        }
        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 10px 0;
        }
        .details-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 8.5pt;
            font-weight: bold;
            text-align: left;
            padding: 5px 8px;
            border: 1px solid #0f172a;
        }
        .details-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 8px;
            font-size: 8.5pt;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .notice-footer {
            margin-top: 15px;
            padding-top: 6px;
            border-top: 1px dashed #cbd5e1;
            font-size: 7.5pt;
            color: #94a3b8;
            text-align: center;
        }
    </style>
</head>
<body>

    <?php
    if (!function_exists('getIndianCurrencyWordsReceipt')) {
        function getIndianCurrencyWordsReceipt(float $number) {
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
            if ($crores > 0) $result .= $convert_below_thousand($crores) . ' Crore ';
            if ($lakhs > 0) $result .= $convert_below_thousand($lakhs) . ' Lakh ';
            if ($thousands > 0) $result .= $convert_below_thousand($thousands) . ' Thousand ';
            if ($hundreds_part > 0) $result .= $convert_below_thousand($hundreds_part) . ' ';
            $result = trim($result);
            if (empty($result)) $result = 'Zero';

            $paise_str = '';
            if ($point > 0) {
                $paise_str = ' and ' . $convert_below_thousand($point) . ' Paise';
            }

            return 'Rupees ' . $result . $paise_str . ' Only';
        }
    }

    $receipt_no = 'HCIP/RCP/' . ($client_details->client_sr_id ?: $client_details->client_id) . '/' . str_pad($payment->id, 4, '0', STR_PAD_LEFT);
    $pay_date = !empty($payment->payment_date) ? date('d M, Y', strtotime($payment->payment_date)) : date('d M, Y', strtotime($payment->created_date));
    ?>

    <!-- Company Letterhead Header -->
    <table class="header-table">
        <tr>
            <td style="width: 60%;">
                <div class="company-title">HIGH CREATION INTERIOR PROJECTS PVT. LTD.</div>
                <div class="company-sub">
                    Website: www.hcinterior.in | Email: accounts@hcinterior.in<br>
                    GSTIN: 07AAGCH7829Q1Z8 | CIN: U45200DL2018PTC334789
                </div>
            </td>
            <td style="width: 40%;" class="doc-meta">
                <div class="doc-meta-badge">OFFICIAL PAYMENT RECEIPT</div><br>
                <strong>Receipt No:</strong> <?= htmlspecialchars($receipt_no) ?><br>
                <strong>Receipt Date:</strong> <?= htmlspecialchars($pay_date) ?><br>
                <strong>Payment Mode:</strong> <?= htmlspecialchars($payment->payment_mode ?: 'N/A') ?>
            </td>
        </tr>
    </table>

    <div class="document-title">
        PAYMENT RECEIPT / ACKNOWLEDGEMENT
    </div>

    <!-- Amount Highlight Box -->
    <div class="receipt-summary-box">
        <div class="receipt-amount-title">Receipt Amount Received</div>
        <div class="receipt-amount-val">₹ <?= number_format($payment->paid_amount, 2) ?></div>
        <div class="amount-words">
            (<?= getIndianCurrencyWordsReceipt($payment->paid_amount) ?>)
        </div>
    </div>

    <!-- Payer & Project Information -->
    <div class="info-card">
        <table class="info-table">
            <tr>
                <td class="td-lbl">Received From:</td>
                <td class="td-val" style="font-size: 10pt; color: #0f172a;"><?= htmlspecialchars($client_details->name) ?></td>
                <td class="td-lbl">Client ID:</td>
                <td class="td-val" style="font-family: monospace;"><?= htmlspecialchars($client_details->client_sr_id ?: '#' . $client_details->client_id) ?></td>
            </tr>
            <tr>
                <td class="td-lbl">Payment Mode:</td>
                <td class="td-val"><?= htmlspecialchars($payment->payment_mode) ?></td>
                <td class="td-lbl">Payment Status:</td>
                <td class="td-val" style="color: #15803d; font-weight: bold;">
                    <?= htmlspecialchars($payment->status ?: 'Paid') ?> <span style="font-size: 8pt; color: #166534;">(Cleared)</span>
                </td>
            </tr>
            <tr>
                <td class="td-lbl">Transaction Ref / Note:</td>
                <td colspan="3" class="td-val" style="color: #334155; font-weight: normal; font-style: italic;">
                    <?= !empty($payment->transaction_detail) ? htmlspecialchars($payment->transaction_detail) : 'Direct Payment' ?>
                </td>
            </tr>
        </table>
    </div>

    <!-- Payment Receipt Particulars -->
    <table class="details-table">
        <thead>
            <tr>
                <th style="width: 10%;" class="text-center">S.No.</th>
                <th style="width: 60%;">Payment Description</th>
                <th style="width: 30%;" class="text-right">Receipt Amount (INR)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center" style="vertical-align: middle;">1</td>
                <td>
                    <strong style="color: #0f172a;">Payment Received towards Interior Project</strong><br>
                    <span style="font-size: 8pt; color: #64748b;">
                        Payment Date: <?= htmlspecialchars($pay_date) ?> | 
                        Mode: <?= htmlspecialchars($payment->payment_mode ?: 'N/A') ?>
                        <?= !empty($payment->transaction_detail) ? ' | Ref: ' . htmlspecialchars($payment->transaction_detail) : '' ?>
                    </span>
                </td>
                <td class="text-right" style="font-weight: bold; font-size: 10.5pt; color: #0f172a; vertical-align: middle;">
                    ₹ <?= number_format($payment->paid_amount, 2) ?>
                </td>
            </tr>
            <tr style="background: #f0fdf4;">
                <td colspan="2" class="text-right" style="font-weight: bold; color: #15803d; font-size: 9.5pt; text-transform: uppercase;">
                    Total Received Amount:
                </td>
                <td class="text-right" style="font-weight: 800; color: #15803d; font-size: 11pt;">
                    ₹ <?= number_format($payment->paid_amount, 2) ?>
                </td>
            </tr>
        </tbody>
    </table>

    <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 4px; padding: 8px 12px; margin-top: 10px; font-size: 8.5pt; color: #475569;">
        <strong>Note:</strong> This receipt acknowledges the credit of the stated amount against your interior project account. Payments made via Cheque/DD are subject to bank clearance. Please preserve this receipt for future reference.
    </div>

    <div class="notice-footer">
        High Creation Interior Projects Pvt. Ltd. | Helpline: info@hcinterior.in | Computer Generated Receipt
    </div>

</body>
</html>
