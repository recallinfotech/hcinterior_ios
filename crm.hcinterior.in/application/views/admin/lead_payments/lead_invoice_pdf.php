<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars($invoice_title) ?> - <?= htmlspecialchars($invoice_no) ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 14mm 12mm 14mm;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9pt;
            color: #1e293b;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #1e293b;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-table td {
            vertical-align: top;
            padding: 0 0 8px 0;
        }
        .company-name {
            font-size: 14pt;
            font-weight: bold;
            color: #0f172a;
            margin: 0 0 3px 0;
        }
        .company-meta {
            font-size: 8pt;
            color: #475569;
            line-height: 1.35;
        }
        .doc-label {
            font-size: 14pt;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: 0.4px;
            margin-bottom: 4px;
        }
        .doc-meta {
            font-size: 8.5pt;
            color: #334155;
            text-align: right;
            line-height: 1.45;
        }
        .two-col-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .two-col-table td {
            vertical-align: top;
            padding: 9px 11px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
        }
        .box-heading {
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 0.4px;
            margin-bottom: 4px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 3px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .items-table th {
            background: #1e293b;
            color: #ffffff;
            font-size: 8.5pt;
            font-weight: bold;
            padding: 7px 8px;
            border: 1px solid #1e293b;
            text-align: left;
        }
        .items-table td {
            border: 1px solid #cbd5e1;
            padding: 7px 8px;
            font-size: 8.5pt;
            vertical-align: top;
        }
        .items-table tr.alt-row td {
            background: #f8fafc;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .summary-table td {
            vertical-align: top;
        }
        .totals-box {
            width: 100%;
            border-collapse: collapse;
        }
        .totals-box td {
            padding: 5px 8px;
            border: 1px solid #cbd5e1;
            font-size: 8.5pt;
        }
        .totals-box tr.grand-row td {
            background: #f0fdf4;
            color: #166534;
            font-weight: bold;
            font-size: 9.5pt;
        }
        .words-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            font-size: 8.5pt;
            margin-bottom: 12px;
        }
        .status-pill {
            display: inline-block;
            padding: 1px 6px;
            font-size: 7.5pt;
            font-weight: bold;
            border-radius: 3px;
            text-transform: uppercase;
        }
        .status-approved { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .status-pending { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .status-rejected { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .note-box {
            border-top: 1px dashed #cbd5e1;
            padding-top: 8px;
            font-size: 8pt;
            color: #475569;
            margin-top: 14px;
        }
        .footer-bar {
            margin-top: 20px;
            font-size: 7.5pt;
            color: #94a3b8;
            text-align: center;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
<?php
if (!function_exists('hcLeadInvoiceAmountInWords')) {
    function hcLeadInvoiceAmountInWords($number)
    {
        $number = round((float)$number, 2);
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

        $belowThousand = function ($num) use ($words) {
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
        $hundredsPart = $no % 1000;

        $result = '';
        if ($crores > 0) $result .= $belowThousand($crores) . ' Crore ';
        if ($lakhs > 0) $result .= $belowThousand($lakhs) . ' Lakh ';
        if ($thousands > 0) $result .= $belowThousand($thousands) . ' Thousand ';
        if ($hundredsPart > 0) $result .= $belowThousand($hundredsPart) . ' ';
        $result = trim($result);
        if ($result === '') $result = 'Zero';

        $paiseStr = '';
        if ($point > 0) {
            $paiseStr = ' and ' . $belowThousand($point) . ' Paise';
        }
        return 'Rupees ' . $result . $paiseStr . ' Only';
    }
}
?>

<!-- Company Header -->
<table class="header-table">
    <tr>
        <td style="width: 58%;">
            <?php if (!empty($logo_data_uri)) { ?>
                <img src="<?= $logo_data_uri ?>" alt="Logo" style="max-height: 44px; margin-bottom: 5px;"><br>
            <?php } ?>
            <div class="company-name"><?= htmlspecialchars($company['name']) ?></div>
            <div class="company-meta">
                <?php if (!empty($company['address'])) { ?>
                    <?= htmlspecialchars($company['address']) ?><br>
                <?php } ?>
                <?php if (!empty($company['phone']) || !empty($company['email'])) { ?>
                    <?= !empty($company['phone']) ? 'Phone: ' . htmlspecialchars($company['phone']) : '' ?>
                    <?= (!empty($company['phone']) && !empty($company['email'])) ? ' | ' : '' ?>
                    <?= !empty($company['email']) ? 'Email: ' . htmlspecialchars($company['email']) : '' ?>
                <?php } ?>
            </div>
        </td>
        <td style="width: 42%;" class="doc-meta">
            <div class="doc-label"><?= htmlspecialchars($invoice_title) ?></div>
            <strong>Invoice No:</strong> <?= htmlspecialchars($invoice_no) ?><br>
            <strong>Invoice Date:</strong> <?= htmlspecialchars($invoice_date) ?><br>
            <strong>Lead Ref:</strong> #<?= intval($lead_id) ?><br>
            <?php if (!empty($boq_ref_no)) { ?>
                <strong>Quotation Ref:</strong> <?= htmlspecialchars($boq_ref_no) ?>
            <?php } ?>
        </td>
    </tr>
</table>

<!-- Client & Summary Info -->
<table class="two-col-table">
    <tr>
        <td style="width: 54%;">
            <div class="box-heading">Bill To / Client Details</div>
            <strong style="font-size: 10pt; color: #0f172a;"><?= htmlspecialchars($customer_name) ?></strong><br>
            <?php if (!empty($customer_phone)) { ?>
                Phone: <?= htmlspecialchars($customer_phone) ?><br>
            <?php } ?>
            <?php if (!empty($customer_email)) { ?>
                Email: <?= htmlspecialchars($customer_email) ?><br>
            <?php } ?>
            <?php if (!empty($customer_address)) { ?>
                Address: <?= nl2br(htmlspecialchars($customer_address)) ?>
            <?php } ?>
        </td>
        <td style="width: 46%;">
            <div class="box-heading">Account Summary</div>
            <table style="width: 100%; border-collapse: collapse; font-size: 8.5pt;">
                <tr>
                    <td style="border: none; padding: 2px 0; background: transparent; color: #475569;">Project / BOQ Value:</td>
                    <td style="border: none; padding: 2px 0; background: transparent; text-align: right; font-weight: bold;">
                        <?= $boq_amount > 0 ? '₹ ' . number_format($boq_amount, 2) : 'N/A' ?>
                    </td>
                </tr>
                <tr>
                    <td style="border: none; padding: 2px 0; background: transparent; color: #475569;">Total Advance Received:</td>
                    <td style="border: none; padding: 2px 0; background: transparent; text-align: right; font-weight: bold; color: #166534;">
                        ₹ <?= number_format($total_lead_received, 2) ?>
                    </td>
                </tr>
                <?php if ($boq_amount > 0) { ?>
                    <tr>
                        <td style="border: none; padding: 2px 0; background: transparent; color: #475569;">Pending Balance:</td>
                        <td style="border: none; padding: 2px 0; background: transparent; text-align: right; font-weight: bold; color: #b45309;">
                            ₹ <?= number_format($pending_balance, 2) ?>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </td>
    </tr>
</table>

<!-- Payment Particulars Table -->
<table class="items-table">
    <thead>
        <tr>
            <th style="width: 7%;" class="text-center">#</th>
            <th style="width: 15%;">Date</th>
            <th style="width: 44%;">Payment Description & Reference</th>
            <th style="width: 14%;" class="text-center">Status</th>
            <th style="width: 20%;" class="text-right">Amount (INR)</th>
        </tr>
    </thead>
    <tbody>
        <?php if (!empty($line_items)) {
            $idx = 1;
            foreach ($line_items as $item) {
                $st = strtolower($item->status ?? 'pending');
                $st_class = ($st === 'approved') ? 'status-approved' : (($st === 'rejected') ? 'status-rejected' : 'status-pending');
                $p_date = !empty($item->payment_date) ? date('d M Y', strtotime($item->payment_date)) : (!empty($item->createdate) ? date('d M Y', strtotime($item->createdate)) : '-');
        ?>
            <tr class="<?= ($idx % 2 === 0) ? 'alt-row' : '' ?>">
                <td class="text-center"><?= $idx++ ?></td>
                <td><?= htmlspecialchars($p_date) ?></td>
                <td>
                    <strong>Advance Payment (Receipt #<?= str_pad($item->id, 4, '0', STR_PAD_LEFT) ?>)</strong><br>
                    <span style="font-size: 8pt; color: #475569;">
                        Mode: <?= htmlspecialchars(!empty($item->payment_method) ? $item->payment_method : 'N/A') ?>
                        <?= !empty($item->transaction_id) ? ' | Ref/UTR: ' . htmlspecialchars($item->transaction_id) : '' ?>
                    </span>
                    <?php if (!empty($item->payment_notes)) { ?>
                        <div style="font-size: 7.5pt; color: #64748b; margin-top: 2px;">Note: <?= htmlspecialchars($item->payment_notes) ?></div>
                    <?php } ?>
                </td>
                <td class="text-center">
                    <span class="status-pill <?= $st_class ?>"><?= htmlspecialchars(ucfirst($st)) ?></span>
                </td>
                <td class="text-right" style="font-weight: bold;">₹ <?= number_format((float)$item->advance_payment, 2) ?></td>
            </tr>
        <?php }
        } else { ?>
            <tr>
                <td colspan="5" class="text-center" style="color: #64748b; padding: 14px;">No payment records available.</td>
            </tr>
        <?php } ?>
    </tbody>
</table>

<!-- Totals Summary -->
<table class="summary-table">
    <tr>
        <td style="width: 55%; padding-right: 14px;">
            <div class="words-box">
                <strong>Amount in Words:</strong><br>
                <?= htmlspecialchars(hcLeadInvoiceAmountInWords($invoice_total_amount)) ?>
            </div>
        </td>
        <td style="width: 45%;">
            <table class="totals-box">
                <tr>
                    <td style="color: #475569;">Payments Included:</td>
                    <td class="text-right"><?= count($line_items) ?></td>
                </tr>
                <tr class="grand-row">
                    <td><?= $is_single_payment ? 'Receipt Amount' : 'Total Received Amount' ?>:</td>
                    <td class="text-right">₹ <?= number_format($invoice_total_amount, 2) ?></td>
                </tr>
                <?php if ($is_single_payment && $total_lead_received > $invoice_total_amount) { ?>
                    <tr>
                        <td style="color: #475569;">Cumulative Lead Advance:</td>
                        <td class="text-right" style="font-weight: bold;">₹ <?= number_format($total_lead_received, 2) ?></td>
                    </tr>
                <?php } ?>
                <?php if ($boq_amount > 0) { ?>
                    <tr>
                        <td style="color: #475569;">Remaining BOQ Balance:</td>
                        <td class="text-right" style="font-weight: bold;">₹ <?= number_format($pending_balance, 2) ?></td>
                    </tr>
                <?php } ?>
            </table>
        </td>
    </tr>
</table>

<div class="note-box">
    <strong>Note:</strong> This is a simple payment invoice/receipt acknowledging the advance payment(s) recorded against Lead #<?= intval($lead_id) ?>. Payments made by cheque/online transfer are subject to realization.
</div>

<div class="footer-bar">
    <?= htmlspecialchars($company['name']) ?> | This is a computer-generated document and does not require a physical signature.
</div>
</body>
</html>
