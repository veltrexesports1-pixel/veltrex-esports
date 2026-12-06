<?php
/**
 * VELTREX — extra shared helpers (reference generation etc.)
 */
declare(strict_types=1);

if (!function_exists('vtx_generate_reference')) {
    /** Unique human-friendly reference, e.g. CRE-2026-AB12CD34. */
    function vtx_generate_reference(string $prefix = 'APP'): string
    {
        $year = date('Y');
        // ensure uniqueness across both application tables
        do {
            $ref = strtoupper($prefix) . '-' . $year . '-' . strtoupper(bin2hex(random_bytes(4)));
            $existsCreator = false; $existsStaff = false;
            try {
                $existsCreator = VeltrexDatabase::scalar('SELECT COUNT(*) FROM creator_applications WHERE reference = ?', [$ref]);
                $existsStaff   = VeltrexDatabase::scalar('SELECT COUNT(*) FROM staff_applications WHERE reference = ?', [$ref]);
            } catch (Throwable $e) { /* tables may not exist */ }
        } while ((int)$existsCreator > 0 || (int)$existsStaff > 0);
        return $ref;
    }
}
