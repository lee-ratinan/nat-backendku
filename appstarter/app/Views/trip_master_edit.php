<?php

use App\Models\JourneyMasterModel;
use App\Models\TripBucketListLogModel;
use App\Models\TripLinkModel;
use App\Models\TripMasterModel;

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
                <li class="breadcrumb-item"><a href="<?= base_url($session->locale . '/office/trip/master') ?>">Vacation</a></li>
                <li class="breadcrumb-item active"><?= $page_title ?></li>
            </ol>
        </nav>
    </div>
    <section class="section">
        <div class="row">
            <div class="col-12 col-lg-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Vacation</h5>
                        <?= $this->include('_trip_form') ?>
                    </div>
                </div>
            </div>
            <?php if (!empty($row)): ?>
            <div class="col-12 col-lg-6">
                <div class="card">
                    <div class="card-body">
                        <a class="btn btn-outline-primary btn-sm float-end mt-3" href="<?= base_url($session->locale . '/office/trip/link/create/' . ($row['id'] * TripMasterModel::ID_NONCE)) ?>"><i class="fa-solid fa-plus-circle"></i> New Link</a>
                        <h5 class="card-title">Links</h5>
                        <div class="table-responsive">
                            <table class="table table-sm table-striped table-hover">
                                <thead>
                                <tr><th></th><th>Type</th><th>Page</th></tr>
                                </thead>
                                <tbody>
                                <?php foreach ($links as $link): ?>
                                <tr>
                                    <td><a class="btn btn-outline-primary btn-sm" href="<?= base_url($session->locale . '/office/trip/link/edit/' . ($link['id'] * TripLinkModel::ID_NONCE)) ?>"><i class="fa-solid fa-edit"></i></a></td>
                                    <td><?= $link_types[$link['link_type']] ?? '-' ?></td>
                                    <td><?php if (preg_match('#^https?://#i', $link['page_url'])): ?><a href="<?= esc($link['page_url'], 'attr') ?>" target="_blank" rel="noopener"><?= esc($link['page_title']) ?></a><?php else: ?><?= esc($link['page_title']) ?><br><small><?= esc($link['page_url']) ?></small><?php endif; ?></td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Journeys</h5>
                        <div class="table-responsive">
                            <table class="table table-sm table-striped table-hover">
                                <thead>
                                <tr><th></th><th>Country</th><th>Entry</th><th>Exit</th></tr>
                                </thead>
                                <tbody>
                                <?php foreach ($journeys as $journey): ?>
                                <tr>
                                    <td><a class="btn btn-outline-primary btn-sm" href="<?= base_url($session->locale . '/office/journey/trip/edit/' . ($journey['id'] * JourneyMasterModel::ID_NONCE)) ?>"><i class="fa-solid fa-edit"></i></a></td>
                                    <td><?= lang('ListCountries.countries.' . $journey['country_code'] . '.common_name') ?></td>
                                    <td><?= date(DATE_FORMAT_UI, strtotime($journey['date_entry'])) ?></td>
                                    <td><?= empty($journey['date_exit']) || '2099-12-31' == $journey['date_exit'] ? '-' : date(DATE_FORMAT_UI, strtotime($journey['date_exit'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Bucket List</h5>
                        <div class="table-responsive">
                            <table class="table table-sm table-striped table-hover">
                                <thead>
                                <tr><th></th><th>Activity</th><th>Date</th><th>Location</th></tr>
                                </thead>
                                <tbody>
                                <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td><a class="btn btn-outline-primary btn-sm" href="<?= base_url($session->locale . '/office/trip/bucket-list/log/edit/' . ($log['id'] * TripBucketListLogModel::ID_NONCE)) ?>"><i class="fa-solid fa-edit"></i></a></td>
                                    <td><?= esc($log['activity_name'] ?? '-') ?></td>
                                    <td><?= TripBucketListLogModel::formatCheckedDate($log['checked_date']) ?></td>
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
<?php $this->endSection() ?>
