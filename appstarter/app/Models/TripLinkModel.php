<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Pages related to a trip (see TripMasterModel)
 */
class TripLinkModel extends Model
{
    protected $table = 'trip_link';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'id',
        'trip_id',
        'link_type',
        'page_url',
        'page_title',
        'created_by',
        'created_at',
        'updated_at',
    ];
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $validationRules = [
        'trip_id'    => ['label' => 'Trip', 'rules' => 'required|is_natural_no_zero'],
        'link_type'  => ['label' => 'Link Type', 'rules' => 'required|in_list[gallery,junrei]'],
        'page_url'   => ['label' => 'Page URL', 'rules' => 'required'],
        'page_title' => ['label' => 'Page Title', 'rules' => 'required'],
    ];
    const ID_NONCE = 541;

    private array $configurations = [
        'trip_id'    => [
            'type'  => 'hidden',
            'label' => 'Trip'
        ],
        'link_type'  => [
            'type'     => 'select',
            'label'    => 'Link Type',
            'required' => true
        ],
        'page_title' => [
            'type'     => 'text',
            'label'    => 'Page Title',
            'required' => true
        ],
        'page_url'   => [
            'type'     => 'text',
            'label'    => 'Page URL',
            'required' => true
        ],
    ];

    /**
     * @return array
     */
    public function getLinkTypes(): array
    {
        return [
            'gallery' => 'Gallery',
            'junrei'  => 'Junrei',
        ];
    }

    /**
     * Get configurations for generating forms
     * @return array
     */
    public function getConfigurations(): array
    {
        $configurations                         = $this->configurations;
        $configurations['link_type']['options'] = $this->getLinkTypes();
        return $configurations;
    }
}
