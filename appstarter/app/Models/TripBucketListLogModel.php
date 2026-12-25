<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Each time a bucket list item (TripBucketListModel) was done, optionally during a trip (TripMasterModel)
 */
class TripBucketListLogModel extends Model
{
    protected $table = 'trip_bucket_list_log';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'id',
        'bucket_list_id',
        'trip_id',
        'location_code',
        'checked_date',
        'created_by',
        'created_at',
        'updated_at',
    ];
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $validationRules = [
        'bucket_list_id' => ['label' => 'Bucket List', 'rules' => 'required|is_natural_no_zero'],
        'trip_id'        => ['label' => 'Trip', 'rules' => 'permit_empty|is_natural_no_zero'],
        'checked_date'   => [
            'label'  => 'Checked Date',
            'rules'  => ['permit_empty', 'regex_match[/\A\d{4}(-(0[1-9]|1[0-2])(-(0[1-9]|[12]\d|3[01]))?)?\z/]'],
            'errors' => ['regex_match' => 'Checked Date must be YYYY, YYYY-MM, or YYYY-MM-DD.']
        ],
    ];
    const ID_NONCE = 557;

    private array $configurations = [
        'bucket_list_id' => [
            'type'  => 'hidden',
            'label' => 'Bucket List'
        ],
        'checked_date'   => [
            'type'      => 'text',
            'label'     => 'Checked Date',
            'required'  => false,
            'maxlength' => 10,
            'details'   => 'Put YYYY, YYYY-MM, or YYYY-MM-DD'
        ],
        'trip_id'        => [
            'type'     => 'select',
            'label'    => 'Trip',
            'required' => false
        ],
        'location_code'  => [
            'type'     => 'text',
            'label'    => 'Location Code',
            'required' => false
        ],
    ];

    /**
     * Get configurations for generating forms
     * @return array
     */
    public function getConfigurations(): array
    {
        $configurations                       = $this->configurations;
        $configurations['trip_id']['options'] = (new TripMasterModel())->getTripOptions();
        return $configurations;
    }

    /**
     * Format a full or partial date (YYYY, YYYY-MM, or YYYY-MM-DD)
     * @param string|null $date
     * @return string
     */
    public static function formatCheckedDate(?string $date): string
    {
        $date = trim($date ?? '');
        return match (strlen($date)) {
            0       => '-',
            10      => date(DATE_FORMAT_UI, strtotime($date)),
            7       => date(MONTH_FORMAT_UI, strtotime($date . '-01')),
            default => esc($date)
        };
    }

    /**
     * Count the logs and get the last checked date of each bucket list item
     * @param array $bucket_list_ids
     * @return array
     */
    public function getSummaries(array $bucket_list_ids): array
    {
        if (empty($bucket_list_ids)) {
            return [];
        }
        $rows = $this->select('bucket_list_id, COUNT(*) AS log_count, MAX(checked_date) AS last_checked')
            ->whereIn('bucket_list_id', $bucket_list_ids)
            ->groupBy('bucket_list_id')
            ->findAll();
        return array_column($rows, null, 'bucket_list_id');
    }

    /**
     * Get the logs of a bucket list item or of a trip, with the names from both sides
     * @param string $column Either 'bucket_list_id' or 'trip_id'
     * @param int $id
     * @return array
     */
    public function getLogsBy(string $column, int $id): array
    {
        return $this->select('trip_bucket_list_log.*, trip_master.trip_title, trip_bucket_list.activity_name')
            ->join('trip_master', 'trip_bucket_list_log.trip_id = trip_master.id', 'left outer')
            ->join('trip_bucket_list', 'trip_bucket_list_log.bucket_list_id = trip_bucket_list.id', 'left outer')
            ->where('trip_bucket_list_log.' . $column, $id)
            ->orderBy('trip_bucket_list_log.checked_date', 'desc')
            ->findAll();
    }
}
