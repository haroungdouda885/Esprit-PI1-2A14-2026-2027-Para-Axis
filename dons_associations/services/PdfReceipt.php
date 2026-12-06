<?php

/**
 * Pure-PHP PDF 1.4 generator for official Par'Axis donation receipts.
 * Requires no external packages or Composer dependencies.
 */
class PdfReceipt
{
    public static function outputDonationReceipt(array $donation, array $association, array $items = [])
    {
        $pdf      = self::buildDonationReceipt($donation, $association, $items);
        $filename = 'paraxis-donation-receipt-' . (int) $donation['id'] . '.pdf';

        if (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, max-age=0, must-revalidate');
        echo $pdf;
        exit;
    }

    public static function buildDonationReceipt(array $donation, array $association, array $items = [])
    {
        $id         = (int) ($donation['id'] ?? 0);
        $receiptNo  = 'REC-' . date('Y', strtotime($donation['created_at'] ?: 'now')) . '-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
        $isOfficial = in_array($donation['status'] ?? '', ['confirmed', 'delivered'], true);
        $isAnon     = !empty($donation['anonymous']);
        $donorName  = $isAnon ? 'Anonymous Donor' : (string) ($donation['donor_name'] ?? 'Donor');
        $donorEmail = $isAnon ? 'Hidden (anonymous donation)' : (string) ($donation['donor_email'] ?? '');
        $assocName  = (string) ($association['name'] ?? 'Partner Association');
        $assocCat   = (string) ($association['category_name'] ?? 'Community Cause');
        $assocAddr  = (string) ($association['address'] ?? '');
        $assocEmail = (string) ($association['email'] ?? '');
        $assocPhone = (string) ($association['phone'] ?? '');
        $amount     = number_format((float) ($donation['amount'] ?? 0), 2, '.', ' ') . ' DT';
        $dateText   = !empty($donation['created_at']) ? date('d/m/Y H:i', strtotime($donation['created_at'])) : date('d/m/Y H:i');
        $statusText = strtoupper((string) ($donation['status'] ?? 'pending'));

        $s = '';
        // Header banner (#193f34)
        $s .= "0.098 0.247 0.204 rg\n0 742 595 100 re f\n";
        // Accent lime strip (#d8ed9a)
        $s .= "0.847 0.929 0.604 rg\n0 738 595 4 re f\n";

        // Header text (white)
        $s .= "1 1 1 rg\n";
        $s .= self::text(42, 798, 'F2', 20, "PAR'AXIS — DONATION RECEIPT");
        $s .= self::text(42, 774, 'F1', 10, 'Online Parapharmacy & Solidarity Program · Tunis, Tunisia');
        $s .= self::text(405, 798, 'F2', 12, $receiptNo);
        $s .= self::text(405, 774, 'F1', 10, $isOfficial ? 'STATUS: OFFICIAL RECEIPT' : 'STATUS: ' . $statusText);

        // Summary Mint Card (#e8f1e9)
        $s .= "0.910 0.945 0.914 rg\n42 648 511 68 re f\n";
        $s .= "0.153 0.420 0.333 rg\n";
        $s .= self::text(58, 696, 'F2', 11, $isOfficial ? 'OFFICIAL CONTRIBUTION CERTIFICATE' : 'PROVISIONAL CONTRIBUTION RECEIPT');
        $s .= "0.137 0.235 0.208 rg\n";
        $s .= self::text(58, 676, 'F1', 10, 'Receipt number: ' . $receiptNo);
        $s .= self::text(260, 676, 'F1', 10, 'Date: ' . $dateText);
        $s .= self::text(430, 676, 'F2', 10, 'Total: ' . $amount);
        $s .= self::text(58, 660, 'F1', 10, 'Donation type: ' . (($donation['type'] ?? 'money') === 'money' ? 'Monetary contribution' : 'Care products donation'));
        $s .= self::text(260, 660, 'F1', 10, 'Status: ' . ucfirst(strtolower($statusText)));

        // Donor & Association two-column info
        $s .= "0.90 0.92 0.90 RG\n0.8 w\n42 548 248 84 re S\n305 548 248 84 re S\n";
        $s .= "0.153 0.420 0.333 rg\n";
        $s .= self::text(54, 614, 'F2', 10, 'DONOR DETAILS');
        $s .= self::text(317, 614, 'F2', 10, 'BENEFICIARY ASSOCIATION');
        $s .= "0.137 0.235 0.208 rg\n";
        $s .= self::text(54, 594, 'F2', 11, self::clip($donorName, 36));
        $s .= self::text(54, 578, 'F1', 9, self::clip($donorEmail, 40));
        $s .= self::text(54, 562, 'F1', 9, $isAnon ? 'Visibility: Anonymous on public leaderboard' : 'Visibility: Public supporter');

        $s .= self::text(317, 594, 'F2', 11, self::clip($assocName, 36));
        $s .= self::text(317, 578, 'F1', 9, 'Cause: ' . self::clip($assocCat, 32));
        $contactLine = trim($assocAddr . ($assocPhone !== '' ? ' · ' . $assocPhone : ''));
        $s .= self::text(317, 562, 'F1', 9, self::clip($contactLine !== '' ? $contactLine : $assocEmail, 40));

        // Details Table Header
        $y = 516;
        $s .= "0.098 0.247 0.204 rg\n42 " . ($y - 6) . " 511 24 re f\n";
        $s .= "1 1 1 rg\n";
        $s .= self::text(54, $y + 2, 'F2', 9, 'DESCRIPTION');
        $s .= self::text(335, $y + 2, 'F2', 9, 'QTY');
        $s .= self::text(395, $y + 2, 'F2', 9, 'UNIT VALUE');
        $s .= self::text(485, $y + 2, 'F2', 9, 'SUBTOTAL');

        $y -= 28;
        $s .= "0.137 0.235 0.208 rg\n";
        if (($donation['type'] ?? 'money') === 'money') {
            $s .= self::text(54, $y, 'F1', 10, 'Direct financial donation to ' . self::clip($assocName, 44));
            $s .= self::text(340, $y, 'F1', 10, '1');
            $s .= self::text(395, $y, 'F1', 10, $amount);
            $s .= self::text(485, $y, 'F2', 10, $amount);
            $y -= 14;
            $s .= "0.90 0.92 0.90 RG\n42 {$y} m 553 {$y} l S\n";
            $y -= 22;
        } else {
            foreach ($items as $it) {
                $pName = (string) ($it['product']['name'] ?? 'Care product');
                $qty   = (int) ($it['quantity'] ?? 1);
                $unit  = (float) ($it['product']['price'] ?? 0);
                $sub   = $unit * $qty;
                $s .= self::text(54, $y, 'F1', 10, self::clip($pName, 45));
                $s .= self::text(340, $y, 'F1', 10, (string) $qty);
                $s .= self::text(395, $y, 'F1', 10, number_format($unit, 2, '.', ' ') . ' DT');
                $s .= self::text(485, $y, 'F2', 10, number_format($sub, 2, '.', ' ') . ' DT');
                $y -= 12;
                $s .= "0.92 0.94 0.92 RG\n42 {$y} m 553 {$y} l S\n";
                $y -= 20;
                if ($y < 180) {
                    break;
                }
            }
        }

        // Total Highlight
        $y -= 6;
        $s .= "0.969 0.973 0.945 rg\n335 " . ($y - 10) . " 218 28 re f\n";
        $s .= "0.098 0.247 0.204 rg\n";
        $s .= self::text(347, $y, 'F2', 11, 'TOTAL CONTRIBUTION:');
        $s .= self::text(485, $y, 'F2', 11, $amount);

        // Optional Donor Message
        $msg = trim((string) ($donation['message'] ?? ''));
        if ($msg !== '') {
            $y -= 48;
            $s .= "0.153 0.420 0.333 rg\n";
            $s .= self::text(42, $y, 'F2', 10, 'DONOR MESSAGE');
            $s .= "0.35 0.42 0.39 rg\n";
            $wrapped = explode("\n", wordwrap($msg, 82, "\n", true));
            foreach (array_slice($wrapped, 0, 4) as $line) {
                $y -= 16;
                $s .= self::text(42, $y, 'F1', 10, $line);
            }
        }

        // Verification Footer
        $s .= "0.90 0.92 0.90 RG\n42 96 m 553 96 l S\n";
        $s .= "0.44 0.50 0.47 rg\n";
        $s .= self::text(42, 76, 'F2', 9, "Thank you for supporting Par'Axis solidarity initiatives.");
        $s .= self::text(42, 60, 'F1', 8, 'Document generated electronically on ' . date('d/m/Y H:i') . ' · Reference ' . $receiptNo . ' · Verification ID #' . $id);

        return self::assemblePdf($s);
    }

    private static function assemblePdf($contentStream)
    {
        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>",
            4 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>",
            5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>",
            6 => "<< /Length " . strlen($contentStream) . " >>\nstream\n" . $contentStream . "endstream",
        ];

        $pdf     = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf          .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf       .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf       .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF\n";

        return $pdf;
    }

    private static function text($x, $y, $font, $size, $str)
    {
        return sprintf("BT /%s %.1F Tf %.1F %.1F Td (%s) Tj ET\n", $font, $size, $x, $y, self::escape($str));
    }

    private static function escape($str)
    {
        $str = (string) $str;
        if (function_exists('iconv')) {
            $conv = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $str);
            if ($conv !== false) {
                $str = $conv;
            }
        }
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $str);
    }

    private static function clip($str, $max)
    {
        $str = trim((string) $str);
        return mb_strlen($str, 'UTF-8') > $max ? mb_substr($str, 0, $max - 1, 'UTF-8') . '...' : $str;
    }
}
