<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Bucket list items. Each completion is recorded in TripBucketListLogModel.
 * Replaces JourneyBucketListModel.
 */
class TripBucketListModel extends Model
{
    protected $table = 'trip_bucket_list';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'id',
        'activity_code',
        'activity_name',
        'activity_type',
        'checked_since',
        'created_by',
        'created_at',
        'updated_at',
    ];
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $validationRules = [
        // The id rule is needed for the {id} placeholder below
        'id'            => ['label' => 'ID', 'rules' => 'permit_empty|is_natural_no_zero'],
        'activity_code' => ['label' => 'Activity Code', 'rules' => 'permit_empty|max_length[64]|is_unique[trip_bucket_list.activity_code,id,{id}]'],
        'activity_name' => ['label' => 'Activity Name', 'rules' => 'required'],
        'activity_type' => ['label' => 'Type', 'rules' => 'required|in_list[adventure,pilgrimage,cultural,observatory,others]'],
        // Range of the MySQL YEAR type
        'checked_since' => ['label' => 'Checked Since', 'rules' => 'permit_empty|is_natural|greater_than[1900]|less_than[2156]'],
    ];
    const ID_NONCE = 547;

    private array $configurations = [
        'activity_name' => [
            'type'     => 'text',
            'label'    => 'Activity Name',
            'required' => true
        ],
        'activity_code' => [
            'type'      => 'text',
            'label'     => 'Activity Code',
            'required'  => false,
            'maxlength' => 64,
            'details'   => 'Must be unique, filled in from the name when empty'
        ],
        'activity_type' => [
            'type'     => 'select',
            'label'    => 'Type',
            'required' => true
        ],
        'checked_since' => [
            'type'     => 'number',
            'label'    => 'Checked Since (Year)',
            'required' => false,
            'min'      => '1901',
            'max'      => '2155'
        ],
    ];

    /**
     * @return array
     */
    public function getActivityTypes(): array
    {
        return [
            'adventure'   => 'Adventure',
            'pilgrimage'  => 'Pilgrimage',
            'cultural'    => 'Cultural',
            'observatory' => 'Observatory',
            'others'      => 'Others',
        ];
    }

    /**
     * Get configurations for generating forms
     * @return array
     */
    public function getConfigurations(): array
    {
        $configurations                             = $this->configurations;
        $configurations['activity_type']['options'] = $this->getActivityTypes();
        return $configurations;
    }

    /**
     * @param string $search_value
     * @param string $activity_type
     * @return void
     */
    private function applyFilter(string $search_value, string $activity_type): void
    {
        if (!empty($search_value)) {
            $this->groupStart()
                ->like('activity_name', $search_value)
                ->orLike('activity_code', $search_value)
                ->groupEnd();
        }
        if (!empty($activity_type)) {
            $this->where('activity_type', $activity_type);
        }
    }

    /**
     * Get data for DataTables
     * @param int $start
     * @param int $length
     * @param string $order_column
     * @param string $order_direction
     * @param string $search_value
     * @param string $activity_type
     * @return array
     */
    public function getDataTables(int $start, int $length, string $order_column, string $order_direction, string $search_value = '', string $activity_type = ''): array
    {
        $record_total    = $this->countAllResults();
        $this->applyFilter($search_value, $activity_type);
        $record_filtered = $this->countAllResults();
        $this->applyFilter($search_value, $activity_type);
        $raw_result = $this->orderBy($order_column, $order_direction)->findAll($length, $start);
        $summaries  = (new TripBucketListLogModel())->getSummaries(array_column($raw_result, 'id'));
        $types      = $this->getActivityTypes();
        $locale     = session()->locale;
        $result     = [];
        foreach ($raw_result as $row) {
            $summary  = $summaries[$row['id']] ?? ['log_count' => 0, 'last_checked' => ''];
            $result[] = [
                '<a class="btn btn-outline-primary btn-sm" href="' . base_url($locale . '/office/trip/bucket-list/edit/' . ($row['id'] * self::ID_NONCE)) . '"><i class="fa-solid fa-edit"></i></a>',
                esc($row['activity_name'] ?? '') . '<br><small>' . esc($row['activity_code'] ?? '') . '</small>',
                $types[$row['activity_type']] ?? '-',
                $row['checked_since'] ?? '-',
                $summary['log_count'],
                TripBucketListLogModel::formatCheckedDate($summary['last_checked']),
            ];
        }
        return [
            'recordsTotal'    => $record_total,
            'recordsFiltered' => $record_filtered,
            'data'            => $result
        ];
    }
}
