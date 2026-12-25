<?php

namespace App\Controllers;

use App\Models\JourneyMasterModel;
use App\Models\LogActivityModel;
use App\Models\TripBucketListLogModel;
use App\Models\TripBucketListModel;
use App\Models\TripLinkModel;
use App\Models\TripMasterModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Model;
use ReflectionException;

/**
 * Trips (vacations) and bucket list.
 * For the border crossing records (journey_master), see Journey
 */
class Trip extends BaseController
{

    const PERMISSION_REQUIRED = 'journey';

    /************************************************************************
     * SHARED
     ************************************************************************/

    /**
     * Data required by the layout on every page
     * @param string $page_title Must be escaped already, the layout prints it as is
     * @param string $slug
     * @return array
     */
    private function pageData(string $page_title, string $slug): array
    {
        $session = session();
        return [
            'page_title'   => $page_title,
            'slug_group'   => 'vacation',
            'slug'         => $slug,
            'user_session' => $session->user,
            'roles'        => $session->roles,
            'current_role' => $session->current_role,
        ];
    }

    /**
     * Find the row from the ID in the URL (real ID multiplied by the nonce), or show 404
     * @param Model $model
     * @param string $public_id
     * @return array
     */
    private function findOr404(Model $model, string $public_id): array
    {
        $id  = (int) $public_id;
        $row = (0 === $id % $model::ID_NONCE) ? $model->find(intdiv($id, $model::ID_NONCE)) : null;
        if (empty($row)) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $row;
    }

    /**
     * Read DataTables parameters
     * @param array $columns Sortable columns, by column index
     * @param string $default_column
     * @return array [start, length, order column, order direction, search value]
     */
    private function dataTablesParams(array $columns, string $default_column): array
    {
        $order  = $this->request->getPost('order');
        $search = $this->request->getPost('search');
        return [
            (int) $this->request->getPost('start'),
            (int) ($this->request->getPost('length') ?? 50),
            $columns[$order[0]['column'] ?? ''] ?? $default_column,
            'asc' === ($order[0]['dir'] ?? '') ? 'asc' : 'desc',
            $search['value'] ?? ''
        ];
    }

    /**
     * @param array $result
     * @return ResponseInterface
     */
    private function dataTablesResponse(array $result): ResponseInterface
    {
        return $this->response->setJSON(['draw' => (int) $this->request->getPost('draw')] + $result);
    }

    /**
     * Read the fields from POST, an empty value becomes null
     * @param array $fields
     * @return array
     */
    private function postData(array $fields): array
    {
        $data = [];
        foreach ($fields as $field) {
            $value        = trim((string) $this->request->getPost($field));
            $data[$field] = ('' === $value ? null : $value);
        }
        return $data;
    }

    /**
     * @param string $message
     * @return ResponseInterface
     */
    private function errorResponse(string $message): ResponseInterface
    {
        return $this->response->setJSON([
            'status' => 'error',
            'toast'  => $message
        ])->setStatusCode(HTTP_STATUS_SOMETHING_WRONG);
    }

    /**
     * Insert or update a row, then log it
     * @param Model $model
     * @param array $data
     * @param string $label
     * @param string $redirect_path Path to go to after saving, {id} is replaced by the ID of the saved row for URL
     * @return ResponseInterface
     */
    private function saveRow(Model $model, array $data, string $label, string $redirect_path): ResponseInterface
    {
        $session = session();
        $id      = (int) $this->request->getPost('id');
        try {
            if ('edit' === $this->request->getPost('mode')) {
                if (empty($id) || empty($model->find($id))) {
                    return $this->errorResponse($label . ' is not found.');
                }
                $saved = $model->update($id, $data + ['id' => $id]);
            } else {
                $data['created_by'] = $session->user_id;
                $id    = (int) $model->insert($data);
                $saved = 0 < $id;
            }
            if (!$saved) {
                return $this->errorResponse(implode(' ', $model->errors()) ?: lang('System.status_message.generic_error'));
            }
            (new LogActivityModel())->insertTableUpdate($model->getTable(), $id, $data, $session->user_id);
        } catch (DatabaseException|ReflectionException $e) {
            log_message('error', 'Failed to save {table}: {message}', ['table' => $model->getTable(), 'message' => $e->getMessage()]);
            return $this->errorResponse(lang('System.status_message.generic_error'));
        }
        return $this->response->setJSON([
            'status'   => 'success',
            'toast'    => $label . ' has been saved.',
            'redirect' => base_url($session->locale . str_replace('{id}', (string) ($id * $model::ID_NONCE), $redirect_path))
        ]);
    }

