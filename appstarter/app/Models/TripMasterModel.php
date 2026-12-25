<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * A trip (vacation). One trip can span one or more journeys (border crossings, see JourneyMasterModel).
 */
class TripMasterModel extends Model
{
    protected $table = 'trip_master';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'id',
        'trip_code',
        'trip_country_code',
        'trip_filter',
        'trip_title',
        'trip_locations',
        'trip_start_date',
        'trip_end_date',
        'trip_subtitle',
        'created_by',
        'created_at',
        'updated_at',
    ];
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $validationRules = [
        'trip_code'         => ['label' => 'Trip Code', 'rules' => 'required|max_length[8]'],
        'trip_country_code' => ['label' => 'Country Code', 'rules' => 'required|max_length[8]'],
        'trip_filter'       => ['label' => 'Filter', 'rules' => 'permit_empty|max_length[36]'],
        'trip_title'        => ['label' => 'Title', 'rules' => 'required'],
        'trip_start_date'   => ['label' => 'Start Date', 'rules' => 'required|valid_date[Y-m-d]'],
        'trip_end_date'     => ['label' => 'End Date', 'rules' => 'permit_empty|valid_date[Y-m-d]'],
    ];
    const ID_NONCE = 523;

    private array $configurations = [
        'trip_code'         => [
            'type'        => 'text',
            'label'       => 'Trip Code',
            'required'    => true,
            'maxlength'   => 8,
            'placeholder' => 'NRT2025',
            'details'     => 'Journeys with the same trip code are listed under this trip'
        ],
        'trip_country_code' => [
            'type'        => 'text',
            'label'       => 'Country Code',
            'required'    => true,
            'maxlength'   => 8,
            'placeholder' => 'JP'
        ],
        'trip_filter'       => [
            'type'      => 'text',
            'label'     => 'Filter',
            'required'  => false,
            'maxlength' => 36
        ],
        'trip_title'        => [
            'type'     => 'text',
            'label'    => 'Title',
            'required' => true
        ],
        'trip_subtitle'     => [
            'type'     => 'text',
            'label'    => 'Subtitle',
            'required' => false
        ],
        'trip_locations'    => [
            'type'     => 'textarea',
            'label'    => 'Locations',
            'required' => false
        ],
        'trip_start_date'   => [
            'type'     => 'date',
            'label'    => 'Start Date',
            'required' => true
        ],
        'trip_end_date'     => [
            'type'     => 'date',
            'label'    => 'End Date',
            'required' => false
        ],
    ];

    /**
     * Get configurations for generating forms
     * @return array
     */
    public function getConfigurations(): array
    {
        return $this->configurations;
    }

    /**
     * Get all trips for a dropdown, latest first
     * @return array
     */
    public function getTripOptions(): array
    {
        $options = [];
        foreach ($this->orderBy('trip_start_date', 'desc')->findAll() as $trip) {
            $options[$trip['id']] = $trip['trip_title'] . ' (' . $trip['trip_code'] . ')';
        }
        return $options;
    }

    /**
     * Get the country codes in use, for the filter
     * @return array
     */
    public function getUsedCountryCodes(): array
    {
        return array_column($this->select('trip_country_code')->distinct()->orderBy('trip_country_code')->findAll(), 'trip_country_code');
    }

    /**
     * @param string $search_value
     * @param string $country_code
     * @param string $year
     * @return void
     */
    private function applyFilter(string $search_value, string $country_code, string $year): void
    {
        if (!empty($search_value)) {
            $this->groupStart()
                ->like('trip_code', $search_value)
                ->orLike('trip_filter', $search_value)
                ->orLike('trip_title', $search_value)
                ->orLike('trip_subtitle', $search_value)
                ->orLike('trip_locations', $search_value)
                ->groupEnd();
        }
        if (!empty($country_code)) {
            $this->where('trip_country_code', $country_code);
        }
        if (!empty($year)) {
            $this->where('trip_start_date >=', $year . '-01-01')->where('trip_start_date <=', $year . '-12-31');
        }
    }

    /**
     * Get data for DataTables
     * @param int $start
     * @param int $length
     * @param string $order_column
     * @param string $order_direction
     * @param string $search_value
     * @param string $country_code
     * @param string $year
     * @return array
     */
    public function getDataTables(int $start, int $length, string $order_column, string $order_direction, string $search_value = '', string $country_code = '', string $year = ''): array
    {
        $record_total    = $this->countAllResults();
        $this->applyFilter($search_value, $country_code, $year);
        $record_filtered = $this->countAllResults();
        $this->applyFilter($search_value, $country_code, $year);
        $raw_result = $this->orderBy($order_column, $order_direction)->findAll($length, $start);
        $locale     = session()->locale;
        $result     = [];
        foreach ($raw_result as $row) {
            $result[] = [
                '<a class="btn btn-outline-primary btn-sm" href="' . base_url($locale . '/office/trip/master/edit/' . ($row['id'] * self::ID_NONCE)) . '"><i class="fa-solid fa-edit"></i></a>',
                esc($row['trip_code']),
                esc($row['trip_title']) . (empty($row['trip_subtitle']) ? '' : '<br><small>' . esc($row['trip_subtitle']) . '</small>'),
                esc($row['trip_country_code']),
                esc($row['trip_locations']),
                date(DATE_FORMAT_UI, strtotime($row['trip_start_date'])),
                empty($row['trip_end_date']) ? '-' : date(DATE_FORMAT_UI, strtotime($row['trip_end_date'])),
                esc($row['trip_filter']),
            ];
        }
        return [
            'recordsTotal'    => $record_total,
            'recordsFiltered' => $record_filtered,
            'data'            => $result
        ];
    }
}
