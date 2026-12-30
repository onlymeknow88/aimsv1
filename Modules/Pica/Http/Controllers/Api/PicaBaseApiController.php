<?php

namespace Modules\Pica\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use Modules\Pica\Entities\PicaDocument;

class PicaBaseApiController extends Controller
{
    // -------------------------------------------------------------------------
    // PicaStatus constants
    // -------------------------------------------------------------------------
    const STATUS_DRAFT         = 'Draft';
    const STATUS_OPEN          = 'Open';
    const STATUS_ON_REVIEW_PJA = 'On Review PJA';
    const STATUS_ON_REVIEW_CRS = 'On Review CRS';
    const STATUS_OVERDUE       = 'Overdue';
    const STATUS_CLOSED        = 'Closed';
    const STATUS_NEW_REQUEST   = 'New Request';

    const REQUESTED_PJA      = 'Requested PJA';
    const REQUESTED_CRS      = 'Requested CRS';
    const REQUESTED_RETURN   = 'Return Document';
    const REQUESTED_APPROVED = 'Approved';

    const PUBLISHED_DRAFT   = 'Draft';
    const PUBLISHED_PUBLISH = 'Publish';

    // Active document statuses
    const ACTIVE_STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_ON_REVIEW_PJA,
        self::STATUS_ON_REVIEW_CRS,
        self::STATUS_OVERDUE,
        self::STATUS_CLOSED,
    ];

    // -------------------------------------------------------------------------
    // PicaSource constants
    // -------------------------------------------------------------------------
    const SOURCE_AUDIT                       = 'Audit';
    const SOURCE_FIELD_LEADERSHIP            = 'Field Leadership';
    const SOURCE_INSPEKSI                    = 'Inspeksi';
    const SOURCE_MEETING                     = 'Meeting';
    const SOURCE_MONITORING                  = 'Monitoring';
    const SOURCE_NCR_REPORT                  = 'NCR Report';
    const SOURCE_OSPEK                       = 'OSPEK';
    const SOURCE_INVESTIGASI_KECELAKAAN      = 'Investigasi Kecelakaan';
    const SOURCE_TSP                         = 'Tujuan, Sasaran & Program';

    // legacy sources
    const SOURCE_MONITORING_LINGKUNGAN_KERJA = 'Monitoring Lingkungan Kerja';
    const SOURCE_OSPEK_LEGACY                = 'Observasi Pengendalian Kritis (OSPEK)';
    const SOURCE_TSP_LEGACY                  = 'Tujuan, Sasaran dan Program (TSP)';
    const SOURCE_INSPEKSI_KPLH               = 'Inspeksi KPLH'; // legacy
    const SOURCE_CSMS                        = 'CSMS';          // legacy
    const SOURCE_MANUAL                      = 'Manual';        // legacy

    const ALL_SOURCES = [
        self::SOURCE_AUDIT,
        self::SOURCE_FIELD_LEADERSHIP,
        self::SOURCE_INSPEKSI,
        self::SOURCE_MEETING,
        self::SOURCE_MONITORING,
        self::SOURCE_NCR_REPORT,
        self::SOURCE_OSPEK,
        self::SOURCE_INVESTIGASI_KECELAKAAN,
        self::SOURCE_TSP,
    ];

    // -------------------------------------------------------------------------
    // PicaType / Tipe PICA constants (13 Tipe)
    // -------------------------------------------------------------------------
    const TYPE_INTERNAL_AUDIT  = 'Internal Audit';
    const TYPE_EKSTERNAL_AUDIT = 'Eksternal Audit';
    const TYPE_PTO             = 'Plan Task Observation (PTO)';
    const TYPE_TTT             = 'Take Time Talk (TTT)';
    const TYPE_HR              = 'Hazard Report (HR)';
    const TYPE_INSPEKSI        = 'Inspeksi';
    const TYPE_MEETING         = 'Meeting';
    const TYPE_MONITORING_IHOH = 'Monitoring - IHOH';
    const TYPE_MONITORING_ENV  = 'Monitoring - ENV';
    const TYPE_NCR_REPORT      = 'NCR Report';
    const TYPE_OSPEK           = 'OSPEK';
    const TYPE_INVESTIGASI     = 'Investigasi Kecelakaan';
    const TYPE_TSP             = 'Tujuan, Sasaran & Program';

    const INSPECTION_TYPES = [
        self::TYPE_INTERNAL_AUDIT,
        self::TYPE_EKSTERNAL_AUDIT,
        self::TYPE_PTO,
        self::TYPE_TTT,
        self::TYPE_HR,
        self::TYPE_INSPEKSI,
        self::TYPE_MEETING,
        self::TYPE_MONITORING_IHOH,
        self::TYPE_MONITORING_ENV,
        self::TYPE_NCR_REPORT,
        self::TYPE_OSPEK,
        self::TYPE_INVESTIGASI,
        self::TYPE_TSP,
    ];

    // Mapping Source -> Tipe PICA (Cascading)
    const TYPES_BY_SOURCE = [
        self::SOURCE_AUDIT => [
            self::TYPE_INTERNAL_AUDIT,
            self::TYPE_EKSTERNAL_AUDIT,
        ],
        self::SOURCE_FIELD_LEADERSHIP => [
            self::TYPE_PTO,
            self::TYPE_TTT,
            self::TYPE_HR,
        ],
        self::SOURCE_INSPEKSI => [
            self::TYPE_INSPEKSI,
        ],
        self::SOURCE_MEETING => [
            self::TYPE_MEETING,
        ],
        self::SOURCE_MONITORING => [
            self::TYPE_MONITORING_IHOH,
            self::TYPE_MONITORING_ENV,
        ],
        self::SOURCE_NCR_REPORT => [
            self::TYPE_NCR_REPORT,
        ],
        self::SOURCE_OSPEK => [
            self::TYPE_OSPEK,
        ],
        self::SOURCE_INVESTIGASI_KECELAKAAN => [
            self::TYPE_INVESTIGASI,
        ],
        self::SOURCE_TSP => [
            self::TYPE_TSP,
        ],
        // Legacy Source mappings
        self::SOURCE_INSPEKSI_KPLH => [
            self::TYPE_INSPEKSI,
        ],
        self::SOURCE_CSMS => [
            'CSMS',
        ],
        self::SOURCE_MONITORING_LINGKUNGAN_KERJA => [
            'Monitoring Lingkungan Kerja',
            self::TYPE_MONITORING_IHOH,
            self::TYPE_MONITORING_ENV,
        ],
        self::SOURCE_OSPEK_LEGACY => [
            self::TYPE_OSPEK,
            'Observasi Pengendalian Kritis (OSPEK)',
        ],
        self::SOURCE_TSP_LEGACY => [
            self::TYPE_TSP,
            'Tujuan, Sasaran dan Program (TSP)',
        ],
    ];

    // -------------------------------------------------------------------------
    // Identity ID generator (prefix 3 huruf sesuai source)
    // -------------------------------------------------------------------------
    protected function generateIdentityId(string $source): string
    {
        $prefixMap = [
            self::SOURCE_AUDIT                       => 'AUD',
            self::SOURCE_FIELD_LEADERSHIP            => 'FLD',
            self::SOURCE_INSPEKSI                    => 'INS',
            self::SOURCE_MEETING                     => 'MTG',
            self::SOURCE_MONITORING                  => 'MON',
            self::SOURCE_NCR_REPORT                  => 'NCR',
            self::SOURCE_OSPEK                       => 'OSP',
            self::SOURCE_INVESTIGASI_KECELAKAAN      => 'INV',
            self::SOURCE_TSP                         => 'TSP',
            self::SOURCE_MONITORING_LINGKUNGAN_KERJA => 'MLK',
            self::SOURCE_OSPEK_LEGACY                => 'OSP',
            self::SOURCE_TSP_LEGACY                  => 'TSP',
            self::SOURCE_INSPEKSI_KPLH               => 'KPL',
            self::SOURCE_CSMS                        => 'CSM',
            self::SOURCE_MANUAL                      => 'MAN',
        ];

        $code  = $prefixMap[$source] ?? 'PIC';
        $date  = now()->format('mY');
        $count = PicaDocument::where('source', $source)->count();

        do {
            $count++;
            $identityId = $code . $date . '-' . $code . str_pad($count, 6, '0', STR_PAD_LEFT);
        } while (PicaDocument::where('identity_id', $identityId)->exists());

        return $identityId;
    }

    // -------------------------------------------------------------------------
    // Standardised JSON responses
    // -------------------------------------------------------------------------
    protected function success($data, int $code = 200)
    {
        return ResponseFormatter::success($data, null, $code);
    }

    protected function error(string $message, int $code = 400)
    {
        return ResponseFormatter::error($message, $code);
    }
}