    /************************************************************************
     * TRIP
     ************************************************************************/

    /**
     * @return string
     */
    public function master(): string
    {
        $data = $this->pageData('Vacation', '/office/trip/master');
        $data['country_codes'] = (new TripMasterModel())->getUsedCountryCodes();
        return view('trip_master', $data);
    }

    /**
     * @return ResponseInterface
     */
    public function masterList(): ResponseInterface
    {
        $columns = [
            1 => 'trip_code',
            2 => 'trip_title',
            3 => 'trip_country_code',
            5 => 'trip_start_date',
            6 => 'trip_end_date',
            7 => 'trip_filter'
        ];
        return $this->dataTablesResponse((new TripMasterModel())->getDataTables(
            ...$this->dataTablesParams($columns, 'trip_start_date'),
            country_code: (string) $this->request->getPost('country_code'),
            year: (string) $this->request->getPost('year')
        ));
    }

    /**
     * @param string $trip_id
     * @return string
     */
    public function masterEdit(string $trip_id = 'new'): string
    {
        $model    = new TripMasterModel();
        $trip     = [];
        $children = [];
        if ('new' !== $trip_id) {
            $trip       = $this->findOr404($model, $trip_id);
            $link_model = new TripLinkModel();
            $children   = [
                'links'      => $link_model->where('trip_id', $trip['id'])->orderBy('link_type')->orderBy('page_title')->findAll(),
                'link_types' => $link_model->getLinkTypes(),
                'logs'       => (new TripBucketListLogModel())->getLogsBy('trip_id', $trip['id']),
                'journeys'   => (new JourneyMasterModel())->where('trip_code', $trip['trip_code'])->orderBy('date_entry')->findAll(),
            ];
        }
        $title = empty($trip) ? 'New Vacation' : 'Edit Vacation [' . esc($trip['trip_title']) . ']';
        return view('trip_master_edit', $this->pageData($title, '/office/trip/master') + $children + [
            'row'      => $trip,
            'config'   => $model->getConfigurations(),
            'save_url' => '/office/trip/master/edit'
        ]);
    }

    /**
     * @return ResponseInterface
     */
    public function masterSave(): ResponseInterface
    {
        $model = new TripMasterModel();
        $data  = $this->postData(array_keys($model->getConfigurations()));
        // These are optional in the form but NOT NULL in the table
        $data['trip_filter']    ??= '';
        $data['trip_locations'] ??= '';
        if (!empty($data['trip_end_date']) && $data['trip_end_date'] < $data['trip_start_date']) {
            return $this->errorResponse('End Date must not be before Start Date.');
        }
        return $this->saveRow($model, $data, 'Vacation', '/office/trip/master/edit/{id}');
    }

    /************************************************************************
     * TRIP LINK
     ************************************************************************/

    /**
     * @param string $link_id
     * @param string $trip_id Only for a new link
     * @return string
     */
    public function linkEdit(string $link_id = 'new', string $trip_id = ''): string
    {
        $model = new TripLinkModel();
        if ('new' === $link_id) {
            $trip = $this->findOr404(new TripMasterModel(), $trip_id);
            $link = ['trip_id' => $trip['id']];
        } else {
            $link = $this->findOr404($model, $link_id);
            $trip = (new TripMasterModel())->find($link['trip_id']);
        }
        return view('trip_child_edit', $this->pageData(('new' === $link_id ? 'New' : 'Edit') . ' Link', '/office/trip/master') + [
            'row'          => $link,
            'config'       => $model->getConfigurations(),
            'save_url'     => '/office/trip/link/edit',
            'parent_url'   => '/office/trip/master/edit/' . ($link['trip_id'] * TripMasterModel::ID_NONCE),
            'parent_title' => $trip['trip_title'] ?? '-'
        ]);
    }

