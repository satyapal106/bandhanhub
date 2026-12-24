<?php
/**
 * Paytm Checksum Generation and Verification Utility (Root Wrapper).
 *
 * Provides standalone support for Paytm documentation integration pattern:
 *   require_once("PaytmChecksum.php");
 *
 * @author Integration Dev Paytm / BandhanHub
 * @link https://paytmpayments.com/docs/checksum/
 */

require_once __DIR__ . '/app/Services/PaytmChecksum.php';

if (!class_exists('PaytmChecksum', false)) {
    class_alias(\App\Services\PaytmChecksum::class, 'PaytmChecksum');
}
if (!class_exists('paytm\checksum\PaytmChecksumLibrary', false)) {
    class_alias(\App\Services\PaytmChecksum::class, 'paytm\checksum\PaytmChecksumLibrary');
}
if (!class_exists('paytm\paytmchecksum\PaytmChecksum', false)) {
    class_alias(\App\Services\PaytmChecksum::class, 'paytm\paytmchecksum\PaytmChecksum');
}

