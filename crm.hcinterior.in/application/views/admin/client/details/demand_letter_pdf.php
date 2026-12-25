<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Demand Letter - <?= htmlspecialchars($client_details->client_sr_id) ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 5mm 10mm 4mm 10mm;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8pt;
            color: #1e293b;
            line-height: 1.25;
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
            background: #0f172a;
            color: #ffffff;
            font-weight: bold;
            font-size: 8pt;
            padding: 2px 7px;
            border-radius: 3px;
            margin-bottom: 3px;
        }
        .document-title {
            text-align: center;
            font-size: 12pt;
            font-weight: bold;
            color: #0f172a;
            margin: 6px 0 8px 0;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            border-bottom: 1px dashed #cbd5e1;
            padding-bottom: 3px;
        }
        .recipient-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 3px solid #2563eb;
            border-radius: 3px;
            padding: 6px 10px;
            margin-bottom: 8px;
            font-size: 8.5pt;
        }
        .recipient-table {
            width: 100%;
            border-collapse: collapse;
        }
        .recipient-table td {
            border: none;
            padding: 2px 3px;
            vertical-align: top;
        }
        .subject-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e3a8a;
            font-weight: bold;
            font-size: 9pt;
            padding: 5px 8px;
            border-radius: 3px;
            margin-bottom: 8px;
        }
        .content-p {
            font-size: 8.5pt;
            color: #334155;
            margin: 0 0 7px 0;
            text-align: justify;
        }
        .calc-table {
            width: 100%;
            border-collapse: collapse;
            margin: 7px 0 8px 0;
        }
        .calc-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 8.5pt;
            font-weight: bold;
            text-align: left;
            padding: 5px 6px;
            border: 1px solid #0f172a;
        }
        .calc-table td {
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
            font-size: 8.5pt;
        }
        .calc-table .row-highlight {
            background-color: #f1f5f9;
            font-weight: bold;
        }
        .calc-table .row-total {
            background-color: #dbeafe;
            border-top: 2px solid #2563eb;
            font-weight: bold;
            font-size: 10pt;
            color: #1e3a8a;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .amount-words-box {
            background: #fdf4ff;
            border: 1px solid #f0abfc;
            color: #701a75;
            padding: 5px 8px;
            border-radius: 3px;
            font-size: 8.5pt;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .bank-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            padding: 6px 10px;
            margin-bottom: 8px;
        }
        .bank-title {
            font-weight: bold;
            font-size: 8.5pt;
            color: #0f172a;
            text-transform: uppercase;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 2px;
            margin-bottom: 4px;
        }
        .bank-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
        }
        .bank-table td {
            border: none;
            padding: 1.5px 3px;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .signature-table td {
            border: none;
            vertical-align: bottom;
            font-size: 8.5pt;
        }
        .notice-footer {
            margin-top: 10px;
            padding-top: 5px;
            border-top: 1px dashed #cbd5e1;
            font-size: 7.5pt;
            color: #94a3b8;
            text-align: center;
        }
    </style>
</head>
<body>

    <?php
    if (!function_exists('getIndianCurrencyWordsHelper')) {
        function getIndianCurrencyWordsHelper(float $number) {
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

    $ref_no = 'HCIP/DL/' . ($client_details->client_sr_id ?: $client_details->client_id) . '/STG' . ($target_index + 1) . '-' . date('Y');
    ?>

    <!-- Company Letterhead Header -->
    <table class="header-table">
        <tr>
            <td style="width: 60%;">
                <div class="company-title">HIGH CREATION INTERIOR</div>
                <div class="company-sub">
                    Website: www.hcinterior.in 
                </div>
            </td>
            <td style="width: 40%;" class="doc-meta">
                <div class="doc-meta-badge">OFFICIAL DEMAND LETTER</div><br>
                <strong>Ref No:</strong> <?= htmlspecialchars($ref_no) ?><br>
                <strong>Date:</strong> <?= date('d M, Y') ?><br>
                <strong>Payment Plan:</strong> <?= htmlspecialchars($client_details->payment_plan ?: 'Standard Plan') ?>
            </td>
        </tr>
    </table>

    <div class="document-title">
        PAYMENT DEMAND NOTICE (MILESTONE STAGE - <?= ($target_index + 1) ?>)
    </div>

    <!-- Recipient Details -->
    <div class="recipient-box">
        <table class="recipient-table">
            <tr>
                <td style="width: 15%; font-weight: bold; color: #64748b;">Client Name:</td>
                <td style="width: 45%; font-weight: bold; color: #0f172a; font-size: 9.5pt;"><?= htmlspecialchars($client_details->name) ?></td>
                <td style="width: 18%; font-weight: bold; color: #64748b;">Client ID:</td>
                <td style="width: 22%; font-weight: bold; font-family: monospace; color: #0f172a;"><?= htmlspecialchars($client_details->client_sr_id ?: '#' . $client_details->client_id) ?></td>
            </tr>
            <tr>
                <td style="font-weight: bold; color: #64748b;">Site Address:</td>
                <td><?= htmlspecialchars(!empty($client_details->site_address) ? $client_details->site_address : (!empty($client_details->address) ? $client_details->address : 'N/A')) ?></td>
                <td style="font-weight: bold; color: #64748b;">Contact:</td>
                <td><?= htmlspecialchars($client_details->mobile ?: '-') ?></td>
            </tr>
            <tr>
                <td style="font-weight: bold; color: #64748b;">Proposal Ref:</td>
                <td><?= !empty($latest_proposal->ref_no) ? htmlspecialchars($latest_proposal->ref_no) : 'Latest Proposal' ?></td>
                <td style="font-weight: bold; color: #64748b;">City / State:</td>
                <td><?= htmlspecialchars(!empty($client_details->site_city) ? $client_details->site_city : (!empty($client_details->city) ? $client_details->city : 'Delhi NCR')) ?></td>
            </tr>
        </table>
    </div>

    <!-- Subject Box -->
    <div class="subject-box">
        SUB: PAYMENT DEMAND FOR PROJECT MILESTONE "<?= strtoupper(htmlspecialchars($target_stage['title'])) ?>" (<?= $target_stage['percent'] ?>%)
    </div>

    <p class="content-p">
        Dear <strong><?= htmlspecialchars($client_details->name) ?></strong>,<br>
        Greetings from <strong>High Creation Interior</strong>! We are pleased to notify you that work for your interior execution project has achieved the milestone stage <strong>"<?= htmlspecialchars($target_stage['title']) ?>"</strong>. As per the agreed project contract and payment terms, the payment corresponding to this stage is now payable.
    </p>

    <!-- Calculation Breakdown Table -->
    <table class="calc-table">
        <thead>
            <tr>
                <th style="width: 8%;">S.No.</th>
                <th style="width: 62%;">Description / Milestone Particulars</th>
                <th style="width: 30%;" class="text-right">Amount (INR)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center">1</td>
                <td>
                    <strong>Total Project Contract Value (BOQ Proposal)</strong><br>
                    <span style="font-size: 7.5pt; color: #64748b;">Agreed project value including scope of work</span>
                </td>
                <td class="text-right"><strong>₹ <?= number_format($total_amount, 2) ?></strong></td>
            </tr>
            <tr class="row-highlight">
                <td class="text-center">2</td>
                <td>
                    <strong>Current Milestone Demand: <?= htmlspecialchars($target_stage['title']) ?> (<?= $target_stage['percent'] ?>%)</strong><br>
                    <span style="font-size: 7.5pt; color: #475569;">Milestone base allocation amount as per Payment Plan</span>
                </td>
                <td class="text-right" style="color: #0f172a;"><strong>₹ <?= number_format($stage_amount, 2) ?></strong></td>
            </tr>
            <tr>
                <td class="text-center">3</td>
                <td>
                    Expected Cumulative Payment up to Previous Stage (<?= $prev_percent ?>%)<br>
                    <span style="font-size: 7.5pt; color: #64748b;">Scheduled target amount payable before this milestone</span>
                </td>
                <td class="text-right">₹ <?= number_format($prev_expected, 2) ?></td>
            </tr>
            <tr>
                <td class="text-center">4</td>
                <td>
                    Total Amount Received / Paid by Customer So Far<br>
                    <span style="font-size: 7.5pt; color: #64748b;">Actual payments cleared and credited to HC Interior account</span>
                </td>
                <td class="text-right" style="color: #15803d; font-weight: bold;">₹ <?= number_format($total_paid, 2) ?></td>
            </tr>
            <tr>
                <td class="text-center">5</td>
                <td>
                    <?php if ($diff_amount < 0): ?>
                        <strong style="color: #15803d;">Adjustment: Excess Paid in Previous Stage (Deducted)</strong><br>
                        <span style="font-size: 7.5pt; color: #64748b;">(Expected: ₹ <?= number_format($prev_expected, 2) ?> - Received: ₹ <?= number_format($total_paid, 2) ?>)</span>
                    <?php elseif ($diff_amount > 0): ?>
                        <strong style="color: #b91c1c;">Adjustment: Shortfall / Balance Unpaid from Previous Stage (Added)</strong><br>
                        <span style="font-size: 7.5pt; color: #64748b;">(Expected: ₹ <?= number_format($prev_expected, 2) ?> - Received: ₹ <?= number_format($total_paid, 2) ?>)</span>
                    <?php else: ?>
                        <strong>Adjustment: Previous Stage Balance</strong><br>
                        <span style="font-size: 7.5pt; color: #64748b;">Exact previous stage payment completed (Zero adjustment)</span>
                    <?php endif; ?>
                </td>
                <td class="text-right" style="font-weight: bold; color: <?= $diff_amount < 0 ? '#15803d' : ($diff_amount > 0 ? '#b91c1c' : '#0f172a') ?>;">
                    <?= $diff_amount < 0 ? '- ₹ ' . number_format(abs($diff_amount), 2) : ($diff_amount > 0 ? '+ ₹ ' . number_format($diff_amount, 2) : '₹ 0.00') ?>
                </td>
            </tr>
            <tr class="row-total">
                <td colspan="2" class="text-right" style="padding: 7px 10px; font-size: 9.5pt; text-transform: uppercase;">
                    NET DEMAND AMOUNT PAYABLE NOW (Stage Amount <?= $diff_amount < 0 ? '-' : '+' ?> Adjustment):
                </td>
                <td class="text-right" style="padding: 7px 10px; font-size: 11pt; color: #1e3a8a;">
                    ₹ <?= number_format($demand_amount, 2) ?>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Amount in Words -->
    <div class="amount-words-box">
        <strong>Amount Payable in Words:</strong> <?= getIndianCurrencyWordsHelper($demand_amount) ?>
    </div>

    <!-- Official Bank Details -->
    <div class="bank-box">
        <div class="bank-title">Official Bank Details for Remittance (NEFT / RTGS / IMPS / Cheque)</div>
        <table class="bank-table">
            <tr>
                <td style="width: 25%; font-weight: bold; color: #475569;">Beneficiary Name:</td>
                <td style="width: 40%; font-weight: bold; color: #0f172a;">HIGH CREATION INTERIOR PROJECTS PVT LTD</td>
                <td style="width: 15%; font-weight: bold; color: #475569;">Account Type:</td>
                <td style="width: 20%; font-weight: bold; color: #0f172a;">Current Account</td>
            </tr>
            <tr>
                <td style="font-weight: bold; color: #475569;">Bank Name:</td>
                <td style="font-weight: bold; color: #0f172a;">DEUTSCHE BANK</td>
                <td style="font-weight: bold; color: #475569;">IFSC Code:</td>
                <td style="font-weight: bold; font-family: monospace; color: #0f172a;">DEUT0784PBC</td>
            </tr>
            <tr>
                <td style="font-weight: bold; color: #475569;">Account Number:</td>
                <td colspan="3" style="font-weight: bold; font-family: monospace; color: #0f172a; font-size: 9.5pt;">
                    CA / 100041280710028
                </td>
            </tr>
        </table>
    </div>

    <!--<p class="content-p" style="font-size: 8pt; margin-bottom: 5px;">
        Please share the payment reference number / UTR / transaction receipt with our billing team at <strong>accounts@hcinterior.in</strong> or through your assigned Project Coordinator once the transfer is completed to ensure prompt receipt generation and continuous project execution without delay.
    </p> -->

    <!-- Signatures -->
    <table class="signature-table">
        <tr>
            <td style="width: 50%;">
                <div style="color: #64748b; font-size: 8pt;">Prepared & Issued By:</div>
                <div style="font-weight: bold; color: #0f172a; margin-top: 1px;">Billing & Accounts Dept.</div>
                <div style="color: #64748b; font-size: 8pt;">High Creation Interior</div>
            </td>
            <td style="width: 50%; text-align: right;">
                <div style="color: #64748b; font-size: 8pt;">For High Creation Interior</div>
                <div style="height: 25px;"></div>
                <div style="font-weight: bold; color: #0f172a; border-top: 1px solid #cbd5e1; display: inline-block; padding-top: 2px; width: 160px; font-size: 8pt;">
                    Authorized Signatory
                </div>
            </td>
        </tr>
    </table>

    <div class="notice-footer">
        This is an official computer-generated Demand Notice issued by High Creation Interior. All terms and conditions are governed by the primary project agreement.
    </div>

</body>
</html>