    /**
     * @return ResponseInterface
     */
    public function linkSave(): ResponseInterface
    {
        $model = new TripLinkModel();
        $data  = $this->postData(array_keys($model->getConfigurations()));
        if (empty((new TripMasterModel())->find((int) $data['trip_id']))) {
            return $this->errorResponse('Vacation is not found.');
        }
        return $this->saveRow($model, $data, 'Link', '/office/trip/master/edit/' . ($data['trip_id'] * TripMasterModel::ID_NONCE));
    }

    /************************************************************************
     * BUCKET LIST
     ************************************************************************/

    /**
     * @return string
     */
    public function bucketList(): string
    {
        $data = $this->pageData('Bucket List', '/office/trip/bucket-list');
        $data['activity_types'] = (new TripBucketListModel())->getActivityTypes();
        return view('trip_bucket_list', $data);
    }

    /**
     * @return ResponseInterface
     */
    public function bucketListRetrieve(): ResponseInterface
    {
        $columns = [
            1 => 'activity_name',
            2 => 'activity_type',
            3 => 'checked_since'
        ];
        return $this->dataTablesResponse((new TripBucketListModel())->getDataTables(
            ...$this->dataTablesParams($columns, 'activity_name'),
            activity_type: (string) $this->request->getPost('activity_type')
        ));
    }

    /**
     * @param string $bucket_list_id
     * @return string
     */
    public function bucketListEdit(string $bucket_list_id = 'new'): string
    {
        $model = new TripBucketListModel();
        $item  = [];
        $logs  = [];
        if ('new' !== $bucket_list_id) {
            $item = $this->findOr404($model, $bucket_list_id);
            $logs = (new TripBucketListLogModel())->getLogsBy('bucket_list_id', $item['id']);
        }
        $title = empty($item) ? 'New Bucket List Item' : 'Edit Bucket List [' . esc($item['activity_name'] ?? '') . ']';
        return view('trip_bucket_list_edit', $this->pageData($title, '/office/trip/bucket-list') + [
            'row'      => $item,
            'logs'     => $logs,
            'config'   => $model->getConfigurations(),
            'save_url' => '/office/trip/bucket-list/edit'
        ]);
    }

    /**
     * @return ResponseInterface
     */
    public function bucketListSave(): ResponseInterface
    {
        $model = new TripBucketListModel();
        $data  = $this->postData(array_keys($model->getConfigurations()));
        return $this->saveRow($model, $data, 'Bucket list item', '/office/trip/bucket-list/edit/{id}');
    }

    /************************************************************************
     * BUCKET LIST LOG
     ************************************************************************/

    /**
     * @param string $log_id
     * @param string $bucket_list_id Only for a new log
     * @return string
     */
    public function bucketListLogEdit(string $log_id = 'new', string $bucket_list_id = ''): string
    {
        $model = new TripBucketListLogModel();
        if ('new' === $log_id) {
            $item = $this->findOr404(new TripBucketListModel(), $bucket_list_id);
            $log  = ['bucket_list_id' => $item['id']];
        } else {
            $log  = $this->findOr404($model, $log_id);
            $item = (new TripBucketListModel())->find($log['bucket_list_id']);
        }
        return view('trip_child_edit', $this->pageData(('new' === $log_id ? 'New' : 'Edit') . ' Bucket List Log', '/office/trip/bucket-list') + [
            'row'          => $log,
            'config'       => $model->getConfigurations(),
            'save_url'     => '/office/trip/bucket-list/log/edit',
            'parent_url'   => '/office/trip/bucket-list/edit/' . ($log['bucket_list_id'] * TripBucketListModel::ID_NONCE),
            'parent_title' => $item['activity_name'] ?? '-'
        ]);
    }

    /**
     * @return ResponseInterface
     */
    public function bucketListLogSave(): ResponseInterface
    {
        $model = new TripBucketListLogModel();
        $data  = $this->postData(array_keys($model->getConfigurations()));
        if (empty((new TripBucketListModel())->find((int) $data['bucket_list_id']))) {
            return $this->errorResponse('Bucket list item is not found.');
        }
        return $this->saveRow($model, $data, 'Bucket list log', '/office/trip/bucket-list/edit/' . ($data['bucket_list_id'] * TripBucketListModel::ID_NONCE));
    }
}
