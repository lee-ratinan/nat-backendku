<?php

use App\Models\TripBucketListLogModel;
use App\Models\TripBucketListModel;

$layout = getenv('LAYOUT_FILE_OFFICE');
$layout = (!empty($layout) ? $layout : 'system/_layout_office');
$this->extend($layout);
?>
<?= $this->section('content') ?>
<?php $session = session(); ?>
    <div class="pagetitle">
        <h1><?= $page_title ?></h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url($session->locale . '/office/dashboard') ?>"><?= lang('System.dashboard.page_title') ?></a></li>
                <li class="breadcrumb-item"><a href="<?= base_url($session->locale . '/office/trip/bucket-list') ?>">Bucket List</a></li>
                <li class="breadcrumb-item active"><?= $page_title ?></li>
            </ol>
        </nav>
    </div>
    <section class="section">
        <div class="row">
            <div class="col-12 col-lg-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Bucket List</h5>
                        <?= $this->include('_trip_form') ?>
                    </div>
                </div>
            </div>
            <?php if (!empty($row)): ?>
            <div class="col-12 col-lg-6">
                <div class="card">
                    <div class="card-body">
                        <a class="btn btn-outline-primary btn-sm float-end mt-3" href="<?= base_url($session->locale . '/office/trip/bucket-list/log/create/' . ($row['id'] * TripBucketListModel::ID_NONCE)) ?>"><i class="fa-solid fa-plus-circle"></i> New Log</a>
                        <h5 class="card-title">Logs</h5>
                        <div class="table-responsive">
                            <table class="table table-sm table-striped table-hover">
                                <thead>
                                <tr><th></th><th>Date</th><th>Trip</th><th>Location</th></tr>
                                </thead>
                                <tbody>
                                <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td><a class="btn btn-outline-primary btn-sm" href="<?= base_url($session->locale . '/office/trip/bucket-list/log/edit/' . ($log['id'] * TripBucketListLogModel::ID_NONCE)) ?>"><i class="fa-solid fa-edit"></i></a></td>
                                    <td><?= TripBucketListLogModel::formatCheckedDate($log['checked_date']) ?></td>
                                    <td><?= esc($log['trip_title'] ?? '-') ?></td>
                                    <td><?= esc($log['location_code'] ?? '-') ?></td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            $('#activity_name').change(function () {
                const code = $('#activity_code');
                if ('' === code.val()) {
                    code.val($(this).val().trim().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').substring(0, 64));
                }
            });
        });
    </script>
<?php $this->endSection() ?>
